<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * SppController — Kelola Pembayaran SPP Siswa
 * ═══════════════════════════════════════════════════════════════════════════
 * Admin: full access
 * Siswa/Ortu: hanya lihat SPP mereka sendiri
 * ═══════════════════════════════════════════════════════════════════════════
 */
class SppController extends Controller
{
    private $model;
    private $kelasModel;
    public function __construct()
    {
        $this->model = new SppModel();
        $this->kelasModel = new KelasModel();
    }

    /**
     * Halaman utama daftar SPP per bulan
     */
    public function index(): void
    {
        $this->requireAuth();
        $userRole = $_SESSION['user']['role'] ?? null;
        // Siswa/Ortu redirect ke halaman SPP personal mereka
        if (in_array($userRole, ['siswa', 'ortu'])) {
            $this->redirect('/spp/saya');
        }

        // Admin/Guru only
        $this->requireRole('admin', 'guru');
        // Init nominal SPP jika belum ada
        $this->model->initNominalSppIfNotExists();
        // Default: bulan sekarang agar kartu "Bulan Ini" sesuai kenyataan
        $bulan = (int) $this->getQuery('bulan', date('n'));
        $tahun = (int) $this->getQuery('tahun', date('Y'));
        $kelasId = (int) $this->getQuery('kelas_id', 0);
        $tahunAjaranIdQuery = (int) $this->getQuery('tahun_ajaran_id', 0);
        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $tahunAjaranId = $tahunAjaranIdQuery > 0 ? $tahunAjaranIdQuery : $tahunAjaranAktif['id'];
        // Ambil daftar semua tahun ajaran
        $tahunAjaranModel = new TahunAjaranModel();
        $allTahunAjaran = $tahunAjaranModel->getAll();
        // Ambil daftar kelas
        $kelas = $this->kelasModel->getAll();
        // Ambil data SPP
        $spp = $this->model->getByBulanTahun($bulan, $tahun, $tahunAjaranId, $kelasId);
        // Ambil statistik dengan filter bulan, tahun, dan kelas
        $statistik = $this->model->getStatistikDashboard($tahunAjaranId, $bulan, $tahun, $kelasId);
        // Ambil statistik pemasukan hari ini dan minggu ini
        $statistikHariIni = $this->model->getStatistikHariIni();
        $statistikMingguIni = $this->model->getStatistikMingguIni();
        // Statistik gabungan semua bulan pada tahun ajaran aktif
        $statistikTotal = $this->model->getStatistikTotalTahunAjaran($tahunAjaranId, $kelasId);
        $statistik = array_merge(
            $statistik,
            $statistikHariIni,
            $statistikMingguIni,
            $statistikTotal
        );
        // Ambil riwayat SPP dari tahun ajaran lain (tunggakan)
        $riwayatSpp = $this->model->getRiwayatSppByTahunAjaran();
        $this->view('spp/index', [
            'activePage' => 'spp',
            'pageTitle' => 'Pembayaran SPP',
            'bulan' => $bulan,
            'tahun' => $tahun,
            'kelasId' => $kelasId,
            'tahunAjaranId' => $tahunAjaranId,
            'kelas' => $kelas,
            'tahunAjaran' => $allTahunAjaran,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'spp' => $spp,
            'statistik' => $statistik,
            'riwayatSpp' => $riwayatSpp,
            'scripts' => ['spp'],
            'breadcrumbs' => [
                ['label' => 'Pembayaran SPP', 'url' => null],
            ],
        ]);
    }

    /**
     * Halaman generate tagihan bulanan
     */
    public function tagihan(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        // Init nominal SPP jika belum ada
        $this->model->initNominalSppIfNotExists();
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $nominalDefault = $this->model->getNominalDefault();
        // Daftar hasil generate tagihan (per bulan, tahun ajaran aktif)
        $daftarGenerate = $this->model->getDaftarGenerate((int) ($tahunAjaranAktif['id'] ?? 0));
        $this->view('spp/tagihan', [
            'activePage' => 'spp',
            'pageTitle' => 'Generate Tagihan SPP',
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'nominalDefault' => $nominalDefault,
            'daftarGenerate' => $daftarGenerate,
            'scripts' => ['spp'],
            'breadcrumbs' => [
                ['label' => 'SPP', 'url' => url('/spp')],
                ['label' => 'Generate Tagihan', 'url' => null],
            ],
        ]);
    }

