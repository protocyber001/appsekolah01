<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * NilaiController — Kelola Input dan Rekap Nilai Siswa
 * ═══════════════════════════════════════════════════════════════════════════
 * Admin: full access
 * Guru: hanya mapel yang diampu
 * Siswa/Ortu: view only (nilai sendiri)
 * ═══════════════════════════════════════════════════════════════════════════
 */
class NilaiController extends Controller
{
    private $model;
    private $bobotModel;
    private $kkmModel;
    private $kelasModel;
    private $mapelModel;
    private $guruModel;

    public function __construct()
    {
        $this->model       = new NilaiModel();
        $this->bobotModel  = new BobotModel();
        $this->kkmModel    = new KkmModel();
        $this->kelasModel  = new KelasModel();
        $this->mapelModel  = new MapelModel();
        $this->guruModel   = new GuruModel();
    }

    /**
     * Halaman utama daftar nilai per kelas-mapel
     * Admin: semua kelas+mapel
     * Guru: hanya mapel yang diampu
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');

        $userRole = $_SESSION['user']['role'];
        $userId = $_SESSION['user']['id'];

        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();

        // Ambil daftar kelas
        $kelas = $this->kelasModel->getAll();

        // Ambil daftar mapel
        if ($userRole === 'admin') {
            // Admin: semua mapel
            $mapel = $this->mapelModel->getAll();
        } else {
            // Guru: hanya mapel yang diampu
            $mapel = $this->guruModel->getMapelByGuruUserId($userId);
        }

        // Ambil tahun ajaran list
        $tahunAjaran = $this->model->getTahunAjaranList();

        // Filter tersimpan per sesi (agar list tetap sama setelah kembali dari edit)
        $savedFilter = $_SESSION['nilai_filter'] ?? [];
        $savedKelasId = (int)($savedFilter['kelas_id'] ?? 0);
        $savedMapelId = (int)($savedFilter['mapel_id'] ?? 0);
        $savedTahunAjaranId = (int)($savedFilter['tahun_ajaran_id'] ?? 0);

        $this->view('nilai/index', [
            'activePage'       => 'nilai',
            'pageTitle'        => 'Kelola Nilai Siswa',
            'kelas'            => $kelas,
            'mapel'            => $mapel,
            'tahunAjaran'      => $tahunAjaran,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'savedKelasId'     => $savedKelasId,
            'savedMapelId'     => $savedMapelId,
            'savedTahunAjaranId' => $savedTahunAjaranId,
            'isAdmin'          => $userRole === 'admin',
            'scripts'          => ['nilai'],
            'breadcrumbs'      => [
                ['label' => 'Nilai Siswa', 'url' => null]
            ]
        ]);
    }

    /**
     * Halaman input nilai untuk kelas-mapel tertentu
     * Admin: bypass semua validasi
     * Guru: hanya mapel yang diampu
     *
     * @param int $kelas Kelas ID dari route parameter
     * @param int $mapel Mapel ID dari route parameter
     * @param int|null $siswa Siswa ID dari route parameter (optional)
     */
    public function input($kelas = 0, $mapel = 0, $siswa = null): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');

        // Parse route params
        $kelasId = (int) $kelas;
        $mapelId = (int) $mapel;

        if (!$kelasId || !$mapelId) {
            $this->redirect('/nilai');
            return;
        }

        $userRole = $_SESSION['user']['role'];
        $userId = $_SESSION['user']['id'];
        $isAdmin = $userRole === 'admin';

