<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LaporanDinasController — Laporan format Dinas Pendidikan
 * ═══════════════════════════════════════════════════════════════════════════
 * Menghasilkan laporan agregat yang sesuai standar pelaporan ke
 * Dinas Pendidikan: rekap siswa, akademik, dan kehadiran.
 * Akses: Admin only.
 * ═══════════════════════════════════════════════════════════════════════════
 */

class LaporanDinasController extends Controller
{
    /**
 * Default breadcrumb
*/
    private function baseBreadcrumb(): array
    {
        return [
            ['label' => 'Laporan', 'url' => url('/laporan')],
            ['label' => 'Laporan Dinas Pendidikan', 'url' => url('/laporan/dinas')],
        ];
    }

    /**
     * GET /laporan/dinas — Halaman index pilih jenis laporan
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $model = new LaporanDinasModel();
        $tahunAjaranList = $model->getTahunAjaranList();
        $activeTa = $model->getActiveTahunAjaran();

        $this->view('laporan/dinas/index', [
            'title'           => 'Laporan Dinas Pendidikan',
            'tahunAjaranList' => $tahunAjaranList,
            'activeTa'        => $activeTa,
            'authUser'        => $this->authUser(),
            'breadcrumbs'     => [
                ['label' => 'Laporan', 'url' => url('/laporan')],
                ['label' => 'Laporan Dinas', 'url' => null],
            ]
        ], ['laporan']);
    }

    // ─────────────────────────────────────────────────────────────────────
    // REKAP SISWA
    // ─────────────────────────────────────────────────────────────────────

    /**
     * GET /laporan/dinas/rekap-siswa
     */
    public function rekapSiswa(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $model = new LaporanDinasModel();
        $tahunAjaranList = $model->getTahunAjaranList();
        $activeTa = $model->getActiveTahunAjaran();
        $format = $this->getQuery('export', '');

        $tahunAjaranId = (int)$this->getQuery('tahun_ajaran_id', $activeTa['id'] ?? 0);
        $selectedTa = $tahunAjaranId ? $model->getTahunAjaranById($tahunAjaranId) : $activeTa;

        $rekap = [];
        $totals = ['laki' => 0, 'perempuan' => 0, 'total' => 0];

        if ($tahunAjaranId) {
            $rekap  = $model->getRekapSiswaPerKelas($tahunAjaranId);
            $totals = $model->getTotalSiswa($tahunAjaranId);
        }

        // ── Export ──────────────────────────────────────────────────
        if ($format === 'pdf' && $tahunAjaranId) {
            $html = $this->buildPdfRekapSiswa($rekap, $totals, $selectedTa);
            PdfHelper::download($html, 'rekap-siswa-dinas-' . date('Ymd'));
        }

        if ($format === 'excel' && $tahunAjaranId) {
            $headers = ['No', 'Kelas', 'Tingkat', 'Jurusan', 'Laki-laki', 'Perempuan', 'Total'];
            $rows = [];
            foreach ($rekap as $i => $r) {
                $rows[] = [
                    $i + 1,
                    $r['nama_kelas'],
                    $r['tingkat'],
                    $r['jurusan'] ?? '-',
                    (int)$r['laki'],
                    (int)$r['perempuan'],
                    (int)$r['total'],
                ];
            }
            // Footer total
            $rows[] = [
                '',
                'TOTAL',
                '',
                '',
                (int)$totals['laki'],
                (int)$totals['perempuan'],
                (int)$totals['total'],
            ];
            $meta = $this->buildDinasMeta('Rekap Jumlah Siswa', $selectedTa);
            ExcelHelper::download(
                $headers,
                $rows,
                'rekap-siswa-dinas',
                'Rekap Jumlah Siswa — Dinas Pendidikan',
                $meta,
            );
        }

        if ($format === 'csv' && $tahunAjaranId) {
            $headers = ['No', 'Kelas', 'Tingkat', 'Jurusan', 'Laki-laki', 'Perempuan', 'Total'];
            $rows = [];
            foreach ($rekap as $i => $r) {
                $rows[] = [
                    $i + 1,
                    $r['nama_kelas'],
                    $r['tingkat'],
                    $r['jurusan'] ?? '-',
                    (int)$r['laki'],
                    (int)$r['perempuan'],
                    (int)$r['total'],
                ];
            }
            ExcelHelper::downloadCsv($headers, $rows, 'rekap-siswa-dinas');
        }

        $this->view('laporan/dinas/rekap_siswa', [
            'title'           => 'Rekap Jumlah Siswa — Dinas Pendidikan',
            'rekap'           => $rekap,
            'totals'          => $totals,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'tahunAjaranId'   => $tahunAjaranId,
            'authUser'        => $this->authUser(),
            'extraScripts'    => ['https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js'],
            'chartData'       => !empty($rekap) ? [
                'labels'    => array_column($rekap, 'nama_kelas'),
                'laki'      => array_map(fn($r) => (int)$r['laki'], $rekap),
                'perempuan' => array_map(fn($r) => (int)$r['perempuan'], $rekap),
                'total'     => array_map(fn($r) => (int)$r['total'], $rekap),
            ] : null,
            'breadcrumbs' => array_merge($this->baseBreadcrumb(), [
                ['label' => 'Rekap Siswa', 'url' => null]
            ])
        ], ['laporan', 'laporan-dinas-charts']);
    }

