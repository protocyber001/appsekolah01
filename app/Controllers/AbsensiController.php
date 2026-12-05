<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * AbsensiController — CRUD Absensi Siswa
 * ═══════════════════════════════════════════════════════════════════════════
 * Role admin: full akses
 * Role guru: input absensi kelas yang diajar (jadwal pertama hari itu)
 * Role siswa/ortu: view absensi sendiri
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di file ini
 * ✓ Semua query via Model
 * ✓ Gunakan getQuery() bukan getGet()
 * ═══════════════════════════════════════════════════════════════════════════
 */
class AbsensiController extends Controller
{
    private AbsensiModel $model;
    private KelasModel $kelasModel;
    private SiswaModel $siswaModel;
    private JadwalModel $jadwalModel;
    public function __construct()
    {
        $this->model = new AbsensiModel();
        $this->kelasModel = new KelasModel();
        $this->siswaModel = new SiswaModel();
        $this->jadwalModel = new JadwalModel();
    }

    /**
     * Halaman index absensi
     * Route: GET /absensi
     */
    public function index(): void
    {
        $this->requireAuth();
        $role = $_SESSION['user']['role'];
        // Siswa/ortu redirect ke halaman sendiri
        if (in_array($role, ['siswa', 'ortu'])) {
            $this->redirect('/absensi/saya');
        }

        // Admin: tampilkan semua kelas
        // Guru: tampilkan kelas yang diajar
        $kelasList = [];
        $today = date('Y-m-d');
        $hari = $this->getNamaHari((int) date('N'));
        $tahunAjaran = $this->jadwalModel->getTahunAjaranAktif();
        if ($role === 'admin') {
            $kelasList = $this->kelasModel->getAll();
        } elseif ($role === 'guru') {
            $guruId = $this->jadwalModel->getGuruIdByUserId((int) $_SESSION['user']['id']);
            if ($guruId && !empty($tahunAjaran['id'])) {
                $jadwalHariIni = $this->jadwalModel->getByGuruDanHari(
                    $guruId,
                    $hari,
                    (int) $tahunAjaran['id'],
                );
                $kelasList = $this->extractUniqueKelasFromJadwal($jadwalHariIni);
                // Hitung jumlah siswa untuk setiap kelas
                foreach ($kelasList as &$kelas) {
                    $kelas['kapasitas'] = $this->siswaModel->countSiswaByKelas((int) $kelas['id']);
                }
            }
        }

        // Ambil statistik absensi hari ini per kelas
        $statistik = [];
        if ($tahunAjaran) {
            $statistik = $this->model->getStatistikHariIniPerKelas($today, $tahunAjaran['id']);
        }

        // Cek status absensi hari ini untuk setiap kelas
        foreach ($kelasList as &$kelas) {
            $kelas['sudah_absen'] = $this->model->sudahAbsenHariIni(
                $kelas['id'],
                $today,
                $tahunAjaran['id'] ?? 0,
            );
        }

        $this->view('absensi/index', [
            'title' => 'Absensi Siswa',
            'kelas' => $kelasList,
            'today' => $today,
            'hari' => $hari,
            'statistik' => $statistik,
            'breadcrumbs' => [
                ['label' => 'Absensi', 'url' => null],
            ],
        ], ['absensi']);
    }

    /**
     * Ambil daftar kelas unik dari jadwal guru hari ini.
     *
     * @param array $jadwalHariIni
     *
     * @return array
     */
    private function extractUniqueKelasFromJadwal(array $jadwalHariIni): array
    {
        $kelasMap = [];
        foreach ($jadwalHariIni as $jadwal) {
            $kelasId = (int) ($jadwal['kelas_id'] ?? 0);
            if ($kelasId <= 0 || isset($kelasMap[$kelasId])) {
                continue;
            }

            $kelasMap[$kelasId] = [
                'id' => $kelasId,
                'nama_kelas' => $jadwal['nama_kelas'] ?? '-',
                'tingkat' => $jadwal['tingkat'] ?? '-',
                'jurusan' => $jadwal['jurusan'] ?? '-',
                'kapasitas' => 0, // akan di-override setelah loop, diisi dari countSiswaByKelas()
            ];
        }

        return array_values($kelasMap);
    }

