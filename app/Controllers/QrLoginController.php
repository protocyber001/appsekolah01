<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QrLoginController — QR Code Authentication Flow
 * ═══════════════════════════════════════════════════════════════════════════
 * Handle QR code generation, validation, dan polling status.
 *
 * FLOW:
 * 1. PC: generate() → POST /api/qr-login/generate → return token + QR image
 * 2. PC: startPolling() → GET /api/qr-login/check/:token (setiap 1 detik)
 * 3. HP: Scan QR → showScanConfirm() → GET /qr-scan?token=...
 * 4. HP: confirmLogin() → POST /api/qr-login/confirm → set status confirmed
 * 5. PC: Polling detect 'confirmed' → processQr() → create session
 * ═══════════════════════════════════════════════════════════════════════════
 */
class QrLoginController extends Controller
{
    private QrLoginModel $qrModel;
    private QrCodeHelper $qrHelper;
    public function __construct()
    {
        $this->qrModel = new QrLoginModel();
        $this->qrHelper = new QrCodeHelper();
    }

    /**
     * Generate QR code token baru
     * Route: POST /api/qr-login/generate
     * Body: { host: "localhost" | "lan" }
     * Response: { success: true, token: "...", qr_image: "data:image/png;base64,...", expires_in:
     * 300 }
     *
     * Security:
     * - Rate limiting: max 10 attempts per 60 seconds
     * - CSRF validation
     */
    public function generate(): void
    {
        // Validasi CSRF
        $this->validateCsrf();

        // Get host selection from request (default: 'lan' karena QR akan di-scan oleh HP)
        $hostSelection = $this->getPost('host') ?? 'lan';
        if (!in_array($hostSelection, ['localhost', 'lan'])) {
            $hostSelection = 'lan';
        }

        // Validasi QR login enabled
        if (!getenv('QR_LOGIN_ENABLED')) {
            $this->json([
                'success' => false,
                'message' => 'QR Code Login tidak tersedia',
            ], 403);
            return;
        }

        // Rate limiting check
        $maxAttempts = (int) (getenv('QR_LOGIN_MAX_ATTEMPTS') ?: 10);
        $windowSeconds = (int) (getenv('RATE_LIMIT_WINDOW') ?: 60);
        $rateLimitResult = RateLimitHelper::checkRateLimit(
            'qr_generate',
            $maxAttempts,
            $windowSeconds,
        );
        if (!$rateLimitResult['allowed']) {
            $this->json([
                'success' => false,
                'message' => 'Terlalu banyak percobaan. Coba lagi dalam '
                    . $rateLimitResult['reset_in_seconds'] . 'detik.',
                'retry_after' => $rateLimitResult['reset_in_seconds'] * 1000,
            ], 429);
            // Too Many Requests
            return;
        }

        // Generate token dari model
        $result = $this->qrModel->generateToken();
        $token = $result['token'];

        // Generate QR code OFFLINE (menggunakan QrCodeGenerator, bukan external API)
        // Pass host selection ke model
        $qrData = $this->qrModel->generateQrForToken($token, 250, $hostSelection);

        // Return response dengan QR code URL (local file) dan data URI
        $this->json([
            'success' => true,
            'token' => $token,
            'qr_url' => $qrData['qr_url'],          // /qr-codes/qr_login_abc123.png
            'qr_data_uri' => $qrData['qr_data_uri'], // data:image/png;base64,...
            'expires_in' => $qrData['expires_in_seconds'],
            'host_selection' => $hostSelection,
            'message' => 'QR Code berhasil dibuat (Offline)',
        ]);
    }

