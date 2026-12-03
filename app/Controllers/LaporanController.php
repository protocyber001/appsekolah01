<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LaporanController — Controller untuk semua modul laporan
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani:
 * - View halaman laporan (index, siswa, absensi, nilai, spp)
 * - Preview PDF
 * - Export (PDF, Excel, CSV)
 * - API untuk filter dinamis
 * ═══════════════════════════════════════════════════════════════════════════
*/

class LaporanController extends Controller
{
    /**
     * GET /laporan — Halaman utama laporan
*/
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
// ────────────────────────────────────────────────────────
        // Handle redirect_to parameter dari Quick Filter form
        // ────────────────────────────────────────────────────────
        $redirectTo = $this->getQuery('redirect_to', '');
        if ($redirectTo) {
        // Validasi redirect_to value
            $validRedirects = ['siswa', 'absensi', 'nilai', 'spp'];
            if (!in_array($redirectTo, $validRedirects)) {
                $redirectTo = '';
            } else {
    // Build query string untuk preserved filter parameters
                $filterParams = [
                'tahun_ajaran_id' => $this->getQuery('tahun_ajaran_id', ''),
                'kelas_id' => $this->getQuery('kelas_id', ''),
                ];
                // Remove empty parameters
                $filterParams = array_filter($filterParams, function ($v) {
                    return $v !== '';
                });
    // Redirect to respective laporan page with filters
                $queryString = http_build_query($filterParams);
                $redirectUrl = url('/laporan/'
                    . $redirectTo)
                    . ($queryString ? '?'
                    . $queryString : '');
                header('Location: ' . $redirectUrl);
                exit;
            }
        }

