<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ScanPortalController — Portal Scan QR Absensi untuk HP Petugas Piket
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Tidak menggunakan middleware auth standar.
 * Otorisasi dilakukan via device_token yang disimpan di localStorage HP.
 *
 * Alur:
 *   1. HP buka /scan-portal
 *   2. JS baca device_token dari localStorage
 *   3. JS kirim ke GET /api/scan-portal/status
 *   4. Server validasi → return info piket hari ini
 *   5. JS tampilkan kamera scanner
 *   6. Scan QR → POST /api/scan-portal/check-in
 *   7. Server catat absensi, return data siswa
 *   8. JS tampilkan nama + kelas siswa
 *
 * Pairing flow (aktivasi HP baru):
 *   Admin buat device → QR berisi URL /scan-portal/pairing/{pairing_token}
 *   HP scan → completePairing() → device_token disimpan ke localStorage
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once APP_PATH . '/Models/ScanDeviceModel.php';
require_once APP_PATH . '/Models/JadwalPiketModel.php';
require_once APP_PATH . '/Models/AbsensiModel.php';
require_once APP_PATH . '/Models/SiswaModel.php';
require_once APP_PATH . '/Models/TahunAjaranModel.php';
require_once APP_PATH . '/Models/PengaturanModel.php';
require_once APP_PATH . '/Helpers/QrTokenHelper.php';
class ScanPortalController extends Controller
{
    private ScanDeviceModel $deviceModel;
    private JadwalPiketModel $piketModel;
    private AbsensiModel $absensiModel;
    private SiswaModel $siswaModel;
    private TahunAjaranModel $taModel;
    private PengaturanModel $pengaturanModel;
    private JadwalModel $jadwalModel;

    /**
     * Batas absen manual (nomor induk) per perangkat per hari.
     * Pengaman penyalahgunaan input manual saat kartu QR siswa hilang.
     */
    private const MANUAL_DAILY_LIMIT = 30;

    /**
     * Jarak minimal antar percobaan scan per perangkat (detik).
     * Berlaku untuk scan QR maupun absen manual.
     */
    private const SCAN_MIN_INTERVAL_SEC = 1;

    /**
     * Key pengaturan toleransi keterlambatan scan (menit).
     * Scan ditolak jika melewati jam_selesai piket + toleransi.
     */
    private const KEY_TOLERANSI_MENIT = 'scan_toleransi_menit';

    public function __construct()
    {
        $this->deviceModel = new ScanDeviceModel();
        $this->piketModel = new JadwalPiketModel();
        $this->absensiModel = new AbsensiModel();
        $this->siswaModel = new SiswaModel();
        $this->taModel = new TahunAjaranModel();
        $this->pengaturanModel = new PengaturanModel();
        $this->jadwalModel = new JadwalModel();
    }

    // ── VIEWS ─────────────────────────────────────────────────────────────────

    /**
     * Halaman utama portal scan.
     * Tidak ada auth middleware — otorisasi via device_token di JS localStorage.
     * JS fetch /api/scan-portal/status untuk memvalidasi perangkat.
     */
    public function index(): void
    {
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';
        $settings = PengaturanModel::getCached();
        require_once APP_PATH . '/Views/scan-portal/index.php';
        exit;
    }

    /**
     * Proses aktivasi HP baru via pairing token.
     * URL: GET /scan-portal/pairing/{pairingToken}
     *
     * Jika token valid   → aktifkan device, pass device_token ke view (→ simpan ke localStorage)
     * Jika token expired → tampilkan halaman error
     */
    public function pairing(string $pairingToken): void
    {
        $device = null;
        $deviceToken = null;
        $namaPerangkat = null;
        $success = false;
        $error = null;
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';
        $device = $this->deviceModel->findByPairingToken($pairingToken);
        if (!$device) {
            $error = 'Token pairing tidak valid atau sudah kedaluwarsa (berlaku 10 menit). '
                   . 'Minta admin untuk membuat pairing token baru.';
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $completed = $this->deviceModel->completePairing((int) $device['id'], $ip);
            if ($completed) {
                $deviceToken = $device['device_token'];
                $namaPerangkat = $device['nama_perangkat'];
                $success = true;
            } else {
                $error = 'Gagal mengaktifkan perangkat. Silakan coba lagi atau hubungi admin.';
            }
        }

        require_once APP_PATH . '/Views/scan-portal/pairing.php';
        exit;
    }

