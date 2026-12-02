<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * GuruController — CRUD Data Guru
 * ═════════════════════════════════════════════════════════════════════════
 * Menangani semua operasi terkait data guru untuk role admin.
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di file ini
 * ✗ Tidak ada HTML output langsung
 * ✓ Semua query via GuruModel
 * ✓ Semua output via view() atau Response::json()
 * ═══════════════════════════════════════════════════════════════════════════
*/

class GuruController extends Controller
{
    private GuruModel $model;
    private MapelModel $mapelModel;
    public function __construct()
    {
        $this->model = new GuruModel();
        $this->mapelModel = new MapelModel();
    }

    /**
     * Halaman daftar guru
     * Route: GET /guru
*/
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $guruList = $this->model->getAllWithMapel();
        $this->view('guru/index', [
            'title' => 'Data Guru',
            'guru'  => $guruList,
            'flash' => $this->getFlash('success') ?? $this->getFlash('error'),
            'breadcrumbs' => [
                ['label' => 'Data Guru', 'url' => null]
            ]
        ], ['guru']);
    }

    /**
     * Halaman form tambah guru
     * Route: GET /guru/tambah
*/
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $mapelList = $this->mapelModel->getAktif();
        $this->view('guru/create', [
            'title' => 'Tambah Guru Baru',
            'mapel' => $mapelList,
            'breadcrumbs' => [
                ['label' => 'Data Guru', 'url' => url('/guru')],
                ['label' => 'Tambah Guru', 'url' => null]
            ]
        ], ['guru']);
    }

    /**
     * Proses simpan guru baru
     * Route: POST /guru/tambah
*/
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
// Ambil data dari form
        $namaLengkap    = trim($this->getPost('nama_lengkap', ''));
        $email          = trim($this->getPost('email', ''));
        $password       = $this->getPost('password', '');
        $passwordConf   = $this->getPost('password_confirmation', '');
        $nip            = trim($this->getPost('nip', ''));
        $jenisKelamin   = $this->getPost('jenis_kelamin', '');
        $tempatLahir    = trim($this->getPost('tempat_lahir', ''));
        $tanggalLahir   = $this->getPost('tanggal_lahir', '');
        $noHp           = trim($this->getPost('no_hp', ''));
        $alamat         = trim($this->getPost('alamat', ''));
        $status         = $this->getPost('status', 'aktif');
        $mapelIds       = $this->getPost('mapel_ids', []);
// Validasi server-side
        $errors = [];
        if (empty($namaLengkap) || strlen($namaLengkap) < 3) {
            $errors['nama_lengkap'] = 'Nama lengkap minimal 3 karakter.';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid.';
        } else {
            if ($this->model->isEmailExists($email)) {
                $errors['email'] = 'Email sudah terdaftar.';
            }
        }

        if (empty($password) || strlen($password) < 8) {
            $errors['password'] = 'Password minimal 8 karakter.';
        } elseif ($password !== $passwordConf) {
            $errors['password_confirmation'] = 'Konfirmasi password tidak cocok.';
        }

        if (empty($nip) || !preg_match('/^\d+$/', $nip)) {
            $errors['nip'] = 'NIP harus berupa angka.';
        } elseif ($this->model->findByNip($nip)) {
            $errors['nip'] = 'NIP sudah terdaftar.';
        }

        if (empty($jenisKelamin) || !in_array($jenisKelamin, ['L', 'P'])) {
            $errors['jenis_kelamin'] = 'Jenis kelamin tidak valid.';
        }

        if (empty($noHp)) {
            $errors['no_hp'] = 'No HP wajib diisi.';
        }

        if (empty($mapelIds) || !is_array($mapelIds)) {
            $errors['mapel_ids'] = 'Minimal pilih 1 mata pelajaran yang diampu.';
        }

        // Handle upload foto
        $fotoFilename = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $fotoUpload = $this->handleFotoUpload($_FILES['foto']);
            if (is_array($fotoUpload)) {
                $errors['foto'] = $fotoUpload['error'];
            } else {
                $fotoFilename = $fotoUpload;
            }
        }

        // Jika ada error, return
        if (!empty($errors)) {
            if ($this->isAjaxRequest()) {
                Response::error('Validasi gagal.', 422, $errors);
                return;
            } else {
                $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
                $this->redirect('/guru/tambah');
                return;
            }
        }

        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
