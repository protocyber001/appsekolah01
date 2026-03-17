<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LoginAttemptTracker — Track Failed Login Attempts
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * Class ini handle:
 * - Track failed login attempts per email/IP
 * - Lock account setelah 3x gagal
 * - Allow QR code login meski account locked
 * - Reset counter setelah successful login
 * - Auto-unlock after timeout (15 menit)
 * 
 * ═══════════════════════════════════════════════════════════════════════════
 */

class LoginAttemptTracker
{
    private $pdo;
    private $maxAttempts = 3;
    private $lockoutMinutes = 15;
    private $table = 'login_attempts';

    public function __construct($pdo = null)
    {
        $this->pdo = $pdo ?? getDbConnection();
        $this->ensureTableExists();
    }

    /**
     * Create login_attempts table jika belum ada
     */
    private function ensureTableExists(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS {$this->table} (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(100) NOT NULL,
                ip_address VARCHAR(45),
                attempts INT DEFAULT 1,
                last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                locked_until DATETIME NULL,
                locked_reason VARCHAR(100) NULL,
                
                UNIQUE KEY unique_email_ip (email, ip_address),
                INDEX idx_email (email),
                INDEX idx_ip (ip_address),
                INDEX idx_locked_until (locked_until)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ";
        
        try {
            $this->pdo->exec($sql);
        } catch (Exception $e) {
            error_log("LoginAttemptTracker: Failed to create table: " . $e->getMessage());
        }
    }

    /**
     * Check apakah email/IP di-lock karena failed attempts
     * 
     * @param string $email Email user
     * @param string $ipAddress IP address user
     * @return array ['locked' => bool, 'reason' => string, 'unlock_at' => datetime]
     */
    public function isLocked(string $email, string $ipAddress): array
    {
        try {
            $query = "SELECT * FROM {$this->table} 
                      WHERE email = :email AND ip_address = :ip 
                      LIMIT 1";
            
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([':email' => $email, ':ip' => $ipAddress]);
            $record = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$record) {
                return ['locked' => false];
            }

            // Check jika lock sudah expired
            if ($record['locked_until'] && strtotime($record['locked_until']) <= time()) {
                // Unlock
                $this->resetAttempts($email, $ipAddress);
                return ['locked' => false];
            }

            return [
                'locked' => !empty($record['locked_until']),
                'reason' => $record['locked_reason'],
                'unlock_at' => $record['locked_until'],
                'attempts' => $record['attempts']
            ];
        } catch (Exception $e) {
            error_log("LoginAttemptTracker::isLocked error: " . $e->getMessage());
            return ['locked' => false];
        }
    }

    /**
     * Record failed login attempt
     * 
     * @param string $email Email yang gagal login
     * @param string $ipAddress IP address user
     * @return array ['success' => bool, 'locked' => bool, 'attempts' => int]
     */
    public function recordFailedAttempt(string $email, string $ipAddress): array
    {
        try {
            // Increment attempts atau create baru
            $query = "
                INSERT INTO {$this->table} (email, ip_address, attempts, last_attempt)
                VALUES (:email, :ip, 1, NOW())
                ON DUPLICATE KEY UPDATE
                    attempts = attempts + 1,
                    last_attempt = NOW()
            ";
            
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([':email' => $email, ':ip' => $ipAddress]);

            // Cek berapa attempts sekarang
            $attempt = $this->getAttempts($email, $ipAddress);

            // Jika sudah 3x, lock account
            $locked = false;
            if ($attempt >= $this->maxAttempts) {
                $lockUntil = date('Y-m-d H:i:s', time() + ($this->lockoutMinutes * 60));
                $this->lockAccount($email, $ipAddress, $lockUntil, "Failed login 3x");
                $locked = true;
            }

            return [
                'success' => true,
                'locked' => $locked,
                'attempts' => $attempt,
                'remaining' => max(0, $this->maxAttempts - $attempt)
            ];
        } catch (Exception $e) {
            error_log("LoginAttemptTracker::recordFailedAttempt error: " . $e->getMessage());
            return ['success' => false];
        }
    }

    /**
     * Reset attempts setelah successful login
     * 
     * @param string $email Email user
     * @param string $ipAddress IP address user
     */
    public function resetAttempts(string $email, string $ipAddress): void
    {
        try {
            $query = "DELETE FROM {$this->table} 
                      WHERE email = :email AND ip_address = :ip";
            
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([':email' => $email, ':ip' => $ipAddress]);
        } catch (Exception $e) {
            error_log("LoginAttemptTracker::resetAttempts error: " . $e->getMessage());
        }
    }

    /**
     * Get jumlah current attempts
     */
    private function getAttempts(string $email, string $ipAddress): int
    {
        try {
            $query = "SELECT attempts FROM {$this->table} 
                      WHERE email = :email AND ip_address = :ip 
                      LIMIT 1";
            
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([':email' => $email, ':ip' => $ipAddress]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['attempts'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Lock account setelah failed attempts
     */
    private function lockAccount(string $email, string $ipAddress, string $lockedUntil, string $reason): void
    {
        try {
            $query = "UPDATE {$this->table} 
                      SET locked_until = :locked_until, locked_reason = :reason
                      WHERE email = :email AND ip_address = :ip";
            
            $stmt = $this->pdo->prepare($query);
            $stmt->execute([
                ':locked_until' => $lockedUntil,
                ':reason' => $reason,
                ':email' => $email,
                ':ip' => $ipAddress
            ]);
        } catch (Exception $e) {
            error_log("LoginAttemptTracker::lockAccount error: " . $e->getMessage());
        }
    }

    /**
     * Unlock account (admin action)
     */
    public function unlockAccount(string $email, string $ipAddress = null): void
    {
        try {
            if ($ipAddress) {
                $query = "DELETE FROM {$this->table} 
                          WHERE email = :email AND ip_address = :ip";
                $stmt = $this->pdo->prepare($query);
                $stmt->execute([':email' => $email, ':ip' => $ipAddress]);
            } else {
                // Unlock all IPs for this email
                $query = "DELETE FROM {$this->table} WHERE email = :email";
                $stmt = $this->pdo->prepare($query);
                $stmt->execute([':email' => $email]);
            }
        } catch (Exception $e) {
            error_log("LoginAttemptTracker::unlockAccount error: " . $e->getMessage());
        }
    }

    /**
     * Get all locked accounts
     */
    public function getLockedAccounts(): array
    {
        try {
            $query = "SELECT email, ip_address, attempts, locked_until 
                      FROM {$this->table}
                      WHERE locked_until IS NOT NULL AND locked_until > NOW()
                      ORDER BY locked_until DESC";
            
            $stmt = $this->pdo->query($query);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
        } catch (Exception $e) {
            error_log("LoginAttemptTracker::getLockedAccounts error: " . $e->getMessage());
            return [];
        }
    }
}
