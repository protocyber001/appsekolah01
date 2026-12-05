<?php

class AdminController extends Controller
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Memulai sesi impersonasi.
     * Hanya bisa diakses oleh admin.
     */
    public function loginAs(): void
    {
        $this->validateCsrf();

        // Pastikan hanya admin yang bisa menjalankan ini (double check selain middleware)
        if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
            Response::error('Akses ditolak', 403);
        }

        // Pastikan sesi original belum ada (mencegah impersonasi bertumpuk)
        if (isset($_SESSION['original_user'])) {
            Response::error('Anda sudah dalam mode impersonasi.', 400);
        }

        $data = json_decode(file_get_contents('php://input'), true);
        $userId = $data['user_id'] ?? null;

        if (!$userId) {
            Response::error('User ID tidak ditemukan.', 400);
        }

        $targetUser = $this->userModel->findById((int) $userId);

        if (!$targetUser) {
            Response::error('User tidak ditemukan.', 404);
        }

        // Simpan sesi admin yang asli
        $_SESSION['original_user'] = $_SESSION['user'];

        // Audit trail: catat SEBELUM sesi ditukar agar tercatat sebagai admin
        ActivityLogger::log(
            'impersonate_start',
            'user',
            (int) ($targetUser['id'] ?? 0),
            null,
            [
                'target_email' => $targetUser['email'] ?? '',
                'target_role' => $targetUser['role'] ?? '',
            ],
            'Admin memulai impersonasi ke user #' . (int) ($targetUser['id'] ?? 0)
        );

        // Ganti sesi saat ini dengan format user session standar aplikasi
        $_SESSION['user_id'] = (int) $targetUser['id'];
        $_SESSION['user'] = [
            'id' => (int) $targetUser['id'],
            'email' => $targetUser['email'] ?? '',
            'nama' => $targetUser['nama_lengkap'] ?? ($targetUser['nama'] ?? ''),
            'nama_lengkap' => $targetUser['nama_lengkap'] ?? ($targetUser['nama'] ?? ''),
            'role' => $targetUser['role'] ?? '',
        ];

        // Regenerasi session ID untuk keamanan
        session_regenerate_id(true);

        // Redirect ke dashboard umum untuk semua role (dashboard support semua role)
        $redirectUrl = '/dashboard';

        Response::json([
            'success' => true,
            'message' => 'Berhasil login sebagai '
                . ($targetUser['nama_lengkap']
                ?? $targetUser['nama']
                ?? 'user'),
            'redirectUrl' => $redirectUrl,
        ]);
    }

    /**
     * Mengembalikan sesi ke admin asli.
     */
    public function returnToAdmin(): void
    {
        // Pastikan ada sesi original yang tersimpan
        if (!isset($_SESSION['original_user'])) {
            // Jika tidak ada, mungkin akses langsung, redirect ke dashboard normal
            header('Location: /dashboard');
            exit();
        }

        $originalUser = $_SESSION['original_user'];

        // Kembalikan sesi admin
        $_SESSION['user'] = $originalUser;
        $_SESSION['user_id'] = (int) ($originalUser['id'] ?? 0);

        // Hapus jejak impersonasi
        unset($_SESSION['original_user']);

        // Regenerasi session ID untuk keamanan
        session_regenerate_id(true);

        // Audit trail: sesi sudah kembali ke admin
        ActivityLogger::log(
            'impersonate_end',
            'user',
            (int) ($originalUser['id'] ?? 0),
            null,
            null,
            'Admin mengakhiri impersonasi'
        );

        // Redirect kembali ke dashboard admin
        header('Location: /dashboard');
        exit();
    }
}