    /**
     * Check status token (polling dari PC)
     * Route: GET /api/qr-login/check/:token
     * Response: { success: true, status: "pending|confirmed|expired|cancelled", message: "..." }
     */
    public function check(string $token): void
    {
        // Validasi token
        if (empty($token) || strlen($token) !== 64) {
            $this->json([
                'success' => false,
                'message' => 'Token tidak valid',
            ], 400);
            return;
        }

        // Cek token di database
        $session = $this->qrModel->getByToken($token);
        if (!$session) {
            $this->json([
                'success' => false,
                'status' => 'expired',
                'message' => 'QR Code sudah kadaluarsa',
                'retry_after' => 1000,
            ], 410);
            return;
        }

        // Return status
        $status = $session['status'];
        $message = match ($status) {
            'pending' => 'Menunggu konfirmasi dari HP...',
            'confirmed' => 'Login dikonfirmasi! Silakan tunggu...',
            'expired' => 'QR Code sudah kadaluarsa',
            'cancelled' => 'QR Code dibatalkan',
            default => 'Status tidak diketahui'
        };
        $this->json([
            'success' => true,
            'status' => $status,
            'message' => $message,
            'retry_after' => getenv('QR_LOGIN_POLLING_INTERVAL') ?: 1000,
        ]);
    }

    /**
     * Show halaman confirm di HP
     * Route: GET /qr-scan?token=...
     */
    public function showScanConfirm(): void
    {
        // Get token dari query string
        $token = $this->getQuery('token');
        if (empty($token)) {
            $this->view('errors/404', ['message' => 'Token tidak ditemukan']);
            return;
        }

        // Validasi token di database
        $session = $this->qrModel->getByToken($token);
        if (!$session) {
            $this->view('errors/404', ['message' => 'QR Code sudah kadaluarsa atau tidak valid']);
            return;
        }

        // Check HP user sudah login
        if (!$this->authUser()) {
            $httpHost = $_SERVER['HTTP_HOST'] ?? '';
            error_log('[QR-Login] showScanConfirm: User not logged in. HTTP_HOST=' . $httpHost);

            $_SESSION['flash_error'] = 'Silakan login terlebih dahulu dengan akun HP Anda';
            $_SESSION['redirect_after_login'] = '/qr-scan?token=' . urlencode($token);

            // EXPLICIT REDIRECT dengan smart host detection
            // Jika HTTP_HOST non-localhost → gunakan IP-based redirect
            if (
                strpos($httpHost, 'localhost') === false
                && strpos($httpHost, '127.0.0.1') === false
                && !empty($httpHost)
            ) {
                // HP access via IP → force redirect ke IP
                $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                    ? 'https'
                    : 'http';
                $redirectUrl = $protocol . '://' . $httpHost . '/login';
                error_log('[QR-Login] EXPLICIT REDIRECT: ' . $redirectUrl);
                header('Location: ' . $redirectUrl);
                exit;
            }
            // Fallback: gunakan urlCurrent method
            error_log('[QR-Login] Using urlCurrent() method');
            $this->redirect('/login');

            return;
        }

        // Get device info dari HP
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        $ipAddress = $this->getClientIp();
        // Render confirm page
        $this->view('auth/qr-scan-confirm', [
            'title' => 'Konfirmasi Login',
            'token' => $token,
            'user_agent' => $userAgent,
            'ip_address' => $ipAddress,
            'device_info' => $this->getDeviceInfo($userAgent),
            'base_url' => urlCurrent(''),  // Pass correct base URL untuk client-side redirect
            'current_host' => $_SERVER['HTTP_HOST'] ?? '',  // Debug info
        ]);
    }

