<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * EmailVerificationModel — Model untuk Email Verification
 * ═══════════════════════════════════════════════════════════════════════════
 * Mengelola proses verifikasi email
 * ═══════════════════════════════════════════════════════════════════════════
 */

class EmailVerificationModel extends Model
{
    protected string $table = 'email_verifications';
    protected bool $softDelete = true;

    /**
     * Buat token verifikasi email baru
     */
    public function createVerificationToken(
        int $userId,
        string $email,
        int $expiresIn = 3600,
    ): string
    {
        // Hapus token lama yang belum terverifikasi
        $stmt = $this->pdo->prepare("
            DELETE FROM {$this->table}
            WHERE user_id = :user_id AND is_verified = 0
        ");
        $stmt->execute([':user_id' => $userId]);

        // Generate token unik
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);

        $stmt = $this->pdo->prepare("
            INSERT INTO {$this->table} (
                user_id,
                email,
                token,
                expires_at
            ) VALUES (
                :user_id,
                :email,
                :token,
                :expires_at
            )
        ");

        $stmt->execute([
            ':user_id' => $userId,
            ':email' => $email,
            ':token' => $token,
            ':expires_at' => $expiresAt
        ]);

        return $token;
    }

    /**
     * Verifikasi token email
     */
    public function verifyToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                ev.*,
                u.nama_lengkap,
                u.email as user_email
            FROM {$this->table} ev
            JOIN users u ON ev.user_id = u.id
            WHERE ev.token = :token
            AND ev.is_verified = 0
            AND ev.expires_at > NOW()
            AND ev.deleted_at IS NULL
        ");

        $stmt->execute([':token' => $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Tandai email sebagai terverifikasi
     */
    public function markAsVerified(string $token): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET is_verified = 1,
                verified_at = NOW()
            WHERE token = :token
            AND is_verified = 0
            AND expires_at > NOW()
            AND deleted_at IS NULL
        ");

        return $stmt->execute([':token' => $token]);
    }

    /**
     * Check apakah email sudah terverifikasi untuk user
     */
    public function isEmailVerified(int $userId, string $email): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT id
            FROM {$this->table}
            WHERE user_id = :user_id
            AND email = :email
            AND is_verified = 1
            AND deleted_at IS NULL
        ");

        $stmt->execute([
            ':user_id' => $userId,
            ':email' => $email
        ]);

        return (bool)$stmt->fetch();
    }

    /**
     * Dapatkan verifikasi terakhir user
     */
    public function getLatestVerification(int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM {$this->table}
            WHERE user_id = :user_id
            AND is_verified = 1
            AND deleted_at IS NULL
            ORDER BY verified_at DESC
            LIMIT 1
        ");

        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Hapus token yang expired
     */
    public function cleanupExpiredTokens(): int
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM {$this->table}
            WHERE expires_at < NOW()
            AND is_verified = 0
        ");

        $stmt->execute();
        return $this->pdo->lastRowCount();
    }
}