    // ─────────────────────────────────────────────────────────────────────
    // REKAP AKADEMIK
    // ─────────────────────────────────────────────────────────────────────

    /**
     * GET /laporan/dinas/rekap-akademik
     */
    public function rekapAkademik(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $model = new LaporanDinasModel();
        $tahunAjaranList = $model->getTahunAjaranList();
        $activeTa = $model->getActiveTahunAjaran();
        $format = $this->getQuery('export', '');

        $tahunAjaranId = (int)$this->getQuery('tahun_ajaran_id', $activeTa['id'] ?? 0);
        $selectedTa = $tahunAjaranId ? $model->getTahunAjaranById($tahunAjaranId) : $activeTa;
        $viewMode = $this->getQuery('view_mode', 'ringkasan'); // 'ringkasan' | 'detail'

        $ringkasan = [];
        $detail = [];

        if ($tahunAjaranId) {
            $ringkasan = $model->getRingkasanAkademikPerKelas($tahunAjaranId);
            if ($viewMode === 'detail') {
                $detail = $model->getRekapAkademikPerKelas($tahunAjaranId);
            }
        }

        // ── Export ──────────────────────────────────────────────────
        if ($format === 'pdf' && $tahunAjaranId) {
            $html = $this->buildPdfRekapAkademik($ringkasan, $selectedTa);
            PdfHelper::download($html, 'rekap-akademik-dinas-' . date('Ymd'));
        }

        if ($format === 'excel' && $tahunAjaranId) {
            $headers = [
                'No',
                'Kelas',
                'Tingkat',
                'Jml Siswa',
                'Rata-rata Nilai',
                'Jml Lulus',
                'Total Nilai',
                '% Lulus',
            ];
            $rows = [];
            foreach ($ringkasan as $i => $r) {
                $persen = $r['total_nilai'] > 0
                    ? round(($r['jumlah_lulus'] / $r['total_nilai']) * 100, 1)
                    : 0;
                $rows[] = [
                    $i + 1,
                    $r['nama_kelas'],
                    $r['tingkat'],
                    (int)$r['jumlah_siswa'],
                    number_format((float)$r['rata_rata_sekolah'], 2),
                    (int)$r['jumlah_lulus'],
                    (int)$r['total_nilai'],
                    $persen . '%',
                ];
            }
            $meta = $this->buildDinasMeta('Rekap Akademik', $selectedTa);
            ExcelHelper::download(
                $headers,
                $rows,
                'rekap-akademik-dinas',
                'Rekap Akademik — Dinas Pendidikan',
                $meta,
            );
        }

        if ($format === 'csv' && $tahunAjaranId) {
            $headers = ['No', 'Kelas', 'Tingkat', 'Jml Siswa', 'Rata-rata Nilai', '% Lulus'];
            $rows = [];
            foreach ($ringkasan as $i => $r) {
                $persen = $r['total_nilai'] > 0
                    ? round(($r['jumlah_lulus'] / $r['total_nilai']) * 100, 1)
                    : 0;
                $rows[] = [
                    $i + 1, $r['nama_kelas'], $r['tingkat'],
                    (int)$r['jumlah_siswa'], number_format((float)$r['rata_rata_sekolah'], 2),
                    $persen . '%',
                ];
            }
            ExcelHelper::downloadCsv($headers, $rows, 'rekap-akademik-dinas');
        }

        $this->view('laporan/dinas/rekap_akademik', [
            'title'           => 'Rekap Akademik — Dinas Pendidikan',
            'ringkasan'       => $ringkasan,
            'detail'          => $detail,
            'viewMode'        => $viewMode,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'tahunAjaranId'   => $tahunAjaranId,
            'authUser'        => $this->authUser(),
            'extraScripts'    => ['https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js'],
            'chartData'       => !empty($ringkasan) ? [
                'labels'    => array_column($ringkasan, 'nama_kelas'),
                'rata_rata' => array_map(fn($r) => (float)$r['rata_rata_sekolah'], $ringkasan),
            ] : null,
            'breadcrumbs' => array_merge($this->baseBreadcrumb(), [
                ['label' => 'Rekap Akademik', 'url' => null]
            ])
        ], ['laporan', 'laporan-dinas-charts']);
    }

