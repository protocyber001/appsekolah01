<?php

/**
 * PpdbController
 * Controller untuk menangani seluruh proses PPDB calon siswa
 *
 * Routes yang ditangani:
 * - GET  /ppdb/daftar           → form pendaftaran
 * - POST /ppdb/register         → proses pendaftaran
 * - GET  /ppdb/login            → login calon (jika sudah terdaftar)
 * - POST /ppdb/auth             → proses login
 * - GET  /ppdb/verify/:token    → verifikasi email
 * - GET  /ppdb/dashboard        → dashboard calon (dashboard)
 * - GET  /ppdb/berkas           → daftar berkas yang wajib diupload
 * - POST /ppdb/berkas/upload    → upload berkas
 * - GET  /ppdb/berkas/:id/delete → hapus berkas
 * - GET  /ppdb/pengumuman       → lihat status pengumuman
 * - POST /ppdb/pembayaran       → proses pembayaran
 */

class PpdbController extends Controller
{
    private const JENIS_BERKAS_WAJIB_NILAI_AUTO_SEED = [
        'ijazah',
        'akta_kelahiran',
        'rapor',
        'kk',
        'ktp_ortu',
    ];

    private const JENIS_BERKAS_PRESTASI = [
        'prestasi_olimpiade',
        'prestasi_lomba_kabupaten',
        'prestasi_lomba_provinsi',
        'prestasi_lomba_nasional',
        'prestasi_pelatihan',
        'prestasi_kursus_bahasa',
    ];

    private CalonSiswaModel $calonModel;
    private BerkasModel $berkasModel;
    private PanitiaModel $panitiaModel;
    private PrestasiCalonSiswaModel $prestasiCalonModel;
    private SeleksiModel $seleksiModel;
    private HasilSeleksiModel $hasilModel;
    private NilaiCalonPpdbModel $nilaiCalonModel;
    private PembayaranPendaftaranModel $pembayaranModel;
    private TahunAjaranModel $tahunAjaranModel;

