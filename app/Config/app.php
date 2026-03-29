<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Application Configuration — Load .env dan Define Konstanta
 * ═══════════════════════════════════════════════════════════════════════════
 * File ini di-load pertama kali oleh public/index.php
 *
 * Tugas:
 * 1. Parse file .env
 * 2. Define konstanta aplikasi
 * 3. Set timezone
 * 4. Set error reporting berdasarkan environment
 * ═══════════════════════════════════════════════════════════════════════════
 */

/**
 * Load Environment Variables dari file .env
 *
 * Format .env:
 * KEY=value
 * KEY="value with spaces"
 * KEY='value with spaces'
 * # Comment line
 *
 * @param  string $path Path ke file .env
 * @return void
 */
function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        throw new Exception(".env file not found: {$path}");
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        // Skip komentar
        $line = trim($line);
        if (empty($line) || str_starts_with($line, '#')) {
            continue;
        }

        // Parse KEY=VALUE
        if (strpos($line, '=') === false) {
            continue;
        }

        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Hilangkan quote jika ada
        if (preg_match('/^(["\'])(.*)(\1)$/', $value, $matches)) {
            $value = $matches[2];
        }

        // Set ke $_ENV dan putenv
        $_ENV[$key] = $value;
        putenv("{$key}={$value}");
    }
}

// ── Load .env File ──────────────────────────────────────────────────────────
loadEnv(ROOT_PATH . '/.env');

// ── Define Application Constants ────────────────────────────────────────────

// Application
if (!defined('APP_NAME')) {
    define('APP_NAME', $_ENV['APP_NAME'] ?? 'Sistem Manajemen Sekolah');
}
if (!defined('APP_ENV')) {
    define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');
}
if (!defined('APP_URL')) {
    $configuredAppUrl = trim($_ENV['APP_URL'] ?? '');
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? ('localhost' . (!empty($_ENV['APP_PORT']) ? ':' . $_ENV['APP_PORT'] : ''));

    define(
        'APP_URL',
        $configuredAppUrl !== ''
            ? rtrim($configuredAppUrl, '/')
            : (($isHttps ? 'https' : 'http') . '://' . $host)
    );
}
if (!defined('APP_URL_LAN')) {
    define('APP_URL_LAN', $_ENV['APP_URL_LAN'] ?? '');
}
if (!defined('APP_PORT')) {
    define('APP_PORT', $_ENV['APP_PORT'] ?? '8902');
}
if (!defined('SERVER_IP')) {
    define('SERVER_IP', $_ENV['SERVER_IP'] ?? '127.0.0.1');
}
define('APP_SESSION_NAME', $_ENV['APP_SESSION_NAME'] ?? 'sekolah_session');