    // ── API ───────────────────────────────────────────────────────────────────

    /**
     * API: Validasi perangkat + info piket hari ini.
     * GET /api/scan-portal/status
     * Header: X-Device-Token: {token}
     * Fallback query: ?device_token={token}
     */
    public function apiStatus(): void
    {
        $deviceToken = $_SERVER['HTTP_X_DEVICE_TOKEN'] ?? $this->getQuery('device_token', '');
        if (!$deviceToken) {
            $this->json(['success' => false, 'message' => 'Device token diperlukan'], 401);
        }

        $device = $this->deviceModel->findByDeviceToken($deviceToken);
        if (!$device) {
            $this->json(
                ['success' => false,
                'message' => 'Perangkat tidak dikenali. Lakukan pairing ulang.'],
                403,
            );
        }

        if (!(bool) $device['is_active']) {
            $this->json(
                ['success' => false,
                'message' => 'Perangkat ini dinonaktifkan oleh admin.'],
                403,
            );
        }

        // Tahun ajaran aktif
        $tahunAjaran = $this->taModel->getAktif();
        if (!$tahunAjaran) {
            $this->json(
                ['success' => false,
                'message' => 'Tidak ada tahun ajaran aktif. Hubungi admin.'],
                503,
            );
        }

        $tahunAjaranId = (int) $tahunAjaran['id'];
        // Info piket hari ini
        $piketHariIni = $this->piketModel->getPiketHariIni($tahunAjaranId);
        // Statistik device hari ini
        $totalScanHariIni = $this->deviceModel->getCountScanHariIni((int) $device['id']);
        // Catat akses terakhir
        $this->deviceModel->recordUsage((int) $device['id'], $_SERVER['REMOTE_ADDR'] ?? '');

        // ── Notifikasi ortu & wali kelas ───────────────────────────────────
        $katScan = ($device['kategori'] ?? 'piket') === 'bk' ? 'bk' : 'piket';
        NotifikasiAbsensi::kirim(
            $siswaId,
            $katScan === 'bk' ? 'TERLAMBAT' : 'HADIR',
            $tanggal,
            $manual ? 'Absen Manual (Nomor Induk)' : 'Scan QR '
                . ($katScan === 'bk' ? 'BK' : 'Piket'),
            date('H:i:s'),
        );

        $this->json([
            'success' => true,
            'data' => [
                'device' => [
                    'id' => (int) $device['id'],
                    'nama_perangkat' => $device['nama_perangkat'],
                    'last_used_at' => $device['last_used_at'] ?? null,
                    'pemegang' => $device['pemegang'] ?? null,
                    'pin_required' => !empty($device['pin_hash']),
                ],
                'tahun_ajaran' => [
                    'id' => $tahunAjaranId,
                    'label' => ($tahunAjaran['tahun']
                        ?? '')
                        . ' Sem '
                        . ($tahunAjaran['semester']
                        ?? ''),
                ],
                'piket_hari_ini' => $piketHariIni,
                'hari' => JadwalPiketModel::getHariIndonesia(),
                'waktu_server' => date('H:i:s'),
                'tanggal_server' => date('Y-m-d'),
                'total_scan_hari_ini' => $totalScanHariIni,
            ],
        ]);
    }

