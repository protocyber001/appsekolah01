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
    private MapelModel $mapelModel;
    private SiswaModel $siswaModel;
    public function __construct()
    {
        $this->model = new JadwalModel();
        $this->kelasModel = new KelasModel();
        $this->guruModel = new GuruModel();
        $this->mapelModel = new MapelModel();
        $this->siswaModel = new SiswaModel();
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
                return;
            }
            $filter['guru_id'] = $guruId;
        } elseif ($role === 'siswa') {
        // Siswa: tampilkan jadwal kelasnya
            $siswaData = $this->siswaModel->getByUserId($_SESSION['user']['id']);
            if (!$siswaData) {
                $_SESSION['flash_error'] = 'Data siswa tidak ditemukan';
                $this->redirect('/dashboard');
                return;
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
                $filter['kelas_id']        = (int) $kelasData['kelas_id'];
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
// Data untuk view
        $kelasList = $this->model->getKelasList();
        $tahunAjaranList = $this->model->getTahunAjaranList();
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $this->view('jadwal/index', [
            'title'           => 'Jadwal Pelajaran',
            'jadwal'          => $jadwalList,
            'kelas'           => $kelasList,
            'tahunAjaran'     => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'filter'          => $filter,
            'lockedFilter'    => $lockedFilter,
            'statistik'       => $statistik,
            'flash'           => $this->getFlash('success') ?? $this->getFlash('error'),
            'breadcrumbs'     => [
                ['label' => 'Jadwal Pelajaran', 'url' => null]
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
            'title'           => 'Tambah Jadwal Pelajaran',
            'kelas'           => $kelasList,
            'guru'            => $guruList,
            'mapel'           => $mapelList,
            'tahunAjaran'     => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'breadcrumbs'     => [
                ['label' => 'Jadwal Pelajaran', 'url' => url('/jadwal')],
                ['label' => 'Tambah Jadwal', 'url' => null]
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
        $kelasId       = (int) $this->getPost('kelas_id', 0);
        $mapelId       = (int) $this->getPost('mapel_id', 0);
        $guruId        = (int) $this->getPost('guru_id', 0);
        $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
        $hari          = trim($this->getPost('hari', ''));
        $jamMulai      = trim($this->getPost('jam_mulai', ''));
        $jamSelesai    = trim($this->getPost('jam_selesai', ''));
        $ruang         = trim($this->getPost('ruang', ''));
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
                return;
            }
            $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
            $this->redirect('/jadwal/tambah');
            return;
        }

        // Cek benturan jadwal kelas
        if ($this->model->cekBenturan($kelasId, $hari, $jamMulai, $jamSelesai, $tahunAjaranId, 0)) {
            if ($this->isAjaxRequest()) {
                Response::json([
                    'success' => false,
                    'message' => 'Kelas sudah memiliki jadwal pada hari dan jam tersebut. ' .
                        . 'Silakan pilih waktu lain.',
                    'errors'  => ['field' => 'jam_mulai', 'type' => 'benturan_kelas']
                ]);
                return;
            }
            $_SESSION['flash_error'] = 'Kelas sudah memiliki jadwal pada hari dan jam tersebut.';
            $this->redirect('/jadwal/tambah');
            return;
        }

        // Cek benturan jadwal guru
        if (
            $this->model->cekBenturanGuru($guruId, $hari, $jamMulai, $jamSelesai, $tahunAjaranId, 0)
        ) {
            if ($this->isAjaxRequest()) {
                Response::json([
                    'success' => false,
                    'message' => 'Guru sudah mengajar kelas lain pada hari dan jam tersebut. ' .
                        . 'Silakan pilih guru atau waktu lain.',
                    'errors'  => ['field' => 'guru_id', 'type' => 'benturan_guru']
                ]);
                return;
            }
            $_SESSION['flash_error'] = 'Guru sudah mengajar kelas lain pada hari dan jam tersebut.';
            $this->redirect('/jadwal/tambah');
            return;
        }

        try {
            $jadwalId = $this->model->create([
                'kelas_id'        => $kelasId,
                'mapel_id'        => $mapelId,
                'guru_id'         => $guruId,
                'tahun_ajaran_id' => $tahunAjaranId,
                'hari'            => $hari,
                'jam_mulai'       => $jamMulai,
                'jam_selesai'     => $jamSelesai,
                'ruang'           => !empty($ruang) ? $ruang : null,
            ]);
// Log jadwal creation
            ActivityLogger::created('jadwal', $jadwalId, [
                'kelas_id'        => $kelasId,
                'mapel_id'        => $mapelId,
                'guru_id'         => $guruId,
                'tahun_ajaran_id' => $tahunAjaranId,
                'hari'            => $hari,
                'jam_mulai'       => $jamMulai,
                'jam_selesai'     => $jamSelesai,
                'ruang'           => $ruang,
            ]);
            if ($this->isAjaxRequest()) {
                Response::success('Jadwal berhasil ditambahkan');
                return;
            }

            $_SESSION['flash_success'] = 'Jadwal berhasil ditambahkan';
            $this->redirect('/jadwal');
        } catch (Exception $e) {
            error_log('Error create jadwal: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal menyimpan jadwal. Silakan coba lagi.');
                return;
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
            return;
        }

        // Data untuk dropdown
        $kelasList = $this->model->getKelasList();
        $guruList = $this->model->getGuruList();
        $mapelList = $this->model->getMapelList();
        $tahunAjaranList = $this->model->getTahunAjaranList();
        $this->view('jadwal/edit', [
            'title'      => 'Edit Jadwal Pelajaran',
            'jadwal'     => $jadwal,
            'kelas'      => $kelasList,
            'guru'       => $guruList,
            'mapel'      => $mapelList,
            'tahunAjaran' => $tahunAjaranList,
            'breadcrumbs' => [
                ['label' => 'Jadwal Pelajaran', 'url' => url('/jadwal')],
                ['label' => 'Edit Jadwal', 'url' => null]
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
                    return;
                }
                $_SESSION['flash_error'] = 'Jadwal tidak ditemukan';
                $this->redirect('/jadwal');
                return;
            }

            // Log semua POST data untuk debugging
            error_log('JadwalController::update - All POST data: ' . json_encode($_POST));
        // Ambil data dari form
            $kelasId       = (int) $this->getPost('kelas_id', 0);
            $mapelId       = (int) $this->getPost('mapel_id', 0);
            $guruId        = (int) $this->getPost('guru_id', 0);
            $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
            $hari          = trim($this->getPost('hari', ''));
            $jamMulai      = trim($this->getPost('jam_mulai', ''));
            $jamSelesai    = trim($this->getPost('jam_selesai', ''));
            $ruang         = trim($this->getPost('ruang', ''));
        // Log untuk debugging
            error_log("JadwalController::update - Data received: " . json_encode([
                'id' => $id,
                'kelas_id' => $kelasId,
                'mapel_id' => $mapelId,
                'guru_id' => $guruId,
                'tahun_ajaran_id' => $tahunAjaranId,
                'hari' => $hari,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'ruang' => $ruang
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
                error_log("JadwalController::update - Validation FAILED with errors: "
                    . json_encode($errors));
                if ($this->isAjaxRequest()) {
                        Response::error('Validasi gagal: ' . implode('; ', $errors), 422, $errors);
                        return;
                }
                $_SESSION['flash_error'] = 'Validasi gagal: ' . implode(', ', $errors);
                $this->redirect("/jadwal/{$id}/edit");
                return;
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
                                        'message' => 'Kelas sudah memiliki jadwal pada hari ' .
                                            . 'dan jam tersebut. Silakan pilih waktu ' .
                                            . 'lain.',
                                        'errors'  => [
                                            'field' => 'jam_mulai',
                                            'type' => 'benturan_kelas',
                                        ]
                            ]);
                        return;
                }
                $_SESSION['flash_error'] = 'Kelas sudah memiliki jadwal pada hari dan jam ' .
                    . 'tersebut.';
                $this->redirect("/jadwal/{$id}/edit");
                return;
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
                                        'message' => 'Guru sudah mengajar kelas lain pada ' .
                                            . 'hari dan jam tersebut. Silakan pilih ' .
                                            . 'guru atau waktu lain.',
                                        'errors'  => [
                                            'field' => 'guru_id',
                                            'type' => 'benturan_guru',
                                        ]
                            ]);
                        return;
                }
                $_SESSION['flash_error'] = 'Guru sudah mengajar kelas lain pada hari dan jam ' .
                    . 'tersebut.';
                $this->redirect("/jadwal/{$id}/edit");
                return;
            }

                    $updateData = [
                        'kelas_id'        => $kelasId,
                        'mapel_id'        => $mapelId,
                        'guru_id'         => $guruId,
                        'tahun_ajaran_id' => $tahunAjaranId,
                        'hari'            => $hari,
                        'jam_mulai'       => $jamMulai,
                        'jam_selesai'     => $jamSelesai,
                        'ruang'           => !empty($ruang) ? $ruang : null,
                    ];
                    $this->model->update($id, $updateData);
        // Log jadwal update
                    $oldJadwal = $this->model->findByIdWithDetail($id);
                    ActivityLogger::updated('jadwal', $id, $oldJadwal ?? [], $updateData);
                    if ($this->isAjaxRequest()) {
                        Response::success('Jadwal berhasil diperbarui');
                        return;
                    }

                    $_SESSION['flash_success'] = 'Jadwal berhasil diperbarui';
                    $this->redirect('/jadwal');
        } catch (Exception $e) {
            error_log('Error update jadwal: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memperbarui jadwal. Silakan coba lagi.');
                return;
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
                return;
            }
            $_SESSION['flash_error'] = 'Jadwal tidak ditemukan';
            $this->redirect('/jadwal');
            return;
        }

        try {
// Soft delete
            $this->model->update($id, [
                'deleted_at' => date('Y-m-d H:i:s'),
                'deleted_by' => $_SESSION['user']['id']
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
                return;
            }

            $_SESSION['flash_success'] = 'Jadwal berhasil dipindah ke gudang';
            $this->redirect('/jadwal');
        } catch (Exception $e) {
            error_log('Error soft delete jadwal: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal memindahkan jadwal ke gudang. Silakan coba lagi.');
                return;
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
                'deleted_by' => null
            ]);
            if ($this->isAjaxRequest()) {
                Response::success('Jadwal berhasil dikembalikan');
                return;
            }

            $_SESSION['flash_success'] = 'Jadwal berhasil dikembalikan';
            $this->redirect('/jadwal');
        } catch (Exception $e) {
            error_log('Error restore jadwal: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal mengembalikan jadwal. Silakan coba lagi.');
                return;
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
                return;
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
                $filter['kelas_id']        = (int) $kelasData['kelas_id'];
                $filter['tahun_ajaran_id'] = (int) (
                    $tahunAjaranAktif['id'] ?? $kelasData['tahun_ajaran_id']
                );
            } else {
    // Tidak ada kelas — kembalikan kosong daripada semua jadwal
                Response::success('Data jadwal berhasil diambil', []);
                return;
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
                return;
            }

            $role = $_SESSION['user']['role'] ?? '';
        // Jika siswa, cek apakah jadwal ini untuk kelas mereka
            if ($role === 'siswa') {
                $siswaData = $this->siswaModel->getByUserId($_SESSION['user']['id']);
                if (!$siswaData) {
                    Response::error('Data siswa tidak ditemukan', 404);
                    return;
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
                        return;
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
                return;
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
                return;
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
                return;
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
                'jam_selesai' => $jamSelesai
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
    ): array
    {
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
                return;
            }

            // Load jadwal asli
            $jadwal = $this->model->findById($jadwalId);
            if (!$jadwal) {
                Response::error('Jadwal tidak ditemukan.', 404);
                return;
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
                    )
                ]);
                return;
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
                    )
                ]);
                return;
            }

            // Create duplikat jadwal dengan kelas yang dipilih
            $newJadwalId = $this->model->create([
                'kelas_id'        => $kelasId,
                'mapel_id'        => $jadwal['mapel_id'],
                'guru_id'         => $jadwal['guru_id'],
                'tahun_ajaran_id' => $jadwal['tahun_ajaran_id'],
                'hari'            => $hari,
                'jam_mulai'       => $jamMulai,
                'jam_selesai'     => $jamSelesai,
                'ruang'           => $jadwal['ruang'] ?? null,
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
        try {
            $hari = trim($this->getPost('hari', ''));
            $jamMulai = trim($this->getPost('jam_mulai', ''));
            $jamSelesai = trim($this->getPost('jam_selesai', ''));
            $kelasId = (int) $this->getPost('kelas_id', 0);
            $excludeId = (int) $this->getPost('exclude_id', 0);
        // Ambil tahun ajaran aktif jika tidak di-pass
            $stmt = $this->pdo->query("SELECT id FROM tahun_ajaran WHERE is_active = 1 LIMIT 1");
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
                'has_conflict' => !empty($benturan)
            ]);
        } catch (Exception $e) {
            error_log('Error check benturan: ' . $e->getMessage());
            Response::error('Gagal memeriksa benturan jadwal.', 500);
        }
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