    // ─────────────────────────────────────────────────────────────────────
    // REKAP KEHADIRAN
    // ─────────────────────────────────────────────────────────────────────

    /**
     * GET /laporan/dinas/rekap-kehadiran
     */
    public function rekapKehadiran(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $model = new LaporanDinasModel();
        $tahunAjaranList = $model->getTahunAjaranList();
        $activeTa = $model->getActiveTahunAjaran();
        $format = $this->getQuery('export', '');

        $tahunAjaranId = (int)$this->getQuery('tahun_ajaran_id', $activeTa['id'] ?? 0);
        $bulan = (int)$this->getQuery('bulan', 0);
        $tahun = (int)$this->getQuery('tahun', date('Y'));
        $selectedTa = $tahunAjaranId ? $model->getTahunAjaranById($tahunAjaranId) : $activeTa;

        $rekap = [];
        if ($tahunAjaranId) {
            $rekap = $model->getRekapKehadiranPerKelas(
                $tahunAjaranId,
                $bulan ?: null,
                $tahun ?: null,
            );
        }

        // ── Export ──────────────────────────────────────────────────
        if ($format === 'pdf' && $tahunAjaranId) {
            $html = $this->buildPdfRekapKehadiran($rekap, $selectedTa, $bulan, $tahun);
            PdfHelper::download($html, 'rekap-kehadiran-dinas-' . date('Ymd'));
        }

        if ($format === 'excel' && $tahunAjaranId) {
            $headers = [
                'No',
                'Kelas',
                'Tingkat',
                'Hadir',
                'Sakit',
                'Izin',
                'Alpa',
                'Total',
                '% Hadir',
            ];
            $rows = [];
            foreach ($rekap as $i => $r) {
                $rows[] = [
                    $i + 1,
                    $r['nama_kelas'],
                    $r['tingkat'],
                    (int)$r['total_hadir'],
                    (int)$r['total_sakit'],
                    (int)$r['total_izin'],
                    (int)$r['total_alpa'],
                    (int)$r['total_hari'],
                    number_format((float)$r['persen_hadir'], 1) . '%',
                ];
            }
            $meta = $this->buildDinasMeta('Rekap Kehadiran', $selectedTa);
            ExcelHelper::download(
                $headers,
                $rows,
                'rekap-kehadiran-dinas',
                'Rekap Kehadiran — Dinas Pendidikan',
                $meta,
            );
        }

        if ($format === 'csv' && $tahunAjaranId) {
            $headers = [
                'No',
                'Kelas',
                'Tingkat',
                'Hadir',
                'Sakit',
                'Izin',
                'Alpa',
                'Total',
                '% Hadir',
            ];
            $rows = [];
            foreach ($rekap as $i => $r) {
                $rows[] = [
                    $i + 1,
                    $r['nama_kelas'],
                    $r['tingkat'],
                    (int)$r['total_hadir'],
                    (int)$r['total_sakit'],
                    (int)$r['total_izin'],
                    (int)$r['total_alpa'],
                    (int)$r['total_hari'],
                    number_format((float)$r['persen_hadir'], 1) . '%',
                ];
            }
            ExcelHelper::downloadCsv($headers, $rows, 'rekap-kehadiran-dinas');
        }

        $bulanNama = $bulan
            ? ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][$bulan]
            : 'Semua Bulan';

