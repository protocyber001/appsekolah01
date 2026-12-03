<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * WaliKelasController – Dashboard Guru Wali Kelas
 * ═══════════════════════════════════════════════════════════════════════════════
 * Menangani akses guru (wali kelas) ke dashboard wali dan data-data kelasnya.
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di file ini
 * ✗ Tidak ada HTML output langsung
 * ✓ Semua query via Model
 * ✓ Semua output via view() atau Response::json()
 * ═══════════════════════════════════════════════════════════════════════════════
 */
class WaliKelasController extends Controller
{
    private WaliKelasModel $waliKelasModel;
    private GuruModel $guruModel;
    private SiswaModel $siswaModel;
    private AbsensiModel $absensiModel;
    private NilaiModel $nilaiModel;
    private TahunAjaranModel $tahunAjaranModel;
    public function __construct()
    {
        $this->waliKelasModel = new WaliKelasModel();
        $this->guruModel = new GuruModel();
        $this->siswaModel = new SiswaModel();
        $this->absensiModel = new AbsensiModel();
        $this->nilaiModel = new NilaiModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    /**
     * Get current guru's wali kelas in active year
     * Returns false if guru is not homeroom teacher
     *
     * @return array|false
     */
    private function getCurrentWaliKelas(): array|false
    {
        $guru = $this->authUser();
        if ($guru['role'] !== 'guru') {
            return false;
        }

        $guruData = $this->guruModel->getByUserId($guru['id']);
        if (!$guruData) {
            return false;
        }

        $tahunAktif = $this->tahunAjaranModel->getAktif();
        if (!$tahunAktif) {
            return false;
        }

        return $this->waliKelasModel->getWaliKelasForGuru($guruData['id'], $tahunAktif['id']);
    }

    /**
     * Dashboard Wali Kelas
     * Route: GET /wali-kelas/dashboard
     */
    public function dashboard(): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $waliKelas = $this->getCurrentWaliKelas();
        if (!$waliKelas) {
            http_response_code(403);
            $this->view('errors/403', [
                'message' => 'Anda bukan wali kelas atau tidak memiliki kelas yang diampu di '
                    . 'tahun ajaran aktif',
            ]);
            return;
        }

        // Count students in class
        $siswaCount = $this->waliKelasModel->countStudentsInClass(
            $waliKelas['kelas_id'],
            $waliKelas['tahun_ajaran_id'],
        );
        // Get today's attendance stats (simplified)
        $absensiHariIni = [
            'hadir' => 0,
            'izin' => 0,
            'sakit' => 0,
            'alfa' => 0,
        ];

        // Get recent students (max 5)
        $siswaKelas = array_slice(
            $this->siswaModel->getByKelas($waliKelas['kelas_id'], $waliKelas['tahun_ajaran_id']),
            0,
            5
        );
        $this->view('wali-kelas/dashboard', [
            'title' => '🏠 Dashboard Wali Kelas',
            'waliKelas' => $waliKelas,
            'siswaCount' => $siswaCount,
            'absensiHariIni' => $absensiHariIni,
            'siswaKelas' => $siswaKelas,
            'breadcrumbs' => [
                ['label' => 'Dashboard Wali Kelas', 'url' => null],
            ],
        ], ['wali-kelas']);
    }

    /**
     * Daftar Siswa di Kelas Wali
     * Route: GET /wali-kelas/siswa
     */
    public function siswa(): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $waliKelas = $this->getCurrentWaliKelas();
        if (!$waliKelas) {
            http_response_code(403);
            return;
        }

