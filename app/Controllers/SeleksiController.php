<?php

/**
 * SeleksiController
 * Controller untuk menangani proses seleksi PPDB (Admin)
 *
 * Routes yang ditangani:
 * - GET  /admin/ppdb/seleksi         → daftar periode seleksi
 * - GET  /admin/ppdb/seleksi/create  → form create periode
 * - POST /admin/ppdb/seleksi         → simpan periode baru
 * - GET  /admin/ppdb/seleksi/:id     → detail seleksi
 * - GET  /admin/ppdb/seleksi/:id/edit → form edit
 * - POST /admin/ppdb/seleksi/:id     → update periode
 * - GET  /admin/ppdb/seleksi/:id/calon → daftar calon dengan filter status
 * - POST /admin/ppdb/seleksi/:id/proses → proses seleksi (batch update ranking)
 * - GET  /admin/ppdb/seleksi/:id/hasil  → lihat hasil seleksi
 * - POST /admin/ppdb/seleksi/:id/announce → publish pengumuman
 */

class SeleksiController extends Controller
{
    private SeleksiModel $seleksiModel;
    private CalonSiswaModel $calonModel;
    private HasilSeleksiModel $hasilModel;
    private BerkasModel $berkasModel;
    private PembayaranPendaftaranModel $pembayaranModel;
    private TahunAjaranModel $tahunAjaranModel;