        $this->view('laporan/dinas/rekap_kehadiran', [
            'title'           => 'Rekap Kehadiran — Dinas Pendidikan',
            'rekap'           => $rekap,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'tahunAjaranId'   => $tahunAjaranId,
            'bulan'           => $bulan,
            'bulanNama'       => $bulanNama,
            'tahun'           => $tahun,
            'authUser'        => $this->authUser(),
            'extraScripts'    => ['https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js'],
            'chartData'       => !empty($rekap) ? [
                'labels'       => array_column($rekap, 'nama_kelas'),
                'persen_hadir' => array_map(fn($r) => (float)$r['persen_hadir'], $rekap),
                'hadir'        => array_map(fn($r) => (int)$r['total_hadir'], $rekap),
                'sakit'        => array_map(fn($r) => (int)$r['total_sakit'], $rekap),
                'izin'         => array_map(fn($r) => (int)$r['total_izin'], $rekap),
                'alpa'         => array_map(fn($r) => (int)$r['total_alpa'], $rekap),
            ] : null,
            'breadcrumbs' => array_merge($this->baseBreadcrumb(), [
                ['label' => 'Rekap Kehadiran', 'url' => null]
            ])
        ], ['laporan', 'laporan-dinas-charts']);
    }

    // ─────────────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ─────────────────────────────────────────────────────────────────────

    private function buildDinasMeta(string $judul, ?array $ta): array
    {
        $user = $this->authUser();
        return [
            'sekolah'      => defined('APP_NAME') ? APP_NAME : 'Sekolah',
            'tahun'        => $ta ? ($ta['tahun'] . ' - Sem. ' . $ta['semester']) : '-',
            'dicetak_oleh' => $user['nama'] ?? 'Admin',
            'tanggal_cetak' => date('d F Y H:i'),
            'judul'        => $judul,
        ];
    }

    /**
 * Build HTML PDF untuk Rekap Siswa
*/
    private function buildPdfRekapSiswa(array $rekap, array $totals, ?array $ta): string
    {
        $rows = '';
        foreach ($rekap as $i => $r) {
            $rows .= '<tr>
                <td align="center">' . ($i + 1) . '</td>
                <td>' . htmlspecialchars($r['nama_kelas'], ENT_QUOTES) . '</td>
                <td align="center">' . htmlspecialchars($r['tingkat'], ENT_QUOTES) . '</td>
                <td>' . htmlspecialchars($r['jurusan'] ?? '-', ENT_QUOTES) . '</td>
                <td align="center">' . (int)$r['laki'] . '</td>
                <td align="center">' . (int)$r['perempuan'] . '</td>
                <td align="center"><strong>' . (int)$r['total'] . '</strong></td>
            </tr>';
        }
        $rows .= '<tr style="background:#f2f2f2;font-weight:bold">
            <td colspan="4" align="right">JUMLAH TOTAL</td>
            <td align="center">' . (int)$totals['laki'] . '</td>
            <td align="center">' . (int)$totals['perempuan'] . '</td>
            <td align="center">' . (int)$totals['total'] . '</td>
        </tr>';

        $tableHtml = '<table style="width:100%;border-collapse:collapse;font-size:11px">
            <thead><tr style="background:#2c3e50;color:#fff">
                <th style="padding:6px;border:1px solid #aaa">No</th>
                <th style="padding:6px;border:1px solid #aaa">Kelas</th>
                <th style="padding:6px;border:1px solid #aaa">Tingkat</th>
                <th style="padding:6px;border:1px solid #aaa">Jurusan</th>
                <th style="padding:6px;border:1px solid #aaa">L</th>
                <th style="padding:6px;border:1px solid #aaa">P</th>
                <th style="padding:6px;border:1px solid #aaa">Total</th>
            </tr></thead>
            <tbody>' . $rows . '</tbody>
        </table>';
        return PdfHelper::buildTemplate(
            'Rekap Jumlah Siswa',
            $tableHtml,
            $this->buildDinasMeta('Rekap Jumlah Siswa', $ta)
        );
    }

    /**
 * Build HTML PDF untuk Rekap Akademik
*/
    private function buildPdfRekapAkademik(array $ringkasan, ?array $ta): string
    {
        $rows = '';
        foreach ($ringkasan as $i => $r) {
            $persen = $r['total_nilai'] > 0
                ? round(($r['jumlah_lulus'] / $r['total_nilai']) * 100, 1)
                : 0;
            $rows .= '<tr>
                <td align="center">' . ($i + 1) . '</td>
                <td>' . htmlspecialchars($r['nama_kelas'], ENT_QUOTES) . '</td>
                <td align="center">' . htmlspecialchars($r['tingkat'], ENT_QUOTES) . '</td>
                <td align="center">' . (int)$r['jumlah_siswa'] . '</td>
                <td align="center">' . number_format((float)$r['rata_rata_sekolah'], 2) . '</td>
                <td align="center">'
                    . (int)$r['jumlah_lulus']
                    . ' / '
                    . (int)$r['total_nilai']
                    . '</td>
                <td align="center">' . $persen . '%</td>
            </tr>';
        }
        $tableHtml = '<table style="width:100%;border-collapse:collapse;font-size:11px">
            <thead><tr style="background:#2c3e50;color:#fff">
                <th style="padding:6px;border:1px solid #aaa">No</th>
                <th style="padding:6px;border:1px solid #aaa">Kelas</th>
                <th style="padding:6px;border:1px solid #aaa">Tingkat</th>
                <th style="padding:6px;border:1px solid #aaa">Siswa</th>
                <th style="padding:6px;border:1px solid #aaa">Rata-rata</th>
                <th style="padding:6px;border:1px solid #aaa">Lulus/Total</th>
                <th style="padding:6px;border:1px solid #aaa">% Lulus</th>
            </tr></thead>
            <tbody>' . $rows . '</tbody>
        </table>';
        return PdfHelper::buildTemplate(
            'Rekap Akademik',
            $tableHtml,
            $this->buildDinasMeta('Rekap Akademik', $ta)
        );
    }

    /**
 * Build HTML PDF untuk Rekap Kehadiran
*/
    private function buildPdfRekapKehadiran(
        array $rekap,
        ?array $ta,
        int $bulan,
        int $tahun,
    ): string {
        $rows = '';
        foreach ($rekap as $i => $r) {
            $rows .= '<tr>
                <td align="center">' . ($i + 1) . '</td>
                <td>' . htmlspecialchars($r['nama_kelas'], ENT_QUOTES) . '</td>
                <td align="center">' . htmlspecialchars($r['tingkat'], ENT_QUOTES) . '</td>
                <td align="center">' . (int)$r['total_hadir'] . '</td>
                <td align="center">' . (int)$r['total_sakit'] . '</td>
                <td align="center">' . (int)$r['total_izin'] . '</td>
                <td align="center">' . (int)$r['total_alpa'] . '</td>
                <td align="center">' . (int)$r['total_hari'] . '</td>
                <td align="center">' . number_format((float)$r['persen_hadir'], 1) . '%</td>
            </tr>';
        }
        $tableHtml = '<table style="width:100%;border-collapse:collapse;font-size:11px">
            <thead><tr style="background:#2c3e50;color:#fff">
                <th style="padding:6px;border:1px solid #aaa">No</th>
                <th style="padding:6px;border:1px solid #aaa">Kelas</th>
                <th style="padding:6px;border:1px solid #aaa">Tingkat</th>
                <th style="padding:6px;border:1px solid #aaa">Hadir</th>
                <th style="padding:6px;border:1px solid #aaa">Sakit</th>
                <th style="padding:6px;border:1px solid #aaa">Izin</th>
                <th style="padding:6px;border:1px solid #aaa">Alpa</th>
                <th style="padding:6px;border:1px solid #aaa">Total</th>
                <th style="padding:6px;border:1px solid #aaa">% Hadir</th>
            </tr></thead>
            <tbody>' . $rows . '</tbody>
        </table>';
        return PdfHelper::buildTemplate(
            'Rekap Kehadiran',
            $tableHtml,
            $this->buildDinasMeta('Rekap Kehadiran', $ta)
        );
    }
}
