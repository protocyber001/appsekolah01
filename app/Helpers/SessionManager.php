<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * SessionManager — Helper untuk Access Session Info
 * ═══════════════════════════════════════════════════════════════════════════
 * Menyediakan methods untuk access session data dengan aman.
 *
 * Usage:
 * - SessionManager::getDeviceType()  → 'mobile'|'desktop'|'tablet'
 * - SessionManager::isSmartphone()   → bool
 * - SessionManager::getSessionTimeout() → 3600|21600 (detik)
 * - SessionManager::getSessionExpiry() → Datetime ketika session akan expire
 * ═══════════════════════════════════════════════════════════════════════════
 */

class SessionManager
{
    /**
     * Get device type dari session
     *
     * @return string 'mobile'|'desktop'|'tablet'
     */
    public static function getDeviceType(): string
    {
        if (!isset($_SESSION['device_info'])) {
            return 'unknown';
        }

        $info = $_SESSION['device_info'];
        
        if ($info['is_smartphone']) {
            return 'smartphone';
        }
        if ($info['is_tablet']) {
            return 'tablet';
        }
        if ($info['is_desktop']) {
            return 'desktop';
        }

        return 'unknown';
    }

    /**
     * Check apakah user login dari smartphone
     *
     * @return bool
     */
    public static function isSmartphone(): bool
    {
        return $_SESSION['device_smartphone'] ?? false;
    }

    /**
     * Check apakah user login dari mobile (smartphone/tablet)
     *
     * @return bool
     */
    public static function isMobile(): bool
    {
        return $_SESSION['device_mobile'] ?? false;
    }

    /**
     * Get device info yang disimpan di session
     *
     * @return array|null
     */
    public static function getDeviceInfo(): ?array
    {
        return $_SESSION['device_info'] ?? null;
    }

    /**
     * Get session timeout duration (dalam detik)
     * Baca dari database settings jika login sudah terjadi (PengaturanModel available)
     *
     * @return int 3600 (desktop) atau 21600 (smartphone)
     */
    public static function getSessionTimeout(): int
    {
        // Smartphone = 6 jam = 21600 detik
        // Desktop = 1 jam = 3600 detik
        // Coba baca dari database settings
        if (class_exists('PengaturanModel')) {
            $pengaturanModel = new PengaturanModel();
            $timeouts = $pengaturanModel->getSessionTimeouts();
            return self::isSmartphone() ? $timeouts['smartphone'] : $timeouts['desktop'];
        }
        
        // Fallback ke default jika model tidak available
        return self::isSmartphone() ? 21600 : 3600;
    }

    /**
     * Get formatted session timeout
     *
     * @return string Contoh: "6 jam" atau "1 jam"
     */
    public static function getSessionTimeoutFormatted(): string
    {
        $seconds = self::getSessionTimeout();
        
        if ($seconds === 21600) {
            return '6 jam';
        }
        if ($seconds === 3600) {
            return '1 jam';
        }

        // Fallback
        if ($seconds >= 3600) {
            $hours = intdiv($seconds, 3600);
            return $hours . ' jam';
        }

        $minutes = intdiv($seconds, 60);
        return $minutes . ' menit';
    }

    /**
     * Get session expiry datetime
     *
     * Dihitung dari last_activity + session timeout
     *
     * @return string|null Datetime format 'Y-m-d H:i:s' atau null jika tidak ada session
     */
    public static function getSessionExpiry(): ?string
    {
        if (!isset($_SESSION['last_activity'])) {
            return null;
        }

        $lastActivity = (int)$_SESSION['last_activity'];
        $timeout = self::getSessionTimeout();
        $expiryTime = $lastActivity + $timeout;

        return date('Y-m-d H:i:s', $expiryTime);
    }

    /**
     * Get sisa waktu session (dalam detik)
     *
     * @return int Sisa waktu dalam detik, atau 0 jika sudah expired
     */
    public static function getSessionTimeRemaining(): int
    {
        if (!isset($_SESSION['last_activity'])) {
            return 0;
        }

        $lastActivity = (int)$_SESSION['last_activity'];
        $timeout = self::getSessionTimeout();
        $expiryTime = $lastActivity + $timeout;
        $remaining = $expiryTime - time();

        return max(0, $remaining);
    }

    /**
     * Get sisa waktu session dalam format readable
     *
     * @return string Contoh: "4 jam 30 menit" atau "Expired"
     */
    public static function getSessionTimeRemainingFormatted(): string
    {
        $remaining = self::getSessionTimeRemaining();

        if ($remaining <= 0) {
            return 'Expired';
        }

        $hours = intdiv($remaining, 3600);
        $minutes = intdiv($remaining % 3600, 60);

        if ($hours > 0) {
            return $hours . ' jam ' . $minutes . ' menit';
        }

        return $minutes . ' menit';
    }

    /**
     * Get session info dalam array untuk dashboard/debugging
     *
     * @return array
     */
    public static function getSessionInfo(): array
    {
        return [
            'device_type' => self::getDeviceType(),
            'is_smartphone' => self::isSmartphone(),
            'is_mobile' => self::isMobile(),
            'session_timeout' => self::getSessionTimeout(),
            'session_timeout_formatted' => self::getSessionTimeoutFormatted(),
            'session_expiry' => self::getSessionExpiry(),
            'session_time_remaining' => self::getSessionTimeRemaining(),
            'session_time_remaining_formatted' => self::getSessionTimeRemainingFormatted(),
            'device_info' => self::getDeviceInfo(),
        ];
    }

    /**
     * Log session info untuk debugging
     *
     * @return void
     */
    public static function logSessionInfo(): void
    {
        $info = self::getSessionInfo();
        error_log('[SESSION INFO] ' . json_encode($info, JSON_UNESCAPED_UNICODE));
    }
}
