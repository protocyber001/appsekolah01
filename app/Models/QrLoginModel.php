<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QrLoginModel — Model untuk QR Code Login Sessions
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani lifecycle token QR login:
 * - Generate token unik
 * - Validasi token (pending, expired, confirmed)
 * - Confirm login dari HP
 * - Process login di PC
 * - Cleanup token expired
 * ═══════════════════════════════════════════════════════════════════════════
 */
class QrLoginModel extends Model
{
    protected string $table = 'qr_login_sessions';
    protected bool $softDelete = false;
    // Tabel ini tidak pakai soft delete

    /**
     * Generate token baru untuk QR code
     *
     * @return array ['token' => 'abc123...', 'hash' => 'sha256...', 'expires_at' => 'Y-m-d H:i:s']
     */
    public function generateToken(): array
    {
        // Generate random token (64 char hex = 32 bytes)
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        // Calculate expires_at (5 menit dari sekarang)
        $ttl = getenv('QR_LOGIN_TTL') ?: 300;
        // default 5 menit
        $expiresAt = date('Y-m-d H:i:s', time() + $ttl);
        // Insert ke database
        $sql = "INSERT INTO {$this->table} (token_hash, status, expires_at) 
                VALUES (:hash, 'pending', :expires_at)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':hash' => $hash,
            ':expires_at' => $expiresAt,
        ]);
        return [
            'token' => $token,
            'hash' => $hash,
            'expires_at' => $expiresAt,
        ];
    }

    /**
     * Generate QR code untuk token (offline version menggunakan QrCodeGenerator)
     *
     * @param string $token Token dari generateToken()
     * @param int $size Size QR code dalam pixel
     * @param string $hostSelection Host selection: 'localhost' atau 'lan'
     *
     * @return array QR code data dari QrCodeGenerator::generate()
     * @throws Exception Jika QrCodeGenerator gagal
     */
    public function generateQrForToken(
        string $token,
        int $size = 250,
        string $hostSelection = 'localhost',
    ): array {
        if (empty($token)) {
            throw new Exception('Invalid token for QR generation');
        }

        // Build full QR URL berdasarkan host selection
        // If hostSelection is 'lan', use APP_URL_LAN
        // Otherwise, fallback to IP address (HP cannot access localhost)
        if ($hostSelection === 'lan' && getenv('APP_URL_LAN')) {
            $baseUrl = getenv('APP_URL_LAN');
        } else {
            // Fallback to IP address instead of localhost, so HP can scan the QR code
            $baseUrl = getenv('APP_URL_LAN') ?: 'https://192.168.0.100:8903';
        }

        $qrUrl = $baseUrl . '/qr-scan?token=' . urlencode($token);

        // Generate QR code locally (offline, no external API)
        // Filename: qr_login_{token_short}.png untuk tracking
        $tokenShort = substr($token, 0, 16);
        $filename = 'qr_login_' . $tokenShort;
        $result = QrCodeGenerator::generate($qrUrl, $filename, $size);

        return [
            'success' => $result['success'] ?? true,
            'token' => $token,
            'qr_url' => $result['url'] ?? '',
            'qr_data_uri' => $result['data_uri'] ?? '',
            'qr_file' => basename($result['file_path'] ?? ''),
            'size' => $size,
            'host_selection' => $hostSelection,
            'base_url' => $baseUrl,
            'expires_in_seconds' => intval(getenv('QR_LOGIN_TTL') ?: 300),
        ];
    }

    /**
     * Ambil data QR session berdasarkan token
     *
     * @param string $token Token dari QR code (bukan hash)
     *
     * @return array|false Session data atau false
     */
    public function getByToken(string $token): array|false
    {
        $hash = hash('sha256', $token);
        $sql = "SELECT * FROM {$this->table} 
                WHERE token_hash = :hash 
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':hash' => $hash]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$result) {
            return false;
        }

        // Cek apakah sudah expired
        if ($result['status'] !== 'cancelled' && strtotime($result['expires_at']) < time()) {
            // Expire token jika sudah melewati waktu TTL
            $this->expireToken($hash);
            return false;
        }

        return $result;
    }

    /**
     * Confirm login dari HP
     * Set user_id yang scan dan update status ke 'confirmed'
     *
     * @param string $token Token dari QR code
     * @param int $userId User ID yang scan (dari HP session)
     * @param string|null $userAgent User-Agent HP
     * @param string|null $ipAddress IP address HP
     *
     * @return bool Success status
     */
    public function confirmLogin(
        string $token,
        int $userId,
        ?string $userAgent = null,
        ?string $ipAddress = null,
    ): bool {
        $hash = hash('sha256', $token);
        // Validasi: token harus exist, pending, dan belum expired
        $session = $this->getByToken($token);
        if (!$session || $session['status'] !== 'pending') {
            return false;
        }

        // Update status ke 'confirmed'
        $sql = "UPDATE {$this->table} 
                SET status = 'confirmed',
                    user_id = :user_id,
                    user_agent = :user_agent,
                    ip_address = :ip_address,
                    confirmed_at = NOW()
                WHERE token_hash = :hash AND status = 'pending'";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':hash' => $hash,
            ':user_id' => $userId,
            ':user_agent' => $userAgent,
            ':ip_address' => $ipAddress,
        ]);
    }

    /**
     * Mark token sebagai sudah digunakan / expired
     * Dipanggil setelah PC berhasil create session
     *
     * @param string $token Token dari QR code
     *
     * @return bool Success status
     */
    public function expireToken(string $token): bool
    {
        $hash = hash('sha256', $token);
        $sql = "UPDATE {$this->table} 
                SET status = 'expired'
                WHERE token_hash = :hash 
                AND status IN ('pending', 'confirmed')";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':hash' => $hash]);
    }

    /**
     * Cancel QR login session
     * User klik cancel di PC atau HP
     *
     * @param string $token Token dari QR code
     *
     * @return bool Success status
     */
    public function cancelLogin(string $token): bool
    {
        $hash = hash('sha256', $token);
        $sql = "UPDATE {$this->table} 
                SET status = 'cancelled',
                    cancelled_at = NOW()
                WHERE token_hash = :hash 
                AND status IN ('pending', 'confirmed')";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':hash' => $hash]);
    }

    /**
     * Cleanup: Hapus token yang sudah expired
     * Jalankan secara berkala (cron job)
     *
     * @param int $hoursOld Hapus token lebih lama dari N jam (default 24 jam)
     *
     * @return int Jumlah rows yang dihapus
     */
    public function cleanupExpired(int $hoursOld = 24): int
    {
        $sql = "DELETE FROM {$this->table} 
                WHERE status IN ('expired', 'cancelled')
                AND created_at < DATE_SUB(NOW(), INTERVAL :hours HOUR)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':hours', $hoursOld, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Get token yang masih pending (belum confirmed / expired)
     * Untuk debug & monitoring
     *
     * @param int $limit Jumlah limit
     *
     * @return array
     */
    public function getPendingTokens(int $limit = 50): array
    {
        $sql = "SELECT id, status, created_at, expires_at 
                FROM {$this->table} 
                WHERE status = 'pending' 
                ORDER BY created_at DESC 
                LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get statistics untuk monitoring
     *
     * @return array ['total' => int, 'pending' => int, 'confirmed' => int, 'expired' => int,
     * 'cancelled' => int]
     */
    public function getStats(): array
    {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                    SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                FROM {$this->table}
                WHERE created_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total' => 0,
            'pending' => 0,
            'confirmed' => 0,
            'expired' => 0,
            'cancelled' => 0,
        ];
    }
}