// Database
if (!defined('DB_HOST')) {
    define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', $_ENV['DB_PORT'] ?? '3306');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', $_ENV['DB_NAME'] ?? 'sekolah_db');
}
if (!defined('DB_USER')) {
    define('DB_USER', $_ENV['DB_USER'] ?? 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', $_ENV['DB_PASS'] ?? 'Dvqfgjv9aWnkxxt');
}

// Storage & Upload
if (!defined('STORAGE_PATH')) {
    define('STORAGE_PATH', ROOT_PATH . '/storage');
}
if (!defined('UPLOAD_PATH')) {
    define('UPLOAD_PATH', $_ENV['UPLOAD_PATH'] ?? STORAGE_PATH . '/uploads');
}
if (!defined('UPLOAD_MAX_SIZE')) {
    define('UPLOAD_MAX_SIZE', (int)($_ENV['UPLOAD_MAX_SIZE'] ?? 5242880)); // 5MB default
}

// Logs
if (!defined('LOG_PATH')) {
    define('LOG_PATH', $_ENV['LOG_PATH'] ?? STORAGE_PATH . '/logs');
}
if (!defined('LOG_LEVEL')) {
    define('LOG_LEVEL', $_ENV['LOG_LEVEL'] ?? 'error'); // error, warning, info, debug
}

// ── Timezone Setting ────────────────────────────────────────────────────────
date_default_timezone_set('Asia/Jakarta');

// ── Error Reporting Berdasarkan Environment ─────────────────────────────────
if (APP_ENV === 'development') {
    // Development: tampilkan semua error
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    ini_set('log_errors', '1');
    ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');
} else {
    // Production: log saja, jangan tampilkan
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');
}

// ── Helper Function untuk Generate URL ──────────────────────────────────────

/**
 * Generate URL relatif dari BASE_URL
 *
 * @param  string $path Path relatif, contoh: '/dashboard' atau 'siswa/tambah'
 * @return string Full URL dengan BASE_URL
 */
function url(string $path = ''): string
{
    $baseUrl = APP_URL;
    $path = ltrim($path, '/');
    return rtrim($baseUrl, '/') . '/' . $path;
}

/**
 * Generate URL untuk akses dari LAN (mesin lain di jaringan lokal)
 *
 * Jika APP_URL_LAN di-set di .env, gunakan itu.
 * Jika tidak, fallback ke APP_URL.
 *
 * @param  string $path Path relatif, contoh: '/dashboard'
 * @return string Full URL dengan APP_URL_LAN atau APP_URL
 */
function urlLan(string $path = ''): string
{
    $baseUrl = APP_URL_LAN ?: APP_URL;
    $path = ltrim($path, '/');
    return rtrim($baseUrl, '/') . '/' . $path;
}

/**
 * Smart URL generator — detect current Host header dan gunakan URL yang sesuai
 * 
 * GUNA: Ketika user akses via IP address (192.168.0.100), redirect harus ke IP address juga
 * (bukan localhost), agar HP di network yang berbeda tetap bisa akses.
 * 
 * LOGIC:
 * 1. Cek HTTP_HOST dari request (apa yang user ketik di browser)
 * 2. Jika mengandung 'localhost' atau '127.0.0.1' → gunakan APP_URL (localhost)
 * 3. Jika mengandung IP address (misal 192.168.0.100) → coba match dengan APP_URL_LAN
 * 4. Fallback ke APP_URL jika tidak bisa detect
 * 
 * @param  string $path Path relatif, contoh: '/login' atau '/qr-scan?token=xyz'
 * @return string Full URL dengan host yang sesuai
 */
function urlCurrent(string $path = ''): string
{
    $path = ltrim($path, '/');
    
    // Get current Host dari request header
    $httpHost = $_SERVER['HTTP_HOST'] ?? '';
    
    // Extract protocol (http/https) dari request
    $scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    
    // DEBUG LOG
    error_log('[urlCurrent] HTTP_HOST=' . $httpHost . ', path=' . $path . ', APP_URL=' . APP_URL . ', APP_URL_LAN=' . (APP_URL_LAN ?? 'NOT_SET'));
    
    // Check apakah current access menggunakan localhost
    if (strpos($httpHost, 'localhost') !== false || strpos($httpHost, '127.0.0.1') !== false) {
        // User akses via localhost → gunakan APP_URL
        $baseUrl = APP_URL;
        error_log('[urlCurrent] DETECTED: localhost → using APP_URL=' . $baseUrl);
    } else if (APP_URL_LAN && (strpos($httpHost, '192.168') !== false || strpos($httpHost, '10.') !== false || strpos($httpHost, '172.') !== false)) {
        // User akses via IP address di private range → gunakan APP_URL_LAN
        $baseUrl = APP_URL_LAN;
        error_log('[urlCurrent] DETECTED: private IP → using APP_URL_LAN=' . $baseUrl);
    } else {
        // Default ke APP_URL
        $baseUrl = APP_URL;
        error_log('[urlCurrent] DEFAULT: using APP_URL=' . $baseUrl);
    }
    
    $fullUrl = rtrim($baseUrl, '/') . '/' . $path;
    error_log('[urlCurrent] RETURN: ' . $fullUrl);
    return $fullUrl;
}

/**
 * Generate URL untuk asset (css, js, img) dengan cache busting
 *
 * @param  string $path Path relatif ke public/assets/, contoh: 'css/app.css'
 * @return string Full URL ke asset
 */
function asset(string $path = ''): string
{
    $assetPath = 'assets/' . ltrim($path, '/');
    // SMART HOST DETECTION: use urlCurrent() instead of url()
    // So HP gets 192.168.0.100/assets/... instead of localhost/assets/...
    $url = urlCurrent($assetPath);

    // Tambahkan cache-busting parameter untuk file JS dan CSS
    if (preg_match('/\.(js|css)$/', $path)) {
        // Gunakan file modification time jika file ada
        $filePath = ROOT_PATH . '/public/' . $assetPath;
        if (file_exists($filePath)) {
            $mtime = filemtime($filePath);
            $url .= '?v=' . $mtime;
        }
    }

    return $url;
}

/**
 * Generate URL untuk foto profil/guru dengan proper path handling
 * Handles multiple storage formats and normalizes them
 *
 * @param  string $fotoField Foto field value from database (could be filename or path)
 * @param  string $defaultType Type of foto: 'guru', 'siswa', etc. (used as fallback)
 * @return string Full URL ke foto, or empty string if no foto
 */
function fotoUrl(string $fotoField = '', string $defaultType = 'guru'): string
{
    if (empty($fotoField)) {
        return '';
    }

    // SMART HOST DETECTION: use urlCurrent() instead of APP_URL
    $baseUrl = urlCurrent('');

    // If foto already contains a full path starting with /uploads, prepend base URL
    if (str_starts_with($fotoField, '/uploads/')) {
        return $baseUrl . $fotoField;
    }

    // Check if it has /uploads in the middle (e.g., "uploads/profile/foto.jpg")
    if (str_contains($fotoField, '/uploads/')) {
        return $baseUrl . '/' . ltrim($fotoField, '/');
    }

    // Otherwise, assume it's just a filename and construct the path based on type
    return $baseUrl . '/uploads/foto_' . $defaultType . '/' . $fotoField;
}
