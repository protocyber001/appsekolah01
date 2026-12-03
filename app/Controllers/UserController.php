<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * UserController — Manajemen Akun User (Admin Only)
 * ═══════════════════════════════════════════════════════════════════════════
 * CRUD akun user, toggle status aktif/nonaktif, reset password oleh admin.
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di file ini
 * ✗ Tidak ada HTML output langsung
 * ✓ Semua query via UserModel
 * ✓ Semua output via view() atau Response::json()
 * ✓ Admin tidak bisa menghapus/nonaktifkan dirinya sendiri
 * ═══════════════════════════════════════════════════════════════════════════
*/

class UserController extends Controller
{
    private UserModel $model;
    public function __construct()
    {
        $this->model = new UserModel();
    }

    // ────────────────────────────────────────────────────────────────────────
    // INDEX — Daftar semua user
    // Route: GET /manajemen-user
    // ────────────────────────────────────────────────────────────────────────
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $search  = $this->getQuery('q', '');
        $role    = $this->getQuery('role', '');
        $status  = $this->getQuery('status', '');
        $page    = max(1, (int) $this->getQuery('page', 1));
        $perPage = 20;
        $result = $this->model->getAllWithFilter($search, $role, $status, $page, $perPage);
        $stats  = $this->model->countByRole();
        $this->view('user/index', [
            'title'      => 'Manajemen User',
            'users'      => $result['data'],
            'total'      => $result['total'],
            'page'       => $result['page'],
            'perPage'    => $result['perPage'],
            'totalPages' => $result['totalPages'],
            'stats'      => $stats,
            'q'          => $search,
            'filterRole' => $role,
            'filterStatus' => $status,
            'breadcrumbs' => [
                ['label' => 'Manajemen User', 'url' => null]
            ]
        ], ['user']);
    }

    // ────────────────────────────────────────────────────────────────────────
    // CREATE — Form tambah user baru
    // Route: GET /manajemen-user/tambah
    // ────────────────────────────────────────────────────────────────────────
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->view('user/create', [
            'title' => 'Tambah User Baru',
            'breadcrumbs' => [
                ['label' => 'Manajemen User', 'url' => url('/manajemen-user')],
                ['label' => 'Tambah User', 'url' => null]
            ]
        ], ['user']);
    }

    // ────────────────────────────────────────────────────────────────────────
    // STORE — Proses simpan user baru
    // Route: POST /manajemen-user/tambah
    // ────────────────────────────────────────────────────────────────────────
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $namaLengkap = trim($this->getPost('nama_lengkap', ''));
        $email       = trim(strtolower($this->getPost('email', '')));
        $password    = $this->getPost('password', '');
        $passwordConf = $this->getPost('password_confirmation', '');
        $role        = $this->getPost('role', '');
        $isActive    = (int) $this->getPost('is_active', 1);
        $nomorTelp   = trim($this->getPost('nomor_telp', ''));
