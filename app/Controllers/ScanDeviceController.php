<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ScanDeviceController — Manajemen Perangkat Scan QR Absensi
 * ═══════════════════════════════════════════════════════════════════════════
 * Hanya admin yang boleh mengelola perangkat.
 *
 * Routes:
 *   GET  /absensi/perangkat-scan              → index()
 *   POST /absensi/perangkat-scan/tambah       → store()
 *   GET  /absensi/perangkat-scan/{id}         → show()   (QR pairing)
 *   POST /absensi/perangkat-scan/{id}/hapus   → destroy()
 *   POST /absensi/perangkat-scan/{id}/toggle  → toggleActive()
 *   POST /absensi/perangkat-scan/{id}/refresh → regeneratePairing()
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once APP_PATH . '/Models/ScanDeviceModel.php';
class ScanDeviceController extends Controller
{
    private ScanDeviceModel $model;
    private PengaturanModel $pengaturanModel;

    /**
     * Key pengaturan toleransi keterlambatan scan (menit).
     */
    private const KEY_TOLERANSI_MENIT = 'scan_toleransi_menit';

    private const KEY_NOTIF_AKTIF = 'absensi_notifikasi_aktif';

    public function __construct()
    {
        $this->applyMiddleware([new AuthMiddleware(), new RoleMiddleware('admin')]);
        $this->model = new ScanDeviceModel();
        $this->pengaturanModel = new PengaturanModel();
    }

    // ── INDEX ─────────────────────────────────────────────────────────────────

    /**
     * Daftar semua perangkat scan.
     * GET /absensi/perangkat-scan
     */
    public function index(): void
    {
        $perangkat = $this->model->getAllWithRegistrar();
        $toleransiMenit = (int) (
            $this->pengaturanModel->getValue(self::KEY_TOLERANSI_MENIT, '15')
            ?? '15'
        );
        $notifAktif = (string) (
            $this->pengaturanModel->getValue(self::KEY_NOTIF_AKTIF, '1')
            ?? '1'
        );
        $this->view('absensi/perangkat-scan/index', [
            'title' => 'Manajemen Perangkat Scan',
            'perangkat' => $perangkat,
            'toleransiMenit' => $toleransiMenit,
            'notifAktif' => $notifAktif,
            'breadcrumbs' => [
                ['label' => 'Absensi', 'url' => url('/absensi')],
                ['label' => 'Perangkat Scan', 'url' => null],
            ],
        ], ['perangkatScan']);
    }

    // ── STORE ─────────────────────────────────────────────────────────────────

