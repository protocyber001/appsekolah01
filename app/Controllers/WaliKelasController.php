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

    /**
     * Halaman Kenaikan Kelas — wali kelas menentukan keputusan per siswa:
     * naik kelas, tidak naik, pindah sekolah, atau dikeluarkan
     * Route: GET /wali-kelas/kenaikan
     */
    public function kenaikan(): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $waliKelas = $this->getCurrentWaliKelas();
        if (!$waliKelas) {
            http_response_code(403);
            return;
        }

        $daftarTa = $this->tahunAjaranModel->getAllTahunAjaran();
        $taAktif = $this->tahunAjaranModel->getAktif();
        $taTujuanId = (int) $this->getQuery('ta_tujuan', 0);
        if ($taTujuanId <= 0) {
            $taTujuanId = (int) ($taAktif['id'] ?? 0);
        }
        $taTujuan = null;
        foreach ($daftarTa as $ta) {
            if ((int) $ta['id'] === $taTujuanId) {
                $taTujuan = $ta;
                break;
            }
        }

        $siswaList = $this->siswaModel->getByKelas(
            (int) $waliKelas['kelas_id'],
            (int) $waliKelas['tahun_ajaran_id'],
        );

        $selesai = (string) $this->getQuery('selesai', '');
        $laporan = null;
        if ($selesai === '1') {
            $laporan = $_SESSION['laporan_kenaikan'] ?? null;
        } else {
            unset($_SESSION['laporan_kenaikan']);
        }

        $this->view('wali-kelas/kenaikan', [
            'title' => '🎓 Kenaikan Kelas ' . htmlspecialchars(
                $waliKelas['nama_kelas'],
                ENT_QUOTES,
            ),
            'waliKelas' => $waliKelas,
            'siswaList' => $siswaList,
            'daftarTa' => $daftarTa,
            'taTujuanId' => $taTujuanId,
            'taTujuan' => $taTujuan,
            'laporan' => $laporan,
            'breadcrumbs' => [
                ['label' => 'Wali Kelas', 'url' => url('/wali-kelas/dashboard')],
                ['label' => 'Kenaikan Kelas', 'url' => null],
            ],
        ], ['wali-kelas']);
    }

    /**
     * Eksekusi keputusan kenaikan kelas dari form wali kelas
     * Route: POST /wali-kelas/kenaikan/eksekusi
     */
    public function eksekusiKenaikan(): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $this->validateCsrf();
        $waliKelas = $this->getCurrentWaliKelas();
        if (!$waliKelas) {
            http_response_code(403);
            return;
        }

        $data = $this->getAllPost();
        $taTujuanId = (int) ($data['ta_tujuan'] ?? 0);
        if ($taTujuanId <= 0) {
            $_SESSION['flash_error'] = 'Pilih tahun ajaran tujuan terlebih dahulu.';
            $this->redirect('/wali-kelas/kenaikan');
        }

        // Kunci roster: hanya siswa di kelas wali kelas ini
        $roster = $this->siswaModel->getByKelas(
            (int) $waliKelas['kelas_id'],
            (int) $waliKelas['tahun_ajaran_id'],
        );
        $rosterById = [];
        foreach ($roster as $s) {
            $rosterById[(int) $s['id']] = $s;
        }

        $keputusan = (array) ($data['keputusan'] ?? []);
        $daftarKelas = $this->siswaModel->getSemuaKelas();
        $kelasAsal = [
            'nama_kelas' => $waliKelas['nama_kelas'],
            'tingkat' => $waliKelas['tingkat'],
        ];

        $label = [
            'naik' => 'Naik kelas',
            'tinggal' => 'Tidak naik (tinggal kelas)',
            'pindah' => 'Pindah sekolah',
            'keluar' => 'Dikeluarkan',
        ];

        $rows = [];
        $ringkas = ['naik' => 0, 'tinggal' => 0, 'pindah' => 0, 'keluar' => 0, 'gagal' => 0];
        foreach ($keputusan as $sid => $kep) {
            $sid = (int) $sid;
            $kep = (string) $kep;
            if (!isset($rosterById[$sid]) || !isset($label[$kep])) {
                continue;
            }
            $s = $rosterById[$sid];
            $nama = (string) ($s['nama_lengkap'] ?? '-');
            $nisn = (string) ($s['nisn'] ?? '-');

            if ($kep === 'naik' || $kep === 'tinggal') {
                $kelasTujuanId = (int) $waliKelas['kelas_id'];
                $hasil = 'Tetap di kelas ' . $waliKelas['nama_kelas'];
                if ($kep === 'naik') {
                    $target = $this->siswaModel->cariKelasNaik(
                        $kelasAsal,
                        $daftarKelas,
                    );
                    if ($target['kelas'] === null) {
                        $rows[] = [$nisn, $nama, $waliKelas['nama_kelas'],
                            $label[$kep], 'DILEWATI — ' . $target['alasan']];
                        $ringkas['gagal']++;
                        continue;
                    }
                    $kelasTujuanId = (int) $target['kelas']['id'];
                    $hasil = 'Naik ke kelas ' . $target['kelas']['nama_kelas'];
                }
                $this->siswaModel->deleteSiswaKelas($sid, $taTujuanId);
                $ok = $this->siswaModel->insertSiswaKelas(
                    $sid,
                    $kelasTujuanId,
                    $taTujuanId,
                );
                if (!$ok) {
                    $rows[] = [$nisn, $nama, $waliKelas['nama_kelas'],
                        $label[$kep], 'GAGAL — gagal menyimpan penempatan'];
                    $ringkas['gagal']++;
                    continue;
                }
                $rows[] = [$nisn, $nama, $waliKelas['nama_kelas'],
                    $label[$kep], $hasil];
                $ringkas[$kep]++;
            } else {
                $statusBaru = $kep === 'pindah' ? 'pindah' : 'keluar';
                $ok = $this->siswaModel->updateStatusSiswa($sid, $statusBaru);
                $rows[] = [$nisn, $nama, $waliKelas['nama_kelas'],
                    $label[$kep], $ok ? 'Status diubah menjadi ' . $statusBaru
                        : 'GAGAL — gagal mengubah status'];
                if ($ok) {
                    $ringkas[$kep]++;
                } else {
                    $ringkas['gagal']++;
                }
            }
        }

        $taTujuanText = '';
        foreach ($this->tahunAjaranModel->getAllTahunAjaran() as $ta) {
            if ((int) $ta['id'] === $taTujuanId) {
                $taTujuanText = $ta['tahun'] . ' - Semester ' . $ta['semester'];
                break;
            }
        }

        $_SESSION['laporan_kenaikan'] = [
            'judul' => 'Laporan Kenaikan Kelas ' . $waliKelas['nama_kelas'],
            'kelas' => $waliKelas['nama_kelas'],
            'ta_asal' => $waliKelas['tahun_ajaran'],
            'ta_tujuan' => $taTujuanText,
            'waktu' => date('d F Y H:i'),
            'rows' => $rows,
            'ringkas' => $ringkas,
        ];

        $_SESSION['flash_success'] = 'Eksekusi selesai: '
            . ($ringkas['naik'] + $ringkas['tinggal'] + $ringkas['pindah']
                + $ringkas['keluar']) . ' siswa diproses, '
            . $ringkas['gagal'] . ' dilewati/gagal.';
        $this->redirect('/wali-kelas/kenaikan?selesai=1');
    }

    /**
     * Export laporan kenaikan kelas ke Excel / PDF
     * Route: GET /wali-kelas/kenaikan/export?format=xlsx|pdf
     */
    public function exportKenaikan(): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $laporan = $_SESSION['laporan_kenaikan'] ?? null;
        if (!$laporan) {
            $_SESSION['flash_error'] = 'Tidak ada laporan. Eksekusi dulu.';
            $this->redirect('/wali-kelas/kenaikan');
        }

        $format = (string) $this->getQuery('format', 'xlsx');
        $user = $this->authUser();
        $meta = [
            'tahun' => $laporan['ta_asal'] . ' → ' . $laporan['ta_tujuan'],
            'dicetak_oleh' => $user['nama_lengkap'] ?? 'Wali Kelas',
            'tanggal_cetak' => $laporan['waktu'],
        ];
        $judul = $laporan['judul'];
        $filename = 'Kenaikan_Kelas_' . preg_replace('/[^A-Za-z0-9]+/', '_', $laporan['kelas']);

        $headers = ['No', 'NISN', 'Nama Siswa', 'Kelas Asal', 'Keputusan', 'Hasil'];
        if ($format === 'pdf') {
            $content = '<p class="meta-info">Kelas: ' . htmlspecialchars($laporan['kelas'])
                . ' | Tahun Ajaran: ' . htmlspecialchars($laporan['ta_asal'])
                . ' → ' . htmlspecialchars($laporan['ta_tujuan'])
                . ' | Waktu eksekusi: ' . htmlspecialchars($laporan['waktu']) . '</p>';
            $content .= '<table width="100%" cellpadding="4" cellspacing="0" '
                . 'style="border-collapse:collapse;font-size:10px">';
            $content .= '<tr style="background:#2c3e50;color:#fff">';
            foreach ($headers as $h) {
                $content .= '<th style="border:1px solid #999">' . $h . '</th>';
            }
            $content .= '</tr>';
            foreach ($laporan['rows'] as $i => $r) {
                $content .= '<tr>';
                foreach ($r as $j => $sel) {
                    $content .= '<td style="border:1px solid #999'
                        . ($j >= 3 ? ';text-align:left' : '') . '">'
                        . htmlspecialchars((string) ($j === 0 ? $i + 1 : $sel))
                        . '</td>';
                }
                $content .= '</tr>';
            }
            $content .= '</table>';
            $ringkas = $laporan['ringkas'];
            $content .= '<p style="margin-top:10px;font-size:10px">'
                . 'Ringkasan — Naik: ' . (int) $ringkas['naik']
                . ' | Tinggal: ' . (int) $ringkas['tinggal']
                . ' | Pindah: ' . (int) $ringkas['pindah']
                . ' | Dikeluarkan: ' . (int) $ringkas['keluar']
                . ' | Dilewati/Gagal: ' . (int) $ringkas['gagal'] . '</p>';
            $html = PdfHelper::buildTemplate($judul, $content, $meta, 'landscape');
            PdfHelper::download($html, $filename, 'landscape');
        }

        ExcelHelper::download($headers, $laporan['rows'], $filename, $judul, $meta);
    }
}
