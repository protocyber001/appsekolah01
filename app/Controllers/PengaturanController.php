<?php

require_once __DIR__ . '/../Core/Controller.php';
require_once __DIR__ . '/../Models/PengaturanModel.php';
require_once __DIR__ . '/../Models/UserModel.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';
require_once __DIR__ . '/../Helpers/Response.php';

class PengaturanController extends Controller
{
    public function __construct()
    {
        $this->applyMiddleware([new AuthMiddleware(), new RoleMiddleware('admin')]);
    }

    public function index(): void
    {
        $pengaturanModel = new PengaturanModel();
        $pengaturan = $pengaturanModel->getAllPengaturan();

        $userModel = new UserModel();
        $kandidatKepsek = $userModel->getKandidatKepalaSekolah();

        $kepsekId = (int) ($pengaturanModel->getValue('kepala_sekolah_user_id') ?? 0);

        $this->view('pengaturan/index', [
            'title' => 'Pengaturan Website',
            'pengaturan' => $pengaturan,
            'kandidatKepsek' => $kandidatKepsek,
            'kepalaSekolahUserId' => $kepsekId,
        ], ['pengaturan']);
    }

    /**
     * Simpan pilihan user kepala sekolah (kosong = hapus).
     * Route: POST /pengaturan/kepala-sekolah
     */
    public function simpanKepalaSekolah(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        $this->validateCsrf();

        $userId = (int) ($_POST['kepala_sekolah_user_id'] ?? 0);
        $pengaturanModel = new PengaturanModel();

        if ($userId <= 0) {
            $pengaturanModel->setValue('kepala_sekolah_user_id', '');
            $_SESSION['flash_success'] = 'Kepala sekolah dikosongkan.';
            $this->redirect('/pengaturan');
        }

        $userModel = new UserModel();
        $user = $userModel->findById($userId);
        if (
            $user === false
            || !in_array($user['role'], ['admin', 'guru'], true)
            || (int) $user['is_active'] !== 1
        ) {
            $_SESSION['flash_error'] = 'User tidak valid (wajib role admin/guru aktif).';
            $this->redirect('/pengaturan');
        }

        $pengaturanModel->setValue('kepala_sekolah_user_id', (string) $userId);
        $_SESSION['flash_success'] = 'Kepala sekolah berhasil disimpan: '
            . ($user['nama_lengkap'] ?? '');
        $this->redirect('/pengaturan');
    }

    public function update(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        // Validasi CSRF
        $this->validateCsrf();

        $pengaturanModel = new PengaturanModel();

        $dataToUpdate = [
            'nama_sekolah' => trim($_POST['nama_sekolah'] ?? ''),
            'alamat_sekolah' => trim($_POST['alamat_sekolah'] ?? ''),
            'telepon_sekolah' => trim($_POST['telepon_sekolah'] ?? ''),
            'email_sekolah' => trim($_POST['email_sekolah'] ?? ''),
            'website_sekolah' => trim($_POST['website_sekolah'] ?? ''),
            'peta_lokasi' => $_POST['peta_lokasi'] ?? '',
            'latitude_sekolah' => trim($_POST['latitude_sekolah'] ?? ''),
            'longitude_sekolah' => trim($_POST['longitude_sekolah'] ?? ''),
            'auto_purge_days' => (int) ($_POST['auto_purge_days'] ?? 0),
        ];

        // Validasi minimal
        if (empty($dataToUpdate['nama_sekolah'])) {
            $_SESSION['flash_error'] = 'Nama sekolah wajib diisi.';
            header('Location: /pengaturan');
            exit;
        }

        // Handle upload logo
        $uploadDir = __DIR__ . '/../../public/assets/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (isset($_FILES['logo_sekolah']) && $_FILES['logo_sekolah']['error'] === UPLOAD_ERR_OK) {
            $allowedMime = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/svg+xml'];
            if (in_array($_FILES['logo_sekolah']['type'], $allowedMime)) {
                $ext = pathinfo($_FILES['logo_sekolah']['name'], PATHINFO_EXTENSION);
                $logoName = 'logo_' . time() . '.' . strtolower($ext);
                if (
                    move_uploaded_file($_FILES['logo_sekolah']['tmp_name'], $uploadDir . $logoName)
                ) {
                    $pengaturanModel->updateLogo('/assets/uploads/' . $logoName);
                }
            }
        }

