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
            'struktur' => $this->model->getAllStruktur(),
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
            'struktur' => $this->model->getAllStruktur(),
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

        $parentId = (int) $this->getPost('parent_id', 0);
        if ($parentId < 0) {
            $parentId = 0;
        }
        if ($parentId > 0) {
            $pesanGagal = $this->validasiParent($parentId, $id);
            if ($pesanGagal !== '') {
                $_SESSION['flash_error'] = $pesanGagal;
                $this->redirect('/struktur-organisasi/kelola');
            }
        }

        $fotoTerunggah = trim((string) $this->getPost('foto_terunggah', ''));
        if ($fotoTerunggah !== '' && !str_contains($fotoTerunggah, '..')) {
            $fotoPath = $fotoTerunggah;
        } else {
            $hasil = $this->prosesFoto();
            if ($hasil === false) {
                $_SESSION['flash_error'] = 'Gagal memproses foto (format jpg/png/webp).';
                $this->redirect('/struktur-organisasi/kelola');
            }
            $fotoPath = $hasil['path'];
        }

        $data = [
            'nama_jabatan' => $namaJabatan,
            'tingkat' => $tingkat,
            'parent_id' => $parentId,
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
     * Simpan posisi kartu (mode mindmap) dari AJAX drag.
     * Body JSON: {posisi: [{id, x, y}, ...]} atau {id, x, y} tunggal.
     * Route: POST /struktur-organisasi/posisi
     */
    public function simpanPosisi(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        if (!$this->wajibAdmin()) {
            return;
        }

        $this->validateCsrf();

        $raw = file_get_contents('php://input');
        $data = json_decode($raw !== false ? $raw : '', true);
        if (!is_array($data)) {
            Response::error('Data tidak valid.', 400);
        }

        $posisi = isset($data['posisi']) && is_array($data['posisi'])
            ? $data['posisi']
            : [$data];

        $list = [];
        foreach ($posisi as $p) {
            if (!is_array($p) || !isset($p['id'], $p['x'], $p['y'])) {
                continue;
            }
            $id = (int) $p['id'];
            $x = (int) $p['x'];
            $y = (int) $p['y'];
            // posisi negatif diizinkan — kartu boleh keluar area putih ke kiri/atas
            if ($id <= 0 || $x < -5000 || $y < -5000 || $x > 20000 || $y > 20000) {
                continue;
            }
            $list[] = ['id' => $id, 'x' => $x, 'y' => $y];
        }

        if ($list === []) {
            Response::error('Tidak ada posisi yang valid untuk disimpan.', 400);
        }

        if (!$this->model->updatePosisi($list)) {
            Response::error('Gagal menyimpan tata letak.', 500);
        }

        Response::success('Tata letak tersimpan.');
    }

    /**
     * Reset tata letak mindmap — kembali ke bagan otomatis.
     * Route: POST /struktur-organisasi/posisi/reset
     */
    public function resetPosisi(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        if (!$this->wajibAdmin()) {
            return;
        }

        $this->validateCsrf();

        $this->model->resetPosisi();
        $_SESSION['flash_success'] = 'Tata letak direset — bagan kembali otomatis.';
        $this->redirect('/struktur-organisasi');
    }

    /**
     * Duplikat jabatan: salinan dengan urutan sejajar sumber,
     * lalu diarahkan ke form Edit untuk disesuaikan.
     * Route: POST /struktur-organisasi/kelola/duplikat
     */
    public function duplikat(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        if (!$this->wajibAdmin()) {
            return;
        }

        $this->validateCsrf();

        $id = (int) $this->getPost('id', 0);
        $sumber = $id > 0 ? $this->model->findById($id) : false;
        if ($sumber === false) {
            $_SESSION['flash_error'] = 'Jabatan tidak ditemukan.';
            $this->redirect('/struktur-organisasi/kelola');
        }

        $nama = trim((string) $sumber['nama_jabatan']) . ' (Salinan)';
        $baruId = $this->model->create([
            'nama_jabatan' => mb_substr($nama, 0, 150),
            'tingkat' => (int) $sumber['tingkat'],
            'parent_id' => (int) ($sumber['parent_id'] ?? 0),
            'urutan' => (int) $sumber['urutan'],
            'deskripsi' => (string) ($sumber['deskripsi'] ?? ''),
            'user_id' => (int) ($sumber['user_id'] ?? 0),
            'nama_pegawai' => (string) ($sumber['nama_pegawai'] ?? ''),
            'foto_pegawai' => (string) ($sumber['foto_pegawai'] ?? ''),
        ]);

        $_SESSION['flash_success'] = 'Jabatan diduplikat — sesuaikan datanya lalu simpan.';
        $this->redirect('/struktur-organisasi/kelola?edit=' . $baruId);
    }

    /**
     * Upload foto instan (AJAX) dari form kelola; return path + url.
     * Foto > 2MB otomatis dikompres (tanpa mengubah dimensi).
     * Route: POST /struktur-organisasi/kelola/upload-foto
     */
    public function uploadFoto(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Metode tidak diizinkan', 405);
        }

        if (!$this->wajibAdmin()) {
            return;
        }

        $this->validateCsrf();

        $hasil = $this->prosesFoto();
        if ($hasil === false || $hasil['path'] === '') {
            Response::error('Gagal mengunggah foto (format jpg/png/webp).', 400);
        }

        Response::success(
            'Foto terunggah.',
            [
                'path' => $hasil['path'],
                'url' => fotoUrl($hasil['path']),
                'dikompres' => $hasil['dikompres'],
            ],
        );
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
        }

        return true;
    }

    /**
     * Validasi parent jabatan: harus ada, bukan diri sendiri, dan tidak
     * membentuk siklus (parent tidak boleh merupakan turunannya).
     * Return pesan error, atau '' bila valid.
     */
    private function validasiParent(int $parentId, int $id): string
    {
        $p = $parentId;
        $jagaJebol = 0;
        while ($p > 0 && $jagaJebol < 50) {
            if ($p === $id) {
                return 'Parent tidak boleh membentuk lingkaran (siklus) hierarki.';
            }
            $row = $this->model->findById($p);
            if ($row === false) {
                return 'Jabatan atasan (parent) tidak ditemukan.';
            }
            $p = (int) $row['parent_id'];
            $jagaJebol++;
        }

        return '';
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

    private const MAKS_FOTO = 2 * 1024 * 1024;

    /**
     * Proses foto pegawai yang diunggah.
     * Return ['path' => string, 'dikompres' => bool]; path '' bila tak ada file.
     * Return false bila gagal (format tidak valid / kompresi gagal).
     * Foto > 2MB dikompres via GD (kualitas diturunkan, dimensi tetap).
     *
     * @return array{path: string, dikompres: bool}|false
     */
    private function prosesFoto(): array|false
    {
        if (!isset($_FILES['foto_pegawai']) || $_FILES['foto_pegawai']['error'] !== UPLOAD_ERR_OK) {
            return ['path' => '', 'dikompres' => false];
        }

        $file = $_FILES['foto_pegawai'];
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

        $dikompres = false;
        $sumber = $file['tmp_name'];
        $ext = $extMap[$mime];
        if ($file['size'] > self::MAKS_FOTO) {
            $kompres = $this->kompresFoto($sumber, $mime);
            if ($kompres === false) {
                return false;
            }
            $sumber = $kompres['file'];
            $ext = $kompres['ext'];
            $dikompres = true;
        }

        $dir = PUBLIC_PATH . '/uploads/struktur';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = 'so_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $tujuan = $dir . '/' . $filename;
        if (!@rename($sumber, $tujuan)) {
            if (!@copy($sumber, $tujuan)) {
                return false;
            }
            @unlink($sumber);
        }

        return ['path' => 'uploads/struktur/' . $filename, 'dikompres' => $dikompres];
    }

    /**
     * Kompres foto besar menjadi <= 2MB tanpa mengubah dimensi.
     * Kualitas diturunkan bertahap; PNG dikonversi ke webp bila perlu.
     * Return path file sementara + ekstensi baru, atau false bila gagal.
     *
     * @return array{file: string, ext: string}|false
     */
    private function kompresFoto(string $tmpPath, string $mime): array|false
    {
        if (!function_exists('imagejpeg')) {
            return false;
        }

        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmpPath),
            'image/png' => @imagecreatefrompng($tmpPath),
            'image/webp' => function_exists('imagecreatefromwebp')
                ? @imagecreatefromwebp($tmpPath)
                : false,
            default => false,
        };
        if ($img === false) {
            return false;
        }

        $target = (string) tempnam(sys_get_temp_dir(), 'so_');
        $webpOk = function_exists('imagewebp');
        for ($quality = 85; $quality >= 25; $quality -= 15) {
            if ($mime === 'image/jpeg') {
                $ok = imagejpeg($img, $target, $quality);
                $ext = 'jpg';
            } elseif ($webpOk) {
                $ok = imagewebp($img, $target, $quality);
                $ext = 'webp';
            } else {
                $ok = imagepng($img, $target, 9);
                $ext = 'png';
            }
            if ($ok && is_file($target) && filesize($target) <= self::MAKS_FOTO) {
                imagedestroy($img);

                return ['file' => $target, 'ext' => $ext];
            }
        }

        imagedestroy($img);
        if (is_file($target)) {
            @unlink($target);
        }

        return false;
    }
}
