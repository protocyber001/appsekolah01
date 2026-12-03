<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * AuthController — Authentication & Session Management
 * ═══════════════════════════════════════════════════════════════════════════
 * Handle login, logout, dan session management.
 *
 * ATURAN:
 * - TIDAK ada query database langsung (gunakan UserModel)
 * - Password WAJIB pakai bcrypt (password_verify)
 * - Session regenerate setelah login sukses
 * - CSRF token divalidasi di setiap POST
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../Helpers/LoginAttemptTracker.php';
class AuthController extends Controller
{
    /**
     * Tampilkan halaman login
     * Route: GET / atau GET /login
     * Middleware: guest (redirect ke dashboard jika sudah login)
     */
    public function loginPage(): void
    {
        // Jika sudah login, redirect ke dashboard
        if ($this->authUser()) {
            $this->redirect('/dashboard');
        }

        // Clear any stale redirect_after_login yang mungkin pointing ke auth endpoints
        // Ini prevent infinite loop atau unwanted redirects after login
        if (isset($_SESSION['redirect_after_login'])) {
            $redirect = $_SESSION['redirect_after_login'];
            $excludePaths = ['/logout', '/login', '/api/qr-login', '/qr-scan'];

            foreach ($excludePaths as $path) {
                if ($redirect === $path || strpos($redirect, $path) === 0) {
                    error_log('[LOGIN PAGE] Clearing stale redirect_after_login: ' . $redirect);
                    unset($_SESSION['redirect_after_login']);
                    break;
                }
            }
        }

        $this->view('auth/login', [
            'title' => 'Login',
        ], ['qr-login']);
    }

