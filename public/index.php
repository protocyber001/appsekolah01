<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Front Controller — Sistem Manajemen Sekolah
 * ═══════════════════════════════════════════════════════════════════════════
 * Entry point untuk seluruh aplikasi.
 * Semua request dari Apache direwrite ke file ini via .htaccess
 * 
 * ATURAN KETAT:
 * ✗ DILARANG ada query SQL di file ini
 * ✗ DILARANG ada logika bisnis
 * ✗ DILARANG ada HTML output
 * ✗ DILARANG ada koneksi MySQL langsung
 * ✓ Hanya bootstrapping: autoloader, config, routing
 * ═══════════════════════════════════════════════════════════════════════════
 */

// Start output buffering — Safety net agar stray output (BOM, notice, warning)
// tidak merusak JSON API response. Dibersihkan oleh Response::json() via ob_clean().
ob_start();

// ── 1. Define Path Konstanta ────────────────────────────────────────────────
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');
define('PUBLIC_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'public');
define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');

// ── 1b. Load Composer Autoloader untuk third-party libraries ────────────────
$autoloadPath = ROOT_PATH . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

// ── 2. Load Environment & App Config ────────────────────────────────────────
require_once APP_PATH . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'app.php';

// ── 3. Autoloader untuk Class di app/ ───────────────────────────────────────
spl_autoload_register(function ($className) {
    // Namespace separator → directory separator
    $className = str_replace('\\', DIRECTORY_SEPARATOR, $className);
    
    $paths = [
        APP_PATH . DIRECTORY_SEPARATOR . 'Controllers' . DIRECTORY_SEPARATOR . $className . '.php',
        APP_PATH . DIRECTORY_SEPARATOR . 'Models' . DIRECTORY_SEPARATOR . $className . '.php',
        APP_PATH . DIRECTORY_SEPARATOR . 'Core' . DIRECTORY_SEPARATOR . $className . '.php',
        APP_PATH . DIRECTORY_SEPARATOR . 'Middleware' . DIRECTORY_SEPARATOR . $className . '.php',
        APP_PATH . DIRECTORY_SEPARATOR . 'Helpers' . DIRECTORY_SEPARATOR . $className . '.php',
        APP_PATH . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . $className . '.php',
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// ── 4. Session Setup dengan Opsi Keamanan ───────────────────────────────────
session_start([
    'name'            => APP_SESSION_NAME,   // Custom session name dari konstanta
    'cookie_httponly' => true,               // Cegah XSS akses cookie via JavaScript
    'cookie_secure'   => true,               // Hanya kirim cookie via HTTPS
    'cookie_samesite' => 'Lax',              // Cegah CSRF via cross-site request
    'use_strict_mode' => true,               // Reject session ID dari browser
    'use_only_cookies' => true,              // Jangan pakai session ID dari URL
]);

// Generate CSRF token jika belum ada
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ── 5. Load Database Config (LAZY: tidak buat koneksi sekarang) ────────────
// Database config di-load tapi koneksi baru dibuat saat Model pertama kali dipanggil
// TIDAK ada query atau koneksi di file ini
require_once APP_PATH . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'database.php';

// ── 6. Load Routes & Dispatch ───────────────────────────────────────────────
require_once APP_PATH . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'routes.php';

// Get URL dari query string (dikirim oleh .htaccess)
$url = $_GET['url'] ?? '/';

// Dispatch ke Controller yang sesuai
Router::dispatch($url);