    /**
     * API: Pairing device via manual token input.
     * POST /api/scan-portal/pairing-manual
     * Body JSON: { pairing_token }
     *
     * Untuk non-mobile device (laptop/PC) yang tidak bisa scan QR.
     * User copy token dari admin panel → paste di form portal.
     */
    public function apiPairingManual(): void
    {
        $pairingToken = trim($this->getPost('pairing_token', ''));
        if (!$pairingToken) {
            $this->json(['success' => false, 'message' => 'Token pairing wajib diisi'], 422);
        }

        $device = $this->deviceModel->findByPairingToken($pairingToken);
        if (!$device) {
            $this->json([
                'success' => false,
                'message' => 'Token pairing tidak valid atau sudah kedaluwarsa (berlaku 10 menit).',
            ], 404);
        }

        // Lakukan pairing
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $completed = $this->deviceModel->completePairing((int) $device['id'], $ip);
        if (!$completed) {
            $this->json(
                ['success' => false,
                'message' => 'Gagal mengaktifkan perangkat. Silakan coba lagi.'],
                500,
            );
        }

        // Return device_token untuk disimpan ke localStorage
        $this->json([
            'success' => true,
            'device_token' => $device['device_token'],
            'nama_perangkat' => $device['nama_perangkat'],
            'message' => 'Perangkat ' . $device['nama_perangkat'] . ' berhasil diaktifkan!',
        ]);
    }

    /**
     * API: Verifikasi PIN perangkat sebelum portal scan aktif.
     * POST /api/scan-portal/verify-pin
     * Body JSON: { device_token, pin }
     *
     * Perangkat tanpa PIN selalu lolos. PIN salah = delay 1 detik
     * (menghambat brute force) + tercatat di audit log.
     */
    public function apiVerifyPin(): void
    {
        $deviceToken = trim($this->getPost('device_token', ''));
        $pin = trim((string) $this->getPost('pin', ''));
        if (!$deviceToken || !$pin) {
            $this->json(
                ['success' => false,
                'message' => 'device_token dan pin wajib diisi'],
                422,
            );
        }

        $device = $this->deviceModel->findByDeviceToken($deviceToken);
        if (!$device) {
            $this->json(['success' => false, 'message' => 'Perangkat tidak dikenali.'], 403);
        }

        if (!(bool) $device['is_active']) {
            $this->json(
                ['success' => false,
                'message' => 'Perangkat ini dinonaktifkan oleh admin.'],
                403,
            );
        }

        $isValid = $this->deviceModel->verifyPin((int) $device['id'], $pin);
        if (!$isValid) {
            // Delay kecil untuk menghambat percobaan brute force PIN
            sleep(1);
            ActivityLogger::log(
                'pin_failed',
                'absensi',
                (int) $device['id'],
                null,
                [
                    'scan_device_id' => (int) $device['id'],
                    'scan_device_nama' => $device['nama_perangkat'] ?? '',
                ],
                'PIN salah saat membuka portal scan',
            );
            $this->json(['success' => false, 'message' => 'PIN salah. Coba lagi.'], 401);
        }

        $this->json([
            'success' => true,
            'message' => 'PIN benar. Portal siap digunakan.',
            'data' => [
                'device' => [
                    'id' => (int) $device['id'],
                    'nama_perangkat' => $device['nama_perangkat'] ?? '',
                    'pemegang' => $device['pemegang'] ?? null,
                ],
            ],
        ]);
    }

    /**
     * API: Check-in siswa via scan QR.
     * POST /api/scan-portal/check-in
     * Body JSON: { device_token, qr_token }
     */
    public function apiCheckIn(): void
    {
        // ── Ambil input ─────────────────────────────────────────────────────────
        $deviceToken = trim($this->getPost('device_token', ''));
        $qrToken = trim($this->getPost('qr_token', ''));
        if (!$deviceToken || !$qrToken) {
            $this->json(
                ['success' => false,
                'message' => 'device_token dan qr_token wajib diisi'],
                422,
            );
        }

        // ── Validasi perangkat ──────────────────────────────────────────────
        $device = $this->getValidDevice($deviceToken);
        $this->enforceThrottleAndWindow($device);

        // ── Lookup siswa by QR token ──────────────────────────────────────
        $siswa = $this->siswaModel->findByQrToken($qrToken);
        if (!$siswa) {
            $this->json([
                'success' => false,
                'code' => 'QR_INVALID',
                'message' => 'QR tidak dikenali. Pastikan kartu QR milik siswa aktif di '
                    . 'sekolah ini.',
            ], 404);
        }

        if (($siswa['status_siswa'] ?? '') !== 'aktif') {
            $this->json([
                'success' => false,
                'code' => 'SISWA_INACTIVE',
                'message' => ($siswa['nama_lengkap']
                    ?? 'Siswa')
                    . ' sudah tidak aktif sebagai siswa.',
            ], 422);
        }

        // ── Cek expiry kartu QR (hanya jalur QR — absen manual tidak butuh kartu) ──
        $settings = PengaturanModel::getCached();
        $expiryDays = (int) ($settings['qr_card_expiry'] ?? 0);
        if ($expiryDays > 0) {
            $isValid = QrTokenHelper::isTokenValid(
                $siswa['qr_token_generated_at'] ?? null,
                $expiryDays,
            );
            if (!$isValid) {
                $this->json([
                    'success' => false,
                    'code' => 'TOKEN_EXPIRED',
                    'message' => 'Kartu QR '
                        . ($siswa['nama_lengkap']
                        ?? '')
                        . ' sudah kedaluwarsa. '
                               . 'Admin perlu mencetak ulang kartu QR siswa.',
                ], 422);
            }
        }

        $this->processCheckIn($device, $siswa, false);
    }

