<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * RateLimitHelper — Rate Limiting untuk API Endpoints
 * ═══════════════════════════════════════════════════════════════════════════
 * Prevent abuse dengan membatasi jumlah request per user per waktu tertentu.
 *
 * Menggunakan $_SESSION untuk tracking (per-user per-session).
 * Untuk production, gunakan Redis atau database untuk distributed rate limiting.
 * ═══════════════════════════════════════════════════════════════════════════
 */
class RateLimitHelper
{
    /**
     * Check apakah user sudah exceed rate limit
     *
     * @param string $key Identifier (misal: 'qr_generate', 'api_login', dst)
     * @param int $maxAttempts Max attempts allowed dalam window (default: 10)
     * @param int $windowSeconds Time window dalam detik (default: 60)
     *
     * @return array ['allowed' => bool, 'remaining' => int, 'reset_at' => unix_timestamp]
     */
    public static function checkRateLimit(
        string $key,
        int $maxAttempts = 10,
        int $windowSeconds = 60,
    ): array {
        // Initialize session storage
        if (!isset($_SESSION['rate_limit'])) {
            $_SESSION['rate_limit'] = [];
        }

        $now = time();
        $limitKey = "rl_{$key}";
        // Get current limit data
        $limitData = $_SESSION['rate_limit'][$limitKey] ?? null;
        // Check apakah window masih berlaku
        if ($limitData && $limitData['reset_at'] > $now) {
            // Window masih valid
            $attempts = $limitData['attempts'];
            $resetAt = $limitData['reset_at'];
        } else {
            // Window sudah expired, reset
            $attempts = 0;
            $resetAt = $now + $windowSeconds;
        }

        // Check if allowed
        $allowed = $attempts < $maxAttempts;
        $remaining = max(0, $maxAttempts - $attempts);
        // Increment counter
        if ($allowed) {
            $attempts++;
        }

        // Update session
        $_SESSION['rate_limit'][$limitKey] = [
            'attempts' => $attempts,
            'reset_at' => $resetAt,
        ];
        return [
            'allowed' => $allowed,
            'remaining' => $remaining,
            'reset_at' => $resetAt,
            'reset_in_seconds' => max(0, $resetAt - $now),
        ];
    }

    /**
     * Reset rate limit untuk key tertentu
     *
     * @param string $key Identifier
     */
    public static function resetRateLimit(string $key): void
    {
        $limitKey = "rl_{$key}";
        if (isset($_SESSION['rate_limit'][$limitKey])) {
            unset($_SESSION['rate_limit'][$limitKey]);
        }
    }

    /**
     * Get current rate limit status (tanpa increment)
     * Untuk display info kepada user
     *
     * @param string $key Identifier
     * @param int $maxAttempts Max attempts
     * @param int $windowSeconds Time window
     *
     * @return array Status saat ini
     */
    public static function getStatus(
        string $key,
        int $maxAttempts = 10,
        int $windowSeconds = 60,
    ): array {
        $now = time();
        $limitKey = "rl_{$key}";
        $limitData = $_SESSION['rate_limit'][$limitKey] ?? null;
        if ($limitData && $limitData['reset_at'] > $now) {
            $attempts = $limitData['attempts'];
            $resetAt = $limitData['reset_at'];
        } else {
            $attempts = 0;
            $resetAt = $now + $windowSeconds;
        }

        return [
            'attempts' => $attempts,
            'max_attempts' => $maxAttempts,
            'remaining' => max(0, $maxAttempts - $attempts),
            'reset_at' => $resetAt,
            'reset_in_seconds' => max(0, $resetAt - $now),
            'percentage' => round(($attempts / $maxAttempts) * 100),
        ];
    }

    /**
     * Cleanup old rate limit entries dari session
     * Jalankan secara periodic (misal di logout atau session cleanup)
     */
    public static function cleanup(): void
    {
        if (!isset($_SESSION['rate_limit'])) {
            return;
        }

        $now = time();
        $toDelete = [];
        foreach ($_SESSION['rate_limit'] as $key => $data) {
            // Hapus entry yang sudah expired lebih dari 2 jam
            if ($data['reset_at'] < ($now - 7200)) {
                $toDelete[] = $key;
            }
        }

        foreach ($toDelete as $key) {
            unset($_SESSION['rate_limit'][$key]);
        }
    }
}
