<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ScanDeviceModel — Model untuk tabel scan_devices
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Mengelola HP/tablet petugas yang diotorisasi admin untuk membuka
 * portal scan QR absensi di /scan-portal.
 *
 * Alur pendaftaran HP baru:
 *   1. Admin buat perangkat → sistem generate pairing_token (10 menit)
 *   2. Admin tampilkan QR berisi URL /scan-portal/pairing/{pairing_token}
 *   3. HP buka URL tersebut → server validasi pairing_token
 *   4. Server generate device_token permanen → simpan ke scan_devices
 *   5. HP simpan device_token ke localStorage → HP terdaftar ✓
 * ═══════════════════════════════════════════════════════════════════════════
 */
class ScanDeviceModel extends Model
{
    protected string $table = 'scan_devices';
    protected bool $softDelete = true;
    // ── READ ─────────────────────────────────────────────────────────────────

    /**
     * Ambil semua perangkat aktif (tidak soft-deleted).
     * Sertakan nama admin yang mendaftarkan.
     */
    public function getAllWithRegistrar(): array
    {
        $sql = '
            SELECT
                sd.*,
                u.nama_lengkap AS registered_by_name
            FROM scan_devices sd
            LEFT JOIN users u ON sd.registered_by = u.id
            WHERE sd.deleted_at IS NULL
            ORDER BY sd.created_at DESC
        ';
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Cari perangkat berdasarkan device_token.
     * Dipakai saat HP membuka /scan-portal untuk otorisasi.
     *
     * @return array|false — false jika tidak ditemukan / sudah di-softdelete
     */
    public function findByDeviceToken(string $token): array|false
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM scan_devices
            WHERE device_token = :token
              AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([':token' => $token]);
        return $stmt->fetch() ?: false;
    }

