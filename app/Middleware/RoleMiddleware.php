<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Role Middleware — Validasi User Role/Permission
 * ═══════════════════════════════════════════════════════════════════════════
 * Middleware ini memastikan user memiliki role yang tepat untuk mengakses resource.
 *
 * Roles yang didukung:
 * - admin : Admin/TU (full access)
 * - guru  : Guru (input nilai, absensi, lihat jadwal)
 * - siswa : Siswa (lihat data sendiri)
 * - ortu  : Orang Tua (lihat data anak)
 *
 * Cara pakai di routes.php:
 * Router::add('GET', '/siswa', 'SiswaController', 'index', ['auth', 'role:admin'])
 * Router::add('GET', '/nilai', 'NilaiController', 'index', ['auth', 'role:admin,guru'])
 * ═══════════════════════════════════════════════════════════════════════════
 */

class RoleMiddleware
{
    /**
     * Daftar role yang diizinkan untuk mengakses resource
     */
    private array $allowedRoles = [];

    /**
     * Constructor - terima daftar role yang diizinkan
     *
     * @param string ...$roles Daftar role yang diizinkan (variadic)
     */
    public function __construct(string ...$roles)
    {
        $this->allowedRoles = $roles;
    }

    /**
     * Handle role validation
     *
     * @return void
     */
    public function handle(): void
    {
        $allowedRoles = $this->allowedRoles;

        // Ambil role user dari session
        $userRole  = $_SESSION['user']['role'] ?? null;
        $ppdbRole  = $_SESSION['user']['ppdb_role'] ?? null;   // ex: 'panitia_ppdb'

        // Cek apakah user punya role yang sesuai (termasuk ppdb_role dari session)
        $hasAccess = $userRole && in_array($userRole, $allowedRoles);
        if (!$hasAccess && $ppdbRole) {
            $hasAccess = in_array($ppdbRole, $allowedRoles);
        }

        if (!$hasAccess) {
            $this->handleForbidden($allowedRoles);
        }
    }

    /**
     * Handle forbidden access (role tidak sesuai)
     *
     * @param array $allowedRoles List role yang diizinkan
     *
     * @return never
     */
    private function handleForbidden(array $allowedRoles): never
    {
        $userRole = $_SESSION['user']['role'] ?? 'guest';
        $userName = $_SESSION['user']['nama'] ?? 'User';

        // Cek apakah ini request AJAX/API
        if ($this->isAjaxRequest() || $this->isApiRequest()) {
            // Return JSON response
            Response::forbidden(
                "Akses ditolak. Role '{$userRole}' tidak memiliki akses ke resource ini. " .
                "Role yang diizinkan: " . implode(', ', $allowedRoles)
            );
        }

        // Web request: tampilkan halaman 403
        http_response_code(403);

        // Cek apakah view 403 ada
        $view403 = APP_PATH . '/Views/errors/403.php';
        if (file_exists($view403)) {
            // Extract data untuk view
            $data = [
                'userName'      => $userName,
                'userRole'      => $userRole,
                'allowedRoles'  => $allowedRoles,
                'message'       => 'Anda tidak memiliki akses ke halaman ini.',
                'isWaliKelas'   => false,
            ];
            extract($data);

            require_once APP_PATH . '/Views/layouts/header.php';
            require_once $view403;
            require_once APP_PATH . '/Views/layouts/footer.php';
        } else {
            // Fallback 403 HTML
            echo $this->fallback403Html($userName, $userRole, $allowedRoles);
        }

        exit;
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
     * Cek apakah request adalah API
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

    /**
     * Fallback HTML untuk 403 error (jika view file tidak ada)
     *
     * @param string $userName Nama user
     * @param string $userRole Role user saat ini
     * @param array $allowedRoles List role yang diizinkan
     *
     * @return string HTML content
     */
    private function fallback403Html(
        string $userName,
        string $userRole,
        array $allowedRoles,
    ): string
    {
        $baseUrl = url('/dashboard');
        $rolesText = implode(', ', $allowedRoles);

        return '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px;
            background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 40px;
            border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { font-size: 72px; margin: 0; color: #dc3545; }
        h2 { color: #333; margin: 20px 0; }
        p { font-size: 16px; color: #666; line-height: 1.6; }
        .info { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px;
            margin: 20px 0; text-align: left; }
        .info strong { color: #856404; }
        a { display: inline-block; margin-top: 20px; padding: 12px 24px; background:
            #007bff; color: #fff; text-decoration: none; border-radius: 4px; }
        a:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>403</h1>
        <h2>Akses Ditolak</h2>
        <p>Halo <strong>' . htmlspecialchars($userName) . '</strong>,</p>
        <p>Anda tidak memiliki akses ke halaman ini.</p>
        
        <div class="info">
            <strong>Role Anda:</strong> ' . htmlspecialchars($userRole) . '<br>
            <strong>Role yang Diizinkan:</strong> ' . htmlspecialchars($rolesText) . '
        </div>
        
        <p>Jika Anda merasa ini adalah kesalahan, silakan hubungi administrator.</p>
        
        <a href="' . $baseUrl . '">← Kembali ke Dashboard</a>
    </div>
</body>
</html>';
    }
}