    /**
     * Form input absensi
     * Route: GET /absensi/kelas/{id}
     */
    public function input(int $kelasId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $role = $_SESSION['user']['role'];
        $tanggal = $this->getQuery('tanggal') ?? date('Y-m-d');
        $hari = $this->getNamaHari((int) date('N', strtotime($tanggal)));
        // Ambil data kelas
        $kelas = $this->kelasModel->findById($kelasId);
        if (!$kelas) {
            $_SESSION['flash_error'] = 'Kelas tidak ditemukan';
            $this->redirect('/absensi');
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranModel = new KelasModel();
        $tahunAjaran = $tahunAjaranModel->getTahunAjaranAktif();
        if (!$tahunAjaran) {
            $_SESSION['flash_error'] = 'Tidak ada tahun ajaran aktif';
            $this->redirect('/absensi');
        }

        // Validasi guru: harus guru jadwal pertama
        if ($role === 'guru') {
            $guruModel = new GuruModel();
            $guru = $guruModel->getByUserId($_SESSION['user']['id']);
            if (!$guru) {
                $_SESSION['flash_error'] = 'Data guru tidak ditemukan';
                $this->redirect('/absensi');
            }

            $guruJadwalPertama = $this->model->getGuruJadwalPertama(
                $kelasId,
                $hari,
                $tahunAjaran['id'],
            );
            if (!$guruJadwalPertama || $guruJadwalPertama['guru_id'] != $guru['id']) {
                $_SESSION['flash_error'] = 'Anda bukan guru jadwal pertama kelas ini pada hari '
                    . $hari;
                $this->redirect('/absensi');
            }
        }

        // Ambil daftar siswa dengan status absensi
        $siswaList = $this->model->getByKelasAndTanggal($kelasId, $tanggal, $tahunAjaran['id']);
        $sudahAbsen = $this->model->sudahAbsenHariIni($kelasId, $tanggal, $tahunAjaran['id']);
        // Ambil statistik absensi kelas hari ini
        $statistik = $this->model->getStatistikByKelasAndTanggal(
            $kelasId,
            $tanggal,
            $tahunAjaran['id'],
        );
        $this->view('absensi/input', [
            'title' => 'Input Absensi - ' . $kelas['nama_kelas'],
            'kelas' => $kelas,
            'siswa' => $siswaList,
            'tanggal' => $tanggal,
            'hari' => $hari,
            'sudahAbsen' => $sudahAbsen,
            'tahunAjaran' => $tahunAjaran,
            'statistik' => $statistik,
            'breadcrumbs' => [
                ['label' => 'Absensi', 'url' => url('/absensi')],
                ['label' => 'Input: ' . htmlspecialchars($kelas['nama_kelas']), 'url' => null],
            ],
        ], ['absensi']);
    }

    /**
     * Simpan absensi batch
     * Route: POST /absensi/kelas/{id}/simpan
     */
    public function store(int $kelasId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'guru');
        $this->validateCsrf();
        try {
            $tanggal = $this->getPost('tanggal', date('Y-m-d'));
            // Validasi tanggal tidak boleh masa depan
            if (strtotime($tanggal) > strtotime(date('Y-m-d'))) {
                if ($this->isAjaxRequest()) {
                    Response::error('Tanggal absensi tidak boleh di masa depan', 422);
                }
                $_SESSION['flash_error'] = 'Tanggal absensi tidak boleh di masa depan';
                $this->redirect("/absensi/kelas/{$kelasId}");
            }

            // Parse data absensi dari POST
            $siswaIds = $this->getPost('siswa_id', []);
            $statuses = $this->getPost('status', []);
            $keterangans = $this->getPost('keterangan', []);
            if (empty($siswaIds) || !is_array($siswaIds)) {
                if ($this->isAjaxRequest()) {
                    Response::error('Data absensi tidak valid', 422);
                }
                $_SESSION['flash_error'] = 'Data absensi tidak valid';
                $this->redirect("/absensi/kelas/{$kelasId}");
            }

            // Build array absensi
            $absensiList = [];
            foreach ($siswaIds as $index => $siswaId) {
                $absensiList[] = [
                'siswa_id' => (int) $siswaId,
                'status' => $statuses[$index] ?? 'Hadir',
                'keterangan' => $keterangans[$index] ?? '',
                ];
            }

            // Ambil tahun ajaran aktif
            $tahunAjaranModel = new KelasModel();
            $tahunAjaran = $tahunAjaranModel->getTahunAjaranAktif();
            // Simpan batch
            $success = $this->model->simpanAbsensiBatch(
                $absensiList,
                $kelasId,
                $tanggal,
                $tahunAjaran['id'],
                $_SESSION['user']['id'],
            );
            if ($success) {
                // Notifikasi ortu & wali kelas untuk tiap siswa yang diabsen
                foreach ($absensiList as $row) {
                    NotifikasiAbsensi::kirim(
                        (int) $row['siswa_id'],
                        (string) $row['status'],
                        $tanggal,
                        'Absensi Kelas',
                        '',
                        (int) $_SESSION['user']['id'],
                    );
                }
                if ($this->isAjaxRequest()) {
                    Response::success('Absensi berhasil disimpan');
                }
                $_SESSION['flash_success'] = 'Absensi berhasil disimpan';
                $this->redirect('/absensi');
            } else {
                if ($this->isAjaxRequest()) {
                    Response::error('Gagal menyimpan absensi. Silakan coba lagi.');
                }
                $_SESSION['flash_error'] = 'Gagal menyimpan absensi';
                $this->redirect("/absensi/kelas/{$kelasId}");
            }
        } catch (Exception $e) {
            error_log('Error store absensi: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal menyimpan absensi. Silakan coba lagi.');
            }
            $_SESSION['flash_error'] = 'Gagal menyimpan absensi';
            $this->redirect("/absensi/kelas/{$kelasId}");
        }
    }

    /**
     * Halaman rekap absensi
     * Route: GET /absensi/rekap
     */
    public function rekap(): void
    {
        $this->requireAuth();
        $role = $_SESSION['user']['role'];
        // Siswa/ortu tidak boleh akses rekap umum
        if (in_array($role, ['siswa', 'ortu'])) {
            $this->redirect('/absensi/saya');
        }

        // Ambil tahun ajaran aktif
        $kelasModel = new KelasModel();
        $tahunAjaranAktif = $kelasModel->getTahunAjaranAktif();
        // Ambil semua tahun ajaran untuk dropdown
        $tahunAjaranList = $kelasModel->getTahunAjaranList();
        // Filter dengan default
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', $tahunAjaranAktif['id'] ?? 0);
        // Model untuk fetch detail tahun ajaran by ID
        $tahunAjaranModel = new TahunAjaranModel();
        $kelasId = (int) $this->getQuery('kelas_id', 0);
        $bulan = (int) $this->getQuery('bulan', (int) date('n'));
        // Otomatis ke bulan saat ini (Maret = 3)
        $tahun = (int) $this->getQuery('tahun', (int) date('Y'));
        // Otomatis ke tahun saat ini (2026)
        $tipe = $this->getQuery('tipe', 'bulanan');
        // harian, bulanan, semester
        $format = $this->getQuery('format', '');
        // '' (view), 'pdf', 'excel'

        // Ambil daftar kelas
        $kelasList = [];
        if ($role === 'admin') {
            $kelasList = $this->kelasModel->getAll();
        } elseif ($role === 'guru') {
            $guruModel = new GuruModel();
            $guru = $guruModel->getByUserId($_SESSION['user']['id']);
            if ($guru) {
                $jadwalModel = new JadwalModel();
                $kelasList = $jadwalModel->getKelasByGuruId($guru['id']);
            }
        }

        // Ambil data rekap (hanya jika kelas dipilih)
        $rekapData = [];
        $tahunAjaranSelected = null;
        $kelasSelected = null;
        if ($tahunAjaranId > 0 && $kelasId > 0) {
            // Ambil info tahun ajaran yang dipilih
            $tahunAjaranSelected = $tahunAjaranModel->findById($tahunAjaranId);
            // Ambil info kelas yang dipilih
            $kelasSelected = $this->kelasModel->findById($kelasId);
            // Kelas tertentu: tampilkan detail per siswa
            if ($tipe === 'bulanan') {
                $rekapData = $this->model->getRekapBulanan(
                    $kelasId,
                    $bulan,
                    $tahun,
                    $tahunAjaranId,
                );
            } elseif ($tipe === 'semester') {
                $rekapData = $this->model->getRekapSemester($kelasId, $tahunAjaranId);
            }
        }

        // Export PDF/Excel rekap absensi (download lalu exit di dalam helper)
        if ($format !== '' && !empty($rekapData)) {
            $this->exportRekap(
                $format,
                $rekapData,
                $tipe,
                $bulan,
                $tahun,
                $tahunAjaranSelected,
                $kelasSelected,
            );
        }

        $this->view('absensi/rekap', [
            'title' => 'Rekap Absensi',
            'kelas' => $kelasList,
            'tahunAjaranList' => $tahunAjaranList,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'tahunAjaranSelected' => $tahunAjaranSelected,
            'kelasSelected' => $kelasSelected,
            'rekap' => $rekapData,
            'filter' => [
                'tahun_ajaran_id' => $tahunAjaranId,
                'kelas_id' => $kelasId,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'tipe' => $tipe,
            ],
            'breadcrumbs' => [
                ['label' => 'Absensi', 'url' => url('/absensi')],
                ['label' => 'Rekap Absensi', 'url' => null],
            ],
        ], ['absensi']);
    }

    /**
     * Export rekap absensi ke PDF atau Excel.
     * Route: GET /absensi/rekap?...&format=pdf|excel
     *
     * @param array<int, array<string, mixed>> $rekapData
     * @param array<string, mixed>|null $tahunAjaran
     * @param array<string, mixed>|null $kelas
     */
    private function exportRekap(
        string $format,
        array $rekapData,
        string $tipe,
        int $bulan,
        int $tahun,
        ?array $tahunAjaran,
        ?array $kelas
    ): void {
        $bulanList = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        if ($tipe === 'semester') {
            $periode = 'Semester '
                . ($tahunAjaran['semester'] ?? '') . ' — '
                . ($tahunAjaran['tahun'] ?? '');
        } else {
            $namaBulan = $bulanList[$bulan - 1] ?? (string) $bulan;
            $periode = $namaBulan . ' ' . $tahun;
        }

        $namaKelas = $kelas['nama_kelas'] ?? '-';
        $judul = 'Rekap Absensi '
            . ucfirst($tipe)
            . ' — Kelas ' . $namaKelas
            . ' (' . $periode . ')';

        // Susun baris data + baris TOTAL
        $headers = [
            'No', 'Nama Siswa', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Total Hari', '% Kehadiran',
        ];
        $rows = [];
        $sum = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0, 'hari' => 0];
        $no = 1;
        foreach ($rekapData as $r) {
            $totalHari = (int) $r['total_hari'];
            $persen = $totalHari > 0 ? round(((int) $r['hadir'] / $totalHari) * 100, 1) : 0;
            $rows[] = [
                $no++,
                (string) ($r['nama_lengkap'] ?? ''),
                (int) $r['hadir'],
                (int) $r['sakit'],
                (int) $r['izin'],
                (int) $r['alpa'],
                $totalHari,
                $persen . '%',
            ];
            $sum['hadir'] += (int) $r['hadir'];
            $sum['sakit'] += (int) $r['sakit'];
            $sum['izin'] += (int) $r['izin'];
            $sum['alpa'] += (int) $r['alpa'];
            $sum['hari'] += $totalHari;
        }
        $rows[] = [
            '', 'TOTAL', $sum['hadir'], $sum['sakit'], $sum['izin'], $sum['alpa'], $sum['hari'], '',
        ];

        // Meta laporan: nama & alamat sekolah dari Pengaturan (fallback APP_NAME)
        $pengaturanModel = new PengaturanModel();
        $appName = APP_NAME ?? 'Sekolah';
        $meta = [
            'sekolah' => $pengaturanModel->getValue('nama_sekolah') ?: $appName,
            'alamat' => $pengaturanModel->getValue('alamat_sekolah')
                ?: 'Jl. Pendidikan No. 123',
            'judul' => $judul,
            'dicetak_oleh' => $this->authUser()['nama_lengkap'] ?? 'Admin',
            'tanggal_cetak' => date('d F Y H:i'),
            'tahun' => $periode,
        ];

        $fileBase = 'rekap-absensi-' . $tipe . '-' . date('Ymd');

        if ($format === 'pdf') {
            $theadHtml = '<tr>';
            foreach ($headers as $h) {
                $theadHtml .= '<th style="border: 1px solid #444; padding: 4px;'
                    . ' background-color: #eeeeee; text-align: center;">'
                    . htmlspecialchars($h, ENT_QUOTES) . '</th>';
            }
            $theadHtml .= '</tr>';

            $tbodyHtml = '';
            foreach ($rows as $row) {
                $weight = ($row[1] === 'TOTAL') ? 'font-weight: bold;' : '';
                $tbodyHtml .= '<tr>';
                foreach ($row as $i => $cell) {
                    $align = ($i === 1) ? 'left' : 'center';
                    $tbodyHtml .= '<td style="border: 1px solid #444; padding: 4px;'
                        . $weight . ' text-align: ' . $align . ';">'
                        . htmlspecialchars((string) $cell, ENT_QUOTES) . '</td>';
                }
                $tbodyHtml .= '</tr>';
            }

            $tableHtml = '<table cellpadding="0" cellspacing="0" width="100%"'
                . ' style="border-collapse: collapse; font-size: 10px;">'
                . '<thead>' . $theadHtml . '</thead><tbody>' . $tbodyHtml . '</tbody></table>';

            $html = PdfHelper::buildTemplate($judul, $tableHtml, $meta);
            PdfHelper::download($html, $fileBase);
        }

        if ($format === 'excel') {
            ExcelHelper::download(
                $headers,
                $rows,
                $fileBase,
                $judul,
                $meta,
            );
        }

        // Format tidak dikenal atau data kosong: kembali ke halaman rekap
        $this->redirect('/absensi/rekap');
    }

    /**
     * Halaman absensi siswa/ortu (view sendiri)
     * Route: GET /absensi/saya
     */
    public function saya(): void
    {
        $this->requireAuth();
        $this->requireRole('siswa', 'ortu');
        $role = $_SESSION['user']['role'];
        $userId = $_SESSION['user']['id'];
        // Ambil siswa_id
        $siswaId = null;
        if ($role === 'siswa') {
            $siswa = $this->siswaModel->getByUserId($userId);
            $siswaId = $siswa['id'] ?? null;
        } elseif ($role === 'ortu') {
            // TODO: implementasi relasi ortu-siswa
            // Untuk sementara ambil dari query parameter
            $siswaId = (int) $this->getQuery('siswa_id', 0);
        }

        if (!$siswaId) {
            $_SESSION['flash_error'] = 'Data siswa tidak ditemukan';
            $this->redirect('/dashboard');
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranModel = new KelasModel();
        $tahunAjaran = $tahunAjaranModel->getTahunAjaranAktif();
        if (!$tahunAjaran) {
            $_SESSION['flash_error'] = 'Tidak ada tahun ajaran aktif';
            $this->redirect('/dashboard');
        }

        // Ambil statistik
        $statistik = $this->model->getSiswaStatistik($siswaId, $tahunAjaran['id']);
        // Hitung persentase kehadiran
        $totalHari = $statistik['total_hari'];
        $persenKehadiran = $totalHari > 0 ? round(($statistik['hadir'] / $totalHari) * 100, 1) : 0;
        $this->view('absensi/saya', [
            'title' => 'Absensi Saya',
            'statistik' => $statistik,
            'persenKehadiran' => $persenKehadiran,
            'tahunAjaran' => $tahunAjaran,
            'nama_lengkap' => $_SESSION['user']['nama_lengkap'] ?? 'Siswa',
            'breadcrumbs' => [
                ['label' => 'Absensi Saya', 'url' => null],
            ],
        ], ['absensi']);
    }

    /**
     * API: Ambil data absensi kelas
     * Route: GET /api/absensi/kelas
     */
    public function apiByKelas(): void
    {
        $this->requireAuth();
        try {
            $kelasId = (int) $this->getQuery('kelas_id', 0);
            $tanggal = $this->getQuery('tanggal', date('Y-m-d'));
            $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
            if (!$kelasId || !$tahunAjaranId) {
                Response::error('Parameter tidak lengkap', 400);
            }

            $data = $this->model->getByKelasAndTanggal($kelasId, $tanggal, $tahunAjaranId);
            Response::success('Data absensi berhasil diambil', $data);
        } catch (Exception $e) {
            error_log('Error get absensi API: ' . $e->getMessage());
            Response::error('Gagal mengambil data absensi');
        }
    }

    /**
     * API: Ambil rekap absensi
     * Route: GET /api/absensi/rekap
     */
    public function apiRekap(): void
    {
        $this->requireAuth();
        try {
            $kelasId = (int) $this->getQuery('kelas_id', 0);
            $tipe = $this->getQuery('tipe', 'bulanan');
            $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
            if (!$kelasId || !$tahunAjaranId) {
                Response::error('Parameter tidak lengkap', 400);
            }

            $data = [];
            if ($tipe === 'bulanan') {
                $bulan = (int) $this->getQuery('bulan', date('n'));
                $tahun = (int) $this->getQuery('tahun', date('Y'));
                $data = $this->model->getRekapBulanan($kelasId, $bulan, $tahun, $tahunAjaranId);
            } elseif ($tipe === 'semester') {
                $data = $this->model->getRekapSemester($kelasId, $tahunAjaranId);
            }

            Response::success('Data rekap berhasil diambil', $data);
        } catch (Exception $e) {
            error_log('Error get rekap API: ' . $e->getMessage());
            Response::error('Gagal mengambil data rekap');
        }
    }

    /**
     * Helper: Get nama hari dari nomor hari (1-7)
     */
    private function getNamaHari(int $dayNumber): string
    {
        $hari = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        return $hari[$dayNumber] ?? '';
    }
}
