<?php

/**
 * NotifikasiAbsensi — kirim notifikasi in-app saat siswa absen.
 *
 * Penerima:
 * - Akun ortu yang terhubung ke siswa (tabel siswa_ortu).
 * - Wali kelas siswa (tabel wali_kelas, guru pengampu kelas pada tahun
 *   ajaran aktif).
 *
 * Hook dipasang di:
 * - ScanPortalController::processCheckIn (scan QR & absen manual portal)
 * - AbsensiController::store (absensi kelas oleh guru/admin)
 *
 * Seluruh proses dibungkus try/catch — kegagalan notifikasi TIDAK BOLEH
 * menggagalkan pencatatan absensi.
 */
class NotifikasiAbsensi
{
    private static ?NotifikasiAbsensi $instance = null;

    private PDO $pdo;

    private NotificationService $service;

    private PengaturanModel $pengaturanModel;

    private const KEY_NOTIF_AKTIF = 'absensi_notifikasi_aktif';

    public function __construct()
    {
        require_once APP_PATH . '/Config/database.php';
        $this->pdo = getDbConnection();
        $this->service = new NotificationService();
        $this->pengaturanModel = new PengaturanModel();
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Kirim notifikasi untuk satu kejadian absensi.
     *
     * @param int      $siswaId  ID siswa
     * @param string   $status   HADIR / TERLAMBAT / IZIN / SAKIT / ALPHA
     * @param string   $tanggal  Y-m-d
     * @param string   $metode   Contoh: 'Scan QR Piket', 'Manual Nomor Induk',
     *                           'Absensi Kelas'
     * @param string   $waktu    H:i:s (kosong = tidak ditampilkan)
     * @param int|null $actorId  User ID pemicu (dikecualikan dari penerima)
     */
    public static function kirim(
        int $siswaId,
        string $status,
        string $tanggal,
        string $metode,
        string $waktu = '',
        ?int $actorId = null
    ): void {
        try {
            self::instance()->dispatch($siswaId, $status, $tanggal, $metode, $waktu, $actorId);
        } catch (\Throwable $e) {
            error_log('[NotifikasiAbsensi] Gagal kirim: ' . $e->getMessage());
        }
    }

    private function dispatch(
        int $siswaId,
        string $status,
        string $tanggal,
        string $metode,
        string $waktu,
        ?int $actorId
    ): void {
        // Toggle pengaturan (default aktif)
        $aktif = $this->pengaturanModel->getValue(self::KEY_NOTIF_AKTIF, '1');
        if ($aktif === '0') {
            return;
        }

        // Data siswa + kelas aktif
        $siswa = $this->getSiswaInfo($siswaId);
        if ($siswa === null) {
            return;
        }

        $waktuTeks = ($waktu !== '') ? ' pukul ' . substr($waktu, 0, 5) : '';
        $title = 'Absensi ' . $status . ' — ' . $siswa['nama'];
        $message = $siswa['nama'] . ' (' . ($siswa['kelas'] ?: 'tanpa kelas') . ')'
            . ' tercatat ' . strtoupper($status) . $waktuTeks
            . ' pada ' . date('d-m-Y', strtotime($tanggal))
            . ' via ' . $metode . '.';

        // Kumpulkan penerima: ortu terhubung + wali kelas
        $recipients = [];

        foreach ($this->getOrtuUserIds($siswaId) as $userId) {
            $recipients[$userId] = $userId;
        }

        foreach ($this->getWaliKelasUserIds((int) $siswa['kelas_id']) as $userId) {
            $recipients[$userId] = $userId;
        }

        unset($recipients[$actorId ?? 0]);

        foreach (array_keys($recipients) as $userId) {
            $this->service->notify(
                (int) $userId,
                $title,
                $message,
                'absensi',
                null,
                ['icon' => 'fa-clipboard-check', 'priority' => 'normal'],
            );
        }
    }

    /**
     * Info dasar siswa: nama (users) + kelas aktif (tahun ajaran berjalan).
     *
     * @return array{nama: string, kelas_id: int, kelas: string}|null
     */
    private function getSiswaInfo(int $siswaId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.id, u.nama_lengkap, sk.kelas_id, k.nama_kelas'
            . ' FROM siswa s'
            . ' INNER JOIN users u ON u.id = s.user_id'
            . ' LEFT JOIN siswa_kelas sk ON sk.siswa_id = s.id'
            . ' AND sk.tahun_ajaran_id = (SELECT id FROM tahun_ajaran'
            . '     WHERE is_active = 1 AND deleted_at IS NULL ORDER BY id DESC LIMIT 1)'
            . ' LEFT JOIN kelas k ON k.id = sk.kelas_id'
            . ' WHERE s.id = :id AND s.deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([':id' => $siswaId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return [
            'nama'    => (string) $row['nama_lengkap'],
            'kelas_id' => (int) ($row['kelas_id'] ?? 0),
            'kelas'   => (string) ($row['nama_kelas'] ?? ''),
        ];
    }

    /**
     * User ID semua akun ortu yang terhubung ke siswa.
     *
     * @return array<int, int>
     */
    private function getOrtuUserIds(int $siswaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT so.user_id FROM siswa_ortu so'
            . ' INNER JOIN users u ON u.id = so.user_id'
            . ' WHERE so.siswa_id = :siswa_id AND so.deleted_at IS NULL'
            . ' AND u.deleted_at IS NULL AND u.is_active = 1'
        );
        $stmt->execute([':siswa_id' => $siswaId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * User ID wali kelas dari kelas siswa (tahun ajaran aktif).
     *
     * @return array<int, int>
     */
    private function getWaliKelasUserIds(int $kelasId): array
    {
        if ($kelasId <= 0) {
            return [];
        }

        $stmt = $this->pdo->prepare(
            'SELECT DISTINCT u.id FROM wali_kelas wk'
            . ' INNER JOIN guru g ON g.id = wk.guru_id AND g.deleted_at IS NULL'
            . ' INNER JOIN users u ON u.id = g.user_id'
            . ' AND u.deleted_at IS NULL AND u.is_active = 1'
            . ' INNER JOIN tahun_ajaran ta ON ta.id = wk.tahun_ajaran_id'
            . ' AND ta.is_active = 1 AND ta.deleted_at IS NULL'
            . ' WHERE wk.kelas_id = :kelas_id AND wk.deleted_at IS NULL'
        );
        $stmt->execute([':kelas_id' => $kelasId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
}
