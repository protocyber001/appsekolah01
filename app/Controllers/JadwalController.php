<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * JadwalController — CRUD Data Jadwal Pelajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani semua operasi terkait jadwal pelajaran.
 * Role admin: full akses CRUD
 * Role guru: hanya view jadwal sendiri
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di file ini
 * ✗ Tidak ada HTML output langsung
 * ✓ Semua query via JadwalModel
 * ✓ Semua output via view() atau Response::json()
 * ═══════════════════════════════════════════════════════════════════════════
 */
class JadwalController extends Controller
{
    private JadwalModel $model;
    private KelasModel $kelasModel;
    private GuruModel $guruModel;
    private SiswaModel $siswaModel;

    private MengajarModel $mengajarModel;

    public function __construct()
    {
        $this->model = new JadwalModel();
        $this->kelasModel = new KelasModel();
        $this->guruModel = new GuruModel();
        $this->siswaModel = new SiswaModel();
        $this->mengajarModel = new MengajarModel();
    }

    /**
     * Halaman daftar jadwal
     * Route: GET /jadwal
     */
    public function index(): void
    {
        $this->requireAuth();
        $role = $_SESSION['user']['role'] ?? '';
        // Ambil filter dari query parameters
        $filter = [];
        if ($this->getQuery('kelas_id')) {
            $filter['kelas_id'] = (int) $this->getQuery('kelas_id');
        }
        if ($this->getQuery('hari')) {
            $filter['hari'] = $this->getQuery('hari');
        }
        if ($this->getQuery('tahun_ajaran_id')) {
            $filter['tahun_ajaran_id'] = (int) $this->getQuery('tahun_ajaran_id');
        }

        // Jika guru, hanya tampilkan jadwal sendiri
        if ($role === 'guru') {
            $this->requireRole('admin', 'guru');
            $guruId = $this->model->getGuruIdByUserId($_SESSION['user']['id']);
            if (!$guruId) {
                // Guru belum terdaftar di tabel guru — arahkan ke dashboard
                $_SESSION['flash_error'] = 'Data guru Anda tidak ditemukan. Hubungi administrator.';
                $this->redirect('/dashboard');
            }
            $filter['guru_id'] = $guruId;
        } elseif ($role === 'siswa') {
            // Siswa: tampilkan jadwal kelasnya
            $siswaData = $this->siswaModel->getByUserId($_SESSION['user']['id']);
            if (!$siswaData) {
                $_SESSION['flash_error'] = 'Data siswa tidak ditemukan';
                $this->redirect('/dashboard');
            }

            // Ambil kelas siswa — coba tahun ajaran aktif, fallback ke tahun terakhir
            $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
            $kelasData = null;
            if ($tahunAjaranAktif) {
                $kelasData = $this->siswaModel->getKelasByUserId(
                    $_SESSION['user']['id'],
                    $tahunAjaranAktif['id'],
                );
            }

            // Fallback: gunakan getKelasCurrent jika tidak ditemukan via tahun ajaran aktif
            if (!$kelasData) {
                $kelasData = $this->siswaModel->getKelasCurrent($_SESSION['user']['id']);
                // Sesuaikan tahun_ajaran_id dari fallback
                if ($kelasData && !$tahunAjaranAktif) {
                    $tahunAjaranAktif = ['id' => $kelasData['tahun_ajaran_id']];
                }
            }

            if ($kelasData) {
                $filter['kelas_id'] = (int) $kelasData['kelas_id'];
                $filter['tahun_ajaran_id'] = (int) (
                    $tahunAjaranAktif['id'] ?? $kelasData['tahun_ajaran_id']
                );
            }
        } else {
            $this->requireRole('admin', 'guru');
        }

        // Filter yang dikunci untuk siswa & guru (dikirim ke JS agar tidak bisa diubah dari client)
        if ($role === 'siswa') {
            $lockedFilter = $filter;
            // kunci kelas_id + tahun_ajaran_id
        } elseif ($role === 'guru') {
            // Kunci hanya guru_id — guru tidak boleh lihat jadwal guru lain
            $lockedFilter = isset($filter['guru_id']) ? ['guru_id' => $filter['guru_id']] : [];
        } else {
            $lockedFilter = [];
        }

        // Ambil data jadwal
        $jadwalList = $this->model->getAllWithDetail($filter);
        // Hitung statistik jadwal
        $statistik = $this->calculateJadwalStatistics($jadwalList);

        // Statistik jam kerja mengajar (admin & guru; siswa/ortu tidak relevan)
        $statJamKerja = null;
        if ($role === 'admin' || $role === 'guru') {
            $statJamKerja = $this->buildStatJamKerja($jadwalList);
        }
        // Data untuk view
        $kelasList = $this->model->getKelasList();
        $tahunAjaranList = $this->model->getTahunAjaranList();
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $this->view('jadwal/index', [
            'title' => 'Jadwal Pelajaran',
            'jadwal' => $jadwalList,
            'kelas' => $kelasList,
            'tahunAjaran' => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'filter' => $filter,
            'lockedFilter' => $lockedFilter,
            'statistik' => $statistik,
            'statJamKerja' => $statJamKerja,
            'flash' => $this->getFlash('success') ?? $this->getFlash('error'),
            'breadcrumbs' => [
                ['label' => 'Jadwal Pelajaran', 'url' => null],
            ],
        ], ['jadwal']);
    }

