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

// ── 2b. Load Helper Functions ────────────────────────────────────────────────
// Global helper functions: activity_log(), log_error(), url(), urlCurrent(), sanitize()
require_once APP_PATH . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'helpers.php';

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

// ── 4. Determine Session Lifetime Based on Device Type (SEBELUM session_start()) ────
// Teknik device detection HARUS dilakukan SEBELUM session_start()
// agar gc_maxlifetime bisa diset dengan benar di session config
$deviceDetector = new DeviceDetector();
$isSmartphone = $deviceDetector->isSmartphone();

// Tentukan timeout default berdasarkan device type
// - Smartphone: 6 jam (21600 detik)
// - Desktop: 1 jam (3600 detik)
$sessionLifetime = $isSmartphone ? 21600 : 3600;

// ⚠️ PENTING: Jika database sudah siap, baca konfigurasi dari settings
// Jika database belum siap atau error, gunakan default di atas
try {
    if (class_exists('PengaturanModel')) {
        $pengaturanModel = new PengaturanModel();
        $settings = $pengaturanModel->getSessionTimeouts();
        $sessionLifetime = $isSmartphone ? 
            $settings['smartphone'] : 
            $settings['desktop'];
    }
} catch (Exception $e) {
    // Fallback ke default jika DB error (database belum terhubung, etc)
    $sessionLifetime = $isSmartphone ? 21600 : 3600;
}

$cookieLifetime = $sessionLifetime;

// ── 5. Session Setup dengan Opsi Keamanan ───────────────────────────────────
// ✓ PENTING: gc_maxlifetime harus diset DI SINI sebelum session_start()
// ✗ JANGAN coba set dengan ini_set() SETELAH session_start() — ini akan error!
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start([
        'name'              => APP_SESSION_NAME,   // Custom session name dari konstanta
        'cookie_httponly'   => true,               // Cegah XSS akses cookie via JavaScript
        'cookie_secure'     => true,               // Hanya kirim cookie via HTTPS
        'cookie_samesite'   => 'Lax',              // Cegah CSRF via cross-site request
        'cookie_lifetime'   => $cookieLifetime,    // Cookie lifetime (detik) — 0 = session cookie
        'use_strict_mode'   => true,               // Reject session ID dari browser
        'use_only_cookies'  => true,               // Jangan pakai session ID dari URL
        'gc_maxlifetime'    => $sessionLifetime,   // ✓ Session lifetime diset dengan benar
    ]);
}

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