// Siapkan data
        $userData = [
            'email'        => $email,
            'password'     => $passwordHash,
            'nama_lengkap' => $namaLengkap
        ];
        $guruData = [
            'nip'            => $nip,
            'jenis_kelamin'  => $jenisKelamin,
            'tempat_lahir'   => $tempatLahir,
            'tanggal_lahir'  => $tanggalLahir,
            'no_hp'          => $noHp,
            'alamat'         => $alamat,
            'foto'           => $fotoFilename,
            'status'         => $status
        ];
        try {
            $guruId = $this->model->createGuru($userData, $guruData, $mapelIds);
        // Log guru creation
            ActivityLogger::created('guru', $guruId, array_merge($userData, $guruData));
        // SEND EMAIL NOTIFICATION with initial password
            Mail::sendPasswordChangeNotification($email, $namaLengkap, $password);
            if ($this->isAjaxRequest()) {
                Response::success('Guru berhasil ditambahkan.', ['id' => $guruId], 201);
                return;
            } else {
                $_SESSION['flash_success'] = 'Guru berhasil ditambahkan.';
                $this->redirect('/guru');
                return;
            }
        } catch (Exception $e) {
            error_log("GuruController::store error: " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal menyimpan data guru.', 500);
                return;
            } else {
                $_SESSION['flash_error'] = 'Gagal menyimpan data guru.';
                $this->redirect('/guru/tambah');
                return;
            }
        }
    }

    /**
     * Halaman detail guru
     * Route: GET /guru/{id}
*/
    public function show(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $guru = $this->model->findByIdWithDetail($id);
        if (!$guru) {
            $_SESSION['flash_error'] = 'Guru tidak ditemukan.';
            $this->redirect('/guru');
            return;
        }

        // Ambil semua mapel (aktif + di gudang) untuk tampilan lengkap
        $mapelGuru = $this->model->getMapelByGuru($id);
        $this->view('guru/show', [
            'title' => 'Detail Guru — ' . htmlspecialchars($guru['nama_lengkap']),
            'guru'  => $guru,
            'mapel_guru' => $mapelGuru,
            'breadcrumbs' => [
                ['label' => 'Data Guru', 'url' => url('/guru')],
                ['label' => htmlspecialchars($guru['nama_lengkap']), 'url' => null]
            ]
        ]);
    }

    /**
     * Halaman form edit guru
     * Route: GET /guru/{id}/edit
*/
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $guru = $this->model->findByIdWithDetail($id);
        if (!$guru) {
            $_SESSION['flash_error'] = 'Guru tidak ditemukan.';
            $this->redirect('/guru');
            return;
        }

        $mapelList = $this->mapelModel->getAktif();
        $this->view('guru/edit', [
            'title' => 'Edit Guru — ' . htmlspecialchars($guru['nama_lengkap']),
            'guru'  => $guru,
            'mapel' => $mapelList,
            'breadcrumbs' => [
                ['label' => 'Data Guru', 'url' => url('/guru')],
                ['label' => 'Edit: ' . htmlspecialchars($guru['nama_lengkap']), 'url' => null]
            ]
        ], ['guru']);
    }

    /**
     * Proses update data guru
     * Route: POST /guru/{id}/edit
*/
    public function update(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $guru = $this->model->findByIdWithDetail($id);
        if (!$guru) {
            if ($this->isAjaxRequest()) {
                Response::notFound('Guru tidak ditemukan.');
                return;
            } else {
                $_SESSION['flash_error'] = 'Guru tidak ditemukan.';
                $this->redirect('/guru');
                return;
            }
        }

        // Ambil data dari form
        $namaLengkap    = trim($this->getPost('nama_lengkap', ''));
        $email          = trim($this->getPost('email', ''));
        $password       = $this->getPost('password', '');
        $passwordConf   = $this->getPost('password_confirmation', '');
        $nip            = trim($this->getPost('nip', ''));
        $jenisKelamin   = $this->getPost('jenis_kelamin', '');
        $gelarBelakang  = trim($this->getPost('gelar_belakang', ''));
        $tempatLahir    = trim($this->getPost('tempat_lahir', ''));
        $tanggalLahir   = $this->getPost('tanggal_lahir', '');
        $noHp           = trim($this->getPost('no_hp', ''));
        $alamat         = trim($this->getPost('alamat', ''));
        $alamatLocationCode = trim($this->getPost('alamat_location_code', ''));

        // Extract separate location codes for Tempat Lahir
        $provinsiLahirCode  = trim($this->getPost('provinsi_lahir_code', ''));
        $kabupatenLahirCode = trim($this->getPost('kabupaten_lahir_code', ''));
        $kecamatanLahirCode = trim($this->getPost('kecamatan_lahir_code', ''));
        $desaLahirCode      = trim($this->getPost('desa_lahir_code', ''));

        // Extract separate location codes for Alamat Domisili
        $provinsiAlamatCode  = trim($this->getPost('provinsi_alamat_code', ''));
        $kabupatenAlamatCode = trim($this->getPost('kabupaten_alamat_code', ''));
        $kecamatanAlamatCode = trim($this->getPost('kecamatan_alamat_code', ''));
        $desaAlamatCode      = trim($this->getPost('desa_alamat_code', ''));

        $status         = $this->getPost('status', $guru['status']);
        $mapelIds       = $this->getPost('mapel_ids', []);
// Validasi
        $errors = [];
        if (empty($namaLengkap) || strlen($namaLengkap) < 3) {
            $errors['nama_lengkap'] = 'Nama lengkap minimal 3 karakter.';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid.';
        } else {
            if ($this->model->isEmailExists($email, $guru['user_id'])) {
                $errors['email'] = 'Email sudah digunakan oleh user lain.';
            }
        }

        // Password opsional saat edit
        if (!empty($password)) {
            if (strlen($password) < 8) {
                $errors['password'] = 'Password minimal 8 karakter.';
            } elseif ($password !== $passwordConf) {
                $errors['password_confirmation'] = 'Konfirmasi password tidak cocok.';
            }
        }

        if (empty($nip) || !preg_match('/^\d+$/', $nip)) {
            $errors['nip'] = 'NIP harus berupa angka.';
        } else {
            $existNip = $this->model->findByNip($nip);
            if ($existNip && $existNip['id'] != $id) {
                $errors['nip'] = 'NIP sudah terdaftar.';
            }
        }

        if (empty($jenisKelamin) || !in_array($jenisKelamin, ['L', 'P'])) {
            $errors['jenis_kelamin'] = 'Jenis kelamin tidak valid.';
        }

        if (empty($noHp)) {
            $errors['no_hp'] = 'No HP wajib diisi.';
        }

        // Untuk UPDATE (edit guru), mapel_ids bersifat OPSIONAL
        // Jika tidak ada checkbox yang di-check, gunakan mapel yang sudah ada
        // Hanya validasi jika mapel_ids dikirim DAN kosong/tidak valid
        if (!empty($mapelIds)) {
            if (!is_array($mapelIds)) {
                $errors['mapel_ids'] = 'Format mata pelajaran tidak valid.';
            }
            // Jika mapel_ids dikirim tapi kosong, itu error
            elseif (count($mapelIds) === 0) {
                $errors['mapel_ids'] = 'Minimal pilih 1 mata pelajaran yang diampu.';
            }
        }
        // Jika mapel_ids empty/tidak dikirim, gunakan mapel existing (no error)

        // Handle upload foto baru
        $fotoFilename = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $fotoUpload = $this->handleFotoUpload($_FILES['foto']);
            if (is_array($fotoUpload)) {
                $errors['foto'] = $fotoUpload['error'];
            } else {
                $fotoFilename = $fotoUpload;
    // Hapus foto lama jika ada
                if (!empty($guru['foto'])) {
                    $fotoLama = UPLOAD_PATH . '/foto_guru/' . $guru['foto'];
                    if (file_exists($fotoLama)) {
                        @unlink($fotoLama);
                    }
                }
            }
        }

        if (!empty($errors)) {
            if ($this->isAjaxRequest()) {
                Response::error('Validasi gagal.', 422, $errors);
                return;
            } else {
                $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
                $this->redirect('/guru/' . $id . '/edit');
                return;
            }
        }

        // Siapkan data
        $userData = [
            'email'        => $email,
            'nama_lengkap' => $namaLengkap
        ];
        if (!empty($password)) {
            $userData['password'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        }

        $guruData = [
            'nip'                   => $nip,
            'gelar_belakang'        => $gelarBelakang,
            'jenis_kelamin'         => $jenisKelamin,
            'tempat_lahir'          => $tempatLahir,
            'tanggal_lahir'         => $tanggalLahir,
            'no_hp'                 => $noHp,
            'alamat'                => $alamat,
            'alamat_location_code'  => $alamatLocationCode,
            // Separate location codes for Tempat Lahir
            'provinsi_lahir_code'   => $provinsiLahirCode,
            'kabupaten_lahir_code'  => $kabupatenLahirCode,
            'kecamatan_lahir_code'  => $kecamatanLahirCode,
            'desa_lahir_code'       => $desaLahirCode,
            // Separate location codes for Alamat Domisili
            'provinsi_alamat_code'  => $provinsiAlamatCode,
            'kabupaten_alamat_code' => $kabupatenAlamatCode,
            'kecamatan_alamat_code' => $kecamatanAlamatCode,
            'desa_alamat_code'      => $desaAlamatCode,
            'status'                => $status
        ];
        if ($fotoFilename !== null) {
            $guruData['foto'] = $fotoFilename;
        }

        try {
// Get old data for audit trail
            $oldGuru = $this->model->findByIdWithDetail($id);
            $result = $this->model->updateGuru($id, $userData, $guruData, $mapelIds);
            if ($result) {
            // Combine all update data for logging
                $allUpdateData = array_merge($userData, $guruData);
                $allOldData = $oldGuru;
                ActivityLogger::updated('guru', $id, $allOldData, $allUpdateData);
            // SEND EMAIL NOTIFICATION if password was changed
                if (!empty($password)) {
                    Mail::sendPasswordChangeNotification($email, $namaLengkap, $password);
                }

                if ($this->isAjaxRequest()) {
                    Response::success('Data guru berhasil diperbarui.', [
                        'redirect' => url('/guru/' . $id)
                    ]);
                    return;
                } else {
                    $_SESSION['flash_success'] = 'Data guru berhasil diperbarui.';
                    $this->redirect('/guru/' . $id);
                    return;
                }
            }
        } catch (Exception $e) {
            error_log("GuruController::update error: " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memperbarui data guru.', 500);
                return;
            } else {
                $_SESSION['flash_error'] = 'Gagal memperbarui data guru.';
                $this->redirect('/guru/' . $id . '/edit');
                return;
            }
        }
    }

    /**
     * Soft delete guru (pindah ke Gudang)
     * Route: POST /guru/{id}/hapus
*/
    public function destroy(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
        // Ambil data guru dulu untuk nama di response
            $guru = $this->model->findByIdWithDetail($id);
            if (!$guru) {
                if ($this->isAjaxRequest()) {
                    Response::notFound('Guru tidak ditemukan.');
                    return;
                } else {
                    $_SESSION['flash_error'] = 'Guru tidak ditemukan.';
                    $this->redirect('/guru');
                    return;
                }
            }

            $namaGuru = $guru['nama_lengkap'] ?? 'Guru';
        // Soft delete guru (foto TIDAK dihapus dari storage)
            $result = $this->model->deleteGuru($id);
            if ($result) {
    // Log soft delete to gudang
                ActivityLogger::deleted('guru', $id, $namaGuru);
                if ($this->isAjaxRequest()) {
                    Response::success('Guru ' . $namaGuru . 'dipindahkan ke Gudang. Data dapat '
                        . 'dikembalikan kapan saja.');
                    return;
                } else {
                    $_SESSION['flash_success'] = "Guru {$namaGuru} dipindahkan ke Gudang.";
                    $this->redirect('/guru');
                    return;
                }
            } else {
                if ($this->isAjaxRequest()) {
                            Response::error('Gagal memindahkan guru ke Gudang.', 500);
                            return;
                } else {
                        $_SESSION['flash_error'] = 'Gagal memindahkan guru ke Gudang.';
                        $this->redirect('/guru');
                        return;
                }
            }
        } catch (Exception $e) {
            error_log("GuruController::destroy error: " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memindahkan guru ke Gudang.', 500);
                return;
            } else {
                $_SESSION['flash_error'] = 'Gagal memindahkan guru ke Gudang.';
                $this->redirect('/guru');
                return;
            }
        }
    }

    /**
     * Restore guru dari Gudang
     * Route: POST /guru/{id}/restore
*/
    public function restore(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            $result = $this->model->restoreGuru($id);
            if ($result) {
                if ($this->isAjaxRequest()) {
                    Response::success('Guru berhasil dikembalikan dari Gudang.');
                    return;
                } else {
                    $_SESSION['flash_success'] = 'Guru berhasil dikembalikan dari Gudang.';
                    $this->redirect('/guru');
                    return;
                }
            } else {
                if ($this->isAjaxRequest()) {
                    Response::notFound('Guru tidak ditemukan di Gudang.');
                    return;
                } else {
                    $_SESSION['flash_error'] = 'Guru tidak ditemukan di Gudang.';
                    $this->redirect('/guru');
                    return;
                }
            }
        } catch (Exception $e) {
            error_log("GuruController::restore error: " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal mengembalikan guru.', 500);
                return;
            } else {
                $_SESSION['flash_error'] = 'Gagal mengembalikan guru.';
                $this->redirect('/guru');
                return;
            }
        }
    }

    /**
     * API: Daftar guru (JSON untuk AJAX)
     * Route: GET /api/guru
*/
    public function apiIndex(): void
    {
        $this->requireAuth();
        try {
            $search = $this->getQuery('search', '');
            $page = (int) $this->getQuery('page', 1);
            $perPage = (int) $this->getQuery('per_page', 20);
        // Search atau ambil semua
            if (!empty($search)) {
                $data = $this->model->search($search);
                $total = count($data);
// Manual pagination untuk hasil search
                $offset = ($page - 1) * $perPage;
                $data = array_slice($data, $offset, $perPage);
            } else {
                $result = $this->model->paginate($page, $perPage);
                $data = $result['data'];
                $total = $result['total'];
            }

            // Construct full foto URL for each guru
            $data = array_map(function ($guru) {

                if (!empty($guru['foto'])) {
                    $guru['foto_url'] = fotoUrl($guru['foto'], 'guru');
                }
                return $guru;
            }, $data);
            Response::json([
                        'success' => true,
                        'data'    => $data,
                        'pagination' => [
                    'current_page' => $page,
                    'per_page'     => $perPage,
                    'total'        => $total,
                    'total_pages'  => (int) ceil($total / $perPage)
                        ]
            ]);
        } catch (Exception $e) {
            error_log("GuruController::apiIndex error: " . $e->getMessage());
            Response::error('Gagal memuat data guru.', 500);
        }
    }

    /**
     * Handle upload foto guru
     *
     * @param array $file $_FILES['foto']
     *
     * @return string|array String filename jika sukses, array error jika gagal
     */
    private function handleFotoUpload(array $file): string|array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'Gagal mengupload foto.'];
        }

        // Validasi MIME type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if (!in_array($mimeType, $allowedTypes)) {
            return ['error' => 'Format foto harus JPG, PNG, atau WEBP.'];
        }

        // Validasi ukuran (max 2MB)
        $maxSize = 2 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            return ['error' => 'Ukuran foto maksimal 2 MB.'];
        }

        // Generate nama file unik
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'guru_' . time() . '_' . uniqid() . '.' . $ext;
// Pastikan folder ada
        $uploadDir = UPLOAD_PATH . '/foto_guru';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Pindahkan file
        $destination = $uploadDir . '/' . $filename;
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            return $filename;
        }

        return ['error' => 'Gagal menyimpan foto.'];
    }
}