        $user = $this->authUser();
        $model = new LaporanModel();
        $tahunAjaranList = $model->getTahunAjaranList();
        $kelasList = $model->getKelasList($user['role'] === 'guru' ? $this->getGuruId() : null);
        $this->view('laporan/index', [
            'tahunAjaranList' => $tahunAjaranList,
            'kelasList' => $kelasList,
            'authUser' => $user,
            'breadcrumbs' => [
                ['label' => 'Laporan', 'url' => null]
            ]
        ], ['laporan']);
    }

    /**
     * GET /laporan/siswa — Laporan data siswa (dengan pagination)
*/
    public function siswa(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $format = $this->getQuery('format', '');
        $page = (int)$this->getQuery('page', 1);
        $filter = [
            'kelas_id' => (int)$this->getQuery('kelas_id', 0),
            'tahun_ajaran_id' => (int)$this->getQuery('tahun_ajaran_id', 0),
            'jenis_kelamin' => $this->getQuery('jenis_kelamin', ''),
            'siswa_id' => (int)$this->getQuery('siswa_id', 0),
        ];
// ────────────────────────────────────────────────────────
        // Validasi Export — Tahun Ajaran & Kelas Wajib Dipilih
        // ────────────────────────────────────────────────────────
        if (!empty($format)) {
            if (empty($filter['tahun_ajaran_id']) || empty($filter['kelas_id'])) {
                http_response_code(400);
                $this->view('errors/validation', [
                    'message' => '❌ Tahun Ajaran dan Kelas WAJIB dipilih sebelum export.',
                    'backUrl' => url('/laporan/siswa?' . http_build_query([]))
                ]);
                return;
            }
        }

        $model = new LaporanModel();
// Untuk export, ambil semua data (tanpa pagination)
        if ($format === 'pdf' || $format === 'excel' || $format === 'csv') {
            $laporan = $model->getSiswaReport($filter);
        } else {
        // Untuk view normal, gunakan pagination
            $paginatedResult = $model->getSiswaReportPaginated($filter, $page, 30);
            $laporan = $paginatedResult['data'];
            $pagination = $paginatedResult;
        }

        $stats = $model->getSiswaStats($filter);
        $tahunAjaranList = $model->getTahunAjaranList();
        $kelasList = $model->getKelasList(
            $this->authUser()['role'] === 'guru' ? $this->getGuruId() : null
        );
// ─────────────────────────────────────────────────────────
        // Export handling (BEFORE rendering view)
        // ─────────────────────────────────────────────────────────
        if ($format === 'pdf') {
// Format data untuk match dengan headers
            $formatData = array_map(function ($row) {

                return [
                    $row['nis'] ?? '',
                    $row['nama_lengkap'] ?? '',
                    $row['nama_kelas'] ?? '',
                    ($row['jenis_kelamin'] === 'L')
                        ? 'Laki-laki'
                        : (($row['jenis_kelamin'] === 'P') ? 'Perempuan' : ''),
                    !empty($row['tanggal_lahir'])
                        ? date('d/m/Y', strtotime($row['tanggal_lahir']))
                        : '',
                    $row['alamat'] ?? '',
                    $row['no_hp_ortu'] ?? '',
                ];
            }, $laporan);
                        $tableHtml = $this->buildTableHtml(
                            ['No',
                            'NIS',
                            'Nama Siswa',
                            'Kelas',
                            'JK',
                            'Tgl Lahir',
                            'Alamat',
                            'No HP Ortu'],
                            $formatData,
                        );
                        $html = PdfHelper::buildTemplate(
                            'Laporan Data Siswa',
                            $tableHtml,
                            $this->buildMeta(
                                'Laporan Data Siswa',
                                $filter
                            ),
                        );
            PdfHelper::download($html, 'laporan-siswa-' . date('Ymd'));
        }

        if ($format === 'excel') {
            $rows = ExcelHelper::formatSiswaRows($laporan);
                        ExcelHelper::download(
                            ['No',
                            'NIS',
                            'Nama Siswa',
                            'Kelas',
                            'JK',
                            'Tgl Lahir',
                            'Alamat',
                            'No HP Ortu'],
                            $rows,
                            'laporan-siswa',
                            'Laporan Data Siswa',
                            $this->buildMeta('Laporan Data Siswa', $filter),
                        );
        }

        if ($format === 'csv') {
            $rows = ExcelHelper::formatSiswaRows($laporan);
                        ExcelHelper::downloadCsv(
                            ['No',
                            'NIS',
                            'Nama Siswa',
                            'Kelas',
                            'JK',
                            'Tgl Lahir',
                            'Alamat',
                            'No HP Ortu'],
                            $rows,
                            'laporan-siswa',
                        );
        }

        // Default: render view
        $this->view('laporan/siswa', [
            'laporan' => $laporan,
            'stats' => $stats,
            'filter' => $filter,
            'pagination' => $pagination ?? null,
            'kelasList' => $kelasList,
            'tahunAjaranList' => $tahunAjaranList,
            'authUser' => $this->authUser(),
            'breadcrumbs' => [
                ['label' => 'Laporan', 'url' => url('/laporan')],
                ['label' => 'Laporan Siswa', 'url' => null]
            ]
        ], ['laporan']);
    }

    /**
     * GET /laporan/absensi — Laporan absensi
*/
    public function absensi(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $model = new LaporanModel();
// Get tahun ajaran list dan default tahun ajaran aktif
        $tahunAjaranList = $model->getTahunAjaranList();
        $activeTahunAjaran = $model->getActiveTahunAjaran();
        $defaultTahunAjaranId = $activeTahunAjaran['id'] ?? 0;
        $format = $this->getQuery('format', '');
        $filter = [
            'tahun_ajaran_id' => (int)$this->getQuery('tahun_ajaran_id', $defaultTahunAjaranId),
            'kelas_id' => (int)$this->getQuery('kelas_id', 0),
            'siswa_id' => (int)$this->getQuery('siswa_id', 0),
            'bulan' => (int)$this->getQuery('bulan', 0),
            'tahun' => (int)$this->getQuery('tahun', date('Y')),
            'status' => $this->getQuery('status', ''),
        ];
// ────────────────────────────────────────────────────────
        // Validasi: Tahun Ajaran & Kelas WAJIB dipilih
        // ────────────────────────────────────────────────────────
        if (empty($filter['tahun_ajaran_id'])) {
            http_response_code(400);
            $this->view('errors/validation', [
                'message' => '❌ Tahun Ajaran WAJIB dipilih.',
                'backUrl' => url('/laporan/absensi?' . http_build_query([]))
            ]);
            return;
        }

        if (!empty($format)) {
            if (empty($filter['kelas_id'])) {
                http_response_code(400);
                $this->view('errors/validation', [
                    'message' => '❌ Kelas WAJIB dipilih sebelum export.',
                    'backUrl' => url('/laporan/absensi?' . http_build_query([]))
                ]);
                return;
            }
        }

        // ────────────────────────────────────────────────────────
        // Query data HANYA jika Tahun Ajaran dan Kelas sudah dipilih
        // ────────────────────────────────────────────────────────
        $laporan = [];
        $rekap = [];
        $stats = [];
        $dataAvailable = false;
        if (!empty($filter['tahun_ajaran_id']) && !empty($filter['kelas_id'])) {
        // Get akumulasi/rekap data tanpa detail per hari (hemat memori)
            $rekap = $model->getAbsensiRekap($filter, 999999, 0);
            $stats = $model->getAbsensiStats($filter);
            $dataAvailable = true;
        }

        $kelasList = $model->getKelasList(
            $this->authUser()['role'] === 'guru' ? $this->getGuruId() : null
        );
// ─────────────────────────────────────────────────────────
        // Export handling
        // ─────────────────────────────────────────────────────────
        if ($format === 'pdf') {
// Format data untuk match dengan headers
            $formatData = array_map(function ($row) {

                return [
                    $row['nis'] ?? '',
                    $row['nama_lengkap'] ?? '',
                    $row['nama_kelas'] ?? '',
                    $row['jml_hadir'] ?? 0,
                    $row['jml_sakit'] ?? 0,
                    $row['jml_izin'] ?? 0,
                    $row['jml_alpha'] ?? 0,
                    $row['total_hari'] ?? 0,
                    ($row['persen_hadir'] ?? 0) . '%',
                ];
            }, $rekap);
                        $tableHtml = $this->buildTableHtml(
                            ['No',
                            'NIS',
                            'Nama',
                            'Kelas',
                            'Hadir',
                            'Sakit',
                            'Izin',
                            'Alpha',
                            'Total',
                            '% Hadir'],
                            $formatData,
                        );
                        $html = PdfHelper::buildTemplate(
                            'Laporan Absensi',
                            $tableHtml,
                            $this->buildMeta(
                                'Laporan Absensi',
                                $filter
                            ),
                        );
            PdfHelper::download($html, 'laporan-absensi-' . date('Ymd'));
        }

        if ($format === 'excel') {
            $rows = ExcelHelper::formatAbsensiRekapRows($rekap);
                        ExcelHelper::download(
                            ['No',
                            'NIS',
                            'Nama',
                            'Kelas',
                            'Hadir',
                            'Sakit',
                            'Izin',
                            'Alpha',
                            'Total',
                            '% Hadir'],
                            $rows,
                            'laporan-absensi',
                            'Laporan Absensi',
                            $this->buildMeta('Laporan Absensi', $filter),
                        );
        }

        if ($format === 'csv') {
            $rows = ExcelHelper::formatAbsensiRekapRows($rekap);
                        ExcelHelper::downloadCsv(
                            ['No',
                            'NIS',
                            'Nama',
                            'Kelas',
                            'Hadir',
                            'Sakit',
                            'Izin',
                            'Alpha',
                            'Total',
                            '% Hadir'],
                            $rows,
                            'laporan-absensi',
                        );
        }

        $this->view('laporan/absensi', [
            'laporan' => $laporan,
            'rekap' => $rekap,
            'stats' => $stats,
            'filter' => $filter,
            'kelasList' => $kelasList,
            'tahunAjaranList' => $tahunAjaranList,
            'activeTahunAjaran' => $activeTahunAjaran,
            'authUser' => $this->authUser(),
            'chartData' => !empty($rekap) ? htmlspecialchars(json_encode([
                'labels' => array_column($rekap, 'nama_lengkap'),
                'hadir'  => array_map(fn($r) => (int)($r['jml_hadir'] ?? 0), $rekap),
                'sakit'  => array_map(fn($r) => (int)($r['jml_sakit'] ?? 0), $rekap),
                'izin'   => array_map(fn($r) => (int)($r['jml_izin'] ?? 0), $rekap),
                'alpha'  => array_map(fn($r) => (int)($r['jml_alpha'] ?? 0), $rekap),
                'persen' => array_map(fn($r) => (float)($r['persen_hadir'] ?? 0), $rekap),
                'totals' => [
                    'hadir' => (int)($stats['total_hadir'] ?? 0),
                    'sakit' => (int)($stats['total_sakit'] ?? 0),
                    'izin'  => (int)($stats['total_izin'] ?? 0),
                    'alpha' => (int)($stats['total_alpha'] ?? 0),
                ],
            ]), ENT_QUOTES) : null,
            'extraScripts' => ['https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js'],
            'breadcrumbs' => [
                ['label' => 'Laporan', 'url' => url('/laporan')],
                ['label' => 'Laporan Absensi', 'url' => null]
            ]
        ], ['laporan', 'laporan-charts']);
    }

    /**
     * GET /laporan/nilai — Laporan nilai
*/
    public function nilai(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $format = $this->getQuery('format', '');
        $filter = [
            'kelas_id'        => (int)$this->getQuery('kelas_id', 0),
            'siswa_id'        => (int)$this->getQuery('siswa_id', 0),
            'mapel_id'        => (int)$this->getQuery('mapel_id', 0),
            'tahun_ajaran_id' => (int)$this->getQuery('tahun_ajaran_id', 0),
            'jenis'           => $this->getQuery('jenis', ''),
        ];
        $reloadMapel = (bool)$this->getQuery('reload_mapel', 0);
        $isGuru      = $this->authUser()['role'] === 'guru';
        $guruId      = $isGuru ? $this->getGuruId() : null;
        $model       = new LaporanModel();
// ────────────────────────────────────────────────────────
        // Auto-fill default filter (hanya jika belum diisi via query param)
        // ────────────────────────────────────────────────────────

        // 1. Auto-select tahun ajaran aktif (semua role)
        if (empty($filter['tahun_ajaran_id'])) {
            $activeTa = $model->getActiveTahunAjaran();
            if (!empty($activeTa)) {
                $filter['tahun_ajaran_id'] = (int)$activeTa['id'];
            }
        }

        // 2. Auto-select kelas wali kelas (hanya guru yang menjabat wali kelas)
        if ($isGuru && $guruId && empty($filter['kelas_id'])) {
            $wkModel   = new WaliKelasModel();
            $waliKelas = $wkModel->getWaliKelasForGuru($guruId, $filter['tahun_ajaran_id'] ?: 0);
            if ($waliKelas) {
                $filter['kelas_id'] = (int)$waliKelas['kelas_id'];
            }
        }

        // 3. Build mapelList sekarang (sebelum auto-fill mapel_id)
        //    Guru → jadwal_pelajaran (tampil walau belum ada nilai)
        //    Admin → nilai_siswa (behaviour lama)
        $mapelList = ($isGuru && $guruId && !empty($filter['kelas_id']))
            ? $model->getMapelByKelasAndGuru(
                $filter['kelas_id'],
                $filter['tahun_ajaran_id'] ?: null,
                $guruId
            )
            : $model->getMapelByKelas(
                $filter['kelas_id'] ?: null,
                $filter['tahun_ajaran_id'] ?: null
            );
// 4. Auto-select mapel pertama yang diampu guru (jika belum dipilih & bukan reload mapel)
        if (
            $isGuru
            && $guruId
            && empty($filter['mapel_id'])
            && !empty($filter['kelas_id'])
            && !$reloadMapel
        ) {
            if (!empty($mapelList)) {
                $filter['mapel_id'] = (int)$mapelList[0]['id'];
            }
        }

        // Cek apakah semua filter wajib sudah dipilih
        // (juga batalkan jika ini hanya reload untuk memperbarui daftar mapel)
        $hasRequiredFilters = !$reloadMapel
                           && !empty($filter['tahun_ajaran_id'])
                           && !empty($filter['kelas_id'])
                           && !empty($filter['mapel_id']);
// ────────────────────────────────────────────────────────
        // Validasi Export — Tahun Ajaran, Kelas & Mapel Wajib Dipilih
        // ────────────────────────────────────────────────────────
        if (!empty($format)) {
            if (!$hasRequiredFilters) {
                http_response_code(400);
                $this->view('errors/validation', [
                    'message' => '❌ Tahun Ajaran, Kelas, dan Mata Pelajaran WAJIB dipilih '
                        . 'sebelum export.',
                    'backUrl' => url('/laporan/nilai?' . http_build_query([]))
                ]);
                return;
            }
        }

        // Hanya query data jika semua filter wajib sudah dipilih
        $laporan = $hasRequiredFilters ? $model->getNilaiReportPivoted($filter) : [];
        $rekap   = $hasRequiredFilters ? $model->getNilaiRekap($filter) : [];
        $stats   = $hasRequiredFilters ? $model->getNilaiStats($filter) : [];
        $tahunAjaranList = $model->getTahunAjaranList();
        $kelasList       = $model->getKelasList($guruId);
// $mapelList sudah di-build di step 3

        // ─────────────────────────────────────────────────────────
        // Export handling
        // ─────────────────────────────────────────────────────────
        if ($format === 'pdf') {
// Format data untuk match dengan headers
            $formatData = array_map(function ($row) {

                $lulus = $row['lulus'] ? 'Lulus' : 'Belum';
                return [
                    $row['nis'] ?? '',
                    $row['nama_lengkap'] ?? '',
                    $row['nama_kelas'] ?? '',
                    $row['nama_mapel'] ?? '',
                    $row['nilai_uh'] > 0 ? number_format((float)$row['nilai_uh'], 2) : '-',
                    $row['nilai_uts'] > 0 ? number_format((float)$row['nilai_uts'], 2) : '-',
                    $row['nilai_uas'] > 0 ? number_format((float)$row['nilai_uas'], 2) : '-',
                    $row['nilai_tugas'] > 0 ? number_format((float)$row['nilai_tugas'], 2) : '-',
                    $row['nilai_praktik'] > 0
                        ? number_format((float)$row['nilai_praktik'], 2)
                        : '-',
                    number_format((float)($row['nilai_rata'] ?? 0), 1),
                    $lulus,
                ];
            }, $laporan);
                        $tableHtml = $this->buildTableHtml(
                            ['No',
                            'NIS',
                            'Nama',
                            'Kelas',
                            'Mapel',
                            'UH',
                            'UTS',
                            'UAS',
                            'Tugas',
                            'Praktik',
                            'Rata-rata',
                            'Status'],
                            $formatData,
                        );
                        $html = PdfHelper::buildTemplate(
                            'Laporan Nilai',
                            $tableHtml,
                            $this->buildMeta(
                                'Laporan Nilai',
                                $filter
                            ),
                            'landscape',
                        );
            PdfHelper::download($html, 'laporan-nilai-' . date('Ymd'), 'landscape');
        }

        if ($format === 'excel') {
            $rows = ExcelHelper::formatNilaiRows($laporan);
                        ExcelHelper::download(
                            ['No',
                            'NIS',
                            'Nama',
                            'Kelas',
                            'Mapel',
                            'UH',
                            'UTS',
                            'UAS',
                            'Tugas',
                            'Praktik',
                            'Rata-rata',
                            'Status'],
                            $rows,
                            'laporan-nilai',
                            'Laporan Nilai',
                            $this->buildMeta('Laporan Nilai', $filter),
                        );
        }

        if ($format === 'csv') {
            $rows = ExcelHelper::formatNilaiRows($laporan);
                        ExcelHelper::downloadCsv(
                            ['No',
                            'NIS',
                            'Nama',
                            'Kelas',
                            'Mapel',
                            'UH',
                            'UTS',
                            'UAS',
                            'Tugas',
                            'Praktik',
                            'Rata-rata',
                            'Status'],
                            $rows,
                            'laporan-nilai',
                        );
        }

        $this->view('laporan/nilai', [
            'laporan'             => $laporan,
            'rekap'               => $rekap,
            'stats'               => $stats,
            'filter'              => $filter,
            'kelasList'           => $kelasList,
            'tahunAjaranList'     => $tahunAjaranList,
            'mapelList'           => $mapelList,
            'hasRequiredFilters'  => $hasRequiredFilters,
            'authUser'            => $this->authUser(),
            'chartData'           => ($hasRequiredFilters
                && !empty($laporan)) ? htmlspecialchars(json_encode([
                'labels'        => array_column($laporan, 'nama_lengkap'),
                'nilai_rata'    => array_map(fn($r) => (float)($r['nilai_rata'] ?? 0), $laporan),
                'nilai_uh'      => array_map(fn($r) => (float)($r['nilai_uh'] ?? 0), $laporan),
                'nilai_uts'     => array_map(fn($r) => (float)($r['nilai_uts'] ?? 0), $laporan),
                'nilai_uas'     => array_map(fn($r) => (float)($r['nilai_uas'] ?? 0), $laporan),
                'nilai_tugas'   => array_map(fn($r) => (float)($r['nilai_tugas'] ?? 0), $laporan),
                'nilai_praktik' => array_map(fn($r) => (float)($r['nilai_praktik'] ?? 0), $laporan),
                'stats' => [
                    'rata'        => (float)($stats['rata_kelas'] ?? 0),
                    'tertinggi'   => (float)($stats['nilai_tertinggi'] ?? 0),
                    'terendah'    => (float)($stats['nilai_terendah'] ?? 0),
                    'lulus'       => (int)($stats['jumlah_lulus'] ?? 0),
                    'tidak_lulus' => (int)($stats['jumlah_tidak_lulus'] ?? 0),
                ],
            ]), ENT_QUOTES) : null,
            'extraScripts'        => ['https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart '
                . '.min.js'],
            'breadcrumbs'         => [
                ['label' => 'Laporan', 'url' => url('/laporan')],
                ['label' => 'Laporan Nilai', 'url' => null]
            ]
        ], ['laporan', 'laporan-charts']);
    }

    /**
     * GET /laporan/nilai/raport/{siswa_id} — Tampilkan raport siswa lengkap
*/
    public function nilaiRaport(int $siswaId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $tahunAjaranId = (int)$this->getQuery('tahun_ajaran_id', 0);
        $kelasId = (int)$this->getQuery('kelas_id', 0);
        $mapelId = (int)$this->getQuery('mapel_id', 0);
        $model = new LaporanModel();
// Ambil data siswa
        $siswa = $model->rawQuery("
            SELECT s.id, s.nis, u.nama_lengkap, u.jenis_kelamin, u.tanggal_lahir
            FROM siswa s
            JOIN users u ON u.id = s.user_id
            WHERE s.id = :siswa_id AND s.deleted_at IS NULL
            LIMIT 1
        ", [':siswa_id' => $siswaId]);
        if (empty($siswa)) {
            http_response_code(404);
            $this->view('errors/404', [
                'message' => 'Data siswa tidak ditemukan',
                'backUrl' => url('/laporan/nilai')
            ]);
            return;
        }

        $siswaData = $siswa[0];
// Ambil raport lengkap siswa
        $raport = $model->getNilaiRaportBySiswa($siswaId, $tahunAjaranId ?: null);
        if (empty($raport)) {
        // Siswa ditemukan tapi tidak ada data nilai
            http_response_code(200);
            $this->view('laporan/nilai_raport', [
                'siswa' => $siswaData,
                'raport' => [],
                'raportByTahun' => [],
                'raportByMapel' => [],
                'stats' => [
                    'total_mapel' => 0,
                    'rata_semua' => 0,
                    'lulus_count' => 0,
                    'tidak_lulus_count' => 0,
                ],
                'filter' => [
                    'tahun_ajaran_id' => $tahunAjaranId,
                    'kelas_id' => $kelasId,
                    'mapel_id' => $mapelId,
                ],
                'authUser' => $this->authUser(),
                'breadcrumbs' => [
                    ['label' => 'Laporan', 'url' => url('/laporan')],
                                        ['label' => 'Laporan Nilai', 'url' => url('/laporan/n '
                                            . 'ilai?' . http_build_query(
                                                ['tahun_ajaran_id' => $tahunAjaranId,
                                                'kelas_id' => $kelasId,
                                                'mapel_id' => $mapelId],
                                            ))],
                    ['label' => 'Raport ' . $siswaData['nama_lengkap'], 'url' => null]
                ]
            ], ['laporan']);
            return;
        }

        // Group nilai berdasarkan tahun ajaran & mapel
        $raportByTahun = [];
        $raportByMapel = [];
        foreach ($raport as $item) {
            $tahunKey = $item['tahun'] . '-' . $item['semester'];
            $mapelKey = $item['nama_mapel'];
            if (!isset($raportByTahun[$tahunKey])) {
                $raportByTahun[$tahunKey] = [];
            }

            if (!isset($raportByMapel[$mapelKey])) {
                $raportByMapel[$mapelKey] = [];
            }

            $raportByTahun[$tahunKey][] = $item;
            $raportByMapel[$mapelKey][] = $item;
        }

        // Hitung statistik raport
        $stats = [
            'total_mapel' => count(array_unique(array_map(function ($item) {
                return $item['mapel_id'];
            }, $raport))),
            'rata_semua' => 0,
            'lulus_count' => 0,
            'tidak_lulus_count' => 0,
        ];

        if (!empty($raport)) {
            $totalNilai = array_sum(array_map(function ($item) {
                return $item['nilai_rata'] ?? 0;
            }, $raport));
            $stats['rata_semua'] = $totalNilai / count($raport);
            $stats['lulus_count'] = count(array_filter($raport, function ($item) {
                return $item['lulus'];
            }));
            $stats['tidak_lulus_count'] = count($raport) - $stats['lulus_count'];
        }

        $this->view('laporan/nilai_raport', [
            'siswa' => $siswaData,
            'raport' => $raport,
            'raportByTahun' => $raportByTahun,
            'raportByMapel' => $raportByMapel,
            'stats' => $stats,
            'filter' => [
                'tahun_ajaran_id' => $tahunAjaranId,
                'kelas_id' => $kelasId,
                'mapel_id' => $mapelId,
            ],
            'authUser' => $this->authUser(),
            'breadcrumbs' => [
                ['label' => 'Laporan', 'url' => url('/laporan')],
                ['label' => 'Laporan Nilai', 'url' => url('/laporan/nilai?' . http_build_query(
                    ['tahun_ajaran_id' => $tahunAjaranId,
                    'kelas_id' => $kelasId,
                    'mapel_id' => $mapelId],
                ))],
                ['label' => 'Raport ' . $siswaData['nama_lengkap'], 'url' => null]
            ]
        ], ['laporan']);
    }

    /**
     * GET /laporan/nilai/detail-siswa/{siswa_id} — Detail siswa + riwayat nilai (untuk wali kelas)
*/
    public function nilaiDetailSiswa(int $siswaId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');

        $model = new LaporanModel();
        $activeTa = $model->getActiveTahunAjaran();
        if (empty($activeTa)) {
            http_response_code(404);
            $this->view('errors/404', [
                'message' => 'Tahun ajaran aktif tidak ditemukan',
                'backUrl' => url('/laporan/nilai')
            ]);
            return;
        }

        // Determine role and access level
        $isAdmin = $this->authUserRole() === 'admin';
        $isGuru = $this->authUserRole() === 'guru';
        $kelasId = null;
        $waliKelas = []; // Initialize as empty array for both roles

        // For guru: validate wali kelas and get kelasId
        if ($isGuru) {
            $guruId = $this->getGuruId();
            if (!$guruId) {
                http_response_code(403);
                $this->view('errors/403', [
                    'message' => 'Data guru tidak ditemukan',
                    'backUrl' => url('/laporan/nilai')
                ]);
                return;
            }

            $wkModel = new WaliKelasModel();
            $waliKelas = $wkModel->getWaliKelasForGuru($guruId, (int)$activeTa['id']);
            if (!$waliKelas) {
                http_response_code(403);
                $this->view('errors/403', [
                    'message' => '❌ Anda bukan wali kelas di tahun ajaran aktif. Fitur ini '
                        . 'hanya tersedia untuk wali kelas.',
                    'backUrl' => url('/laporan/nilai')
                ]);
                return;
            }
            $kelasId = (int)$waliKelas['kelas_id'];
        }
        // Get siswa data
        $siswa = $model->rawQuery("
            SELECT s.id, s.nis, u.nama_lengkap, s.jenis_kelamin, s.tanggal_lahir,
                   sk.kelas_id
            FROM siswa s
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id = :tahun_ajaran_id
            WHERE s.id = :siswa_id AND s.deleted_at IS NULL
            LIMIT 1
        ", [
            ':siswa_id' => $siswaId,
            ':tahun_ajaran_id' => $activeTa['id'],
        ]);
        if (empty($siswa)) {
            http_response_code(404);
            $this->view('errors/404', [
                'message' => 'Data siswa tidak ditemukan',
                'backUrl' => url('/laporan/nilai')
            ]);
            return;
        }

        $siswaData = $siswa[0];

        // For guru: validate siswa is in their kelas
        if ($isGuru) {
            $siswaKelasId = (int)($siswaData['kelas_id'] ?? 0);
            if ($siswaKelasId !== $kelasId) {
                http_response_code(403);
                $this->view('errors/403', [
                    'message' => '❌ Siswa tidak ada di kelas Anda',
                    'backUrl' => url('/laporan/nilai')
                ]);
                return;
            }
        }

        // For admin: fetch kelas info for display
        if ($isAdmin && !empty($siswaData['kelas_id'])) {
            $kelasData = $model->rawQuery("
                SELECT id, nama_kelas
                FROM kelas
                WHERE id = :kelas_id
                LIMIT 1
            ", [':kelas_id' => (int)$siswaData['kelas_id']]);

            if (!empty($kelasData)) {
                $waliKelas = $kelasData[0];
                $kelasId = (int)$siswaData['kelas_id'];
            }
        }

        // Ambil riwayat nilai siswa
        $nilaiHistory = $isAdmin
            ? $model->getNilaiHistoryBySiswa($siswaId)
            : $model->getNilaiHistoryBySiswaAndKelas($siswaId, $kelasId);
// Kelompok berdasarkan tahun ajaran
        $historyByTahun = [];
        $semesterList = [];
        foreach ($nilaiHistory as $item) {
            $tahunKey = $item['tahun'] . '-' . $item['semester'];
            if (!isset($historyByTahun[$tahunKey])) {
                $historyByTahun[$tahunKey] = [
                    'tahun' => $item['tahun'],
                    'semester' => $item['semester'],
                    'tahun_ajaran_id' => $item['tahun_ajaran_id'],
                    'nilaiList' => []
                ];
                $semesterList[] = $tahunKey;
            }
            $historyByTahun[$tahunKey]['nilaiList'][] = $item;
        }

        // Hitung stats per tahun ajaran
        $stats = [];
        foreach ($historyByTahun as $tahunKey => $tahunData) {
            $nilaiList = $tahunData['nilaiList'];
            $totalNilai = array_sum(array_map(function ($n) {
                return (float)($n['nilai_rata'] ?? 0);
            }, $nilaiList));
                    $lulusCount = count(array_filter($nilaiList, function ($n) {
                        return $n['lulus'];
                    }));
            $stats[$tahunKey] = [
                        'total_mapel' => count($nilaiList),
                        'rata_rata' => !empty($nilaiList) ? $totalNilai / count($nilaiList) : 0,
                        'lulus_count' => $lulusCount,
                        'tidak_lulus_count' => count($nilaiList) - $lulusCount,
            ];
        }

        // Hitung stats keseluruhan
        $allStats = [
            'total_mapel_all' => count($nilaiHistory),
            'rata_semua' => 0,
            'lulus_all' => 0,
            'tidak_lulus_all' => 0,
        ];

        if (!empty($nilaiHistory)) {
            $totalNilai = array_sum(array_map(function ($n) {
                return (float)($n['nilai_rata'] ?? 0);
            }, $nilaiHistory));
            $allStats['rata_semua'] = $totalNilai / count($nilaiHistory);
            $allStats['lulus_all'] = count(array_filter($nilaiHistory, function ($n) {
                return $n['lulus'];
            }));
            $allStats['tidak_lulus_all'] = count($nilaiHistory) - $allStats['lulus_all'];
        }

        $this->view('laporan/nilai_detail_siswa', [
            'siswa' => $siswaData,
            'waliKelas' => $waliKelas,
            'nilaiHistory' => $nilaiHistory,
            'historyByTahun' => $historyByTahun,
            'semesterList' => $semesterList,
            'stats' => $stats,
            'allStats' => $allStats,
            'authUser' => $this->authUser(),
            'breadcrumbs' => [
                ['label' => 'Laporan', 'url' => url('/laporan')],
                ['label' => 'Laporan Nilai', 'url' => url('/laporan/nilai')],
                ['label' => 'Detail ' . $siswaData['nama_lengkap'], 'url' => null]
            ]
        ], ['laporan']);
    }

    /**
     * GET /laporan/spp — Laporan SPP (Admin only)
*/
    public function spp(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $format = $this->getQuery('format', '');
        $filter = [
            'kelas_id' => (int)$this->getQuery('kelas_id', 0),
            'siswa_id' => (int)$this->getQuery('siswa_id', 0),
            'bulan' => (int)$this->getQuery('bulan', 0),
            'tahun' => (int)$this->getQuery('tahun', date('Y')),
            'status' => $this->getQuery('status', ''),
        ];
// ────────────────────────────────────────────────────────
        // Validasi Export — Kelas & Tahun Wajib Dipilih
        // ────────────────────────────────────────────────────────
        if (!empty($format)) {
            if (empty($filter['kelas_id']) || empty($filter['tahun'])) {
                http_response_code(400);
                $this->view('errors/validation', [
                    'message' => '❌ Kelas dan Tahun WAJIB dipilih sebelum export.',
                    'backUrl' => url('/laporan/spp?' . http_build_query([]))
                ]);
                return;
            }
        }

        $model = new LaporanModel();
        $laporan = $model->getSppReport($filter);
        $rekap = $model->getSppRekap($filter);
        $stats = $model->getSppStats($filter);
        $kelasList = $model->getKelasList();
// ─────────────────────────────────────────────────────────
        // Export handling
        // ─────────────────────────────────────────────────────────
        if ($format === 'pdf') {
// Format data untuk match dengan headers
            $formatData = array_map(function ($row) {

                $bulanLabel = date('M Y', strtotime($row['bulan'] ?? '2024-01-01'));
                $tglBayar = !empty($row['tgl_bayar'])
                    ? date('d/m/Y', strtotime($row['tgl_bayar']))
                    : '-';
                return [
                    $row['nis'] ?? '',
                    $row['nama_lengkap'] ?? '',
                    $row['nama_kelas'] ?? '',
                    $bulanLabel,
                    'Rp ' . number_format($row['jumlah'] ?? 0, 0, ',', '.'),
                    ucfirst($row['status'] ?? 'belum bayar'),
                    $tglBayar,
                    $row['no_kwitansi'] ?? '-',
                ];
            }, $laporan);
                        $tableHtml = $this->buildTableHtml(
                            ['No',
                            'NIS',
                            'Nama',
                            'Kelas',
                            'Bulan',
                            'Nominal',
                            'Status',
                            'Tgl Bayar',
                            'No Kwitansi'],
                            $formatData,
                        );
                        $html = PdfHelper::buildTemplate(
                            'Laporan SPP',
                            $tableHtml,
                            $this->buildMeta(
                                'Laporan SPP',
                                $filter
                            ),
                        );
            PdfHelper::download($html, 'laporan-spp-' . date('Ymd'));
        }

        if ($format === 'excel') {
            $rows = ExcelHelper::formatSppRows($laporan);
                        ExcelHelper::download(
                            ['No',
                            'NIS',
                            'Nama',
                            'Kelas',
                            'Bulan',
                            'Nominal',
                            'Status',
                            'Tgl Bayar',
                            'No Kwitansi'],
                            $rows,
                            'laporan-spp',
                            'Laporan SPP',
                            $this->buildMeta(
                                'Laporan SPP',
                                $filter
                            ),
                        );
        }

        if ($format === 'csv') {
            $rows = ExcelHelper::formatSppRows($laporan);
                        ExcelHelper::downloadCsv(
                            ['No',
                            'NIS',
                            'Nama',
                            'Kelas',
                            'Bulan',
                            'Nominal',
                            'Status',
                            'Tgl Bayar',
                            'No Kwitansi'],
                            $rows,
                            'laporan-spp',
                        );
        }

        $this->view('laporan/spp', [
            'laporan' => $laporan,
            'rekap' => $rekap,
            'stats' => $stats,
            'filter' => $filter,
            'kelasList' => $kelasList,
            'authUser' => $this->authUser(),
            'chartData' => htmlspecialchars(json_encode([
                'labels'      => array_column($rekap, 'nama_lengkap'),
                'tunggakan'   => array_map(fn($r) => (float)($r['tunggakan'] ?? 0), $rekap),
                'total_bayar' => array_map(fn($r) => (float)($r['total_bayar'] ?? 0), $rekap),
                'totals' => [
                    'lunas'           => (int)($stats['jumlah_siswa_lunas'] ?? 0),
                    'belum'           => (int)($stats['jumlah_siswa_belum'] ?? 0),
                    'persen_lunas'    => (float)($stats['persen_lunas'] ?? 0),
                    'total_terbayar'  => (float)($stats['total_terbayar'] ?? 0),
                    'total_tunggakan' => (float)($stats['total_tunggakan'] ?? 0),
                ],
            ]), ENT_QUOTES),
            'extraScripts' => ['https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js'],
            'breadcrumbs' => [
                ['label' => 'Laporan', 'url' => url('/laporan')],
                ['label' => 'Laporan SPP', 'url' => null]
            ]
        ], ['laporan', 'laporan-charts']);
    }

    /**
     * GET /laporan/siswa/print — Preview PDF siswa
*/
    public function printSiswa(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $filter = [
            'kelas_id' => (int)$this->getQuery('kelas_id', 0),
            'tahun_ajaran_id' => (int)$this->getQuery('tahun_ajaran_id', 0),
            'jenis_kelamin' => $this->getQuery('jenis_kelamin', ''),
            'siswa_id' => (int)$this->getQuery('siswa_id', 0),
        ];
        $model = new LaporanModel();
        $laporan = $model->getSiswaReport($filter);
// Format data untuk match dengan headers
        $formatData = array_map(function ($row) {

            return [
                $row['nis'] ?? '',
                $row['nama_lengkap'] ?? '',
                $row['nama_kelas'] ?? '',
                ($row['jenis_kelamin'] === 'L')
                    ? 'Laki-laki'
                    : (($row['jenis_kelamin'] === 'P') ? 'Perempuan' : ''),
                !empty($row['tanggal_lahir'])
                    ? date('d/m/Y', strtotime($row['tanggal_lahir']))
                    : '',
                $row['alamat'] ?? '',
                $row['no_hp_ortu'] ?? '',
            ];
        }, $laporan);
                $tableHtml = $this->buildTableHtml(
                    ['No',
                    'NIS',
                    'Nama Siswa',
                    'Kelas',
                    'JK',
                    'Tgl Lahir',
                    'Alamat',
                    'No HP Ortu'],
                    $formatData,
                );
                $html = PdfHelper::buildTemplate(
                    'Laporan Data Siswa',
                    $tableHtml,
                    $this->buildMeta(
                        'Laporan Data Siswa',
                        $filter
                    ),
                );
        PdfHelper::preview($html, 'laporan-siswa-' . date('Ymd'));
    }

    /**
     * GET /laporan/absensi/print — Preview PDF absensi
*/
    public function printAbsensi(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $filter = [
            'kelas_id' => (int)$this->getQuery('kelas_id', 0),
            'siswa_id' => (int)$this->getQuery('siswa_id', 0),
            'bulan' => (int)$this->getQuery('bulan', 0),
            'tahun' => (int)$this->getQuery('tahun', date('Y')),
            'status' => $this->getQuery('status', ''),
        ];
        $model = new LaporanModel();
        $rekap = $model->getAbsensiRekap($filter);
// Format data untuk match dengan headers
        $formatData = array_map(function ($row) {

            return [
                $row['nis'] ?? '',
                $row['nama_lengkap'] ?? '',
                $row['nama_kelas'] ?? '',
                $row['jml_hadir'] ?? 0,
                $row['jml_sakit'] ?? 0,
                $row['jml_izin'] ?? 0,
                $row['jml_alpha'] ?? 0,
                $row['total_hari'] ?? 0,
                ($row['persen_hadir'] ?? 0) . '%',
            ];
        }, $rekap);
                $tableHtml = $this->buildTableHtml(
                    ['No',
                    'NIS',
                    'Nama',
                    'Kelas',
                    'Hadir',
                    'Sakit',
                    'Izin',
                    'Alpha',
                    'Total',
                    '% Hadir'],
                    $formatData,
                );
                $html = PdfHelper::buildTemplate(
                    'Laporan Absensi',
                    $tableHtml,
                    $this->buildMeta(
                        'Laporan Absensi',
                        $filter
                    ),
                );
        PdfHelper::preview($html, 'laporan-absensi-' . date('Ymd'));
    }

    /**
     * GET /laporan/nilai/print — Preview PDF nilai
*/
    public function printNilai(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $filter = [
            'kelas_id' => (int)$this->getQuery('kelas_id', 0),
            'siswa_id' => (int)$this->getQuery('siswa_id', 0),
            'mapel_id' => (int)$this->getQuery('mapel_id', 0),
            'tahun_ajaran_id' => (int)$this->getQuery('tahun_ajaran_id', 0),
            'semester' => (int)$this->getQuery('semester', 0),
            'jenis' => $this->getQuery('jenis', ''),
        ];
        $model = new LaporanModel();
        $laporan = $model->getNilaiReport($filter);
// Format data untuk match dengan headers
        $formatData = array_map(function ($row) {

            $lulus = $row['lulus'] ? 'Lulus' : 'Belum';
            return [
                $row['nis'] ?? '',
                $row['nama_lengkap'] ?? '',
                $row['nama_kelas'] ?? '',
                $row['nama_mapel'] ?? '',
                $row['jenis'] ?? '',
                $row['nilai'] ?? 0,
                $row['semester'] ?? 0,
                $lulus,
            ];
        }, $laporan);
                $tableHtml = $this->buildTableHtml(
                    ['No',
                    'NIS',
                    'Nama',
                    'Kelas',
                    'Mapel',
                    'Jenis',
                    'Nilai',
                    'Semester',
                    'Status'],
                    $formatData,
                );
                $html = PdfHelper::buildTemplate(
                    'Laporan Nilai',
                    $tableHtml,
                    $this->buildMeta(
                        'Laporan Nilai',
                        $filter
                    ),
                );
        PdfHelper::preview($html, 'laporan-nilai-' . date('Ymd'), 'landscape');
    }

    /**
     * GET /laporan/spp/print — Preview PDF SPP
*/
    public function printSpp(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $filter = [
            'kelas_id' => (int)$this->getQuery('kelas_id', 0),
            'siswa_id' => (int)$this->getQuery('siswa_id', 0),
            'bulan' => (int)$this->getQuery('bulan', 0),
            'tahun' => (int)$this->getQuery('tahun', date('Y')),
            'status' => $this->getQuery('status', ''),
        ];
        $model = new LaporanModel();
        $laporan = $model->getSppReport($filter);
// Format data untuk match dengan headers
        $formatData = array_map(function ($row) {

            $bulanLabel = date('M Y', strtotime($row['bulan'] ?? '2024-01-01'));
            $tglBayar = !empty($row['tgl_bayar'])
                ? date('d/m/Y', strtotime($row['tgl_bayar']))
                : '-';
            return [
                $row['nis'] ?? '',
                $row['nama_lengkap'] ?? '',
                $row['nama_kelas'] ?? '',
                $bulanLabel,
                'Rp ' . number_format($row['jumlah'] ?? 0, 0, ',', '.'),
                ucfirst($row['status'] ?? 'belum bayar'),
                $tglBayar,
                $row['no_kwitansi'] ?? '-',
            ];
        }, $laporan);
                $tableHtml = $this->buildTableHtml(
                    ['No',
                    'NIS',
                    'Nama',
                    'Kelas',
                    'Bulan',
                    'Nominal',
                    'Status',
                    'Tgl Bayar',
                    'No Kwitansi'],
                    $formatData,
                );
                $html = PdfHelper::buildTemplate(
                    'Laporan SPP',
                    $tableHtml,
                    $this->buildMeta(
                        'Laporan SPP',
                        $filter
                    ),
                );
        PdfHelper::preview($html, 'laporan-spp-' . date('Ymd'));
    }

    /**
     * GET /api/laporan/siswa-by-kelas — API untuk load siswa per kelas
*/
    public function apiSiswaByKelas(): void
    {
        $this->requireAuth();
        $kelasId = (int)$this->getQuery('kelas_id', 0);
        $model = new LaporanModel();
        if ($kelasId === 0) {
            $this->json(['success' => true, 'data' => []]);
            return;
        }

        $siswa = $model->getSiswaByKelas($kelasId);
        $this->json(['success' => true, 'data' => $siswa]);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // PRIVATE HELPERS
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Build HTML table dari data untuk PDF
     *
     * @param array $headers
     * @param array $rows
     * @param string $title
     *
     * @return string HTML string
     */
    private function buildTableHtml(array $headers, array $rows, string $title = ''): string
    {
        $html = '<table>';
        $html .= '<thead><tr>';
        $numHeaders = count($headers);
        foreach ($headers as $header) {
            $html .= '<th>' . htmlspecialchars($header, ENT_QUOTES, 'UTF-8') . '</th>';
        }

        $html .= '</tr></thead>';
        $html .= '<tbody>';
        foreach ($rows as $rowIdx => $row) {
            $html .= '<tr>';
            $cellCount = 0;
        // Nomor urut otomatis
            $html .= '<td>' . ($rowIdx + 1) . '</td>';
            $cellCount++;
        // Data cells
            if (is_array($row)) {
                foreach ($row as $cell) {
                    $value = is_numeric($cell)
                        ? $cell
                        : htmlspecialchars((string)$cell, ENT_QUOTES, 'UTF-8');
                    $html .= '<td>' . $value . '</td>';
                    $cellCount++;
                }
            }

            // Fill remaining cells dengan empty td jika kurang
            while ($cellCount < $numHeaders) {
                $html .= '<td></td>';
                $cellCount++;
            }

            $html .= '</tr>';
        }

        $html .= '</tbody>';
        $html .= '</table>';
        return $html;
    }

    /**
     * Build metadata untuk footer PDF/Excel
     *
     * @param string $judulLaporan
     * @param array $filter Filter dengan tahun_ajaran_id atau tahun
     *
     * @return array
     */
    private function buildMeta(string $judulLaporan, array $filter = []): array
    {
        // Ambil tahun ajaran dari database jika ada tahun_ajaran_id di filter
        $tahunAjaranText = '2024/2025';
// default

        if (!empty($filter['tahun_ajaran_id'])) {
            $model = new LaporanModel();
            $tahunAjaranList = $model->getTahunAjaranList();
            foreach ($tahunAjaranList as $ta) {
                if ($ta['id'] == $filter['tahun_ajaran_id']) {
                    $tahunAjaranText = $ta['tahun'] ?? '2024/2025';
                    break;
                }
            }
        } elseif (!empty($filter['tahun'])) {
        // Untuk laporan absensi dan spp yang hanya punya tahun (tahun fiskal)
            $tahunAjaranText = (int)$filter['tahun'] . '/' . ((int)$filter['tahun'] + 1);
        }

        return [
            'sekolah' => APP_NAME ?? 'Sekolah',
            'judul' => $judulLaporan,
            'dicetak_oleh' => $this->authUser()['nama_lengkap'] ?? 'Admin',
            'tanggal_cetak' => date('d F Y H:i'),
            'tahun' => $tahunAjaranText,
            'alamat' => 'Jl. Pendidikan No. 123',
        ];
    }

    /**
     * Get guru ID dari user_id (untuk filter kelas guru)
     *
     * @return ?int
     */
    private function getGuruId(): ?int
    {
        if (!$this->authUser()) {
            return null;
        }

        $model = new GuruModel();
        $guru = $model->getByUserId($this->authUser()['id']);
        return $guru['id'] ?? null;
    }

    /**
     * Shortcut untuk role check
     *
     * @param string ...$roles
     *
     * @return void
     */
    private function requireAdminOrGuru(): void
    {
        $this->requireRole('admin', 'guru');
    }
}
