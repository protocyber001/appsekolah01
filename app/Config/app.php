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
 * Format .env:
 * KEY=value
 * KEY="value with spaces"
 * KEY='value with spaces'
 * # Comment line
 *
 * @param string $path Path ke file .env
 *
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
    $host = $_SERVER['HTTP_HOST'] ?? ('localhost'
        . (!empty($_ENV['APP_PORT']) ? ':'
        . $_ENV['APP_PORT'] : ''));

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
    define('APP_PORT', $_ENV['APP_PORT'] ?? '8903');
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
    define('UPLOAD_MAX_SIZE', (int) ($_ENV['UPLOAD_MAX_SIZE'] ?? 5242880)); // 5MB default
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
// NOTE: url() function is defined in app/Config/helpers.php (dengan LAN detection)
// urlLan() kept here untuk backward compatibility

/**
 * Generate URL untuk akses dari LAN (mesin lain di jaringan lokal)
 * Jika APP_URL_LAN di-set di .env, gunakan itu.
 * Jika tidak, fallback ke APP_URL.
 *
 * @param string $path Path relatif, contoh: '/dashboard'
 *
 * @return string Full URL dengan APP_URL_LAN atau APP_URL
 */
function urlLan(string $path = ''): string
{
    $baseUrl = APP_URL_LAN ?: APP_URL;
    $path = ltrim($path, '/');
    return rtrim($baseUrl, '/') . '/' . $path;
}

// NOTE: urlCurrent() function is defined in app/Config/helpers.php (dengan smart host detection)

/**
 * Generate URL untuk asset (css, js, img) dengan cache busting
 *
 * @param string $path Path relatif ke public/assets/, contoh: 'css/app.css'
 *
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
 * @param string $fotoField Foto field value from database (could be filename or path)
 * @param string $defaultType Type of foto: 'guru', 'siswa', etc. (used as fallback)
 *
 * @return string Full URL ke foto, or empty string if no foto
 */
function fotoUrl(string $fotoField = '', string $defaultType = 'guru'): string
{
    if (empty($fotoField)) {
        return '';
    }

    $baseUrl = rtrim(urlCurrent(''), '/');
    $fallback = $baseUrl . '/assets/img/avatar-placeholder.png';

    $raw = trim($fotoField);
    if ($raw === '') {
        return $fallback;
    }

    // URL absolut dari storage eksternal
    if (preg_match('/^https?:\/\//i', $raw)) {
        return $raw;
    }

    // Normalisasi separator + double slash (kecuali schema URL)
    $normalized = str_replace('\\', '/', $raw);
    $normalized = preg_replace('#(?<!:)/{2,}#', '/', $normalized) ?? $normalized;

    // Jika value mengandung path uploads dalam bentuk apapun,
    // ambil dari kemunculan TERAKHIR untuk mencegah duplikasi
    // contoh rusak: /uploads/foto_siswa//uploads/foto_siswa/file.jpg
    $uploadsPos = strripos($normalized, 'uploads/');
    if ($uploadsPos !== false) {
        $relative = substr($normalized, $uploadsPos);
        $relative = ltrim($relative, '/');
        return $baseUrl . '/' . $relative;
    }

    // Selain itu anggap filename murni
    $filename = basename($normalized);
    if ($filename === '' || $filename === '.' || $filename === '..') {
        return $fallback;
    }

    return $baseUrl . '/uploads/foto_' . $defaultType . '/' . $filename;
}