    /**
     * API: Check-in manual via nomor induk (NISN/NIS) — untuk siswa yang
     * KEHILANGAN kartu QR.
     * POST /api/scan-portal/check-in-manual
     * Body JSON: { device_token, nomor_induk, confirm }
     *
     * Dua tahap:
     *   1. confirm kosong → verifikasi identitas saja (preview, tidak mencatat)
     *   2. confirm truthy → catat absensi (limit harian per perangkat berlaku)
     *
     * Keamanan:
     *   - Hanya perangkat terdaftar & aktif (device_token) yang bisa memanggil.
     *   - Setiap absen manual dicatat di audit log (ActivityLogger).
     *   - Limit MANUAL_DAILY_LIMIT absen per perangkat per hari.
     */
    public function apiCheckInManual(): void
    {
        // ── Ambil input ─────────────────────────────────────────────────────────
        $deviceToken = trim($this->getPost('device_token', ''));
        $nomorInduk = trim($this->getPost('nomor_induk', ''));
        $confirmVal = (string) $this->getPost('confirm', '');
        $isConfirm = in_array($confirmVal, ['1', 'true', 'yes', 'on'], true);
        if (!$deviceToken || !$nomorInduk) {
            $this->json(
                ['success' => false,
                'message' => 'device_token dan nomor_induk wajib diisi'],
                422,
            );
        }

        if (!ctype_digit($nomorInduk)) {
            $this->json(
                ['success' => false,
                'message' => 'Nomor induk hanya boleh berisi angka (NISN atau NIS).'],
                422,
            );
        }

        // ── Validasi perangkat ───────────────────────────────────────────────
        $device = $this->getValidDevice($deviceToken);
        $this->enforceThrottleAndWindow($device);

        // ── Limit harian per perangkat (hanya saat penegasan absen) ───────────
        if ($isConfirm) {
            $totalHariIni = $this->deviceModel->getCountScanHariIni((int) $device['id']);
            $isOverLimit = $totalHariIni >= self::MANUAL_DAILY_LIMIT;
            if ($isOverLimit) {
                $this->json([
                    'success' => false,
                    'code' => 'MANUAL_LIMIT',
                    'message' => 'Batas ' . self::MANUAL_DAILY_LIMIT
                        . ' absen per perangkat per hari sudah tercapai. Hubungi admin.',
                ], 429);
            }
        }

        // ── Lookup siswa by nomor induk (NISN dulu, lalu NIS) ──────────────────
        $siswa = $this->siswaModel->findByNomorInduk($nomorInduk);
        if (!$siswa) {
            $this->json([
                'success' => false,
                'code' => 'NOMOR_INVALID',
                'message' => 'Siswa dengan nomor induk ' . $nomorInduk . ' tidak ditemukan.',
            ], 404);
        }

        if (($siswa['status_siswa'] ?? '') !== 'aktif') {
            $this->json([
                'success' => false,
                'code' => 'SISWA_INACTIVE',
                'message' => ($siswa['nama_lengkap']
                    ?? 'Siswa')
                    . ' sudah tidak aktif sebagai siswa.',
            ], 422);
        }

        // ── Tahap verifikasi: tampilkan identitas, belum mencatat apa pun ───────
        if (!$isConfirm) {
            $namaKelas = $this->getNamaKelasSiswa((int) $siswa['id']);
            $this->json([
                'success' => true,
                'message' => 'Siswa ditemukan. Verifikasi identitas sebelum mencatat absen.',
                'data' => [
                    'preview' => true,
                    'siswa' => [
                        'id' => (int) $siswa['id'],
                        'nama_lengkap' => $siswa['nama_lengkap'] ?? '',
                        'nisn' => $siswa['nisn'] ?? '',
                        'nis' => $siswa['nis'] ?? '',
                        'foto' => $siswa['foto'] ?? null,
                        'kelas' => $namaKelas,
                    ],
                ],
            ]);
        }

        $this->processCheckIn($device, $siswa, true);
    }

