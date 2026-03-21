<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * DeviceDetector Helper — Detect Device Type (Mobile/Desktop)
 * ═══════════════════════════════════════════════════════════════════════════
 * Gunakan untuk mengidentifikasi apakah user login dari smartphone/tablet
 * atau dari desktop/laptop.
 *
 * Fitur:
 * - Detect mobile/smartphone berdasarkan User-Agent
 * - Detect specific OS (iOS, Android, Windows, Mac, Linux)
 * - Detect browser type
 * ═══════════════════════════════════════════════════════════════════════════
 */

class DeviceDetector
{
    /**
     * User-Agent dari $_SERVER['HTTP_USER_AGENT']
     * @var string
     */
    private static string $userAgent = '';

    /**
     * Initialize dengan User-Agent (untuk testing)
     *
     * @param string|null $userAgent Jika null, gunakan dari $_SERVER
     * @return void
     */
    public static function setUserAgent(?string $userAgent = null): void
    {
        if ($userAgent !== null) {
            self::$userAgent = $userAgent;
        } else {
            self::$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        }
    }

    /**
     * Get current User-Agent
     *
     * @return string
     */
    public static function getUserAgent(): string
    {
        if (empty(self::$userAgent)) {
            self::$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        }
        return self::$userAgent;
    }

    /**
     * Check if request comes from mobile device (smartphone/tablet)
     *
     * @return bool True jika dari mobile, false jika desktop
     */
    public static function isMobile(): bool
    {
        $ua = self::getUserAgent();
        
        // Pattern untuk mendeteksi mobile/smartphone
        $mobileKeywords = [
            'Android',
            'iPhone',
            'iPod',
            'iPad',
            'Windows Phone',
            'BlackBerry',
            'ZuneWP7',
            'IEMobile',
            'webOS',
            'CriOS',        // Chrome on iOS
            'FxiOS',        // Firefox on iOS
            'Opera Mobi',
            'Opera Mini',
            'Silk',         // Kindle
            'Googlebot-Mobile',
        ];

        foreach ($mobileKeywords as $keyword) {
            if (stripos($ua, $keyword) !== false) {
                return true;
            }
        }

        // Additional pattern untuk detect mobile
        // Lihat: https://www.useragentstring.com
        if (preg_match('/(mobile|tablet|phone|android|iphone|ipad)/i', $ua)) {
            return true;
        }

        return false;
    }

    /**
     * Check if request is from smartphone (NOT tablet)
     *
     * Perbedaan:
     * - Smartphone: iPhone, Pixel, Samsung Galaxy, etc.
     * - Tablet: iPad, Android Tablet, etc.
     *
     * @return bool
     */
    public static function isSmartphone(): bool
    {
        $ua = self::getUserAgent();

        // Exclude tablet patterns
        if (self::isTablet()) {
            return false;
        }

        // Check smartphone patterns
        $smartphoneKeywords = [
            'Android.*Mobile',
            'iPhone',
            'iPod',
            'Windows Phone',
            'BlackBerry',
            'ZuneWP7',
        ];

        foreach ($smartphoneKeywords as $pattern) {
            if (preg_match('/' . $pattern . '/i', $ua)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if request is from tablet
     *
     * @return bool
     */
    public static function isTablet(): bool
    {
        $ua = self::getUserAgent();

        $tabletKeywords = [
            'iPad',
            'Android' => true,
            'Silk',
            'PlayBook',
            'TouchPad',
            'Kindle',
        ];

        // iPad is definitely a tablet
        if (stripos($ua, 'iPad') !== false) {
            return true;
        }

        // Android tablets usually have specific keywords
        if (stripos($ua, 'Android') !== false) {
            // Exclude Android Mobile devices
            if (stripos($ua, 'Mobile') === false) {
                return true;
            }
        }

        // Kindle and other e-readers
        if (preg_match('/(Silk|PlayBook|TouchPad|Kindle)/i', $ua)) {
            return true;
        }

        return false;
    }

    /**
     * Check if is desktop/PC
     *
     * @return bool
     */
    public static function isDesktop(): bool
    {
        return !self::isMobile();
    }

    /**
     * Get OS type
     *
     * @return string 'iOS'|'Android'|'Windows'|'Mac'|'Linux'|'Unknown'
     */
    public static function getOS(): string
    {
        $ua = self::getUserAgent();

        if (preg_match('/iPhone|iPad|iPod/i', $ua)) {
            return 'iOS';
        }
        if (preg_match('/Android/i', $ua)) {
            return 'Android';
        }
        if (preg_match('/Windows/i', $ua)) {
            return 'Windows';
        }
        if (preg_match('/Mac|Macintosh/i', $ua)) {
            return 'Mac';
        }
        if (preg_match('/Linux/i', $ua)) {
            return 'Linux';
        }

        return 'Unknown';
    }

    /**
     * Get browser type
     *
     * @return string 'Chrome'|'Safari'|'Firefox'|'Edge'|'IE'|'Opera'|'Unknown'
     */
    public static function getBrowser(): string
    {
        $ua = self::getUserAgent();

        if (preg_match('/Firefox/i', $ua)) {
            return 'Firefox';
        }
        if (preg_match('/Chrome/i', $ua)) {
            return 'Chrome';
        }
        if (preg_match('/Safari/i', $ua)) {
            return 'Safari';
        }
        if (preg_match('/Edge/i', $ua)) {
            return 'Edge';
        }
        if (preg_match('/MSIE|Trident/i', $ua)) {
            return 'IE';
        }
        if (preg_match('/Opera/i', $ua)) {
            return 'Opera';
        }

        return 'Unknown';
    }

    /**
     * Get device info as array
     *
     * @return array
     */
    public static function getInfo(): array
    {
        return [
            'user_agent' => self::getUserAgent(),
            'is_mobile' => self::isMobile(),
            'is_smartphone' => self::isSmartphone(),
            'is_tablet' => self::isTablet(),
            'is_desktop' => self::isDesktop(),
            'os' => self::getOS(),
            'browser' => self::getBrowser(),
        ];
    }
}