    public function __construct()
    {
        $this->calonModel = new CalonSiswaModel();
        $this->berkasModel = new BerkasModel();
        $this->panitiaModel = new PanitiaModel();
        $this->prestasiCalonModel = new PrestasiCalonSiswaModel();
        $this->seleksiModel = new SeleksiModel();
        $this->hasilModel = new HasilSeleksiModel();
        $this->nilaiCalonModel = new NilaiCalonPpdbModel();
        $this->pembayaranModel = new PembayaranPendaftaranModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    private function requirePpdbPanitiaAccess(bool $jsonResponse = false): void
    {
        $this->requireAuth();

        $user = $this->authUser();
        $role = (string)($user['role'] ?? '');
        $ppdbRole = (string)($user['ppdb_role'] ?? '');

        if ($role === 'admin' || $ppdbRole === 'panitia_ppdb') {
            return;
        }

        if ($role === 'guru') {
            $userId = (int)($user['id'] ?? 0);
            if ($userId > 0 && $this->panitiaModel->isPanitia($userId)) {
                $_SESSION['user']['ppdb_role'] = 'panitia_ppdb';
                return;
            }
        }

        if ($jsonResponse) {
            http_response_code(403);
            exit(json_encode([
                'success' => false,
                'message' => 'Akses ditolak. Hanya admin atau guru '
                    . 'yang terdaftar sebagai panitia PPDB.',
            ]));
        }

        http_response_code(403);
        $this->setFlash(
            'error',
            'Akses ditolak. Halaman ini hanya untuk admin atau guru '
            . 'yang terdaftar sebagai panitia PPDB.'
        );
        $this->redirect('/admin/ppdb/dashboard');
    }

    private function isAdminPpdbAccess(): bool
    {
        $user = $this->authUser();
        return (string)($user['role'] ?? '') === 'admin';
    }

    private function getActiveSeleksiForPanitia(): array|false
    {
        return $this->seleksiModel->getActiveGlobal();
    }
    private function getReadableSeleksiForPanitiaList(): array|false
    {
        $activeSeleksi = $this->getActiveSeleksiForPanitia();
        if ($activeSeleksi) {
            return $activeSeleksi;
        }

        $nextSeleksi = $this->seleksiModel->getNextOpenPeriodGlobal();
        if ($nextSeleksi && !empty($nextSeleksi['tanggal_mulai'])) {
            $nextStartAt = strtotime((string)$nextSeleksi['tanggal_mulai'] . ' 00:00:00');
            if ($nextStartAt !== false && time() < $nextStartAt) {
                return $this->seleksiModel->getCurrentOrLatest();
            }

            return false;
        }

        return $this->seleksiModel->getCurrentOrLatest();
    }

    private function isSeleksiInRegistrationWindow(array $seleksi): bool
    {
        $tanggalMulai = trim((string)($seleksi['tanggal_mulai'] ?? ''));
        $tanggalSelesai = trim((string)($seleksi['tanggal_selesai'] ?? ''));
        if ($tanggalMulai === '' || $tanggalSelesai === '') {
            return false;
        }

        $today = date('Y-m-d');
        return $today >= $tanggalMulai && $today <= $tanggalSelesai;
    }

    private function resolvePublicRegistrationSeleksi(): array|false
    {
        $currentByDate = $this->seleksiModel->getCurrentRegistrationPeriodGlobal();
        if ($currentByDate) {
            return $currentByDate;
        }

        return $this->seleksiModel->getLatestActiveByStatusGlobal();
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

    private function enforcePpdbWritable(
        bool $jsonResponse = false,
        string $redirectUrl = '/ppdb/pengumuman'
    ): bool {
        if (!$this->isPpdbReadOnlyNow()) {
            return true;
        }

        $message = 'Modul PPDB sedang read-only sejak tanggal pengumuman (00:00). '
            . 'Semua proses perubahan data dikunci.';

        if ($jsonResponse) {
            http_response_code(423);
            exit(json_encode([
                'success' => false,
                'message' => $message,
            ]));
        }

        $this->setFlash('error', $message);
        $this->redirect($redirectUrl);
        return false;
    }

    private function isSeleksiClosedForNilai(array $seleksi): bool
    {
        $status = strtolower(trim((string)($seleksi['status'] ?? '')));
        if ($status === 'selesai') {
            return true;
        }

        $tanggalSelesaiRaw = trim((string)($seleksi['tanggal_selesai'] ?? ''));
        if ($tanggalSelesaiRaw === '') {
            return false;
        }

        $tanggalSelesai = substr($tanggalSelesaiRaw, 0, 10);
        return date('Y-m-d') > $tanggalSelesai;
    }

    private function enforceSeleksiNilaiWritable(
        int $seleksiId,
        bool $jsonResponse = false,
        string $redirectUrl = '/admin/ppdb/nilai'
    ): array|false {
        $seleksi = $this->seleksiModel->findById($seleksiId);
        if (!$seleksi) {
            $message = 'Periode seleksi tidak ditemukan.';
            if ($jsonResponse) {
                http_response_code(404);
                exit(json_encode([
                    'success' => false,
                    'message' => $message,
                ]));
            }

            $this->setFlash('error', $message);
            $this->redirect($redirectUrl);
            return false;
        }

        if (!$this->isSeleksiClosedForNilai($seleksi)) {
            return $seleksi;
        }

        $message = 'Periode seleksi sudah tutup. Nilai tidak dapat diubah.';
        if ($jsonResponse) {
            http_response_code(423);
            exit(json_encode([
                'success' => false,
                'message' => $message,
            ]));
        }

        $this->setFlash('error', $message);
        $this->redirect($redirectUrl . '?seleksi_id=' . (int)$seleksiId);
        return false;
    }

    /**
     * Ambil inbox dari TempEmail API dan filter hanya untuk email penerima tertentu.
     *
     * @return array{success:bool, messages:array, error:string,
     *     base_url:string, pages_fetched:int, total_pages:int}
     */
    private function fetchTempEmailInboxForRecipient(string $recipientEmail): array
    {
        $recipientEmail = strtolower(trim($recipientEmail));
        $tempEmailApiUrl = (string)($_ENV['TEMPEMAIL_API_URL'] ?? 'https://192.168.0.100:8901/api');
        $apiBase = rtrim($tempEmailApiUrl, '/');
        $result = [
            'success' => false,
            'messages' => [],
            'error' => '',
            'base_url' => $apiBase,
            'pages_fetched' => 0,
            'total_pages' => 0,
        ];

        if ($recipientEmail === '') {
            $result['error'] = 'Email calon tidak valid.';
            return $result;
        }

        $sslContext = [
            'http' => [
                'method' => 'GET',
                'timeout' => 10,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ];

        $maxPages = 30;
        $page = 1;
        $totalPages = 1;

        while ($page <= $totalPages && $page <= $maxPages) {
            $url = $apiBase . '/inbox?page=' . $page;
            $raw = @file_get_contents($url, false, stream_context_create($sslContext));
            if ($raw === false) {
                $result['error'] = 'Tidak dapat terhubung ke server inbox email.';
                break;
            }

            $decoded = json_decode((string)$raw, true);
            if (
                !is_array($decoded)
                || empty($decoded['success'])
                || !isset($decoded['data'])
                || !is_array($decoded['data'])
            ) {
                $result['error'] = 'Respons inbox email tidak valid.';
                break;
            }

            $data = $decoded['data'];
            $totalPages = max(1, (int)($data['total_pages'] ?? 1));
            $messages = $data['messages'] ?? [];
            if (!is_array($messages)) {
                $messages = [];
            }

            foreach ($messages as $message) {
                if (!is_array($message)) {
                    continue;
                }

                $toEmail = strtolower(trim((string)($message['to_email'] ?? '')));
                if ($toEmail !== $recipientEmail) {
                    continue;
                }

                if (!empty($message['deleted_at'])) {
                    continue;
                }

                $result['messages'][] = $message;
            }

            $result['pages_fetched'] = $page;
            $page++;
        }

        if (!empty($result['messages'])) {
            usort($result['messages'], static function (array $a, array $b): int {
                $aTs = strtotime((string)($a['created_at'] ?? '')) ?: 0;
                $bTs = strtotime((string)($b['created_at'] ?? '')) ?: 0;
                return $bTs <=> $aTs;
            });
            $result['success'] = true;
        } elseif ($result['error'] === '') {
            $result['success'] = true;
        }

        $result['total_pages'] = $totalPages;
        return $result;
    }

    private function enforcePanitiaActiveSeleksiAccess(
        int $requestedSeleksiId,
        bool $jsonResponse = false
    ): array|false {
        if ($this->isAdminPpdbAccess()) {
            if ($requestedSeleksiId > 0) {
                return $this->seleksiModel->findById($requestedSeleksiId);
            }

            return $this->seleksiModel->getCurrentOrLatest();
        }

        $activeSeleksi = $this->getActiveSeleksiForPanitia();
        if (!$activeSeleksi) {
            if ($jsonResponse) {
                http_response_code(403);
                exit(json_encode([
                    'success' => false,
                    'message' => 'Tidak ada periode seleksi aktif. '
                        . 'Panitia hanya dapat mengakses periode aktif.',
                ]));
            }

            $this->setFlash(
                'error',
                'Tidak ada periode seleksi aktif. '
                . 'Panitia hanya dapat mengakses periode aktif.'
            );
            $this->redirect('/admin/ppdb/seleksi');
            return false;
        }

        $activeSeleksiId = (int)($activeSeleksi['id'] ?? 0);
        if ($requestedSeleksiId > 0 && $requestedSeleksiId !== $activeSeleksiId) {
            if ($jsonResponse) {
                http_response_code(403);
                exit(json_encode([
                    'success' => false,
                    'message' => 'Akses ditolak. Panitia hanya dapat '
                        . 'mengakses data pada periode seleksi aktif.',
                ]));
            }

            $this->setFlash(
                'error',
                'Akses ditolak. Panitia hanya dapat '
                . 'mengakses data pada periode seleksi aktif.'
            );
            $this->redirect('/admin/ppdb/calon-siswa?seleksi_id=' . $activeSeleksiId);
            return false;
        }

        return $activeSeleksi;
    }

    private function enforcePanitiaActiveCalonAccess(int $calonId, bool $jsonResponse = false): bool
    {
        if ($this->isAdminPpdbAccess()) {
            return true;
        }

        $activeSeleksi = $this->getActiveSeleksiForPanitia();
        if (!$activeSeleksi) {
            if ($jsonResponse) {
                http_response_code(403);
                exit(json_encode([
                    'success' => false,
                    'message' => 'Tidak ada periode seleksi aktif. '
                        . 'Panitia hanya dapat mengakses periode aktif.',
                ]));
            }

            $this->setFlash(
                'error',
                'Tidak ada periode seleksi aktif. '
                . 'Panitia hanya dapat mengakses periode aktif.'
            );
            $this->redirect('/admin/ppdb/seleksi');
            return false;
        }

        $calonSeleksi = $this->calonModel->getSeleksiByCalonId($calonId);
        $calonSeleksiId = (int)($calonSeleksi['id'] ?? 0);
        $activeSeleksiId = (int)($activeSeleksi['id'] ?? 0);

        if ($calonSeleksiId <= 0 || $calonSeleksiId !== $activeSeleksiId) {
            if ($jsonResponse) {
                http_response_code(403);
                exit(json_encode([
                    'success' => false,
                    'message' => 'Akses ditolak. Panitia hanya dapat '
                        . 'mengakses calon pada periode seleksi aktif.',
                ]));
            }

            $this->setFlash(
                'error',
                'Akses ditolak. Panitia hanya dapat '
                . 'mengakses calon pada periode seleksi aktif.'
            );
            $this->redirect('/admin/ppdb/calon-siswa?seleksi_id=' . $activeSeleksiId);
            return false;
        }

        return true;
    }

    /**
     * Beranda publik PPDB (tanpa login)
     * Route: GET /ppdb
     */
    public function showPublicHome(): void
    {
        $seleksiAktif = $this->seleksiModel->getActiveGlobal();
        $registrationOpen = $seleksiAktif !== false;
        $nextSeleksi = $registrationOpen
            ? false
            : $this->seleksiModel->getNextOpenPeriodGlobal();

        $this->view('ppdb/home', [
            'title' => 'Beranda PPDB',
            'registrationOpen' => $registrationOpen,
            'seleksiAktif' => $seleksiAktif,
            'nextSeleksi' => $nextSeleksi,
            'registrationInfoMessage' => $registrationOpen
                ? ''
                : $this->buildNextPeriodMessage($nextSeleksi),
            'breadcrumbs' => [
                ['label' => 'Beranda PPDB', 'url' => null],
            ],
        ]);
    }

    /**
     * Halaman form pendaftaran calon siswa
     * Route: GET /ppdb/daftar
     * Access: Public (tidak perlu login)
     */
    public function showRegisterForm(): void
    {
        // Jika sudah login sebagai calon_siswa, redirect ke dashboard mereka
        if ($this->isAuthenticated() && $_SESSION['user']['role'] === 'calon_siswa') {
            $this->redirect('/ppdb/dashboard');
            return;
        }

        // Jika sudah login dengan role lain, redirect ke dashboard mereka
        if ($this->isAuthenticated()) {
            $this->redirect('/' . ltrim($_SESSION['user']['role'] ?? 'siswa', '/'));
            return;
        }

        // Informasi periode pada halaman daftar mengikuti periode pendaftaran yang sedang berjalan.
        $seleksiAktifByStatus = $this->resolvePublicRegistrationSeleksi();
        $registrationOpen = $seleksiAktifByStatus !== false
            && $this->isSeleksiInRegistrationWindow($seleksiAktifByStatus);

        $nextSeleksi = false;
        $infoSeleksi = $seleksiAktifByStatus;
        $registrationInfoMessage = '';

        if (!$registrationOpen) {
            if ($seleksiAktifByStatus) {
                $tanggalMulaiLabel = !empty($seleksiAktifByStatus['tanggal_mulai'])
                    ? date('d M Y', strtotime((string)$seleksiAktifByStatus['tanggal_mulai']))
                    : '-';
                $tanggalSelesaiLabel = !empty($seleksiAktifByStatus['tanggal_selesai'])
                    ? date('d M Y', strtotime((string)$seleksiAktifByStatus['tanggal_selesai']))
                    : '-';

                $today = date('Y-m-d');
                $tanggalMulai = (string)($seleksiAktifByStatus['tanggal_mulai'] ?? '');
                if ($tanggalMulai !== '' && $today < $tanggalMulai) {
                    $registrationInfoMessage = 'Periode seleksi aktif belum dibuka. '
                        . 'Pendaftaran dibuka pada ' . $tanggalMulaiLabel . '.';
                } else {
                    $registrationInfoMessage = 'Pendaftaran untuk periode seleksi aktif '
                        . 'ditutup pada ' . $tanggalSelesaiLabel . '.';
                }
            } else {
                $nextSeleksi = $this->seleksiModel->getNextOpenPeriodGlobal();
                $infoSeleksi = $nextSeleksi;
                $registrationInfoMessage = $this->buildNextPeriodMessage($nextSeleksi);
            }
        }

        $tahunAjaran = [];
        $tahunAjaranId = (int)($infoSeleksi['tahun_ajaran_id'] ?? 0);
        if ($tahunAjaranId > 0) {
            $tahunAjaran = $this->tahunAjaranModel->findById($tahunAjaranId) ?: [];
        }

        // Koordinat sekolah untuk marker peta domisili
        $pengaturanModel = new PengaturanModel();
        $allSettings = $pengaturanModel->getAllPengaturan();
        $sekolahLat  = (float)($allSettings['latitude_sekolah'] ?? 0);
        $sekolahLon  = (float)($allSettings['longitude_sekolah'] ?? 0);
        $sekolahNama = $allSettings['nama_sekolah'] ?? 'Sekolah';

        $this->view('ppdb/register', [
            'title' => 'Pendaftaran Siswa Baru (PPDB)',
            'tahunAjaran' => $tahunAjaran,
            'seleksi' => $infoSeleksi,
            'registrationOpen' => $registrationOpen,
            'registrationInfoMessage' => $registrationInfoMessage,
            'sekolahLat' => $sekolahLat,
            'sekolahLon' => $sekolahLon,
            'sekolahNama' => $sekolahNama,
            'extraScripts' => $registrationOpen
                ? ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.js']
                : [],
            'breadcrumbs' => [
                ['label' => 'Pendaftaran PPDB', 'url' => null],
            ],
        ], $registrationOpen ? ['ppdb-register'] : []);
    }

    /**
     * Proses registrasi calon siswa baru
     * Route: POST /ppdb/register
     * Access: Public
     */
    public function register(): void
    {
        // Check CSRF
        $this->validateCsrf();

        // Server-side guard: registrasi hanya boleh saat periode pendaftaran berjalan.
        $seleksiAktif = $this->seleksiModel->getCurrentRegistrationPeriodGlobal();
        if (!$seleksiAktif) {
            $nextSeleksi = $this->seleksiModel->getNextOpenPeriodGlobal();
            $this->jsonError($this->buildNextPeriodMessage($nextSeleksi), 403);
            return;
        }

        $tahunAjaranId = (int)($seleksiAktif['tahun_ajaran_id'] ?? 0);
        if ($tahunAjaranId <= 0) {
            $this->jsonError(
                'Konfigurasi periode PPDB belum lengkap (tahun ajaran tidak valid)',
                400
            );
            return;
        }

        // Get data dari form
        $email = trim($this->getPost('email', ''));
        $password = $this->getPost('password', '');
        $passwordConfirm = $this->getPost('password_confirmation', '');
        $namaLengkap = trim($this->getPost('nama_lengkap', ''));
        $noHp = trim($this->getPost('no_hp', ''));
        $tanggalLahir = $this->getPost('tanggal_lahir', '');
        $tempatLahirInput = trim($this->getPost('tempat_lahir', ''));
        $provinsiLahir = trim($this->getPost('provinsi_lahir', ''));
        $kotaLahir = trim($this->getPost('kabupaten_lahir', $this->getPost('kota_lahir', '')));
        $kecamatanLahir = trim($this->getPost('kecamatan_lahir', ''));
        $desaLahir = trim($this->getPost('desa_lahir', ''));

        // Fallback agar tetap terisi walau hidden input tempat_lahir tidak tersedia di form.
        $tempatLahir = $tempatLahirInput;
        if ($tempatLahir === '') {
            $tempatLahir = $desaLahir !== ''
                ? $desaLahir
                : ($kotaLahir !== '' ? $kotaLahir : $provinsiLahir);
        }
        $jenisKelamin = $this->getPost('jenis_kelamin', '');
        $agama = $this->getPost('agama', '');
        $alamat = trim($this->getPost('alamat', ''));
        $noKK = trim($this->getPost('no_kk', ''));
        $setuju = $this->getPost('setuju', '');

        // Domisili fields
        $provinsiDomisili = trim($this->getPost('provinsi_domisili', ''));
        $kotaDomisili = trim($this->getPost('kota_domisili', ''));
        $kecamatanDomisili = trim($this->getPost('kecamatan_domisili', ''));
        $desaDomisili = trim($this->getPost('desa_domisili', ''));
        $latDomisiliRaw = trim($this->getPost('lat_domisili', ''));
        $lonDomisiliRaw = trim($this->getPost('lon_domisili', ''));
        $latDomisili = null;
        $lonDomisili = null;

        // Validasi
        $errors = [];

        if ($latDomisiliRaw !== '') {
            if (!is_numeric($latDomisiliRaw)) {
                $errors['lat_domisili'] = 'Format latitude domisili tidak valid';
            } else {
                $latDomisili = (float)$latDomisiliRaw;
                if ($latDomisili < -90 || $latDomisili > 90) {
                    $errors['lat_domisili'] = 'Latitude domisili harus di antara -90 sampai 90';
                }
            }
        }

        if ($lonDomisiliRaw !== '') {
            if (!is_numeric($lonDomisiliRaw)) {
                $errors['lon_domisili'] = 'Format longitude domisili tidak valid';
            } else {
                $lonDomisili = (float)$lonDomisiliRaw;
                if ($lonDomisili < -180 || $lonDomisili > 180) {
                    $errors['lon_domisili'] = 'Longitude domisili harus di antara -180 sampai 180';
                }
            }
        }

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email tidak valid';
        } elseif ($this->calonModel->findByEmail($email)) {
            $errors['email'] = 'Email sudah terdaftar';
        }

        if (empty($password) || strlen($password) < 8) {
            $errors['password'] = 'Password minimal 8 karakter';
        } elseif ($password !== $passwordConfirm) {
            $errors['password_confirmation'] = 'Konfirmasi password tidak cocok';
        }

        if (empty($namaLengkap) || strlen($namaLengkap) < 3) {
            $errors['nama_lengkap'] = 'Nama minimal 3 karakter';
        }

        if (empty($noHp) || !preg_match('/^(\+62|08)[0-9]{9,12}$/', $noHp)) {
            $errors['no_hp'] = 'Nomor HP tidak valid (format: 08xxxxxxxxxx)';
        }

        if (empty($tanggalLahir)) {
            $errors['tanggal_lahir'] = 'Tanggal lahir harus diisi';
        }

        if (empty($jenisKelamin) || !in_array($jenisKelamin, ['L', 'P'])) {
            $errors['jenis_kelamin'] = 'Jenis kelamin harus dipilih';
        }

        if (empty($provinsiDomisili)) {
            $errors['provinsi_domisili'] = 'Provinsi domisili harus dipilih';
        } elseif (empty($kotaDomisili)) {
            $errors['kota_domisili'] = 'Kabupaten/Kota domisili harus dipilih';
        } elseif (empty($kecamatanDomisili)) {
            $errors['kecamatan_domisili'] = 'Kecamatan domisili harus dipilih';
        } elseif (empty($desaDomisili)) {
            $errors['desa_domisili'] = 'Desa/Kelurahan domisili harus dipilih';
        }

        if (empty($setuju) || $setuju !== 'on') {
            $errors['setuju'] = 'Anda harus menyetujui syarat dan ketentuan';
        }

        if (!empty($errors)) {
            $this->jsonError('Validasi gagal', 422, $errors);
            return;
        }

        // Create calon siswa
        try {
            $calonId = $this->calonModel->create([
                'email' => $email,
                'password' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                'nama_lengkap' => $namaLengkap,
                'no_hp' => $noHp,
                'tanggal_lahir' => $tanggalLahir,
                'tempat_lahir' => $tempatLahir,
                'provinsi_lahir' => $provinsiLahir,
                'kota_lahir' => $kotaLahir,
                'kecamatan_lahir' => $kecamatanLahir,
                'desa_lahir' => $desaLahir,
                'jenis_kelamin' => $jenisKelamin,
                'agama' => $agama,
                'alamat' => $alamat,
                'no_kk' => $noKK,
                'provinsi_domisili' => $provinsiDomisili,
                'kota_domisili' => $kotaDomisili,
                'kecamatan_domisili' => $kecamatanDomisili,
                'desa_domisili' => $desaDomisili,
                'lat_domisili' => $latDomisili,
                'lon_domisili' => $lonDomisili,
                'tahun_ajaran_id' => $tahunAjaranId,
                'status' => 'draft',
                'status_pembayaran' => 'belum',
            ]);

            // Send email verification
            $verificationToken = bin2hex(random_bytes(32));

            // Store verification token in database
            $this->calonModel->storeVerificationToken($calonId, $verificationToken);

            // Send verification email
            $emailSent = EmailHelper::sendVerification($email, $calonId, $verificationToken);

            // Log activity
            activity_log('PPDB Registrasi Baru', 'calon_siswa', $calonId, 'create', null, [
                'email' => $email,
                'nama' => $namaLengkap,
                'email_verification' => $emailSent ? 'sent' : 'failed',
            ]);

            $message = $emailSent
                ? 'Pendaftaran berhasil! Kami telah mengirim email verifikasi. '
                    . 'Silakan cek email Anda.'
                : 'Pendaftaran berhasil namun gagal mengirim email verifikasi. '
                    . 'Hubungi admin.';

            $this->jsonSuccess(
                [
                    'message' => $message,
                    'calon_id' => $calonId,
                    'email_verification_pending' => $emailSent,
                ],
                201
            );
            return;
        } catch (Exception $e) {
            log_error('PPDB Register Error: ' . $e->getMessage());
            $this->jsonError('Pendaftaran gagal, coba lagi nanti', 500);
        }
    }

    private function buildNextPeriodMessage(array|false $nextSeleksi): string
    {
        if (
            !$nextSeleksi
            || empty($nextSeleksi['nama'])
            || empty($nextSeleksi['tanggal_mulai'])
            || empty($nextSeleksi['tanggal_selesai'])
        ) {
            return 'Periode pendaftaran berikut belum tersedia. Silakan hubungi panitia PPDB.';
        }

        return sprintf(
            'Periode pendaftaran berikut adalah %s, dibuka mulai %s hingga %s.',
            (string)$nextSeleksi['nama'],
            date('d M Y', strtotime((string)$nextSeleksi['tanggal_mulai'])),
            date('d M Y', strtotime((string)$nextSeleksi['tanggal_selesai']))
        );
    }

    private function hasAllMandatoryUploads(int $calonId): bool
    {
        foreach (self::JENIS_BERKAS_WAJIB_NILAI_AUTO_SEED as $jenisBerkasWajib) {
            if (!$this->berkasModel->findByJenis($calonId, $jenisBerkasWajib)) {
                return false;
            }
        }

        return true;
    }

    private function resolveSeleksiIdForCalon(int $calonId): int
    {
        $calon = $this->calonModel->findById($calonId);
        $tahunAjaranId = (int)($calon['tahun_ajaran_id'] ?? 0);

        $activeGlobal = $this->seleksiModel->getActiveGlobal();
        if ($activeGlobal && !empty($activeGlobal['id'])) {
            return (int)$activeGlobal['id'];
        }

        $currentOrLatest = $this->seleksiModel->getCurrentOrLatest();
        if ($currentOrLatest && !empty($currentOrLatest['id'])) {
            return (int)$currentOrLatest['id'];
        }

        if ($tahunAjaranId > 0) {
            $activeByTahun = $this->seleksiModel->getActive($tahunAjaranId);
            if ($activeByTahun && !empty($activeByTahun['id'])) {
                return (int)$activeByTahun['id'];
            }

            $listByTahun = $this->seleksiModel->getByTahunAjaran($tahunAjaranId);
            if (!empty($listByTahun[0]['id'])) {
                return (int)$listByTahun[0]['id'];
            }
        }

        return 0;
    }

    /**
     * Halaman login calon siswa
     * Route: GET /ppdb/login
     */
    public function showLoginForm(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/');
            return;
        }

        $this->view('ppdb/login', [
            'title' => 'Login Calon Siswa',
            'breadcrumbs' => [
                ['label' => 'Login PPDB', 'url' => null],
            ],
        ]);
    }

    /**
     * Proses login calon siswa
     * Route: POST /ppdb/auth
     */
    public function login(): void
    {
        $this->validateCsrf();

        $email = trim($this->getPost('email', ''));
        $password = $this->getPost('password', '');

        // Validasi input
        $errors = [];
        if (empty($email)) {
            $errors['email'] = 'Email harus diisi';
        }
        if (empty($password)) {
            $errors['password'] = 'Password harus diisi';
        }

        if (!empty($errors)) {
            if ($this->isAjaxRequest()) {
                $this->jsonError('Validasi gagal', 422, $errors);
            } else {
                $this->setFlash('error', 'Email dan password harus diisi');
                $this->redirect('/ppdb/login');
            }
            return;
        }

        // Cari calon siswa
        $calon = $this->calonModel->findByEmail($email);

        if (!$calon || !password_verify($password, $calon['password'])) {
            if ($this->isAjaxRequest()) {
                $this->jsonError('Email atau password salah', 401, [
                    'email' => 'Email atau password tidak sesuai'
                ]);
            } else {
                $this->setFlash('error', 'Email atau password salah');
                $this->redirect('/ppdb/login');
            }
            return;
        }

        // Check if email has been verified
        if (empty($calon['email_verified_at'])) {
            if ($this->isAjaxRequest()) {
                $this->jsonError('Email belum diverifikasi', 403, [
                    'email' => 'Silakan verifikasi email Anda terlebih dahulu'
                ]);
            } else {
                $this->setFlash('error', 'Email Anda belum diverifikasi. Silakan cek inbox email.');
                $this->redirect('/ppdb/login');
            }
            return;
        }

        // Login success
        session_regenerate_id(true);

        // Set session user data
        $userId = $calon['id'] ?? null;
        $_SESSION['user_id'] = $userId;
        $_SESSION['last_activity'] = time();
        $_SESSION['user'] = [
            'id' => $userId,
            'email' => $calon['email'],
            'nama_lengkap' => $calon['nama_lengkap'],
            'role' => 'calon_siswa',
            'is_calon' => true,
            'tahun_ajaran_id' => $calon['tahun_ajaran_id'],
        ];

        activity_log('PPDB Login', 'calon_siswa', $userId, 'login');

        // Cek apakah ada intended redirect (mis. dari /ppdb/offer/{token})
        $redirectUrl = '/ppdb/dashboard';
        if (!empty($_SESSION['ppdb_post_login_redirect'])) {
            $pending = (string)$_SESSION['ppdb_post_login_redirect'];
            // Hanya izinkan redirect ke URL internal /ppdb/* untuk mencegah open redirect
            if (str_starts_with($pending, '/ppdb/offer/')) {
                $redirectUrl = $pending;
            }
            unset($_SESSION['ppdb_post_login_redirect']);
        }

        // Return JSON untuk AJAX, redirect untuk form biasa
        if ($this->isAjaxRequest()) {
            $this->jsonSuccess([
                'message' => 'Login berhasil',
                'redirect_url' => $redirectUrl,
                'user' => [
                    'id' => $_SESSION['user']['id'],
                    'email' => $_SESSION['user']['email'],
                    'nama_lengkap' => $_SESSION['user']['nama_lengkap'],
                ]
            ]);
        } else {
            $this->redirect($redirectUrl);
        }
    }

    /**
     * Verify email untuk PPDB registration
     * Route: GET /ppdb/verify/:token
     * Access: Public
     */
    public function verify(string $token = ''): void
    {
        if (empty($token)) {
            $this->view('errors/404', [
                'title' => 'Token Verifikasi Tidak Valid',
                'message' => 'Link verifikasi tidak ditemukan atau sudah kadaluarsa.',
            ]);
            return;
        }

        try {
            // Cari calon menggunakan verification token
            $calon = $this->calonModel->findByVerificationToken($token);

            if (!$calon) {
                $this->view('ppdb/verify-failed', [
                    'title' => 'Verifikasi Gagal',
                    'message' => 'Token verifikasi tidak valid atau sudah kadaluarsa.',
                    'breadcrumbs' => [
                        ['label' => 'Verifikasi Email', 'url' => null],
                    ],
                ]);
                return;
            }

            // Check if already verified
            if (!empty($calon['email_verified_at'])) {
                // Sinkronisasi data lama: email sudah verified tetapi status masih draft.
                if (($calon['status'] ?? '') === 'draft') {
                    $this->calonModel->updateStatus((int)$calon['id'], 'lengkap');
                }

                $this->view('ppdb/verify-success', [
                    'title' => 'Email Sudah Terverifikasi',
                    'message' => 'Email Anda sudah diverifikasi sebelumnya. '
                        . 'Silakan login untuk melanjutkan.',
                    'email' => $calon['email'],
                    'breadcrumbs' => [
                        ['label' => 'Verifikasi Email', 'url' => null],
                    ],
                ]);
                return;
            }

            // Mark as verified
            $this->calonModel->markEmailVerified($calon['id']);

            // Log activity
            activity_log('PPDB Email Verification', 'calon_siswa', $calon['id'], 'verify_email');

            // Show success page
            $this->view('ppdb/verify-success', [
                'title' => 'Email Berhasil Diverifikasi',
                'message' => 'Email Anda telah berhasil diverifikasi. '
                    . 'Silakan login untuk melanjutkan pendaftaran.',
                'email' => $calon['email'],
                'breadcrumbs' => [
                    ['label' => 'Verifikasi Email', 'url' => null],
                ],
            ]);
        } catch (Exception $e) {
            log_error('PPDB Verify Error: ' . $e->getMessage());
            $this->view('errors/500', [
                'title' => 'Terjadi Kesalahan',
                'message' => 'Gagal memproses verifikasi. Coba lagi atau hubungi admin.',
            ]);
        }
    }

    /**
     * Terima penawaran seleksi lanjutan dari email.
     * Route: GET /ppdb/offer/{token}
     * Access: Hanya calon siswa yang login dengan akun yang bersangkutan.
     */
    public function acceptSelectionOffer(string $token = ''): void
    {
        if ($token === '') {
            $this->view('ppdb/verify-failed', [
                'title' => 'Penawaran Tidak Valid',
                'message' => 'Link penawaran tidak valid.',
            ]);
            return;
        }

        // Harus login sebagai calon_siswa
        if (!$this->isAuthenticated() || ($_SESSION['user']['role'] ?? '') !== 'calon_siswa') {
            // Simpan intended URL di session supaya setelah login langsung diteruskan
            $_SESSION['ppdb_post_login_redirect'] = '/ppdb/offer/' . $token;
            $this->setFlash(
                'error',
                'Silakan login dengan akun Anda untuk melanjutkan penawaran seleksi.'
            );
            $this->redirect('/ppdb/login');
            return;
        }

        $pengaturanModel = new PengaturanModel();
        $settingKey = 'ppdb_offer_token_' . $token;
        $raw = (string)$pengaturanModel->getValue($settingKey, '');
        if ($raw === '') {
            $this->view('ppdb/verify-failed', [
                'title' => 'Penawaran Tidak Ditemukan',
                'message' => 'Link penawaran tidak ditemukan atau sudah tidak berlaku.',
            ]);
            return;
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $this->view('ppdb/verify-failed', [
                'title' => 'Penawaran Tidak Valid',
                'message' => 'Data link penawaran tidak valid.',
            ]);
            return;
        }

        // Pastikan calon yang login adalah penerima penawaran ini
        $payloadCalonId = (int)($payload['calon_id'] ?? 0);
        $sessionCalonId = (int)($_SESSION['user']['id'] ?? 0);
        if ($payloadCalonId > 0 && $sessionCalonId !== $payloadCalonId) {
            $this->view('ppdb/verify-failed', [
                'title' => 'Akses Ditolak',
                'message' => 'Link penawaran ini bukan untuk akun Anda. '
                    . 'Pastikan Anda login dengan email yang menerima penawaran.',
            ]);
            return;
        }

        $expiresAt = (string)($payload['expires_at'] ?? '');
        if (
            $expiresAt !== ''
            && strtotime($expiresAt) !== false
            && time() > strtotime($expiresAt)
        ) {
            $this->view('ppdb/verify-failed', [
                'title' => 'Penawaran Kadaluarsa',
                'message' => 'Link penawaran sudah kadaluarsa.',
            ]);
            return;
        }

        if (!empty($payload['used_at'])) {
            $this->view('ppdb/verify-success', [
                'title' => 'Penawaran Sudah Diproses',
                'message' => 'Link penawaran ini sudah pernah digunakan.',
                'email' => (string)($payload['email'] ?? ''),
            ]);
            return;
        }

        $targetSeleksiId = (int)($payload['target_seleksi_id'] ?? 0);
        $sourceHasilId = (int)($payload['source_hasil_id'] ?? 0);
        if ($targetSeleksiId <= 0 || $sourceHasilId <= 0) {
            $this->view('ppdb/verify-failed', [
                'title' => 'Penawaran Tidak Valid',
                'message' => 'Data penawaran tidak lengkap.',
            ]);
            return;
        }

        $targetSeleksi = $this->seleksiModel->findById($targetSeleksiId);
        if (!$targetSeleksi) {
            $this->view('ppdb/verify-failed', [
                'title' => 'Periode Tujuan Tidak Ditemukan',
                'message' => 'Periode seleksi tujuan tidak ditemukan.',
            ]);
            return;
        }

        $duplicateResult = $this->hasilModel
            ->duplicateResultToSeleksiByHasilId($sourceHasilId, $targetSeleksiId);
        if ($duplicateResult === false) {
            $this->view('ppdb/verify-failed', [
                'title' => 'Gagal Memproses Penawaran',
                'message' => 'Terjadi kendala saat memproses penawaran. '
                    . 'Silakan hubungi panitia PPDB.',
            ]);
            return;
        }

        $payload['used_at'] = date('Y-m-d H:i:s');
        $payload['result_status'] = !empty($duplicateResult['already_exists'])
            ? 'already_exists'
            : 'created';
        $pengaturanModel->setValue($settingKey, (string)json_encode($payload));

        $message = !empty($duplicateResult['already_exists'])
            ? 'Data Anda sudah terdaftar pada seleksi '
                . (string)($targetSeleksi['nama'] ?? '-') . '.'
            : 'Nama Anda berhasil didaftarkan ke seleksi '
                . (string)($targetSeleksi['nama'] ?? '-') . '.';

        $this->view('ppdb/verify-success', [
            'title' => 'Penawaran Berhasil Diproses',
            'message' => $message,
            'email' => (string)($payload['email'] ?? ''),
        ]);
    }

    /**
     * Dashboard calon siswa
     * Route: GET /ppdb/dashboard
     */
    public function dashboard(): void
    {
        // Check login sebagai calon
        if (!$this->isAuthenticated() || ($_SESSION['user']['role'] ?? null) !== 'calon_siswa') {
            $this->redirect('/ppdb/login');
            return;
        }

        $calonId = $_SESSION['user']['id'];

        // Get data calon
        $calon = $this->calonModel->getWithTahunAjaran($calonId);
        if (!$calon) {
            exit('Calon tidak ditemukan');
        }

        // Get berkas calon
        $berkas = $this->berkasModel->getByCalonId($calonId);
        $masterPrestasi = $this->prestasiCalonModel->getMasterJenisPrestasi();
        $berkasLengkap = $this->berkasModel->isLengkap($calonId);

        // Daftar jenis berkas yang sudah diverifikasi (untuk disable di select)
        $verifiedJenis = array_column(
            array_filter($berkas, fn($b) => ($b['status'] ?? '') === 'verified'),
            'jenis_berkas'
        );
        $berkasPrestasi = array_values(array_filter($berkas, function (array $row): bool {
            return in_array(
                (string)($row['jenis_berkas'] ?? ''),
                self::JENIS_BERKAS_PRESTASI,
                true
            );
        }));

        // Get hasil seleksi
        $hasilSeleksi = null;
        $seleksi = $this->seleksiModel->getActive($calon['tahun_ajaran_id']);
        if ($seleksi) {
            $hasilSeleksi = $this->hasilModel->getWithCalonData($calonId, $seleksi['id']);
        }

        // Get info pembayaran
        $pembayaran = null;
        if ($hasilSeleksi && $hasilSeleksi['status_seleksi'] === 'diterima') {
            $pembayaran = $this->pembayaranModel->getByCalon($calonId, $seleksi['id']);
        }

        $missingProfileFields = [];
        $requiredProfileFields = [
            'tempat_lahir',
            'provinsi_lahir',
            'kota_lahir',
            'kecamatan_lahir',
            'desa_lahir',
            'kewarganegaraan',
            'alamat',
            'no_kk',
            'provinsi_domisili',
            'kota_domisili',
            'kecamatan_domisili',
            'desa_domisili',
        ];
        foreach ($requiredProfileFields as $field) {
            $value = trim((string)($calon[$field] ?? ''));
            if ($value === '') {
                $missingProfileFields[] = $field;
            }
        }

        // Form edit dikunci jika PPDB sudah read-only DAN data sudah lengkap
        $isPersonalDataLocked = $this->isPpdbReadOnlyNow() && empty($missingProfileFields);

        $this->view('ppdb/dashboard', [
            'title' => 'Dashboard PPDB',
            'calon' => $calon,
            'berkas' => $berkas,
            'berkasLengkap' => $berkasLengkap,
            'verifiedJenis' => $verifiedJenis,
            'berkasPrestasi' => $berkasPrestasi,
            'jenisBerkasPrestasi' => self::JENIS_BERKAS_PRESTASI,
            'hasilSeleksi' => $hasilSeleksi,
            'pembayaran' => $pembayaran,
            'seleksi' => $seleksi,
            'missingProfileFields' => $missingProfileFields,
            'isPersonalDataLocked' => $isPersonalDataLocked,
            'breadcrumbs' => [
                ['label' => 'Dashboard PPDB', 'url' => null],
            ],
        ], ['ppdb']);
    }

    /**
     * Halaman Dokumen Persyaratan calon siswa.
     * Route: GET /ppdb/dokumen
     */
    public function dokumen(): void
    {
        if (!$this->isAuthenticated() || ($_SESSION['user']['role'] ?? null) !== 'calon_siswa') {
            $this->redirect('/ppdb/login');
            return;
        }

        $calonId = (int)($_SESSION['user']['id'] ?? 0);
        $calon   = $this->calonModel->getWithTahunAjaran($calonId);
        if (!$calon) {
            $this->redirect('/ppdb/login');
            return;
        }

        $berkas       = $this->berkasModel->getByCalonId($calonId);
        $berkasLengkap = $this->berkasModel->isLengkap($calonId);
        $verifiedJenis = array_column(
            array_filter($berkas, fn($b) => ($b['status'] ?? '') === 'verified'),
            'jenis_berkas'
        );
        $berkasPrestasi = array_values(array_filter($berkas, function (array $row): bool {
            return in_array(
                (string)($row['jenis_berkas'] ?? ''),
                self::JENIS_BERKAS_PRESTASI,
                true
            );
        }));

        $this->view('ppdb/dokumen', [
            'title'              => 'Dokumen Persyaratan',
            'calon'              => $calon,
            'berkas'             => $berkas,
            'berkasLengkap'      => $berkasLengkap,
            'verifiedJenis'      => $verifiedJenis,
            'berkasPrestasi'     => $berkasPrestasi,
            'jenisBerkasPrestasi' => self::JENIS_BERKAS_PRESTASI,
            'breadcrumbs'        => [
                ['label' => 'Dashboard', 'url' => url('/ppdb/dashboard')],
                ['label' => 'Dokumen Persyaratan', 'url' => null],
            ],
        ], ['ppdb']);
    }

    /**
     * Inbox email calon terintegrasi dari TempEmail (server 8901).
     * Route: GET /ppdb/email-temp
     */
    public function tempEmailInbox(): void
    {
        if (!$this->isAuthenticated() || ($_SESSION['user']['role'] ?? null) !== 'calon_siswa') {
            $this->redirect('/ppdb/login');
            return;
        }

        $calonId = (int)($_SESSION['user']['id'] ?? 0);
        if ($calonId <= 0) {
            $this->redirect('/ppdb/login');
            return;
        }

        $calon = $this->calonModel->findById($calonId);
        if (!$calon) {
            $this->setFlash('error', 'Data calon tidak ditemukan.');
            $this->redirect('/ppdb/dashboard');
            return;
        }

        $recipientEmail = trim((string)($calon['email'] ?? ''));
        $inboxResult = $this->fetchTempEmailInboxForRecipient($recipientEmail);

        $this->view('ppdb/tempemail-inbox', [
            'title' => 'Inbox Email PPDB',
            'calon' => $calon,
            'recipientEmail' => $recipientEmail,
            'messages' => $inboxResult['messages'] ?? [],
            'inboxError' => (string)($inboxResult['error'] ?? ''),
            'inboxApiBaseUrl' => (string)($inboxResult['base_url'] ?? ''),
            'pagesFetched' => (int)($inboxResult['pages_fetched'] ?? 0),
            'totalPages' => (int)($inboxResult['total_pages'] ?? 0),
            'breadcrumbs' => [
                ['label' => 'Dashboard PPDB', 'url' => '/ppdb/dashboard'],
                ['label' => 'Inbox Email', 'url' => null],
            ],
        ]);
    }

    /**
     * Proxy: ambil detail satu pesan dari server TempEmail (8901), validasi kepemilikan.
     * Route: GET /ppdb/email-view?id={message_id}
     */
    public function tempEmailView(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->isAuthenticated() || ($_SESSION['user']['role'] ?? null) !== 'calon_siswa') {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Tidak terautentikasi.']);
            return;
        }

        $calonId = (int)($_SESSION['user']['id'] ?? 0);
        $calon = $this->calonModel->findById($calonId);
        if (!$calon) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Data calon tidak ditemukan.']);
            return;
        }

