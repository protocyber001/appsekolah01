<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ProfilController — Halaman Profil User
 * ═══════════════════════════════════════════════════════════════════════════
 * Menampilkan profil pemilik akun yang sedang login
 * ═══════════════════════════════════════════════════════════════════════════
 */
class ProfilController extends Controller
{
    private UserModel $userModel;
    private SiswaModel $siswaModel;
    private GuruModel $guruModel;
    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->siswaModel = new SiswaModel();
        $this->guruModel = new GuruModel();
    }

    /**
     * Tampilkan profil user yang sedang login
     * Route: GET /profil
     * Middleware: auth
     */
    public function index(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        if (!$user) {
            $this->redirect('/login');
        }

        // Ambil data role-specific yang paling update
        $roleData = null;
        if ($user['role'] === 'siswa') {
            $roleData = $this->siswaModel->getByUserId($user['id']);
        } elseif ($user['role'] === 'guru') {
            $roleData = $this->guruModel->getByUserId($user['id']);
        }

        // Ambil data user dari session sebagai basis
        $profileData = [
            'id' => $user['id'],
            'email' => $user['email'],
            'nama_lengkap' => $user['nama_lengkap'] ?? 'User',
            'role' => $user['role'],
            'is_active' => $user['is_active'] ?? 1,
            'created_at' => $user['created_at'] ?? null,
            'last_login' => $user['last_login'] ?? null,
            'foto' => $user['foto'] ?? null,
            'alamat' => $roleData['alamat'] ?? null,
            'no_hp' => $roleData['no_hp'] ?? null,
        ];
        // Gabungkan dengan data spesifik dari database
        if ($roleData) {
            $profileData = array_merge($profileData, $roleData);
        }

        // Prioritize foto from rolle table, fallback to users table if empty
        if (empty($profileData['foto'])) {
            $freshUser = $this->userModel->findById($user['id']);
            $profileData['foto'] = $freshUser['foto'] ?? null;
        }

        // Fetch data tambahan yang hanya ada di halaman index
        if ($user['role'] === 'siswa') {
            $kelasData = $this->siswaModel->getKelasCurrent($user['id']);
            $profileData['nama_kelas'] = $kelasData['nama_kelas'] ?? '-';
            // Construct full foto path for siswa
            if (!empty($profileData['foto'])) {
                $profileData['foto_url'] = fotoUrl($profileData['foto'], 'siswa');
            }
        } elseif ($user['role'] === 'guru') {
            $mapelList = $this->guruModel->getMapelByGuruUserId($user['id']);
            $profileData['mapel'] = !empty($mapelList) ? $mapelList : [];
            // Construct full foto path for guru
            if (!empty($profileData['foto'])) {
                $profileData['foto_url'] = fotoUrl($profileData['foto'], 'guru');
            }
        }

        // Kartu QR login staff (hanya admin/guru)
        $qrKartu = null;
        if (in_array($user['role'], ['admin', 'guru'], true)) {
            $fresh = $this->userModel->findById($user['id']);
            $qrToken = $fresh['qr_token'] ?? null;
            $qrKartu = ['token' => $qrToken, 'qr' => null, 'punya_pin' => false];
            if ($qrToken) {
                $qrKartu['qr'] = QrCodeGenerator::generate(
                    $qrToken,
                    'staff-' . $user['id'],
                    220,
                );
            }
        }

        $this->view('profil/index', [
            'title' => 'Profil Saya',
            'profile' => $profileData,
            'activeRole' => $user['role'],
            'qrKartu' => $qrKartu,
            'breadcrumbs' => [
                ['label' => 'Profil Saya', 'url' => null],
            ],
        ]);
    }

    /**
     * Tampilkan form edit profil
     * Route: GET /profil/edit
     * Middleware: auth
     */
    public function edit(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        if (!$user) {
            $this->redirect('/login');
        }

        // Ambil data role-specific yang paling update
        $roleData = null;
        if ($user['role'] === 'siswa') {
            $roleData = $this->siswaModel->getByUserId($user['id']);
        } elseif ($user['role'] === 'guru') {
            $roleData = $this->guruModel->getByUserId($user['id']);
        }

        // Ambil data user dari session sebagai basis, tapi prioritaskan data dari role table
        $freshUser = $this->userModel->findById($user['id']);
        $profileData = [
            'id' => $user['id'],
            'email' => $user['email'],
            'nama_lengkap' => $roleData['nama_lengkap']
                ?? $freshUser['nama_lengkap']
                ?? $user['nama_lengkap']
                ?? $user['nama']
                ?? 'User',
            'role' => $user['role'],
            'created_at' => $freshUser['created_at'] ?? $user['created_at'] ?? null,
            'alamat_lengkap' => $roleData['alamat'] ?? '',
            'nomor_telp' => $roleData['no_hp'] ?? '',
            // Prioritize foto from role table, fallback to users table
            'foto' => $roleData['foto'] ?? $freshUser['foto'] ?? $user['foto'] ?? null,
        ];
        // Construct full foto URL for both siswa and guru
        if (!empty($profileData['foto'])) {
            if ($user['role'] === 'siswa') {
                $profileData['foto_url'] = fotoUrl($profileData['foto'], 'siswa');
            } elseif ($user['role'] === 'guru') {
                $profileData['foto_url'] = fotoUrl($profileData['foto'], 'guru');
            }
        }

        $this->view('profil/edit', [
            'title' => 'Edit Profil',
            'profile' => $profileData,
            'activeRole' => $user['role'],
            'breadcrumbs' => [
                ['label' => 'Profil Saya', 'url' => url('/profil')],
                ['label' => 'Edit Profil', 'url' => null],
            ],
        ]);
    }

    /**
     * Handle photo upload
     * Route: POST /profil/upload-foto
     * Middleware: auth
     */
    public function uploadFoto(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        $user = $this->authUser();
        if (!$user) {
            Response::json(['success' => false, 'message' => 'Unauthorized']);
        }

        // Validasi CSRF token
        $csrf = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        file_put_contents(
            STORAGE_PATH . '/logs/app.log',
            'CSRF Token Received: ' . $csrf . "\n",
            FILE_APPEND,
        );
        file_put_contents(
            STORAGE_PATH . '/logs/app.log',
            'CSRF Token Session: ' . $_SESSION['csrf_token'] . "\n",
            FILE_APPEND,
        );
        if (!$csrf || !hash_equals($_SESSION['csrf_token'], $csrf)) {
            http_response_code(403);
            Response::json(['success' => false, 'message' => 'CSRF token invalid']);
        }

        // Validasi file upload
        if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            Response::json(
                ['success' => false,
                'message' => 'File tidak ditemukan atau error saat upload'],
            );
        }

        $file = $_FILES['foto'];
        // Validasi tipe file
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mimeType, $allowedMimes)) {
            Response::json(
                ['success' => false,
                'message' => 'Hanya file JPG, PNG, atau WebP yang diizinkan'],
            );
        }

        // Validasi ukuran file (max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            Response::json(['success' => false, 'message' => 'Ukuran file maksimal 5MB']);
        }

        // Generate nama file unik berdasarkan role
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $rolePrefix = $user['role'] === 'guru' ? 'guru' : 'siswa';
        $randomHash = bin2hex(random_bytes(5));
        // Generate 10-char hex string
        $filename = $rolePrefix . '_' . time() . '_' . $randomHash . '.' . $ext;
        // Set upload directory berdasarkan role
        $uploadDir = __DIR__ . '/../../public/uploads/foto_' . $rolePrefix . '/';
        // Buat direktori jika belum ada
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $uploadPath = $uploadDir . $filename;
        $publicPath = '/uploads/foto_' . $rolePrefix . '/' . $filename;
        // Pindahkan file
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            Response::json(['success' => false, 'message' => 'Gagal menyimpan file']);
        }

        // Hapus foto lama jika ada
        if (!empty($user['foto'])) {
            $oldPath = __DIR__ . '/../../public' . $user['foto'];
            if (file_exists($oldPath) && is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        // Update database - sesuai role
        $result = false;
        if ($user['role'] === 'guru') {
            // Update guru table untuk guru
            $stmt = $this->userModel->getPdo()->prepare('
                UPDATE guru 
                SET foto = :foto, updated_at = NOW() 
                WHERE user_id = :user_id
            ');
            $result = $stmt->execute([
                        ':foto' => $publicPath,
                        ':user_id' => $user['id'],
            ]);
        } elseif ($user['role'] === 'siswa') {
            // Update siswa table untuk siswa
            $stmt = $this->userModel->getPdo()->prepare('
                UPDATE siswa 
                SET foto = :foto, updated_at = NOW() 
                WHERE user_id = :user_id
            ');
            $result = $stmt->execute([
                ':foto' => $publicPath,
                ':user_id' => $user['id'],
            ]);
        } else {
            // Fallback untuk role lain (admin, ortu) - update users table
            $stmt = $this->userModel->getPdo()->prepare('
                UPDATE users 
                SET foto = :foto, updated_at = NOW() 
                WHERE id = :id
            ');
            $result = $stmt->execute([
                ':foto' => $publicPath,
                ':id' => $user['id'],
            ]);
        }

        if ($result) {
            // Log activity
            ActivityLogger::log('update', 'profil', $user['id'], null, null, 'Update foto profil');
            Response::json([
                'success' => true,
                'message' => 'Foto profil berhasil diperbarui',
                'foto' => $publicPath,
            ]);
        } else {
            // Delete uploaded file if DB update fails
            @unlink($uploadPath);
            Response::json(
                ['success' => false,
                'message' => 'Gagal menyimpan perubahan ke database'],
            );
        }
    }

    /**
     * Handle profile update
     * Route: POST /profil/update
     * Middleware: auth
     */
    public function update(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        $user = $this->authUser();
        if (!$user) {
            Response::json(['success' => false, 'message' => 'Unauthorized']);
        }

        // Validasi input
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        // Validasi CSRF
        $csrf = $data['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!$csrf || !hash_equals($_SESSION['csrf_token'], $csrf)) {
            http_response_code(403);
            Response::json(['success' => false, 'message' => 'CSRF token invalid']);
        }

        $errors = [];
        if (empty($data['nama_lengkap'])) {
            $errors['nama_lengkap'] = 'Nama lengkap wajib diisi';
        }

        // Validasi nomor telepon (hanya angka dan +)
        if (!empty($data['nomor_telp'])) {
            if (
                !preg_match(
                    '/^(\+62|0)[0-9]{9,12}$/',
                    preg_replace(
                        '/\s+/',
                        '',
                        $data['nomor_telp']
                    ),
                )
            ) {
                $errors['nomor_telp'] = 'Nomor telepon tidak valid';
            }
        }

        if (!empty($errors)) {
            Response::json(
                ['success' => false,
                'message' => 'Validasi gagal',
                'errors' => $errors],
                422,
            );
        }

        // Prepare fields for update
        $updateData = [
            'nama_lengkap' => $data['nama_lengkap'] ?? null,
            'nomor_telp' => $data['nomor_telp'] ?? null,
            'alamat_lengkap' => $data['alamat_lengkap'] ?? null,
        ];
        // Update data based on role
        $roleUpdateResult = false;
        if ($user['role'] === 'guru') {
            $guruModel = new GuruModel();
            $roleUpdateResult = $guruModel->updateByUserId($user['id'], [
                'no_hp' => $updateData['nomor_telp'],
                'alamat' => $updateData['alamat_lengkap'],
            ]);
        } elseif ($user['role'] === 'siswa') {
            $siswaModel = new SiswaModel();
            $roleUpdateResult = $siswaModel->updateByUserId($user['id'], [
                'no_hp' => $updateData['nomor_telp'],
                'alamat' => $updateData['alamat_lengkap'],
            ]);
        }

        // Also update the users table for nama_lengkap
        $userUpdateResult = $this->userModel->update($user['id'], [
            'nama_lengkap' => $updateData['nama_lengkap'],
        ]);
        if ($roleUpdateResult || $userUpdateResult) {
            // Log activity
            ActivityLogger::log(
                'update',
                'profil',
                $user['id'],
                null,
                $updateData,
                'Update profil user',
            );
            // Update session data
            $_SESSION['user']['nama_lengkap'] = $updateData['nama_lengkap'];
            Response::json([
                'success' => true,
                'message' => 'Profil berhasil diperbarui',
            ]);
        } else {
            Response::json(
                ['success' => false,
                'message' => 'Tidak ada perubahan untuk disimpan.'],
            );
        }
    }

    /**
     * Tampilkan form ubah email
     * Route: GET /profil/ubah-email
     * Middleware: auth
     */
    public function ubahEmailForm(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        if (!$user) {
            $this->redirect('/login');
        }

        $this->view('profil/ubah-email', [
            'title' => 'Ubah Email',
            'currentEmail' => $user['email'],
            'breadcrumbs' => [
                ['label' => 'Profil Saya', 'url' => url('/profil')],
                ['label' => 'Ubah Email', 'url' => null],
            ],
        ]);
    }

    /**
     * Handle email change
     * Route: POST /profil/ubah-email
     * Middleware: auth
     */
    public function ubahEmail(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        $user = $this->authUser();
        if (!$user) {
            Response::json(['success' => false, 'message' => 'Unauthorized']);
        }

        // Fetch fresh user data with password from database
        $currentUser = $this->userModel->findById($user['id']);
        if (!$currentUser) {
            Response::json(['success' => false, 'message' => 'User not found']);
        }

        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        // Validasi CSRF Token
        $csrfToken = trim($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '');
        $sessionToken = trim($_SESSION['csrf_token'] ?? '');
        if (!$csrfToken || !$sessionToken || !hash_equals($sessionToken, $csrfToken)) {
            Response::json(
                ['success' => false,
                'message' => 'Session expired. Please refresh the page and try again.'],
                403,
            );
        }

        $errors = [];
        // Validasi password lama
        if (empty($data['password_lama'] ?? '')) {
            $errors['password_lama'] = 'Password lama wajib diisi';
        } else {
            // Verify old password using password from database
            if (!password_verify(trim($data['password_lama']), $currentUser['password'])) {
                $errors['password_lama'] = 'Password lama tidak sesuai';
            }
        }

        // Validasi email baru
        if (empty($data['email_baru'] ?? '')) {
            $errors['email_baru'] = 'Email baru wajib diisi';
        } elseif (!filter_var(trim($data['email_baru']), FILTER_VALIDATE_EMAIL)) {
            $errors['email_baru'] = 'Format email tidak valid';
        } elseif (trim($data['email_baru']) === $user['email']) {
            $errors['email_baru'] = 'Email baru harus berbeda dengan email saat ini';
        } else {
            // Check if email sudah terdaftar
            $stmt = $this->userModel->getPdo()->prepare('
                SELECT id FROM users 
                WHERE email = :email AND id != :id AND deleted_at IS NULL
                LIMIT 1
            ');
            $stmt->execute([
                ':email' => trim($data['email_baru']),
                ':id' => $user['id'],
            ]);
            if ($stmt->fetch()) {
                $errors['email_baru'] = 'Email sudah terdaftar di sistem';
            }
        }

        if (!empty($errors)) {
            Response::json(
                ['success' => false,
                'message' => 'Validasi gagal',
                'errors' => $errors],
                422,
            );
        }

        // Update email di database
        $stmt = $this->userModel->getPdo()->prepare('
            UPDATE users 
            SET email = :email, updated_at = NOW() 
            WHERE id = :id
        ');
        $result = $stmt->execute([
            ':email' => trim($data['email_baru']),
            ':id' => $user['id'],
        ]);
        if ($result) {
            Response::json([
                'success' => true,
                'message' => 'Email berhasil diubah. Silakan login kembali dengan email baru Anda.',
            ]);
        } else {
            Response::json(['success' => false, 'message' => 'Gagal mengubah email']);
        }
    }

    /**
     * Tampilkan form ubah password
     * Route: GET /profil/ubah-password
     * Middleware: auth
     */
    public function ubahPasswordForm(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        if (!$user) {
            $this->redirect('/login');
        }

        $this->view('profil/ubah-password', [
            'title' => 'Ubah Password',
            'breadcrumbs' => [
                ['label' => 'Profil Saya', 'url' => url('/profil')],
                ['label' => 'Ubah Password', 'url' => null],
            ],
        ]);
    }

    /**
     * Handle password change
     * Route: POST /profil/ubah-password
     * Middleware: auth
     */
    public function ubahPassword(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        $user = $this->authUser();
        if (!$user) {
            Response::json(['success' => false, 'message' => 'Unauthorized']);
        }

        // Fetch fresh user data with password from database
        $currentUser = $this->userModel->findById($user['id']);
        if (!$currentUser) {
            Response::json(['success' => false, 'message' => 'User not found']);
        }

        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        // Validasi CSRF Token
        $csrfToken = trim($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $data['csrf_token'] ?? '');
        $sessionToken = trim($_SESSION['csrf_token'] ?? '');
        if (!$csrfToken || !$sessionToken || !hash_equals($sessionToken, $csrfToken)) {
            Response::json(
                ['success' => false,
                'message' => 'Session expired. Please refresh the page and try again.'],
                403,
            );
        }

        $errors = [];
        // Validasi password lama
        if (empty($data['password_lama'] ?? '')) {
            $errors['password_lama'] = 'Password lama wajib diisi';
        } else {
            // Verify old password using password from database
            if (!password_verify(trim($data['password_lama']), $currentUser['password'])) {
                $errors['password_lama'] = 'Password lama tidak sesuai';
            }
        }

        // Validasi password baru
        if (empty($data['password_baru'] ?? '')) {
            $errors['password_baru'] = 'Password baru wajib diisi';
        } elseif (strlen(trim($data['password_baru'])) < 8) {
            $errors['password_baru'] = 'Password minimal 8 karakter';
        } elseif (trim($data['password_baru']) === trim($data['password_lama'] ?? '')) {
            $errors['password_baru'] = 'Password baru tidak boleh sama dengan password lama';
        }

        // Validasi konfirmasi password
        if (empty($data['password_baru_konfirmasi'] ?? '')) {
            $errors['password_baru_konfirmasi'] = 'Konfirmasi password wajib diisi';
        } elseif (trim($data['password_baru']) !== trim($data['password_baru_konfirmasi'])) {
            $errors['password_baru_konfirmasi'] = 'Konfirmasi password tidak sesuai';
        }

        if (!empty($errors)) {
            Response::json(
                ['success' => false,
                'message' => 'Validasi gagal',
                'errors' => $errors],
                422,
            );
        }

        // Hash password baru
        $passwordHash = password_hash(
            trim($data['password_baru']),
            PASSWORD_BCRYPT,
            ['cost' => 12],
        );
        // Update password di database
        $stmt = $this->userModel->getPdo()->prepare('
            UPDATE users 
            SET password = :password, updated_at = NOW() 
            WHERE id = :id
        ');
        $result = $stmt->execute([
            ':password' => $passwordHash,
            ':id' => $user['id'],
        ]);
        if ($result) {
            Response::json([
                'success' => true,
                'message' => 'Password berhasil diubah. Silakan login kembali dengan '
                    . 'password baru Anda.',
            ]);
        } else {
            Response::json(['success' => false, 'message' => 'Gagal mengubah password']);
        }
    }

    /**
     * Generate / regenerasi token kartu QR login staff.
     * Route: POST /profil/qr-kartu | Middleware: auth
     */
    public function kartuQrGenerate(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        $user = $this->authUser();
        if (!$user || !in_array($user['role'], ['admin', 'guru'], true)) {
            Response::error('Hanya staff (admin/guru) yang dapat memiliki kartu QR.', 403);
        }

        $token = $this->userModel->setQrToken((int) $user['id']);
        $qr = QrCodeGenerator::generate($token, 'staff-' . $user['id'], 220);

        Response::success('Kartu QR berhasil dibuat.', [
            'token' => $token,
            'qr_image' => $qr['data_uri'] ?? ($qr['url'] ?? null),
        ]);
    }

    /**
     * Set / hapus PIN faktor kedua kartu QR staff.
     * Route: POST /profil/qr-pin | Middleware: auth
     * Body: { pin: "1234" } atau { hapus: 1 }
     */
    public function kartuQrPin(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        $user = $this->authUser();
        if (!$user || !in_array($user['role'], ['admin', 'guru'], true)) {
            Response::error('Hanya staff (admin/guru) yang dapat memiliki kartu QR.', 403);
        }

        $data = json_decode((string) file_get_contents('php://input'), true) ?? $_POST;

        if (!empty($data['hapus'])) {
            $this->userModel->setQrPinHash((int) $user['id'], null);
            Response::success(
                'PIN kartu QR dihapus. Kartu QR otomatis nonaktif '
                . 'hingga PIN diatur kembali.',
            );
        }

        $pin = trim((string) ($data['pin'] ?? ''));
        if (!preg_match('/^\d{4,8}$/', $pin)) {
            Response::error('PIN harus berupa 4 sampai 8 digit angka.', 422);
        }

        $fresh = $this->userModel->findById((int) $user['id']);
        if (empty($fresh['qr_token'])) {
            Response::error(
                'Buat kartu QR terlebih dahulu sebelum mengatur PIN.',
                400,
            );
        }

        $this->userModel->setQrPinHash(
            (int) $user['id'],
            password_hash($pin, PASSWORD_DEFAULT),
        );

        Response::success('PIN kartu QR berhasil disimpan. Kartu QR siap dipakai login.');
    }
}
