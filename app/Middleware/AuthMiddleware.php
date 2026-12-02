<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Auth Middleware — Validasi User Authentication
 * ═══════════════════════════════════════════════════════════════════════════
 * Middleware ini memastikan user sudah login sebelum mengakses route terproteksi.
 *
 * Fitur:
 * - Cek keberadaan session user
 * - Auto logout jika idle (smartphone: 6 jam, desktop: 1 jam)
 * - Support API/AJAX request (return JSON)
 * - Support web request (redirect ke login)
 * ═══════════════════════════════════════════════════════════════════════════
 */

class AuthMiddleware
{
    /**
     * Handle authentication check
     *
     * @return void
     */
    public function handle(): void
    {
        // Cek apakah user sudah login
        if (!$this->isAuthenticated()) {
            $this->handleUnauthenticated();
            return;
        }

        // Cek session timeout (idle time)
        if ($this->isSessionExpired()) {
            $this->logout();
            $this->handleUnauthenticated('Session Anda telah berakhir. Silakan login kembali.');
            return;
        }

        // Update last activity timestamp
        $_SESSION['last_activity'] = time();
    }

    /**
     * Cek apakah user sudah terautentikasi
     *
     * @return bool
     */
    private function isAuthenticated(): bool
    {
        return isset($_SESSION['user_id']) && isset($_SESSION['user']);
    }

    /**
     * Cek apakah session sudah expired (idle > timeout duration)
     * Menggunakan SessionManager::getSessionTimeout() untuk smartphone/desktop differentiation
     *
     * @return bool
     */
    private function isSessionExpired(): bool
    {
        if (!isset($_SESSION['last_activity'])) {
            // First time, set last activity
            $_SESSION['last_activity'] = time();
            return false;
        }

        // Get timeout duration dari SessionManager (6 jam untuk smartphone, 1 jam untuk desktop)
        $timeout = SessionManager::getSessionTimeout();
        $idleTime = time() - $_SESSION['last_activity'];
        return $idleTime > $timeout;
    }

    /**
     * Handle request yang tidak terautentikasi
     *
     * @param string $message Custom error message
     *
     * @return never
     */
    private function handleUnauthenticated(
        string $message = 'Silakan login terlebih dahulu.',
    ): never
    {
        // Cek apakah ini request AJAX/API
        if ($this->isAjaxRequest() || $this->isApiRequest()) {
            // Return JSON response
            Response::unauthorized($message);
        }

        // Web request: redirect ke login
        $_SESSION['flash_error'] = $message;
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/dashboard';

        // SMART HOST DETECTION: gunakan urlCurrent() bukan url()
        // Untuk halaman PPDB (calon_siswa), redirect ke /ppdb/logout bukan /login
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $strippedUri = strtok($requestUri, '?');
        if (
            str_starts_with($strippedUri, '/ppdb/') &&
            !str_starts_with($strippedUri, '/ppdb/logout') &&
            !str_starts_with($strippedUri, '/ppdb/login')
        ) {
            header('Location: ' . urlCurrent('/ppdb/logout'));
        } else {
            header('Location: ' . urlCurrent('/login'));
        }
        exit;
    }

    /**
     * Logout user (hapus semua session data)
     *
     * @return void
     */
    private function logout(): void
    {
        // Hapus session data user
        unset($_SESSION['user_id']);
        unset($_SESSION['user']);
        unset($_SESSION['last_activity']);

        // Regenerate session ID untuk keamanan
        session_regenerate_id(true);
    }

    /**
     * Cek apakah request adalah AJAX
     *
     * @return bool
     */
    private function isAjaxRequest(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Cek apakah request adalah API (berdasarkan Accept header atau URL path)
     *
     * @return bool
     */
    private function isApiRequest(): bool
    {
        // Cek Accept header
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        // Cek URL path dimulai dengan /api/
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_starts_with($requestUri, '/api/')) {
            return true;
        }

        return false;
    }
}
