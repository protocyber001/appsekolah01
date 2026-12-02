<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * JadwalPiketModel — Model untuk tabel jadwal_piket
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Mengelola jadwal guru piket per hari per tahun ajaran.
 * Guru piket adalah petugas yang mengoperasikan portal scan QR absensi.
 *
 * Relasi:
 *   jadwal_piket.guru_id         → guru.id
 *   jadwal_piket.tahun_ajaran_id → tahun_ajaran.id
 * ═══════════════════════════════════════════════════════════════════════════
*/

class JadwalPiketModel extends Model
{
    protected string $table    = 'jadwal_piket';
    protected bool $softDelete = true;

    /**
 * Mapping hari ke nomor (untuk sort)
*/
    private const HARI_ORDER = [
        'Senin'  => 1,
        'Selasa' => 2,
        'Rabu'   => 3,
        'Kamis'  => 4,
        'Jumat'  => 5,
        'Sabtu'  => 6,
    ];
// ── READ ─────────────────────────────────────────────────────────────────

    /**
     * Ambil semua jadwal piket untuk satu tahun ajaran.
     * Sertakan nama guru.
     *
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getAllByTahunAjaran(int $tahunAjaranId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                jp.*,
                u.nama_lengkap AS nama_guru,
                g.nip,
                g.foto         AS foto_guru
            FROM jadwal_piket jp
            INNER JOIN guru g  ON jp.guru_id  = g.id
            INNER JOIN users u ON g.user_id   = u.id
            WHERE jp.tahun_ajaran_id = :ta_id
              AND jp.deleted_at IS NULL
            ORDER BY FIELD(jp.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'),
                     jp.jam_mulai ASC
        ");
        $stmt->execute([':ta_id' => $tahunAjaranId]);
        return $stmt->fetchAll();
    }

    /**
     * Ambil jadwal piket hari ini untuk tahun ajaran tertentu.
     * Nama hari dihitung dari tanggal server (bahasa Indonesia).
     *
     * @param int $tahunAjaranId
     *
     * @return array  Bisa lebih dari satu jika ada shift pagi & siang
     */
    public function getPiketHariIni(int $tahunAjaranId): array
    {
        $hari = self::getHariIndonesia();
        $stmt = $this->pdo->prepare("
            SELECT
                jp.*,
                u.nama_lengkap AS nama_guru,
                g.id           AS guru_id,
                g.foto         AS foto_guru
            FROM jadwal_piket jp
            INNER JOIN guru g  ON jp.guru_id  = g.id
            INNER JOIN users u ON g.user_id   = u.id
            WHERE jp.tahun_ajaran_id = :ta_id
              AND jp.hari            = :hari
              AND jp.is_active       = 1
              AND jp.deleted_at      IS NULL
            ORDER BY jp.jam_mulai ASC
        ");
        $stmt->execute([':ta_id' => $tahunAjaranId, ':hari' => $hari]);
        return $stmt->fetchAll();
    }

    /**
     * Cek apakah guru tertentu merupakan petugas piket hari ini.
     * Dipakai di portal scan untuk menampilkan warning jika bukan piket.
     *
     * @param int $guruId
     * @param int $tahunAjaranId
     *
     * @return bool
     */
    public function isGuruPiketHariIni(int $guruId, int $tahunAjaranId): bool
    {
        $hari = self::getHariIndonesia();
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM jadwal_piket
            WHERE guru_id         = :guru_id
              AND tahun_ajaran_id = :ta_id
              AND hari            = :hari
              AND is_active       = 1
              AND deleted_at      IS NULL
        ");
        $stmt->execute([
            ':guru_id' => $guruId,
            ':ta_id'   => $tahunAjaranId,
            ':hari'    => $hari,
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Ambil satu jadwal piket lengkap dengan nama guru.
     *
     * @param int $id
     *
     * @return array|false
     */
    public function findByIdWithGuru(int $id): array|false
    {
        $stmt = $this->pdo->prepare("
            SELECT
                jp.*,
                u.nama_lengkap AS nama_guru,
                g.nip
            FROM jadwal_piket jp
            INNER JOIN guru g  ON jp.guru_id  = g.id
            INNER JOIN users u ON g.user_id   = u.id
            WHERE jp.id          = :id
              AND jp.deleted_at  IS NULL
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: false;
    }

    /**
     * Ambil jadwal piket per guru untuk tahun ajaran tertentu.
*/
    public function getByGuru(int $guruId, int $tahunAjaranId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM jadwal_piket
            WHERE guru_id         = :guru_id
              AND tahun_ajaran_id = :ta_id
              AND deleted_at      IS NULL
            ORDER BY FIELD(hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')
        ");
        $stmt->execute([':guru_id' => $guruId, ':ta_id' => $tahunAjaranId]);
        return $stmt->fetchAll();
    }

    // ── CREATE ────────────────────────────────────────────────────────────────

    /**
     * Tambah jadwal piket baru.
     *
     * @param array $data [guru_id, tahun_ajaran_id, hari, sesi, jam_mulai, jam_selesai, catatan]
     *
     * @return int ID jadwal yang baru, atau 0 jika duplikat
     */
    public function create(array $data): int
    {
        // Cek duplikat: guru yang sama, hari yang sama, sesi yang sama, tahun ajaran yang sama
        if (
            $this->isDuplicate(
                $data['guru_id'],
                $data['tahun_ajaran_id'],
                $data['hari'],
                $data['sesi'],
            )
        ) {
            return 0;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO jadwal_piket
                (guru_id, tahun_ajaran_id, hari, sesi, jam_mulai, jam_selesai,
                    is_active, catatan, created_at, updated_at)
            VALUES
                (:guru_id, :ta_id, :hari, :sesi, :jam_mulai, :jam_selesai, 1,
                    :catatan, NOW(), NOW())
        ");
        $stmt->execute([
            ':guru_id'    => (int)$data['guru_id'],
            ':ta_id'      => (int)$data['tahun_ajaran_id'],
            ':hari'       => $data['hari'],
            ':sesi'       => $data['sesi'] ?? 'penuh',
            ':jam_mulai'  => $data['jam_mulai'] ?? '06:30:00',
            ':jam_selesai' => $data['jam_selesai'] ?? '08:00:00',
            ':catatan'    => $data['catatan'] ?? '',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    // ── UPDATE ────────────────────────────────────────────────────────────────

    /**
     * Update jadwal piket.
*/
    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE jadwal_piket
            SET guru_id         = :guru_id,
                hari            = :hari,
                sesi            = :sesi,
                jam_mulai       = :jam_mulai,
                jam_selesai     = :jam_selesai,
                is_active       = :is_active,
                catatan         = :catatan,
                updated_at      = NOW()
            WHERE id            = :id
              AND deleted_at    IS NULL
        ");
        return $stmt->execute([
            ':guru_id'    => (int)$data['guru_id'],
            ':hari'       => $data['hari'],
            ':sesi'       => $data['sesi'] ?? 'penuh',
            ':jam_mulai'  => $data['jam_mulai'] ?? '06:30:00',
            ':jam_selesai' => $data['jam_selesai'] ?? '08:00:00',
            ':is_active'  => (int)($data['is_active'] ?? 1),
            ':catatan'    => $data['catatan'] ?? '',
            ':id'         => $id,
        ]);
    }

    // ── DELETE (Soft) ─────────────────────────────────────────────────────────

    /**
     * Soft delete jadwal piket.
*/
    public function softDelete(int $id, int $deletedBy): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE jadwal_piket
            SET deleted_at = NOW(),
                deleted_by = :deleted_by,
                updated_at = NOW()
            WHERE id           = :id
              AND deleted_at   IS NULL
        ");
        return $stmt->execute([':id' => $id, ':deleted_by' => $deletedBy]);
    }

    // ── HELPER ───────────────────────────────────────────────────────────────

    /**
     * Cek apakah kombinasi guru+hari+sesi+tahun_ajaran sudah ada (non-deleted).
*/
    private function isDuplicate(int $guruId, int $tahunAjaranId, string $hari, string $sesi): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM jadwal_piket
            WHERE guru_id         = :guru_id
              AND tahun_ajaran_id = :ta_id
              AND hari            = :hari
              AND sesi            = :sesi
              AND deleted_at      IS NULL
        ");
        $stmt->execute([
            ':guru_id' => $guruId,
            ':ta_id'   => $tahunAjaranId,
            ':hari'    => $hari,
            ':sesi'    => $sesi,
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Dapatkan nama hari dalam bahasa Indonesia dari tanggal hari ini.
     *
     * @return string 'Senin'|'Selasa'|'Rabu'|'Kamis'|'Jumat'|'Sabtu'|'Minggu'
     */
    public static function getHariIndonesia(?string $tanggal = null): string
    {
        $ts = $tanggal ? strtotime($tanggal) : time();
        $map = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];
        return $map[date('l', $ts)] ?? 'Senin';
    }
}
