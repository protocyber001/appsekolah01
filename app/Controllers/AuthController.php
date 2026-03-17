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
        
        $this->view('auth/login', [
            'title' => 'Login'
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
        $remember = $this->getPost('remember'); // optional "Remember me"
        
        // Validasi input
        if (empty($email) || empty($password)) {
            $_SESSION['flash_error'] = 'Email dan password wajib diisi.';
            $this->redirect('/login');
        }
        
        // Initialize LoginAttemptTracker
        $tracker = new LoginAttemptTracker();
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        // Check if account is locked (failed login attempts)
        $lockStatus = $tracker->isLocked($email, $clientIp);
        if ($lockStatus['locked']) {
            $_SESSION['flash_error'] = 'Akun Anda terkunci akibat terlalu banyak percobaan login gagal. ' .
                                       'Coba lagi setelah 15 menit atau gunakan QR Code Login.';
            // Log failed login attempt
            ActivityLogger::log('login_blocked_locked', 'auth', null, null, null, 
                               'Login attempt blocked - account locked: ' . $email);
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
                ActivityLogger::log('login_locked', 'auth', null, null, null, 
                                   'Account locked after 3 failed attempts: ' . $email);
            } else {
                $remaining = 3 - $result['attempts'];
                $_SESSION['flash_error'] = 'Email atau password salah. (' . $remaining . ' percobaan tersisa)';
            }
            
            $this->redirect('/login');
            return;
        }
        
        // Cek password (bcrypt verify)
        if (!password_verify($password, $user['password'])) {
            // Record failed attempt (password mismatch)
            $result = $tracker->recordFailedAttempt($email, $clientIp);
            
            if ($result['locked']) {
                $_SESSION['flash_error'] = 'Akun Anda terkunci akibat 3x percobaan login gagal.';
                ActivityLogger::log('login_locked', 'auth', null, null, null, 
                                   'Account locked after 3 failed attempts: ' . $email);
            } else {
                $remaining = 3 - $result['attempts'];
                $_SESSION['flash_error'] = 'Email atau password salah. (' . $remaining . ' percobaan tersisa)';
            }
            
            $this->redirect('/login');
            return;
        }
        
        // Cek status aktif
        if (!$user['is_active']) {
            $_SESSION['flash_error'] = 'Akun Anda tidak aktif. Hubungi administrator.';
            $this->redirect('/login');
        }
        
        // Login berhasil - reset failed login attempts
        $tracker->resetAttempts($email, $clientIp);
        
        // Login berhasil - regenerate session ID untuk keamanan
        session_regenerate_id(true);
        
        // Simpan data user ke session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = [
            'id'          => $user['id'],
            'email'       => $user['email'],
            'nama'        => $user['nama_lengkap'],
            'nama_lengkap'=> $user['nama_lengkap'],
            'role'        => $user['role'],
        ];
        $_SESSION['last_activity'] = time();
        
        // Update last_login di database
        $userModel->update($user['id'], ['last_login' => date('Y-m-d H:i:s')]);
        
        // Log login activity (manual login dengan email)
        ActivityLogger::login($user['id'], 'manual', $user['email']);
        
        $_SESSION['flash_success'] = 'Login berhasil! Selamat datang, ' . htmlspecialchars($user['nama_lengkap']) . '.';
        $this->redirect('/dashboard');
    }
    
    /**
     * Logout dan hapus session
     * Route: GET /logout
     * Middleware: auth
     */
    public function logout(): void
    {
        // Capture user data before session unset
        $userId = $_SESSION['user']['id'] ?? null;
        
        // Hapus semua session data
        session_unset();
        session_destroy();
        
        // Log logout activity (jika ada user yang login)
        if ($userId) {
            ActivityLogger::logout();
        }
        
        // Buat session baru dan set flash message
        session_start();
        $_SESSION['flash_info'] = 'Anda telah logout.';
        
        $this->redirect('/login');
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
                'message' => 'Token tidak ditemukan'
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
                'message' => 'QR Code sudah kadaluarsa'
            ], 410);
            return;
        }
        
        // Check status = confirmed
        if ($session['status'] !== 'confirmed') {
            $this->json([
                'success' => false,
                'message' => 'QR Code belum dikonfirmasi atau sudah digunakan'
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
                'message' => 'User tidak ditemukan'
            ], 404);
            return;
        }
        
        // Check user aktif
        if (!$user['is_active']) {
            $this->json([
                'success' => false,
                'message' => 'Akun Anda tidak aktif'
            ], 403);
            return;
        }
        
        // Regenerate session ID untuk keamanan
        session_regenerate_id(true);
        
        // Set session user (sama seperti login manual)
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = [
            'id'   => $user['id'],
            'email' => $user['email'],
            'nama' => $user['nama_lengkap'],
            'role' => $user['role'],
        ];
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
        
        $this->json([
            'success' => true,
            'message' => 'Login berhasil via QR Code',
            'redirect' => '/dashboard'
        ]);
    }
}