    /**
     * Halaman form tambah jadwal
     * Route: GET /jadwal/tambah
     */
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        // Data untuk dropdown
        $kelasList = $this->model->getKelasList();
        $guruList = $this->model->getGuruList();
        $mapelList = $this->model->getMapelList();
        $tahunAjaranList = $this->model->getTahunAjaranList();
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $this->view('jadwal/create', [
            'title' => 'Tambah Jadwal Pelajaran',
            'kelas' => $kelasList,
            'guru' => $guruList,
            'mapel' => $mapelList,
            'tahunAjaran' => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'breadcrumbs' => [
                ['label' => 'Jadwal Pelajaran', 'url' => url('/jadwal')],
                ['label' => 'Tambah Jadwal', 'url' => null],
            ],
        ], ['jadwal']);
    }

    /**
     * Proses simpan jadwal baru
     * Route: POST /jadwal/tambah
     */
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        // Ambil data dari form
        $kelasId = (int) $this->getPost('kelas_id', 0);
        $mapelId = (int) $this->getPost('mapel_id', 0);
        $guruId = (int) $this->getPost('guru_id', 0);
        $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
        $hari = trim($this->getPost('hari', ''));
        $jamMulai = trim($this->getPost('jam_mulai', ''));
        $jamSelesai = trim($this->getPost('jam_selesai', ''));
        $ruang = trim($this->getPost('ruang', ''));
        // Validasi server-side
        $errors = $this->validateJadwalInput(
            $kelasId,
            $mapelId,
            $guruId,
            $tahunAjaranId,
            $hari,
            $jamMulai,
            $jamSelesai,
        );
        // Jika ada error validasi
        if (!empty($errors)) {
            if ($this->isAjaxRequest()) {
                Response::error('Validasi gagal.', 422, $errors);
            }
            $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
            $this->redirect('/jadwal/tambah');
        }

        // Cek benturan jadwal kelas
        if ($this->model->cekBenturan($kelasId, $hari, $jamMulai, $jamSelesai, $tahunAjaranId, 0)) {
            if ($this->isAjaxRequest()) {
                Response::json([
                    'success' => false,
                    'message' => 'Kelas sudah memiliki jadwal pada hari dan jam tersebut. '
                        . 'Silakan pilih waktu lain.',
                    'errors' => ['field' => 'jam_mulai', 'type' => 'benturan_kelas'],
                ]);
            }
            $_SESSION['flash_error'] = 'Kelas sudah memiliki jadwal pada hari dan jam tersebut.';
            $this->redirect('/jadwal/tambah');
        }

        // Cek benturan jadwal guru
        if (
            $this->model->cekBenturanGuru($guruId, $hari, $jamMulai, $jamSelesai, $tahunAjaranId, 0)
        ) {
            if ($this->isAjaxRequest()) {
                Response::json([
                    'success' => false,
                    'message' => 'Guru sudah mengajar kelas lain pada hari dan jam tersebut. '
                        . 'Silakan pilih guru atau waktu lain.',
                    'errors' => ['field' => 'guru_id', 'type' => 'benturan_guru'],
                ]);
            }
            $_SESSION['flash_error'] = 'Guru sudah mengajar kelas lain pada hari dan jam tersebut.';
            $this->redirect('/jadwal/tambah');
        }

        try {
            $jadwalId = $this->model->create([
                'kelas_id' => $kelasId,
                'mapel_id' => $mapelId,
                'guru_id' => $guruId,
                'tahun_ajaran_id' => $tahunAjaranId,
                'hari' => $hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'ruang' => !empty($ruang) ? $ruang : null,
            ]);
            // Log jadwal creation
            ActivityLogger::created('jadwal', $jadwalId, [
                'kelas_id' => $kelasId,
                'mapel_id' => $mapelId,
                'guru_id' => $guruId,
                'tahun_ajaran_id' => $tahunAjaranId,
                'hari' => $hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'ruang' => $ruang,
            ]);
            if ($this->isAjaxRequest()) {
                Response::success('Jadwal berhasil ditambahkan');
            }

            $_SESSION['flash_success'] = 'Jadwal berhasil ditambahkan';
            $this->redirect('/jadwal');
        } catch (Exception $e) {
            error_log('Error create jadwal: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal menyimpan jadwal. Silakan coba lagi.');
            }
            $_SESSION['flash_error'] = 'Gagal menyimpan jadwal. Silakan coba lagi.';
            $this->redirect('/jadwal/tambah');
        }
    }

    /**
     * Halaman form edit jadwal
     * Route: GET /jadwal/{id}/edit
     */
    public function edit(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        // Ambil data jadwal
        $jadwal = $this->model->findByIdWithDetail($id);
        if (!$jadwal) {
            $_SESSION['flash_error'] = 'Jadwal tidak ditemukan';
            $this->redirect('/jadwal');
        }

        // Data untuk dropdown
        $kelasList = $this->model->getKelasList();
        $guruList = $this->model->getGuruList();
        $mapelList = $this->model->getMapelList();
        $tahunAjaranList = $this->model->getTahunAjaranList();
        $this->view('jadwal/edit', [
            'title' => 'Edit Jadwal Pelajaran',
            'jadwal' => $jadwal,
            'kelas' => $kelasList,
            'guru' => $guruList,
            'mapel' => $mapelList,
            'tahunAjaran' => $tahunAjaranList,
            'breadcrumbs' => [
                ['label' => 'Jadwal Pelajaran', 'url' => url('/jadwal')],
                ['label' => 'Edit Jadwal', 'url' => null],
            ],
        ], ['jadwal']);
    }

    /**
     * Proses update jadwal
     * Route: POST /jadwal/{id}/edit
     */
    public function update(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            // Log CSRF dan session info
            error_log('JadwalController::update - CSRF Check:');
            error_log('- POST csrf_token: "' . ($this->getPost('csrf_token', '') ?: 'EMPTY') . '"');
            error_log('- SESSION csrf_token: "' . ($_SESSION['csrf_token'] ?? 'NOT_SET') . '"');
            error_log('- User role: ' . ($_SESSION['user']['role'] ?? 'NOT_SET'));
            // Cek apakah jadwal ada
            $jadwal = $this->model->findById($id);
            if (!$jadwal) {
                error_log('JadwalController::update - Jadwal ID ' . $id . ' not found');
                if ($this->isAjaxRequest()) {
                    Response::error('Jadwal tidak ditemukan', 404);
                }
                $_SESSION['flash_error'] = 'Jadwal tidak ditemukan';
                $this->redirect('/jadwal');
            }

            // Log semua POST data untuk debugging
            error_log('JadwalController::update - All POST data: ' . json_encode($_POST));
            // Ambil data dari form
            $kelasId = (int) $this->getPost('kelas_id', 0);
            $mapelId = (int) $this->getPost('mapel_id', 0);
            $guruId = (int) $this->getPost('guru_id', 0);
            $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
            $hari = trim($this->getPost('hari', ''));
            $jamMulai = trim($this->getPost('jam_mulai', ''));
            $jamSelesai = trim($this->getPost('jam_selesai', ''));
            $ruang = trim($this->getPost('ruang', ''));
            // Log untuk debugging
            error_log('JadwalController::update - Data received: ' . json_encode([
                'id' => $id,
                'kelas_id' => $kelasId,
                'mapel_id' => $mapelId,
                'guru_id' => $guruId,
                'tahun_ajaran_id' => $tahunAjaranId,
                'hari' => $hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'ruang' => $ruang,
            ]));
            // Validasi server-side
            error_log('JadwalController::update - Starting validation...');
            $errors = $this->validateJadwalInput(
                $kelasId,
                $mapelId,
                $guruId,
                $tahunAjaranId,
                $hari,
                $jamMulai,
                $jamSelesai,
            );
            // Jika ada error validasi
            if (!empty($errors)) {
                error_log('JadwalController::update - Validation FAILED with errors: '
                    . json_encode($errors));
                if ($this->isAjaxRequest()) {
                    Response::error('Validasi gagal: ' . implode('; ', $errors), 422, $errors);
                }
                $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
                $this->redirect("/jadwal/{$id}/edit");
            }

            error_log(
                'JadwalController::update - Validation PASSED - checking benturan...'
            );
            // Cek benturan jadwal kelas (exclude jadwal sendiri)
            if (
                $this->model->cekBenturan(
                    $kelasId,
                    $hari,
                    $jamMulai,
                    $jamSelesai,
                    $tahunAjaranId,
                    $id,
                )
            ) {
                error_log('BENTURAN: Kelas conflict detected');
                if ($this->isAjaxRequest()) {
                    Response::json([
                                    'success' => false,
                                    'message' => 'Kelas sudah memiliki jadwal pada hari '
                                        . 'dan jam tersebut. Silakan pilih waktu '
                                        . 'lain.',
                                    'errors' => [
                                        'field' => 'jam_mulai',
                                        'type' => 'benturan_kelas',
                                    ],
                        ]);
                }
                $_SESSION['flash_error'] = 'Kelas sudah memiliki jadwal pada hari dan jam '
                    . 'tersebut.';
                $this->redirect("/jadwal/{$id}/edit");
            }

            // Cek benturan jadwal guru (exclude jadwal sendiri)
            if (
                $this->model->cekBenturanGuru(
                    $guruId,
                    $hari,
                    $jamMulai,
                    $jamSelesai,
                    $tahunAjaranId,
                    $id,
                )
            ) {
                error_log('BENTURAN: Guru conflict detected');
                if ($this->isAjaxRequest()) {
                    Response::json([
                                    'success' => false,
                                    'message' => 'Guru sudah mengajar kelas lain pada '
                                        . 'hari dan jam tersebut. Silakan pilih '
                                        . 'guru atau waktu lain.',
                                    'errors' => [
                                        'field' => 'guru_id',
                                        'type' => 'benturan_guru',
                                    ],
                        ]);
                }
                $_SESSION['flash_error'] = 'Guru sudah mengajar kelas lain pada hari dan jam '
                    . 'tersebut.';
                $this->redirect("/jadwal/{$id}/edit");
            }

            $updateData = [
                'kelas_id' => $kelasId,
                'mapel_id' => $mapelId,
                'guru_id' => $guruId,
                'tahun_ajaran_id' => $tahunAjaranId,
                'hari' => $hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'ruang' => !empty($ruang) ? $ruang : null,
            ];
            $this->model->update($id, $updateData);
            // Log jadwal update
            $oldJadwal = $this->model->findByIdWithDetail($id);
            ActivityLogger::updated('jadwal', $id, $oldJadwal, $updateData);
            if ($this->isAjaxRequest()) {
                Response::success('Jadwal berhasil diperbarui');
            }

            $_SESSION['flash_success'] = 'Jadwal berhasil diperbarui';
            $this->redirect('/jadwal');
        } catch (Exception $e) {
            error_log('Error update jadwal: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memperbarui jadwal. Silakan coba lagi.');
            }
            $_SESSION['flash_error'] = 'Gagal memperbarui jadwal. Silakan coba lagi.';
            $this->redirect("/jadwal/{$id}/edit");
        }
    }

    /**
     * Soft delete jadwal
     * Route: POST /jadwal/{id}/hapus
     */
    public function destroy(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        // Cek apakah jadwal ada
        $jadwal = $this->model->findByIdWithDetail($id);
        if (!$jadwal) {
            if ($this->isAjaxRequest()) {
                Response::error('Jadwal tidak ditemukan', 404);
            }
            $_SESSION['flash_error'] = 'Jadwal tidak ditemukan';
            $this->redirect('/jadwal');
        }

        try {
            // Soft delete
            $this->model->update($id, [
                'deleted_at' => date('Y-m-d H:i:s'),
                'deleted_by' => $_SESSION['user']['id'],
            ]);
            // Log jadwal delete
            $jadwalLabel = $jadwal['hari']
                . ' '
                . $jadwal['jam_mulai']
                . '-'
                . $jadwal['jam_selesai'];
            ActivityLogger::deleted('jadwal', $id, $jadwalLabel);
            if ($this->isAjaxRequest()) {
                Response::success('Jadwal berhasil dipindah ke gudang');
            }

            $_SESSION['flash_success'] = 'Jadwal berhasil dipindah ke gudang';
            $this->redirect('/jadwal');
        } catch (Exception $e) {
            error_log('Error soft delete jadwal: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memindahkan jadwal ke gudang. Silakan coba lagi.');
            }
            $_SESSION['flash_error'] = 'Gagal memindahkan jadwal ke gudang. Silakan coba lagi.';
            $this->redirect('/jadwal');
        }
    }

    /**
     * Restore jadwal dari soft delete (Admin only)
     * Route: POST /jadwal/{id}/restore
     */
    public function restore(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            // Restore dari soft delete
            $this->model->update($id, [
                'deleted_at' => null,
                'deleted_by' => null,
            ]);
            if ($this->isAjaxRequest()) {
                Response::success('Jadwal berhasil dikembalikan');
            }

            $_SESSION['flash_success'] = 'Jadwal berhasil dikembalikan';
            $this->redirect('/jadwal');
        } catch (Exception $e) {
            error_log('Error restore jadwal: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal mengembalikan jadwal. Silakan coba lagi.');
            }
            $_SESSION['flash_error'] = 'Gagal mengembalikan jadwal. Silakan coba lagi.';
            $this->redirect('/jadwal');
        }
    }

    /**
     * API endpoint untuk ambil jadwal (JSON response)
     * Route: GET /api/jadwal
     */
    public function apiIndex(): void
    {
        $this->requireAuth();
        // Ambil filter dari query parameters
        $filter = [];
        if ($this->getQuery('kelas_id')) {
            $filter['kelas_id'] = (int) $this->getQuery('kelas_id');
        }
        if ($this->getQuery('guru_id')) {
            $filter['guru_id'] = (int) $this->getQuery('guru_id');
        }
        if ($this->getQuery('hari')) {
            $filter['hari'] = $this->getQuery('hari');
        }
        if ($this->getQuery('tahun_ajaran_id')) {
            $filter['tahun_ajaran_id'] = (int) $this->getQuery('tahun_ajaran_id');
        }

        $role = $_SESSION['user']['role'] ?? '';
        // Jika guru, hanya tampilkan jadwal sendiri
        if ($role === 'guru') {
            $guruId = $this->model->getGuruIdByUserId($_SESSION['user']['id']);
            if (!$guruId) {
                // Guru tidak terdaftar di tabel guru — kembalikan kosong (bukan semua jadwal)
                Response::success('Data jadwal berhasil diambil', []);
            }
            // Override — abaikan apapun yang dikirim client
            $filter['guru_id'] = $guruId;
        } elseif ($role === 'siswa') {
            // Siswa: filter kelas wajib dari server — client TIDAK boleh tentukan kelas_id sendiri
            $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
            $kelasData = null;
            if ($tahunAjaranAktif) {
                $kelasData = $this->siswaModel->getKelasByUserId(
                    $_SESSION['user']['id'],
                    $tahunAjaranAktif['id'],
                );
            }

            // Fallback: gunakan getKelasCurrent jika tidak ditemukan via tahun ajaran aktif
            if (!$kelasData) {
                $kelasData = $this->siswaModel->getKelasCurrent($_SESSION['user']['id']);
                if ($kelasData && !$tahunAjaranAktif) {
                    $tahunAjaranAktif = ['id' => $kelasData['tahun_ajaran_id']];
                }
            }

            if ($kelasData) {
                // Paksa override apapun yang dikirim client
                $filter['kelas_id'] = (int) $kelasData['kelas_id'];
                $filter['tahun_ajaran_id'] = (int) (
                    $tahunAjaranAktif['id'] ?? $kelasData['tahun_ajaran_id']
                );
            } else {
                // Tidak ada kelas — kembalikan kosong daripada semua jadwal
                Response::success('Data jadwal berhasil diambil', []);
            }
        }

        try {
            $jadwalList = $this->model->getAllWithDetail($filter);
            Response::success('Data jadwal berhasil diambil', $jadwalList);
        } catch (Exception $e) {
            error_log('Error get jadwal API: ' . $e->getMessage());
            Response::error('Gagal mengambil data jadwal');
        }
    }

    /**
     * API endpoint — Ambil jadwal berdasarkan ID
     * Route: GET /api/jadwal/{id}
     */
    public function apiShow(int $id): void
    {
        $this->requireAuth();
        try {
            $jadwal = $this->model->findByIdWithDetail($id);
            if (!$jadwal) {
                Response::error('Jadwal tidak ditemukan', 404);
            }

            $role = $_SESSION['user']['role'] ?? '';
            // Jika siswa, cek apakah jadwal ini untuk kelas mereka
            if ($role === 'siswa') {
                $siswaData = $this->siswaModel->getByUserId($_SESSION['user']['id']);
                if (!$siswaData) {
                    Response::error('Data siswa tidak ditemukan', 404);
                }

                // Ambil kelas siswa untuk tahun ajaran aktif
                $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
                if ($tahunAjaranAktif) {
                    $kelasData = $this->siswaModel->getKelasByUserId(
                        $_SESSION['user']['id'],
                        $tahunAjaranAktif['id'],
                    );
                    // Jika jadwal tidak untuk kelas siswa, tolak akses
                    if (
                        !$kelasData
                        || $jadwal['kelas_id'] != $kelasData['kelas_id']
                        || $jadwal['tahun_ajaran_id'] != $tahunAjaranAktif['id']
                    ) {
                        Response::error('Anda tidak memiliki akses ke jadwal ini', 403);
                    }
                }
            }

            Response::success('Data jadwal berhasil diambil', $jadwal);
        } catch (Exception $e) {
            error_log('Error get jadwal by id API: ' . $e->getMessage());
            Response::error('Gagal mengambil data jadwal', 500);
        }
    }

    /**
     * API endpoint — Pindah jadwal ke hari/jam lain (drag-drop)
     * Route: POST /jadwal/{id}/pindah
     */
    public function moveToSlot(int $id): void
    {
        $this->validateCsrf();

        // Clean all output buffers aggressively
        while (ob_get_level()) {
            ob_end_clean();
        }

        // Turn off error display to prevent HTML output
        $oldDisplay = ini_get('display_errors');
        ini_set('display_errors', 0);
        // Start new clean buffer
        ob_start();
        try {
            $this->requireAuth();
            $this->requireRole('admin');
            // Ambil jadwal existing
            $jadwal = $this->model->findById($id);
            if (!$jadwal) {
                ob_end_clean();
                Response::error('Jadwal tidak ditemukan', 404);
            }

            // Parse JSON body untuk request dengan Content-Type: application/json
            $rawInput = file_get_contents('php://input');
            $input = json_decode($rawInput, true) ?? [];
            // Parse input dari JSON
            $hari = trim($input['hari'] ?? '');
            $jamMulai = trim($input['jam_mulai'] ?? '');
            if (empty($hari) || empty($jamMulai)) {
                ob_end_clean();
                Response::error('Hari dan jam mulai harus diisi', 400);
            }

            // Hitung jam selesai (durasi jadwal = jam selesai - jam mulai)
            $mulai = strtotime($jamMulai);
            $selesai = strtotime($jadwal['jam_selesai']);
            $durasi = $selesai - strtotime($jadwal['jam_mulai']);
            $jamSelesai = date('H:i:s', $mulai + $durasi);
            // Validasi jam kerja (7:00 - 18:00)
            $jamMulaiMin = strtotime('07:00:00');
            $jamSelesaiMax = strtotime('18:00:00');
            if ($mulai < $jamMulaiMin || strtotime($jamSelesai) > $jamSelesaiMax) {
                ob_end_clean();
                Response::error('Jadwal harus dalam jam kerja (07:00 - 18:00)', 400);
            }

            // Update jadwal dengan hari dan jam baru
            $result = $this->model->updatePosition($id, $hari, $jamMulai, $jamSelesai);
            // Clean buffer before response
            ob_end_clean();
            if ($result) {
                Response::success('Jadwal berhasil dipindah', [
                'id' => $id,
                'hari' => $hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                ]);
            } else {
                Response::error('Gagal memindah jadwal', 500);
            }
        } catch (Exception $e) {
            // Clean buffer even on exception
            ob_end_clean();
            error_log('Exception in moveToSlot: ' . $e->getMessage());
            Response::error('Terjadi kesalahan saat memindah jadwal', 500);
        } finally {
            // Restore display_errors setting
            ini_set('display_errors', $oldDisplay);
        }
    }

    /**
     * Validasi input jadwal
     *
     * @param int $kelasId
     * @param int $mapelId
     * @param int $guruId
     * @param int $tahunAjaranId
     * @param string $hari
     * @param string $jamMulai
     * @param string $jamSelesai
     *
     * @return array
     */
    private function validateJadwalInput(
        int $kelasId,
        int $mapelId,
        int $guruId,
        int $tahunAjaranId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
    ): array {
        $errors = [];
        // Log semua input untuk debugging
        error_log('JadwalController::validateJadwalInput - Input validation:');
        error_log('- kelasId: ' . var_export($kelasId, true));
        error_log('- mapelId: ' . var_export($mapelId, true));
        error_log('- guruId: ' . var_export($guruId, true));
        error_log('- tahunAjaranId: ' . var_export($tahunAjaranId, true));
        error_log('- hari: "' . $hari . '"');
        error_log('- jamMulai: "' . $jamMulai . '"');
        error_log('- jamSelesai: "' . $jamSelesai . '"');
        // Validasi kelas_id
        if (empty($kelasId) || $kelasId <= 0) {
            $errors['kelas_id'] = 'Kelas harus dipilih';
            error_log('VALIDATION ERROR: kelas_id invalid or empty');
        }

        // Validasi mapel_id
        if (empty($mapelId) || $mapelId <= 0) {
            $errors['mapel_id'] = 'Mata pelajaran harus dipilih';
            error_log('VALIDATION ERROR: mapel_id invalid or empty');
        }

        // Validasi guru_id
        if (empty($guruId) || $guruId <= 0) {
            $errors['guru_id'] = 'Guru harus dipilih';
            error_log('VALIDATION ERROR: guru_id invalid or empty');
        }

        // Validasi tahun_ajaran_id
        if (empty($tahunAjaranId) || $tahunAjaranId <= 0) {
            $errors['tahun_ajaran_id'] = 'Tahun ajaran harus dipilih';
            error_log('VALIDATION ERROR: tahun_ajaran_id invalid or empty');
        }

        // Validasi hari
        $hariValid = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        if (empty($hari) || !in_array($hari, $hariValid)) {
            $errors['hari'] = 'Hari harus dipilih dari: ' . implode(', ', $hariValid);
            error_log('VALIDATION ERROR: hari invalid - got: "' . $hari . '"');
        }

        // Validasi jam_mulai
        if (empty($jamMulai)) {
            $errors['jam_mulai'] = 'Jam mulai harus diisi';
            error_log('VALIDATION ERROR: jam_mulai empty');
        } else {
            // Debug exact input
            error_log('jam_mulai input analysis:');
            error_log('- Raw value: "' . $jamMulai . '"');
            error_log('- Length: ' . strlen($jamMulai));
            error_log('- Bytes: ' . bin2hex($jamMulai));
            // Normalize: strip non-digit/colon, then truncate seconds (HH:MM:SS → HH:MM)
            $cleanJamMulai = preg_replace('/[^\d:]/', '', $jamMulai);
            // Browser sends HH:MM:SS from <input type="time"> — take only HH:MM
            if (preg_match('/^(\d{1,2}:\d{2})/', $cleanJamMulai, $m)) {
                $cleanJamMulai = $m[1];
            }
            error_log('- Normalized value: "' . $cleanJamMulai . '"');
            if (!preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $cleanJamMulai)) {
                $errors['jam_mulai'] = 'Format jam mulai harus HH:MM (contoh: 08:00)';
                error_log('VALIDATION ERROR: jam_mulai invalid format - normalized: "'
                    . $cleanJamMulai
                    . '"');
            } else {
                $jamMulai = $cleanJamMulai;
                error_log('jam_mulai validation PASSED: "' . $jamMulai . '"');
            }
        }

        // Validasi jam_selesai
        if (empty($jamSelesai)) {
            $errors['jam_selesai'] = 'Jam selesai harus diisi';
            error_log('VALIDATION ERROR: jam_selesai empty');
        } else {
            // Debug exact input
            error_log('jam_selesai input analysis:');
            error_log('- Raw value: "' . $jamSelesai . '"');
            error_log('- Length: ' . strlen($jamSelesai));
            error_log('- Bytes: ' . bin2hex($jamSelesai));
            // Normalize: strip non-digit/colon, then truncate seconds (HH:MM:SS → HH:MM)
            $cleanJamSelesai = preg_replace('/[^\d:]/', '', $jamSelesai);
            // Browser sends HH:MM:SS from <input type="time"> — take only HH:MM
            if (preg_match('/^(\d{1,2}:\d{2})/', $cleanJamSelesai, $m)) {
                $cleanJamSelesai = $m[1];
            }
            error_log('- Normalized value: "' . $cleanJamSelesai . '"');
            if (!preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $cleanJamSelesai)) {
                $errors['jam_selesai'] = 'Format jam selesai harus HH:MM (contoh: 09:30)';
                error_log('VALIDATION ERROR: jam_selesai invalid format - normalized: "'
                    . $cleanJamSelesai
                    . '"');
            } else {
                $jamSelesai = $cleanJamSelesai;
                error_log('jam_selesai validation PASSED: "' . $jamSelesai . '"');
            }
        }

        // Validasi jam_selesai > jam_mulai
        if (
            !empty($jamMulai)
            && !empty($jamSelesai)
            && empty($errors['jam_mulai'])
            && empty($errors['jam_selesai'])
        ) {
            $mulai = strtotime($jamMulai);
            $selesai = strtotime($jamSelesai);
            error_log('Time comparison - jam_mulai: "'
                . $jamMulai
                . '" ('
                . $mulai
                . '), jam_selesai: "'
                . $jamSelesai
                . '" ('
                . $selesai
                . ')');
            if ($selesai <= $mulai) {
                $errors['jam_selesai'] = 'Jam selesai harus lebih besar dari jam mulai';
                error_log('VALIDATION ERROR: jam_selesai <= jam_mulai');
            } else {
                error_log('Time comparison PASSED');
            }
        }

        // Validasi foreign key existence
        try {
            // Cek kelas exists
            if (!empty($kelasId) && $kelasId > 0) {
                $kelas = $this->kelasModel->findById($kelasId);
                if (!$kelas) {
                    $errors['kelas_id'] = 'Kelas tidak ditemukan';
                    error_log('VALIDATION ERROR: kelas_id ' . $kelasId . ' not found in database');
                }
            }

            // Cek guru exists
            if (!empty($guruId) && $guruId > 0) {
                $guru = $this->guruModel->findById($guruId);
                if (!$guru) {
                    $errors['guru_id'] = 'Guru tidak ditemukan';
                    error_log('VALIDATION ERROR: guru_id ' . $guruId . ' not found in database');
                }
            }
        } catch (Exception $e) {
            error_log('VALIDATION ERROR: Exception during foreign key check - ' . $e->getMessage());
            $errors['database'] = 'Terjadi kesalahan validasi database';
        }

        error_log('Validation result: '
            . (empty($errors) ? 'PASSED' : 'FAILED with ' . count($errors) . ' errors'));
        if (!empty($errors)) {
            error_log('Validation errors: ' . json_encode($errors));
        }

        return $errors;
    }

    /**
     * Duplikat jadwal ke hari/jam lain
     * Route: POST /jadwal/duplikat
     */
    public function duplikat(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        try {
            $jadwalId = (int) $this->getPost('jadwal_id', 0);
            $kelasId = (int) $this->getPost('kelas_id', 0);
            $hari = trim($this->getPost('hari', ''));
            $jamMulai = trim($this->getPost('jam_mulai', ''));
            $jamSelesai = trim($this->getPost('jam_selesai', ''));
            // Validasi input
            if (!$jadwalId || !$kelasId || empty($hari) || empty($jamMulai) || empty($jamSelesai)) {
                Response::error('Data tidak lengkap.', 422);
            }

            // Load jadwal asli
            $jadwal = $this->model->findById($jadwalId);
            if (!$jadwal) {
                Response::error('Jadwal tidak ditemukan.', 404);
            }

            // Cek benturan jadwal dengan kelas yang dipilih
            if (
                $this->model->cekBenturan(
                    $kelasId,
                    $hari,
                    $jamMulai,
                    $jamSelesai,
                    $jadwal['tahun_ajaran_id'],
                    $jadwalId,
                )
            ) {
                Response::json([
                    'success' => false,
                    'message' => 'Terdapat benturan jadwal pada hari dan jam tersebut.',
                    'benturan' => $this->model->ambilBenturan(
                        $kelasId,
                        $hari,
                        $jamMulai,
                        $jamSelesai,
                        $jadwal['tahun_ajaran_id'],
                        $jadwalId,
                    ),
                ]);
            }

            // Cek benturan guru
            if (
                $this->model->cekBenturanGuru(
                    $jadwal['guru_id'],
                    $hari,
                    $jamMulai,
                    $jamSelesai,
                    $jadwal['tahun_ajaran_id'],
                    $jadwalId,
                )
            ) {
                Response::json([
                    'success' => false,
                    'message' => 'Guru sudah mengajar pada hari dan jam tersebut.',
                    'benturan' => $this->model->ambilBenturanGuru(
                        $jadwal['guru_id'],
                        $hari,
                        $jamMulai,
                        $jamSelesai,
                        $jadwal['tahun_ajaran_id'],
                        $jadwalId,
                    ),
                ]);
            }

            // Create duplikat jadwal dengan kelas yang dipilih
            $newJadwalId = $this->model->create([
                'kelas_id' => $kelasId,
                'mapel_id' => $jadwal['mapel_id'],
                'guru_id' => $jadwal['guru_id'],
                'tahun_ajaran_id' => $jadwal['tahun_ajaran_id'],
                'hari' => $hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'ruang' => $jadwal['ruang'] ?? null,
            ]);
            Response::success('Jadwal berhasil diduplikat.');
        } catch (Exception $e) {
            error_log('Error duplikat jadwal: ' . $e->getMessage());
            Response::error('Gagal menduplikat jadwal.', 500);
        }
    }

    /**
     * API endpoint — Check jadwal benturan
     * Route: POST /api/jadwal/check-benturan
     */
    public function apiBenturan(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        try {
            $hari = trim($this->getPost('hari', ''));
            $jamMulai = trim($this->getPost('jam_mulai', ''));
            $jamSelesai = trim($this->getPost('jam_selesai', ''));
            $kelasId = (int) $this->getPost('kelas_id', 0);
            $excludeId = (int) $this->getPost('exclude_id', 0);
            // Ambil tahun ajaran aktif jika tidak di-pass
            $stmt = getDbConnection()->query(
                'SELECT id FROM tahun_ajaran WHERE is_active = 1 LIMIT 1'
            );
            $tahunAjaranAktif = $stmt->fetch(\PDO::FETCH_ASSOC);
            $tahunAjaranId = $tahunAjaranAktif['id'] ?? 1;
            $benturan = [];
            // Cek benturan dengan jadwal lain jika ada kelas_id
            if ($kelasId > 0) {
                $benturan = $this->model->ambilBenturan(
                    $kelasId,
                    $hari,
                    $jamMulai,
                    $jamSelesai,
                    $tahunAjaranId,
                    $excludeId,
                );
            }

            Response::success('Validasi benturan berhasil.', [
                'benturan' => $benturan,
                'has_conflict' => !empty($benturan),
            ]);
        } catch (Exception $e) {
            error_log('Error check benturan: ' . $e->getMessage());
            Response::error('Gagal memeriksa benturan jadwal.', 500);
        }
    }

    /**
     * ═══════════════════════════════════════════════════════════════════
     * CATAT MENGAJAR & JAM KERJA
     * ═══════════════════════════════════════════════════════════════════
     */

    /**
     * Susun statistik jam kerja untuk user yang sedang login.
     * Bila user terdaftar sebagai guru → statistik pribadi;
     * bila tidak (mis. admin murni) → agregat semua guru.
     * Terjadwal dihitung dari $jadwalList yang sudah terfilter.
     *
     * @param array<int, array<string, mixed>> $jadwalList
     *
     * @return array<string, mixed>
     */
    private function buildStatJamKerja(array $jadwalList): array
    {
        $myGuruId = $this->model->getGuruIdByUserId($_SESSION['user']['id']);
        $guruScope = $myGuruId ? (int) $myGuruId : 0;

        // Terjadwal: per hari + total per minggu (dari jadwal terfilter)
        $perHari = [];
        $totalTerjadwal = 0;
        foreach ($jadwalList as $j) {
            $menit = $this->hitungDurasiMenit(
                (string) ($j['jam_mulai'] ?? ''),
                (string) ($j['jam_selesai'] ?? ''),
            );
            $hari = (string) ($j['hari'] ?? '-');
            $perHari[$hari] = ($perHari[$hari] ?? 0) + $menit;
            $totalTerjadwal += $menit;
        }

        return [
            'guru_id' => $guruScope,
            'personal' => $guruScope > 0,
            'terjadwal_per_hari' => $perHari,
            'terjadwal_total_menit' => $totalTerjadwal,
            'dilaksanakan' => $this->mengajarModel->getStatistikDilaksanakan($guruScope),
            'izin' => $this->mengajarModel->getStatistikIzin($guruScope),
            'pengganti_menit' => $this->mengajarModel->getStatistikPengganti($guruScope),
        ];
    }

    /**
     * Hitung durasi menit dari dua string jam "HH:MM[:SS]".
     */
    private function hitungDurasiMenit(string $jamMulai, string $jamSelesai): int
    {
        if (strlen($jamMulai) < 5 || strlen($jamSelesai) < 5) {
            return 0;
        }
        $mulai = (int) substr($jamMulai, 0, 2) * 60 + (int) substr($jamMulai, 3, 2);
        $selesai = (int) substr($jamSelesai, 0, 2) * 60 + (int) substr($jamSelesai, 3, 2);

        return max(0, $selesai - $mulai);
    }

    /**
     * GET /api/mengajar/jadwal-sesi — daftar jadwal untuk modal catat sesi.
     * Guru: jadwal sendiri + kandidat penggantian (mapel sama, guru lain).
     * Admin: semua jadwal.
     */
    public function apiJadwalSesi(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $role = $_SESSION['user']['role'] ?? '';
        $taId = (int) $this->getQuery('tahun_ajaran_id', 0);
        if ($taId <= 0) {
            $taAktif = $this->model->getTahunAjaranAktif();
            $taId = (int) ($taAktif['id'] ?? 0);
        }

        $milikSaya = [];
        $kandidatPengganti = [];
        if ($role === 'guru') {
            $myGuruId = $this->model->getGuruIdByUserId($_SESSION['user']['id']);
            if (!$myGuruId) {
                Response::error('Data guru tidak ditemukan.', 404);
            }
            $milikSaya = $this->model->getAllWithDetail([
                'guru_id' => (int) $myGuruId,
                'tahun_ajaran_id' => $taId,
            ]);
            $kandidatPengganti = $this->mengajarModel
                ->getKandidatPengganti((int) $myGuruId, $taId);
        } else {
            $milikSaya = $this->model->getAllWithDetail(['tahun_ajaran_id' => $taId]);
        }

        Response::success('OK', [
            'jadwal_saya' => $milikSaya,
            'kandidat_pengganti' => $kandidatPengganti,
        ]);
    }

    /**
     * GET /api/mengajar/siswa-kelas — daftar siswa aktif satu kelas
     * untuk daftar kehadiran sesi mengajar.
     */
    public function apiSiswaKelas(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $kelasId = (int) $this->getQuery('kelas_id', 0);
        $taId = (int) $this->getQuery('tahun_ajaran_id', 0);
        if ($kelasId <= 0) {
            Response::error('Parameter kelas_id wajib.', 422);
        }

        $semua = $this->siswaModel->getByKelas($kelasId, $taId);
        $aktif = array_values(array_filter(
            $semua,
            fn ($s): bool => ($s['status'] ?? '') === 'aktif',
        ));

        Response::success('OK', ['siswa' => $aktif]);
    }

    /**
     * POST /api/mengajar/sesi — catat satu pertemuan mengajar:
     * kehadiran siswa, catatan materi (opsional), foto kelas (opsional).
     */
    public function simpanSesi(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $this->validateCsrf();

        $role = $_SESSION['user']['role'] ?? '';
        $myGuruId = $this->model->getGuruIdByUserId($_SESSION['user']['id']);
        if (!$myGuruId) {
            Response::error('Data guru tidak ditemukan.', 404);
        }
        $myGuruId = (int) $myGuruId;

        $jadwalId = (int) $this->getPost('jadwal_id', 0);
        if ($jadwalId <= 0) {
            Response::error('Jadwal wajib dipilih.', 422);
        }
        $jadwal = $this->model->findByIdWithDetail($jadwalId);
        if (!$jadwal) {
            Response::error('Jadwal tidak ditemukan.', 404);
        }

        // Guru hanya boleh mencatat jadwalnya sendiri (rutin) atau jadwal
        // guru lain dengan mapel yang sama (penggantian).
        $sumber = 'rutin';
        $pelaksanaId = $myGuruId;
        $guruAsliId = null;
        if ((int) $jadwal['guru_id'] !== $myGuruId) {
            if ($role !== 'admin') {
                $mapelJadwal = (int) $jadwal['mapel_id'];
                if ($mapelJadwal !== $this->mapelGuruSama($myGuruId, $mapelJadwal)) {
                    Response::error(
                        'Anda hanya dapat menggantikan jadwal dengan mapel yang sama.',
                        403,
                    );
                }
                $sumber = 'pengganti';
                $guruAsliId = (int) $jadwal['guru_id'];
            } else {
                // Admin mencatat atas nama guru pemilik jadwal
                $pelaksanaId = (int) $jadwal['guru_id'];
            }
        }

        $tanggal = (string) $this->getPost('tanggal', date('Y-m-d'));
        if (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $tanggal)) {
            Response::error('Format tanggal tidak valid.', 422);
        }
        if ($this->mengajarModel->sesiSudahAda($jadwalId, $tanggal)) {
            Response::error(
                'Sesi untuk jadwal & tanggal ini sudah dicatat sebelumnya.',
                409,
            );
        }

        $jamMulai = (string) $this->getPost('jam_mulai', $jadwal['jam_mulai']);
        $jamSelesai = (string) $this->getPost('jam_selesai', $jadwal['jam_selesai']);
        $durasi = $this->hitungDurasiMenit($jamMulai, $jamSelesai);
        if ($durasi <= 0) {
            Response::error('Durasi sesi tidak valid.', 422);
        }

        // Foto kelas (opsional) — dataURL base64 dari kamera web
        $fotoPath = $this->simpanFotoBase64((string) $this->getPost('foto', ''));
        if ($fotoPath === false) {
            Response::error('Gagal menyimpan foto kelas.', 422);
        }

        $sesiId = $this->mengajarModel->createSesi([
            'jadwal_id' => $jadwalId,
            'guru_id' => $pelaksanaId,
            'guru_asli_id' => $guruAsliId,
            'kelas_id' => (int) $jadwal['kelas_id'],
            'mapel_id' => (int) $jadwal['mapel_id'],
            'tahun_ajaran_id' => (int) $jadwal['tahun_ajaran_id'],
            'tanggal' => $tanggal,
            'jam_mulai' => substr($jamMulai, 0, 5) . ':00',
            'jam_selesai' => substr($jamSelesai, 0, 5) . ':00',
            'durasi_menit' => $durasi,
            'sumber' => $sumber,
            'bab' => (string) $this->getPost('bab', ''),
            'sub_bab' => (string) $this->getPost('sub_bab', ''),
            'topik' => (string) $this->getPost('topik', ''),
            'ringkasan' => (string) $this->getPost('ringkasan', ''),
            'foto_path' => $fotoPath,
        ]);

        // Kehadiran siswa: [{siswa_id, status, keterangan}]
        $hadir = $this->getPost('hadir', []);
        if (is_array($hadir)) {
            foreach ($hadir as $row) {
                $siswaId = (int) ($row['siswa_id'] ?? 0);
                if ($siswaId <= 0) {
                    continue;
                }
                $this->mengajarModel->setSesiSiswa(
                    $sesiId,
                    $siswaId,
                    (string) ($row['status'] ?? 'mengikuti'),
                    isset($row['keterangan']) ? (string) $row['keterangan'] : null,
                );
            }
        }

        Response::success('Sesi mengajar berhasil dicatat.', ['sesi_id' => $sesiId]);
    }

    /**
     * POST /api/mengajar/izin — catat jam kerja tidak diambil
     * (sakit / izin resmi / izin pribadi).
     */
    public function simpanIzin(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $this->validateCsrf();

        $role = $_SESSION['user']['role'] ?? '';
        $myGuruId = $this->model->getGuruIdByUserId($_SESSION['user']['id']);
        if (!$myGuruId) {
            Response::error('Data guru tidak ditemukan.', 404);
        }
        $guruId = (int) $myGuruId;

        $tipe = (string) $this->getPost('tipe', '');
        $tipeValid = ['sakit', 'izin_resmi', 'izin_pribadi'];
        if (!in_array($tipe, $tipeValid, true)) {
            Response::error('Tipe izin tidak valid.', 422);
        }

        $tanggal = (string) $this->getPost('tanggal', date('Y-m-d'));
        if (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $tanggal)) {
            Response::error('Format tanggal tidak valid.', 422);
        }

        $jadwalId = (int) $this->getPost('jadwal_id', 0);
        $durasi = (int) $this->getPost('durasi_menit', 0);
        if ($jadwalId > 0) {
            $jadwal = $this->model->findByIdWithDetail($jadwalId);
            if (!$jadwal) {
                Response::error('Jadwal tidak ditemukan.', 404);
            }
            if ($role !== 'admin' && (int) $jadwal['guru_id'] !== $guruId) {
                Response::error('Anda hanya dapat mengajukan izin untuk jadwal sendiri.', 403);
            }
            if ($durasi <= 0) {
                $durasi = $this->hitungDurasiMenit(
                    (string) $jadwal['jam_mulai'],
                    (string) $jadwal['jam_selesai'],
                );
            }
        }
        if ($durasi <= 0) {
            Response::error('Durasi (menit) wajib diisi bila tidak memilih jadwal.', 422);
        }

        $izinId = $this->mengajarModel->createIzin([
            'guru_id' => $guruId,
            'jadwal_id' => $jadwalId,
            'tanggal' => $tanggal,
            'tipe' => $tipe,
            'durasi_menit' => $durasi,
            'keterangan' => (string) $this->getPost('keterangan', ''),
        ]);

        Response::success('Izin berhasil dicatat.', ['izin_id' => $izinId]);
    }

    /**
     * Validasi bahwa mapel termasuk mapel yang diajar guru (untuk penggantian).
     * Mengembalikan mapel_id bila cocok, 0 bila tidak.
     */
    private function mapelGuruSama(int $guruId, int $mapelId): int
    {
        $kandidat = $this->mengajarModel->getKandidatPengganti($guruId, 0);
        foreach ($kandidat as $k) {
            if ((int) $k['mapel_id'] === $mapelId) {
                return $mapelId;
            }
        }

        return 0;
    }

    /**
     * Simpan foto kelas dari dataURL base64 (hasil kamera web).
     * Mengembalikan path relatif ('' bila tidak ada foto), atau false bila tidak valid.
     */
    private function simpanFotoBase64(string $dataUrl): string|false
    {
        if ($dataUrl === '') {
            return '';
        }
        if (!preg_match('/^data:image\/(jpeg|png);base64,/', $dataUrl, $m)) {
            return false;
        }
        $bin = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
        if ($bin === false || strlen($bin) > 3 * 1024 * 1024) {
            return false;
        }

        $relDir = 'uploads/mengajar/' . date('Y-m');
        $absDir = PUBLIC_PATH . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
        if (!is_dir($absDir) && !mkdir($absDir, 0755, true)) {
            return false;
        }

        $filename = 'sesi_' . date('Ymd_His') . '_'
            . bin2hex(random_bytes(4)) . '.' . ($m[1] === 'png' ? 'png' : 'jpg');
        if (file_put_contents($absDir . DIRECTORY_SEPARATOR . $filename, $bin) === false) {
            return false;
        }

        return $relDir . '/' . $filename;
    }

    /**
     * Hitung statistik jadwal
     *
     * @param array $jadwalList Data jadwal dari getAllWithDetail
     *
     * @return array ['total_pelajaran' => N, 'jam_per_hari' => [...], 'total_jam', 'kelas_per_hari'
     * => [...], 'total_kelas', 'pelajaran_per_hari' => [...]]
     */
    private function calculateJadwalStatistics(array $jadwalList): array
    {
        $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $statistik = [
            'total_pelajaran' => 0,
            'jam_per_hari' => [],
            'total_jam_minggu' => 0,
            'kelas_per_hari' => [],
            'total_kelas_minggu' => 0,
            'pelajaran_per_hari' => [],
        ];
        // Inisialisasi jam per hari, kelas per hari, dan pelajaran per hari
        foreach ($hariList as $hari) {
            $statistik['jam_per_hari'][$hari] = 0;
            $statistik['kelas_per_hari'][$hari] = 0;
            $statistik['pelajaran_per_hari'][$hari] = 0;
        }

        // Track unique classes per day
        $kelasPerHari = [];
        foreach ($hariList as $hari) {
            $kelasPerHari[$hari] = [];
        }

        // Hitung dari jadwal
        foreach ($jadwalList as $jadwal) {
            $statistik['total_pelajaran']++;
            $hari = $jadwal['hari'];
            $kelasId = $jadwal['kelas_id'];
            // Count pelajaran per hari
            if (isset($statistik['pelajaran_per_hari'][$hari])) {
                $statistik['pelajaran_per_hari'][$hari]++;
            }

            // Track unique classes
            if (isset($kelasPerHari[$hari])) {
                $kelasPerHari[$hari][$kelasId] = true;
            }

            // Hitung jam mengajar
            $mulai = \DateTime::createFromFormat('H:i:s', $jadwal['jam_mulai']);
            $selesai = \DateTime::createFromFormat('H:i:s', $jadwal['jam_selesai']);
            if ($mulai && $selesai) {
                $durasi = $selesai->diff($mulai);
                $jam = $durasi->h + ($durasi->i / 60);
                // konversi ke jam desimal

                if (isset($statistik['jam_per_hari'][$hari])) {
                    $statistik['jam_per_hari'][$hari] += $jam;
                }
                $statistik['total_jam_minggu'] += $jam;
            }
        }

        // Hitung jumlah kelas unik per hari dan total minggu
        $totalKelasUnik = [];
        foreach ($hariList as $hari) {
            $jumlahKelas = count($kelasPerHari[$hari]);
            $statistik['kelas_per_hari'][$hari] = $jumlahKelas;
            // Tambah ke total minggu (unique by id)
            foreach (array_keys($kelasPerHari[$hari]) as $kId) {
                $totalKelasUnik[$kId] = true;
            }
        }
        $statistik['total_kelas_minggu'] = count($totalKelasUnik);
        // Format jam per hari ke 2 desimal
        foreach ($statistik['jam_per_hari'] as &$jam) {
            $jam = round($jam, 2);
        }
        unset($jam);
        $statistik['total_jam_minggu'] = round($statistik['total_jam_minggu'], 2);
        return $statistik;
    }
}