    // ── HELPERS PRIVATE ────────────────────────────────────────────────────

    /**
     * Validasi device_token: harus dikenali dan aktif.
     * Menghentikan eksekusi dengan response JSON 403 jika tidak valid.
     *
     * @return array Baris data scan_devices
     */
    private function getValidDevice(string $deviceToken): array
    {
        $device = $this->deviceModel->findByDeviceToken($deviceToken);
        if (!$device) {
            $this->json(['success' => false, 'message' => 'Perangkat tidak dikenali.'], 403);
        }

        if (!(bool) $device['is_active']) {
            $this->json(
                ['success' => false,
                'message' => 'Perangkat ini dinonaktifkan oleh admin.'],
                403,
            );
        }

        return $device;
    }

    /**
     * Ambil nama kelas aktif siswa pada tahun ajaran berjalan (untuk preview).
     */
    private function getNamaKelasSiswa(int $siswaId): string
    {
        $tahunAjaran = $this->taModel->getAktif();
        if (!$tahunAjaran) {
            return '';
        }

        $kelas = $this->siswaModel->getKelasAktif($siswaId, (int) $tahunAjaran['id']);
        return (string) ($kelas['nama_kelas'] ?? '');
    }

    /**
     * Eksekusi alur check-in bersama untuk jalur QR dan jalur manual:
     * tahun ajaran aktif → kelas siswa → cek duplikat → guru piket → simpan.
     * Setiap cabang gagal menghentikan eksekusi dengan response JSON.
     *
     * @param array $device Baris scan_devices hasil validasi
     * @param array $siswa  Data siswa (id, nama_lengkap, nisn, nis, foto)
     * @param bool  $manual True jika via input manual nomor induk
     */
    /**
     * Pengaman sebelum scan diproses: throttle + batas keterlambatan.
     *
     * 1. Throttle — maksimal 1 percobaan scan per detik per perangkat
     *    (berlaku untuk scan QR maupun absen manual). Waktu percobaan
     *    dicatat sebelum diproses, termasuk percobaan yang gagal.
     *
     * 2. Window scan per kategori perangkat:
     *    - piket : dari jam mulai piket sampai jam pelajaran pertama
     *      + N menit. Setelah itu ditolak dengan arahan ke ruang BK.
     *    - bk    : dari jam pelajaran pertama + N menit sampai jam
     *      selesai pelajaran terakhir + N menit (mencatat siswa
     *      terlambat).
     *    N = pengaturan scan_toleransi_menit (default 15). Hari tanpa
     *    jadwal pelajaran (mis. Minggu) scan ditolak.
     */
    private function enforceThrottleAndWindow(array $device): void
    {
        $deviceId = (int) $device['id'];

        // ── Throttle 1x per detik per perangkat ──
        if ($this->deviceModel->isThrottled($deviceId, self::SCAN_MIN_INTERVAL_SEC)) {
            $this->json([
                'success' => false,
                'code' => 'TOO_FAST',
                'message' => 'Terlalu cepat. Tunggu 1 detik antar scan.',
            ], 429);
        }
        $this->deviceModel->touchScanAttempt($deviceId);

        // ── Window scan per kategori perangkat ──
        $tahunAjaran = $this->taModel->getAktif();
        if (!$tahunAjaran) {
            return; // proses lanjut — penolakan tahun ajaran ditangani lain
        }
        $hari = JadwalPiketModel::getHariIndonesia();
        $rentang = $this->jadwalModel->getRentangJamHari(
            (int) $tahunAjaran['id'],
            $hari,
        );
        if (empty($rentang['mulai']) || empty($rentang['selesai'])) {
            $this->json([
                'success' => false,
                'code' => 'SCAN_CLOSED',
                'message' => 'Tidak ada jadwal pelajaran hari ini ('
                    . $hari . ') — scan ditolak.',
            ], 403);
        }

        $menit = (int) (
            $this->pengaturanModel->getValue(self::KEY_TOLERANSI_MENIT, '15')
            ?? '15'
        );
        $pelajaranMulai = strtotime(date('Y-m-d') . ' ' . $rentang['mulai']);
        $pelajaranSelesai = strtotime(date('Y-m-d') . ' ' . $rentang['selesai']);
        $batasPiket = $pelajaranMulai + ($menit * 60);
        $batasBk = $pelajaranSelesai + ($menit * 60);

        // Jam mulai piket hari ini (bila ada jadwal piket terdaftar)
        $piketMulai = null;
        $piketHariIni = $this->piketModel->getPiketHariIni(
            (int) $tahunAjaran['id'],
        );
        foreach ($piketHariIni as $piket) {
            $jam = strtotime(date('Y-m-d') . ' ' . ($piket['jam_mulai'] ?? ''));
            if ($jam !== false && ($piketMulai === null || $jam < $piketMulai)) {
                $piketMulai = $jam;
            }
        }

        $kategori = ($device['kategori'] ?? 'piket') === 'bk' ? 'bk' : 'piket';
        $now = time();

        if ($kategori === 'piket') {
            // Window piket: [jam mulai piket, jam pelajaran pertama + N]
            if ($piketMulai !== null && $now < $piketMulai) {
                $this->json([
                    'success' => false,
                    'code' => 'SCAN_NOT_OPEN',
                    'message' => 'Scan piket dibuka pukul '
                        . date('H:i', $piketMulai) . '.',
                ], 403);
            }
            if ($now > $batasPiket) {
                $this->json([
                    'success' => false,
                    'code' => 'SCAN_LATE',
                    'message' => 'Anda terlambat (lewat '
                        . date('H:i', $batasPiket) . ') — silakan lapor'
                        . ' ke ruang BK.',
                ], 403);
            }
        } else {
            // Window BK: [jam pelajaran pertama + N, jam pelajaran
            // terakhir + N] — khusus mencatat siswa terlambat.
            if ($now < $batasPiket) {
                $this->json([
                    'success' => false,
                    'code' => 'SCAN_NOT_OPEN',
                    'message' => 'Scan BK dibuka pukul '
                        . date('H:i', $batasPiket) . '.',
                ], 403);
            }
            if ($now > $batasBk) {
                $this->json([
                    'success' => false,
                    'code' => 'SCAN_CLOSED',
                    'message' => 'Waktu scan BK telah berakhir (batas '
                        . date('H:i', $batasBk) . ').',
                ], 403);
            }
        }
    }