    public function __construct()
    {
        $this->seleksiModel = new SeleksiModel();
        $this->calonModel = new CalonSiswaModel();
        $this->hasilModel = new HasilSeleksiModel();
        $this->berkasModel = new BerkasModel();
        $this->pembayaranModel = new PembayaranPendaftaranModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    /**
     * Daftar periode seleksi PPDB
     * Route: GET /admin/ppdb/seleksi
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');

        // Get tahun ajaran
        $tahunAjaranModel = new TahunAjaranModel();
        $tahunAjaranList = $tahunAjaranModel->getAll();
        $tahunAjaranAktif = $tahunAjaranModel->getAktif();

        // Get filter dari query (support both tahun_ajaran and tahun_ajaran_id)
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', (int) $this->getQuery('tahun_ajaran', $tahunAjaranAktif['id'] ?? 0));

        // Get periode seleksi
        $seleksiList = $tahunAjaranId > 0 ? $this->seleksiModel->getWithCalonCount($tahunAjaranId) : [];

        $this->view('admin/ppdb/seleksi-list', [
            'title' => 'Manajemen PPDB - Periode Seleksi',
            'seleksiList' => $seleksiList,
            'tahunAjaranList' => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'filterTahunAjaranId' => $tahunAjaranId,
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Seleksi', 'url' => null],
            ],
        ]);
    }

    /**
     * Form edit periode seleksi
     * Route: GET /admin/ppdb/seleksi/{id}/edit
     */
    public function edit(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        // Get seleksi
        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            exit('Periode seleksi tidak ditemukan');
        }

        // Get tahun ajaran list
        $tahunAjaranList = $this->tahunAjaranModel->getAll();

        $this->view('admin/ppdb/seleksi-form', [
            'title' => 'Edit Periode Seleksi',
            'seleksi' => $seleksi,
            'tahunAjaranList' => $tahunAjaranList,
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Seleksi', 'url' => url('/admin/ppdb/seleksi')],
                ['label' => 'Edit', 'url' => null],
            ],
        ]);
    }

    /**
     * Form create periode seleksi baru
     * Route: GET /admin/ppdb/seleksi/create
     */
    public function create(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $tahunAjaranModel = new TahunAjaranModel();
        $tahunAjaranList = $tahunAjaranModel->getAll();
        $tahunAjaranAktif = $tahunAjaranModel->getAktif();

        $this->view('admin/ppdb/seleksi-form', [
            'title' => 'Buat Periode Seleksi Baru',
            'seleksi' => null,
            'tahunAjaranList' => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'isEdit' => false,
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Seleksi', 'url' => url('/admin/ppdb/seleksi')],
                ['label' => 'Buat Baru', 'url' => null],
            ],
        ]);
    }

    /**
     * Simpan periode seleksi baru
     * Route: POST /admin/ppdb/seleksi
     */
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        // Get data dari form
        $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
        $nama = trim($this->getPost('nama', ''));
        $tanggalMulai = $this->getPost('tanggal_mulai', '');
        $tanggalSelesai = $this->getPost('tanggal_selesai', '');
        $tanggalPengumuman = $this->getPost('tanggal_pengumuman', '');
        $keterangan = trim($this->getPost('keterangan', ''));

        // Debug logging
        error_log('[SeleksiController::store] Received POST data: tahun_ajaran_id=' . $tahunAjaranId . 
                  ', nama=' . $nama . ', tanggal_mulai=' . $tanggalMulai . 
                  ', tanggal_selesai=' . $tanggalSelesai . ', tanggal_pengumuman=' . $tanggalPengumuman);

        // Validasi
        $errors = [];

        if ($tahunAjaranId <= 0) {
            $errors['tahun_ajaran_id'] = 'Tahun ajaran harus dipilih';
        }

        if (empty($nama) || strlen($nama) < 3) {
            $errors['nama'] = 'Nama periode minimal 3 karakter';
        }

        if (empty($tanggalMulai)) {
            $errors['tanggal_mulai'] = 'Tanggal mulai harus diisi';
        }

        if (empty($tanggalSelesai)) {
            $errors['tanggal_selesai'] = 'Tanggal selesai harus diisi';
        } elseif (strtotime($tanggalSelesai) <= strtotime($tanggalMulai)) {
            $errors['tanggal_selesai'] = 'Tanggal selesai harus setelah tanggal mulai';
        }

        if (empty($tanggalPengumuman)) {
            $errors['tanggal_pengumuman'] = 'Tanggal pengumuman harus diisi';
        } elseif (strtotime($tanggalPengumuman) <= strtotime($tanggalSelesai)) {
            $errors['tanggal_pengumuman'] = 'Tanggal pengumuman harus setelah tanggal selesai';
        }

        if (!empty($errors)) {
            error_log('[SeleksiController::store] Validation errors: ' . json_encode($errors));
            $this->jsonError('Validasi gagal', 422, $errors);
            return;
        }

        // Create seleksi
        try {
            $seleksiId = $this->seleksiModel->create([
                'tahun_ajaran_id' => $tahunAjaranId,
                'nama' => $nama,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'tanggal_pengumuman' => $tanggalPengumuman,
                'keterangan' => $keterangan,
                'status' => 'draft',
                'created_by' => $_SESSION['user']['id'],
            ]);

            activity_log('PPDB Periode Seleksi Buat', 'seleksi_ppdb', $seleksiId, 'create', null, [
                'nama' => $nama,
                'tahun_ajaran_id' => $tahunAjaranId,
            ]);

            $this->jsonSuccess([
                'message' => 'Periode seleksi berhasil dibuat',
                'seleksi_id' => $seleksiId,
                'redirect' => url('/admin/ppdb/seleksi/' . $seleksiId),
            ], 201);
            return;
        } catch (Exception $e) {
            log_error('Seleksi Create Error: ' . $e->getMessage());
            $this->jsonError('Buat periode gagal', 500);
        }
    }

    /**
     * Update periode seleksi
     * Route: PUT /admin/ppdb/seleksi/{id}
     */
    public function update(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        // Get data dari form
        $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
        $nama = trim($this->getPost('nama', ''));
        $tanggalMulai = $this->getPost('tanggal_mulai', '');
        $tanggalSelesai = $this->getPost('tanggal_selesai', '');
        $tanggalPengumuman = $this->getPost('tanggal_pengumuman', '');
        $keterangan = trim($this->getPost('keterangan', ''));

        // Validasi
        $errors = [];

        if ($tahunAjaranId <= 0) {
            $errors['tahun_ajaran_id'] = 'Tahun ajaran harus dipilih';
        }

        if (empty($nama) || strlen($nama) < 3) {
            $errors['nama'] = 'Nama periode minimal 3 karakter';
        }

        if (empty($tanggalMulai)) {
            $errors['tanggal_mulai'] = 'Tanggal mulai harus diisi';
        }

        if (empty($tanggalSelesai)) {
            $errors['tanggal_selesai'] = 'Tanggal selesai harus diisi';
        } elseif (strtotime($tanggalSelesai) <= strtotime($tanggalMulai)) {
            $errors['tanggal_selesai'] = 'Tanggal selesai harus setelah tanggal mulai';
        }

        if (empty($tanggalPengumuman)) {
            $errors['tanggal_pengumuman'] = 'Tanggal pengumuman harus diisi';
        } elseif (strtotime($tanggalPengumuman) <= strtotime($tanggalSelesai)) {
            $errors['tanggal_pengumuman'] = 'Tanggal pengumuman harus setelah tanggal selesai';
        }

        if (!empty($errors)) {
            $this->jsonError('Validasi gagal', 422, $errors);
            return;
        }

        // Update seleksi
        try {
            $this->seleksiModel->update((int)$seleksiId, [
                'tahun_ajaran_id' => $tahunAjaranId,
                'nama' => $nama,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'tanggal_pengumuman' => $tanggalPengumuman,
                'keterangan' => $keterangan,
            ]);

            activity_log('PPDB Periode Seleksi Edit', 'seleksi_ppdb', $seleksiId, 'update', null, [
                'nama' => $nama,
                'tahun_ajaran_id' => $tahunAjaranId,
            ]);

            $this->jsonSuccess([
                'message' => 'Periode seleksi berhasil diupdate',
                'redirect' => url('/admin/ppdb/seleksi/' . $seleksiId),
            ]);
            return;
        } catch (Exception $e) {
            log_error('Seleksi Update Error: ' . $e->getMessage());
            $this->jsonError('Update periode gagal', 500);
        }
    }

    /**
     * Detail periode seleksi
     * Route: GET /admin/ppdb/seleksi/:id
     */
    public function show(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');

        // Get seleksi
        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            exit('Periode seleksi tidak ditemukan');
        }

        // Get tahun ajaran for formatting
        $tahunAjaranModel = new TahunAjaranModel();
        $tahunAjaran = $tahunAjaranModel->findById((int)$seleksi['tahun_ajaran_id']);
        
        // Add formatted tahun_ajaran to seleksi array
        if ($tahunAjaran) {
            $seleksi['tahun_ajaran'] = "{$tahunAjaran['tahun']} - Semester {$tahunAjaran['semester']}";
        } else {
            $seleksi['tahun_ajaran'] = 'N/A';
        }

        // Get statistik calon — filter berdasarkan tanggal periode seleksi
        $tahunAjaranId  = (int) $seleksi['tahun_ajaran_id'];
        $tanggalMulai   = $seleksi['tanggal_mulai']   ?? '';
        $tanggalSelesai = $seleksi['tanggal_selesai'] ?? date('Y-m-d');

        $totalCalon     = $this->calonModel->countBySeleksi($tahunAjaranId, $tanggalMulai, $tanggalSelesai);
        $statistikCalon = $this->calonModel->getStatisticBySeleksi($tahunAjaranId, $tanggalMulai, $tanggalSelesai);

        // Get statistik hasil seleksi
        $statistikHasil = $this->hasilModel->countByStatus($seleksiId);

        // Get statistik pembayaran
        $statistikPembayaran = $this->pembayaranModel->countByStatus($seleksiId);

        // Combine all statistics for view
        $statistik = [
            'total_calon' => $totalCalon,
            'diterima' => $statistikHasil['diterima'] ?? 0,
            'ditolak' => $statistikHasil['ditolak'] ?? 0,
            'cadangan' => $statistikHasil['cadangan'] ?? 0,
        ];

        $this->view('admin/ppdb/seleksi-detail', [
            'title' => 'Detail Periode Seleksi',
            'seleksi' => $seleksi,
            'statistik' => $statistik,
            'statistikCalon' => $statistikCalon,
            'statistikHasil' => $statistikHasil,
            'statistikPembayaran' => $statistikPembayaran,
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Seleksi', 'url' => url('/admin/ppdb/seleksi')],
                ['label' => 'Detail', 'url' => null],
            ],
        ]);
    }

    /**
     * Daftar calon siswa untuk seleksi
     * Route: GET /admin/ppdb/seleksi/:id/calon
     */
    public function showCalon(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');

        // Get seleksi
        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            exit('Periode seleksi tidak ditemukan');
        }

        $tahunAjaranId  = $seleksi['tahun_ajaran_id'];
        $tanggalMulai   = $seleksi['tanggal_mulai']   ?? '';
        $tanggalSelesai = $seleksi['tanggal_selesai'] ?? date('Y-m-d');

        // Get filter
        $statusFilter = trim($this->getQuery('status', ''));
        $search       = trim($this->getQuery('cari', ''));
        $page         = max(1, (int) $this->getQuery('page', 1));
        $perPage      = 50;

        // Get daftar calon — difilter berdasarkan tanggal periode seleksi
        if ($search !== '') {
            $allMatched = $this->calonModel->searchBySeleksi(
                $tahunAjaranId, $tanggalMulai, $tanggalSelesai, $search, 1, 9999
            );
            $totalCalon    = count($allMatched);
            $offset        = ($page - 1) * $perPage;
            $calonListData = array_slice($allMatched, $offset, $perPage);
            $totalPage     = (int) ceil($totalCalon / $perPage) ?: 1;
        } else {
            $paginatedResult = $this->calonModel->getAllBySeleksi(
                $tahunAjaranId, $tanggalMulai, $tanggalSelesai, $statusFilter, $page, $perPage
            );
            $calonListData = $paginatedResult['data']      ?? [];
            $totalCalon    = $paginatedResult['total']     ?? 0;
            $totalPage     = $paginatedResult['last_page'] ?? (int) ceil($totalCalon / $perPage) ?: 1;
        }

        // Enrich dengan data berkas & hasil seleksi
        foreach ($calonListData as &$calon) {
            if (!is_array($calon)) { continue; }
            if (!empty($calon['id'])) {
                $calon['berkas_count']  = count($this->berkasModel->getByCalonId($calon['id']));
                $calon['hasil_seleksi'] = $this->hasilModel->getByCalon($calon['id'], $seleksiId);
            } else {
                $calon['berkas_count']  = 0;
                $calon['hasil_seleksi'] = null;
            }
        }
        unset($calon);

        // Get tahun ajaran data
        $tahunAjaran = $this->tahunAjaranModel->findById($seleksi['tahun_ajaran_id'] ?? 0) ?? ['nama' => 'N/A'];

        // Build pagination links
        $baseUrl   = url('/admin/ppdb/seleksi/' . $seleksiId . '/calon');
        $queryBase = http_build_query(array_filter(['status' => $statusFilter, 'cari' => $search]));
        $buildUrl  = fn(int $p) => $baseUrl . '?page=' . $p . ($queryBase ? '&' . $queryBase : '');

        $pagination = [];
        $pagination[] = ['label' => '&laquo;', 'url' => $page > 1 ? $buildUrl($page - 1) : null, 'active' => false];
        for ($i = max(1, $page - 2); $i <= min($totalPage, $page + 2); $i++) {
            $pagination[] = ['label' => (string)$i, 'url' => $buildUrl($i), 'active' => $i === $page];
        }
        $pagination[] = ['label' => '&raquo;', 'url' => $page < $totalPage ? $buildUrl($page + 1) : null, 'active' => false];

        $this->view('admin/ppdb/seleksi-calon', [
            'title'              => 'Daftar Calon Siswa',
            'seleksi'            => $seleksi,
            'tahunAjaran'        => $tahunAjaran,
            'calonList'          => $calonListData,
            'totalCalon'         => $totalCalon,
            'page'               => $page,
            'perPage'            => $perPage,
            'totalPage'          => $totalPage,
            'pagination'         => $pagination,
            'statusFilter'       => $statusFilter,
            'searchQuery'        => $search,
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Seleksi', 'url' => url('/admin/ppdb/seleksi')],
                ['label' => 'Daftar Calon', 'url' => null],
            ],
        ]);
    }

    /**
     * Form proses seleksi (batch update ranking)
     * Route: GET /admin/ppdb/seleksi/:id/proses
     */
    public function showProcessForm(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');

        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            exit('Periode seleksi tidak ditemukan');
        }

        $this->view('admin/ppdb/seleksi-proses', [
            'title' => 'Proses Seleksi',
            'seleksi' => $seleksi,
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Seleksi', 'url' => url('/admin/ppdb/seleksi')],
                ['label' => 'Proses Seleksi', 'url' => null],
            ],
        ]);
    }

    /**
     * Jalankan proses seleksi batch
     * Route: POST /admin/ppdb/seleksi/:id/proses
     */
    public function processSeleksi(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');
        $this->validateCsrf();

        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            $this->jsonError('Periode seleksi tidak ditemukan', 404);
            return;
        }

        // Get parameter
        $tipeSort = (int) $this->getPost('tipe_sort', 1);
        $maxDiterima = (int) $this->getPost('max_diterima', 0);

        if ($tipeSort < 1 || $tipeSort > 3) {
            $tipeSort = 1;
        }

        // Jalankan batch update
        try {
            $success = $this->hasilModel->batchUpdateRanking($seleksiId, $tipeSort, $maxDiterima);

            if (!$success) {
                $this->jsonError('Proses seleksi gagal', 500);
                return;
            }

            // Update status periode
            $this->seleksiModel->updateStatus($seleksiId, 'selesai');

            activity_log('PPDB Proses Seleksi', 'seleksi_ppdb', $seleksiId, 'process', null, [
                'tipe_sort' => $tipeSort,
                'max_diterima' => $maxDiterima,
            ]);

            $this->jsonSuccess([
                'message' => 'Proses seleksi berhasil',
                'redirect' => url('/admin/ppdb/seleksi/' . $seleksiId),
            ]);
            return;
        } catch (Exception $e) {
            log_error('Proses Seleksi Error: ' . $e->getMessage());
            $this->jsonError('Proses seleksi error', 500);
        }
    }

    /**
     * Lihat hasil seleksi / ranking
     * Route: GET /admin/ppdb/seleksi/:id/hasil
     */
    public function showHasil(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');

        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            exit('Periode seleksi tidak ditemukan');
        }

        // Get filter
        $statusFilter = trim($this->getQuery('status', ''));
        $page = (int) $this->getQuery('page', 1);
        $perPage = 20;

        // Get hasil seleksi
        $hasilList = $this->hasilModel->getDetailBySeleksi($seleksiId, $statusFilter, $page, $perPage);

        // Get statistik
        $statistikHasil = $this->hasilModel->countByStatus($seleksiId);

        // Get tahun ajaran untuk display
        $tahunAjaran = $this->tahunAjaranModel->findById($seleksi['tahun_ajaran_id'] ?? 0) ?? ['nama' => 'N/A'];

        $this->view('admin/ppdb/seleksi-hasil', [
            'title' => 'Hasil Seleksi & Ranking',
            'seleksi' => $seleksi,
            'tahun_ajaran' => $tahunAjaran,
            'hasilList' => $hasilList,
            'statistikHasil' => $statistikHasil,
            'statusFilter' => $statusFilter,
            'page' => $page,
            'perPage' => $perPage,
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Seleksi', 'url' => url('/admin/ppdb/seleksi')],
                ['label' => 'Hasil Seleksi', 'url' => null],
            ],
        ]);
    }

    /**
     * Publish/announce pengumuman hasil seleksi
     * Route: POST /admin/ppdb/seleksi/:id/announce
     */
    public function announce(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            $this->jsonError('Periode seleksi tidak ditemukan', 404);
            return;
        }

        try {
            // Aktifkan periode jika masih draft
            if ($seleksi['status'] === 'draft') {
                $this->seleksiModel->updateStatus($seleksiId, 'aktif');
            }

            activity_log('PPDB Pengumuman Diumumkan', 'seleksi_ppdb', $seleksiId, 'announce');

            $this->jsonSuccess([
                'message' => 'Pengumuman berhasil dipublikasikan',
                'redirect' => url('/ppdb/pengumuman'),
            ]);
            return;
        } catch (Exception $e) {
            log_error('Announce Error: ' . $e->getMessage());
            $this->jsonError('Pengumuman gagal', 500);
        }
    }
}