// ── Validasi ─────────────────────────────────────────────────────────
        $errors = [];
        if (empty($namaLengkap) || strlen($namaLengkap) < 3) {
            $errors['nama_lengkap'] = 'Nama lengkap minimal 3 karakter.';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid.';
        } elseif ($this->model->isEmailExists($email)) {
            $errors['email'] = 'Email sudah digunakan oleh user lain.';
        }

        if (empty($password) || strlen($password) < 8) {
            $errors['password'] = 'Password minimal 8 karakter.';
        } elseif ($password !== $passwordConf) {
            $errors['password_confirmation'] = 'Konfirmasi password tidak cocok.';
        }

        if (empty($role) || !in_array($role, ['admin', 'guru', 'siswa', 'ortu'])) {
            $errors['role'] = 'Role tidak valid.';
        }

        if (!empty($errors)) {
            $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', array_values($errors));
            $this->redirect('/manajemen-user/tambah');
            return;
        }

        // ── Simpan ───────────────────────────────────────────────────────────
        $data = [
            'email'        => $email,
            'password'     => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
            'nama_lengkap' => $namaLengkap,
            'role'         => $role,
            'is_active'    => $isActive,
            'nomor_telp'   => $nomorTelp ?: null,
        ];
        try {
            $newId = $this->model->createUser($data);
                        ActivityLogger::log('user_created', 'users', $newId, null, json_encode(
                            ['email' => $email,
                            'role' => $role],
                        ), "Admin membuat user baru: {$namaLengkap} ({$email}) role={$role}");
            $_SESSION['flash_success'] = "User \"{$namaLengkap}\" berhasil ditambahkan.";
            $this->redirect('/manajemen-user');
        } catch (\Exception $e) {
            $_SESSION['flash_error'] = 'Gagal menyimpan user. Silakan coba lagi.';
            $this->redirect('/manajemen-user/tambah');
        }
    }

    // ────────────────────────────────────────────────────────────────────────
    // SHOW — Detail user
    // Route: GET /manajemen-user/{id}
    // ────────────────────────────────────────────────────────────────────────
    public function show(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $user = $this->model->findById($id);
        if (!$user) {
            $_SESSION['flash_error'] = 'User tidak ditemukan.';
            $this->redirect('/manajemen-user');
            return;
        }

        $this->view('user/show', [
            'title' => 'Detail User — ' . htmlspecialchars($user['nama_lengkap']),
            'user'  => $user,
            'breadcrumbs' => [
                ['label' => 'Manajemen User', 'url' => url('/manajemen-user')],
                ['label' => $user['nama_lengkap'], 'url' => null]
            ]
        ], ['user']);
    }

    // ────────────────────────────────────────────────────────────────────────
    // EDIT — Form edit user
    // Route: GET /manajemen-user/{id}/edit
    // ────────────────────────────────────────────────────────────────────────
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $user = $this->model->findById($id);
        if (!$user) {
            $_SESSION['flash_error'] = 'User tidak ditemukan.';
            $this->redirect('/manajemen-user');
            return;
        }

        $this->view('user/edit', [
            'title' => 'Edit User — ' . htmlspecialchars($user['nama_lengkap']),
            'user'  => $user,
            'breadcrumbs' => [
                ['label' => 'Manajemen User', 'url' => url('/manajemen-user')],
                ['label' => 'Edit: ' . $user['nama_lengkap'], 'url' => null]
            ]
        ], ['user']);
    }

    // ────────────────────────────────────────────────────────────────────────
    // UPDATE — Proses update user
    // Route: POST /manajemen-user/{id}/edit
    // ────────────────────────────────────────────────────────────────────────
    public function update(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $user = $this->model->findById($id);
        if (!$user) {
            $_SESSION['flash_error'] = 'User tidak ditemukan.';
            $this->redirect('/manajemen-user');
            return;
        }

        $namaLengkap = trim($this->getPost('nama_lengkap', ''));
        $email       = trim(strtolower($this->getPost('email', '')));
        $role        = $this->getPost('role', '');
        $isActive    = (int) $this->getPost('is_active', 1);
        $nomorTelp   = trim($this->getPost('nomor_telp', ''));
// Admin tidak bisa menonaktifkan akunnya sendiri
        $authUser = $this->authUser();
        if ((int) $authUser['id'] === $id && $isActive === 0) {
            $_SESSION['flash_error'] = 'Anda tidak dapat menonaktifkan akun Anda sendiri.';
            $this->redirect("/manajemen-user/{$id}/edit");
            return;
        }

        // ── Validasi ─────────────────────────────────────────────────────────
        $errors = [];
        if (empty($namaLengkap) || strlen($namaLengkap) < 3) {
            $errors['nama_lengkap'] = 'Nama lengkap minimal 3 karakter.';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid.';
        } elseif ($this->model->isEmailExists($email, $id)) {
            $errors['email'] = 'Email sudah digunakan oleh user lain.';
        }
        if (empty($role) || !in_array($role, ['admin', 'guru', 'siswa', 'ortu'])) {
            $errors['role'] = 'Role tidak valid.';
        }

        if (!empty($errors)) {
            $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', array_values($errors));
            $this->redirect("/manajemen-user/{$id}/edit");
            return;
        }

        // Update email di tabel users juga (jika berubah)
        $emailChanged = $email !== $user['email'];
        if ($emailChanged) {
            $this->model->update($id, ['email' => $email]);
        }

        $this->model->updateUser($id, [
            'nama_lengkap' => $namaLengkap,
            'role'         => $role,
            'is_active'    => $isActive,
            'nomor_telp'   => $nomorTelp ?: null,
        ]);
                ActivityLogger::log('user_updated', 'users', $id, json_encode(
                    ['nama_lengkap' => $user['nama_lengkap'],
                    'role' => $user['role']],
                ), json_encode(
                    ['nama_lengkap' => $namaLengkap,
                    'role' => $role],
                ), "Admin mengubah data user ID={$id}: {$namaLengkap}");
        $_SESSION['flash_success'] = "User \"{$namaLengkap}\" berhasil diperbarui.";
        $this->redirect('/manajemen-user');
    }

    // ────────────────────────────────────────────────────────────────────────
    // DESTROY — Soft delete user
    // Route: POST /manajemen-user/{id}/hapus
    // ────────────────────────────────────────────────────────────────────────
    public function destroy(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $authUser = $this->authUser();
// Admin tidak bisa menghapus akunnya sendiri
        if ((int) $authUser['id'] === $id) {
            if ($this->isAjaxRequest()) {
                Response::error('Anda tidak dapat menghapus akun Anda sendiri.', 403);
                return;
            }
            $_SESSION['flash_error'] = 'Anda tidak dapat menghapus akun Anda sendiri.';
            $this->redirect('/manajemen-user');
            return;
        }

        $user = $this->model->findById($id);
        if (!$user) {
            if ($this->isAjaxRequest()) {
                Response::error('User tidak ditemukan.', 404);
                return;
            }
            $_SESSION['flash_error'] = 'User tidak ditemukan.';
            $this->redirect('/manajemen-user');
            return;
        }

        $this->model->softDelete($id, (int) $authUser['id']);
                ActivityLogger::log('user_deleted', 'users', $id, json_encode(
                    ['email' => $user['email'],
                    'role' => $user['role']],
                ), null, "Admin memindahkan user ke Gudang: {$user['nama_lengkap']}"
                . " ({$user['email']})");
        if ($this->isAjaxRequest()) {
                        Response::json(
                            ['success' => true,
                            'message' => "User \"{$user['nama_lengkap']}\" dipindahkan ke Gudang."],
                        );
            return;
        }

        $_SESSION['flash_success'] = "User \"{$user['nama_lengkap']}\" dipindahkan ke Gudang.";
        $this->redirect('/manajemen-user');
    }

    // ────────────────────────────────────────────────────────────────────────
    // TOGGLE STATUS — Aktifkan / nonaktifkan user
    // Route: POST /api/manajemen-user/{id}/toggle-status
    // ────────────────────────────────────────────────────────────────────────
    public function toggleStatus(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $authUser = $this->authUser();
        if ((int) $authUser['id'] === $id) {
            Response::error('Anda tidak dapat mengubah status akun Anda sendiri.', 403);
            return;
        }

        $user = $this->model->findById($id);
        if (!$user) {
            Response::error('User tidak ditemukan.', 404);
            return;
        }

        $this->model->toggleStatus($id);
        $newStatus = $user['is_active'] ? 'nonaktif' : 'aktif';
        ActivityLogger::log(
            'user_status_changed',
            'users',
            $id,
            json_encode(['is_active' => $user['is_active']]),
            json_encode(['is_active' => !$user['is_active']]),
            "Admin mengubah status user {$user['nama_lengkap']} menjadi {$newStatus}",
        );
        Response::json([
            'success'    => true,
            'message'    => "Status user diubah menjadi {$newStatus}.",
            'new_status' => !$user['is_active'],
            'label'      => $newStatus === 'aktif' ? 'Aktif' : 'Nonaktif',
        ]);
    }

    // ────────────────────────────────────────────────────────────────────────
    // RESET PASSWORD — Admin reset password user
    // Route: POST /api/manajemen-user/{id}/reset-password
    // ────────────────────────────────────────────────────────────────────────
    public function resetPassword(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $user = $this->model->findById($id);
        if (!$user) {
            Response::error('User tidak ditemukan.', 404);
            return;
        }

        $newPassword = trim($this->getPost('new_password', ''));
        $confirmPassword = trim($this->getPost('confirm_password', ''));
        if (empty($newPassword) || strlen($newPassword) < 8) {
            Response::error('Password baru minimal 8 karakter.', 422);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            Response::error('Konfirmasi password tidak cocok.', 422);
            return;
        }

        $hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $this->model->resetPassword($id, $hashed);
        ActivityLogger::log(
            'user_password_reset',
            'users',
            $id,
            null,
            null,
            "Admin mereset password user: {$user['nama_lengkap']} ({$user['email']})",
        );
        Response::json([
            'success' => true,
            'message' => "Password user \"{$user['nama_lengkap']}\" berhasil direset.",
        ]);
    }
}
