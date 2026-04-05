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
    private CalonSiswaModel $calonModel;
    private BerkasModel $berkasModel;
    private SeleksiModel $seleksiModel;
    private HasilSeleksiModel $hasilModel;
    private PembayaranPendaftaranModel $pembayaranModel;
    private TahunAjaranModel $tahunAjaranModel;

    public function __construct()
    {
        $this->calonModel = new CalonSiswaModel();
        $this->berkasModel = new BerkasModel();
        $this->seleksiModel = new SeleksiModel();
        $this->hasilModel = new HasilSeleksiModel();
        $this->pembayaranModel = new PembayaranPendaftaranModel();
        $this->tahunAjaranModel = new TahunAjaranModel();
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

        // Get tahun ajaran aktif
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        if (!$tahunAjaranAktif) {
            $this->view('errors/404', [
                'title' => 'Pendaftaran Tidak Tersedia',
                'message' => 'Periode pendaftaran belum dimulai',
            ]);
            return;
        }

        // Get periode seleksi aktif
        $seleksi = $this->seleksiModel->getActive($tahunAjaranAktif['id']);

        // CEK apakah periode masih buka
        $registrationOpen = false;
        if ($seleksi && !empty($seleksi['tanggal_mulai']) && !empty($seleksi['tanggal_selesai'])) {
            try {
                // Parse tanggal dengan timezone UTC untuk konsistensi
                $today = new DateTime('now', new DateTimeZone('UTC'));
                $mulai = new DateTime($seleksi['tanggal_mulai'], new DateTimeZone('UTC'));
                $selesai = new DateTime($seleksi['tanggal_selesai'], new DateTimeZone('UTC'));
                
                // Perbaiki: selesai harus sampai akhir hari (23:59:59)
                $selesai->setTime(23, 59, 59);
                
                // CEK: today >= mulai AND today <= selesai
                $registrationOpen = $today >= $mulai && $today <= $selesai;
            } catch (Exception $e) {
                // Jika ada error parsing date, default tertutup
                $registrationOpen = false;
                error_log('PPDB Date Parse Error: ' . $e->getMessage());
            }
        }

        $this->view('ppdb/register', [
            'title' => 'Pendaftaran Siswa Baru (PPDB)',
            'tahunAjaran' => $tahunAjaranAktif,
            'seleksi' => $seleksi,
            'registrationOpen' => $registrationOpen,
            'breadcrumbs' => [
                ['label' => 'Pendaftaran PPDB', 'url' => null],
            ],
        ], ['ppdb-register']);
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

        // Get tahun ajaran aktif
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        if (!$tahunAjaranAktif) {
            $this->jsonError('Periode pendaftaran tidak tersedia', 400);
            return;
        }

        // Get data dari form
        $email = trim($this->getPost('email', ''));
        $password = $this->getPost('password', '');
        $passwordConfirm = $this->getPost('password_confirmation', '');
        $namaLengkap = trim($this->getPost('nama_lengkap', ''));
        $noHp = trim($this->getPost('no_hp', ''));
        $tanggalLahir = $this->getPost('tanggal_lahir', '');
        $tempatLahir = trim($this->getPost('tempat_lahir', ''));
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

        // Validasi
        $errors = [];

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
                'jenis_kelamin' => $jenisKelamin,
                'agama' => $agama,
                'alamat' => $alamat,
                'no_kk' => $noKK,
                'provinsi_domisili' => $provinsiDomisili,
                'kota_domisili' => $kotaDomisili,
                'kecamatan_domisili' => $kecamatanDomisili,
                'desa_domisili' => $desaDomisili,
                'tahun_ajaran_id' => $tahunAjaranAktif['id'],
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
                ? 'Pendaftaran berhasil! Kami telah mengirim email verifikasi. Silakan cek email Anda.'
                : 'Pendaftaran berhasil namun gagal mengirim email verifikasi. Hubungi admin.';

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

        // DEBUG: Log login attempt details
        error_log("[PPDB LOGIN] Email: '$email' | Found: " . ($calon ? 'YES (id='.$calon['id'].')' : 'NO') . " | PwdOK: " . ($calon ? (password_verify($password, $calon['password']) ? 'YES' : 'NO') : 'N/A'));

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

        // Return JSON untuk AJAX, redirect untuk form biasa
        if ($this->isAjaxRequest()) {
            $this->jsonSuccess([
                'message' => 'Login berhasil',
                'user' => [
                    'id' => $_SESSION['user']['id'],
                    'email' => $_SESSION['user']['email'],
                    'nama_lengkap' => $_SESSION['user']['nama_lengkap'],
                ]
            ]);
        } else {
            $this->redirect('/ppdb/dashboard');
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
                $this->view('ppdb/verify-success', [
                    'title' => 'Email Sudah Terverifikasi',
                    'message' => 'Email Anda sudah diverifikasi sebelumnya. Silakan login untuk melanjutkan.',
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
                'message' => 'Email Anda telah berhasil diverifikasi. Silakan login untuk melanjutkan pendaftaran.',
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
        $berkasLengkap = $this->berkasModel->isLengkap($calonId);

        // Daftar jenis berkas yang sudah diverifikasi (untuk disable di select)
        $verifiedJenis = array_column(
            array_filter($berkas, fn($b) => ($b['status'] ?? '') === 'verified'),
            'jenis_berkas'
        );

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

        $this->view('ppdb/dashboard', [
            'title' => 'Dashboard PPDB',
            'calon' => $calon,
            'berkas' => $berkas,
            'berkasLengkap' => $berkasLengkap,
            'verifiedJenis' => $verifiedJenis,
            'hasilSeleksi' => $hasilSeleksi,
            'pembayaran' => $pembayaran,
            'seleksi' => $seleksi,
            'breadcrumbs' => [
                ['label' => 'Dashboard PPDB', 'url' => null],
            ],
        ], ['ppdb']);
    }

    /**
     * Upload berkas calon
     * Route: POST /ppdb/berkas/upload
     */
    public function uploadBerkas(): void
    {
        $this->requireAuth();
        if (($_SESSION['user']['role'] ?? null) !== 'calon_siswa') {
            $this->jsonError('Unauthorized', 403);
            return;
        }

        $this->validateCsrf();

        $calonId = $_SESSION['user']['id'];
        $jenisBerkas = $this->getPost('jenis_berkas', '');

        // Validasi jenis berkas
        $jenisValid = ['ijazah', 'akta_kelahiran', 'rapor', 'kk', 'ktp_ortu', 'pas_foto'];
        if (!in_array($jenisBerkas, $jenisValid)) {
            $this->jsonError('Jenis berkas tidak valid', 400);
            return;
        }

        // Check file upload
        if (!isset($_FILES['file'])) {
            $this->jsonError('File tidak ada', 400);
            return;
        }

        $file = $_FILES['file'];

        // Validasi file — pas_foto hanya PNG, max 10MB; yang lain PDF/JPG/PNG, max 5MB
        if ($jenisBerkas === 'pas_foto') {
            $maxSize = 10 * 1024 * 1024; // 10MB
            if ($file['size'] > $maxSize) {
                $this->jsonError('Ukuran file Pas Foto maksimal 10MB', 400);
                return;
            }
            if ($file['type'] !== 'image/png') {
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
            if (!in_array($file['type'], $mimeValid)) {
                $this->jsonError('Tipe file hanya PDF, JPG, PNG', 400);
                return;
            }
        }

        // Generate filename unik
        $filename = 'calon_' . $calonId . '_' . $jenisBerkas . '_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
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
                'mime_type' => $file['type'],
                'status' => 'pending',
            ]);

            activity_log('PPDB Upload Berkas', 'berkas_calon', $berkasId, 'create', null, [
                'jenis' => $jenisBerkas,
                'calon_id' => $calonId,
            ]);

            $this->jsonSuccess([
                'message' => 'Berkas berhasil diupload dan menunggu verifikasi',
                'berkas_id' => $berkasId,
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

        // Get tahun ajaran aktif
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        if (!$tahunAjaranAktif) {
            $this->view('errors/404', [
                'title' => 'Pengumuman Tidak Tersedia',
                'message' => 'Periode pengumuman belum dimulai',
            ]);
            return;
        }

        // Get periode seleksi
        $seleksi = $this->seleksiModel->getActive($tahunAjaranAktif['id']);
        if (!$seleksi) {
            $seleksi = $this->seleksiModel->getByTahunAjaran($tahunAjaranAktif['id'])[0] ?? null;
        }

        // Get hasil seleksi calon
        $hasilSeleksi = null;
        if ($calonId && $seleksi) {
            // Check apakah sudah sampai tanggal pengumuman
            if ($this->seleksiModel->isAnnounced($seleksi['id'])) {
                $hasilSeleksi = $this->hasilModel->getWithCalonData($calonId, $seleksi['id']);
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
            'statePengumuman' => $statePengumuman,
            'tahunAjaran' => $tahunAjaranAktif['tahun'] ?? '-',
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
            'tahun_ajaran_id'=> $calon['tahun_ajaran_id'],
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
            error_log('[PPDB CSRF] Generated new token: ' . substr($_SESSION['csrf_token'], 0, 20) . '... (Session ID: ' . session_id() . ')');
        } else {
            error_log('[PPDB CSRF] Returning existing token: ' . substr($_SESSION['csrf_token'], 0, 20) . '... (Session ID: ' . session_id() . ')');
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

        // Get tahun ajaran aktif
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        if (!$tahunAjaranAktif) {
            $this->view('errors/404', [
                'title' => 'Tahun Ajaran Tidak Ditemukan',
                'message' => 'Tidak ada tahun ajaran aktif',
            ]);
            return;
        }

        $tahunAjaranId = $tahunAjaranAktif['id'];

        // Get analytics data
        $analytics = [
            'unique_visitors' => $this->calonModel->getUniqueVisitors(),
            'unique_registrants' => $this->calonModel->getAnalyticsRegistrants($tahunAjaranId),
            'verified' => $this->calonModel->getAnalyticsVerified($tahunAjaranId),
            'with_login' => $this->calonModel->getAnalyticsWithLogin($tahunAjaranId),
            'incomplete_berkas'        => $this->berkasModel->getAnalyticsIncompleteBerkas($tahunAjaranId),
            'uploaded_not_verified'    => $this->berkasModel->getAnalyticsUploadedNotVerified($tahunAjaranId),
            'complete_berkas'          => $this->berkasModel->getAnalyticsCompleteBerkas($tahunAjaranId),
        ];

        // Get daily trend data
        $dailyTrends = [
            'cumulative' => $this->calonModel->getDailyAnalyticsTrend($tahunAjaranId),
            'daily_registrants' => $this->calonModel->getDailyRegistrants($tahunAjaranId),
            'berkas' => $this->berkasModel->getDailyBerkasTrend($tahunAjaranId),
            'berkas_approved' => $this->berkasModel->getDailyBerkasApprovedByGender($tahunAjaranId),
            'berkas_by_day'   => $this->berkasModel->getBerkasVerifiedByDay($tahunAjaranId),
        ];

        $distribusiProvinsi = $this->calonModel->getDistribusiProvinsi($tahunAjaranId);
        $distribusiProvinsiDomisili = $this->calonModel->getDistribusiProvinsiDomisili($tahunAjaranId);
        $domisiliPoints = $this->calonModel->getDomisiliCoordinates($tahunAjaranId);

        // Koordinat sekolah dari pengaturan
        $pengaturanModel = new PengaturanModel();
        $allSettings = $pengaturanModel->getAllPengaturan();
        $sekolahLat  = (float)($allSettings['latitude_sekolah']  ?? 0);
        $sekolahLon  = (float)($allSettings['longitude_sekolah'] ?? 0);
        $sekolahNama = $allSettings['nama_sekolah'] ?? 'Sekolah';

        $this->view('admin/ppdb/dashboard', [
            'title' => 'Dashboard Analytics PPDB',
            'tahunAjaran' => $tahunAjaranAktif,
            'analytics' => $analytics,
            'dailyTrends' => $dailyTrends,
            'distribusiProvinsi' => $distribusiProvinsi,
            'distribusiProvinsiDomisili' => $distribusiProvinsiDomisili,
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
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');

        // Get filter params
        $status        = $this->getQuery('status', '');
        $tahunAjaranId = (int) $this->getQuery('tahun_ajaran_id', 0);
        $seleksiId     = (int) $this->getQuery('seleksi_id', 0);
        $search        = trim($this->getQuery('search', ''));
        $page          = max(1, (int) $this->getQuery('page', 1));
        $limit         = 25;

        // Data
        $result     = $this->calonModel->paginateWithSeleksi($page, $limit, $tahunAjaranId, $status, $search, $seleksiId);
        $calon      = $result['data']      ?? [];
        $total      = $result['total']     ?? 0;
        $totalPages = $result['last_page'] ?? 1;

        // Get tahun ajaran list
        $tahunAjaranList = $this->tahunAjaranModel->getAll();

        // Daftar periode seleksi — filter by tahun_ajaran_id jika dipilih
        $seleksiModel = new SeleksiModel();
        if ($tahunAjaranId > 0) {
            $seleksiList = $seleksiModel->getByTahunAjaran($tahunAjaranId);
        } else {
            $seleksiList = $seleksiModel->getAll([], 'tanggal_mulai DESC');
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
            'title'          => 'Data Pendaftar PPDB',
            'calon'          => $calon,
            'total'          => $total,
            'page'           => $page,
            'limit'          => $limit,
            'totalPages'     => $totalPages,
            'status'         => $status,
            'tahunAjaranId'  => $tahunAjaranId,
            'seleksiId'      => $seleksiId,
            'search'         => $search,
            'tahunAjaranList' => $tahunAjaranList,
            'seleksiList'    => $seleksiList,
            'statusOptions'  => $statusOptions,
            'breadcrumbs'    => [
                ['label' => 'PPDB', 'url' => '/admin/ppdb'],
                ['label' => 'Data Pendaftar', 'url' => null],
            ],
        ]);
    }

    /**
     * Halaman detail calon siswa
     * Route: GET /admin/ppdb/calon-siswa/{id}
     * Access: Admin
     */
    public function detailCalon(string $id = ''): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');

        $calonId = (int)$id;

        $calon = $this->calonModel->getWithTahunAjaran($calonId);
        if (!$calon) {
            $this->redirect('/admin/ppdb/calon-siswa');
            return;
        }

        $berkas = $this->berkasModel->getByCalonId($calonId);

        $statusOptions = [
            'draft'   => 'Draft',
            'lengkap' => 'Lengkap',
            'seleksi' => 'Dalam Seleksi',
            'diterima'=> 'Diterima',
            'ditolak' => 'Ditolak',
            'aktif'   => 'Aktif (Sudah Siswa)',
        ];

        // Koordinat sekolah untuk peta domisili (read-only)
        $pengaturanModel = new PengaturanModel();
        $allSettings = $pengaturanModel->getAllPengaturan();
        $sekolahLat  = (float)($allSettings['latitude_sekolah']  ?? 0);
        $sekolahLon  = (float)($allSettings['longitude_sekolah'] ?? 0);
        $sekolahNama = $allSettings['nama_sekolah'] ?? 'Sekolah';

        $this->view('ppdb/admin-detail-calon', [
            'title'         => 'Detail Calon Siswa',
            'calon'         => $calon,
            'berkas'        => $berkas,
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
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');

        $calonId = (int)$id;
        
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
        $sekolahLat  = (float)($allSettings['latitude_sekolah']  ?? 0);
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
        $this->requireAuth();
        $this->requireRole('admin', 'panitia_ppdb');
        header('Content-Type: application/json');

        $calonId = (int)$id;
        
        $calon = $this->calonModel->findById($calonId);
        if (!$calon) {
            http_response_code(404);
            exit(json_encode(['success' => false, 'message' => 'Data calon siswa tidak ditemukan']));
        }

        // Get JSON data from request body
        $input = json_decode(file_get_contents('php://input'), true) ?? [];

        // Extract fields
        $nama = trim($input['nama_lengkap'] ?? '');
        $status = trim($input['status'] ?? '');
        $statusPembayaran = trim($input['status_pembayaran'] ?? '');
        $noHp = trim($input['no_hp'] ?? '');
        $provinsiDomisili  = trim($input['provinsi_domisili']  ?? '');
        $kotaDomisili      = trim($input['kota_domisili']      ?? '');
        $kecamatanDomisili = trim($input['kecamatan_domisili'] ?? '');
        $desaDomisili      = trim($input['desa_domisili']      ?? '');
        $latDomisili       = isset($input['lat_domisili']) && $input['lat_domisili'] !== ''
                             ? (float)$input['lat_domisili'] : null;
        $lonDomisili       = isset($input['lon_domisili']) && $input['lon_domisili'] !== ''
                             ? (float)$input['lon_domisili'] : null;
        // Sanity-check: koordinat harus dalam bounding box Indonesia
        if ($latDomisili !== null && ($latDomisili < -11.0 || $latDomisili > 6.0)) { $latDomisili = null; $lonDomisili = null; }
        if ($lonDomisili !== null && ($lonDomisili < 95.0  || $lonDomisili > 141.0)) { $latDomisili = null; $lonDomisili = null; }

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
            exit(json_encode(['success' => false, 'message' => 'Validasi gagal', 'errors' => $errors]));
        }

        // Build update data
        $updateData = [
            'nama_lengkap' => $nama,
            'status' => $status,
        ];

        if (!empty($noHp)) {
            $updateData['no_hp'] = $noHp;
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

        // Get active seleksi untuk pembayaran
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        $seleksiAktif = $tahunAjaranAktif ? $this->seleksiModel->getActive($tahunAjaranAktif['id']) : null;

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

        $calonId = $_SESSION['user']['id'] ?? null;
        $metode = $_POST['metode'] ?? null;

        if (!$metode || !in_array($metode, ['transfer', 'ewallet', 'card', 'va'])) {
            http_response_code(400);
            exit(json_encode(['success' => false, 'message' => 'Metode pembayaran tidak valid']));
        }

        // Get seleksi aktif untuk mendapatkan seleksi_id
        $tahunAjaranAktif = $this->tahunAjaranModel->getAktif();
        $seleksiAktif = $tahunAjaranAktif ? $this->seleksiModel->getActive($tahunAjaranAktif['id']) : null;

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
            exit(json_encode(['success' => false, 'message' => 'Validasi gagal', 'errors' => $errors]));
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
        $ok = $this->berkasModel->verify($berkasId, (int)$authUser['id'], $catatan ?: null);

        if (!$ok) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'message' => 'Gagal memverifikasi berkas']));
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
        } elseif (!in_array($role, ['admin', 'guru', 'siswa', 'ortu'], true) && $ppdbRole !== 'panitia_ppdb') {
            http_response_code(403);
            exit('Akses ditolak');
        }

        // Guru hanya boleh akses sebagai panitia_ppdb
        if ($role === 'guru' && $ppdbRole !== 'panitia_ppdb') {
            http_response_code(403);
            exit('Akses ditolak');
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
        header('Content-Disposition: inline; filename="' . basename($berkas['nama_file_original'] ?? $berkas['file_path']) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($filePath);
        exit;
    }
}
