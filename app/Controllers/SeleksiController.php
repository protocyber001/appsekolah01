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
    private PengaturanModel $pengaturanModel;
    private KelasModel $kelasModel;

    public function __construct()
    {
        $this->seleksiModel = new SeleksiModel();
        $this->calonModel = new CalonSiswaModel();
        $this->hasilModel = new HasilSeleksiModel();
        $this->berkasModel = new BerkasModel();
        $this->pembayaranModel = new PembayaranPendaftaranModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
        $this->pengaturanModel = new PengaturanModel();
        $this->kelasModel = new KelasModel();
    }

    private function getPreferenceKeys(int $seleksiId): array
    {
        return [
            'max_lolos' => 'ppdb_seleksi_' . $seleksiId . '_max_lolos',
            'prestasi_auto_top' => 'ppdb_seleksi_' . $seleksiId . '_prestasi_auto_top',
        ];
    }

    private function getSelectionPreference(int $seleksiId): array
    {
        $keys = $this->getPreferenceKeys($seleksiId);

        return [
            'max_lolos' => max(0, (int)$this->pengaturanModel->getValue($keys['max_lolos'], '0')),
            'prestasi_auto_top' => max(
                0,
                (int)$this->pengaturanModel->getValue($keys['prestasi_auto_top'], '20')
            ),
        ];
    }

    private function isPpdbReadOnlyNow(): bool
    {
        $seleksi = $this->seleksiModel->getCurrentOrLatest();
        if (!$seleksi) {
            return false;
        }

        $tanggalPengumuman = trim((string)($seleksi['tanggal_pengumuman'] ?? ''));
        if ($tanggalPengumuman === '') {
            return false;
        }

        $pengumumanTs = strtotime($tanggalPengumuman);
        if ($pengumumanTs === false) {
            return false;
        }

        $freezeAt = strtotime(date('Y-m-d 00:00:00', $pengumumanTs));
        if ($freezeAt === false) {
            return false;
        }

        return time() >= $freezeAt;
    }

    private function enforcePpdbWritable(bool $jsonResponse = false): bool
    {
        if (!$this->isPpdbReadOnlyNow()) {
            return true;
        }

        $message = 'Modul PPDB sedang read-only sejak tanggal pengumuman (00:00). '
            . 'Semua proses perubahan data dikunci.';

        if ($jsonResponse) {
            $this->jsonError($message, 423);
            return false;
        }

        $this->setFlash('error', $message);
        $this->redirect('/admin/ppdb/seleksi');
        return false;
    }

    private function normalizePercentage(mixed $value, int $default): int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $number = (int) $value;
        if ($number < 1) {
            return 1;
        }

        if ($number > 100) {
            return 100;
        }

        return $number;
    }

    private function normalizeRadiusKm(mixed $value, float $default): float
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $number = (float) $value;
        if ($number <= 0) {
            return $default;
        }

        if ($number > 200) {
            return 200.0;
        }

        return round($number, 2);
    }

    private function resolveDefaultPersentaseKebutuhan(string $nama): int
    {
        $normalized = strtolower(trim($nama));

        if (str_contains($normalized, 'prestasi')) {
            return 35;
        }

        if (str_contains($normalized, 'mandiri')) {
            return 40;
        }

        if (str_contains($normalized, 'afirmasi')) {
            return 25;
        }

        return 100;
    }

    private function isTahapAfirmasi(string $nama): bool
    {
        return str_contains(strtolower(trim($nama)), 'afirmasi');
    }

    /**
     * Daftar periode seleksi PPDB
     * Route: GET /admin/ppdb/seleksi
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');

        // Tampilkan semua periode seleksi lintas tahun ajaran.
        $seleksiList = $this->seleksiModel->getAllWithCalonCount();

        $this->view('admin/ppdb/seleksi-list', [
            'title' => 'Manajemen PPDB - Periode Seleksi',
            'seleksiList' => $seleksiList,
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

        $this->view('admin/ppdb/seleksi-form', [
            'title' => 'Buat Periode Seleksi Baru',
            'seleksi' => null,
            'tahunAjaranList' => $tahunAjaranList,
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

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        // Get data dari form
        $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
        $nama = trim($this->getPost('nama', ''));
        $tanggalMulai = $this->getPost('tanggal_mulai', '');
        $tanggalSelesai = $this->getPost('tanggal_selesai', '');
        $tanggalPengumuman = $this->getPost('tanggal_pengumuman', '');
        $keterangan = trim($this->getPost('keterangan', ''));
        $persentaseKebutuhan = $this->normalizePercentage(
            $this->getPost('persentase_kebutuhan', ''),
            $this->resolveDefaultPersentaseKebutuhan($nama)
        );
        $persentaseDomisili = $this->normalizePercentage(
            $this->getPost('persentase_domisili', ''),
            90
        );
        $radiusDomisiliKm = $this->normalizeRadiusKm(
            $this->getPost('radius_domisili_km', ''),
            15.0
        );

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
                'persentase_kebutuhan' => $persentaseKebutuhan,
                'persentase_domisili' => $persentaseDomisili,
                'radius_domisili_km' => $radiusDomisiliKm,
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

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        // Get data dari form
        $tahunAjaranId = (int) $this->getPost('tahun_ajaran_id', 0);
        $nama = trim($this->getPost('nama', ''));
        $tanggalMulai = $this->getPost('tanggal_mulai', '');
        $tanggalSelesai = $this->getPost('tanggal_selesai', '');
        $tanggalPengumuman = $this->getPost('tanggal_pengumuman', '');
        $keterangan = trim($this->getPost('keterangan', ''));
        $persentaseKebutuhan = $this->normalizePercentage(
            $this->getPost('persentase_kebutuhan', ''),
            $this->resolveDefaultPersentaseKebutuhan($nama)
        );
        $persentaseDomisili = $this->normalizePercentage(
            $this->getPost('persentase_domisili', ''),
            90
        );
        $radiusDomisiliKm = $this->normalizeRadiusKm(
            $this->getPost('radius_domisili_km', ''),
            15.0
        );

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
                'persentase_kebutuhan' => $persentaseKebutuhan,
                'persentase_domisili' => $persentaseDomisili,
                'radius_domisili_km' => $radiusDomisiliKm,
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
            $seleksi['tahun_ajaran'] = $tahunAjaran['tahun'] . ' - Semester '
                . $tahunAjaran['semester'];
        } else {
            $seleksi['tahun_ajaran'] = 'N/A';
        }

        // Get statistik calon — filter berdasarkan tanggal periode seleksi
        $tahunAjaranId  = (int) $seleksi['tahun_ajaran_id'];
        $tanggalMulai   = $seleksi['tanggal_mulai'] ?? '';
        $tanggalSelesai = $seleksi['tanggal_selesai'] ?? date('Y-m-d');

        $totalCalon = $this->calonModel->countBySeleksi(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );
        $statistikCalon = $this->calonModel->getStatisticBySeleksi(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );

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

        $kelasSepuluhList = $this->kelasModel->getKelasSederajat('10');
        $totalKapasitasKelasSepuluh = 0;
        foreach ($kelasSepuluhList as $kelasSepuluh) {
            $totalKapasitasKelasSepuluh += (int)($kelasSepuluh['kapasitas'] ?? 0);
        }

        $preference = $this->getSelectionPreference($seleksiId);
        $persentaseKebutuhan = max(0, min(100, (int)($seleksi['persentase_kebutuhan'] ?? 100)));
        $defaultMaxLolosByKebutuhan = (int) floor(
            ($totalKapasitasKelasSepuluh * $persentaseKebutuhan) / 100
        );
        if (
            $defaultMaxLolosByKebutuhan < 1
            && $totalKapasitasKelasSepuluh > 0
            && $persentaseKebutuhan > 0
        ) {
            $defaultMaxLolosByKebutuhan = 1;
        }

        $prefilledMaxLolos = $defaultMaxLolosByKebutuhan;

        $this->view('admin/ppdb/seleksi-detail', [
            'title' => 'Detail Periode Seleksi',
            'seleksi' => $seleksi,
            'statistik' => $statistik,
            'statistikCalon' => $statistikCalon,
            'statistikHasil' => $statistikHasil,
            'statistikPembayaran' => $statistikPembayaran,
            'preference' => $preference,
            'prefilledMaxLolos' => $prefilledMaxLolos,
            'persentaseKebutuhan' => $persentaseKebutuhan,
            'kelasSepuluhList' => $kelasSepuluhList,
            'totalKapasitasKelasSepuluh' => $totalKapasitasKelasSepuluh,
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Seleksi', 'url' => url('/admin/ppdb/seleksi')],
                ['label' => 'Detail', 'url' => null],
            ],
        ]);
    }

    public function savePreference(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            $this->jsonError('Periode seleksi tidak ditemukan', 404);
            return;
        }

        $maxLolos = max(0, (int)$this->getPost('max_lolos', 0));
        $prestasiAutoTop = max(0, (int)$this->getPost('prestasi_auto_top', 20));

        $keys = $this->getPreferenceKeys($seleksiId);
        $ok1 = $this->pengaturanModel->setValue($keys['max_lolos'], (string)$maxLolos);
        $ok2 = $this->pengaturanModel->setValue(
            $keys['prestasi_auto_top'],
            (string)$prestasiAutoTop
        );

        if (!$ok1 || !$ok2) {
            $this->jsonError('Gagal menyimpan preferensi seleksi', 500);
            return;
        }

        activity_log('PPDB Simpan Preferensi Seleksi', 'seleksi_ppdb', $seleksiId, null, null, [
            'max_lolos' => $maxLolos,
            'prestasi_auto_top' => $prestasiAutoTop,
        ]);

        $this->jsonSuccess([
            'message' => 'Preferensi seleksi berhasil disimpan',
            'max_lolos' => $maxLolos,
            'prestasi_auto_top' => $prestasiAutoTop,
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
        $tanggalMulai   = $seleksi['tanggal_mulai'] ?? '';
        $tanggalSelesai = $seleksi['tanggal_selesai'] ?? date('Y-m-d');

        // Get filter
        $statusFilter = trim($this->getQuery('status', ''));
        $search       = trim($this->getQuery('cari', ''));
        $page         = max(1, (int) $this->getQuery('page', 1));
        $perPage      = 50;

        // Get daftar calon — difilter berdasarkan tanggal periode seleksi
        if ($search !== '') {
            $allMatched = $this->calonModel->searchBySeleksi(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai,
                $search,
                1,
                9999
            );
            $totalCalon    = count($allMatched);
            $offset        = ($page - 1) * $perPage;
            $calonListData = array_slice($allMatched, $offset, $perPage);
            $totalPage     = (int) ceil($totalCalon / $perPage) ?: 1;
        } else {
            $paginatedResult = $this->calonModel->getAllBySeleksi(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai,
                $statusFilter,
                $page,
                $perPage
            );
            $calonListData = $paginatedResult['data'] ?? [];
            $totalCalon = $paginatedResult['total'] ?? 0;
            $totalPage = $paginatedResult['last_page']
                ?? ((int) ceil($totalCalon / $perPage) ?: 1);
        }

        // Enrich dengan data berkas & hasil seleksi
        foreach ($calonListData as &$calon) {
            if (!is_array($calon)) {
                continue;
            }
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
        $tahunAjaran = $this->tahunAjaranModel->findById($seleksi['tahun_ajaran_id'] ?? 0)
            ?? ['nama' => 'N/A'];

        // Build pagination links
        $baseUrl   = url('/admin/ppdb/seleksi/' . $seleksiId . '/calon');
        $queryBase = http_build_query(array_filter(['status' => $statusFilter, 'cari' => $search]));
        $buildUrl  = fn(int $p) => $baseUrl . '?page=' . $p . ($queryBase ? '&' . $queryBase : '');

        $pagination = [];
        $pagination[] = [
            'label' => '&laquo;',
            'url' => $page > 1 ? $buildUrl($page - 1) : null,
            'active' => false,
        ];
        for ($i = max(1, $page - 2); $i <= min($totalPage, $page + 2); $i++) {
            $pagination[] = [
                'label' => (string)$i,
                'url' => $buildUrl($i),
                'active' => $i === $page,
            ];
        }
        $pagination[] = [
            'label' => '&raquo;',
            'url' => $page < $totalPage ? $buildUrl($page + 1) : null,
            'active' => false,
        ];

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

        $tahunAjaranId = (int)($seleksi['tahun_ajaran_id'] ?? 0);
        $tanggalMulai = (string)($seleksi['tanggal_mulai'] ?? '');
        $tanggalSelesai = (string)($seleksi['tanggal_selesai'] ?? date('Y-m-d'));
        $totalCalonCount = $this->calonModel->countBySeleksi(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );
        $statistikCalon = $this->calonModel->getStatisticBySeleksi(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );
        $calonLengkapCount = (int)($statistikCalon['lengkap'] ?? 0);
        $calonDenganNilaiCount = (int)($statistikCalon['sudah_nilai'] ?? 0);
        $preference = $this->getSelectionPreference($seleksiId);

        $this->view('admin/ppdb/seleksi-proses', [
            'title' => 'Proses Seleksi',
            'seleksi' => $seleksi,
            'totalCalonCount' => $totalCalonCount,
            'calonLengkapCount' => $calonLengkapCount,
            'calonDenganNilaiCount' => $calonDenganNilaiCount,
            'defaultMaxDiterima' => (int)($preference['max_lolos'] ?? 0),
            'prestasiAutoTop' => (int)($preference['prestasi_auto_top'] ?? 20),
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

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            $this->jsonError('Periode seleksi tidak ditemukan', 404);
            return;
        }

        // Get parameter
        $tipeSort = (int)($this->getPost('tipe_sort', $this->getPost('tipeSort', 1)));
        $maxDiterima = (int)($this->getPost('max_diterima', $this->getPost('maxDiterima', 0)));
        $maxCadangan = (int)($this->getPost('max_cadangan', $this->getPost('maxCadangan', 0)));

        if ($tipeSort < 1 || $tipeSort > 3) {
            $tipeSort = 1;
        }

        $tahunAjaranId = (int)($seleksi['tahun_ajaran_id'] ?? 0);
        $tanggalMulai = (string)($seleksi['tanggal_mulai'] ?? '');
        $tanggalSelesai = (string)($seleksi['tanggal_selesai'] ?? date('Y-m-d'));
        $totalCalon = $this->calonModel->countBySeleksi(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );
        $preference = $this->getSelectionPreference($seleksiId);

        if ($maxDiterima <= 0 && (int)$preference['max_lolos'] > 0) {
            $maxDiterima = (int)$preference['max_lolos'];
        }

        if ($maxDiterima <= 0) {
            $persentaseKebutuhan = (int)($seleksi['persentase_kebutuhan'] ?? 100);
            $maxDiterima = (int) floor(
                ($totalCalon * max(1, min(100, $persentaseKebutuhan))) / 100
            );
            if ($maxDiterima < 1 && $totalCalon > 0) {
                $maxDiterima = 1;
            }
        }

        if ($maxDiterima > $totalCalon) {
            $maxDiterima = $totalCalon;
        }

        if ($maxCadangan < 0) {
            $maxCadangan = 0;
        }

        if ($maxCadangan > ($totalCalon - $maxDiterima)) {
            $maxCadangan = max(0, $totalCalon - $maxDiterima);
        }

        $applyDomisili = !$this->isTahapAfirmasi((string)($seleksi['nama'] ?? ''));

        // Jalankan batch update
        try {
            $result = $this->hasilModel->batchUpdateRanking(
                $seleksiId,
                $tipeSort,
                $maxDiterima,
                $maxCadangan,
                [
                    'apply_domisili' => $applyDomisili,
                    'persentase_domisili' => (int)($seleksi['persentase_domisili'] ?? 90),
                    'radius_domisili_km' => (float)($seleksi['radius_domisili_km'] ?? 15),
                    'prestasi_auto_lolos_top' => (int)($preference['prestasi_auto_top'] ?? 20),
                ]
            );

            if ($result === false) {
                $this->jsonError('Proses seleksi gagal', 500);
                return;
            }

            // Update status periode
            $this->seleksiModel->updateStatus($seleksiId, 'selesai');

            activity_log('PPDB Proses Seleksi', 'seleksi_ppdb', $seleksiId, 'process', null, [
                'tipe_sort' => $tipeSort,
                'max_diterima' => $maxDiterima,
                'max_cadangan' => $maxCadangan,
                'apply_domisili' => $applyDomisili,
                'persentase_domisili' => (int)($seleksi['persentase_domisili'] ?? 90),
                'radius_domisili_km' => (float)($seleksi['radius_domisili_km'] ?? 15),
                'preferensi_max_lolos' => (int)($preference['max_lolos'] ?? 0),
                'preferensi_prestasi_auto_top' => (int)($preference['prestasi_auto_top'] ?? 20),
            ]);

            $this->jsonSuccess([
                'message' => 'Proses seleksi berhasil',
                'redirect' => url('/admin/ppdb/seleksi/' . $seleksiId),
                'diterima' => (int)($result['diterima'] ?? 0),
                'cadangan' => (int)($result['cadangan'] ?? 0),
                'ditolak' => (int)($result['ditolak'] ?? 0),
                'total' => (int)($result['total'] ?? 0),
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
        $preference = $this->getSelectionPreference($seleksiId);
        $displayLimit = max(0, (int)($preference['max_lolos'] ?? 0));
        $statusFiltersAllowed = ['', 'diterima', 'cadangan', 'ditolak'];
        if (!in_array($statusFilter, $statusFiltersAllowed, true)) {
            $statusFilter = '';
        }

        $useDisplayLimit = $displayLimit > 0 && $statusFilter === '';
        $page = $useDisplayLimit ? 1 : max(1, (int)$this->getQuery('page', 1));
        $perPage = $useDisplayLimit ? $displayLimit : 20;

        // Get hasil seleksi
        $hasilList = $this->hasilModel->getDetailBySeleksi(
            $seleksiId,
            $statusFilter,
            $page,
            $perPage
        );

        // Get statistik
        $statistikHasil = $this->hasilModel->countByStatus($seleksiId);

        $totalFiltered = match ($statusFilter) {
            'diterima' => (int)($statistikHasil['diterima'] ?? 0),
            'cadangan' => (int)($statistikHasil['cadangan'] ?? 0),
            'ditolak' => (int)($statistikHasil['ditolak'] ?? 0),
            default => (int)($statistikHasil['total'] ?? 0),
        };
        $totalPage = max(1, (int)ceil($totalFiltered / max(1, $perPage)));
        if ($page > $totalPage) {
            $page = $totalPage;
        }

        if (!$useDisplayLimit) {
            $hasilList = $this->hasilModel->getDetailBySeleksi(
                $seleksiId,
                $statusFilter,
                $page,
                $perPage
            );
        }

        $baseUrl = url('/admin/ppdb/seleksi/' . $seleksiId . '/hasil');
        $queryBase = http_build_query(
            array_filter(['status' => $statusFilter], static fn($v) => $v !== '')
        );
        $buildUrl = fn(int $p): string => $baseUrl . '?page=' . $p
            . ($queryBase !== '' ? '&' . $queryBase : '');

        $pagination = [];
        if (!$useDisplayLimit && $totalPage > 1) {
            $pagination[] = [
                'label' => '&laquo;',
                'url' => $page > 1 ? $buildUrl($page - 1) : null,
                'active' => false,
            ];
            for ($i = max(1, $page - 2); $i <= min($totalPage, $page + 2); $i++) {
                $pagination[] = [
                    'label' => (string)$i,
                    'url' => $buildUrl($i),
                    'active' => $i === $page,
                ];
            }
            $pagination[] = [
                'label' => '&raquo;',
                'url' => $page < $totalPage ? $buildUrl($page + 1) : null,
                'active' => false,
            ];
        }

        $offerTargetSeleksiList = [];
        $offerTargetByHasilId = [];
        if ($statusFilter === 'cadangan') {
            $allSeleksi = $this->seleksiModel->getAll([], 'tanggal_mulai DESC');
            $namaSeleksiById = [];
            foreach ($allSeleksi as $item) {
                $id = (int)($item['id'] ?? 0);
                if ($id > 0) {
                    $namaSeleksiById[$id] = (string)($item['nama'] ?? ('Periode #' . $id));
                }
                if ($id <= 0 || $id === $seleksiId) {
                    continue;
                }
                $offerTargetSeleksiList[] = $item;
            }

            $hasilIds = array_values(array_filter(array_map(
                static fn(array $row): int => (int)($row['id'] ?? 0),
                $hasilList
            ), static fn(int $id): bool => $id > 0));

            if (!empty($hasilIds)) {
                $offerTargetIdsByHasilId = $this->pengaturanModel
                    ->getOfferTargetIdsBySourceHasilIds($seleksiId, $hasilIds);
                foreach ($offerTargetIdsByHasilId as $hasilId => $targetIds) {
                    $names = [];
                    foreach ($targetIds as $targetId) {
                        $targetId = (int)$targetId;
                        if (isset($namaSeleksiById[$targetId])) {
                            $names[] = $namaSeleksiById[$targetId];
                        }
                    }

                    if (!empty($names)) {
                        $offerTargetByHasilId[(int)$hasilId] = implode(
                            ', ',
                            array_values(array_unique($names))
                        );
                    }
                }
            }
        }

        // Get tahun ajaran untuk display
        $tahunAjaran = $this->tahunAjaranModel->findById($seleksi['tahun_ajaran_id'] ?? 0)
            ?? ['nama' => 'N/A'];

        $this->view('admin/ppdb/seleksi-hasil', [
            'title' => 'Hasil Seleksi & Ranking',
            'seleksi' => $seleksi,
            'tahun_ajaran' => $tahunAjaran,
            'hasilList' => $hasilList,
            'statistikHasil' => $statistikHasil,
            'displayLimit' => $displayLimit,
            'statusFilter' => $statusFilter,
            'page' => $page,
            'perPage' => $perPage,
            'totalFiltered' => $totalFiltered,
            'totalPage' => $totalPage,
            'pagination' => $pagination,
            'offerTargetSeleksiList' => $offerTargetSeleksiList,
            'offerTargetByHasilId' => $offerTargetByHasilId,
            'breadcrumbs' => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Seleksi', 'url' => url('/admin/ppdb/seleksi')],
                ['label' => 'Hasil Seleksi', 'url' => null],
            ],
        ]);
    }

    public function offerCadangan(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');
        $this->validateCsrf();

        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            $this->jsonError('Periode seleksi tidak ditemukan', 404);
            return;
        }

        $targetSeleksiId = (int)$this->getPost('target_seleksi_id', 0);
        if ($targetSeleksiId <= 0 || $targetSeleksiId === $seleksiId) {
            $this->jsonError('Periode tujuan penawaran tidak valid', 422);
            return;
        }

        $targetSeleksi = $this->seleksiModel->findById($targetSeleksiId);
        if (!$targetSeleksi) {
            $this->jsonError('Periode tujuan penawaran tidak ditemukan', 404);
            return;
        }

        $rawIds = $_POST['hasil_ids'] ?? [];
        if (!is_array($rawIds)) {
            $rawIds = [$rawIds];
        }

        $resultIds = array_values(array_unique(array_map('intval', $rawIds)));
        $resultIds = array_values(array_filter($resultIds, static fn(int $id): bool => $id > 0));
        if (empty($resultIds)) {
            $this->jsonError('Pilih minimal satu pendaftar cadangan', 422);
            return;
        }

        if (count($resultIds) > 10) {
            $this->jsonError('Maksimal 10 nama per eksekusi', 422);
            return;
        }

        $candidates = $this->hasilModel->getCadanganByResultIds($seleksiId, $resultIds);
        if (empty($candidates)) {
            $this->jsonError('Data cadangan yang dipilih tidak ditemukan', 404);
            return;
        }

        $sentCount = 0;
        foreach ($candidates as $candidate) {
            $email = trim((string)($candidate['email'] ?? ''));
            if ($email === '') {
                continue;
            }

            $token = bin2hex(random_bytes(32));
            $payload = [
                'source_seleksi_id' => $seleksiId,
                'target_seleksi_id' => $targetSeleksiId,
                'source_hasil_id' => (int)($candidate['id'] ?? 0),
                'calon_id' => (int)($candidate['calon_id'] ?? 0),
                'email' => $email,
                'nama' => (string)($candidate['nama_lengkap'] ?? ''),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
                'used_at' => null,
            ];

            $settingKey = 'ppdb_offer_token_' . $token;
            $this->pengaturanModel->setValue($settingKey, (string)json_encode($payload));

            $offerLink = url('/ppdb/offer/' . $token);
            $subject = 'Penawaran Seleksi PPDB - '
                . (string)($targetSeleksi['nama'] ?? 'Periode Lanjutan');
            $targetNama = htmlspecialchars(
                (string)($targetSeleksi['nama'] ?? '-'),
                ENT_QUOTES,
                'UTF-8'
            );
            $body = '<p>Halo '
                . htmlspecialchars(
                    (string)($candidate['nama_lengkap'] ?? 'Calon Siswa'),
                    ENT_QUOTES,
                    'UTF-8'
                )
                . ',</p>'
                . '<p>Anda mendapatkan penawaran untuk melanjutkan ke seleksi '
                . '<strong>' . $targetNama . '</strong>.</p>'
                . '<p>Klik link berikut untuk konfirmasi:</p>'
                . '<p><a href="' . htmlspecialchars($offerLink, ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($offerLink, ENT_QUOTES, 'UTF-8') . '</a></p>'
                . '<p>Link berlaku hingga '
                . htmlspecialchars((string)$payload['expires_at'], ENT_QUOTES, 'UTF-8')
                . '.</p>';

            if (EmailHelper::send($email, $subject, $body)) {
                $sentCount++;
            }
        }

        activity_log('PPDB Penawaran Cadangan', 'seleksi_ppdb', $seleksiId, null, null, [
            'target_seleksi_id' => $targetSeleksiId,
            'selected_count' => count($resultIds),
            'sent_count' => $sentCount,
        ]);

        $this->jsonSuccess([
            'message' => 'Telah dikirimkan email untuk penawaran ke seleksi '
                . (string)($targetSeleksi['nama'] ?? '-'),
            'sent_count' => $sentCount,
        ]);
    }

    /**
     * Set top non-accepted applicants to accepted in hasil page scope.
     * Route: POST /admin/ppdb/seleksi/:id/set-top-diterima
     */
    public function setTopDiterima(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');
        $this->validateCsrf();

        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            $this->jsonError('Periode seleksi tidak ditemukan', 404);
            return;
        }

        $topCount = max(1, min(100, (int)$this->getPost('top_count', 10)));
        $preference = $this->getSelectionPreference($seleksiId);
        $displayLimit = max(0, (int)($preference['max_lolos'] ?? 0));
        $statistikHasil = $this->hasilModel->countByStatus($seleksiId);
        $currentDiterima = (int)($statistikHasil['diterima'] ?? 0);

        if ($displayLimit > 0 && $currentDiterima >= $displayLimit) {
            $this->jsonSuccess([
                'message' => 'Kuota diterima sudah mencapai jumlah pendaftar yang dibutuhkan',
                'updated' => 0,
                'selected' => 0,
                'top_count' => $topCount,
                'display_limit' => $displayLimit,
                'current_diterima' => $currentDiterima,
            ]);
            return;
        }

        if ($displayLimit > 0) {
            $remainingQuota = max(0, $displayLimit - $currentDiterima);
            $topCount = min($topCount, $remainingQuota);
        }

        if ($topCount <= 0) {
            $this->jsonSuccess([
                'message' => 'Tidak ada kuota tambahan untuk status Diterima',
                'updated' => 0,
                'selected' => 0,
                'top_count' => 0,
                'display_limit' => $displayLimit,
                'current_diterima' => $currentDiterima,
            ]);
            return;
        }

        try {
            $result = $this->hasilModel->setTopNonDiterimaToDiterima(
                $seleksiId,
                $topCount,
                $displayLimit
            );
            if ($result === false) {
                $this->jsonError('Gagal memperbarui status pendaftar', 500);
                return;
            }

            activity_log('PPDB Set Top Diterima', 'seleksi_ppdb', $seleksiId, null, null, [
                'top_count' => $topCount,
                'display_limit' => $displayLimit,
                'updated' => (int)($result['updated'] ?? 0),
                'selected' => (int)($result['selected'] ?? 0),
            ]);

            $updated = (int)($result['updated'] ?? 0);
            $message = $updated > 0
                ? 'Berhasil set Diterima/Cadangan/Ditolak'
                : 'Tidak ada pendaftar yang perlu diubah';

            $this->jsonSuccess([
                'message' => $message,
                'updated' => $updated,
                'selected' => (int)($result['selected'] ?? 0),
                'top_count' => (int)($result['top_count'] ?? $topCount),
                'display_limit' => (int)($result['display_limit'] ?? $displayLimit),
            ]);
            return;
        } catch (Exception $e) {
            log_error('Set Top Diterima Error: ' . $e->getMessage());
            $this->jsonError('Terjadi kesalahan saat set top diterima', 500);
        }
    }

    /**
     * Publish/announce pengumuman hasil seleksi
     * Route: POST /admin/ppdb/seleksi/:id/announce
     */
    public function announce(int $seleksiId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');
        $this->validateCsrf();

        // Aksi pengumuman tidak diblokir oleh read-only lock — ini justru aksi yang mengumumkan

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