        // Validasi guru — SKIP jika admin
        if (!$isAdmin && $userRole === 'guru') {
            if (!$this->guruModel->isGuruMengampuMapel($userId, $mapelId)) {
                $this->view('errors/403', [
                    'message' => 'Anda tidak mengampu mata pelajaran ini.'
                ]);
                return;
            }
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $tahunAjaranId = $tahunAjaranAktif['id'];

        // Ambil data kelas
        $kelas = $this->kelasModel->findById($kelasId);
        if (!$kelas) {
            $this->redirect('/nilai');
            return;
        }

        // Ambil data mapel
        $mapel = $this->mapelModel->findById($mapelId);
        if (!$mapel) {
            $this->redirect('/nilai');
            return;
        }

        // Ambil bobot nilai
        $bobotList = $this->bobotModel->getByTahunAjaran($tahunAjaranId);
        if (empty($bobotList)) {
            // Init bobot default jika belum ada
            $this->bobotModel->initBobotTahunAjaran($tahunAjaranId);
            $bobotList = $this->bobotModel->getByTahunAjaran($tahunAjaranId);
        }

        // Convert bobot list ke associative array untuk mudah diakses
        $bobot = [];
        foreach ($bobotList as $b) {
            $bobot[$b['jenis_nilai']] = $b['bobot'];
        }

        // Ambil KKM mapel
        $kkm = $this->kkmModel->getKkmMapel($mapelId, $tahunAjaranId);

        // Ambil data siswa + nilai
        $siswaList = $this->model->getNilaiSiswaByKelasMapel($kelasId, $mapelId, $tahunAjaranId);

        // Data switch kelas/mapel di halaman input
        $kelasList = $this->kelasModel->getAll();
        if ($userRole === 'admin') {
            $mapelList = $this->mapelModel->getAll();
        } else {
            $mapelList = $this->guruModel->getMapelByGuruUserId($userId);
        }

        $this->view('nilai/input', [
            'activePage'       => 'nilai',
            'pageTitle'        => 'Input Nilai - ' . $kelas['nama_kelas'] . ' - ' . $mapel['nama'],
            'kelas'            => $kelas,
            'kelasList'        => $kelasList,
            'mapel'            => $mapel,
            'mapelList'        => $mapelList,
            'tahunAjaran'      => $tahunAjaranAktif,
            'bobot'            => $bobot,
            'kkm'              => $kkm,
            'siswaList'        => $siswaList,
            'kelasId'          => $kelasId,
            'mapelId'          => $mapelId,
            'scripts'          => ['nilai'],
            'breadcrumbs'      => [
                ['label' => 'Nilai Siswa', 'url' => url('/nilai')],
                ['label' => 'Input Nilai', 'url' => null]
            ]
        ]);
    }

    /**
     * Simpan nilai batch dari form input
     * Admin: bypass semua validasi
     * Guru: hanya mapel yang diampu
     *
     * @param int $kelas Kelas ID dari route parameter
     * @param int $mapel Mapel ID dari route parameter
     */
    public function store($kelas = 0, $mapel = 0): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $this->validateCsrf();

        // Parse route params
        $kelasId = (int) $kelas;
        $mapelId = (int) $mapel;

        if (!$kelasId || !$mapelId) {
            Response::error('Data tidak lengkap.', 422);
            return;
        }

        $userRole = $_SESSION['user']['role'];
        $userId = $_SESSION['user']['id'];
        $isAdmin = $userRole === 'admin';

