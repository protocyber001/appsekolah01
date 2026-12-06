<?php

/**
 * ════════════════════════════════════════════════════════════════════════════
 * StrukturOrganisasiController — Struktur Organisasi Sekolah
 * ════════════════════════════════════════════════════════════════════════════
 * - /struktur-organisasi         → bagan tampilan (semua user login)
 * - /struktur-organisasi/kelola  → CRUD jabatan (admin saja)
 * Pegawai dapat ditautkan ke akun user ATAU diisi manual (nama + foto).
 * ════════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../Core/Controller.php';
require_once __DIR__ . '/../Models/StrukturOrganisasiModel.php';
require_once __DIR__ . '/../Models/UserModel.php';
require_once __DIR__ . '/../Helpers/Response.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class StrukturOrganisasiController extends Controller
{
    private StrukturOrganisasiModel $model;

    private const TINGKAT_LABEL = [
        1 => 'Pimpinan',
        2 => 'Wakil / Kepala Bidang',
        3 => 'Koordinator',
        4 => 'Anggota / Staf',
    ];

    public function __construct()
    {
        $this->applyMiddleware([new AuthMiddleware()]);
        $this->model = new StrukturOrganisasiModel();
    }

    /**
     * Bagan struktur organisasi (semua user login).
     * Route: GET /struktur-organisasi
     */
    public function tampil(): void
    {
        $this->view('struktur_organisasi/tampil', [
            'title' => 'Struktur Organisasi',
            'struktur' => $this->model->getAll(),
            'tingkatLabel' => self::TINGKAT_LABEL,
        ]);
    }

    /**
     * Kelola jabatan (admin).
     * Route: GET /struktur-organisasi/kelola (form edit via ?edit={id})
     */
    public function kelola(): void
    {
        if (!$this->wajibAdmin()) {
            return;
        }

        $editId = (int) $this->getQuery('edit', 0);
        $editData = $editId > 0 ? $this->model->findById($editId) : false;

        $this->view('struktur_organisasi/kelola', [
            'title' => 'Kelola Struktur Organisasi',
            'struktur' => $this->model->getAll(),
            'editData' => $editData ?: null,
            'kandidatPegawai' => (new UserModel())->getKandidatPegawai(),
            'tingkatLabel' => self::TINGKAT_LABEL,
        ]);
    }

    /**
     * Simpan jabatan (tambah / update).
     * Route: POST /struktur-organisasi/kelola/simpan
     */
    public function simpan(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        if (!$this->wajibAdmin()) {
            return;
        }

        $this->validateCsrf();

        $id = (int) $this->getPost('id', 0);
        $namaJabatan = trim((string) $this->getPost('nama_jabatan', ''));
        $tingkat = (int) $this->getPost('tingkat', 1);
        $urutan = (int) $this->getPost('urutan', 0);
        $deskripsi = trim((string) $this->getPost('deskripsi', ''));
        $userId = (int) $this->getPost('user_id', 0);
        $namaPegawai = trim((string) $this->getPost('nama_pegawai', ''));

        if ($namaJabatan === '') {
            $_SESSION['flash_error'] = 'Nama jabatan wajib diisi.';
            $this->redirect('/struktur-organisasi/kelola');
        }

        if ($tingkat < 1 || $tingkat > 4) {
            $tingkat = 1;
        }

        $fotoPath = $this->simpanFoto();
        if ($fotoPath === false) {
            $_SESSION['flash_error'] = 'Gagal mengunggah foto (format jpg/png/webp, maks 2MB).';
            $this->redirect('/struktur-organisasi/kelola');
        }

        $data = [
            'nama_jabatan' => $namaJabatan,
            'tingkat' => $tingkat,
            'urutan' => $urutan,
            'deskripsi' => $deskripsi,
            'user_id' => $userId,
            'nama_pegawai' => $userId > 0 ? '' : $namaPegawai,
            'foto_pegawai' => $fotoPath !== '' ? $fotoPath : $this->fotoLama($id),
        ];

        if ($id > 0) {
            $ok = $this->model->update($id, $data);
            $pesan = $ok ? 'Jabatan berhasil diperbarui.' : 'Gagal memperbarui jabatan.';
        } else {
            $this->model->create($data);
            $ok = true;
            $pesan = 'Jabatan berhasil ditambahkan.';
        }

        $_SESSION[$ok ? 'flash_success' : 'flash_error'] = $pesan;
        $this->redirect('/struktur-organisasi/kelola');
    }

    /**
     * Hapus jabatan (soft delete).
     * Route: POST /struktur-organisasi/kelola/hapus
     */
    public function hapus(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        if (!$this->wajibAdmin()) {
            return;
        }

        $this->validateCsrf();

        $id = (int) $this->getPost('id', 0);
        if ($id <= 0 || !$this->model->findById($id)) {
            $_SESSION['flash_error'] = 'Jabatan tidak ditemukan.';
            $this->redirect('/struktur-organisasi/kelola');
        }

        $this->model->softDelete($id);
        $_SESSION['flash_success'] = 'Jabatan berhasil dihapus.';
        $this->redirect('/struktur-organisasi/kelola');
    }

    /**
     * Admin saja; user lain dilempar ke bagan tampilan.
     */
    private function wajibAdmin(): bool
    {
        if (($this->authUserRole() ?? '') !== 'admin') {
            $_SESSION['flash_error'] = 'Menu ini hanya untuk admin.';
            $this->redirect('/struktur-organisasi');

            return false;
        }

        return true;
    }

    /**
     * Path foto lama (dipakai bila form edit tidak mengunggah foto baru).
     */
    private function fotoLama(int $id): string
    {
        if ($id <= 0) {
            return '';
        }
        $lama = $this->model->findById($id);

        return (string) ($lama['foto_pegawai'] ?? '');
    }

    /**
     * Simpan foto pegawai yang diunggah; return path relatif atau ''.
     * Return false bila upload gagal (format/ukuran tidak valid).
     */
    private function simpanFoto(): string|false
    {
        if (!isset($_FILES['foto_pegawai']) || $_FILES['foto_pegawai']['error'] !== UPLOAD_ERR_OK) {
            return '';
        }

        $file = $_FILES['foto_pegawai'];
        if ($file['size'] > 2 * 1024 * 1024) {
            return false;
        }

        $info = @getimagesize($file['tmp_name']);
        $mime = $info['mime'] ?? '';
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            return false;
        }

        $dir = PUBLIC_PATH . '/uploads/struktur';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $ext = $extMap[$mime];
        $filename = 'so_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            return false;
        }

        return 'uploads/struktur/' . $filename;
    }
}