        // Handle upload banner
        if (isset($_FILES['banner_web']) && $_FILES['banner_web']['error'] === UPLOAD_ERR_OK) {
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
            if (in_array($_FILES['banner_web']['type'], $allowedMime)) {
                $ext = pathinfo($_FILES['banner_web']['name'], PATHINFO_EXTENSION);
                $bannerName = 'banner_' . time() . '.' . strtolower($ext);
                if (
                    move_uploaded_file($_FILES['banner_web']['tmp_name'], $uploadDir . $bannerName)
                ) {
                    $pengaturanModel->updateBanner('/assets/uploads/' . $bannerName);
                }
            }
        }

        if ($pengaturanModel->updatePengaturan($dataToUpdate)) {
            $_SESSION['flash_success'] = 'Pengaturan berhasil diperbarui.';
        } else {
            $_SESSION['flash_error'] = 'Gagal memperbarui pengaturan.';
        }

        header('Location: /pengaturan');
        exit;
    }

    // ── Pengaturan Absensi QR ─────────────────────────────────────────────────

    public function updateQr(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        $this->validateCsrf();

        $prefix = strtoupper(trim($_POST['qr_token_prefix'] ?? 'SKL'));
        $length = (int) ($_POST['qr_token_length'] ?? 32);
        $expiry = max(0, (int) ($_POST['qr_card_expiry'] ?? 0));
        $mode = in_array(
            $_POST['qr_scan_mode'] ?? '',
            ['petugas',
            'mandiri',
            'keduanya'],
        ) ? $_POST['qr_scan_mode'] : 'petugas';

        if (!preg_match('/^[A-Z]{2,5}$/', $prefix)) {
            $_SESSION['flash_error'] = 'Prefix token harus 2–5 huruf kapital (A–Z).';
            header('Location: /pengaturan');
            exit;
        }
        if ($length < 16 || $length > 128) {
            $_SESSION['flash_error'] = 'Panjang token harus antara 16–128.';
            header('Location: /pengaturan');
            exit;
        }

        $pengaturanModel = new PengaturanModel();
        $pengaturanModel->updatePengaturan([
            'qr_token_prefix' => $prefix,
            'qr_token_length' => (string) $length,
            'qr_card_expiry' => (string) $expiry,
            'qr_scan_mode' => $mode,
        ]);

        $_SESSION['flash_success'] = 'Pengaturan QR berhasil disimpan.';
        header('Location: /pengaturan');
        exit;
    }

    public function regenerateTokens(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        $this->validateCsrf();

        require_once APP_PATH . '/Models/SiswaModel.php';
        $siswaModel = new SiswaModel();
        $count = $siswaModel->regenerateAllTokens();

        Response::json([
            'success' => true,
            'data' => ['jumlah' => $count],
            'message' => "Token QR {$count} siswa aktif berhasil diperbarui.",
        ]);
    }

    // ── Pengaturan Session Timeout ────────────────────────────────────────────

    /**
     * Update session timeout untuk smartphone dan desktop
     * HANYA validasi field timeout, bukan field lain
     * Route terpisah agar tidak conflict dengan validasi update() untuk info sekolah
     */
    public function updateSessionTimeout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        $this->validateCsrf();

        // Parse timeout values
        $smartphoneTimeout = (int) ($_POST['session_timeout_smartphone'] ?? 21600);
        $desktopTimeout = (int) ($_POST['session_timeout_desktop'] ?? 3600);

        // Validasi timeout: minimal 30 menit (1800s), maksimal 24 jam (86400s)
        if ($smartphoneTimeout < 1800 || $smartphoneTimeout > 86400) {
            $_SESSION['flash_error'] = 'Session timeout smartphone harus antara 30 menit '
                . '(1800 detik) hingga 24 jam (86400 detik).';
            header('Location: /pengaturan');
            exit;
        }

        if ($desktopTimeout < 1800 || $desktopTimeout > 86400) {
            $_SESSION['flash_error'] = 'Session timeout desktop harus antara 30 menit (1800 detik) '
                . 'hingga 24 jam (86400 detik).';
            header('Location: /pengaturan');
            exit;
        }

        // Update ke database
        $pengaturanModel = new PengaturanModel();
        $pengaturanModel->updatePengaturan([
            'session_timeout_smartphone' => (string) $smartphoneTimeout,
            'session_timeout_desktop' => (string) $desktopTimeout,
        ]);

        $_SESSION['flash_success'] = 'Pengaturan session timeout berhasil disimpan.';
        header('Location: /pengaturan');
        exit;
    }
}