    /**
     * Proses login
     * Route: POST /login
     * Middleware: guest
     */
    public function login(): void
    {
        // Validasi CSRF token
        $this->validateCsrf();
        $email = $this->getPost('email');
        $password = $this->getPost('password');
        $remember = $this->getPost('remember');
        // optional "Remember me"

        // Debug: Log login attempt
        error_log('[LOGIN ATTEMPT] Email: '
            . $email
            . ', Session redirect_after_login: '
            . ($redirectAfterLogin = $_SESSION['redirect_after_login'] ?? 'NOT SET'));

        // Validasi input
        if (empty($email) || empty($password)) {
            $_SESSION['flash_error'] = 'Email dan password wajib diisi.';
            error_log('[LOGIN FAILED] Empty credentials');
            $this->redirect('/login');
        }

        // Initialize LoginAttemptTracker
        $tracker = new LoginAttemptTracker();
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        // Check if account is locked (failed login attempts)
        $lockStatus = $tracker->isLocked($email, $clientIp);
        if ($lockStatus['locked']) {
            $_SESSION['flash_error'] = 'Akun Anda terkunci akibat terlalu banyak percobaan '
                . 'login gagal.'
                                       . 'Coba lagi setelah 15 menit atau gunakan QR Code Login.';
            // Log failed login attempt
            ActivityLogger::log(
                'login_blocked_locked',
                'auth',
                null,
                null,
                null,
                'Login attempt blocked - account locked: ' . $email
            );
            error_log('[LOGIN FAILED] Account locked: ' . $email);
            $this->redirect('/login');
            return;
        }

        // Cari user di database via UserModel
        $userModel = new UserModel();
        $user = $userModel->findByEmail($email);
        // Cek email
        if (!$user) {
            // Record failed attempt (email not found)
            $result = $tracker->recordFailedAttempt($email, $clientIp);
            if ($result['locked']) {
                $_SESSION['flash_error'] = 'Akun Anda terkunci akibat 3x percobaan login gagal.';
                ActivityLogger::log(
                    'login_locked',
                    'auth',
                    null,
                    null,
                    null,
                    'Account locked after 3 failed attempts: ' . $email
                );
            } else {
                $remaining = 3 - $result['attempts'];
                $_SESSION['flash_error'] = 'Email atau password salah. ('
                    . $remaining
                    . ' percobaan tersisa)';
            }
            error_log('[LOGIN FAILED] Email not found: ' . $email);
            $this->redirect('/login');
            return;
        }

        // Cek password (bcrypt verify)
        if (!password_verify($password, $user['password'])) {
            // Record failed attempt (password mismatch)
            $result = $tracker->recordFailedAttempt($email, $clientIp);
            if ($result['locked']) {
                $_SESSION['flash_error'] = 'Akun Anda terkunci akibat 3x percobaan login gagal.';
                ActivityLogger::log(
                    'login_locked',
                    'auth',
                    null,
                    null,
                    null,
                    'Account locked after 3 failed attempts: ' . $email
                );
            } else {
                $remaining = 3 - $result['attempts'];
                $_SESSION['flash_error'] = 'Email atau password salah. ('
                    . $remaining
                    . ' percobaan tersisa)';
            }
            error_log('[LOGIN FAILED] Password mismatch for: ' . $email);
            $this->redirect('/login');
            return;
        }

        // Cek status aktif
        if (!$user['is_active']) {
            $_SESSION['flash_error'] = 'Akun Anda tidak aktif. Hubungi administrator.';
            error_log('[LOGIN FAILED] User inactive: '
                . $email
                . ' (is_active = '
                . $user['is_active']
                . ')');
            $this->redirect('/login');
        }

        error_log('[LOGIN SUCCESS] User: ' . $email . ' (ID: ' . $user['id'] . ')');

        // Login berhasil - reset failed login attempts
        $tracker->resetAttempts($email, $clientIp);
        // Login berhasil - regenerate session ID untuk keamanan
        session_regenerate_id(true);

        // ── Detect device type (mobile/desktop) ──────────────────────────────────
        // Gunakan DeviceDetector untuk mendeteksi smartphone/tablet
        DeviceDetector::setUserAgent();
        $isMobile = DeviceDetector::isMobile();
        $isSmartphone = DeviceDetector::isSmartphone();

        // Simpan device info ke session
        $_SESSION['device_mobile'] = $isMobile;
        $_SESSION['device_smartphone'] = $isSmartphone;
        $_SESSION['device_info'] = [
            'user_agent' => DeviceDetector::getUserAgent(),
            'is_mobile' => $isMobile,
            'is_smartphone' => $isSmartphone,
            'is_tablet' => DeviceDetector::isTablet(),
            'is_desktop' => DeviceDetector::isDesktop(),
            'os' => DeviceDetector::getOS(),
            'browser' => DeviceDetector::getBrowser(),
        ];

        // Device info sudah tersimpan di $_SESSION
        // Session timeout sudah diset di public/index.php SEBELUM session_start()
        // ✓ JANGAN panggil ini_set() di sini — akan error "Session ini settings cannot be changed"
        error_log('[LOGIN DEVICE] Device type: ' . ($isMobile ? 'MOBILE' : 'DESKTOP')

                    . ' (smartphone: '
                    . ($isSmartphone ? 'yes' : 'no')
                    . '), session timeout auto-set sesuai device type');

        // Simpan data user ke session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = [
            'id' => $user['id'],
            'email' => $user['email'],
            'nama' => $user['nama_lengkap'],
            'nama_lengkap' => $user['nama_lengkap'],
            'role' => $user['role'],
        ];

        // Jika user adalah guru, cek apakah dia panitia PPDB
        if ($user['role'] === 'guru') {
            $panitiaModel = new PanitiaModel();
            if ($panitiaModel->isPanitia((int) $user['id'])) {
                $_SESSION['user']['ppdb_role'] = 'panitia_ppdb';
            }
        }

        $_SESSION['last_activity'] = time();
        // Update last_login di database
        $userModel->update($user['id'], ['last_login' => date('Y-m-d H:i:s')]);
        // Log login activity (manual login dengan email)
        ActivityLogger::login($user['id'], 'manual', $user['email']);
        $_SESSION['flash_success'] = 'Login berhasil! Selamat datang, '
            . htmlspecialchars($user['nama_lengkap'])
            . '.';