    /**
     * Confirm login dari HP
     * Route: POST /api/qr-login/confirm
     * Body: { token: "...", csrf_token: "..." }
     * Response: { success: true, redirect: "..." }
     */
    public function confirmLogin(): void
    {
        // Validasi CSRF
        $this->validateCsrf();
        // Get data
        $token = $this->getPost('token');
        if (empty($token)) {
            $this->json([
                'success' => false,
                'message' => 'Token tidak ditemukan',
            ], 400);
            return;
        }

        // Check HP user authenticated
        if (!$this->authUser()) {
            $this->json([
                'success' => false,
                'message' => 'Anda harus login terlebih dahulu',
            ], 401);
            return;
        }

        // Validasi token
        $session = $this->qrModel->getByToken($token);
        if (!$session) {
            $this->json([
                'success' => false,
                'message' => 'QR Code sudah kadaluarsa atau tidak valid',
            ], 410);
            return;
        }

        // Check status masih pending
        if ($session['status'] !== 'pending') {
            $this->json([
                'success' => false,
                'message' => 'QR Code sudah digunakan atau dibatalkan',
            ], 409);
            return;
        }

        // Confirm login di database
        $userId = $this->authUser()['id'];
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $ipAddress = $this->getClientIp();
        $confirmed = $this->qrModel->confirmLogin($token, $userId, $userAgent, $ipAddress);
        if (!$confirmed) {
            $this->json([
                'success' => false,
                'message' => 'Gagal mengkonfirmasi login',
            ], 500);
            return;
        }

        // Success
        $httpHost = $_SERVER['HTTP_HOST'] ?? '';

        // Build redirect URL dengan smart host detection
        if (
            strpos($httpHost, 'localhost') === false
            && strpos($httpHost, '127.0.0.1') === false
            && !empty($httpHost)
        ) {
            // IP-based access → use same IP untuk redirect
            $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                ? 'https'
                : 'http';
            $redirectUrl = $protocol . '://' . $httpHost . '/dashboard';
        } else {
            // Localhost or default → use urlCurrent
            $redirectUrl = urlCurrent('/dashboard');
        }

        error_log('[QR-Login] confirmLogin SUCCESS: HTTP_HOST='
            . $httpHost
            . ', redirectUrl='
            . $redirectUrl);

        $this->json([
            'success' => true,
            'message' => 'Login berhasil dikonfirmasi!',
            'redirect' => $redirectUrl,
        ]);
    }

    /**
     * Cancel QR login
     * Route: POST /api/qr-login/cancel/:token
     */
    public function cancelLogin(string $token): void
    {
        $this->validateCsrf();
        if (empty($token)) {
            $this->json([
                'success' => false,
                'message' => 'Token tidak ditemukan',
            ], 400);
            return;
        }

        $cancelled = $this->qrModel->cancelLogin($token);
        $this->json([
            'success' => $cancelled,
            'message' => $cancelled ? 'Login dibatalkan' : 'Gagal membatalkan login',
        ]);
    }

    /**
     * Helper: Get client IP address
     */
    private function getClientIp(): string
    {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        }
        return $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    }

    /**
     * Helper: Parse device info dari User-Agent
     */
    private function getDeviceInfo(string $userAgent): array
    {
        $info = [
            'browser' => 'Unknown',
            'os' => 'Unknown',
            'device_type' => 'Unknown',
        ];
        // Detect browser
        if (strpos($userAgent, 'Chrome') !== false) {
            $info['browser'] = 'Chrome';
        } elseif (strpos($userAgent, 'Safari') !== false) {
            $info['browser'] = 'Safari';
        } elseif (strpos($userAgent, 'Firefox') !== false) {
            $info['browser'] = 'Firefox';
        } elseif (strpos($userAgent, 'Edge') !== false) {
            $info['browser'] = 'Edge';
        }

        // Detect OS
        if (strpos($userAgent, 'Windows') !== false) {
            $info['os'] = 'Windows';
        } elseif (strpos($userAgent, 'Mac') !== false) {
            $info['os'] = 'macOS';
        } elseif (strpos($userAgent, 'Linux') !== false) {
            $info['os'] = 'Linux';
        } elseif (strpos($userAgent, 'Android') !== false) {
            $info['os'] = 'Android';
            $info['device_type'] = 'Mobile';
        } elseif (strpos($userAgent, 'iPhone') !== false || strpos($userAgent, 'iPad') !== false) {
            $info['os'] = 'iOS';
            $info['device_type'] = 'Mobile';
        }

        return $info;
    }
}
