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
    public function __construct()
    {
        $this->deviceModel  = new ScanDeviceModel();
        $this->piketModel   = new JadwalPiketModel();
        $this->absensiModel = new AbsensiModel();
        $this->siswaModel   = new SiswaModel();
        $this->taModel      = new TahunAjaranModel();
    }

    // ── VIEWS ─────────────────────────────────────────────────────────────────

    /**
     * Halaman utama portal scan.
     * Tidak ada auth middleware — otorisasi via device_token di JS localStorage.
     * JS fetch /api/scan-portal/status untuk memvalidasi perangkat.
*/
    public function index(): void
    {
        $baseUrl  = defined('BASE_URL') ? BASE_URL : '';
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
        $device        = null;
        $deviceToken   = null;
        $namaPerangkat = null;
        $success       = false;
        $error         = null;
        $baseUrl       = defined('BASE_URL') ? BASE_URL : '';
        $device = $this->deviceModel->findByPairingToken($pairingToken);
        if (!$device) {
            $error = 'Token pairing tidak valid atau sudah kedaluwarsa (berlaku 10 menit). '
                   . 'Minta admin untuk membuat pairing token baru.';
        } else {
            $ip        = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $completed = $this->deviceModel->completePairing((int)$device['id'], $ip);
            if ($completed) {
                $deviceToken   = $device['device_token'];
                $namaPerangkat = $device['nama_perangkat'];
                $success       = true;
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

        if (!(bool)$device['is_active']) {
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

        $tahunAjaranId = (int)$tahunAjaran['id'];
// Info piket hari ini
        $piketHariIni = $this->piketModel->getPiketHariIni($tahunAjaranId);
// Statistik device hari ini
        $totalScanHariIni = $this->deviceModel->getCountScanHariIni((int)$device['id']);
// Catat akses terakhir
        $this->deviceModel->recordUsage((int)$device['id'], $_SERVER['REMOTE_ADDR'] ?? '');
        $this->json([
            'success' => true,
            'data'    => [
                'device'              => [
                    'id'             => (int)$device['id'],
                    'nama_perangkat' => $device['nama_perangkat'],
                ],
                'tahun_ajaran'        => [
                    'id'    => $tahunAjaranId,
                    'label' => ($tahunAjaran['tahun']
                        ?? '')
                        . ' Sem '
                        . ($tahunAjaran['semester']
                        ?? ''),
                ],
                'piket_hari_ini'      => $piketHariIni,
                'hari'                => JadwalPiketModel::getHariIndonesia(),
                'waktu_server'        => date('H:i:s'),
                'tanggal_server'      => date('Y-m-d'),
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
        $ip        = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $completed = $this->deviceModel->completePairing((int)$device['id'], $ip);
        if (!$completed) {
                        $this->json(
                            ['success' => false,
                            'message' => 'Gagal mengaktifkan perangkat. Silakan coba lagi.'],
                            500,
                        );
        }

        // Return device_token untuk disimpan ke localStorage
        $this->json([
            'success'       => true,
            'device_token'  => $device['device_token'],
            'nama_perangkat' => $device['nama_perangkat'],
            'message'       => 'Perangkat ' . $device['nama_perangkat'] . ' berhasil diaktifkan!',
        ]);
    }

    /**
     * API: Check-in siswa via scan QR.
     * POST /api/scan-portal/check-in
     * Body JSON: { device_token, qr_token }
*/
    public function apiCheckIn(): void
    {
        // ── Ambil input ────────────────────────────────────────────────────────
        $deviceToken = trim($this->getPost('device_token', ''));
        $qrToken     = trim($this->getPost('qr_token', ''));
        if (!$deviceToken || !$qrToken) {
                        $this->json(
                            ['success' => false,
                            'message' => 'device_token dan qr_token wajib diisi'],
                            422,
                        );
        }

        // ── Validasi perangkat ─────────────────────────────────────────────────
        $device = $this->deviceModel->findByDeviceToken($deviceToken);
        if (!$device) {
            $this->json(['success' => false, 'message' => 'Perangkat tidak dikenali.'], 403);
        }

        if (!(bool)$device['is_active']) {
                        $this->json(
                            ['success' => false,
                            'message' => 'Perangkat ini dinonaktifkan oleh admin.'],
                            403,
                        );
        }

        // ── Lookup siswa by QR token ───────────────────────────────────────────
        $siswa = $this->siswaModel->findByQrToken($qrToken);
        if (!$siswa) {
            $this->json([
                'success' => false,
                'code'    => 'QR_INVALID',
                'message' => 'QR tidak dikenali. Pastikan kartu QR milik siswa aktif di '
                    . 'sekolah ini.',
            ], 404);
        }

        if (($siswa['status_siswa'] ?? '') !== 'aktif') {
            $this->json([
                'success' => false,
                'code'    => 'SISWA_INACTIVE',
                'message' => ($siswa['nama_lengkap']
                    ?? 'Siswa')
                    . ' sudah tidak aktif sebagai siswa.',
            ], 422);
        }

        // ── Tahun ajaran aktif ─────────────────────────────────────────────────
        $tahunAjaran = $this->taModel->getAktif();
        if (!$tahunAjaran) {
            $this->json(['success' => false, 'message' => 'Tidak ada tahun ajaran aktif.'], 503);
        }

        $tahunAjaranId = (int)$tahunAjaran['id'];
        $siswaId       = (int)$siswa['id'];
        $tanggal       = date('Y-m-d');
// ── Ambil kelas siswa untuk tahun ajaran ini ───────────────────────────
        $kelas = $this->siswaModel->getKelasAktif($siswaId, $tahunAjaranId);
        if (!$kelas) {
            $this->json([
                'success' => false,
                'code'    => 'NO_KELAS',
                'message' => ($siswa['nama_lengkap']
                    ?? 'Siswa')
                    . ' belum memiliki kelas untuk tahun ajaran ini.',
            ], 422);
        }

        $kelasId = (int)$kelas['kelas_id'];
// ── Cek expiry kartu QR (jika aktif) ──────────────────────────────────
        $settings   = PengaturanModel::getCached();
        $expiryDays = (int)($settings['qr_card_expiry'] ?? 0);
        if ($expiryDays > 0) {
            $isValid = QrTokenHelper::isTokenValid(
                $siswa['qr_token_generated_at'] ?? null,
                $expiryDays,
            );
            if (!$isValid) {
                $this->json([
                    'success' => false,
                    'code'    => 'TOKEN_EXPIRED',
                    'message' => 'Kartu QR '
                        . ($siswa['nama_lengkap']
                        ?? '')
                        . ' sudah kedaluwarsa. '
                               . 'Admin perlu mencetak ulang kartu QR siswa.',
                ], 422);
            }
        }

        // ── Cek duplikat check-in hari ini ─────────────────────────────────────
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
                'code'    => 'DUPLICATE',
                'message' => ($siswa['nama_lengkap'] ?? 'Siswa')
                           . ' sudah check-in hari ini pukul ' . $waktuLama,
                'data'    => [
                    'siswa'          => [
                        'id'           => $siswaId,
                        'nama_lengkap' => $siswa['nama_lengkap'] ?? '',
                        'nisn'         => $siswa['nisn'] ?? '',
                        'nis'          => $siswa['nis'] ?? '',
                        'foto'         => $siswa['foto'] ?? null,
                        'kelas'        => $kelas['nama_kelas'] ?? '',
                    ],
                    'waktu_check_in' => $existing['waktu_check_in'],
                    'status'         => $existing['status'],
                ],
            ], 409);
        }

        // ── Ambil guru piket hari ini ──────────────────────────────────────────
        $piketHariIni = $this->piketModel->getPiketHariIni($tahunAjaranId);
        $piketGuruId  = !empty($piketHariIni) ? (int)$piketHariIni[0]['guru_id'] : null;
// ── Simpan check-in ────────────────────────────────────────────────────
        $checkInId = $this->absensiModel->checkInByQr([
            'siswa_id'        => $siswaId,
            'kelas_id'        => $kelasId,
            'tahun_ajaran_id' => $tahunAjaranId,
            'tanggal'         => $tanggal,
            'scan_device_id'  => (int)$device['id'],
            'piket_guru_id'   => $piketGuruId,
        ]);
        if (!$checkInId) {
                        $this->json(
                            ['success' => false,
                            'message' => 'Gagal menyimpan absensi. Silakan coba lagi.'],
                            500,
                        );
        }

        // ── Catat penggunaan device ────────────────────────────────────────────
        $this->deviceModel->recordUsage((int)$device['id'], $_SERVER['REMOTE_ADDR'] ?? '');
// ── Response sukses ────────────────────────────────────────────────────
        $this->json([
            'success' => true,
            'message' => 'Check-in berhasil',
            'data'    => [
                'absensi_id'     => $checkInId,
                'siswa'          => [
                    'id'           => $siswaId,
                    'nama_lengkap' => $siswa['nama_lengkap'] ?? '',
                    'nisn'         => $siswa['nisn'] ?? '',
                    'nis'          => $siswa['nis'] ?? '',
                    'foto'         => $siswa['foto'] ?? null,
                    'kelas'        => $kelas['nama_kelas'] ?? '',
                ],
                'waktu_check_in' => date('H:i:s'),
                'tanggal'        => $tanggal,
            ],
        ]);
    }
}