        // Redirect ke halaman yang diminta sebelum session habis (jika ada)
        // Fallback ke dashboard jika tidak ada
        if (isset($_SESSION['redirect_after_login']) && !empty($_SESSION['redirect_after_login'])) {
            $redirectUrl = $_SESSION['redirect_after_login'];
            unset($_SESSION['redirect_after_login']);
            error_log('[LOGIN REDIRECT] Redirecting to saved URL: ' . $redirectUrl);
            $this->redirect($redirectUrl);
        } else {
            error_log('[LOGIN REDIRECT] Redirecting to default dashboard');
            $this->redirect('/dashboard');
        }
    }

    /**
     * Logout dan hapus session
     * Route: GET /logout
     * Middleware: auth
     *
     * Setelah logout, user akan di-redirect ke halaman yang sedang diakses sebelum logout.
     * Contoh: logout dari /absensi/rekap → di-redirect ke /login → login → kembali ke
     * /absensi/rekap
     */
    public function logout(): void
    {
        // Capture user data sebelum session dihapus
        $userId = $_SESSION['user']['id'] ?? null;

        // Capture referer (halaman yang user visit sebelum klik logout)
        // Ini lebih akurat daripada REQUEST_URI yang selalu /logout
        $currentUrl = '/dashboard'; // default

        if (!empty($_SERVER['HTTP_REFERER'])) {
            $referer = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH);

            // Safety: Jangan set redirect_after_login ke endpoints auth/sensitif
            $excludePaths = ['/logout', '/login', '/api/qr-login', '/qr-scan'];
            $shouldExclude = false;

            foreach ($excludePaths as $path) {
                if ($referer === $path || strpos($referer, $path) === 0) {
                    $shouldExclude = true;
                    break;
                }
            }

            if (!$shouldExclude && !empty($referer)) {
                $currentUrl = $referer;
                error_log('[LOGOUT] Captured referer: ' . $referer . ' for post-login redirect');
            } else {
                error_log('[LOGOUT] Referer is auth endpoint, using default dashboard');
            }
        } else {
            error_log('[LOGOUT] No HTTP_REFERER, using default dashboard');
        }

        // Log logout activity SEBELUM session dihapus (ActivityLogger butuh akses session)
        if ($userId) {
            ActivityLogger::logout();
        }

        // Hapus semua session data
        session_unset();
        session_destroy();

        // Buat session baru dan set flash message + redirect URL
        session_start();
        $_SESSION['flash_info'] = 'Anda telah logout.';
        $_SESSION['redirect_after_login'] = $currentUrl;

        $this->redirect('/login');
    }

    /**
     * Get current CSRF token (for refreshing tokens dynamically)
     * Route: GET /api/csrf-token
     * Purpose: Allow clients to refresh CSRF token before form submission
     * This fixes stale token issues when session expires between form display and submit
     */
    public function getCsrfToken(): void
    {
        header('Content-Type: application/json');

        // Ensure CSRF token exists in session
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        exit(json_encode([
            'success' => true,
            'token' => $_SESSION['csrf_token'],
        ]));
    }

    /**
     * Process QR Code Login
     * Route: POST /login/process-qr
     * Middleware: guest (karena PC belum login saat call endpoint ini)
     *
     * Dipanggil setelah PC detect HP sudah confirm login
     *
     * NOTE: QR login BYPASS LoginAttemptTracker lock — akun tetap bisa login via QR
     *       meskipun terkunci karena 3x gagal login manual
     */
    public function processQr(): void
    {
        // Validasi CSRF
        $this->validateCsrf();
        $token = $this->getPost('token');
        if (empty($token)) {
            $this->json([
                'success' => false,
                'message' => 'Token tidak ditemukan',
            ], 400);
            return;
        }

        // Get QR login model
        $qrModel = new QrLoginModel();
        // Validasi token
        $session = $qrModel->getByToken($token);
        if (!$session) {
            $this->json([
                'success' => false,
                'message' => 'QR Code sudah kadaluarsa',
            ], 410);
            return;
        }

        // Check status = confirmed
        if ($session['status'] !== 'confirmed') {
            $this->json([
                'success' => false,
                'message' => 'QR Code belum dikonfirmasi atau sudah digunakan',
            ], 409);
            return;
        }

        // Get user dari database
        $userId = $session['user_id'];
        $userModel = new UserModel();
        $user = $userModel->findById($userId);
        if (!$user) {
            $this->json([
                'success' => false,
                'message' => 'User tidak ditemukan',
            ], 404);
            return;
        }

        // Check user aktif
        if (!$user['is_active']) {
            $this->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif',
            ], 403);
            return;
        }

        // Regenerate session ID untuk keamanan
        session_regenerate_id(true);

        // ── Detect device type (mobile/desktop) ──────────────────────────────────
        // Gunakan DeviceDetector untuk mendeteksi smartphone/tablet
        DeviceDetector::setUserAgent();
        $isMobile = DeviceDetector::isMobile();
        $isSmartphone = DeviceDetector::isSmartphone();

        // Simpan device info ke session
        $_SESSION['device_mobile'] = $isMobile;
        $_SESSION['device_smartphone'] = $isSmartphone;
        $_SESSION['device_info'] = [
            'user_agent' => DeviceDetector::getUserAgent(),
            'is_mobile' => $isMobile,
            'is_smartphone' => $isSmartphone,
            'is_tablet' => DeviceDetector::isTablet(),
            'is_desktop' => DeviceDetector::isDesktop(),
            'os' => DeviceDetector::getOS(),
            'browser' => DeviceDetector::getBrowser(),
        ];

        // Device info sudah tersimpan di $_SESSION
        // Session timeout sudah diset di public/index.php SEBELUM session_start()
        // ✓ JANGAN panggil ini_set() di sini — akan error "Session ini settings cannot be changed"
        error_log('[QR LOGIN DEVICE] Device type: ' . ($isMobile ? 'MOBILE' : 'DESKTOP')

                    . ' (smartphone: '
                    . ($isSmartphone ? 'yes' : 'no')
                    . '), session timeout auto-set sesuai device type');

        // Set session user (sama seperti login manual)
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = [
            'id' => $user['id'],
            'email' => $user['email'],
            'nama' => $user['nama_lengkap'],
            'role' => $user['role'],
        ];

        // Jika user guru adalah panitia PPDB, sinkronkan ke session.
        if ($user['role'] === 'guru') {
            $panitiaModel = new PanitiaModel();
            if ($panitiaModel->isPanitia((int) $user['id'])) {
                $_SESSION['user']['ppdb_role'] = 'panitia_ppdb';
            }
        }

        $_SESSION['last_activity'] = time();
        // Update last_login
        $userModel->update($user['id'], ['last_login' => date('Y-m-d H:i:s')]);
        // Reset failed login attempts (bypass lock with QR)
        $tracker = new LoginAttemptTracker();
        $tracker->resetAttempts($user['email'], $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        // Log QR login activity (via QR code)
        ActivityLogger::login($user['id'], 'qr', $user['email']);
        // Mark token sebagai expired (sudah digunakan)
        $qrModel->expireToken($token);
        // TODO: Log activity via activity_log table
        // $this->logActivity('QR_CODE_LOGIN', 'Login via QR Code', 'users', $user['id']);

        // Tentukan redirect URL: gunakan redirect_after_login jika ada, fallback ke dashboard
        $redirectUrl = '/dashboard';
        if (isset($_SESSION['redirect_after_login']) && !empty($_SESSION['redirect_after_login'])) {
            $redirectUrl = $_SESSION['redirect_after_login'];
            unset($_SESSION['redirect_after_login']);
        }

        $this->json([
            'success' => true,
            'message' => 'Login berhasil via QR Code',
            'redirect' => $redirectUrl,
        ]);
    }
}