    private function processCheckIn(array $device, array $siswa, bool $manual): void
    {
        // ── Tahun ajaran aktif ─────────────────────────────────────────────
        $tahunAjaran = $this->taModel->getAktif();
        if (!$tahunAjaran) {
            $this->json(['success' => false, 'message' => 'Tidak ada tahun ajaran aktif.'], 503);
        }

        $tahunAjaranId = (int) $tahunAjaran['id'];
        $siswaId = (int) $siswa['id'];
        $tanggal = date('Y-m-d');
        // ── Kelas siswa untuk tahun ajaran ini ──────────────────────────────
        $kelas = $this->siswaModel->getKelasAktif($siswaId, $tahunAjaranId);
        if (!$kelas) {
            $this->json([
                'success' => false,
                'code' => 'NO_KELAS',
                'message' => ($siswa['nama_lengkap']
                    ?? 'Siswa')
                    . ' belum memiliki kelas untuk tahun ajaran ini.',
            ], 422);
        }

        $kelasId = (int) $kelas['kelas_id'];
        // ── Cek duplikat check-in hari ini ───────────────────────────────────
        $existing = $this->absensiModel->getCheckInHariIni(
            $siswaId,
            $tanggal,
            $kelasId,
            $tahunAjaranId
        );
        if ($existing) {
            $waktuLama = isset($existing['waktu_check_in'])
                ? substr($existing['waktu_check_in'], 0, 5)
                : '??:??';
            $this->json([
                'success' => false,
                'code' => 'DUPLICATE',
                'message' => ($siswa['nama_lengkap'] ?? 'Siswa')
                           . ' sudah check-in hari ini pukul ' . $waktuLama,
                'data' => [
                    'siswa' => [
                        'id' => $siswaId,
                        'nama_lengkap' => $siswa['nama_lengkap'] ?? '',
                        'nisn' => $siswa['nisn'] ?? '',
                        'nis' => $siswa['nis'] ?? '',
                        'foto' => $siswa['foto'] ?? null,
                        'kelas' => $kelas['nama_kelas'] ?? '',
                    ],
                    'waktu_check_in' => $existing['waktu_check_in'],
                    'status' => $existing['status'],
                ],
            ], 409);
        }

        // ── Guru piket hari ini ─────────────────────────────────────────────
        $piketHariIni = $this->piketModel->getPiketHariIni($tahunAjaranId);
        $piketGuruId = !empty($piketHariIni) ? (int) $piketHariIni[0]['guru_id'] : null;
        // ── Simpan check-in ────────────────────────────────────────────────────
        $keterangan = ($device['kategori'] ?? 'piket') === 'bk'
            ? 'Scan QR BK (terlambat)'
            : 'Scan QR Piket';
        $checkInId = $this->absensiModel->checkInByQr([
            'siswa_id' => $siswaId,
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $tahunAjaranId,
            'tanggal' => $tanggal,
            'scan_device_id' => (int) $device['id'],
            'piket_guru_id' => $piketGuruId,
            'keterangan' => $keterangan,
        ]);
        if (!$checkInId) {
            $this->json(
                ['success' => false,
                'message' => 'Gagal menyimpan absensi. Silakan coba lagi.'],
                500,
            );
        }

        // ── Catat penggunaan device ────────────────────────────────────────
        $this->deviceModel->recordUsage((int) $device['id'], $_SERVER['REMOTE_ADDR'] ?? '');
        // ── Audit trail khusus absen manual (kartu QR hilang) ────────────────
        if ($manual) {
            ActivityLogger::log(
                'create',
                'absensi',
                $checkInId,
                null,
                [
                    'siswa_id' => $siswaId,
                    'nisn' => $siswa['nisn'] ?? '',
                    'nis' => $siswa['nis'] ?? '',
                    'metode' => 'manual_nomor_induk',
                    'scan_device_id' => (int) $device['id'],
                    'scan_device_nama' => $device['nama_perangkat'] ?? '',
                ],
                'Absen manual via portal scan (kartu QR hilang)',
            );
        }

        // ── Response sukses ─────────────────────────────────────────────────────
        $this->json([
            'success' => true,
            'message' => 'Check-in berhasil',
            'data' => [
                'absensi_id' => $checkInId,
                'manual' => $manual,
                'siswa' => [
                    'id' => $siswaId,
                    'nama_lengkap' => $siswa['nama_lengkap'] ?? '',
                    'nisn' => $siswa['nisn'] ?? '',
                    'nis' => $siswa['nis'] ?? '',
                    'foto' => $siswa['foto'] ?? null,
                    'kelas' => $kelas['nama_kelas'] ?? '',
                ],
                'waktu_check_in' => date('H:i:s'),
                'tanggal' => $tanggal,
            ],
        ]);
    }
}