    /**
     * Cari perangkat berdasarkan pairing_token (untuk proses aktivasi HP).
     * Hanya pairing_token yang belum expired dan belum dipakai (device_token masih NULL).
     *
     * @return array|false
     */
    public function findByPairingToken(string $pairingToken): array|false
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM scan_devices
            WHERE pairing_token = :token
              AND pairing_expires_at > NOW()
              AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([':token' => $pairingToken]);
        return $stmt->fetch() ?: false;
    }

    // ── CREATE ────────────────────────────────────────────────────────────────

    /**
     * Daftarkan perangkat baru.
     * Langsung generate pairing_token — belum generate device_token permanen.
     * device_token dibuat saat HP menyelesaikan proses pairing.
     *
     * @param string $namaPerangkat  Nama deskriptif ("HP Piket Depan")
     * @param int    $registeredBy   user_id admin yang mendaftarkan
     * @param string $catatan        Opsional
     *
     * @return array ['id' => int, 'pairing_token' => string, 'pairing_expires_at' => string]
     */
    public function createDevice(
        string $namaPerangkat,
        int $registeredBy,
        string $catatan = '',
        string $pemegang = '',
    ): array {
        $pairingToken = QrTokenHelper::generatePairingToken();
        $pairingExpires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        // device_token diisi placeholder sementara — akan di-replace saat pairing selesai
        $deviceToken = QrTokenHelper::generateDeviceToken();
        // generate sekarang, aktif setelah pairing

        $stmt = $this->pdo->prepare('
            INSERT INTO scan_devices
                (nama_perangkat, device_token, pairing_token, pairing_expires_at,
                 registered_by, is_active, catatan, pemegang, created_at, updated_at)
            VALUES
                (:nama, :device_token, :pairing_token, :pairing_expires,
                 :registered_by, 0, :catatan, :pemegang, NOW(), NOW())
        ');
        $stmt->execute([
            ':nama' => $namaPerangkat,
            ':device_token' => $deviceToken,
            ':pairing_token' => $pairingToken,
            ':pairing_expires' => $pairingExpires,
            ':registered_by' => $registeredBy,
            ':catatan' => $catatan,
            ':pemegang' => $pemegang,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        return [
            'id' => $id,
            'device_token' => $deviceToken,
            'pairing_token' => $pairingToken,
            'pairing_expires_at' => $pairingExpires,
        ];
    }

    // ── PAIRING ───────────────────────────────────────────────────────────────

    /**
     * Selesaikan proses pairing: aktifkan perangkat.
     * Dipanggil saat HP membuka URL pairing dan pairing_token valid.
     *
     * @param int    $deviceId  ID dari scan_devices
     * @param string $ip        IP address HP yang melakukan pairing
     *
     * @return bool
     */
    public function completePairing(int $deviceId, string $ip = ''): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE scan_devices
            SET is_active          = 1,
                pairing_token      = NULL,
                pairing_expires_at = NULL,
                last_used_at       = NOW(),
                last_used_ip       = :ip,
                updated_at         = NOW()
            WHERE id = :id
              AND deleted_at IS NULL
        ');
        return $stmt->execute([':id' => $deviceId, ':ip' => $ip]);
    }

    /**
     * Regenerate pairing_token untuk perangkat yang sudah ada
     * (jika pairing pertama kedaluwarsa, admin bisa minta QR baru).
     *
     * @return array ['pairing_token' => string, 'pairing_expires_at' => string]
     */
    public function regeneratePairingToken(int $deviceId): array
    {
        $pairingToken = QrTokenHelper::generatePairingToken();
        $pairingExpires = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        $stmt = $this->pdo->prepare('
            UPDATE scan_devices
            SET pairing_token      = :token,
                pairing_expires_at = :expires,
                is_active          = 0,
                updated_at         = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ');
        $stmt->execute([
            ':token' => $pairingToken,
            ':expires' => $pairingExpires,
            ':id' => $deviceId,
        ]);
        return [
            'pairing_token' => $pairingToken,
            'pairing_expires_at' => $pairingExpires,
        ];
    }

    // ── UPDATE ────────────────────────────────────────────────────────────────

    /**
     * Toggle aktif/nonaktif perangkat.
     */
    public function toggleActive(int $id): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE scan_devices
            SET is_active  = IF(is_active = 1, 0, 1),
                updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Update nama dan catatan perangkat.
     */
    public function updateInfo(int $id, string $namaPerangkat, string $catatan = ''): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE scan_devices
            SET nama_perangkat = :nama,
                catatan        = :catatan,
                updated_at     = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ');
        return $stmt->execute([':nama' => $namaPerangkat, ':catatan' => $catatan, ':id' => $id]);
    }

    /**
     * Set / ubah / hapus nama pemegang perangkat.
     * Pemegang kosong berarti perangkat tidak diikat ke petugas tertentu.
     */
    public function updatePemegang(int $id, string $pemegang): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE scan_devices
            SET pemegang   = :pemegang,
                updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ');
        return $stmt->execute([':pemegang' => $pemegang, ':id' => $id]);
    }

    /**
     * Set kategori perangkat ('piket' atau 'bk').
     * Menentukan window waktu scan perangkat tersebut.
     */
    public function updateKategori(int $id, string $kategori): bool
    {
        if (!in_array($kategori, ['piket', 'bk'], true)) {
            return false;
        }
        $stmt = $this->pdo->prepare(
            'UPDATE scan_devices SET kategori = :kategori, updated_at = NOW()'
            . ' WHERE id = :id AND deleted_at IS NULL'
        );
        return $stmt->execute([':kategori' => $kategori, ':id' => $id]);
    }

    /**
     * Set / hapus hash PIN perangkat (null = hapus PIN).
     */
    public function setPinHash(int $id, ?string $pinHash): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE scan_devices
            SET pin_hash   = :pin,
                updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ');
        return $stmt->execute([':pin' => $pinHash, ':id' => $id]);
    }

    /**
     * Verifikasi PIN perangkat. Perangkat tanpa PIN selalu lolos (return true).
     *
     * @param int    $id  ID perangkat
     * @param string $pin PIN yang dimasukkan petugas
     */
    public function verifyPin(int $id, string $pin): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT pin_hash FROM scan_devices
            WHERE id = :id AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        $hash = $row['pin_hash'] ?? null;
        if (!$hash) {
            return true;
        }

        return password_verify($pin, (string) $hash);
    }

    /**
     * Statistik pemakaian perangkat: total scan absensi yang tercatat
     * (all-time, hari ini, 7 hari, dan 30 hari terakhir).
     *
     * @return array{total:int, hari_ini:int, minggu:int, bulan:int}
     */
    public function getStatistik(int $id): array
    {
        $sql = 'SELECT'
            . " COUNT(CASE WHEN a.tanggal >= CURDATE() THEN 1 END) AS hari_ini,"
            . " COUNT(CASE WHEN a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)"
            . ' THEN 1 END) AS minggu,'
            . " COUNT(CASE WHEN a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
            . ' THEN 1 END) AS bulan,'
            . ' COUNT(*) AS total'
            . ' FROM absensi_siswa a'
            . ' WHERE a.scan_device_id = :id AND a.deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'    => (int) ($row['total'] ?? 0),
            'hari_ini' => (int) ($row['hari_ini'] ?? 0),
            'minggu'   => (int) ($row['minggu'] ?? 0),
            'bulan'    => (int) ($row['bulan'] ?? 0),
        ];
    }

    /**
     * Distribusi scan per jam (jam 0-23) dalam N hari terakhir.
     * Dipakai untuk bar chart jam sibuk pemakaian perangkat.
     *
     * @return array<int, int> index = jam (0-23), value = jumlah scan
     */
    public function getStatistikPerJam(int $id, int $hari = 30): array
    {
        $hari = max(1, min($hari, 365));
        $sql = 'SELECT HOUR(a.waktu_check_in) AS jam, COUNT(*) AS jumlah'
            . ' FROM absensi_siswa a'
            . ' WHERE a.scan_device_id = :id AND a.deleted_at IS NULL'
            . ' AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL ' . $hari . ' DAY)'
            . ' GROUP BY HOUR(a.waktu_check_in)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $hasil = array_fill(0, 24, 0);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $jam = (int) $row['jam'];
            if ($jam >= 0 && $jam <= 23) {
                $hasil[$jam] = (int) $row['jumlah'];
            }
        }

        return $hasil;
    }

    /**
     * Siswa yang paling sering discan perangkat ini (N hari terakhir).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTopSiswa(int $id, int $limit = 5, int $hari = 30): array
    {
        $limit = max(1, min($limit, 20));
        $hari = max(1, min($hari, 365));
        $sql = 'SELECT u.nama_lengkap, s.nis, k.nama_kelas, COUNT(*) AS jumlah'
            . ' FROM absensi_siswa a'
            . ' INNER JOIN siswa s ON s.id = a.siswa_id AND s.deleted_at IS NULL'
            . ' LEFT JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL'
            . ' LEFT JOIN kelas k ON k.id = a.kelas_id'
            . ' WHERE a.scan_device_id = :id AND a.deleted_at IS NULL'
            . ' AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL ' . $hari . ' DAY)'
            . ' GROUP BY a.siswa_id, u.nama_lengkap, s.nis, k.nama_kelas'
            . ' ORDER BY jumlah DESC LIMIT ' . $limit;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil riwayat siswa yang discan oleh perangkat ini (terbaru dulu).
     *
     * @param int $id    ID perangkat
     * @param int $limit Batas jumlah baris (maks 500)
     *
     * @return array
     */
    public function getScanHistory(int $id, int $limit = 50): array
    {
        $limit = max(1, min($limit, 500));
        $sql = '
            SELECT a.id, a.tanggal, a.waktu_check_in, a.status, a.keterangan,
                   u.nama_lengkap, s.nis, s.nisn, k.nama_kelas
            FROM absensi_siswa a
            INNER JOIN siswa s ON s.id = a.siswa_id AND s.deleted_at IS NULL
            LEFT JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL
            LEFT JOIN kelas k ON k.id = a.kelas_id
            WHERE a.scan_device_id = :id AND a.deleted_at IS NULL
            ORDER BY a.tanggal DESC, a.waktu_check_in DESC, a.id DESC
            LIMIT ' . $limit;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetchAll();
    }

    /**
     * Cek throttle scan: true jika percobaan scan terakhir kurang dari
     * $intervalSec detik lalu (maks 1 scan per detik per perangkat).
     *
     * @param int $id          ID perangkat
     * @param int $intervalSec Jarak minimal antar scan dalam detik
     */
    public function isThrottled(int $id, int $intervalSec = 1): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT last_scan_attempt_at FROM scan_devices
            WHERE id = :id AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([':id' => $id]);
        $last = $stmt->fetchColumn();
        if (!$last) {
            return false;
        }

        return (time() - strtotime((string) $last)) < $intervalSec;
    }

    /**
     * Catat waktu percobaan scan (dipanggil di awal setiap request scan,
     * sebelum diproses — termasuk percobaan yang nantinya gagal).
     */
    public function touchScanAttempt(int $id): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE scan_devices
            SET last_scan_attempt_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Catat penggunaan (last_used_at & last_used_ip) saat HP berhasil scan.
     */
    public function recordUsage(int $id, string $ip = ''): void
    {
        $stmt = $this->pdo->prepare('
            UPDATE scan_devices
            SET last_used_at = NOW(),
                last_used_ip = :ip,
                updated_at   = NOW()
            WHERE id = :id
        ');
        $stmt->execute([':ip' => $ip, ':id' => $id]);
    }

    // ── DELETE (Soft) ─────────────────────────────────────────────────────────

    /**
     * Soft delete perangkat.
     */
    public function softDelete(int $id, int $deletedBy): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE scan_devices
            SET deleted_at = NOW(),
                deleted_by = :deleted_by,
                is_active  = 0,
                updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ');
        return $stmt->execute([':id' => $id, ':deleted_by' => $deletedBy]);
    }

    // ── STATS ─────────────────────────────────────────────────────────────────

    /**
     * Rekap jumlah perangkat scan untuk kartu dashboard admin.
     *
     * @return array { total: int, aktif: int } — total perangkat terdaftar
     *                (belum soft-delete) dan berapa yang aktif
     */
    public function getStatusCounts(): array
    {
        $stmt = $this->pdo->query('
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS aktif
            FROM scan_devices
            WHERE deleted_at IS NULL
        ');
        $row = $stmt->fetch() ?: [];
        return [
            'total' => (int) ($row['total'] ?? 0),
            'aktif' => (int) ($row['aktif'] ?? 0),
        ];
    }

    /**
     * Hitung total scan per perangkat hari ini.
     */
    public function getCountScanHariIni(int $deviceId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) FROM absensi_siswa
            WHERE scan_device_id = :id
              AND tanggal = CURDATE()
              AND deleted_at IS NULL
        ');
        $stmt->execute([':id' => $deviceId]);
        return (int) $stmt->fetchColumn();
    }
}
