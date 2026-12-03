<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Global Helper Functions
 * ═══════════════════════════════════════════════════════════════════════════
 * Functions yang dapat dipanggil dari mana saja dalam aplikasi
 */

/**
 * Log activity untuk audit trail
 *
 * @param string $action Nama aksi (create, update, delete, login, logout, etc)
 * @param string $module Modul/tabel yang diakses (siswa, guru, kelas, etc)
 * @param int|null $entityId ID dari entity yang diakses
 * @param string|null $oldValue Nilai sebelumnya (untuk update)
 * @param string|null $newValue Nilai sesudahnya (untuk update)
 * @param array|null $metadata Data tambahan dalam format array
 *
 * @return void
 */
function activity_log(
    string $action,
    string $module,
    ?int $entityId = null,
    ?string $oldValue = null,
    ?string $newValue = null,
    ?array $metadata = null
): void {
    try {
        $userId = $_SESSION['user']['id'] ?? null;
        $userRole = $_SESSION['user']['role'] ?? null;
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        // Konversi metadata ke JSON jika ada
        $metadataJson = $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null;

        // Log ke file (audit ringan)
        $timestamp = date('Y-m-d H:i:s');
        error_log('[' . $timestamp . '] ACTION: ' . $action . '| MODULE: ' . $module . '| ENTITY: '
            . $entityId . '| USER: ' . $userId . '(' . $userRole . ') | IP: ' . $ipAddress);

        // Persist ke tabel activity_log (audit trail permanen) via ActivityLogger.
        // oldValue/newValue (string) dibungkus agar sesuai kolom data_lama/data_baru.
        ActivityLogger::log(
            $action,
            $module,
            $entityId,
            $oldValue !== null ? ['nilai' => $oldValue] : null,
            $newValue !== null ? ['nilai' => $newValue] : null,
            $metadata !== null ? (string) json_encode($metadata, JSON_UNESCAPED_UNICODE) : ''
        );
    } catch (Exception $e) {
        error_log('Activity log error: ' . $e->getMessage());
    }
}

/**
 * Log error untuk debugging
 *
 * @param string $message Pesan error
 * @param int|null $code Error code (optional)
 *
 * @return void
 */
function log_error(string $message, ?int $code = null): void
{
    try {
        $timestamp = date('Y-m-d H:i:s');
        $userId = $_SESSION['user']['id'] ?? 'unknown';
        $url = $_SERVER['REQUEST_URI'] ?? 'unknown';

        $logMessage = "[{$timestamp}] ERROR";
        if ($code) {
            $logMessage .= " (Code: {$code})";
        }
        $logMessage .= " | User: {$userId} | URL: {$url} | Message: {$message}";

        error_log($logMessage);
    } catch (Exception $e) {
        error_log('Log error function error: ' . $e->getMessage());
    }
}

/**
 * Generate URL dengan smart host detection (localhost vs IP)
 *
 * @param string $path Path relatif (e.g., '/dashboard', 'siswa/edit', etc)
 *
 * @return string URL lengkap
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');

    // Remove /index.php jika ada di path
    if (strpos($path, 'index.php') === 0) {
        $path = substr($path, strlen('index.php'));
        $path = ltrim($path, '/');
    }

    // Selalu ikuti origin request aktif (localhost / IP LAN)
    // agar URL form/upload tidak hardcoded ke host lain.
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '';

    $baseUrl = !empty($host)
        ? $scheme . '://' . $host
        : (defined('APP_URL') ? APP_URL : '');

    return rtrim($baseUrl, '/') . '/' . $path;
}

/**
 * Generate URL dengan smart host detection (sama dengan url() tapi lebih eksplisit)
 * Gunakan untuk asset yang perlu akses dari device yang berbeda
 *
 * @param string $path Path relatif
 *
 * @return string URL dengan smart host detection
 */
function urlCurrent(string $path = ''): string
{
    $path = ltrim($path, '/');

    // Ikuti host aktif request saat ini.
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '';

    $baseUrl = !empty($host)
        ? $scheme . '://' . $host
        : (defined('APP_URL') ? APP_URL : '');

    return rtrim($baseUrl, '/') . '/' . $path;
}

/**
 * Sanitize input untuk mencegah XSS
 *
 * @param string|array $input Input yang akan di-sanitize
 *
 * @return string|array Input yang sudah aman
 */
function sanitize($input)
{
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }

    return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
}