    /**
     * Proses generate tagihan bulanan (AJAX/API)
     */
    public function generateTagihan(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $bulan = (int) $this->getPost('bulan', 0);
        $tahun = (int) $this->getPost('tahun', 0);
        $nominal = (float) $this->getPost('nominal', 0);
        // Validasi
        if ($bulan < 1 || $bulan > 12) {
            Response::error('Bulan tidak valid', 422);
        }

        if ($tahun < 2000) {
            Response::error('Tahun tidak valid', 422);
        }

        if ($nominal <= 0) {
            Response::error('Nominal harus lebih dari 0', 422);
        }

        // Ambil tahun ajaran aktif
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $tahunAjaranId = $tahunAjaranAktif['id'];
        // Cek apakah sudah di-generate
        if ($this->model->sudahGenerateTagihan($bulan, $tahun, $tahunAjaranId)) {
            Response::error('Tagihan SPP bulan ini sudah di-generate', 422);
        }

        try {
            $jumlah = $this->model->generateTagihanBulanan(
                $bulan,
                $tahun,
                $tahunAjaranId,
                $nominal,
            );
            Response::success("Berhasil membuat $jumlah tagihan SPP");
        } catch (\Exception $e) {
            Response::error('Gagal generate tagihan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Halaman form pembayaran SPP untuk ID tertentu
     */
    public function bayar($id = 0): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $id = (int) $id;
        if (!$id) {
            $this->redirect('/spp');
        }

        // Ambil data SPP
        $spp = $this->model->findById($id);
        if (!$spp) {
            $this->redirect('/spp');
        }

        // Ambil data siswa dan kelas (dengan detail user + kelas)
        $siswa = new SiswaModel();
        $siswaData = $siswa->findByIdWithDetail($spp['siswa_id']);
        $this->view('spp/input', [
            'activePage' => 'spp',
            'pageTitle' => 'Input Pembayaran SPP',
            'spp' => $spp,
            'siswa' => $siswaData,
            'scripts' => ['spp'],
            'breadcrumbs' => [
                ['label' => 'SPP', 'url' => url('/spp')],
                ['label' => 'Bayar SPP', 'url' => null],
            ],
        ]);
    }

    /**
     * Proses pembayaran SPP
     */
    public function prosesBayar($id = 0): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $id = (int) $id;
        if (!$id) {
            Response::error('ID tidak valid', 422);
        }

        // Ambil data SPP
        $spp = $this->model->findById($id);
        if (!$spp) {
            Response::error('Data SPP tidak ditemukan', 404);
        }

        // Validasi input
        $tanggalBayar = $this->getPost('tanggal_bayar', '');
        $metodeBayar = $this->getPost('metode_bayar', '');
        $keterangan = $this->getPost('keterangan', '');
        if (empty($tanggalBayar)) {
            Response::error('Tanggal bayar harus diisi', 422);
        }

        if (!in_array($metodeBayar, ['tunai', 'transfer'])) {
            Response::error('Metode bayar tidak valid', 422);
        }

        // Jika transfer, bukti bayar wajib
        $buktiFile = null;
        if ($metodeBayar === 'transfer') {
            if (empty($_FILES['bukti_bayar']['name'])) {
                Response::error('Bukti transfer wajib diunggah', 422);
            }

            // Validasi file
            $file = $_FILES['bukti_bayar'];
            $allowedMime = ['image/jpeg', 'image/png', 'application/pdf'];
            $maxSize = 2 * 1024 * 1024;
            // 2MB

            if (!in_array($file['type'], $allowedMime)) {
                Response::error('Format file harus JPG, PNG, atau PDF', 422);
            }

            if ($file['size'] > $maxSize) {
                Response::error('Ukuran file maksimal 2MB', 422);
            }

            // Upload file
            if ($file['error'] === UPLOAD_ERR_OK) {
                $uploadDir = UPLOAD_PATH . '/bukti_spp/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $buktiFile = 'bukti_' . $id . '_' . time() . '.' . $ext;
                if (!move_uploaded_file($file['tmp_name'], $uploadDir . $buktiFile)) {
                    Response::error('Gagal mengupload file', 500);
                }
            }
        }

        // Proses pembayaran
        try {
            $this->model->bayarSpp($id, [
                'tanggal_bayar' => $tanggalBayar,
                'metode_bayar' => $metodeBayar,
                'bukti_bayar' => $buktiFile,
                'keterangan' => $keterangan,
            ]);
            Response::success('Pembayaran berhasil dicatat');
        } catch (\Exception $e) {
            Response::error('Gagal mencatat pembayaran: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Halaman rekap pembayaran SPP
     */
    public function rekap(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $tahun = (int) $this->getQuery('tahun', date('Y'));
        $kelasId = (int) $this->getQuery('kelas_id', 0);
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $tahunAjaranId = $tahunAjaranAktif['id'];
        // Ambil rekap bulanan
        $rekap = $this->model->getRekapBulanan($tahun, $tahunAjaranId);
        // Ambil tunggakan
        $tunggakan = $this->model->getTunggakan($tahunAjaranId, $kelasId);
        // Ambil daftar kelas
        $kelas = $this->kelasModel->getAll();
        $this->view('spp/rekap', [
            'activePage' => 'spp',
            'pageTitle' => 'Rekap Pembayaran SPP',
            'tahun' => $tahun,
            'kelasId' => $kelasId,
            'kelas' => $kelas,
            'rekap' => $rekap,
            'tunggakan' => $tunggakan,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'scripts' => ['spp'],
            'breadcrumbs' => [
                ['label' => 'SPP', 'url' => url('/spp')],
                ['label' => 'Rekap Pembayaran', 'url' => null],
            ],
        ]);
    }

    /**
     * Halaman bukti pembayaran
     */
    public function bukti($id = 0): void
    {
        $this->requireAuth();
        $id = (int) $id;
        if (!$id) {
            $this->redirect('/spp');
        }

        $spp = $this->model->getBuktiById($id);
        if (!$spp) {
            $this->redirect('/spp');
        }

        // Validasi akses siswa/ortu
        if (in_array($_SESSION['user']['role'], ['siswa', 'ortu'])) {
            $userData = new SiswaModel();
            $siswa = $userData->getByUserId((int) $_SESSION['user']['id']);
            $siswaId = $siswa['id'] ?? 0;
            if ($spp['siswa_id'] != $siswaId) {
                $this->view('errors/403', ['message' => 'Anda tidak memiliki akses ke data ini.']);
                return;
            }
        } else {
            $this->requireRole('admin');
        }

        // Data siswa sudah include dalam $spp dari getBuktiById()
        $siswaData = $spp;
        $this->view('spp/bukti', [
            'activePage' => 'spp',
            'pageTitle' => 'Bukti Pembayaran SPP',
            'spp' => $spp,
            'siswa' => $siswaData,
            'scripts' => ['spp'],
            'breadcrumbs' => [
                ['label' => 'SPP', 'url' => url('/spp')],
                ['label' => 'Bukti Pembayaran', 'url' => null],
            ],
        ]);
    }

    /**
     * Halaman SPP siswa sendiri
     */
    public function saya(): void
    {
        $this->requireAuth();
        $this->requireRole('siswa', 'ortu');
        $userId = $_SESSION['user']['id'];
        $userRole = $_SESSION['user']['role'];
        $userName = $_SESSION['user']['nama'] ?? 'Siswa';
        // Ambil siswa data dari user_id
        $siswaModel = new SiswaModel();
        $siswaData = $siswaModel->getByUserId($userId);
        if (!$siswaData) {
            $this->view('errors/404', ['message' => 'Data siswa tidak ditemukan.']);
            return;
        }

        $siswaId = $siswaData['id'];
        $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
        $tahunAjaranId = $tahunAjaranAktif['id'];
        // Ambil SPP siswa
        $sppRaw = $this->model->getBySiswa($siswaId, $tahunAjaranId);
        // Transform data: map database columns to view expectations
        // Add tanggal_jatuh_tempo dan status_bayar
        $bulanNama = [
            '',
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
        ];
        $spp = [];
        foreach ($sppRaw as $row) {
            $tanggalJatuhTempo = $row['tahun']
                . '-'
                . str_pad($row['bulan'], 2, '0', STR_PAD_LEFT)
                . '-15';
            // 15th of the month

            $spp[] = array_merge($row, [
                'jumlah' => $row['nominal'],  // Map nominal → jumlah
                'tanggal_jatuh_tempo' => $tanggalJatuhTempo,
                'status_bayar' => ($row['status'] === 'lunas')
                    ? 'sudah_bayar'
                    : 'belum_bayar',
                'nama_bulan' => $bulanNama[$row['bulan']] ?? $row['bulan'],
            ]);
        }

        // Hitung statistik untuk siswa ini
        $sudahBayar = 0;
        $belumBayar = 0;
        $terlambat = 0;
        $totalTagihan = 0;
        $totalBayar = 0;
        $tagihanBerikutnya = null;
        foreach ($spp as $s) {
            $totalTagihan += (float) $s['jumlah'];
            if ($s['status_bayar'] === 'sudah_bayar') {
                $sudahBayar++;
                $totalBayar += (float) $s['jumlah'];
            } else {
                $belumBayar++;
                // Simpan tagihan pertama yang belum bayar (berikutnya)
                if (!$tagihanBerikutnya) {
                    $tagihanBerikutnya = $s;
                }
                // Cek terlambat
                if (strtotime($s['tanggal_jatuh_tempo']) < time()) {
                    $terlambat++;
                }
            }
        }

        $this->view('spp/siswa', [
            'activePage' => 'spp',
            'pageTitle' => 'Pembayaran SPP Saya',
            'userName' => $userName,
            'spp' => $spp,
            'tahunAjaranAktif' => $tahunAjaranAktif,
            'tagihanBerikutnya' => $tagihanBerikutnya,
            'statistik' => [
                'sudahBayar' => $sudahBayar,
                'belumBayar' => $belumBayar,
                'terlambat' => $terlambat,
                'totalTagihan' => $totalTagihan,
                'totalBayar' => $totalBayar,
            ],
            'isSiswa' => true,
            'scripts' => ['spp'],
            'breadcrumbs' => [
                ['label' => 'SPP Saya', 'url' => null],
            ],
        ]);
    }

    /**
     * API: Ambil data SPP (untuk AJAX)
     */
    public function apiIndex(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $bulan = (int) $this->getQuery('bulan', date('n'));
        $tahun = (int) $this->getQuery('tahun', date('Y'));
        $kelasId = (int) $this->getQuery('kelas_id', 0);
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
        if (!$tahunAjaranId) {
            $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaranAktif['id'];
        }

        try {
            $data = $this->model->getByBulanTahun($bulan, $tahun, $tahunAjaranId, $kelasId);
            $statistik = $this->model->getStatistikDashboard(
                $tahunAjaranId,
                $bulan,
                $tahun,
                $kelasId,
            );
            $statistikTotal = $this->model->getStatistikTotalTahunAjaran($tahunAjaranId, $kelasId);
            $statistikHariIni = $this->model->getStatistikHariIni();
            $statistikMingguIni = $this->model->getStatistikMingguIni();
            $statistik = array_merge(
                $statistik,
                $statistikTotal,
                $statistikHariIni,
                $statistikMingguIni
            );
            Response::success('Data SPP berhasil diambil', [
                'spp' => $data,
                'statistik' => $statistik,
            ]);
        } catch (\Exception $e) {
            Response::error('Gagal mengambil data: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Daftar hasil generate tagihan (untuk tabel di /spp/tagihan)
     */
    public function apiDaftarGenerate(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
        if (!$tahunAjaranId) {
            $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
            $tahunAjaranId = (int) ($tahunAjaranAktif['id'] ?? 0);
        }

        try {
            $data = $this->model->getDaftarGenerate($tahunAjaranId);
            Response::success('Daftar generate berhasil diambil', $data);
        } catch (\Exception $e) {
            Response::error('Gagal mengambil daftar generate: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Daftar tunggakan SPP per siswa beserta rincian bulan belum bayar
     */
    public function apiTunggakan(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
        $kelasId = (int) $this->getQuery('kelas_id', 0);
        if (!$tahunAjaranId) {
            $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
            $tahunAjaranId = (int) ($tahunAjaranAktif['id'] ?? 0);
        }

        try {
            $rows = $this->model->getTunggakanDetail($tahunAjaranId, $kelasId);
            // Kelompokkan per siswa, pisahkan tunggakan (bulan lewat) dan
            // tagihan (bulan berjalan)
            $bulanKini = (int) date('n');
            $tahunKini = (int) date('Y');
            $list = [];
            foreach ($rows as $r) {
                $sid = (int) $r['siswa_id'];
                if (!isset($list[$sid])) {
                    $list[$sid] = [
                        'siswa_id' => $sid,
                        'nama' => $r['nama_lengkap'],
                        'kelas' => $r['nama_kelas'] ?? '-',
                        'total_tunggakan' => 0.0,
                        'total_tagihan' => 0.0,
                        'tunggakan' => [],
                        'tagihan' => [],
                    ];
                }

                $item = [
                    'id' => (int) $r['id'],
                    'bulan' => (int) $r['bulan'],
                    'tahun' => (int) $r['tahun'],
                    'nominal' => (float) $r['nominal'],
                ];
                $sudahLewat = ((int) $r['tahun'] < $tahunKini)
                    || ((int) $r['tahun'] === $tahunKini && (int) $r['bulan'] < $bulanKini);
                if ($sudahLewat) {
                    $list[$sid]['total_tunggakan'] += (float) $r['nominal'];
                    $list[$sid]['tunggakan'][] = $item;
                } else {
                    $list[$sid]['total_tagihan'] += (float) $r['nominal'];
                    $list[$sid]['tagihan'][] = $item;
                }
            }

            Response::success('Daftar tunggakan berhasil diambil', array_values($list));
        } catch (\Exception $e) {
            Response::error('Gagal mengambil tunggakan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Bayar beberapa tagihan tunggakan sekaligus (dari dialog di /spp)
     */
    public function apiBayarTunggakan(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        $input = $this->getJsonBody();
        $ids = array_map('intval', (array) ($input['ids'] ?? []));
        $ids = array_values(array_filter($ids, fn ($i) => $i > 0));
        $tanggalBayar = trim((string) ($input['tanggal_bayar'] ?? ''));
        $metode = (string) ($input['metode_bayar'] ?? '');
        if ($ids === []) {
            Response::error('Pilih minimal satu tagihan untuk dibayar', 422);
        }

        if ($tanggalBayar === '' || strtotime($tanggalBayar) === false) {
            Response::error('Tanggal bayar tidak valid', 422);
        }

        if (!in_array($metode, ['tunai', 'transfer'], true)) {
            Response::error('Metode bayar tidak valid', 422);
        }

        try {
            // Validasi tagihan: harus ada & masih berstatus belum
            $rows = $this->model->getByIds($ids);
            if (count($rows) !== count($ids)) {
                Response::error('Ada tagihan yang tidak ditemukan', 404);
            }

            foreach ($rows as $r) {
                if ($r['status'] !== 'belum') {
                    Response::error('Ada tagihan yang sudah dibayar sebelumnya', 422);
                }
            }

            // Bangun keterangan dari rincian tagihan yang dibayar
            $bulanNama = [
                1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
                'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des',
            ];
            $rincian = [];
            foreach ($rows as $r) {
                $b = (int) $r['bulan'];
                $rincian[] = ($bulanNama[$b] ?? $b) . ' ' . $r['tahun'];
            }

            $keterangan = 'Bayar tunggakan ' . count($rincian) . ' bulan: '
                . implode(', ', $rincian);
            $jumlah = $this->model->bayarTunggakan($ids, $tanggalBayar, $metode, $keterangan);
            Response::success("Pembayaran {$jumlah} tagihan berhasil dicatat");
        } catch (\Exception $e) {
            Response::error('Gagal mencatat pembayaran: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Ambil statistik dashboard
     */
    public function apiStatistik(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
        $bulan = (int) $this->getQuery('bulan', date('n'));
        $tahun = (int) $this->getQuery('tahun', date('Y'));
        $kelasId = (int) $this->getQuery('kelas_id', 0);
        if (!$tahunAjaranId) {
            $tahunAjaranAktif = $this->model->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaranAktif['id'];
        }

        try {
            $statistik = $this->model->getStatistikDashboard(
                $tahunAjaranId,
                $bulan,
                $tahun,
                $kelasId,
            );
            Response::success('Statistik berhasil diambil', $statistik);
        } catch (\Exception $e) {
            Response::error('Gagal mengambil statistik: ' . $e->getMessage(), 500);
        }
    }

    /**
     * API: Ambil riwayat SPP per tahun ajaran (untuk menampilkan tunggakan)
     */
    public function apiRiwayatSpp(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        try {
            $riwayat = $this->model->getRiwayatSppByTahunAjaran();
            Response::success('Riwayat SPP berhasil diambil', $riwayat);
        } catch (\Exception $e) {
            Response::error('Gagal mengambil riwayat: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Download kwitansi pembayaran SPP
     * Route: GET /spp/{id}/kwitansi
     *
     * Generates professional receipt with:
     * - Payment details (student, class, month, amount)
     * - Reference number
     * - QR code for payment tracking
     * - Signature area
     *
     * Access control: Admin only, or student/parent own payment
     */
    public function downloadKwitansi(int $paymentId): void
    {
        $this->requireAuth();
        // Get payment details
        $payment = $this->model->getPaymentDetail($paymentId);
        if (!$payment) {
            http_response_code(404);
            echo 'Kwitansi tidak ditemukan.';
            exit;
        }

        // Access validation
        $userRole = $_SESSION['user']['role'];
        $userId = $_SESSION['user']['id'];
        if ($userRole === 'siswa' || $userRole === 'ortu') {
            $siswaModel = new SiswaModel();
            $siswaData = $siswaModel->getByUserId($userId);
            $siswaId = $siswaData ? $siswaData['id'] : null;
            if ($siswaId !== $payment['siswa_id']) {
                http_response_code(403);
                echo 'Akses ditolak. Anda hanya bisa melihat kwitansi Anda sendiri.';
                exit;
            }
        }

        // Build kwitansi HTML
        $html = $this->buildKwitansiHtml($payment);
        // Download PDF
        require_once APP_PATH . '/Helpers/PdfHelper.php';
        $filename = 'Kwitansi_SPP_' . $payment['nama_lengkap'] . '_' . $payment['bulan'] . '_'
            . $payment['tahun'];
        PdfHelper::download($html, $filename, 'portrait', 'A5');
    }

    /**
     * Build HTML template untuk kwitansi PDF
     */
    private function buildKwitansiHtml(array $payment): string
    {
        // Generate reference number
        $refNumber = 'KWT-'
            . date('Ymd', strtotime($payment['tanggal_bayar']))
            . '-'
            . str_pad($payment['id'], 5, '0', STR_PAD_LEFT);
        // Generate QR code data (untuk payment tracking)
        $qrData = "kwitansi_{$payment['id']}_" . $payment['nama_lengkap'];
        require_once __DIR__ . '/../Helpers/QrCodeGenerator.php';
        QrCodeGenerator::init();
        $qrResult = QrCodeGenerator::generate($qrData, "kwitansi_spp_{$payment['id']}", 150);
        $qrUrl = $qrResult['url'] ?? '';
        // Format bulan
        $bulanList = [
            '',
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
        ];
        $bulanNama = $bulanList[$payment['bulan']] ?? 'Bulan ' . $payment['bulan'];
        // School info
        $sekolahNama = getenv('SEKOLAH_NAMA') ?: 'SMK/SMA Negeri';
        $sekolahAlamat = getenv('SEKOLAH_ALAMAT') ?: '';
        // Status label
        $statusLabel = $payment['status'] === 'lunas' ? '✓ LUNAS' : 'BELUM LUNAS';
        $statusColor = $payment['status'] === 'lunas' ? '#28a745' : '#dc3545';
        // Tanggal cetak
        $tglCetak = date('d F Y', strtotime($payment['tanggal_bayar'] ?? 'now'));
        // Format nominal untuk display
        $nominalFormatted = number_format($payment['nominal'], 0, ',', '.');
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Kwitansi - {$payment['nama_lengkap']}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #333;
        }
        
        @page {
            margin: 15mm;
            size: A5;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px solid #1a3a52;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        
        .header-sekolah {
            font-size: 12px;
            font-weight: bold;
            color: #1a3a52;
        }
        
        .header-alamat {
            font-size: 8px;
            color: #666;
            margin-top: 2px;
        }
        
        .title {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            margin: 10px 0;
            color: #1a3a52;
        }
        
        .ref-number {
            text-align: right;
            font-size: 9px;
            margin-bottom: 8px;
        }
        
        .info-row {
            display: flex;
            margin: 4px 0;
            font-size: 9px;
        }
        
        .info-label {
            width: 90px;
            font-weight: bold;
            color: #333;
        }
        
        .info-value {
            flex: 1;
        }
        
        .amount-box {
            background-color: #f8f9fa;
            border: 2px solid #1a3a52;
            padding: 8px;
            margin: 10px 0;
            text-align: center;
        }
        
        .amount-label {
            font-size: 9px;
            color: #666;
        }
        
        .amount-value {
            font-size: 16px;
            font-weight: bold;
            color: #1a3a52;
        }
        
        .status-box {
            text-align: center;
            padding: 6px;
            margin: 8px 0;
            border-radius: 4px;
            font-weight: bold;
            color: white;
        }
        
        .section-divider {
            border-bottom: 1px dashed #ccc;
            margin: 8px 0;
        }
        
        .footer {
            margin-top: 12px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        
        .qr-section {
            text-align: center;
        }
        
        .qr-image {
            width: 80px;
            height: 80px;
        }
        
        .signature-section {
            text-align: center;
        }
        
        .ttd-lines {
            margin-top: 25px;
            border-top: 1px solid #333;
            width: 80px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .ttd-name {
            font-size: 8px;
            margin-top: 4px;
            font-weight: bold;
        }
        
        .note {
            font-size: 8px;
            color: #666;
            margin-top: 8px;
            font-style: italic;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Header Sekolah -->
    <div class="header">
        <div class="header-sekolah">{$sekolahNama}</div>
        <div class="header-alamat">{$sekolahAlamat}</div>
    </div>
    
    <!-- Title -->
    <div class="title">KWITANSI PEMBAYARAN SPP</div>
    
    <!-- Reference Number -->
    <div class="ref-number">No: <strong>{$refNumber}</strong></div>
    
    <!-- Student Info -->
    <div class="info-row">
        <div class="info-label">Nama Siswa</div>
        <div class="info-value">: {$payment['nama_lengkap']}</div>
    </div>
    
    <div class="info-row">
        <div class="info-label">NISN</div>
        <div class="info-value">: {$payment['nisn']}</div>
    </div>
    
    <div class="info-row">
        <div class="info-label">Kelas</div>
        <div class="info-value">: {$payment['nama_kelas']}</div>
    </div>
    
    <!-- Payment Details -->
    <div class="section-divider"></div>
    
    <div class="info-row">
        <div class="info-label">Bulan</div>
        <div class="info-value">: {$bulanNama} {$payment['tahun']}</div>
    </div>
    
    <div class="info-row">
        <div class="info-label">Nominal SPP</div>
        <div class="info-value">: Rp {$nominalFormatted}</div>
    </div>
    
    <div class="info-row">
        <div class="info-label">Metode Bayar</div>
        <div class="info-value">: {$payment['metode_bayar']}</div>
    </div>
    
    <div class="info-row">
        <div class="info-label">Tanggal Bayar</div>
        <div class="info-value">: {$tglCetak}</div>
    </div>
    
    <!-- Amount Box -->
    <div class="amount-box">
        <div class="amount-label">Jumlah Pembayaran</div>
        <div class="amount-value">Rp {$nominalFormatted}</div>
    </div>
    
    <!-- Status -->
    <div class="status-box" style="background-color: {$statusColor};">
        {$statusLabel}
    </div>
    
    <!-- Footer with QR & Signature -->
    <div class="footer">
        <div class="qr-section">
            <img src="{$qrUrl}" alt="QR Code" class="qr-image">
            <div style="font-size: 8px; margin-top: 3px;">Tracking</div>
        </div>
        
        <div class="signature-section">
            <div>Kepala Sekolah</div>
            <div class="ttd-lines"></div>
            <div class="ttd-name">_______________</div>
        </div>
    </div>
    
    <!-- Note -->
    <div class="note">
        Kwitansi ini adalah bukti pembayaran yang sah.
        Harap simpan dengan baik.
    </div>
</body>
</html>
HTML;
        return $html;
    }

    /**
     * Show payment page untuk pembayaran SPP online
     */
    public function bayarOnline(int $paymentId): void
    {
        $this->requireAuth();
        // Get payment detail
        $payment = $this->model->getPaymentDetail($paymentId);
        if (!$payment) {
            http_response_code(404);
            echo 'Pembayaran tidak ditemukan.';
            exit;
        }

        // Access validation
        $userRole = $_SESSION['user']['role'] ?? null;
        $userId = $_SESSION['user']['id'] ?? null;
        if ($userRole === 'siswa' || $userRole === 'ortu') {
            $siswaModel = new SiswaModel();
            $siswaData = $siswaModel->getByUserId($userId);
            $siswaId = $siswaData ? $siswaData['id'] : null;
            if ($siswaId !== $payment['siswa_id']) {
                http_response_code(403);
                echo 'Akses ditolak.';
                exit;
            }
        } elseif ($userRole !== 'admin') {
            http_response_code(403);
            echo 'Akses ditolak.';
            exit;
        }

        // Skip if already paid
        if ($payment['status'] === 'lunas') {
            $this->redirect('/spp/saya?message=Pembayaran%20sudah%20lunas');
        }

        // Generate Snap transaction
        require_once APP_PATH . '/Helpers/PaymentGatewayHelper.php';
        $bulanList = [
            '',
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
        ];
        $bulanNama = $bulanList[$payment['bulan']] ?? 'Bulan ' . $payment['bulan'];
        $orderId = 'SPP-' . date('Ymd') . '-' . str_pad((string) $paymentId, 6, '0', STR_PAD_LEFT);
        $snapParams = [
            'order_id' => $orderId,
            'gross_amount' => (int) $payment['nominal'],
            'customer_name' => $payment['nama_lengkap'],
            'customer_email' => $_SESSION['user']['email'] ?? 'siswa@example.com',
            'customer_phone' => $_SESSION['user']['nomor_telp'] ?? '',
            'item_details' => [
                [
                    'id' => 'SPP-' . $payment['bulan'],
                    'price' => (int) $payment['nominal'],
                    'quantity' => 1,
                    'name' => "SPP {$bulanNama} {$payment['tahun']}",
                ],
            ],
        ];
        $result = PaymentGatewayHelper::createSnapTransaction($snapParams);
        if (!$result['success']) {
            $this->render('spp/payment-error', [
                'message' => $result['message'] ?? 'Gagal membuat transaksi pembayaran',
                'paymentId' => $paymentId,
            ]);
            return;
        }

        // Store order temporarily (optional, untuk tracking)
        $this->model->storePaymentOrder([
            'payment_id' => $paymentId,
            'order_id' => $orderId,
            'snap_token' => $result['snapToken'],
            'amount' => $payment['nominal'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        // Render payment page with Snap
        $this->render('spp/bayar-online', [
            'payment' => $payment,
            'snapToken' => $result['snapToken'],
            'orderId' => $orderId,
            'clientKey' => PaymentGatewayHelper::getClientKey(),
            'bulanNama' => $bulanNama,
        ]);
    }

    /**
     * Webhook endpoint untuk Midtrans notification
     */
    public function webhook(): void
    {
        // Get raw POST data
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            http_response_code(400);
            exit('Invalid request');
        }

        require_once APP_PATH . '/Helpers/PaymentGatewayHelper.php';
        $result = PaymentGatewayHelper::processNotification($input);
        if (!$result['success']) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $result['message']]);
            exit;
        }

        // Update payment status in database
        $orderId = $result['orderId'];
        $status = $result['status'];
        $paymentType = $result['paymentType'];
        // Find payment by order ID
        $payment = $this->model->findByOrderId($orderId);
        if (!$payment) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }

        // Update status
        if ($status === 'lunas') {
            $this->model->updatePaymentStatus($payment['id'], 'lunas', [
                'tanggal_bayar' => date('Y-m-d'),
                'metode_bayar' => $paymentType ?: 'Midtrans',
                'order_id' => $orderId,
            ]);
            // Log activity
            if (function_exists('logActivity')) {
                logActivity(
                    'spp_payment',
                    'Pembayaran SPP automatic via ' . ($paymentType ?: 'Midtrans'),
                    $payment['siswa_id'],
                );
            }
        } elseif ($status === 'gagal') {
            $this->model->updatePaymentStatus($payment['id'], 'gagal', [
                'order_id' => $orderId,
            ]);
        }

        // Return success to Midtrans
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Notification processed',
            'orderId' => $orderId,
            'status' => $status,
        ]);
    }

    /**
     * Payment success redirect (from Snap finish callback)
     */
    public function paymentSuccess(): void
    {
        $orderId = $this->getQuery('order_id', '');
        if (!$orderId) {
            $this->redirect('/spp/saya?error=Nomor%20pesanan%20tidak%20ditemukan');
        }

        // Verify payment status
        require_once APP_PATH . '/Helpers/PaymentGatewayHelper.php';
        $status = PaymentGatewayHelper::checkPaymentStatus($orderId);
        $this->render('spp/payment-success', [
            'orderId' => $orderId,
            'status' => $status,
        ]);
    }

    /**
     * Payment error redirect
     */
    public function paymentError(): void
    {
        $orderId = $this->getQuery('order_id', '');
        $this->render('spp/payment-error', [
            'orderId' => $orderId,
            'message' => 'Pembayaran dibatalkan atau gagal. Silakan coba lagi.',
        ]);
    }

    /**
     * Payment pending redirect
     */
    public function paymentPending(): void
    {
        $orderId = $this->getQuery('order_id', '');
        $this->render('spp/payment-pending', [
            'orderId' => $orderId,
            'message' => 'Pembayaran sedang diproses. Harap tunggu konfirmasi.',
        ]);
    }
}
