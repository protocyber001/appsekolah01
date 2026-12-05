<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * JadwalModel — Model untuk tabel jadwal_pelajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * Struktur tabel jadwal_pelajaran:
 *   - id, kelas_id, mapel_id, guru_id, tahun_ajaran_id
 *   - hari, jam_mulai, jam_selesai, ruang
 *   - deleted_at, deleted_by, created_at, updated_at
 *
 * Relasi JOIN dengan: kelas, mapel, guru, users, tahun_ajaran
 * ═══════════════════════════════════════════════════════════════════════════
 */
class JadwalModel extends Model
{
    protected string $table = 'jadwal_pelajaran';
    protected string $pk = 'id';
    protected bool $softDelete = true;
    /**
     * Ambil semua jadwal dengan detail lengkap (JOIN ke tabel terkait)
     *
     * @param array $filter Filter opsional: kelas_id, guru_id, hari, tahun_ajaran_id
     *
     * @return array
     */
    public function getAllWithDetail(array $filter = []): array
    {
        $sql = "
            SELECT 
                jp.id,
                jp.hari,
                jp.jam_mulai,
                jp.jam_selesai,
                jp.ruang,
                jp.kelas_id,
                jp.mapel_id,
                jp.guru_id,
                jp.tahun_ajaran_id,
                k.nama_kelas,
                k.tingkat,
                m.nama AS nama_mapel,
                m.kode AS kode_mapel,
                u.nama_lengkap AS nama_guru,
                CONCAT(
                    COALESCE(g.gelar_depan, ''), ' ',
                    u.nama_lengkap, ' ',
                    COALESCE(g.gelar_belakang, '')
                ) AS nama_guru_lengkap,
                ta.tahun,
                ta.semester
            FROM jadwal_pelajaran jp
            JOIN kelas k ON jp.kelas_id = k.id
            JOIN mapel m ON jp.mapel_id = m.id
            JOIN guru g ON jp.guru_id = g.id
            JOIN users u ON g.user_id = u.id
            JOIN tahun_ajaran ta ON jp.tahun_ajaran_id = ta.id
            WHERE jp.deleted_at IS NULL
            AND k.deleted_at IS NULL
            AND g.deleted_at IS NULL
        ";
        $params = [];
        $whereConditions = [];
        // Filter opsional
        if (!empty($filter['kelas_id'])) {
            $whereConditions[] = 'jp.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['guru_id'])) {
            $whereConditions[] = 'jp.guru_id = :guru_id';
            $params[':guru_id'] = (int) $filter['guru_id'];
        }

        if (!empty($filter['hari'])) {
            $whereConditions[] = 'jp.hari = :hari';
            $params[':hari'] = $filter['hari'];
        }

        if (!empty($filter['tahun_ajaran_id'])) {
            $whereConditions[] = 'jp.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        // Tambahkan kondisi filter ke query
        if (!empty($whereConditions)) {
            $sql .= ' AND ' . implode(' AND ', $whereConditions);
        }

        $sql .= ' ORDER BY jp.hari ASC, jp.jam_mulai ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Ambil jadwal by ID dengan detail lengkap
     *
     * @param int $id ID jadwal
     *
     * @return array|false
     */
    public function findByIdWithDetail(int $id): array|false
    {
        $sql = "
            SELECT 
                jp.id,
                jp.hari,
                jp.jam_mulai,
                jp.jam_selesai,
                jp.ruang,
                jp.kelas_id,
                jp.mapel_id,
                jp.guru_id,
                jp.tahun_ajaran_id,
                k.nama_kelas,
                k.tingkat,
                m.nama AS nama_mapel,
                m.kode AS kode_mapel,
                u.nama_lengkap AS nama_guru,
                CONCAT(
                    COALESCE(g.gelar_depan, ''), ' ',
                    u.nama_lengkap, ' ',
                    COALESCE(g.gelar_belakang, '')
                ) AS nama_guru_lengkap,
                ta.tahun,
                ta.semester
            FROM jadwal_pelajaran jp
            JOIN kelas k ON jp.kelas_id = k.id
            JOIN mapel m ON jp.mapel_id = m.id
            JOIN guru g ON jp.guru_id = g.id
            JOIN users u ON g.user_id = u.id
            JOIN tahun_ajaran ta ON jp.tahun_ajaran_id = ta.id
            WHERE jp.id = :id
            AND jp.deleted_at IS NULL
            AND k.deleted_at IS NULL
            AND g.deleted_at IS NULL
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Ambil jadwal berdasarkan kelas dan tahun ajaran
     *
     * @param int $kelasId ID kelas
     * @param int $tahunAjaranId ID tahun ajaran
     *
     * @return array
     */
    public function getByKelas(int $kelasId, int $tahunAjaranId): array
    {
        return $this->getAllWithDetail([
            'kelas_id' => $kelasId,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
    }

    /**
     * Ambil rentang jam pelajaran pada satu hari tertentu.
     *
     * Dipakai portal scan untuk menentukan batas waktu absen:
     * scan ditolak setelah jam selesai pelajaran terakhir + toleransi.
     *
     * @param int    $tahunAjaranId ID tahun ajaran aktif
     * @param string $hari          Nama hari (contoh: 'Senin')
     *
     * @return array{mulai: string|null, selesai: string|null} Null jika
     *         tidak ada jadwal pada hari tersebut.
     */
    public function getRentangJamHari(int $tahunAjaranId, string $hari): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT MIN(jam_mulai) AS mulai, MAX(jam_selesai) AS selesai'
            . ' FROM jadwal_pelajaran'
            . ' WHERE tahun_ajaran_id = :ta_id AND hari = :hari'
            . ' AND deleted_at IS NULL'
        );
        $stmt->execute([':ta_id' => $tahunAjaranId, ':hari' => $hari]);
        $row = $stmt->fetch();

        return [
            'mulai' => $row['mulai'] ?? null,
            'selesai' => $row['selesai'] ?? null,
        ];
    }

    /**
     * Ambil jadwal berdasarkan guru dan tahun ajaran
     *
     * @param int $guruId ID guru
     * @param int $tahunAjaranId ID tahun ajaran
     *
     * @return array
     */
    public function getByGuru(int $guruId, int $tahunAjaranId): array
    {
        return $this->getAllWithDetail([
            'guru_id' => $guruId,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
    }

    /**
     * Get schedules for a guru on a specific day
     *
     * @param int $guruId Guru ID
     * @param string $hari Day name (Senin, Selasa, etc.)
     * @param int $tahunAjaranId Active school year ID
     *
     * @return array Schedule list
     */
    public function getByGuruDanHari(int $guruId, string $hari, int $tahunAjaranId): array
    {
        return $this->getAllWithDetail([
            'guru_id' => $guruId,
            'hari' => $hari,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
    }

    /**
     * Get schedules for a class on a specific day
     *
     * @param int $kelasId Class ID
     * @param string $hari Day name (Senin, Selasa, etc.)
     * @param int $tahunAjaranId Active school year ID
     *
     * @return array Schedule list
     */
    public function getByKelasDanHari(int $kelasId, string $hari, int $tahunAjaranId): array
    {
        return $this->getAllWithDetail([
            'kelas_id' => $kelasId,
            'hari' => $hari,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
    }

    /**
     * Cek apakah ada benturan jadwal untuk kelas di hari dan jam yang sama
     *
     * @param int $kelasId ID kelas
     * @param string $hari Hari (Senin, Selasa, dst)
     * @param string $jamMulai Jam mulai (HH:MM)
     * @param string $jamSelesai Jam selesai (HH:MM)
     * @param int $tahunAjaranId ID tahun ajaran
     * @param int $excludeId ID jadwal yang dikecualikan (untuk edit)
     *
     * @return bool True jika ada benturan
     */
    public function cekBenturan(
        int $kelasId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int $tahunAjaranId,
        int $excludeId = 0,
    ): bool {
        try {
            $sql = '
                SELECT COUNT(*) as jumlah
                FROM jadwal_pelajaran
                WHERE kelas_id = :kelas_id
                AND hari = :hari
                AND tahun_ajaran_id = :tahun_ajaran_id
                AND deleted_at IS NULL
                AND id != :exclude_id
                AND (
                    (jam_mulai < :jam_selesai AND jam_selesai > :jam_mulai)
                )
            ';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':kelas_id' => $kelasId,
                ':hari' => $hari,
                ':jam_mulai' => $jamMulai,
                ':jam_selesai' => $jamSelesai,
                ':tahun_ajaran_id' => $tahunAjaranId,
                ':exclude_id' => $excludeId,
            ]);
            $result = $stmt->fetch();
            return $result['jumlah'] > 0;
        } catch (Exception $e) {
            error_log('JadwalModel::cekBenturan error: ' . $e->getMessage());
            error_log('Parameters: ' . json_encode([
                'kelasId' => $kelasId,
                'hari' => $hari,
                'jamMulai' => $jamMulai,
                'jamSelesai' => $jamSelesai,
                'tahunAjaranId' => $tahunAjaranId,
                'excludeId' => $excludeId,
            ]));
            // Return false untuk safety jika ada error
            return false;
        }
    }

    /**
     * Cek apakah ada benturan jadwal untuk guru di hari dan jam yang sama
     *
     * @param int $guruId ID guru
     * @param string $hari Hari (Senin, Selasa, dst)
     * @param string $jamMulai Jam mulai (HH:MM)
     * @param string $jamSelesai Jam selesai (HH:MM)
     * @param int $tahunAjaranId ID tahun ajaran
     * @param int $excludeId ID jadwal yang dikecualikan (untuk edit)
     *
     * @return bool True jika ada benturan
     */
    public function cekBenturanGuru(
        int $guruId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int $tahunAjaranId,
        int $excludeId = 0,
    ): bool {
        try {
            $sql = '
                SELECT COUNT(*) as jumlah
                FROM jadwal_pelajaran
                WHERE guru_id = :guru_id
                AND hari = :hari
                AND tahun_ajaran_id = :tahun_ajaran_id
                AND deleted_at IS NULL
                AND id != :exclude_id
                AND (
                    (jam_mulai < :jam_selesai AND jam_selesai > :jam_mulai)
                )
            ';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':guru_id' => $guruId,
                ':hari' => $hari,
                ':jam_mulai' => $jamMulai,
                ':jam_selesai' => $jamSelesai,
                ':tahun_ajaran_id' => $tahunAjaranId,
                ':exclude_id' => $excludeId,
            ]);
            $result = $stmt->fetch();
            return $result['jumlah'] > 0;
        } catch (Exception $e) {
            error_log('JadwalModel::cekBenturanGuru error: ' . $e->getMessage());
            error_log('Parameters: ' . json_encode([
                'guruId' => $guruId,
                'hari' => $hari,
                'jamMulai' => $jamMulai,
                'jamSelesai' => $jamSelesai,
                'tahunAjaranId' => $tahunAjaranId,
                'excludeId' => $excludeId,
            ]));
            // Return false untuk safety jika ada error
            return false;
        }
    }

    /**
     * Ambil daftar kelas untuk dropdown
     *
     * @return array
     */
    public function getKelasList(): array
    {
        $sql = '
            SELECT id, nama_kelas, tingkat, jurusan
            FROM kelas
            WHERE deleted_at IS NULL
            ORDER BY tingkat ASC, nama_kelas ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil daftar guru untuk dropdown
     *
     * @return array
     */
    public function getGuruList(): array
    {
        $sql = "
            SELECT 
                g.id,
                u.nama_lengkap,
                g.nip,
                g.gelar_depan,
                g.gelar_belakang,
                CONCAT(
                    COALESCE(g.gelar_depan, ''), ' ',
                    u.nama_lengkap, ' ',
                    COALESCE(g.gelar_belakang, '')
                ) AS nama_lengkap_gelar
            FROM guru g
            JOIN users u ON g.user_id = u.id
            WHERE g.deleted_at IS NULL
            AND u.role = 'guru'
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil daftar mapel untuk dropdown
     *
     * @return array
     */
    public function getMapelList(): array
    {
        $sql = '
            SELECT id, kode, nama, deskripsi AS kelompok
            FROM mapel
            ORDER BY nama ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil daftar tahun ajaran untuk dropdown
     *
     * @return array
     */
    public function getTahunAjaranList(): array
    {
        $sql = '
            SELECT id, tahun, semester, is_active
            FROM tahun_ajaran
            ORDER BY tahun DESC, semester DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil tahun ajaran aktif
     *
     * @return array|false
     */
    public function getTahunAjaranAktif(): array|false
    {
        $sql = '
            SELECT id, tahun, semester, is_active
            FROM tahun_ajaran
            WHERE is_active = 1
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Ambil ID guru berdasarkan user_id (untuk cek guru yang sedang login)
     *
     * @param int $userId user_id dari session
     *
     * @return int|false ID guru atau false jika tidak ditemukan
     */
    public function getGuruIdByUserId(int $userId): int|false
    {
        $sql = '
            SELECT id 
            FROM guru
            WHERE user_id = :user_id
            AND deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch();
        return $result ? (int) $result['id'] : false;
    }

    /**
     * Ambil daftar kelas yang diajar oleh guru tertentu
     * Digunakan untuk filter absensi, jadwal, dan modul lain yang di-scope per guru
     *
     * @param int $guruId ID guru
     *
     * @return array [['id' => 1, 'nama_kelas' => 'X-A', ...], ...]
     */
    public function getKelasByGuruId(int $guruId): array
    {
        $sql = '
            SELECT DISTINCT
                k.id,
                k.nama_kelas,
                k.tingkat,
                k.jurusan,
                k.kapasitas
            FROM kelas k
            INNER JOIN jadwal_pelajaran jp ON jp.kelas_id = k.id
            WHERE jp.guru_id = :guru_id
            AND jp.deleted_at IS NULL
            ORDER BY k.tingkat ASC, k.nama_kelas ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':guru_id' => $guruId]);
        return $stmt->fetchAll();
    }

    /**
     * Update posisi jadwal (drag-drop)
     *
     * @param int $id ID jadwal
     * @param string $hari Hari baru (Senin, Selasa, ...)
     * @param string $jamMulai Jam mulai baru (format H:i:s)
     * @param string $jamSelesai Jam selesai baru (format H:i:s)
     *
     * @return bool True jika berhasil update
     */
    public function updatePosition(
        int $id,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
    ): bool {
        $sql = '
            UPDATE jadwal_pelajaran
            SET hari = :hari,
                jam_mulai = :jam_mulai,
                jam_selesai = :jam_selesai,
                updated_at = NOW()
            WHERE id = :id
            AND deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute([
            ':hari' => $hari,
            ':jam_mulai' => $jamMulai,
            ':jam_selesai' => $jamSelesai,
            ':id' => $id,
        ]);
        return $result && $stmt->rowCount() > 0;
    }

    /**
     * Ambil data jadwal yang benturan (kelas)
     */
    public function ambilBenturan(
        int $kelasId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int $tahunAjaranId,
        int $excludeId = 0,
    ): array {
        $sql = '
            SELECT 
                j.id, j.hari, j.jam_mulai, j.jam_selesai,
                k.nama_kelas,
                m.kode, m.nama
            FROM jadwal_pelajaran j
            JOIN kelas k ON j.kelas_id = k.id
            JOIN mapel m ON j.mapel_id = m.id
            WHERE 
                j.kelas_id = :kelas_id
                AND j.tahun_ajaran_id = :tahun_ajaran_id
                AND j.hari = :hari
                AND j.deleted_at IS NULL
                AND !(j.jam_selesai <= :jam_mulai OR j.jam_mulai >= :jam_selesai)
        ';
        if ($excludeId > 0) {
            $sql .= ' AND j.id != :exclude_id';
        }

        $stmt = $this->pdo->prepare($sql);
        $params = [
            ':kelas_id' => $kelasId,
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':hari' => $hari,
            ':jam_mulai' => $jamMulai,
            ':jam_selesai' => $jamSelesai,
        ];
        if ($excludeId > 0) {
            $params[':exclude_id'] = $excludeId;
        }

        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil data jadwal untuk guru yang benturan
     */
    public function ambilBenturanGuru(
        int $guruId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int $tahunAjaranId,
        int $excludeId = 0,
    ): array {
        $sql = '
            SELECT 
                j.id, j.hari, j.jam_mulai, j.jam_selesai,
                k.nama_kelas,
                m.kode, m.nama
            FROM jadwal_pelajaran j
            JOIN kelas k ON j.kelas_id = k.id
            JOIN mapel m ON j.mapel_id = m.id
            WHERE 
                j.guru_id = :guru_id
                AND j.tahun_ajaran_id = :tahun_ajaran_id
                AND j.hari = :hari
                AND j.deleted_at IS NULL
                AND !(j.jam_selesai <= :jam_mulai OR j.jam_mulai >= :jam_selesai)
        ';
        if ($excludeId > 0) {
            $sql .= ' AND j.id != :exclude_id';
        }

        $stmt = $this->pdo->prepare($sql);
        $params = [
            ':guru_id' => $guruId,
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':hari' => $hari,
            ':jam_mulai' => $jamMulai,
            ':jam_selesai' => $jamSelesai,
        ];
        if ($excludeId > 0) {
            $params[':exclude_id'] = $excludeId;
        }

        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