    /**
     * Daftarkan perangkat baru, generate pairing token.
     * POST /absensi/perangkat-scan/tambah
     */
    public function store(): void
    {
        $this->validateCsrf();
        $nama = trim($this->getPost('nama_perangkat', ''));
        $catatan = trim($this->getPost('catatan', ''));
        $pemegang = trim($this->getPost('pemegang', ''));
        if (!$nama) {
            $this->json(['success' => false, 'message' => 'Nama perangkat wajib diisi'], 422);
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $result = $this->model->createDevice($nama, $userId, $catatan, $pemegang);
        // Susun URL pairing yang akan di-encode ke QR
        $pairingUrl = url('/scan-portal/pairing/' . $result['pairing_token']);
        $this->json([
            'success' => true,
            'message' => 'Perangkat berhasil didaftarkan',
            'data' => [
                'id' => $result['id'],
                'pairing_token' => $result['pairing_token'],
                'pairing_expires_at' => $result['pairing_expires_at'],
                'pairing_url' => $pairingUrl,
            ],
        ]);
    }

    // ── SHOW ──────────────────────────────────────────────────────────────────

    /**
     * Detail perangkat + tampilkan QR pairing (jika masih berlaku atau generate ulang).
     * GET /absensi/perangkat-scan/{id}
     */
    public function show(int $id): void
    {
        $perangkat = $this->model->findById($id);
        if (!$perangkat) {
            $_SESSION['flash_error'] = 'Perangkat tidak ditemukan.';
            $this->redirect('/absensi/perangkat-scan');
        }

        // Cek apakah pairing sudah selesai (is_active=1 berarti sudah dipasang)
        $isPaired = (bool) $perangkat['is_active'];
        $pairingUrl = null;
        if (!$isPaired && !empty($perangkat['pairing_token'])) {
            // Cek apakah pairing token masih berlaku
            if (strtotime($perangkat['pairing_expires_at']) > time()) {
                $pairingUrl = url('/scan-portal/pairing/' . $perangkat['pairing_token']);
            }
        }

        // Riwayat siswa yang discan oleh perangkat ini (50 terbaru)
        $riwayatScan = $this->model->getScanHistory($id, 50);

        // Statistik pemakaian (fase 2)
        $statistik = $this->model->getStatistik($id);
        $statPerJam = $this->model->getStatistikPerJam($id, 30);
        $topSiswa = $this->model->getTopSiswa($id, 5, 30);

        $this->view('absensi/perangkat-scan/show', [
            'title' => 'Detail Perangkat: ' . htmlspecialchars(
                $perangkat['nama_perangkat'],
                ENT_QUOTES,
            ),
            'perangkat' => $perangkat,
            'isPaired' => $isPaired,
            'pairingUrl' => $pairingUrl,
            'riwayatScan' => $riwayatScan,
            'statistik' => $statistik,
            'statPerJam' => $statPerJam,
            'topSiswa' => $topSiswa,
            'breadcrumbs' => [
                ['label' => 'Absensi', 'url' => url('/absensi')],
                ['label' => 'Perangkat Scan', 'url' => url('/absensi/perangkat-scan')],
                                [
                    'label' => htmlspecialchars(
                        $perangkat['nama_perangkat'],
                        ENT_QUOTES
                    ), 'url' => null,
                ],
            ],
        ], ['perangkatScan']);
    }

    // ── DESTROY ───────────────────────────────────────────────────────────────

    /**
     * Soft-delete perangkat.
     * POST /absensi/perangkat-scan/{id}/hapus
     */
    public function destroy(int $id): void
    {
        $this->validateCsrf();
        $userId = (int) ($_SESSION['user']['id'] ?? 0);
        $ok = $this->model->softDelete($id, $userId);
        $this->json([
            'success' => $ok,
            'message' => $ok ? 'Perangkat dihapus.' : 'Gagal menghapus perangkat.',
        ], $ok ? 200 : 500);
    }

    // ── TOGGLE ACTIVE ─────────────────────────────────────────────────────────

    /**
     * Aktifkan / nonaktifkan perangkat.
     * POST /absensi/perangkat-scan/{id}/toggle
     */
    public function toggleActive(int $id): void
    {
        $this->validateCsrf();
        $ok = $this->model->toggleActive($id);
        if (!$ok) {
            $this->json(['success' => false, 'message' => 'Gagal mengubah status.'], 500);
        }

        // Baca status terbaru
        $perangkat = $this->model->findById($id);
        $aktif = $perangkat ? (bool) $perangkat['is_active'] : false;
        $this->json([
            'success' => true,
            'message' => $aktif ? 'Perangkat diaktifkan.' : 'Perangkat dinonaktifkan.',
            'data' => ['is_active' => $aktif],
        ]);
    }

    // ── REGENERATE PAIRING ────────────────────────────────────────────────────

    /**
     * Buat ulang pairing token (berlaku 10 menit baru).
     * Diperlukan saat token expired atau ingin pasang ulang HP.
     * POST /absensi/perangkat-scan/{id}/refresh
     */
    public function regeneratePairing(int $id): void
    {
        $this->validateCsrf();
        $perangkat = $this->model->findById($id);
        if (!$perangkat) {
            $this->json(['success' => false, 'message' => 'Perangkat tidak ditemukan.'], 404);
        }

        $result = $this->model->regeneratePairingToken($id);
        $pairingUrl = url('/scan-portal/pairing/' . $result['pairing_token']);
        $this->json([
            'success' => true,
            'message' => 'Pairing token baru telah dibuat (berlaku 10 menit).',
            'data' => [
                'pairing_token' => $result['pairing_token'],
                'pairing_expires_at' => $result['pairing_expires_at'],
                'pairing_url' => $pairingUrl,
            ],
        ]);
    }

    // ── PEMEGANG & PIN ────────────────────────────────────────────────

    /**
     * Set / hapus nama pemegang perangkat.
     * POST /absensi/perangkat-scan/{id}/pemegang
     * Body: { pemegang } — kosong berarti hapus pemegang.
     */
    public function setPemegang(int $id): void
    {
        $this->validateCsrf();
        $perangkat = $this->model->findById($id);
        if (!$perangkat) {
            $this->json(['success' => false, 'message' => 'Perangkat tidak ditemukan.'], 404);
        }

        $pemegang = trim($this->getPost('pemegang', ''));
        if (mb_strlen($pemegang) > 100) {
            $this->json(
                ['success' => false, 'message' => 'Nama pemegang maksimal 100 karakter.'],
                422,
            );
        }

        $ok = $this->model->updatePemegang($id, $pemegang);
        $this->json([
            'success' => $ok,
            'message' => $ok
                ? ($pemegang !== '' ? 'Pemegang diperbarui.' : 'Pemegang dihapus.')
                : 'Gagal memperbarui pemegang.',
        ], $ok ? 200 : 500);
    }

    /**
     * Set / hapus PIN perangkat.
     * POST /absensi/perangkat-scan/{id}/pin
     * Body: { pin } — 4-8 digit; kosong berarti hapus PIN.
     *
     * PIN disimpan sebagai hash (password_hash), tidak pernah plain-text.
     * PIN diminta petugas saat membuka portal scan di HP terdaftar.
     */
    public function setPin(int $id): void
    {
        $this->validateCsrf();
        $perangkat = $this->model->findById($id);
        if (!$perangkat) {
            $this->json(['success' => false, 'message' => 'Perangkat tidak ditemukan.'], 404);
        }

        $pin = trim((string) $this->getPost('pin', ''));
        if ($pin === '') {
            // Hapus PIN
            $ok = $this->model->setPinHash($id, null);
            $this->json([
                'success' => $ok,
                'message' => $ok
                    ? 'PIN dihapus — portal bisa dibuka tanpa PIN.'
                    : 'Gagal menghapus PIN.',
            ], $ok ? 200 : 500);
        }

        $isValidPin = preg_match('/^[0-9]{4,8}$/', $pin) === 1;
        if (!$isValidPin) {
            $this->json(
                ['success' => false, 'message' => 'PIN harus 4-8 digit angka.'],
                422,
            );
        }

        $ok = $this->model->setPinHash($id, password_hash($pin, PASSWORD_DEFAULT));
        $this->json([
            'success' => $ok,
            'message' => $ok
                ? 'PIN tersimpan — petugas wajib PIN saat buka portal.'
                : 'Gagal menyimpan PIN.',
        ], $ok ? 200 : 500);
    }

    /**
     * Simpan pengaturan portal scan: toleransi keterlambatan (menit).
     * POST /absensi/perangkat-scan/pengaturan
     * Body: { toleransi_menit } — 0-480; scan ditolak setelah
     * jam_selesai piket + toleransi.
     */
    public function simpanPengaturan(): void
    {
        $this->validateCsrf();
        $menit = (int) $this->getPost('toleransi_menit', 0);
        if ($menit < 0 || $menit > 480) {
            $this->json(
                ['success' => false, 'message' => 'Nilai harus 0-480 menit.'],
                422,
            );
        }

        $notifAktif = ($this->getPost('notif_aktif', '0') === '1') ? '1' : '0';

        $ok = $this->pengaturanModel->setValue(
            self::KEY_TOLERANSI_MENIT,
            (string) $menit,
        );
        $ok2 = $this->pengaturanModel->setValue(
            self::KEY_NOTIF_AKTIF,
            $notifAktif,
        );
        if ($ok || $ok2) {
            PengaturanModel::clearCache();
        }

        $ok = $ok && $ok2;
        $this->json([
            'success' => $ok,
            'message' => $ok
                ? 'Pengaturan disimpan — toleransi ' . $menit . ' menit, notifikasi '
                    . ($notifAktif === '1' ? 'AKTIF' : 'MATI') . '.'
                : 'Gagal menyimpan pengaturan.',
        ], $ok ? 200 : 500);
    }

    /**
     * Set kategori perangkat ('piket' atau 'bk').
     * POST /absensi/perangkat-scan/{id}/kategori
     * Body: { kategori }
     *
     * Menentukan window waktu scan perangkat:
     * - piket : dari jam mulai piket sampai jam pelajaran pertama + N menit
     * - bk    : dari jam pelajaran pertama + N menit sampai jam pelajaran
     *           terakhir + N menit (mencatat siswa terlambat)
     */
    public function setKategori(int $id): void
    {
        $this->validateCsrf();
        $perangkat = $this->model->findById($id);
        if (!$perangkat) {
            $this->json(['success' => false, 'message' => 'Perangkat tidak ditemukan.'], 404);
        }

        $kategori = trim((string) $this->getPost('kategori', 'piket'));
        if (!in_array($kategori, ['piket', 'bk'], true)) {
            $this->json(
                ['success' => false, 'message' => 'Kategori tidak valid.'],
                422,
            );
        }

        $ok = $this->model->updateKategori($id, $kategori);
        $this->json([
            'success' => $ok,
            'message' => $ok
                ? 'Kategori diubah menjadi ' . strtoupper($kategori) . '.'
                : 'Gagal mengubah kategori.',
        ], $ok ? 200 : 500);
    }

    // ── API INDEX ─────────────────────────────────────────────────────────────

    /**
     * API: Daftar semua perangkat (untuk refresh tanpa reload).
     * GET /api/perangkat-scan
     */
    public function apiIndex(): void
    {
        $perangkat = $this->model->getAllWithRegistrar();
        $this->json(['success' => true, 'data' => $perangkat]);
    }
}
