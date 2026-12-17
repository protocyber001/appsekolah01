<?php

/**
 * ══════════════════════════════
 * SiswaController â€” CRUD Data Siswa
 * ══════════════════════════════
 * Menangani semua operasi terkait data siswa untuk role admin.
 *
 * ATURAN:
 * âœ— Tidak ada query SQL di file ini
 * âœ— Tidak ada HTML output langsung
 * âœ“ Semua query via SiswaModel
 * âœ“ Semua output via view() atau Response::json()
 * ══════════════════════════════
 */
class SiswaController extends Controller
{
    private SiswaModel $model;
    private KelasModel $kelasModel;
    public function __construct()
    {
        $this->model = new SiswaModel();
        $this->kelasModel = new KelasModel();
    }

    /**
     * Halaman daftar siswa
     * Route: GET /siswa
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $siswaList = $this->model->getAllWithKelas();
        $kelasList = $this->kelasModel->getAll();
        // Ambil tahun ajaran
        $tahunAjaranModel = new TahunAjaranModel();
        $tahunAjaranList = $tahunAjaranModel->getAll();
        $tahunAjaranAktif = $tahunAjaranModel->getAktif();

        // Baca filter tersimpan dari session
        $savedFilters = [
            'search' => $_SESSION['siswa_filter_search'] ?? '',
            'kelas_id' => $_SESSION['siswa_filter_kelas_id'] ?? 0,
            'tahun_ajaran_id' => $_SESSION['siswa_filter_tahun_ajaran_id'] ?? 0,
        ];

        $this->view('siswa/index', [
            'title' => 'Data Siswa',
            'siswa' => $siswaList,
            'kelas' => $kelasList,
            'tahunAjaran' => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'savedFilters' => $savedFilters,
            'flash' => $this->getFlash('success') ?? $this->getFlash('error'),
            'breadcrumbs' => [
                ['label' => 'Data Siswa', 'url' => null],
            ],
        ], ['siswa']);
    }

    /**
     * Halaman form tambah siswa
     * Route: GET /siswa/tambah
     */
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $kelasList = $this->kelasModel->getAll();
        $this->view('siswa/create', [
            'title' => 'Tambah Siswa Baru',
            'kelas' => $kelasList,
            'breadcrumbs' => [
                ['label' => 'Data Siswa', 'url' => url('/siswa')],
                ['label' => 'Tambah Siswa', 'url' => null],
            ],
        ], ['siswa']);
    }

    /**
     * Proses simpan siswa baru
     * Route: POST /siswa/tambah atau POST /api/siswa
     */
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        // Ambil data dari form
        $namaLengkap = trim($this->getPost('nama_lengkap', ''));
        $email = trim($this->getPost('email', ''));
        $password = $this->getPost('password', '');
        $passwordConf = $this->getPost('password_confirmation', '');
        $nisn = trim($this->getPost('nisn', ''));
        $nis = trim($this->getPost('nis', ''));
        $jenisKelamin = $this->getPost('jenis_kelamin', '');
        $tempatLahir = trim($this->getPost('tempat_lahir', ''));
        $tanggalLahir = $this->getPost('tanggal_lahir', '');
        $agama = $this->getPost('agama', '');
        $noHp = trim($this->getPost('no_hp', ''));
        $namaAyah = trim($this->getPost('nama_ayah', ''));
        $namaIbu = trim($this->getPost('nama_ibu', ''));
        $pekerjaanAyah = trim($this->getPost('pekerjaan_ayah', ''));
        $pekerjaanIbu = trim($this->getPost('pekerjaan_ibu', ''));
        $noHpOrtu = trim($this->getPost('no_hp_ortu', ''));
        $alamat = trim($this->getPost('alamat', ''));
        $kelasId = (int) $this->getPost('kelas_id', 0);
        $tanggalMasuk = $this->getPost('tanggal_masuk', date('Y-m-d'));
        $status = $this->getPost('status', 'aktif');
        // Validasi server-side
        $errors = [];
        if (empty($namaLengkap) || strlen($namaLengkap) < 3) {
            $errors['nama_lengkap'] = 'Nama lengkap minimal 3 karakter.';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid.';
        } else {
            // Cek email sudah dipakai â€” via Model
            if ($this->model->isEmailExists($email)) {
                $errors['email'] = 'Email sudah digunakan.';
            }
        }

        if (empty($password) || strlen($password) < 8) {
            $errors['password'] = 'Password minimal 8 karakter.';
        } elseif ($password !== $passwordConf) {
            $errors['password_confirmation'] = 'Konfirmasi password tidak cocok.';
        }

        if (empty($nisn) || !preg_match('/^\d{10}$/', $nisn)) {
            $errors['nisn'] = 'NISN harus 10 digit angka.';
        } elseif ($this->model->findByNisn($nisn)) {
            $errors['nisn'] = 'NISN sudah terdaftar.';
        }

        if (empty($nis)) {
            $errors['nis'] = 'NIS wajib diisi.';
        } elseif ($this->model->findByNis($nis)) {
            $errors['nis'] = 'NIS sudah terdaftar.';
        }

        if (empty($jenisKelamin) || !in_array($jenisKelamin, ['L', 'P'])) {
            $errors['jenis_kelamin'] = 'Jenis kelamin tidak valid.';
        }

        if (empty($tanggalLahir)) {
            $errors['tanggal_lahir'] = 'Tanggal lahir wajib diisi.';
        }

        if ($kelasId < 1) {
            $errors['kelas_id'] = 'Kelas wajib dipilih.';
        }

        // Handle upload foto
        $fotoFilename = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $fotoUpload = $this->handleFotoUpload($_FILES['foto']);
            if (is_array($fotoUpload)) {
                // Ada error
                $errors['foto'] = $fotoUpload['error'];
            } else {
                $fotoFilename = $fotoUpload;
            }
        }

        // Jika ada error, return
        if (!empty($errors)) {
            if ($this->isAjaxRequest()) {
                Response::error('Validasi gagal.', 422, $errors);
            } else {
                $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
                $this->redirect('/siswa/tambah');
            }
        }

        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        // Siapkan data
        $data = [
            'email' => $email,
            'password' => $passwordHash,
            'nama_lengkap' => $namaLengkap,
            'nisn' => $nisn,
            'nis' => $nis,
            'jenis_kelamin' => $jenisKelamin,
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tanggalLahir,
            'agama' => $agama,
            'no_hp' => $noHp,
            'nama_ayah' => $namaAyah,
            'nama_ibu' => $namaIbu,
            'pekerjaan_ayah' => $pekerjaanAyah,
            'pekerjaan_ibu' => $pekerjaanIbu,
            'no_hp_ortu' => $noHpOrtu,
            'alamat' => $alamat,
            'foto' => $fotoFilename,
            'kelas_id' => $kelasId,
            'tanggal_masuk' => $tanggalMasuk,
            'status' => $status,
        ];
        try {
            $siswaId = $this->model->createSiswa($data);
            // Log siswa creation
            ActivityLogger::created('siswa', $siswaId, $data);
            if ($this->isAjaxRequest()) {
                Response::success('Siswa berhasil ditambahkan.', ['id' => $siswaId], 201);
            } else {
                $_SESSION['flash_success'] = 'Siswa berhasil ditambahkan.';
                $this->redirect('/siswa');
            }
        } catch (Exception $e) {
            error_log('SiswaController::store error: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal menyimpan data siswa.', 500);
            } else {
                $_SESSION['flash_error'] = 'Gagal menyimpan data siswa.';
                $this->redirect('/siswa/tambah');
            }
        }
    }

    /**
     * Halaman detail siswa
     * Route: GET /siswa/{id}
     */
    public function show(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $siswa = $this->model->findByIdWithDetail($id);
        if (!$siswa) {
            $_SESSION['flash_error'] = 'Siswa tidak ditemukan.';
            $this->redirect('/siswa');
        }

        $ortuModel = new SiswaOrtuModel();
        $this->view('siswa/show', [
            'title' => 'Detail Siswa â€” ' . htmlspecialchars($siswa['nama_lengkap']),
            'siswa' => $siswa,
            'daftarOrtu' => $ortuModel->getOrtuBySiswa($id),
            'kandidatOrtu' => (new UserModel())->findByRole('ortu'),
            'breadcrumbs' => [
                ['label' => 'Data Siswa', 'url' => url('/siswa')],
                ['label' => htmlspecialchars($siswa['nama_lengkap']), 'url' => null],
            ],
        ]);
    }

    /**
     * Hubungkan akun ortu ke siswa
     * Route: POST /siswa/{id}/ortu
     */
    public function tambahOrtu(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $userId = (int) $this->getPost('user_id', 0);
        $hubungan = trim((string) $this->getPost('hubungan', 'ortu'));
        if ($userId <= 0) {
            Response::error('Akun ortu wajib dipilih.', 422);
        }

        $ok = (new SiswaOrtuModel())->link($id, $userId, $hubungan);
        $this->json([
            'success' => $ok,
            'message' => $ok ? 'Ortu berhasil dihubungkan.' : 'Gagal menghubungkan ortu.',
        ], $ok ? 200 : 500);
    }

    /**
     * Putuskan hubungan akun ortu dari siswa
     * Route: POST /siswa/{id}/ortu/hapus
     */
    public function hapusOrtu(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $userId = (int) $this->getPost('user_id', 0);
        if ($userId <= 0) {
            Response::error('Akun ortu wajib dipilih.', 422);
        }

        $ok = (new SiswaOrtuModel())->unlink($id, $userId);
        $this->json([
            'success' => $ok,
            'message' => $ok ? 'Hubungan ortu diputus.' : 'Gagal memutus hubungan.',
        ], $ok ? 200 : 500);
    }

    /**
     * Halaman form edit siswa
     * Route: GET /siswa/{id}/edit
     */
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $siswa = $this->model->findByIdWithDetail($id);
        if (!$siswa) {
            $_SESSION['flash_error'] = 'Siswa tidak ditemukan.';
            $this->redirect('/siswa');
        }

        $kelasList = $this->kelasModel->getAll();
        $this->view('siswa/edit', [
            'title' => 'Edit Siswa â€” ' . htmlspecialchars($siswa['nama_lengkap']),
            'siswa' => $siswa,
            'kelas' => $kelasList,
            'breadcrumbs' => [
                ['label' => 'Data Siswa', 'url' => url('/siswa')],
                ['label' => 'Edit: ' . htmlspecialchars($siswa['nama_lengkap']), 'url' => null],
            ],
        ], ['siswa']);
    }

    /**
     * Proses update data siswa
     * Route: POST /siswa/{id}/edit
     */
    public function update(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $siswa = $this->model->findByIdWithDetail($id);
        if (!$siswa) {
            if ($this->isAjaxRequest()) {
                Response::notFound('Siswa tidak ditemukan.');
            } else {
                $_SESSION['flash_error'] = 'Siswa tidak ditemukan.';
                $this->redirect('/siswa');
            }
        }

        // Ambil data dari form
        $namaLengkap = trim($this->getPost('nama_lengkap', ''));
        $email = trim($this->getPost('email', ''));
        $password = $this->getPost('password', '');
        // opsional
        $passwordConf = $this->getPost('password_confirmation', '');
        $nisn = trim($this->getPost('nisn', ''));
        $nis = trim($this->getPost('nis', ''));
        $jenisKelamin = $this->getPost('jenis_kelamin', '');
        $tempatLahir = trim($this->getPost('tempat_lahir', ''));
        $tanggalLahir = $this->getPost('tanggal_lahir', '');
        $agama = $this->getPost('agama', '');
        $noHp = trim($this->getPost('no_hp', ''));
        $namaAyah = trim($this->getPost('nama_ayah', ''));
        $namaIbu = trim($this->getPost('nama_ibu', ''));
        $pekerjaanAyah = trim($this->getPost('pekerjaan_ayah', ''));
        $pekerjaanIbu = trim($this->getPost('pekerjaan_ibu', ''));
        $noHpOrtu = trim($this->getPost('no_hp_ortu', ''));
        $alamat = trim($this->getPost('alamat', ''));
        $kelasId = (int) $this->getPost('kelas_id', 0);
        $tanggalMasuk = $this->getPost('tanggal_masuk', $siswa['tanggal_masuk']);
        $status = $this->getPost('status', $siswa['status']);

        // LOCATION CODES — Tempat Lahir & Alamat
        $provinsiLahirCode = trim($this->getPost('provinsi_lahir_code', ''));
        $kabupatenLahirCode = trim($this->getPost('kabupaten_lahir_code', ''));
        $kecamatanLahirCode = trim($this->getPost('kecamatan_lahir_code', ''));
        $desaLahirCode = trim($this->getPost('desa_lahir_code', ''));
        $provinsiAlamatCode = trim($this->getPost('provinsi_alamat_code', ''));
        $kabupatenAlamatCode = trim($this->getPost('kabupaten_alamat_code', ''));
        $kecamatanAlamatCode = trim($this->getPost('kecamatan_alamat_code', ''));
        $desaAlamatCode = trim($this->getPost('desa_alamat_code', ''));

        // Validasi
        $errors = [];
        if (empty($namaLengkap) || strlen($namaLengkap) < 3) {
            $errors['nama_lengkap'] = 'Nama lengkap minimal 3 karakter.';
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid.';
        } else {
            // Cek email sudah dipakai user lain â€” via Model
            if ($this->model->isEmailExists($email, $siswa['user_id'])) {
                $errors['email'] = 'Email sudah digunakan user lain.';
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

        if (empty($nisn) || !preg_match('/^\d{10}$/', $nisn)) {
            $errors['nisn'] = 'NISN harus 10 digit angka.';
        } else {
            $existNisn = $this->model->findByNisn($nisn);
            if ($existNisn && $existNisn['id'] != $id) {
                $errors['nisn'] = 'NISN sudah terdaftar oleh siswa lain.';
            }
        }

        if (empty($nis)) {
            $errors['nis'] = 'NIS wajib diisi.';
        } else {
            $existNis = $this->model->findByNis($nis);
            if ($existNis && $existNis['id'] != $id) {
                $errors['nis'] = 'NIS sudah terdaftar oleh siswa lain.';
            }
        }

        if (empty($jenisKelamin) || !in_array($jenisKelamin, ['L', 'P'])) {
            $errors['jenis_kelamin'] = 'Jenis kelamin tidak valid.';
        }

        if (empty($tanggalLahir)) {
            $errors['tanggal_lahir'] = 'Tanggal lahir wajib diisi.';
        }

        // Handle upload foto baru
        $fotoFilename = null;
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $fotoUpload = $this->handleFotoUpload($_FILES['foto']);
            if (is_array($fotoUpload)) {
                $errors['foto'] = $fotoUpload['error'];
            } else {
                // Hapus foto lama
                if (!empty($siswa['foto'])) {
                    $oldFoto = UPLOAD_PATH . '/foto_siswa/' . $siswa['foto'];
                    if (file_exists($oldFoto)) {
                        @unlink($oldFoto);
                    }
                }
                $fotoFilename = $fotoUpload;
            }
        }

        if (!empty($errors)) {
            if ($this->isAjaxRequest()) {
                Response::error('Validasi gagal.', 422, $errors);
            }
            $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
            $this->redirect('/siswa/' . $id . '/edit');
        }

        // Siapkan data
        $siswaData = [
            'nisn' => $nisn,
            'nis' => $nis,
            'jenis_kelamin' => $jenisKelamin,
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tanggalLahir,
            'agama' => $agama,
            'no_hp' => $noHp,
            'nama_ayah' => $namaAyah,
            'nama_ibu' => $namaIbu,
            'pekerjaan_ayah' => $pekerjaanAyah,
            'pekerjaan_ibu' => $pekerjaanIbu,
            'no_hp_ortu' => $noHpOrtu,
            'alamat' => $alamat,
            'kelas_id' => $kelasId,
            'tanggal_masuk' => $tanggalMasuk,
            'status' => $status,
            // Location codes
            'provinsi_lahir_code' => $provinsiLahirCode ?: null,
            'kabupaten_lahir_code' => $kabupatenLahirCode ?: null,
            'kecamatan_lahir_code' => $kecamatanLahirCode ?: null,
            'desa_lahir_code' => $desaLahirCode ?: null,
            'provinsi_alamat_code' => $provinsiAlamatCode ?: null,
            'kabupaten_alamat_code' => $kabupatenAlamatCode ?: null,
            'kecamatan_alamat_code' => $kecamatanAlamatCode ?: null,
            'desa_alamat_code' => $desaAlamatCode ?: null,
        ];
        if ($fotoFilename !== null) {
            $siswaData['foto'] = $fotoFilename;
        }

        $userData = [
            'email' => $email,
            'nama_lengkap' => $namaLengkap,
        ];
        if (!empty($password)) {
            $userData['password'] = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        }

        try {
            // Get old data for audit trail
            $oldSiswa = $this->model->findByIdWithDetail($id);
            $this->model->updateSiswa($id, $siswaData, $userData);
            // Combine all update data for logging
            $allUpdateData = array_merge($siswaData, $userData);
            $allOldData = $oldSiswa;
            // Has full detail including user fields
            ActivityLogger::updated('siswa', $id, $allOldData, $allUpdateData);
            if ($this->isAjaxRequest()) {
                Response::success('Data siswa berhasil diperbarui.', [
                    'redirect' => url('/siswa/' . $id),
                ]);
            } else {
                $_SESSION['flash_success'] = 'Data siswa berhasil diperbarui.';
                $this->redirect('/siswa/' . $id);
            }
        } catch (Exception $e) {
            error_log('SiswaController::update error: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memperbarui data siswa.', 500);
            } else {
                $_SESSION['flash_error'] = 'Gagal memperbarui data siswa.';
                $this->redirect('/siswa/' . $id . '/edit');
            }
        }
    }

    /**
     * Soft delete siswa (pindah ke Gudang)
     * Route: POST /siswa/{id}/hapus
     */
    public function destroy(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            // Ambil data siswa dulu untuk nama di response
            $siswa = $this->model->findByIdWithDetail($id);
            if (!$siswa) {
                if ($this->isAjaxRequest()) {
                    Response::notFound('Siswa tidak ditemukan.');
                }
                $_SESSION['flash_error'] = 'Siswa tidak ditemukan.';
                $this->redirect('/siswa');
            }

            $namaSiswa = $siswa['nama_lengkap'] ?? 'Siswa';
            // Soft delete siswa (foto TIDAK dihapus dari storage)
            $result = $this->model->deleteSiswa($id);
            if ($result) {
                // Log soft delete to gudang
                ActivityLogger::deleted('siswa', $id, $namaSiswa);
                if ($this->isAjaxRequest()) {
                    Response::success('Siswa ' . $namaSiswa . 'dipindahkan ke Gudang. Data dapat '
                        . 'dikembalikan kapan saja.');
                }
                $_SESSION['flash_success'] = "Siswa {$namaSiswa} dipindahkan ke Gudang.";
                $this->redirect('/siswa');
            }
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memindahkan siswa ke Gudang.', 500);
            }
            $_SESSION['flash_error'] = 'Gagal memindahkan siswa ke Gudang.';
            $this->redirect('/siswa');
        } catch (Exception $e) {
            error_log('SiswaController::destroy error: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memindahkan siswa ke Gudang.', 500);
            }
            $_SESSION['flash_error'] = 'Gagal memindahkan siswa ke Gudang.';
            $this->redirect('/siswa');
        }
    }

    /**
     * Restore siswa dari Gudang
     * Route: POST /siswa/{id}/restore
     */
    public function restore(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            $result = $this->model->restoreSiswa($id);
            if ($result) {
                if ($this->isAjaxRequest()) {
                    Response::success('Siswa berhasil dikembalikan dari Gudang.');
                }
                $_SESSION['flash_success'] = 'Siswa berhasil dikembalikan dari Gudang.';
                $this->redirect('/siswa');
            }
            if ($this->isAjaxRequest()) {
                Response::notFound('Siswa tidak ditemukan di Gudang.');
            }
            $_SESSION['flash_error'] = 'Siswa tidak ditemukan di Gudang.';
            $this->redirect('/siswa');
        } catch (Exception $e) {
            error_log('SiswaController::restore error: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal mengembalikan siswa.', 500);
            }
            $_SESSION['flash_error'] = 'Gagal mengembalikan siswa.';
            $this->redirect('/siswa');
        }
    }

    /**
     * API: Daftar siswa (JSON untuk AJAX)
     * Route: GET /api/siswa
     */
    public function apiIndex(): void
    {
        $this->requireAuth();
        try {
            $search = $this->getQuery('search', '');
            $kelasId = (int) $this->getQuery('kelas_id', 0);
            $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
            $excludeTahunAjaranId = (int) $this->getQuery('exclude_tahun_ajaran_id', 0);
            $page = max(1, (int) $this->getQuery('page', 1));
            $perPage = max(1, min(100, (int) $this->getQuery('per_page', 10)));

            // Simpan filter state ke session
            $_SESSION['siswa_filter_search'] = $search;
            $_SESSION['siswa_filter_kelas_id'] = $kelasId;
            $_SESSION['siswa_filter_tahun_ajaran_id'] = $tahunAjaranId;

            // Fetch data with SQL-level filtering
            if (!empty($search)) {
                $data = $this->model->search($search, $kelasId, $tahunAjaranId);
            } elseif ($kelasId > 0) {
                $data = $this->model->getByKelas($kelasId, $tahunAjaranId);
            } else {
                $data = $this->model->getAllWithKelas($tahunAjaranId);
            }

            // Exclude siswa dengan tahun_ajaran tertentu (untuk get all NOT in this tahun_ajaran)
            if ($excludeTahunAjaranId > 0) {
                $data = $this->model->excludeByTahunAjaran($data, $excludeTahunAjaranId);
                $data = array_values($data);
                // Re-index array
            }

            // Deduplicate siswa (jika ada multiple entries untuk tahun ajaran berbeda)
            $deduped = [];
            $seen = [];
            foreach ($data as $siswa) {
                $siswaId = $siswa['id'];
                if (!isset($seen[$siswaId])) {
                    $seen[$siswaId] = true;
                    $deduped[] = $siswa;
                    // Ambil first entry saja
                }
            }
            $data = $deduped;
            $total = count($data);
            $lastPage = max(1, (int) ceil($total / $perPage));
            $page = min($page, $lastPage);
            $offset = ($page - 1) * $perPage;
            $paginatedData = array_values(array_slice($data, $offset, $perPage));
            Response::paginated($paginatedData, $total, $page, $perPage);
        } catch (Exception $e) {
            error_log('SiswaController::apiIndex error: ' . $e->getMessage());
            Response::error('Gagal memuat data siswa.', 500);
        }
    }

    /**
     * Handle upload foto siswa
     *
     * @param array $file $_FILES['foto']
     *
     * @return string|array String filename jika sukses, array error jika gagal
     */
    private function handleFotoUpload(array $file): string|array
    {
        // Validasi error upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['error' => 'Upload gagal, silakan coba lagi.'];
        }

        // Validasi MIME type
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if (!in_array($mimeType, $allowedTypes)) {
            return ['error' => 'Format foto harus JPG, PNG, atau WebP.'];
        }

        // Validasi ukuran (max 2MB)
        $maxSize = 2 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            return ['error' => 'Ukuran foto maksimal 2MB.'];
        }

        // Generate nama file unik
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'siswa_' . time() . '_' . uniqid() . '.' . $ext;
        // Pastikan folder ada
        $uploadDir = UPLOAD_PATH . '/foto_siswa';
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

    /**
     * Cari kelas tujuan naik kelas: tingkat + 1 dengan akhiran nama
     * kelas yang sama (mis. "7A" -> "8A", "10 IPA 1" -> "11 IPA 1").
     *
     * @param array $kelasAsal Baris kelas (nama_kelas, tingkat)
     * @param array $daftarKelas Semua kelas (id, nama_kelas, tingkat)
     *
     * @return array{kelas: array|null, alasan: string|null}
     */
    private function cariKelasNaik(array $kelasAsal, array $daftarKelas): array
    {
        $namaAsal = trim((string) $kelasAsal['nama_kelas']);
        if (!preg_match('/^(\d+)(.*)$/', $namaAsal, $m)) {
            return [
                'kelas' => null,
                'alasan' => 'Nama kelas "' . $namaAsal . '" tidak diawali angka tingkat',
            ];
        }

        $tingkatBaru = (int) $m[1] + 1;
        $akhiran = trim($m[2]);
        $targetNama = $tingkatBaru . ($akhiran !== '' ? ' ' . $akhiran : '');

        foreach ($daftarKelas as $k) {
            $cocokPersis = ((int) $k['tingkat'] === $tingkatBaru)
                && (strcasecmp(trim((string) $k['nama_kelas']), $targetNama) === 0);
            if ($cocokPersis) {
                return ['kelas' => $k, 'alasan' => null];
            }
        }

        // Fallback: kelas tingkat+1 dengan akhiran sama tanpa spasi
        foreach ($daftarKelas as $k) {
            $namaK = strtolower(trim((string) $k['nama_kelas']));
            $cocokAkhiran = ((int) $k['tingkat'] === $tingkatBaru)
                && ($akhiran !== '')
                && str_ends_with($namaK, strtolower($akhiran));
            if ($cocokAkhiran) {
                return ['kelas' => $k, 'alasan' => null];
            }
        }

        $adaTingkat = false;
        foreach ($daftarKelas as $k) {
            if (trim((string) $k['tingkat']) === (string) $tingkatBaru) {
                $adaTingkat = true;
                break;
            }
        }

        $alasan = $adaTingkat
            ? 'Kelas "' . $targetNama . '" tidak ditemukan'
              . ' (tingkat ' . $tingkatBaru . ' ada, nama tidak cocok)'
            : 'Kelas tingkat ' . $tingkatBaru . ' belum dibuat (kelas tertinggi)';

        return [
            'kelas' => null,
            'alasan' => $alasan,
        ];
    }

    /**
     * API: Update tahun ajaran untuk siswa (single atau bulk)
     * POST: /api/siswa/tahun-ajaran
     * Body: { siswa_id: [array atau single], tahun_ajaran_id: int,
     *         naik_kelas: 0|1 (opsional) }
     */
    public function apiUpdateTahunAjaran(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            $data = $this->getAllPost();
            if (!isset($data['siswa_id']) || !isset($data['tahun_ajaran_id'])) {
                Response::error('Parameter tidak lengkap', 422);
            }

            $siswaIds = $data['siswa_id'];
            $tahunAjaranId = (int) $data['tahun_ajaran_id'];
            // Convert ke array jika single value
            if (!is_array($siswaIds)) {
                $siswaIds = [(int) $siswaIds];
            } else {
                $siswaIds = array_map('intval', $siswaIds);
            }

            if (empty($siswaIds) || !$tahunAjaranId) {
                Response::error('Data tidak valid', 422);
            }

            $naikKelas = !empty($data['naik_kelas']);
            $daftarKelas = $naikKelas ? $this->model->getSemuaKelas() : [];

            // Update siswa_kelas : hapus record lama dan insert baru (per siswa per tahun ajaran)
            $updated = 0;
            $dilewati = [];
            foreach ($siswaIds as $siswaId) {
                // Cek apakah siswa dapat kelas
                $siswaDetail = $this->model->findById($siswaId);
                if (!$siswaDetail) {
                    continue;
                    // Skip jika siswa tidak ditemukan
                }
                $namaSiswa = (string) ($siswaDetail['nama_lengkap'] ?? '');

                // Cari kelas siswa dari siswa_kelas (tahun ajaran manapun)
                $kelasDetail = $this->model->getKelasBySiswaId($siswaId);
                if (!$kelasDetail) {
                    $dilewati[] = $namaSiswa . ' (belum punya kelas)';
                    continue;
                }

                $kelasTujuanId = (int) $kelasDetail['kelas_id'];
                if ($naikKelas) {
                    $target = $this->cariKelasNaik($kelasDetail, $daftarKelas);
                    if ($target['kelas'] === null) {
                        $dilewati[] = $namaSiswa . ' — '
                            . $target['alasan'];
                        continue;
                    }
                    $kelasTujuanId = (int) $target['kelas']['id'];
                }

                // Hapus record siswa_kelas lama untuk tahun ajaran ini
                $this->model->deleteSiswaKelas($siswaId, $tahunAjaranId);
                // Insert baru
                $result = $this->model->insertSiswaKelas(
                    $siswaId,
                    $kelasTujuanId,
                    $tahunAjaranId,
                );
                if ($result) {
                    $updated++;
                }
            }

            Response::success("Berhasil update {$updated} siswa ke tahun ajaran baru", [
                'updated' => $updated,
                'total' => count($siswaIds),
                'naik_kelas' => $naikKelas,
                'dilewati' => $dilewati,
            ]);
        } catch (\Exception $e) {
            error_log('SiswaController::apiUpdateTahunAjaran error: ' . $e->getMessage());
            Response::error('Gagal update tahun ajaran: ' . $e->getMessage(), 500);
        }
    }
}