        $recipientEmail = strtolower(trim((string)($calon['email'] ?? '')));
        $msgId = trim((string)($_GET['id'] ?? ''));

        if ($msgId === '' || !preg_match('/^[a-zA-Z0-9_\-]+$/', $msgId)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID pesan tidak valid.']);
            return;
        }

        $tempEmailApiUrl = (string)($_ENV['TEMPEMAIL_API_URL'] ?? 'https://192.168.0.100:8901/api');
        $apiBase = rtrim($tempEmailApiUrl, '/');
        $url = $apiBase . '/messages/' . $msgId;

        $sslContext = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 10,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ]);

        $raw = @file_get_contents($url, false, $sslContext);
        if ($raw === false) {
            http_response_code(502);
            echo json_encode([
                'success' => false,
                'message' => 'Tidak dapat terhubung ke server email.',
            ]);
            return;
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            http_response_code(502);
            echo json_encode([
                'success' => false,
                'message' => 'Respons server email tidak valid.',
            ]);
            return;
        }

        // Beberapa TempEmail server returnkan pesan langsung, beberapa di dalam data.success
        $message = $decoded['data']
            ?? $decoded['message']
            ?? (isset($decoded['id']) ? $decoded : null);

        if (!is_array($message)) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Pesan tidak ditemukan.']);
            return;
        }

        // Validasi kepemilikan — pastikan pesan ini milik calon yang sedang login
        $msgToEmail = strtolower(trim((string)($message['to_email'] ?? '')));
        if ($msgToEmail !== $recipientEmail) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Akses ditolak. Pesan ini bukan milik Anda.',
            ]);
            return;
        }

        // Kembalikan hanya field yang diperlukan (tidak eksposes data sensitif lain)
        echo json_encode([
            'success' => true,
            'data' => [
                'id'         => (string)($message['id'] ?? ''),
                'subject'    => (string)($message['subject'] ?? '(Tidak ada subjek)'),
                'from_email' => (string)($message['from_email'] ?? '-'),
                'to_email'   => (string)($message['to_email'] ?? '-'),
                'created_at' => (string)($message['created_at'] ?? '-'),
                'is_read'    => (int)($message['is_read'] ?? 0),
                'body_html'  => (string)($message['body_html']
                    ?? $message['html']
                    ?? $message['body']
                    ?? ''),
                'body_text'  => (string)($message['body_text']
                    ?? $message['text']
                    ?? $message['plain']
                    ?? ''),
            ],
        ]);
    }

    /**
     * Lengkapi data pribadi calon dari dashboard
     * Route: POST /ppdb/dashboard/personal-data
     */
    public function completePersonalData(): void
    {
        if (!$this->isAuthenticated() || ($_SESSION['user']['role'] ?? null) !== 'calon_siswa') {
            $this->redirect('/ppdb/login');
            return;
        }

        $this->validateCsrf();

        $calonId = (int)($_SESSION['user']['id'] ?? 0);
        if ($calonId <= 0) {
            $this->setFlash('error', 'Sesi calon tidak valid. Silakan login ulang.');
            $this->redirect('/ppdb/login');
            return;
        }

        // Cek read-only — bypass HANYA jika data belum lengkap DAN calon punya offer
        if ($this->isPpdbReadOnlyNow()) {
            // Hitung apakah data masih ada yang kosong
            $requiredProfileFields = [
                'tempat_lahir', 'provinsi_lahir', 'kota_lahir', 'kecamatan_lahir', 'desa_lahir',
                'kewarganegaraan', 'alamat', 'no_kk',
                'provinsi_domisili', 'kota_domisili', 'kecamatan_domisili', 'desa_domisili',
            ];
            $calonForCheck = $this->calonModel->findById($calonId);
            $stillMissing = false;
            foreach ($requiredProfileFields as $f) {
                if (trim((string)($calonForCheck[$f] ?? '')) === '') {
                    $stillMissing = true;
                    break;
                }
            }

            if (!$stillMissing) {
                // Data sudah lengkap — kunci tanpa bypass
                $this->setFlash(
                    'error',
                    'Modul PPDB sedang read-only sejak tanggal pengumuman (00:00). '
                    . 'Semua proses perubahan data dikunci.'
                );
                $this->redirect('/ppdb/dashboard');
                return;
            }

            // Data belum lengkap — izinkan jika punya offer
            $pengaturanModel = new PengaturanModel();
            $hasPendingOffer = $pengaturanModel->getPendingOfferByCalon($calonId) !== null;
            $hasAcceptedOffer = false;
            if (!$hasPendingOffer) {
                $currentSeleksi = $this->seleksiModel->getCurrentOrLatest();
                if ($currentSeleksi) {
                    $hasAcceptedOffer = $this->hasilModel
                        ->getOtherSeleksiResultForCalon(
                            $calonId,
                            (int)$currentSeleksi['id']
                        ) !== false;
                }
            }
            if (!$hasPendingOffer && !$hasAcceptedOffer) {
                $this->setFlash(
                    'error',
                    'Modul PPDB sedang read-only sejak tanggal pengumuman (00:00). '
                    . 'Semua proses perubahan data dikunci.'
                );
                $this->redirect('/ppdb/dashboard');
                return;
            }
        }

        $calon = $this->calonModel->findById($calonId);
        if (!$calon) {
            $this->setFlash('error', 'Data calon tidak ditemukan.');
            $this->redirect('/ppdb/dashboard');
            return;
        }

        $allowedFields = [
            'tempat_lahir',
            'provinsi_lahir',
            'kota_lahir',
            'kecamatan_lahir',
            'desa_lahir',
            'kewarganegaraan',
            'alamat',
            'no_kk',
            'provinsi_domisili',
            'kota_domisili',
            'kecamatan_domisili',
            'desa_domisili',
        ];

        $updates = [];
        $errors = [];

        foreach ($allowedFields as $field) {
            $incomingValue = trim((string)$this->getPost($field, ''));
            if ($incomingValue === '') {
                continue;
            }

            // Untuk field yang sudah terisi, hanya update jika nilai berbeda
            $currentValue = trim((string)($calon[$field] ?? ''));
            if ($currentValue === $incomingValue) {
                continue;
            }

            if ($field === 'no_kk') {
                if (!preg_match('/^[0-9]{16}$/', $incomingValue)) {
                    $errors[$field] = 'No. KK harus 16 digit angka.';
                    continue;
                }
            }

            if (mb_strlen($incomingValue) > 255) {
                $errors[$field] = 'Nilai terlalu panjang.';
                continue;
            }

            $updates[$field] = $incomingValue;
        }

        // tempat_lahir mengikuti desa_lahir (baru dikirim atau sudah ada di DB)
        $desaLahirForTempat = trim(
            (string)($updates['desa_lahir'] ?? ($calon['desa_lahir'] ?? ''))
        );
        if ($desaLahirForTempat !== '') {
            $desaChanged = isset($updates['desa_lahir']);
            $tempatEmpty = trim((string)($calon['tempat_lahir'] ?? '')) === '';
            if ($desaChanged || $tempatEmpty) {
                $updates['tempat_lahir'] = $desaLahirForTempat;
            }
        }

        if (!empty($errors)) {
            $this->setFlash('error', implode(' ', array_values($errors)));
            $this->redirect('/ppdb/dashboard');
            return;
        }

        if (empty($updates)) {
            $this->setFlash('warning', 'Tidak ada data baru untuk disimpan.');
            $this->redirect('/ppdb/dashboard');
            return;
        }

        try {
            $this->calonModel->update($calonId, $updates);

            activity_log('PPDB Lengkapi Data Pribadi', 'calon_siswa', $calonId, 'update', null, [
                'fields' => array_values(array_keys($updates)),
            ]);

            $this->setFlash('success', 'Data pribadi berhasil dilengkapi.');
            $this->redirect('/ppdb/dashboard');
            return;
        } catch (Exception $e) {
            log_error('PPDB Complete Personal Data Error: ' . $e->getMessage());
            $this->setFlash('error', 'Gagal menyimpan data pribadi. Silakan coba lagi.');
            $this->redirect('/ppdb/dashboard');
            return;
        }
    }

    /**
     * Upload berkas calon
     * Route: POST /ppdb/berkas/upload
     */
    public function uploadBerkas(): void
    {
        if (!$this->enforcePpdbWritable(true)) {
            return;
        }
        $this->requireAuth();
        if (($_SESSION['user']['role'] ?? null) !== 'calon_siswa') {
            $this->jsonError('Unauthorized', 403);
            return;
        }

        $this->validateCsrf();

        $calonId = $_SESSION['user']['id'];
        $jenisBerkas = $this->getPost('jenis_berkas', '');

        // Validasi jenis berkas
        $jenisValid = array_merge(
            ['ijazah', 'akta_kelahiran', 'rapor', 'kk', 'ktp_ortu', 'pas_foto'],
            self::JENIS_BERKAS_PRESTASI
        );
        if (!in_array($jenisBerkas, $jenisValid)) {
            $this->jsonError('Jenis berkas tidak valid', 400);
            return;
        }

        // Check file upload
        if (
            !isset($_FILES['file'])
            || ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        ) {
            $this->jsonError('File tidak ada', 400);
            return;
        }

        $file = $_FILES['file'];

        // Deteksi MIME dari isi file (bukan dari header yang dikirim client)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string)$finfo->file($file['tmp_name']);

        // Validasi file — pas_foto hanya PNG, max 10MB; yang lain PDF/JPG/PNG, max 5MB
        if ($jenisBerkas === 'pas_foto') {
            $maxSize = 10 * 1024 * 1024; // 10MB
            if ($file['size'] > $maxSize) {
                $this->jsonError('Ukuran file Pas Foto maksimal 10MB', 400);
                return;
            }
            if ($detectedMime !== 'image/png') {
                $this->jsonError('Pas Foto harus berformat PNG', 400);
                return;
            }
        } else {
            $maxSize = 5 * 1024 * 1024; // 5MB
            if ($file['size'] > $maxSize) {
                $this->jsonError('Ukuran file maksimal 5MB', 400);
                return;
            }
            $mimeValid = ['application/pdf', 'image/jpeg', 'image/png'];
            if (!in_array($detectedMime, $mimeValid, true)) {
                $this->jsonError('Tipe file hanya PDF, JPG, PNG', 400);
                return;
            }
        }

        // Whitelist ekstensi agar nama file yang disimpan tidak bisa dieksekusi server
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            $this->jsonError('Format file tidak didukung', 400);
            return;
        }

        // Generate filename unik
        $filename = 'calon_' . $calonId . '_' . $jenisBerkas . '_' . time() . '.' . $extension;
        $uploadPath = STORAGE_PATH . '/uploads/berkas/';

        // Create folder jika belum ada
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        // Upload file
        if (!move_uploaded_file($file['tmp_name'], $uploadPath . $filename)) {
            $this->jsonError('Upload berkas gagal', 500);
            return;
        }

        // Cek berkas lama — tolak jika sudah verified
        $berkaslama = $this->berkasModel->findByJenis($calonId, $jenisBerkas);
        if ($berkaslama && ($berkaslama['status'] ?? '') === 'verified') {
            @unlink($uploadPath . $filename); // hapus file baru yang baru saja diupload
            $this->jsonError('Berkas sudah diverifikasi dan tidak dapat diupload ulang', 422);
            return;
        }

        // Delete berkas lama jika ada (dan belum verified)
        if ($berkaslama) {
            @unlink($uploadPath . $berkaslama['file_path']);
            $this->berkasModel->delete($berkaslama['id']);
        }

        // Save berkas ke database
        try {
            $berkasId = $this->berkasModel->create([
                'calon_id' => $calonId,
                'jenis_berkas' => $jenisBerkas,
                'file_path' => $filename,
                'nama_file_original' => $file['name'],
                'ukuran' => $file['size'],
                'mime_type' => $detectedMime,
                'status' => 'pending',
            ]);

            $nilaiAutoSeeded = false;
            if ($this->hasAllMandatoryUploads($calonId)) {
                $seleksiId = $this->resolveSeleksiIdForCalon($calonId);
                if ($seleksiId > 0) {
                    $nilaiAutoSeeded = $this->nilaiCalonModel
                        ->ensureInitialZeroRow($calonId, $seleksiId);
                    if ($nilaiAutoSeeded) {
                        activity_log(
                            'PPDB Auto Seed Nilai Awal',
                            'nilai_calon_ppdb',
                            0,
                            'create',
                            null,
                            [
                                'calon_id' => $calonId,
                                'seleksi_id' => $seleksiId,
                                'trigger_jenis_berkas' => $jenisBerkas,
                            ]
                        );
                    }
                }
            }

            activity_log('PPDB Upload Berkas', 'berkas_calon', $berkasId, 'create', null, [
                'jenis' => $jenisBerkas,
                'calon_id' => $calonId,
            ]);

            $this->jsonSuccess([
                'message' => 'Berkas berhasil diupload dan menunggu verifikasi',
                'berkas_id' => $berkasId,
                'jenis_berkas' => $jenisBerkas,
                'status' => 'pending',
                'uploaded_at' => date('Y-m-d H:i:s'),
                'verified_at' => null,
                'mime_type' => $detectedMime,
                'view_url' => url('/ppdb/berkas/' . $berkasId),
                'nilai_auto_seeded' => $nilaiAutoSeeded,
            ], 201);
            return;
        } catch (Exception $e) {
            @unlink($uploadPath . $filename);
            log_error('PPDB Upload Berkas Error: ' . $e->getMessage());
            $this->jsonError('Simpan berkas gagal', 500);
        }
    }

    /**
     * Lihat pengumuman hasil seleksi
     * Route: GET /ppdb/pengumuman
     */
    public function showPengumuman(): void
    {
        // Bisa public atau login
        $calonId = null;
        $calon = null;

        if ($this->isAuthenticated() && ($_SESSION['user']['role'] ?? null) === 'calon_siswa') {
            $calonId = $_SESSION['user']['id'];
            $calon = $this->calonModel->getWithTahunAjaran($calonId);
        }

        // Pengumuman berbasis periode seleksi PPDB global, bukan tahun ajaran aktif.
        $seleksi = $this->seleksiModel->getCurrentOrLatest();
        if (!$seleksi) {
            $this->view('errors/404', [
                'title' => 'Pengumuman Tidak Tersedia',
                'message' => 'Periode seleksi PPDB belum tersedia',
            ]);
            return;
        }

        $tahunAjaran = [];
        $tahunAjaranId = (int)($seleksi['tahun_ajaran_id'] ?? 0);
        if ($tahunAjaranId > 0) {
            $tahunAjaran = $this->tahunAjaranModel->findById($tahunAjaranId) ?: [];
        }

        // Get hasil seleksi calon
        $hasilSeleksi = null;
        $offerTargetSeleksiName = null;
        $offerIsPending = false;
        if ($calonId && $seleksi) {
            // Check apakah sudah sampai tanggal pengumuman
            if ($this->seleksiModel->isAnnounced($seleksi['id'])) {
                $hasilSeleksi = $this->hasilModel->getWithCalonData($calonId, $seleksi['id']);

                // Jika cadangan, cek apakah sudah menerima penawaran ke seleksi lain
                if ($hasilSeleksi && ($hasilSeleksi['status_seleksi'] ?? '') === 'cadangan') {
                    $otherResult = $this->hasilModel
                        ->getOtherSeleksiResultForCalon($calonId, $seleksi['id']);
                    if ($otherResult) {
                        $offerTargetSeleksiName = (string)($otherResult['seleksi_nama'] ?? '');
                    } else {
                        // Belum accept offer — cek apakah ada pending offer token
                        $pengaturanModel = new PengaturanModel();
                        $pendingOffer = $pengaturanModel->getPendingOfferByCalon($calonId);
                        if ($pendingOffer) {
                            $targetSeleksiId = (int)($pendingOffer['target_seleksi_id'] ?? 0);
                            if ($targetSeleksiId > 0) {
                                $targetSeleksi = $this->seleksiModel->findById($targetSeleksiId);
                                if ($targetSeleksi) {
                                    $offerTargetSeleksiName = (string)(
                                        $targetSeleksi['nama'] ?? ''
                                    );
                                    $offerIsPending = true;
                                }
                            }
                        }
                    }
                }
            }
        }

        // Tentukan state tampilan pengumuman
        $announced = $seleksi && $this->seleksiModel->isAnnounced($seleksi['id']);
        if (!$seleksi || !$announced) {
            $statePengumuman = 'belum';
        } elseif (!$calonId) {
            $statePengumuman = 'login_required';
        } else {
            $statePengumuman = 'tampil';
        }

        $this->view('ppdb/pengumuman', [
            'title' => 'Pengumuman Hasil Seleksi',
            'calon' => $calon,
            'calonSiswa' => $calon,
            'seleksi' => $seleksi,
            'hasilSeleksi' => $hasilSeleksi,
            'offerTargetSeleksiName' => $offerTargetSeleksiName,
            'offerIsPending' => $offerIsPending,
            'statePengumuman' => $statePengumuman,
            'tahunAjaran' => $tahunAjaran['tahun'] ?? '-',
            'tanggalPengumuman' => $seleksi['tanggal_pengumuman'] ?? '-',
            'breadcrumbs' => [
                ['label' => 'Pengumuman PPDB', 'url' => null],
            ],
        ]);
    }

    /**
     * Logout calon siswa
     * Route: POST /ppdb/logout
     */
    public function logout(): void
    {
        session_destroy();
        $this->redirect('/ppdb/login');
    }

    /**
     * Login sebagai calon siswa (impersonasi — hanya Admin)
     * Route: POST /admin/ppdb/calon-siswa/{id}/login-as
     * Access: Admin only
     */
    public function loginAsCalon(string $id = ''): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $calonId = (int)$id;
        if ($calonId <= 0) {
            $this->setFlash('error', 'ID calon tidak valid');
            $this->redirect('/admin/ppdb/calon-siswa');
            return;
        }

        $calon = $this->calonModel->findById($calonId);
        if (!$calon) {
            $this->setFlash('error', 'Calon siswa tidak ditemukan');
            $this->redirect('/admin/ppdb/calon-siswa');
            return;
        }

        // Simpan sesi admin yang sedang login, untuk bisa kembali
        $adminSession = $_SESSION['user'];

        // Regenerasi session dan set sebagai calon siswa
        session_regenerate_id(true);
        $_SESSION['user_id'] = $calonId;
        $_SESSION['last_activity'] = time();
        $_SESSION['user'] = [
            'id'             => $calonId,
            'email'          => $calon['email'],
            'nama_lengkap'   => $calon['nama_lengkap'],
            'role'           => 'calon_siswa',
            'is_calon'       => true,
            'tahun_ajaran_id' => $calon['tahun_ajaran_id'],
        ];
        // Simpan info impersonasi agar bisa kembali ke admin
        $_SESSION['impersonating_as_calon'] = true;
        $_SESSION['impersonator_admin']      = $adminSession;

        activity_log('Admin Login As Calon', 'calon_siswa', $calonId, 'impersonate');

        $this->redirect('/ppdb/dashboard');
    }

    /**
     * Keluar dari impersonasi calon, kembali ke sesi admin
     * Route: POST /admin/ppdb/exit-impersonate
     */
    public function exitImpersonate(): void
    {
        if (empty($_SESSION['impersonating_as_calon']) || empty($_SESSION['impersonator_admin'])) {
            $this->redirect('/dashboard');
            return;
        }

        $this->validateCsrf();

        $adminData = $_SESSION['impersonator_admin'];

        session_regenerate_id(true);
        $_SESSION['user']          = $adminData;
        $_SESSION['user_id']       = $adminData['id'];
        $_SESSION['last_activity'] = time();
        unset($_SESSION['impersonating_as_calon'], $_SESSION['impersonator_admin']);

        $this->redirect('/admin/ppdb/calon-siswa');
    }

    /**
     * Get current CSRF token for PPDB forms
     * Route: GET /ppdb/api/csrf-token
     * Purpose: Refresh CSRF token dynamically to prevent validation failures
     */
    public function getCsrfToken(): void
    {
        header('Content-Type: application/json');

        // IMPORTANT: Session should already be started in public/index.php
        // Don't call session_start() here - it can cause new sessions to be created
        // and break session persistence

        // Ensure CSRF token exists in session
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        exit(json_encode([
            'success' => true,
            'token' => $_SESSION['csrf_token'],
            'session_id' => session_id(),
            'timestamp' => date('Y-m-d H:i:s.u')
        ]));
    }

    /**
     * Dashboard Analytics PPDB
     * Route: GET /admin/ppdb/dashboard
     * Access: Admin, Guru (panitia_ppdb), Panitia PPDB
     */
    public function dashboardAnalytics(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb', 'guru');

        // Dashboard analytics wajib mengikuti periode seleksi aktif/berjalan.
        $seleksi = $this->seleksiModel->getCurrentRegistrationPeriodGlobal();
        if (!$seleksi) {
            $seleksi = $this->seleksiModel->getLatestActiveByStatusGlobal();
        }

        if (!$seleksi) {
            $this->view('errors/404', [
                'title' => 'Periode PPDB Tidak Ditemukan',
                'message' => 'Tidak ada periode PPDB yang dapat digunakan untuk dashboard',
            ]);
            return;
        }

        $seleksiList = [$seleksi];

        $tahunAjaranId = (int)($seleksi['tahun_ajaran_id'] ?? 0);
        $tanggalMulai = (string)($seleksi['tanggal_mulai'] ?? '');
        $tanggalSelesai = (string)($seleksi['tanggal_selesai'] ?? '');
        $tahunAjaran = $this->tahunAjaranModel->findById($tahunAjaranId) ?: [];

        // Get analytics data
        $analytics = [
            'unique_visitors' => $this->calonModel->getUniqueVisitors(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
            'unique_registrants' => $this->calonModel->getAnalyticsRegistrants(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
            'verified' => $this->calonModel->getAnalyticsVerified(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
            'with_login' => $this->calonModel->getAnalyticsWithLogin(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
            'status_stats' => $this->calonModel->getStatisticByStatus(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
            'draft' => $this->calonModel->getAnalyticsByStatus(
                $tahunAjaranId,
                'draft',
                $tanggalMulai,
                $tanggalSelesai
            ),
            'incomplete_berkas' => $this->berkasModel->getAnalyticsIncompleteBerkas(
                $tahunAjaranId,
                [],
                $tanggalMulai,
                $tanggalSelesai
            ),
            'uploaded_not_verified' => $this->berkasModel->getAnalyticsUploadedNotVerified(
                $tahunAjaranId,
                [],
                $tanggalMulai,
                $tanggalSelesai
            ),
            'complete_berkas' => $this->berkasModel->getAnalyticsCompleteBerkas(
                $tahunAjaranId,
                [],
                $tanggalMulai,
                $tanggalSelesai
            ),
        ];

        // Get daily trend data
        $dailyTrends = [
            'cumulative' => $this->calonModel->getDailyAnalyticsTrend(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
            'daily_registrants' => $this->calonModel->getDailyRegistrants(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
            'berkas' => $this->berkasModel->getDailyBerkasTrend(
                $tahunAjaranId,
                [],
                $tanggalMulai,
                $tanggalSelesai
            ),
            'berkas_approved' => $this->berkasModel->getDailyBerkasApprovedByGender(
                $tahunAjaranId,
                [],
                $tanggalMulai,
                $tanggalSelesai
            ),
            'berkas_by_day' => $this->berkasModel->getBerkasVerifiedByDay(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
            'accumulation' => $this->berkasModel->getAccumulationVerifiedByJenis(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
            'prestasi_stats' => $this->berkasModel->getPrestasiUploadStatistics(
                $tahunAjaranId,
                $tanggalMulai,
                $tanggalSelesai
            ),
        ];

        $distribusiProvinsi = $this->calonModel->getDistribusiProvinsi(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );
        $distribusiKabupatenLahir = $this->calonModel->getDistribusiKabupatenLahir(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );
        $distribusiProvinsiDomisili = $this->calonModel->getDistribusiProvinsiDomisili(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );
        $distribusiKecamatanDomisili = $this->calonModel->getDistribusiKecamatanDomisili(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );
        $domisiliPoints = $this->calonModel->getDomisiliCoordinates(
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai
        );

        // Koordinat sekolah dari pengaturan
        $pengaturanModel = new PengaturanModel();
        $allSettings = $pengaturanModel->getAllPengaturan();
        $sekolahLat  = (float)($allSettings['latitude_sekolah'] ?? 0);
        $sekolahLon  = (float)($allSettings['longitude_sekolah'] ?? 0);
        $sekolahNama = $allSettings['nama_sekolah'] ?? 'Sekolah';

        $this->view('admin/ppdb/dashboard', [
            'title' => 'Dashboard Analytics PPDB',
            'tahunAjaran' => $tahunAjaran,
            'seleksi' => $seleksi,
            'seleksiList' => $seleksiList,
            'analytics' => $analytics,
            'dailyTrends' => $dailyTrends,
            'distribusiProvinsi' => $distribusiProvinsi,
            'distribusiKabupatenLahir' => $distribusiKabupatenLahir,
            'distribusiProvinsiDomisili' => $distribusiProvinsiDomisili,
            'distribusiKecamatanDomisili' => $distribusiKecamatanDomisili,
            'domisiliPoints' => $domisiliPoints,
            'sekolahLat'  => $sekolahLat,
            'sekolahLon'  => $sekolahLon,
            'sekolahNama' => $sekolahNama,
            'breadcrumbs' => [
                ['label' => 'PPDB', 'url' => '/admin/ppdb/calon-siswa'],
                ['label' => 'Dashboard Analytics', 'url' => null],
            ],
        ]);
    }

    /**
     * Admin: Lihat daftar semua calon siswa PPDB
     * Route: GET /admin/ppdb/calon-siswa
     * Access: Admin only
     */
    public function adminListCalon(): void
    {
        $this->requirePpdbPanitiaAccess();

        $isAdminPpdb = $this->isAdminPpdbAccess();
        $activeSeleksi = null;
        $activeSeleksiId = 0;
        if (!$isAdminPpdb) {
            $activeSeleksi = $this->seleksiModel->getCurrentRegistrationPeriodGlobal();
            if (!$activeSeleksi) {
                $activeSeleksi = $this->seleksiModel->getLatestActiveByStatusGlobal();
            }
            if (!$activeSeleksi) {
                $this->setFlash(
                    'error',
                    'Belum ada periode seleksi aktif. '
                    . 'Panitia hanya dapat mengakses periode aktif.'
                );
                $this->redirect('/admin/ppdb/seleksi');
                return;
            }

            $activeSeleksiId = (int)($activeSeleksi['id'] ?? 0);
        }

        $allowedStatus = ['', 'draft', 'lengkap', 'seleksi', 'diterima', 'ditolak', 'aktif'];
        $allowedBerkasFilter = ['', 'incomplete', 'uploaded_not_verified'];
        $allowedEmailFilter = ['', 'unverified'];
        $allowedLoginFilter = ['', 'never_login'];

        $defaultFilters = [
            'status' => '',
            'seleksi_id' => 0,
            'search' => '',
            'jenis_berkas_pending' => '',
            'berkas_filter' => '',
            'email_filter' => '',
            'login_filter' => '',
        ];

        $resetFilters = ((string)$this->getQuery('reset', '0') === '1');
        if ($resetFilters) {
            unset($_SESSION['filters']['ppdb']['calon-siswa']);
        }

        $hasIncomingFilter =
            isset($_GET['status']) ||
            isset($_GET['seleksi_id']) ||
            isset($_GET['search']) ||
            isset($_GET['jenis_berkas_pending']) ||
            isset($_GET['berkas_filter']) ||
            isset($_GET['email_filter']) ||
            isset($_GET['login_filter']);

        if ($hasIncomingFilter) {
            $incoming = [
                'status' => trim((string)$this->getQuery('status', '')),
                'seleksi_id' => max(0, (int)$this->getQuery('seleksi_id', 0)),
                'search' => trim((string)$this->getQuery('search', '')),
                'jenis_berkas_pending' => trim((string)$this->getQuery('jenis_berkas_pending', '')),
                'berkas_filter' => trim((string)$this->getQuery('berkas_filter', '')),
                'email_filter' => trim((string)$this->getQuery('email_filter', '')),
                'login_filter' => trim((string)$this->getQuery('login_filter', '')),
            ];

            if (!in_array($incoming['status'], $allowedStatus, true)) {
                $incoming['status'] = '';
            }
            if (!in_array($incoming['berkas_filter'], $allowedBerkasFilter, true)) {
                $incoming['berkas_filter'] = '';
            }
            if (!in_array($incoming['email_filter'], $allowedEmailFilter, true)) {
                $incoming['email_filter'] = '';
            }
            if (!in_array($incoming['login_filter'], $allowedLoginFilter, true)) {
                $incoming['login_filter'] = '';
            }

            if (!$isAdminPpdb) {
                $incoming['seleksi_id'] = $activeSeleksiId;
            }

            $_SESSION['filters']['ppdb']['calon-siswa'] = $incoming;
            $filters = $incoming;
        } else {
            $stored = $_SESSION['filters']['ppdb']['calon-siswa'] ?? $defaultFilters;
            $filters = [
                'status' => trim((string)($stored['status'] ?? '')),
                'seleksi_id' => max(0, (int)($stored['seleksi_id'] ?? 0)),
                'search' => trim((string)($stored['search'] ?? '')),
                'jenis_berkas_pending' => trim((string)($stored['jenis_berkas_pending'] ?? '')),
                'berkas_filter' => trim((string)($stored['berkas_filter'] ?? '')),
                'email_filter' => trim((string)($stored['email_filter'] ?? '')),
                'login_filter' => trim((string)($stored['login_filter'] ?? '')),
            ];

            if (!in_array($filters['status'], $allowedStatus, true)) {
                $filters['status'] = '';
            }
            if (!in_array($filters['berkas_filter'], $allowedBerkasFilter, true)) {
                $filters['berkas_filter'] = '';
            }
            if (!in_array($filters['email_filter'], $allowedEmailFilter, true)) {
                $filters['email_filter'] = '';
            }
            if (!in_array($filters['login_filter'], $allowedLoginFilter, true)) {
                $filters['login_filter'] = '';
            }

            if (!$isAdminPpdb) {
                $filters['seleksi_id'] = $activeSeleksiId;
            }
        }

        // Get filter params (from incoming or session)
        $status               = $filters['status'];
        $seleksiId            = $filters['seleksi_id'];
        $search               = $filters['search'];
        $jenisBerkasNotVerify = $filters['jenis_berkas_pending'];
        $berkasFilter         = $filters['berkas_filter'];
        $emailFilter          = $filters['email_filter'];
        $loginFilter          = $filters['login_filter'];
        $page                 = max(1, (int) $this->getQuery('page', 1));
        $limit                = 25;

        // Data
        $result = $this->calonModel->paginateWithSeleksi(
            $page,
            $limit,
            0,
            $status,
            $search,
            $seleksiId,
            $jenisBerkasNotVerify,
            $berkasFilter,
            $emailFilter,
            $loginFilter
        );
        $calon      = $result['data'] ?? [];
        $total      = $result['total'] ?? 0;
        $totalPages = $result['last_page'] ?? 1;

        // Daftar periode seleksi lintas tahun ajaran
        if ($isAdminPpdb) {
            $seleksiList = $this->seleksiModel->getAll([], 'tanggal_mulai DESC');
        } else {
            $seleksiList = $activeSeleksi ? [$activeSeleksi] : [];
        }

        // Get status options
        $statusOptions = [
            'draft' => 'Draft',
            'lengkap' => 'Lengkap',
            'seleksi' => 'Dalam Seleksi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'aktif' => 'Aktif (Sudah Siswa)',
        ];

        $this->view('ppdb/admin-list-calon', [
            'title'                => 'Data Pendaftar PPDB',
            'calon'                => $calon,
            'total'                => $total,
            'page'                 => $page,
            'limit'                => $limit,
            'totalPages'           => $totalPages,
            'status'               => $status,
            'seleksiId'            => $seleksiId,
            'search'               => $search,
            'jenisBerkasNotVerify' => $jenisBerkasNotVerify,
            'berkasFilter'         => $berkasFilter,
            'emailFilter'          => $emailFilter,
            'loginFilter'          => $loginFilter,
            'seleksiList'          => $seleksiList,
            'isAdminPpdb'          => $isAdminPpdb,
            'statusOptions'        => $statusOptions,
            'breadcrumbs'          => [
                ['label' => 'PPDB', 'url' => '/admin/ppdb'],
                ['label' => 'Data Pendaftar', 'url' => null],
            ],
        ], ['ppdb-admin-list-calon']);
    }

    /**
     * Halaman input nilai komponen PPDB oleh panitia
     * Route: GET /admin/ppdb/nilai
     * Access: Admin + Panitia PPDB
     */
    public function adminNilaiCalon(): void
    {
        $this->requirePpdbPanitiaAccess();

        $allowedStatus = ['', 'draft', 'lengkap', 'seleksi', 'diterima', 'ditolak', 'aktif'];
        $defaultFilters = [
            'seleksi_id' => 0,
            'search' => '',
            'status' => '',
            'has_prestasi' => 0,
            'has_belum_input' => 0,
        ];

        $resetFilters = ((string)$this->getQuery('reset', '0') === '1');
        if ($resetFilters) {
            unset($_SESSION['filters']['ppdb']['nilai']);
        }

        $hasIncomingFilter =
            isset($_GET['seleksi_id']) ||
            isset($_GET['search']) ||
            isset($_GET['status']) ||
            isset($_GET['has_prestasi']) ||
            isset($_GET['has_belum_input']);

        if ($hasIncomingFilter) {
            $incoming = [
                'seleksi_id' => max(0, (int)$this->getQuery('seleksi_id', 0)),
                'search' => trim((string)$this->getQuery('search', '')),
                'status' => trim((string)$this->getQuery('status', '')),
                'has_prestasi' => (int)$this->getQuery('has_prestasi', 0) === 1 ? 1 : 0,
                'has_belum_input' => (int)$this->getQuery('has_belum_input', 0) === 1 ? 1 : 0,
            ];

            if (!in_array($incoming['status'], $allowedStatus, true)) {
                $incoming['status'] = '';
            }

            $_SESSION['filters']['ppdb']['nilai'] = $incoming;
            $filters = $incoming;
        } else {
            $stored = $_SESSION['filters']['ppdb']['nilai'] ?? $defaultFilters;
            $filters = [
                'seleksi_id' => max(0, (int)($stored['seleksi_id'] ?? 0)),
                'search' => trim((string)($stored['search'] ?? '')),
                'status' => trim((string)($stored['status'] ?? '')),
                'has_prestasi' => ((int)($stored['has_prestasi'] ?? 0) === 1) ? 1 : 0,
                'has_belum_input' => ((int)($stored['has_belum_input'] ?? 0) === 1) ? 1 : 0,
            ];

            if (!in_array($filters['status'], $allowedStatus, true)) {
                $filters['status'] = '';
            }
        }

        $search = $filters['search'];
        $status = $filters['status'];
        $hasPrestasi = ((int)$filters['has_prestasi'] === 1);
        $hasBelumInput = ((int)$filters['has_belum_input'] === 1);
        $selectedSeleksiId = max(0, (int)($filters['seleksi_id'] ?? 0));
        $page = max(1, (int)$this->getQuery('page', 1));
        $limit = 25;

        $activeSeleksi = $this->seleksiModel->getCurrentRegistrationPeriodGlobal();
        if (!$activeSeleksi) {
            $activeSeleksi = $this->seleksiModel->getLatestActiveByStatusGlobal();
        }

        if ($this->isAdminPpdbAccess()) {
            $seleksiList = $this->seleksiModel->getAll([], 'tanggal_mulai DESC');
        } else {
            $seleksiReadable = $this->getReadableSeleksiForPanitiaList();
            $seleksiList = $seleksiReadable ? [$seleksiReadable] : [];
        }

        if ($selectedSeleksiId <= 0) {
            if (!empty($activeSeleksi['id'])) {
                $selectedSeleksiId = (int)$activeSeleksi['id'];
            } elseif (!empty($seleksiList[0]['id'])) {
                $selectedSeleksiId = (int)$seleksiList[0]['id'];
            }
        }

        $seleksi = $this->enforcePanitiaActiveSeleksiAccess($selectedSeleksiId);

        if (!$seleksi) {
            $this->setFlash(
                'error',
                'Belum ada periode seleksi aktif. '
                . 'Halaman nilai hanya menampilkan data periode aktif.'
            );
            $this->redirect('/admin/ppdb/seleksi');
            return;
        }

        $selectedSeleksiId = (int)($seleksi['id'] ?? 0);
        $_SESSION['filters']['ppdb']['nilai']['seleksi_id'] = $selectedSeleksiId;
        $isSeleksiClosed = $this->isSeleksiClosedForNilai($seleksi);

        $tahunAjaran = [];
        $tahunAjaranId = (int)($seleksi['tahun_ajaran_id'] ?? 0);
        if ($tahunAjaranId > 0) {
            $tahunAjaran = $this->tahunAjaranModel->findById($tahunAjaranId) ?: [];
        }

        $this->nilaiCalonModel->syncPrestasiComponentsBySeleksi((int)$seleksi['id']);
        $result = $this->nilaiCalonModel->getListWithCalon(
            (int)$seleksi['id'],
            $page,
            $limit,
            $search,
            $status,
            $hasPrestasi,
            $hasBelumInput
        );
        $belumInputResult = $this->nilaiCalonModel->getListWithCalon(
            (int)$seleksi['id'],
            1,
            1,
            $search,
            $status,
            $hasPrestasi,
            true
        );
        $totalBelumInput = (int)($belumInputResult['total'] ?? 0);
        $statusOptions = [
            '' => 'Semua Status',
            'draft' => 'Draft',
            'lengkap' => 'Lengkap',
            'seleksi' => 'Dalam Seleksi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'aktif' => 'Aktif',
        ];

        $this->view('ppdb/admin-nilai-calon', [
            'title' => 'Input Nilai PPDB',
            'seleksi' => $seleksi,
            'tahunAjaran' => $tahunAjaran,
            'rows' => $result['data'] ?? [],
            'total' => $result['total'] ?? 0,
            'page' => $result['page'] ?? 1,
            'limit' => $result['limit'] ?? $limit,
            'totalPages' => $result['last_page'] ?? 1,
            'seleksiId' => $selectedSeleksiId,
            'seleksiList' => $seleksiList,
            'isSeleksiClosed' => $isSeleksiClosed,
            'search' => $search,
            'status' => $status,
            'hasPrestasi' => $hasPrestasi,
            'hasBelumInput' => $hasBelumInput,
            'totalBelumInput' => $totalBelumInput,
            'statusOptions' => $statusOptions,
            'breadcrumbs' => [
                ['label' => 'PPDB', 'url' => '/admin/ppdb'],
                ['label' => 'Input Nilai', 'url' => null],
            ],
        ], ['ppdb-admin-nilai']);
    }

    /**
     * Panel penilaian khusus bukti prestasi
     * Route: GET /admin/ppdb/prestasi
     * Access: Admin + Panitia PPDB + Guru
     */
    public function adminPrestasiPanel(): void
    {
        $this->requirePpdbPanitiaAccess();

        $search = trim($this->getQuery('search', ''));

        $seleksiId = (int)$this->getQuery('seleksi_id', 0);
        $seleksi = $this->enforcePanitiaActiveSeleksiAccess($seleksiId);
        if (!$seleksi) {
            $this->setFlash('error', 'Periode seleksi tidak ditemukan.');
            $this->redirect('/admin/ppdb/seleksi');
            return;
        }

        $rows = $this->prestasiCalonModel->getBuktiPanelRows((int)$seleksi['id'], $search);
        $master = $this->prestasiCalonModel->getMasterJenisPrestasi();

        $this->view('ppdb/admin-prestasi-panel', [
            'title' => 'Panel Nilai Khusus Prestasi PPDB',
            'seleksi' => $seleksi,
            'rows' => $rows,
            'search' => $search,
            'masterPrestasi' => $master,
            'breadcrumbs' => [
                ['label' => 'PPDB', 'url' => '/admin/ppdb'],
                ['label' => 'Panel Prestasi', 'url' => null],
            ],
        ]);
    }

    /**
     * Simpan penilaian khusus bukti prestasi
     * Route: POST /admin/ppdb/prestasi/nilai
     * Access: Admin + Panitia PPDB + Guru
     */
    public function saveNilaiPrestasiKhusus(): void
    {
        $this->requirePpdbPanitiaAccess();
        $this->validateCsrf();

        if (!$this->enforcePpdbWritable(false, '/admin/ppdb/prestasi')) {
            return;
        }

        $berkasId = (int)$this->getPost('berkas_id', 0);
        $seleksiId = (int)$this->getPost('seleksi_id', 0);
        $jenisPrestasi = trim((string)$this->getPost('jenis_prestasi', ''));
        $tingkat = trim((string)$this->getPost('tingkat', ''));
        $peringkat = trim((string)$this->getPost('peringkat', ''));
        $poinPrestasi = (int)$this->getPost('poin_prestasi', -1);
        $catatan = trim((string)$this->getPost('catatan_verifikasi', ''));
        $tanggal = trim((string)$this->getPost('tanggal_pencapaian', ''));

        $tingkatValid = ['kabupaten', 'provinsi', 'nasional', 'internasional'];
        $peringkatValid = ['1st', '2nd', '3rd', 'peserta'];

        if ($berkasId <= 0 || $seleksiId <= 0) {
            $this->setFlash('error', 'Data berkas/seleksi tidak valid.');
            $this->redirect('/admin/ppdb/prestasi');
            return;
        }

        if (!$this->enforcePanitiaActiveSeleksiAccess($seleksiId)) {
            return;
        }
        if (!$this->enforceSeleksiNilaiWritable($seleksiId, false, '/admin/ppdb/prestasi')) {
            return;
        }
        if ($jenisPrestasi === '' || $tingkat === '' || $peringkat === '') {
            $this->setFlash('error', 'Jenis prestasi, tingkat, dan peringkat wajib diisi.');
            $this->redirect('/admin/ppdb/prestasi');
            return;
        }
        if (!in_array($tingkat, $tingkatValid, true)) {
            $this->setFlash('error', 'Tingkat prestasi tidak valid.');
            $this->redirect('/admin/ppdb/prestasi');
            return;
        }
        if (!in_array($peringkat, $peringkatValid, true)) {
            $this->setFlash('error', 'Peringkat prestasi tidak valid.');
            $this->redirect('/admin/ppdb/prestasi');
            return;
        }
        if ($poinPrestasi < 0 || $poinPrestasi > 100) {
            $this->setFlash('error', 'Poin prestasi harus dalam rentang 0-100.');
            $this->redirect('/admin/ppdb/prestasi');
            return;
        }

        $auth = $this->authUser();
        $ok = $this->prestasiCalonModel->upsertNilaiKhususByBerkas(
            $berkasId,
            $jenisPrestasi,
            $tingkat,
            $peringkat,
            $poinPrestasi,
            $catatan,
            (int)($auth['id'] ?? 0),
            $tanggal !== '' ? $tanggal : null
        );

        if (!$ok) {
            $this->setFlash('error', 'Gagal menyimpan nilai khusus bukti prestasi.');
            $this->redirect('/admin/ppdb/prestasi');
            return;
        }

        $this->nilaiCalonModel->syncPrestasiComponentsBySeleksi($seleksiId);

        $search = trim((string)$this->getPost('search', ''));
        $redirectUrl = '/admin/ppdb/prestasi?seleksi_id=' . $seleksiId;
        if ($search !== '') {
            $redirectUrl .= '&search=' . urlencode($search);
        }

        $this->setFlash(
            'success',
            'Nilai khusus bukti prestasi berhasil disimpan '
            . 'dan disinkronkan ke Input Nilai PPDB.'
        );
        $this->redirect($redirectUrl);
    }

    /**
     * API update nilai komponen calon PPDB
     * Route: PUT /api/ppdb/nilai-calon/{id}
     */
    public function updateNilaiCalon(string $id = ''): void
    {
        $this->requirePpdbPanitiaAccess(true);
        $this->validateCsrf();
        header('Content-Type: application/json');

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        $calonId = (int)$id;
        if ($calonId <= 0) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'message' => 'ID calon tidak valid']));
        }

        $input = $this->getAllPost();
        $seleksiId = (int)($input['seleksi_id'] ?? 0);
        $nilaiInternal = (float)($input['nilai_ujian_internal'] ?? -1);
        $nilaiTka = (float)($input['nilai_tka'] ?? -1);
        $nilaiRapor = (float)($input['nilai_rapor_8_9'] ?? -1);

        $errors = [];
        if ($seleksiId <= 0) {
            $errors['seleksi_id'] = 'Seleksi harus dipilih';
        }
        if ($nilaiInternal < 0 || $nilaiInternal > 100) {
            $errors['nilai_ujian_internal'] = 'Nilai ujian internal harus pada rentang 0-100';
        }
        if ($nilaiTka < 0 || $nilaiTka > 100) {
            $errors['nilai_tka'] = 'Nilai TKA harus pada rentang 0-100';
        }
        if ($nilaiRapor < 0 || $nilaiRapor > 100) {
            $errors['nilai_rapor_8_9'] = 'Nilai rapor harus pada rentang 0-100';
        }
        if (!empty($errors)) {
            http_response_code(422);
            exit(json_encode([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $errors,
            ]));
        }

        $seleksiAkses = $this->enforcePanitiaActiveSeleksiAccess($seleksiId, true);
        if (!$seleksiAkses) {
            return;
        }
        if (!$this->enforceSeleksiNilaiWritable($seleksiId, true)) {
            return;
        }

        $authUser = $this->authUser();
        $ok = $this->nilaiCalonModel->updateKomponenNilai(
            $calonId,
            $seleksiId,
            [
                'nilai_ujian_internal' => $nilaiInternal,
                'nilai_tka' => $nilaiTka,
                'nilai_rapor_8_9' => $nilaiRapor,
            ],
            (int)($authUser['id'] ?? 0)
        );

        if (!$ok) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'message' => 'Gagal menyimpan nilai calon']));
        }

        $rankingData = $this->nilaiCalonModel->getNilaiDanRankingByCalon($calonId, $seleksiId);

        exit(json_encode([
            'success' => true,
            'message' => 'Nilai calon berhasil diperbarui',
            'data' => [
                'calon_id' => $calonId,
                'seleksi_id' => $seleksiId,
                'nilai_akhir_komposit' => isset($rankingData['nilai_akhir_komposit'])
                    ? (float)$rankingData['nilai_akhir_komposit']
                    : null,
                'ranking_global' => isset($rankingData['ranking_global'])
                    ? (int)$rankingData['ranking_global']
                    : null,
            ],
        ]));
    }

    /**
     * Export CSV nilai komponen calon PPDB
     * Route: GET /admin/ppdb/nilai/export
     */
    public function exportNilaiCalonCsv(): void
    {
        $this->requirePpdbPanitiaAccess();

        $search = trim($this->getQuery('search', ''));
        $status = trim($this->getQuery('status', ''));
        $hasPrestasi = (bool)(int)$this->getQuery('has_prestasi', 0);
        $hasBelumInput = (bool)(int)$this->getQuery('has_belum_input', 0);

        $seleksiId = (int)$this->getQuery('seleksi_id', 0);
        $seleksi = $this->enforcePanitiaActiveSeleksiAccess($seleksiId);
        if (!$seleksi) {
            $this->setFlash('error', 'Periode seleksi tidak ditemukan.');
            $this->redirect('/admin/ppdb/nilai');
            return;
        }

        $this->nilaiCalonModel->syncPrestasiComponentsBySeleksi((int)$seleksi['id']);
        $rows = $this->nilaiCalonModel->getExportRows(
            (int)$seleksi['id'],
            $search,
            $status,
            $hasPrestasi,
            $hasBelumInput
        );

        header('Content-Type: text/csv; charset=utf-8');
        header(
            'Content-Disposition: attachment; filename="nilai-calon-ppdb-'
            . date('Ymd-His') . '.csv"'
        );

        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'calon_id', 'nama_lengkap', 'email', 'no_hp', 'status',
            'nilai_ujian_internal', 'nilai_tka', 'nilai_rapor_8_9',
            'poin_prestasi_raw', 'nilai_prestasi', 'nilai_akhir_komposit', 'updated_at'
        ]);

        foreach ($rows as $row) {
            fputcsv($out, [
                $row['calon_id'] ?? '',
                $row['nama_lengkap'] ?? '',
                $row['email'] ?? '',
                $row['no_hp'] ?? '',
                $row['status'] ?? '',
                $row['nilai_ujian_internal'] ?? '',
                $row['nilai_tka'] ?? '',
                $row['nilai_rapor_8_9'] ?? '',
                $row['poin_prestasi_raw'] ?? '',
                $row['nilai_prestasi'] ?? '',
                $row['nilai_akhir_komposit'] ?? '',
                $row['updated_at'] ?? '',
            ]);
        }

        fclose($out);
        exit;
    }

    /**
     * API riwayat perubahan nilai calon PPDB
     * Route: GET /api/ppdb/nilai-calon/{id}/history
     */
    public function getNilaiCalonHistory(string $id = ''): void
    {
        $this->requirePpdbPanitiaAccess(true);
        header('Content-Type: application/json');

        $calonId = (int)$id;
        $seleksiId = (int)$this->getQuery('seleksi_id', 0);
        $limit = (int)$this->getQuery('limit', 30);

        if ($calonId <= 0 || $seleksiId <= 0) {
            http_response_code(422);
            exit(json_encode([
                'success' => false,
                'message' => 'Parameter calon_id / seleksi_id tidak valid',
            ]));
        }

        $seleksiAkses = $this->enforcePanitiaActiveSeleksiAccess($seleksiId, true);
        if (!$seleksiAkses) {
            return;
        }

        $rows = $this->nilaiCalonModel->getHistoryByCalon($calonId, $seleksiId, $limit);

        exit(json_encode([
            'success' => true,
            'data' => $rows,
            'total' => count($rows),
        ]));
    }

    /**
     * API generate nilai massal PPDB
     * Route: POST /api/ppdb/nilai-calon/generate
     */
    public function generateNilaiCalon(): void
    {
        $this->requirePpdbPanitiaAccess(true);
        $this->validateCsrf();
        header('Content-Type: application/json');

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        if (!$this->isAdminPpdbAccess()) {
            http_response_code(403);
            exit(json_encode([
                'success' => false,
                'message' => 'Akses ditolak. Generate nilai massal hanya untuk admin.',
            ]));
        }

        $input = $this->getAllPost();
        $force = !empty($input['force']);
        $seleksiId = (int)($input['seleksi_id'] ?? 0);

        if ($seleksiId > 0) {
            if (!$this->enforcePanitiaActiveSeleksiAccess($seleksiId, true)) {
                return;
            }
            if (!$this->enforceSeleksiNilaiWritable($seleksiId, true)) {
                return;
            }
        }

        $scriptPath = ROOT_PATH . '/generator_ppdb_nilai.php';
        if (!file_exists($scriptPath)) {
            http_response_code(500);
            exit(json_encode([
                'success' => false,
                'message' => 'Script generator_ppdb_nilai.php tidak ditemukan',
            ]));
        }

        $phpBin = PHP_BINARY ?: 'php';
        $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($scriptPath)
            . ($force ? ' --force' : '');

        $output = [];
        $exitCode = 0;
        exec($cmd . ' 2>&1', $output, $exitCode);

        if ($exitCode !== 0) {
            http_response_code(500);
            exit(json_encode([
                'success' => false,
                'message' => 'Generate nilai gagal',
                'output' => $output,
            ]));
        }

        exit(json_encode([
            'success' => true,
            'message' => 'Generate nilai selesai',
            'output' => $output,
        ]));
    }

    /**
     * Halaman detail calon siswa
     * Route: GET /admin/ppdb/calon-siswa/{id}
     * Access: Admin
     */
    public function detailCalon(string $id = ''): void
    {
        $this->requirePpdbPanitiaAccess();

        $calonId = (int)$id;
        if ($calonId <= 0) {
            $this->redirect('/admin/ppdb/calon-siswa');
            return;
        }

        if (!$this->enforcePanitiaActiveCalonAccess($calonId)) {
            return;
        }

        $calon = $this->calonModel->getWithTahunAjaran($calonId);
        if (!$calon) {
            $this->redirect('/admin/ppdb/calon-siswa');
            return;
        }

        $berkas = $this->berkasModel->getByCalonId($calonId);
        $masterPrestasi = $this->prestasiCalonModel->getMasterJenisPrestasi();

        $statusOptions = [
            'draft'   => 'Draft',
            'lengkap' => 'Lengkap',
            'seleksi' => 'Dalam Seleksi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'aktif'   => 'Aktif (Sudah Siswa)',
        ];

        // Koordinat sekolah untuk peta domisili (read-only)
        $pengaturanModel = new PengaturanModel();
        $allSettings = $pengaturanModel->getAllPengaturan();
        $sekolahLat  = (float)($allSettings['latitude_sekolah'] ?? 0);
        $sekolahLon  = (float)($allSettings['longitude_sekolah'] ?? 0);
        $sekolahNama = $allSettings['nama_sekolah'] ?? 'Sekolah';

        $this->view('ppdb/admin-detail-calon', [
            'title'         => 'Detail Calon Siswa',
            'calon'         => $calon,
            'berkas'        => $berkas,
            'masterPrestasi' => $masterPrestasi,
            'statusOptions' => $statusOptions,
            'sekolahLat'    => $sekolahLat,
            'sekolahLon'    => $sekolahLon,
            'sekolahNama'   => $sekolahNama,
            'breadcrumbs'   => [
                ['label' => 'PPDB',           'url' => '/admin/ppdb'],
                ['label' => 'Data Pendaftar', 'url' => '/admin/ppdb/calon-siswa'],
                ['label' => htmlspecialchars($calon['nama_lengkap'] ?? 'Detail'), 'url' => null],
            ],
        ]);
    }

    /**
     * Halaman edit calon siswa
     * Route: GET /admin/ppdb/calon-siswa/{id}/edit
     * Access: Admin
     */
    public function editCalon(string $id = ''): void
    {
        $this->requirePpdbPanitiaAccess();

        $calonId = (int)$id;
        if ($calonId <= 0) {
            $this->redirect('/admin/ppdb/calon-siswa');
            return;
        }

        if (!$this->enforcePanitiaActiveCalonAccess($calonId)) {
            return;
        }

        $calon = $this->calonModel->getWithTahunAjaran($calonId);
        if (!$calon) {
            $this->redirect('/admin/ppdb/calon-siswa');
            return;
        }

        // Get status options
        $statusOptions = [
            'draft' => 'Draft',
            'lengkap' => 'Lengkap',
            'seleksi' => 'Dalam Seleksi',
            'diterima' => 'Diterima',
            'ditolak' => 'Ditolak',
            'aktif' => 'Aktif (Sudah Siswa)',
        ];

        // Koordinat sekolah untuk marker peta
        $pengaturanModel = new PengaturanModel();
        $allSettings = $pengaturanModel->getAllPengaturan();
        $sekolahLat  = (float)($allSettings['latitude_sekolah'] ?? 0);
        $sekolahLon  = (float)($allSettings['longitude_sekolah'] ?? 0);
        $sekolahNama = $allSettings['nama_sekolah'] ?? 'Sekolah';

        $this->view('ppdb/admin-edit-calon', [
            'title' => 'Edit Data Calon Siswa',
            'calon' => $calon,
            'statusOptions' => $statusOptions,
            'sekolahLat'  => $sekolahLat,
            'sekolahLon'  => $sekolahLon,
            'sekolahNama' => $sekolahNama,
            'scripts' => ['ppdb-admin-edit-calon'],
            'breadcrumbs' => [
                ['label' => 'PPDB', 'url' => '/admin/ppdb'],
                ['label' => 'Data Pendaftar', 'url' => '/admin/ppdb/calon-siswa'],
                ['label' => 'Edit', 'url' => null],
            ],
        ]);
    }

    /**
     * Update calon siswa
     * Route: PUT /admin/ppdb/calon-siswa/{id}
     * Access: Admin
     */
    public function updateCalon(string $id = ''): void
    {
        $this->requirePpdbPanitiaAccess(true);
        header('Content-Type: application/json');

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        $calonId = (int)$id;
        if ($calonId <= 0) {
            http_response_code(422);
            exit(json_encode(['success' => false, 'message' => 'ID calon tidak valid']));
        }

        if (!$this->enforcePanitiaActiveCalonAccess($calonId, true)) {
            return;
        }

        $calon = $this->calonModel->findById($calonId);
        if (!$calon) {
            http_response_code(404);
            exit(json_encode([
                'success' => false,
                'message' => 'Data calon siswa tidak ditemukan',
            ]));
        }

        // Get JSON data from request body
        $input = json_decode(file_get_contents('php://input'), true) ?? [];

        // Extract fields
        $nama = trim($input['nama_lengkap'] ?? '');
        $status = trim($input['status'] ?? '');
        $statusPembayaran = trim($input['status_pembayaran'] ?? '');
        $noHp = trim($input['no_hp'] ?? '');
        $provinsiDomisili  = trim($input['provinsi_domisili'] ?? '');
        $kotaDomisili      = trim($input['kota_domisili'] ?? '');
        $kecamatanDomisili = trim($input['kecamatan_domisili'] ?? '');
        $desaDomisili      = trim($input['desa_domisili'] ?? '');
        $latDomisili       = isset($input['lat_domisili']) && $input['lat_domisili'] !== ''
                             ? (float)$input['lat_domisili'] : null;
        $lonDomisili       = isset($input['lon_domisili']) && $input['lon_domisili'] !== ''
                             ? (float)$input['lon_domisili'] : null;
        // Sanity-check: koordinat harus dalam bounding box Indonesia
        if ($latDomisili !== null && ($latDomisili < -11.0 || $latDomisili > 6.0)) {
            $latDomisili = null;
            $lonDomisili = null;
        }
        if ($lonDomisili !== null && ($lonDomisili < 95.0 || $lonDomisili > 141.0)) {
            $latDomisili = null;
            $lonDomisili = null;
        }

        $provinsiLahir  = trim($input['provinsi_lahir'] ?? '');
        $kotaLahir      = trim($input['kota_lahir'] ?? '');
        $kecamatanLahir = trim($input['kecamatan_lahir'] ?? '');
        $desaLahir      = trim($input['desa_lahir'] ?? '');

        // Validation
        $errors = [];
        if (empty($nama)) {
            $errors['nama_lengkap'] = 'Nama lengkap wajib diisi';
        }
        if (empty($status)) {
            $errors['status'] = 'Status wajib dipilih';
        }

        if (!empty($errors)) {
            http_response_code(422);
            exit(json_encode([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $errors,
            ]));
        }

        // Build update data
        $updateData = [
            'nama_lengkap' => $nama,
            'status' => $status,
        ];

        if (!empty($noHp)) {
            $updateData['no_hp'] = $noHp;
        }

        $alamat = trim($input['alamat'] ?? '');
        if ($alamat !== '') {
            $updateData['alamat'] = $alamat;
        }

        if (!empty($statusPembayaran)) {
            $updateData['status_pembayaran'] = $statusPembayaran;
        }

        if ($provinsiDomisili !== '') {
            $updateData['provinsi_domisili']  = $provinsiDomisili;
            $updateData['kota_domisili']      = $kotaDomisili;
            $updateData['kecamatan_domisili'] = $kecamatanDomisili;
            $updateData['desa_domisili']      = $desaDomisili;
            if ($latDomisili !== null && $lonDomisili !== null) {
                $updateData['lat_domisili'] = $latDomisili;
                $updateData['lon_domisili'] = $lonDomisili;
            }
        }

        if ($provinsiLahir !== '') {
            $updateData['provinsi_lahir']  = $provinsiLahir;
            $updateData['kota_lahir']      = $kotaLahir;
            $updateData['kecamatan_lahir'] = $kecamatanLahir;
            $updateData['desa_lahir']      = $desaLahir;
        }

        $tempatLahirInput = trim($input['tempat_lahir'] ?? '');
        if ($tempatLahirInput !== '') {
            $updateData['tempat_lahir'] = $tempatLahirInput;
        }

        // Update database
        if (!$this->calonModel->update($calonId, $updateData)) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'message' => 'Gagal menyimpan data']));
        }

        exit(json_encode([
            'success' => true,
            'message' => 'Data calon siswa berhasil diperbarui',
            'data' => [
                'id' => $calonId,
                'nama_lengkap' => $nama,
                'status' => $status,
            ]
        ]));
    }


    public function showPembayaran(): void
    {
        $this->requireAuth();

        $calonId = $_SESSION['user']['id'] ?? null;
        $calon = $this->calonModel->findById($calonId);

        if (!$calon) {
            $this->redirect('/ppdb/login');
            return;
        }

        // Hanya calon yang berstatus diterima yang boleh akses
        if (($calon['status'] ?? '') !== 'diterima') {
            $this->redirect('/ppdb/dashboard');
            return;
        }

        // Pembayaran berbasis periode seleksi PPDB global.
        $seleksiAktif = $this->seleksiModel->getCurrentOrLatest();

        // Get pembayaran
        $pembayaran = ($seleksiAktif)
            ? $this->pembayaranModel->getByCalon($calonId, $seleksiAktif['id'])
            : false;

        $this->render('ppdb/pembayaran', [
            'calonSiswa' => $calon,
            'pembayaran' => $pembayaran,
            'pembayaranStatus' => $pembayaran['status'] ?? 'pending',
            'nominalPembayaran' => $pembayaran['nominal'] ?? 500000,
            'tahunAjaran' => $pembayaran['tahun_ajaran'] ?? 'N/A',
            'breadcrumbs' => [
                ['label' => 'Pembayaran', 'url' => null],
            ],
        ]);
    }

    /**
     * Process pembayaran
     * Route: POST /ppdb/pembayaran/process
     * Access: Ajax (calon siswa)
     */
    public function processPembayaran(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        header('Content-Type: application/json');

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        $calonId = $_SESSION['user']['id'] ?? null;
        $metode = $_POST['metode'] ?? null;

        if (!$metode || !in_array($metode, ['transfer', 'ewallet', 'card', 'va'])) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'message' => 'Metode pembayaran tidak valid']));
        }

        // Ambil periode seleksi global untuk mendapatkan seleksi_id.
        $seleksiAktif = $this->seleksiModel->getCurrentOrLatest();

        if (!$seleksiAktif) {
            http_response_code(404);
            exit(json_encode(['success' => false, 'message' => 'Periode seleksi tidak ditemukan']));
        }

        // Get pembayaran
        $pembayaran = $this->pembayaranModel->getByCalon($calonId, $seleksiAktif['id']);

        if (!$pembayaran) {
            http_response_code(404);
            exit(json_encode(['success' => false, 'message' => 'Data pembayaran tidak ditemukan']));
        }

        // TODO: Integrasi dengan gateway pembayaran (Midtrans/iPaymu)
        $redirectUrl = '/callback/pembayaran?id=' . $pembayaran['id'] . '&method=' . $metode;

        echo json_encode([
            'success' => true,
            'data' => ['redirect_url' => $redirectUrl],
            'message' => 'Pembayaran siap diproses',
        ]);
        exit;
    }

    /**
     * Halaman registrasi ulang
     * Route: GET /ppdb/registrasi-ulang
     * Access: Calon siswa yang sudah diterima dan pembayaran verified
     */
    public function showRegistrasiUlang(): void
    {
        $this->requireAuth();

        $calonId = $_SESSION['user']['id'] ?? null;
        $calon = $this->calonModel->findById($calonId);

        if (!$calon) {
            $this->redirect('/ppdb/login');
            return;
        }

        // Check: harus diterima dan pembayaran verified
        if ($calon['status'] !== 'diterima' || $calon['status_pembayaran'] !== 'verified') {
            $this->redirect('/ppdb/pengumuman');
            return;
        }

        // Generate default NISN & NIS
        $registrasiModel = new \App\Models\RegistrasiUlangModel();
        $autoNisn = $registrasiModel->generateNISN();
        $autoNis = ''; // Will be generated when kelas is selected

        // Get kelas list
        $kelasModel = new \App\Models\KelasModel();
        $kelasList = $kelasModel->getAll();

        $this->render('ppdb/registrasi-ulang', [
            'calonSiswa' => $calon,
            'autoNisn' => $autoNisn,
            'autoNis' => $autoNis,
            'kelasList' => $kelasList,
            'registrasiStatus' => 'draft',
            'breadcrumbs' => [
                ['label' => 'Registrasi Ulang', 'url' => null],
            ],
        ]);
    }

    /**
     * Finalize registrasi ulang
     * Route: POST /ppdb/registrasi-ulang/finalize
     * Access: Calon siswa yang sudah diterima
     */
    public function finalizeRegistrasi(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        header('Content-Type: application/json');

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        $calonId = $_SESSION['user']['id'] ?? null;
        $kelasId = (int)($_POST['kelas_id'] ?? 0);
        $nisn = $_POST['nisn'] ?? '';
        $nis = $_POST['nis'] ?? '';

        $calon = $this->calonModel->findById($calonId);

        if (!$calon) {
            http_response_code(401);
            exit(json_encode(['success' => false, 'message' => 'User tidak valid']));
        }

        // Validate
        $errors = [];
        if ($kelasId === 0) {
            $errors['kelas_id'] = 'Kelas wajib dipilih';
        }
        if (empty($nisn)) {
            $errors['nisn'] = 'NISN wajib diisi';
        }
        if (empty($nis)) {
            $errors['nis'] = 'NIS wajib diisi';
        }

        if (!empty($errors)) {
            http_response_code(422);
            exit(json_encode([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $errors,
            ]));
        }

        // Create siswa record from calon
        $registrasiModel = new \App\Models\RegistrasiUlangModel();
        $siswaModel = new \App\Models\SiswaModel();

        try {
            // Create registrasi_ulang record
            $stmt = $this->pdo->prepare("
                INSERT INTO registrasi_ulang (calon_id, kelas_id, nisn, nis, status, created_at)
                VALUES (:calon_id, :kelas_id, :nisn, :nis, 'completed', NOW())
            ");
            $stmt->execute([
                ':calon_id' => $calonId,
                ':kelas_id' => $kelasId,
                ':nisn' => $nisn,
                ':nis' => $nis,
            ]);

            // Create siswa record
            $siswaId = $siswaModel->create([
                'nisn' => $nisn,
                'nis' => $nis,
                'nama_lengkap' => $calon['nama_lengkap'],
                'jenis_kelamin' => $calon['jenis_kelamin'],
                'tanggal_lahir' => $calon['tanggal_lahir'],
                'tempat_lahir' => $calon['tempat_lahir'],
                'kelas_id' => $kelasId,
                'tahun_ajaran' => $calon['tahun_ajaran'],
                'status' => 'aktif',
            ]);

            // Create user account for siswa
            $userModel = new \App\Models\UserModel();
            $userModel->create([
                'nama' => $calon['nama_lengkap'],
                'email' => $calon['email'],
                'password' => password_hash($calon['email'], PASSWORD_BCRYPT),
                'role' => 'siswa',
                'siswa_id' => $siswaId,
                'status' => 'aktif',
            ]);

            // Update calon status
            $this->calonModel->updateStatus($calonId, 'aktif');

            activity_log('create', 'siswa', $siswaId, ['dari_ppdb' => true]);

            echo json_encode([
                'success' => true,
                'message' => 'Registrasi berhasil! Anda sekarang menjadi siswa aktif.',
            ]);
            exit;
        } catch (\Exception $e) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'message' => $e->getMessage()]));
        }
    }

    /**
     * Serve berkas (file) calon siswa — hanya untuk pemilik atau admin/panitia.
     * File TIDAK boleh diakses langsung dari URL storage.
     * GET /ppdb/berkas/{id}
     */
    /**
     * Verifikasi berkas calon siswa
     * POST /admin/ppdb/berkas/{id}/verify
     */
    public function verifyBerkas(string $id = ''): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');
        header('Content-Type: application/json');
        $this->validateCsrf();

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        $berkasId = (int)$id;
        if ($berkasId <= 0) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'message' => 'ID berkas tidak valid']));
        }

        $berkas = $this->berkasModel->findById($berkasId);
        if (!$berkas) {
            http_response_code(404);
            exit(json_encode(['success' => false, 'message' => 'Berkas tidak ditemukan']));
        }

        $authUser = $this->authUser();
        $catatan  = trim($this->getPost('catatan', ''));

        $isBerkasPrestasi = in_array(
            (string)($berkas['jenis_berkas'] ?? ''),
            self::JENIS_BERKAS_PRESTASI,
            true
        );
        if ($isBerkasPrestasi) {
            $jenisPrestasi = trim((string)$this->getPost('jenis_prestasi', ''));
            $tingkat = trim((string)$this->getPost('tingkat', ''));
            $peringkat = trim((string)$this->getPost('peringkat', ''));
            $poinPrestasi = (int)$this->getPost('poin_prestasi', -1);
            $tanggalPencapaian = trim((string)$this->getPost('tanggal_pencapaian', ''));

            $tingkatValid = ['kabupaten', 'provinsi', 'nasional', 'internasional'];
            $peringkatValid = ['1st', '2nd', '3rd', 'peserta'];

            if (
                $jenisPrestasi === ''
                || $tingkat === ''
                || $peringkat === ''
                || $poinPrestasi < 0
            ) {
                http_response_code(422);
                exit(json_encode([
                    'success' => false,
                    'message' => 'Verifikasi berkas prestasi wajib disertai '
                        . 'penilaian jenis, tingkat, peringkat, dan poin.',
                ]));
            }
            if (
                !in_array($tingkat, $tingkatValid, true)
                || !in_array($peringkat, $peringkatValid, true)
            ) {
                http_response_code(422);
                exit(json_encode([
                    'success' => false,
                    'message' => 'Nilai tingkat/peringkat prestasi tidak valid.',
                ]));
            }

            $okPrestasi = $this->prestasiCalonModel->upsertNilaiKhususByBerkas(
                $berkasId,
                $jenisPrestasi,
                $tingkat,
                $peringkat,
                $poinPrestasi,
                $catatan,
                (int)$authUser['id'],
                $tanggalPencapaian !== '' ? $tanggalPencapaian : null
            );
            if (!$okPrestasi) {
                http_response_code(500);
                exit(json_encode([
                    'success' => false,
                    'message' => 'Gagal menyimpan nilai prestasi dari berkas.',
                ]));
            }
        }

        $ok = $this->berkasModel->verify($berkasId, (int)$authUser['id'], $catatan ?: null);

        if (!$ok) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'message' => 'Gagal memverifikasi berkas']));
        }

        if ($isBerkasPrestasi) {
            $calon = $this->calonModel->findById((int)$berkas['calon_id']);
            $tahunAjaranId = (int)($calon['tahun_ajaran_id'] ?? 0);
            if ($tahunAjaranId > 0) {
                $seleksiAktif = $this->seleksiModel->getActive($tahunAjaranId);
                if (!$seleksiAktif) {
                    $seleksiAktif = $this->seleksiModel
                        ->getByTahunAjaran($tahunAjaranId)[0] ?? null;
                }
                if ($seleksiAktif) {
                    $this->nilaiCalonModel
                        ->syncPrestasiComponentsBySeleksi((int)$seleksiAktif['id']);
                }
            }
        }

        activity_log('PPDB Verifikasi Berkas', 'berkas_calon', $berkasId, 'verify');
        exit(json_encode(['success' => true, 'message' => 'Berkas berhasil diverifikasi']));
    }

    /**
     * Tolak berkas calon siswa
     * POST /admin/ppdb/berkas/{id}/reject
     */
    public function rejectBerkas(string $id = ''): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');
        header('Content-Type: application/json');
        $this->validateCsrf();

        if (!$this->enforcePpdbWritable(true)) {
            return;
        }

        $berkasId = (int)$id;
        if ($berkasId <= 0) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'message' => 'ID berkas tidak valid']));
        }

        $berkas = $this->berkasModel->findById($berkasId);
        if (!$berkas) {
            http_response_code(404);
            exit(json_encode(['success' => false, 'message' => 'Berkas tidak ditemukan']));
        }

        $alasan = trim($this->getPost('alasan', ''));
        if (empty($alasan)) {
            http_response_code(422);
            exit(json_encode(['success' => false, 'message' => 'Alasan penolakan harus diisi']));
        }

        $authUser = $this->authUser();
        $ok = $this->berkasModel->reject($berkasId, (int)$authUser['id'], $alasan);

        if (!$ok) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'message' => 'Gagal menolak berkas']));
        }

        activity_log('PPDB Tolak Berkas', 'berkas_calon', $berkasId, 'reject');
        exit(json_encode(['success' => true, 'message' => 'Berkas ditolak']));
    }

    /**
     * Serve berkas (file) calon siswa — hanya untuk pemilik atau admin/panitia.
     * File TIDAK boleh diakses langsung dari URL storage.
     * GET /ppdb/berkas/{id}
     */
    public function viewBerkas(string $id = ''): void
    {
        // Wajib login (calon_siswa, admin, atau panitia_ppdb)
        if (!$this->isAuthenticated()) {
            http_response_code(401);
            exit('Unauthorized');
        }

        $berkasId = (int)$id;
        if ($berkasId <= 0) {
            http_response_code(400);
            exit('ID berkas tidak valid');
        }

        $berkas = $this->berkasModel->findById($berkasId);
        if (!$berkas) {
            http_response_code(404);
            exit('Berkas tidak ditemukan');
        }

        $role      = $_SESSION['user']['role'] ?? '';
        $ppdbRole  = $_SESSION['user']['ppdb_role'] ?? '';
        $sessionId = (int)($_SESSION['user']['id'] ?? 0);

        // Otorisasi: calon_siswa hanya boleh lihat miliknya sendiri
        if ($role === 'calon_siswa') {
            if ((int)$berkas['calon_id'] !== $sessionId) {
                http_response_code(403);
                exit('Akses ditolak');
            }
        } else {
            $isPanitia = $ppdbRole === 'panitia_ppdb'
                || ($role === 'guru'
                    && $sessionId > 0
                    && $this->panitiaModel->isPanitia($sessionId));

            // Hanya admin dan panitia PPDB aktif yang boleh melihat berkas calon lain
            if ($role !== 'admin' && !$isPanitia) {
                http_response_code(403);
                exit('Akses ditolak');
            }
        }

        $filePath = STORAGE_PATH . '/uploads/berkas/' . basename($berkas['file_path']);

        if (!is_file($filePath)) {
            http_response_code(404);
            exit('File tidak ditemukan di server');
        }

        // Tentukan MIME type
        $mime = $berkas['mime_type'] ?? mime_content_type($filePath);
        $allowed = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg'];
        if (!in_array($mime, $allowed, true)) {
            http_response_code(415);
            exit('Tipe file tidak didukung');
        }

        // Kirim file secara aman — bukan redirect ke storage
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filePath));
        // inline = tampil di browser; calon tidak bisa download langsung
        header(
            'Content-Disposition: inline; filename="'
            . basename($berkas['nama_file_original'] ?? $berkas['file_path']) . '"'
        );
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($filePath);
        exit;
    }
}
