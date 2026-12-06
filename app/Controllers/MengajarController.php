<?php

/**
 * ════════════════════════════════════════════════════════════════════════════
 * MengajarController — Riwayat Sesi Mengajar & Export Laporan
 * ════════════════════════════════════════════════════════════════════════════
 * Akses:
 * - Admin            → lihat semua sesi
 * - Kepala sekolah   → user yang dipilih admin di Pengaturan
 *                      (key: kepala_sekolah_user_id) → lihat semua sesi
 * - Guru             → hanya sesi miliknya sendiri
 * - Siswa / Ortu     → tidak ada akses
 *
 * Export: PDF (dompdf), Excel (PhpSpreadsheet), DOC (HTML→Word).
 * ════════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../Core/Controller.php';
require_once __DIR__ . '/../Models/MengajarModel.php';
require_once __DIR__ . '/../Models/JadwalModel.php';
require_once __DIR__ . '/../Models/PengaturanModel.php';
require_once __DIR__ . '/../Helpers/PdfHelper.php';
require_once __DIR__ . '/../Helpers/ExcelHelper.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class MengajarController extends Controller
{
    private MengajarModel $model;

    public function __construct()
    {
        $this->applyMiddleware([new AuthMiddleware()]);
        $this->model = new MengajarModel();
    }

    /**
     * Halaman riwayat sesi mengajar.
     * Route: GET /mengajar
     */
    public function index(): void
    {
        $akses = $this->resolveAkses();
        if ($akses === null) {
            $this->redirect('/dashboard');
        }

        $filter = $this->bacaFilter();
        if (!$akses['can_see_all']) {
            $filter['guru_id'] = $akses['guru_id'];
        }

        $riwayat = $this->model->getRiwayat($filter);

        $guruList = [];
        if ($akses['can_see_all']) {
            $guruModel = new GuruModel();
            $guruList = $guruModel->getAllGuru();
        }

        $this->view('mengajar/index', [
            'title' => 'Riwayat Sesi Mengajar',
            'riwayat' => $riwayat,
            'filter' => $filter,
            'guruList' => $guruList,
            'canSeeAll' => $akses['can_see_all'],
        ]);
    }

    /**
     * Detail satu sesi mengajar (materi, kehadiran siswa, foto ruangan).
     * Route: GET /mengajar/{id}
     */
    public function show(int $id): void
    {
        $akses = $this->resolveAkses();
        if ($akses === null) {
            $this->redirect('/dashboard');
        }

        $sesi = $this->model->getDetail($id);
        if (!$sesi) {
            $_SESSION['flash_error'] = 'Sesi mengajar tidak ditemukan.';
            $this->redirect('/mengajar');
        }

        if (!$akses['can_see_all'] && (int) $sesi['guru_id'] !== $akses['guru_id']) {
            $_SESSION['flash_error'] = 'Anda tidak berhak melihat sesi ini.';
            $this->redirect('/mengajar');
        }

        $siswaList = $this->model->getSesiSiswa($id);

        $this->view('mengajar/show', [
            'title' => 'Detail Sesi Mengajar',
            'sesi' => $sesi,
            'siswaList' => $siswaList,
        ]);
    }

    /**
     * Export riwayat sesi mengajar ke PDF / Excel / DOC.
     * Route: GET /mengajar/export?format=pdf|excel|doc
     */
    public function export(): void
    {
        $akses = $this->resolveAkses();
        if ($akses === null) {
            $this->redirect('/dashboard');
        }

        $filter = $this->bacaFilter();
        if (!$akses['can_see_all']) {
            $filter['guru_id'] = $akses['guru_id'];
        }

        $riwayat = $this->model->getRiwayat($filter, 1000);
        $format = strtolower((string) $this->getQuery('format', 'pdf'));
        if (!in_array($format, ['pdf', 'excel', 'doc'], true)) {
            $format = 'pdf';
        }

        $meta = $this->buildMeta($filter);
        $fileBase = 'riwayat-sesi-mengajar-' . date('Ymd');

        if ($format === 'excel') {
            ExcelHelper::download(
                $this->headersExcel(),
                $this->rowsExcel($riwayat),
                $fileBase,
                $meta['judul'],
                $meta
            );

            return;
        }

        $html = $this->buildHtmlLaporan($riwayat, $meta);
        if ($format === 'doc') {
            header('Content-Type: application/msword; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $fileBase . '.doc"');
            header('Cache-Control: no-store');
            echo $html;
            exit;
        }

        PdfHelper::download($html, $fileBase, 'landscape');
    }

    /**
     * Tentukan cakupan akses user saat ini.
     * Return null bila tidak berhak (bukan admin/guru/kepsek).
     *
     * @return array{can_see_all: bool, guru_id: int, user_id: int}|null
     */
    private function resolveAkses(): ?array
    {
        $role = $this->authUserRole() ?? '';
        $userId = (int) ($this->authUserId() ?? 0);
        if ($role !== 'admin' && $role !== 'guru') {
            return null;
        }

        $pengaturanModel = new PengaturanModel();
        $kepsekId = (int) ($pengaturanModel->getValue('kepala_sekolah_user_id') ?? 0);
        if ($role === 'admin' || ($kepsekId > 0 && $kepsekId === $userId)) {
            return ['can_see_all' => true, 'guru_id' => 0, 'user_id' => $userId];
        }

        $jadwalModel = new JadwalModel();
        $guruId = (int) ($jadwalModel->getGuruIdByUserId($userId) ?: 0);
        if ($guruId <= 0) {
            return null;
        }

        return ['can_see_all' => false, 'guru_id' => $guruId, 'user_id' => $userId];
    }

    /**
     * Baca filter dari query string (guru_id, kelas_id, tanggal_mulai, tanggal_akhir).
     *
     * @return array<string, mixed>
     */
    private function bacaFilter(): array
    {
        $tanggalMulai = (string) $this->getQuery('tanggal_mulai', '');
        $tanggalAkhir = (string) $this->getQuery('tanggal_akhir', '');
        if ($tanggalMulai !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) {
            $tanggalMulai = '';
        }
        if ($tanggalAkhir !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalAkhir)) {
            $tanggalAkhir = '';
        }

        return [
            'guru_id' => (int) $this->getQuery('guru_id', 0),
            'kelas_id' => (int) $this->getQuery('kelas_id', 0),
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_akhir' => $tanggalAkhir,
        ];
    }

    /**
     * Meta laporan: nama & alamat sekolah dari Pengaturan.
     *
     * @param array<string, mixed> $filter
     *
     * @return array<string, string>
     */
    private function buildMeta(array $filter): array
    {
        $pengaturanModel = new PengaturanModel();
        $periode = '';
        if ($filter['tanggal_mulai'] !== '' || $filter['tanggal_akhir'] !== '') {
            $periode = 'Periode ' . ($filter['tanggal_mulai'] ?: 'awal')
                . ' s.d. ' . ($filter['tanggal_akhir'] ?: 'sekarang');
        } else {
            $periode = 'Seluruh Periode';
        }

        return [
            'sekolah' => $pengaturanModel->getValue('nama_sekolah') ?: (APP_NAME ?? 'Sekolah'),
            'alamat' => $pengaturanModel->getValue('alamat_sekolah') ?: 'Jl. Pendidikan No. 123',
            'judul' => 'Riwayat Sesi Mengajar — ' . $periode,
            'dicetak_oleh' => $this->authUser()['nama_lengkap'] ?? 'Pengguna',
            'tanggal_cetak' => date('d F Y H:i'),
            'tahun' => date('Y'),
        ];
    }

    /**
     * Header kolom untuk export Excel.
     *
     * @return array<int, string>
     */
    private function headersExcel(): array
    {
        return [
            'No', 'Tanggal', 'Hari', 'Jam', 'Kelas', 'Mapel',
            'Guru', 'Sumber', 'Materi', 'Ringkasan',
        ];
    }

    /**
     * Baris data untuk export Excel.
     *
     * @param array<int, array<string, mixed>> $riwayat
     *
     * @return array<int, array<int, mixed>>
     */
    private function rowsExcel(array $riwayat): array
    {
        $rows = [];
        $no = 1;
        foreach ($riwayat as $r) {
            $jam = substr((string) $r['jam_mulai'], 0, 5)
                . '-' . substr((string) $r['jam_selesai'], 0, 5);
            $rows[] = [
                $no++,
                (string) $r['tanggal'],
                $this->namaHari((string) $r['tanggal']),
                $jam,
                (string) $r['nama_kelas'],
                (string) $r['nama_mapel'],
                (string) $r['nama_guru'],
                (string) $r['sumber'] === 'pengganti' ? 'Menggantikan' : 'Rutin',
                $this->materiRingkas($r),
                (string) ($r['ringkasan'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * HTML laporan untuk PDF & DOC.
     *
     * @param array<int, array<string, mixed>> $riwayat
     * @param array<string, string> $meta
     */
    private function buildHtmlLaporan(array $riwayat, array $meta): string
    {
        $rowsHtml = '';
        $no = 1;
        foreach ($riwayat as $r) {
            $sumber = (string) $r['sumber'] === 'pengganti' ? 'Menggantikan' : 'Rutin';
            $jam = substr((string) $r['jam_mulai'], 0, 5)
                . '-' . substr((string) $r['jam_selesai'], 0, 5);
            $rowsHtml .= '<tr>';
            $rowsHtml .= $this->td((string) $no++, true);
            $rowsHtml .= $this->td((string) $r['tanggal']);
            $rowsHtml .= $this->td($this->namaHari((string) $r['tanggal']));
            $rowsHtml .= $this->td($jam);
            $rowsHtml .= $this->td((string) $r['nama_kelas']);
            $rowsHtml .= $this->td((string) $r['nama_mapel']);
            $rowsHtml .= $this->td((string) $r['nama_guru']);
            $rowsHtml .= $this->td($sumber, true);
            $rowsHtml .= $this->td($this->materiRingkas($r));
            $rowsHtml .= $this->td((string) ($r['ringkasan'] ?? ''));
            $rowsHtml .= '</tr>';
        }

        if ($rowsHtml === '') {
            $kosong = 'Tidak ada data sesi mengajar pada periode ini.';
            $rowsHtml = '<tr>' . $this->td($kosong, true) . '</tr>';
        }

        $thead = '<tr>'
            . $this->th('No')
            . $this->th('Tanggal')
            . $this->th('Hari')
            . $this->th('Jam')
            . $this->th('Kelas')
            . $this->th('Mapel')
            . $this->th('Guru')
            . $this->th('Sumber')
            . $this->th('Materi')
            . $this->th('Ringkasan')
            . '</tr>';

        $content = '<table style="border-collapse: collapse; width: 100%; font-size: 10px;">'
            . '<thead>' . $thead . '</thead>'
            . '<tbody>' . $rowsHtml . '</tbody>'
            . '</table>';

        return PdfHelper::buildTemplate($meta['judul'], $content, $meta, 'landscape');
    }

    /**
     * Sel <td> tabel laporan (border hitam, isi di-escape).
     */
    private function td(string $isi, bool $center = false): string
    {
        $align = $center ? ' text-align: center;' : '';

        return '<td style="border: 1px solid #444; padding: 4px;' . $align . '">'
            . htmlspecialchars($isi, ENT_QUOTES, 'UTF-8')
            . '</td>';
    }

    /**
     * Sel <th> tabel laporan (border hitam, latar abu-abu).
     */
    private function th(string $isi): string
    {
        return '<th style="border: 1px solid #444; padding: 4px;'
            . ' background-color: #eeeeee;">'
            . $isi
            . '</th>';
    }

    /**
     * Ringkasan materi satu sesi: bab / sub bab / topik.
     *
     * @param array<string, mixed> $r
     */
    private function materiRingkas(array $r): string
    {
        $parts = array_filter([
            (string) ($r['bab'] ?? ''),
            (string) ($r['sub_bab'] ?? ''),
            (string) ($r['topik'] ?? ''),
        ], static fn ($v): bool => $v !== '');

        return implode(' / ', $parts);
    }

    /**
     * Nama hari dalam Bahasa Indonesia dari tanggal Y-m-d.
     */
    private function namaHari(string $tanggal): string
    {
        $ts = strtotime($tanggal);
        if ($ts === false) {
            return '-';
        }
        $hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        return $hariList[(int) date('w', $ts)];
    }
}
