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

        // Prioritaskan redirect_to dari form login: halaman login menyisipkan
        // hidden input redirect_to dari sessionStorage saat modal "Sesi Anda
        // Telah Habis" muncul, agar user kembali ke halaman semula.
        $redirectTo = $this->getPost('redirect_to');
        $redirectUrl = null;
        if (
            is_string($redirectTo)
            && $redirectTo !== ''
            && $redirectTo[0] === '/'
            && !str_starts_with($redirectTo, '//')
            && !str_starts_with($redirectTo, '/login')
            && !str_starts_with($redirectTo, '/logout')
            && !str_starts_with($redirectTo, '/api/auth')
        ) {
            $redirectUrl = $redirectTo;
        }

        // Redirect ke halaman yang diminta sebelum session habis (jika ada)
        // Fallback ke dashboard jika tidak ada
        if ($redirectUrl !== null) {
            unset($_SESSION['redirect_after_login']);
            error_log('[LOGIN REDIRECT] Redirecting to session-expired page: ' . $redirectUrl);
            $this->redirect($redirectUrl);
        } elseif (
            isset($_SESSION['redirect_after_login'])
            && !empty($_SESSION['redirect_after_login'])
        ) {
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
        }

        // Check status = confirmed
        if ($session['status'] !== 'confirmed') {
            $this->json([
                'success' => false,
                'message' => 'QR Code belum dikonfirmasi atau sudah digunakan',
            ], 409);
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
        }

        // Check user aktif
        if (!$user['is_active']) {
            $this->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif',
            ], 403);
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
    /**
     * Login langsung via scan QR kartu siswa dengan kamera (halaman login).
     * Route: POST /api/auth/qr-scan-login
     * Middleware: guest
     *
     * Menerima hasil scan QR dari kamera browser:
     * - Format kartu permanen : qr_token mentah (kolom siswa.qr_token)
     * - Format QR absensi     : siswa_{siswa_id}_{tanggal}
     *
     * Hanya untuk akun siswa aktif (status = 'aktif') — kartu QR adalah
     * kartu identitas siswa; siswa pindah/alumni/keluar ditolak.
     */
    public function loginScanQr(): void
    {
        $this->validateCsrf();

        $input = json_decode((string) file_get_contents('php://input'), true);
        $qrData = trim((string) ($input['qr_data'] ?? ($_POST['qr_data'] ?? '')));
        if ($qrData === '') {
            Response::error('Data QR tidak ditemukan', 400);
        }

        // Resolve siswa dari isi QR
        $siswaModel = new SiswaModel();
        if (preg_match('/^siswa_(\d+)_\d{4}-\d{2}-\d{2}$/', $qrData, $m) === 1) {
            $siswa = $siswaModel->findLoginDataBySiswaId((int) $m[1]);
        } else {
            $siswa = $siswaModel->findLoginDataByToken($qrData);
        }

        if (!$siswa) {
            // Bukan kartu siswa — coba kartu QR staff (users.qr_token).
            // Staff SELALU diminta PIN faktor kedua sebelum sesi dibuat.
            $this->tryStaffQrLogin($qrData);
            Response::error('QR tidak dikenali. Pastikan kartu QR siswa valid.', 404);
        }

        if (!(bool) $siswa['is_active']) {
            Response::error('Akun siswa ini tidak aktif. Hubungi admin.', 403);
        }

        // Hanya siswa berstatus aktif yang boleh login via kartu QR
        // (alumni/pindah/keluar ditolak)
        if (($siswa['status_siswa'] ?? 'aktif') !== 'aktif') {
            Response::error(
                'Siswa berstatus '
                . strtoupper((string) ($siswa['status_siswa'] ?? '-'))
                . ' tidak dapat login via QR. Hubungi admin.',
                403,
            );
        }

        // Regenerate session ID untuk keamanan
        session_regenerate_id(true);

        // Deteksi device (konsisten dengan login manual & QR login)
        DeviceDetector::setUserAgent();
        $isMobile = DeviceDetector::isMobile();
        $_SESSION['device_mobile'] = $isMobile;
        $_SESSION['device_smartphone'] = DeviceDetector::isSmartphone();
        $_SESSION['device_info'] = [
            'user_agent' => DeviceDetector::getUserAgent(),
            'is_mobile' => $isMobile,
            'is_smartphone' => DeviceDetector::isSmartphone(),
            'is_tablet' => DeviceDetector::isTablet(),
            'is_desktop' => DeviceDetector::isDesktop(),
            'os' => DeviceDetector::getOS(),
            'browser' => DeviceDetector::getBrowser(),
        ];

        // Set session user (sama seperti login manual)
        $_SESSION['user_id'] = (int) $siswa['user_id'];
        $_SESSION['user'] = [
            'id' => (int) $siswa['user_id'],
            'email' => $siswa['email'],
            'nama' => $siswa['nama_lengkap'],
            'nama_lengkap' => $siswa['nama_lengkap'],
            'role' => $siswa['role'],
        ];

        $_SESSION['last_activity'] = time();

        // Update last_login + reset percobaan login gagal
        $userModel = new UserModel();
        $userModel->update((int) $siswa['user_id'], ['last_login' => date('Y-m-d H:i:s')]);
        $tracker = new LoginAttemptTracker();
        $tracker->resetAttempts($siswa['email'], $_SERVER['REMOTE_ADDR'] ?? 'unknown');

        // Log activity
        ActivityLogger::login((int) $siswa['user_id'], 'qr_scan', $siswa['email']);

        // Redirect: hormati redirect_after_login jika ada
        $redirectUrl = '/dashboard';
        if (!empty($_SESSION['redirect_after_login'])) {
            $redirectUrl = $_SESSION['redirect_after_login'];
            unset($_SESSION['redirect_after_login']);
        }

        Response::success('Login berhasil via scan QR', ['redirect' => $redirectUrl]);
    }

    /**
     * Coba login kartu QR staff (guru/admin): buat challenge PIN di
     * session lalu minta klien memverifikasi PIN. Sesi login TIDAK
     * dibuat di sini — hanya setelah verifyQrPin() sukses.
     *
     * @param string $qrData Isi QR hasil scan
     */
    private function tryStaffQrLogin(string $qrData): void
    {
        $userModel = new UserModel();
        $user = $userModel->findByQrToken($qrData);

        if (!$user || !in_array($user['role'], ['admin', 'guru'], true)) {
            return; // bukan kartu staff — biarkan pemanggil menolak
        }

        if (!(bool) $user['is_active']) {
            Response::error('Akun staff ini tidak aktif. Hubungi admin.', 403);
        }

        if (empty($user['qr_pin_hash'])) {
            Response::error(
                'Kartu QR staff belum diaktifkan (PIN belum diatur di Profil).',
                403,
            );
        }

        // Buat challenge PIN: berlaku 2 menit, maksimal 5 percobaan
        $challenge = bin2hex(random_bytes(16));
        $_SESSION['qr_pin_challenge'] = [
            'token' => $challenge,
            'user_id' => (int) $user['user_id'],
            'email' => $user['email'],
            'nama' => $user['nama_lengkap'],
            'role' => $user['role'],
            'expires' => time() + 120,
            'attempts' => 0,
        ];

        Response::json([
            'success' => false,
            'code' => 'PIN_REQUIRED',
            'message' => 'Kartu staff terdeteksi. Masukkan PIN untuk login.',
            'data' => [
                'challenge_token' => $challenge,
                'nama' => $user['nama_lengkap'],
                'role' => $user['role'],
            ],
        ], 401);
    }

    /**
     * Verifikasi PIN faktor kedua login QR staff.
     * Route: POST /api/auth/qr-scan-verify-pin
     * Body: { challenge_token, pin }
     */
    public function verifyQrPin(): void
    {
        $this->validateCsrf();

        $input = json_decode((string) file_get_contents('php://input'), true);
        $challengeToken = trim((string) ($input['challenge_token'] ?? ''));
        $pin = trim((string) ($input['pin'] ?? ''));

        $ch = $_SESSION['qr_pin_challenge'] ?? null;
        if (
            $ch === null || $challengeToken === ''
            || !hash_equals((string) ($ch['token'] ?? ''), $challengeToken)
        ) {
            Response::error('Sesi verifikasi tidak valid. Scan ulang kartu QR.', 400);
        }

        if (time() > (int) ($ch['expires'] ?? 0)) {
            unset($_SESSION['qr_pin_challenge']);
            Response::error('Waktu verifikasi PIN habis. Scan ulang kartu QR.', 401);
        }

        if ($ch['attempts'] >= 5) {
            unset($_SESSION['qr_pin_challenge']);
            Response::error('Terlalu banyak percobaan PIN salah. Scan ulang kartu QR.', 429);
        }

        // Ambil hash PIN terkini dari DB (bisa berubah saat challenge aktif)
        $hash = (new UserModel())->getQrPinHash((int) $ch['user_id']);

        $_SESSION['qr_pin_challenge']['attempts']++;

        if (
            !$hash || $pin === ''
            || !password_verify($pin, (string) $hash)
        ) {
            Response::error('PIN salah.', 401);
        }

        // PIN benar — hapus challenge lalu mulai sesi login staff
        $ch = $_SESSION['qr_pin_challenge'];
        unset($_SESSION['qr_pin_challenge']);

        $account = [
            'user_id' => (int) $ch['user_id'],
            'email' => (string) $ch['email'],
            'nama_lengkap' => (string) $ch['nama'],
            'role' => (string) $ch['role'],
        ];

        $redirectUrl = $this->startQrSession($account, 'qr_scan_pin');
        Response::success(
            'Login berhasil via kartu QR staff',
            ['redirect' => $redirectUrl],
        );
    }

    /**
     * Mulai sesi login dari hasil scan QR (siswa maupun staff).
     *
     * @param array<string, mixed> $account Kunci: user_id, email,
     *                                      nama_lengkap, role
     * @param string               $metode  Label untuk activity log
     *
     * @return string URL redirect pasca-login
     */
    private function startQrSession(array $account, string $metode): string
    {
        // Regenerate session ID untuk keamanan
        session_regenerate_id(true);

        // Deteksi device (konsisten dengan login manual & QR login)
        DeviceDetector::setUserAgent();
        $isMobile = DeviceDetector::isMobile();
        $_SESSION['device_mobile'] = $isMobile;
        $_SESSION['device_smartphone'] = DeviceDetector::isSmartphone();
        $_SESSION['device_info'] = [
            'user_agent' => DeviceDetector::getUserAgent(),
            'is_mobile' => $isMobile,
            'is_smartphone' => DeviceDetector::isSmartphone(),
            'is_tablet' => DeviceDetector::isTablet(),
            'is_desktop' => DeviceDetector::isDesktop(),
            'os' => DeviceDetector::getOS(),
            'browser' => DeviceDetector::getBrowser(),
        ];

        // Set session user (sama seperti login manual)
        $_SESSION['user_id'] = (int) $account['user_id'];
        $_SESSION['user'] = [
            'id' => (int) $account['user_id'],
            'email' => $account['email'],
            'nama' => $account['nama_lengkap'],
            'nama_lengkap' => $account['nama_lengkap'],
            'role' => $account['role'],
        ];

        $_SESSION['last_activity'] = time();

        // Update last_login + reset percobaan login gagal
        $userModel = new UserModel();
        $userModel->update((int) $account['user_id'], ['last_login' => date('Y-m-d H:i:s')]);
        $tracker = new LoginAttemptTracker();
        $tracker->resetAttempts((string) $account['email'], $_SERVER['REMOTE_ADDR'] ?? 'unknown');

        // Log activity
        ActivityLogger::login((int) $account['user_id'], $metode, (string) $account['email']);

        // Redirect: hormati redirect_after_login jika ada
        $redirectUrl = '/dashboard';
        if (!empty($_SESSION['redirect_after_login'])) {
            $redirectUrl = $_SESSION['redirect_after_login'];
            unset($_SESSION['redirect_after_login']);
        }

        return $redirectUrl;
    }
}