        // Pagination
        $page = (int) $this->getQuery('page', 1);
        $perPage = 20;
        // Search filter
        $cari = trim($this->getQuery('cari', ''));
        // Get students
        if ($cari !== '') {
            $allSiswa = $this->siswaModel->search(
                $cari,
                $waliKelas['kelas_id'],
                $waliKelas['tahun_ajaran_id'],
            );
        } else {
            $allSiswa = $this->siswaModel->getByKelas(
                $waliKelas['kelas_id'],
                $waliKelas['tahun_ajaran_id'],
            );
        }
        $totalSiswa = count($allSiswa);
        $siswaList = array_slice($allSiswa, ($page - 1) * $perPage, $perPage);
        $totalPages = (int) ceil($totalSiswa / $perPage);
        $this->view('wali-kelas/siswa', [
            'title' => '👥 Daftar Siswa Kelas ' . htmlspecialchars(
                $waliKelas['nama_kelas'],
                ENT_QUOTES,
            ),
            'waliKelas' => $waliKelas,
            'siswaList' => $siswaList,
            'totalSiswa' => $totalSiswa,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'cari' => $cari,
            'breadcrumbs' => [
                ['label' => 'Wali Kelas', 'url' => url('/wali-kelas/dashboard')],
                ['label' => 'Daftar Siswa', 'url' => null],
            ],
        ], ['wali-kelas']);
    }

    /**
     * Detail Siswa
     * Route: GET /wali-kelas/siswa/{id}
     */
    public function siswaDetail(int $siswaId): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $waliKelas = $this->getCurrentWaliKelas();
        if (!$waliKelas) {
            http_response_code(403);
            return;
        }

        // Verify siswa is in this class
        $siswa = $this->siswaModel->findByIdWithDetail($siswaId);
        if (!$siswa || (int) $siswa['kelas_id'] !== (int) $waliKelas['kelas_id']) {
            http_response_code(404);
            return;
        }

        // Get absensi stats for this student
        $absensiStats = $this->absensiModel->getSiswaStatistik(
            $siswaId,
            $waliKelas['tahun_ajaran_id'],
        );
        if (!$absensiStats) {
            $absensiStats = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alfa' => 0];
        }

        // Get nilai stats for this student
        $nilaiList = $this->nilaiModel->getNilaiBySiswa($siswaId, $waliKelas['tahun_ajaran_id']);
        $nilaiStats = ['rata_nilai' => 0, 'nilai_tertinggi' => 0, 'nilai_terendah' => 0];
        if (!empty($nilaiList)) {
            $nilaiValues = array_column($nilaiList, 'nilai_akhir');
            $nilaiStats['rata_nilai'] = array_sum($nilaiValues) / count($nilaiValues);
            $nilaiStats['nilai_tertinggi'] = max($nilaiValues);
            $nilaiStats['nilai_terendah'] = min($nilaiValues);
        }

        // Get kelas info (already available in $siswa from findByIdWithDetail)
        $kelas = (array) $siswa;
        // Use siswa data which includes kelas info

        $this->view('wali-kelas/siswa-detail', [
            'title' => '👤 Detail Siswa: ' . htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES),
            'waliKelas' => $waliKelas,
            'siswa' => $siswa,
            'kelas' => $kelas,
            'absensiStats' => $absensiStats,
            'nilaiStats' => $nilaiStats,
            'breadcrumbs' => [
                ['label' => 'Wali Kelas', 'url' => url('/wali-kelas/dashboard')],
                ['label' => 'Siswa', 'url' => url('/wali-kelas/siswa')],
                                [
                    'label' => 'Detail: ' . htmlspecialchars(
                        $siswa['nama_lengkap'],
                        ENT_QUOTES
                    ), 'url' => null,
                ],
            ],
        ], ['wali-kelas']);
    }

    /**
     * Absensi Kelas
     * Route: GET /wali-kelas/absensi
     */
    public function absensi(): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $waliKelas = $this->getCurrentWaliKelas();
        if (!$waliKelas) {
            http_response_code(403);
            return;
        }

        // Filters
        $bulan = (int) $this->getQuery('bulan', date('m'));
        $tahun = (int) $this->getQuery('tahun', date('Y'));
        // Get absensi data for class
        $absensiData = $this->absensiModel->getRekapBulanan(
            $waliKelas['kelas_id'],
            $bulan,
            $tahun,
            $waliKelas['tahun_ajaran_id'],
        );
        $this->view('wali-kelas/absensi', [
            'title' => '📋 Absensi Kelas ' . htmlspecialchars($waliKelas['nama_kelas'], ENT_QUOTES),
            'waliKelas' => $waliKelas,
            'absensiData' => $absensiData,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'breadcrumbs' => [
                ['label' => 'Wali Kelas', 'url' => url('/wali-kelas/dashboard')],
                ['label' => 'Absensi', 'url' => null],
            ],
        ], ['wali-kelas']);
    }

    /**
     * Nilai Kelas
     * Route: GET /wali-kelas/nilai
     */
    public function nilai(): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $waliKelas = $this->getCurrentWaliKelas();
        if (!$waliKelas) {
            http_response_code(403);
            return;
        }

        // Filter by mapel
        $mapelId = (int) $this->getQuery('mapel_id', 0);
        // Get nilai data for class
        if ($mapelId > 0) {
            $nilaiData = $this->nilaiModel->getNilaiSiswaByKelasMapel(
                $waliKelas['kelas_id'],
                $mapelId,
                $waliKelas['tahun_ajaran_id'],
            );
        } else {
            $nilaiData = $this->nilaiModel->getRekapNilaiKelas(
                $waliKelas['kelas_id'],
                $waliKelas['tahun_ajaran_id'],
            );
        }

        // Get mapel list — hanya mapel yang diajarkan di kelas ini
        $mapelModel = new MapelModel();
        $mapelList = $mapelModel->getMapelByKelas(
            $waliKelas['kelas_id'],
            $waliKelas['tahun_ajaran_id'],
        );
        $this->view('wali-kelas/nilai', [
            'title' => '📊 Nilai Kelas ' . htmlspecialchars($waliKelas['nama_kelas'], ENT_QUOTES),
            'waliKelas' => $waliKelas,
            'nilaiData' => $nilaiData,
            'mapelList' => $mapelList,
            'selectedMapelId' => $mapelId,
            'breadcrumbs' => [
                ['label' => 'Wali Kelas', 'url' => url('/wali-kelas/dashboard')],
                ['label' => 'Nilai', 'url' => null],
            ],
        ], ['wali-kelas']);
    }
}
