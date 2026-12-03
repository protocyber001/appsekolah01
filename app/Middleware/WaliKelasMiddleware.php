<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * WaliKelasMiddleware — Validasi Assignment Wali Kelas Aktif
 * ═══════════════════════════════════════════════════════════════════════════
 * Middleware ini memastikan user:
 * - sudah login
 * - memiliki role guru
 * - terdaftar sebagai wali kelas pada tahun ajaran aktif
 *
 * Catatan:
 * Role global tetap `guru`, sedangkan status wali kelas berasal dari
 * assignment pada tabel `wali_kelas`.
 * ═══════════════════════════════════════════════════════════════════════════
 */
class WaliKelasMiddleware
{
    /**
     * Handle validasi akses wali kelas.
     *
     * @return void
     */
    public function handle(): void
    {
        $user = $_SESSION['user'] ?? null;
        if (!$user || !isset($_SESSION['user_id'])) {
            $this->handleForbidden('Silakan login terlebih dahulu.');
        }

        if (($user['role'] ?? null) !== 'guru') {
            $this->handleForbidden('Akses fitur wali kelas hanya untuk pengguna dengan role guru.');
        }

        $guruModel = new GuruModel();
        $tahunAjaranModel = new TahunAjaranModel();
        $waliKelasModel = new WaliKelasModel();
        $guru = $guruModel->getByUserId((int) $_SESSION['user_id']);
        if (!$guru) {
            $this->handleForbidden('Data guru tidak ditemukan untuk akun ini.');
        }

        $tahunAktif = $tahunAjaranModel->getAktif();
        if (empty($tahunAktif['id'])) {
            $this->handleForbidden('Tahun ajaran aktif belum ditentukan.');
        }

        $waliKelas = $waliKelasModel->getWaliKelasForGuru(
            (int) $guru['id'],
            (int) $tahunAktif['id']
        );
        if (!$waliKelas) {
            $this->handleForbidden('Anda bukan wali kelas pada tahun ajaran aktif.');
        }
    }

    /**
     * Handle forbidden access untuk web/API.
     *
     * @param string $message
     *
     * @return never
     */
    private function handleForbidden(string $message): never
    {
        if ($this->isAjaxRequest() || $this->isApiRequest()) {
            Response::forbidden($message);
        }

        http_response_code(403);
        $view403 = APP_PATH . '/Views/errors/403.php';
        if (file_exists($view403)) {
            $data = [
                'userName' => $_SESSION['user']['nama']
                    ?? $_SESSION['user']['nama_lengkap']
                    ?? 'User',
                'userRole' => $_SESSION['user']['role'] ?? 'guest',
                'allowedRoles' => ['guru + assignment wali_kelas aktif'],
                'message' => $message,
            ];
            extract($data);
            require_once APP_PATH . '/Views/layouts/header.php';
            require_once $view403;
            require_once APP_PATH . '/Views/layouts/footer.php';
        } else {
            echo '<h1>403 Forbidden</h1><p>' . htmlspecialchars(
                $message,
                ENT_QUOTES,
                'UTF-8',
            ) . '</p>';
        }

        exit;
    }

    /**
     * Cek apakah request AJAX.
     */
    private function isAjaxRequest(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Cek apakah request API.
     */
    private function isApiRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        return str_contains(strtolower($accept), 'application/json')
            || str_starts_with($requestUri, '/api/');
    }
}