        // Validasi guru — SKIP jika admin
        if (!$isAdmin && $userRole === 'guru') {
            if (!$this->guruModel->isGuruMengampuMapel($userId, $mapelId)) {
                Response::error('Anda tidak mengampu mata pelajaran ini.', 403);
                return;
            }
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $tahunAjaranId = $tahunAjaranAktif['id'];

        // Ambil data nilai dari POST
        $nilaiData = $_POST['nilai'] ?? [];

        if (empty($nilaiData)) {
            Response::error('Tidak ada nilai yang diinput.', 422);
            return;
        }

        // Convert array POST ke format yang dibutuhkan model
        $nilaiList = [];
        foreach ($nilaiData as $siswaId => $jenisNilai) {
            foreach ($jenisNilai as $jenis => $nilai) {
                if ($nilai !== '' && $nilai !== null) {
                    $nilaiList[] = [
                        'siswa_id'    => (int) $siswaId,
                        'jenis_nilai' => $jenis,
                        'nilai'       => (float) $nilai,
                        'keterangan'  => null
                    ];
                }
            }
        }

        try {
            $this->model->simpanNilaiBatch($nilaiList, $mapelId, $tahunAjaranId, $userId);
            Response::success('Nilai berhasil disimpan.');
        } catch (\Exception $e) {
            Response::error('Gagal menyimpan nilai: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Halaman rekap nilai (per mapel atau semua mapel)
     * Admin: lihat semua data
     * Guru: hanya data kelasnya (future feature)
     */
    public function rekap(): void
    {
        $this->requireAuth();

        $userRole = $_SESSION['user']['role'];
        $isAdmin = $userRole === 'admin';

        // Siswa/Ortu: redirect ke /nilai/saya
        if (in_array($userRole, ['siswa', 'ortu'])) {
            $this->redirect('/nilai/saya');
            return;
        }

        // Ambil filter
        $kelasId = (int) $this->getQuery('kelas_id', 0);
        $mapelId = (int) $this->getQuery('mapel_id', 0);
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);

        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        if (!$tahunAjaranId) {
            $tahunAjaranId = $tahunAjaranAktif['id'];
        }

        // Ambil daftar kelas dan mapel untuk filter
        $kelas = $this->kelasModel->getAll();
        $mapel = $this->mapelModel->getAll();
        $tahunAjaran = $this->model->getTahunAjaranList();

        // Ambil data rekap jika ada filter kelas
        $rekapData = null;
        if ($kelasId > 0) {
            $rekapData = $this->model->getRekapNilaiKelas($kelasId, $tahunAjaranId);
        }

        $this->view('nilai/rekap', [
            'activePage'       => 'nilai',
            'pageTitle'        => 'Rekap Nilai',
            'kelas'            => $kelas,
            'mapel'            => $mapel,
            'tahunAjaran'      => $tahunAjaran,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'kelasId'          => $kelasId,
            'mapelId'          => $mapelId,
            'tahunAjaranId'    => $tahunAjaranId,
            'rekapData'        => $rekapData,
            'scripts'          => ['nilai'],
            'breadcrumbs'      => [
                ['label' => 'Nilai Siswa', 'url' => url('/nilai')],
                ['label' => 'Rekap Nilai', 'url' => null]
            ]
        ]);
    }

    /**
     * Halaman nilai siswa/ortu (lihat nilai sendiri)
     */
    public function saya(): void
    {
        $this->requireAuth();
        $this->requireRole('siswa', 'ortu');

        $userId = $_SESSION['user']['id'];
        $userRole = $_SESSION['user']['role'];

        // Ambil siswa_id
        $siswaId = $this->model->getSiswaIdFromUser($userId, $userRole);

        if (!$siswaId) {
            $this->view('errors/404', ['message' => 'Data siswa tidak ditemukan.']);
            return;
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $tahunAjaranId = $tahunAjaranAktif['id'];

        // Ambil nilai siswa
        $nilai = $this->model->getNilaiBySiswa($siswaId, $tahunAjaranId);

        // Ambil info kelas siswa
        $kelasInfo = $this->model->getKelasInfoBySiswa($siswaId, $tahunAjaranId);

        // ── Akumulasi nilai semua mapel ──────────────────────────────────
        $nilaiAktif      = array_filter($nilai, fn($n) => $n['nilai_akhir'] > 0);
        $jumlahAda       = count($nilaiAktif);
                $rataRataAll = $jumlahAda > 0 ? array_sum(
                    array_column(
                        array_values($nilaiAktif),
                        'nilai_akhir'
                    ),
                ) / $jumlahAda : 0
            . 0;
        $gradeAll        = $this->model->getNilaiGrade($rataRataAll);

        $akumulasi = [
            'total_mapel'        => count($nilai),
            'jumlah_ada_nilai'   => $jumlahAda,
                        'jumlah_lulus'       => count(
                            array_filter(
                                $nilai,
                                fn($n) => $n['lulus'] && $n['nilai_akhir'] > 0
                            ),
                        ),
                        'jumlah_tidak_lulus' => count(
                            array_filter(
                                $nilai,
                                fn($n) => !$n['lulus'] && $n['nilai_akhir'] > 0
                            ),
                        ),
            'jumlah_belum_nilai' => count(array_filter($nilai, fn($n) => $n['nilai_akhir'] <= 0)),
            'rata_rata'          => round($rataRataAll, 2),
            'grade'              => $gradeAll,
            'predikat'           => $this->model->getPredikat($gradeAll),
            'grade_class'        => $this->model->getGradeClass($gradeAll),
        ];

        // ── Peringkat kelas & setingkat ──────────────────────────────────
        $peringkat = !empty($nilai)
            ? $this->model->getPeringkatSiswaById($siswaId, $tahunAjaranId)
            : null;

        $this->view('nilai/siswa', [
            'activePage'       => 'nilai',
            'pageTitle'        => 'Nilai Saya',
            'tahunAjaran'      => $tahunAjaranAktif,
            'kelasInfo'        => $kelasInfo,
            'nilai'            => $nilai,
            'siswaId'          => $siswaId,
            'akumulasi'        => $akumulasi,
            'peringkat'        => $peringkat,
            'scripts'          => ['nilai'],
            'breadcrumbs'      => [
                ['label' => 'Nilai Saya', 'url' => null]
            ]
        ]);
    }

    /**
     * API: Ambil nilai (untuk AJAX)
     * Admin: semua data
     * Guru: hanya mapel yang diampu (authorization di frontend)
     */
    public function apiNilai(): void
    {
        $this->requireAuth();

        $kelasId = (int) $this->getQuery('kelas_id', 0);
        $mapelId = (int) $this->getQuery('mapel_id', 0);
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);

        if (!$kelasId || !$mapelId || !$tahunAjaranId) {
            // Digunakan saat klik Reset filter di halaman index
            unset($_SESSION['nilai_filter']);
            Response::success('Filter nilai direset.', []);
            return;
        }

        $userRole = $_SESSION['user']['role'];
        $userId = $_SESSION['user']['id'];
        $isAdmin = $userRole === 'admin';

        // Validasi guru — SKIP jika admin
        if (!$isAdmin && $userRole === 'guru') {
            if (!$this->guruModel->isGuruMengampuMapel($userId, $mapelId)) {
                Response::error('Anda tidak mengampu mata pelajaran ini.', 403);
                return;
            }
        }

        try {
            // Simpan filter aktif ke session
            $_SESSION['nilai_filter'] = [
                'kelas_id' => $kelasId,
                'mapel_id' => $mapelId,
                'tahun_ajaran_id' => $tahunAjaranId,
            ];

            $data = $this->model->getNilaiSiswaByKelasMapel($kelasId, $mapelId, $tahunAjaranId);
            Response::success('Data nilai berhasil diambil.', $data);
        } catch (\Exception $e) {
            Response::error('Gagal mengambil data: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Pengaturan Bobot (GET/POST)
     * GET: Admin & Guru (baca saja)
     * POST: Admin only (update)
     */
    public function apiPengaturanBobot(): void
    {
        $this->requireAuth();

        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
        if (!$tahunAjaranId) {
            $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaranAktif['id'];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            // GET: Guru & Admin can read bobot settings
            $this->requireRole('admin', 'guru');

            // Return bobot saat ini
            $bobot = $this->bobotModel->getByTahunAjaran($tahunAjaranId);
            $total = $this->bobotModel->getTotalBobot($tahunAjaranId);

            Response::success('Data bobot berhasil diambil.', [
                'bobot' => $bobot,
                'total' => $total
            ]);
        } else {
            // POST: Admin only can update bobot
            $this->requireRole('admin');
            $this->validateCsrf();

            $bobotData = $_POST['bobot'] ?? [];

            if (empty($bobotData)) {
                Response::error('Data bobot tidak lengkap.', 422);
                return;
            }

            try {
                $this->bobotModel->updateBobot($tahunAjaranId, $bobotData);
                Response::success('Bobot berhasil diperbarui.');
            } catch (\Exception $e) {
                Response::error($e->getMessage(), 422);
            }
        }
    }

    /**
     * API: Pengaturan KKM (GET/POST)
     * GET: Admin & Guru (baca saja)
     * POST: Admin only (update)
     */
    public function apiPengaturanKkm(): void
    {
        $this->requireAuth();

        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
        if (!$tahunAjaranId) {
            $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaranAktif['id'];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            // GET: Guru & Admin can read KKM settings
            $this->requireRole('admin', 'guru');

            // Return KKM semua mapel
            $kkm = $this->kkmModel->getByTahunAjaran($tahunAjaranId);
            Response::success('Data KKM berhasil diambil.', $kkm);
        } else {
            // POST: Admin only can update KKM
            $this->requireRole('admin');
            $this->validateCsrf();

            $kkmData = $_POST['kkm'] ?? [];

            if (empty($kkmData)) {
                Response::error('Data KKM tidak lengkap.', 422);
                return;
            }

            try {
                $this->kkmModel->updateKkmBatch($tahunAjaranId, $kkmData);
                Response::success('KKM berhasil diperbarui.');
            } catch (\Exception $e) {
                Response::error($e->getMessage(), 422);
            }
        }
    }

    /**
     * API: Duplikat KKM dari tahun ajaran sebelumnya
     * POST /api/nilai/kkm-duplikat
     * Required params: target_tahun_ajaran_id
     */
    public function apiDuplikatKkm(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $targetTahunAjaranId = (int) ($_POST['target_tahun_ajaran_id'] ?? 0);

        if (!$targetTahunAjaranId) {
            Response::error('Target tahun ajaran tidak ditemukan.', 400);
            return;
        }

        try {
            // Cari tahun ajaran sebelumnya yang memiliki KKM
            $sourceTahunAjaranId = $this->kkmModel->findPreviousTahunAjaranWithKkm(
                $targetTahunAjaranId
            );

            if (!$sourceTahunAjaranId) {
                Response::error('Tidak ada tahun ajaran sebelumnya dengan data KKM.', 404);
                return;
            }

            // Duplikasi KKM dari source ke target
            $count = $this->kkmModel->duplicateKkmFromTahunAjaran(
                $sourceTahunAjaranId,
                $targetTahunAjaranId,
            );

            Response::success("KKM berhasil diduplikasi. {$count} mapel ditambahkan.", [
                'source_tahun_ajaran_id' => $sourceTahunAjaranId,
                'target_tahun_ajaran_id' => $targetTahunAjaranId,
                'count' => $count
            ]);
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 422);
        }
    }

    /**
     * Download raport PDF untuk siswa
     * Route: GET /nilai/raport/{siswa_id}
     *
     * Menampilkan nilai semua mata pelajaran dalam format raport
     * - Siswa: akses raport sendiri
     * - Guru: view only
     * - Admin: akses semua
     */
    public function downloadRaport(int $siswaId): void
    {
        $this->requireAuth();

        $userRole = $_SESSION['user']['role'];
        $userId = $_SESSION['user']['id'];

        // Validasi akses
        if ($userRole === 'siswa') {
            $currentSiswaId = $this->model->getSiswaIdFromUser($userId, 'siswa');
            if ($currentSiswaId !== $siswaId) {
                http_response_code(403);
                echo "Akses ditolak. Anda hanya bisa melihat raport sendiri.";
                exit;
            }
        } elseif ($userRole === 'ortu') {
            // Ortu hanya bisa akses anak mereka
            // TODO: implement parent-child relationship check
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();

        // Ambil data siswa dengan tahun ajaran ID
        $siswa = $this->model->getSiswaDetail($siswaId, $tahunAjaranAktif['id']);
        if (!$siswa) {
            http_response_code(404);
            echo "Siswa tidak ditemukan.";
            exit;
        }

        // Ambil nilai siswa
        $nilai = $this->model->getNilaiBySiswa($siswaId, $tahunAjaranAktif['id']);

        // Ambil info kelas
        $kelas = $this->model->getKelasInfoBySiswa($siswaId, $tahunAjaranAktif['id']);

        // Hitung rata-rata nilai
        $nilaiList = array_map(fn($n) => $n['nilai_akhir'], $nilai);
        $rataRataNilai = count($nilaiList) > 0 ? array_sum($nilaiList) / count($nilaiList) : 0;

        // Build HTML untuk PDF
        $html = $this->buildRaportHtml($siswa, $kelas, $tahunAjaranAktif, $nilai, $rataRataNilai);

        // Download PDF
        require_once APP_PATH . '/Helpers/PdfHelper.php';
        $filename = "Raport_{$siswa['nama_lengkap']}_{$tahunAjaranAktif['tahun']}";
        PdfHelper::download($html, $filename, 'portrait', 'A4');
    }

    /**
     * Build HTML template untuk raport PDF (Dompdf-compatible, no flexbox)
     */
    private function buildRaportHtml(
        array $siswa,
        array $kelas,
        array $tahunAjaran,
        array $nilai,
        float $rataRataNilai
    ): string {
        $sekolahNama = getenv('SEKOLAH_NAMA') ?? 'SMK/SMA Negeri';
        $sekolahAlamat = getenv('SEKOLAH_ALAMAT') ?? '';
        $tglCetak = date('d F Y');

        // Ambil logo sekolah — cari file terbaru
        $logoBase64 = '';
        $logoPath = dirname(dirname(__DIR__)) . '/public/assets/uploads';
        if (is_dir($logoPath)) {
            $files = glob($logoPath . '/logo_*.{png,jpg,jpeg}', GLOB_BRACE);
            if (!empty($files)) {
                                usort(
                                    $files,
                                    fn($a,
                                    $b) => filemtime($b) - filemtime($a),
                                ); // Sort by modified time desc
                $logoFile = $files[0];
                $logoData = file_get_contents($logoFile);
                $logoMime = mime_content_type($logoFile);
                $logoBase64 = 'data:' . $logoMime . ';base64,' . base64_encode($logoData);
            }
        }

        // Hitung jumlah lulus/tidak lulus
        $lulus     = count(array_filter($nilai, fn($n) => $n['lulus']));
        $tidakLulus = count($nilai) - $lulus;

        $nomorRaport = 'RP-' . $siswa['nisn'] . '-' . date('Y');
        $kelasNama   = $kelas['nama_kelas'] ?? 'N/A';
        $waliKelasNama = $siswa['wali_kelas_nama'] ?? 'N/A';

        // Warna grade
        $gradeColors = [
            'A' => '#28a745',
            'B' => '#17a2b8',
            'C' => '#e0a800',
            'D' => '#e07000',
            'E' => '#dc3545',
        ];

        // Build logo HTML if exists
        $logoHtml = '';
        if ($logoBase64) {
            $logoHtml = <<<'LOGO'
            <img src="{$logoBase64}" alt="Logo Sekolah" style="height: 60px;
                display: inline-block; margin-right: 12px;">
LOGO;
            $logoHtml = str_replace('{$logoBase64}', $logoBase64, $logoHtml);
        }

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Raport - {$siswa['nama_lengkap']}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        @page {
            size: A4 portrait;
            margin: 20mm 18mm 20mm 18mm;
        }

        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10.5px;
            line-height: 1.5;
            color: #222;
        }

        /* ── Header ── */
        .header {
            display: table;
            width: 100%;
            border-bottom: 3px double #1a3a52;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        
        .header-logo {
            display: table-cell;
            width: 80px;
            text-align: center;
            vertical-align: middle;
        }
        
        .header-logo img {
            max-height: 70px;
            max-width: 70px;
        }
        
        .header-text {
            display: table-cell;
            padding-left: 10px;
            vertical-align: middle;
        }
        
        .header-sekolah {
            font-size: 15px;
            font-weight: bold;
            color: #1a3a52;
            letter-spacing: 0.5px;
        }
        .header-alamat {
            font-size: 9px;
            color: #555;
            margin-top: 2px;
        }

        /* ── Section heading ── */
        .section-header {
            font-size: 10px;
            font-weight: bold;
            color: #fff;
            background-color: #1a3a52;
            padding: 4px 8px;
            margin: 14px 0 6px 0;
        }

        /* ── Info siswa — pakai table agar Dompdf aman ── */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 4px;
        }
        .info-table td {
            padding: 2px 4px;
            border: none;
            vertical-align: top;
        }
        .info-table .lbl {
            width: 145px;
            font-weight: bold;
            color: #333;
        }
        .info-table .sep { width: 10px; }

        /* ── Tabel nilai ── */
        .nilai-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-top: 6px;
        }
        .nilai-table th {
            background-color: #1a3a52;
            color: #fff;
            padding: 5px 5px;
            border: 1px solid #1a3a52;
            font-weight: bold;
            text-align: left;
        }
        .nilai-table td {
            padding: 5px 5px;
            border: 1px solid #ccc;
            vertical-align: middle;
        }
        .nilai-table tr.even td { background-color: #f4f7fb; }

        /* ── Footer TTD — pakai table ── */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 28px;
            font-size: 10px;
        }
        .footer-table td {
            width: 50%;
            text-align: center;
            padding: 0 10px;
            vertical-align: bottom;
            border: none;
        }
        .ttd-space {
            height: 50px;
            border-bottom: 1px solid #333;
            margin: 0 30px;
        }
        .ttd-label { margin-top: 4px; font-size: 9.5px; }

        .note {
            font-size: 8.5px;
            color: #777;
            margin-top: 14px;
            font-style: italic;
            border-top: 1px dashed #ccc;
            padding-top: 6px;
        }
    </style>
</head>
<body>

    <!-- ── Header Sekolah + Logo ── -->
    <div class="header">
        {$logoHtml}
        <div class="header-text">
            <div class="header-sekolah">{$sekolahNama}</div>
            <div class="header-alamat">{$sekolahAlamat}</div>
        </div>
    </div>

    <!-- ── Judul ── -->
    <div style="text-align:center; font-size:13px; font-weight:bold; color:#1a3a52;
        margin-bottom:6px;">
        RAPORT NILAI SISWA
    </div>
    <div style="text-align:right; font-size:8.5px; color:#555; margin-bottom:10px;">
        Nomor&nbsp;Raport:&nbsp;<strong>{$nomorRaport}</strong>
    </div>

    <!-- ── Data Siswa ── -->
    <div class="section-header">DATA SISWA</div>
    <table class="info-table">
        <tr>
            <td class="lbl">Nama Lengkap</td><td class="sep">:</td>
            <td>{$siswa['nama_lengkap']}</td>
        </tr>
        <tr>
            <td class="lbl">NISN</td><td class="sep">:</td>
            <td>{$siswa['nisn']}</td>
        </tr>
        <tr>
            <td class="lbl">NIS</td><td class="sep">:</td>
            <td>{$siswa['nis']}</td>
        </tr>
        <tr>
            <td class="lbl">Kelas</td><td class="sep">:</td>
            <td>{$kelasNama}</td>
        </tr>
        <tr>
            <td class="lbl">Wali Kelas</td><td class="sep">:</td>
            <td>{$waliKelasNama}</td>
        </tr>
        <tr>
            <td class="lbl">Tahun Ajaran</td><td class="sep">:</td>
            <td>{$tahunAjaran['tahun']} &mdash; Semester {$tahunAjaran['semester']}</td>
        </tr>
    </table>

    <!-- ── Tabel Nilai ── -->
    <div class="section-header">NILAI MATA PELAJARAN</div>
    <table class="nilai-table">
        <thead>
            <tr>
                <th style="width:5%; text-align:center;">No.</th>
                <th>Mata Pelajaran</th>
                <th style="width:13%; text-align:center;">Nilai Akhir</th>
                <th style="width:8%;  text-align:center;">Grade</th>
                <th style="width:18%;">Predikat</th>
                <th style="width:14%; text-align:center;">Status</th>
            </tr>
        </thead>
        <tbody>
HTML;

        $no = 1;
        foreach ($nilai as $n) {
            $gradeColor = $gradeColors[$n['grade']] ?? '#555';
            $rowClass   = ($no % 2 === 0) ? ' class="even"' : '';
            $statusColor = $n['lulus'] ? '#28a745' : '#dc3545';
            $statusText  = $n['lulus'] ? 'LULUS' : 'TIDAK LULUS';

            $html .= <<<HTML
            <tr{$rowClass}>
                <td style="text-align:center;">{$no}</td>
                <td>{$n['nama_mapel']}</td>
                <td style="text-align:center; font-weight:bold;">{$n['nilai_akhir']}</td>
                <td style="text-align:center; font-weight:bold;
                    color:{$gradeColor};">{$n['grade']}</td>
                <td>{$n['predikat']}</td>
                <td style="text-align:center; font-weight:bold;
                    color:{$statusColor};">{$statusText}</td>
            </tr>
HTML;
            $no++;
        }

        $totalMapel       = $no - 1;
        $rataRataFormatted = number_format($rataRataNilai, 2);

        $html .= <<<HTML
        </tbody>
    </table>

    <!-- ── Ringkasan ── -->
    <div class="section-header">RINGKASAN</div>
    <table class="info-table">
        <tr>
            <td class="lbl">Total Mata Pelajaran</td><td class="sep">:</td>
            <td><strong>{$totalMapel}</strong></td>
        </tr>
        <tr>
            <td class="lbl">Rata-rata Nilai</td><td class="sep">:</td>
            <td><strong>{$rataRataFormatted}</strong></td>
        </tr>
        <tr>
            <td class="lbl">Lulus</td><td class="sep">:</td>
            <td><strong style="color:#28a745;">{$lulus} mata pelajaran</strong></td>
        </tr>
        <tr>
            <td class="lbl">Tidak Lulus / Remedial</td><td class="sep">:</td>
            <td><strong style="color:#dc3545;">{$tidakLulus} mata pelajaran</strong></td>
        </tr>
    </table>

    <!-- ── TTD Footer ── -->
    <table class="footer-table">
        <tr>
            <td>
                <div>Mengetahui,<br>Kepala Sekolah</div>
                <div class="ttd-space"></div>
                <div class="ttd-label">( _____________________________ )</div>
            </td>
            <td>
                <div>Wali Kelas<br>{$waliKelasNama}</div>
                <div class="ttd-space"></div>
                <div class="ttd-label">( _____________________________ )</div>
            </td>
        </tr>
    </table>

    <div class="note">
        Catatan: Raport ini adalah dokumen resmi. Hubungi pihak sekolah jika terdapat
            kekeliruan data.
    </div>

</body>
</html>
HTML;

        return $html;
    }
}
