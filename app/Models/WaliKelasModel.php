<?php

/**
 * WaliKelasModel - Model untuk tabel wali_kelas (Homeroom Teacher)
 *
 * Mengelola relasi guru yang menjadi wali kelas
 * 1 guru = 1 wali kelas per tahun ajaran (STRICT)
 * Implementasi: Soft delete untuk history preservation
 */
class WaliKelasModel extends Model
{
    protected string $table = 'wali_kelas';
    protected string $pk = 'id';
    /**
     * Get all homeroom teachers with related data
     * Override parent getAll to provide custom filtering and joins
     *
     * @param array $conditions Filter conditions (renamed from $filter to match parent) Supports:
     * tahun_ajaran_id, kelas_id, guru_id, include_deleted
     * @param string $orderBy ORDER BY clause (ignored, using custom ORDER BY)
     *
     * @return array
     */
    public function getAll(array $conditions = [], string $orderBy = 'id DESC'): array
    {
        $wheres = [];
        $params = [];
        // Default: exclude deleted records
        if (empty($conditions['include_deleted'])) {
            $wheres[] = 'wk.deleted_at IS NULL';
        }

        if (!empty($conditions['tahun_ajaran_id'])) {
            $wheres[] = 'wk.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $conditions['tahun_ajaran_id'];
        }

        if (!empty($conditions['kelas_id'])) {
            $wheres[] = 'wk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $conditions['kelas_id'];
        }

        if (!empty($conditions['guru_id'])) {
            $wheres[] = 'wk.guru_id = :guru_id';
            $params[':guru_id'] = (int) $conditions['guru_id'];
        }

        $where = !empty($wheres) ? 'WHERE ' . implode(' AND ', $wheres) : '';
        $sql = "
            SELECT 
                wk.id,
                wk.guru_id,
                wk.kelas_id,
                wk.tahun_ajaran_id,
                wk.mulai_tgl,
                wk.akhir_tgl,
                wk.deleted_at,
                wk.deleted_by,
                wk.created_at,
                wk.updated_at,
                g.id AS guru_id_check,
                u.nama_lengkap AS guru_nama,
                u.email AS guru_email,
                gr.nip AS guru_nip,
                k.nama_kelas,
                k.tingkat,
                k.jurusan,
                ta.tahun AS tahun_ajaran,
                ta.semester,
                ta.is_active AS tahun_aktif
            FROM wali_kelas wk
            JOIN guru g ON wk.guru_id = g.id
            JOIN users u ON g.user_id = u.id
            JOIN guru gr ON g.id = gr.id
            JOIN kelas k ON wk.kelas_id = k.id
            JOIN tahun_ajaran ta ON wk.tahun_ajaran_id = ta.id
            $where
            ORDER BY ta.tahun DESC, k.nama_kelas ASC, u.nama_lengkap ASC
        ";
        return $this->rawQuery($sql, $params);
    }

    /**
     * Get single homeroom record by ID
     *
     * @param int $id Wali kelas ID
     *
     * @return array|false
     */
    public function findById(int $id): array|false
    {
        $sql = '
            SELECT 
                wk.*,
                u.nama_lengkap AS guru_nama,
                u.email AS guru_email,
                k.nama_kelas,
                k.tingkat,
                ta.tahun AS tahun_ajaran
            FROM wali_kelas wk
            JOIN guru g ON wk.guru_id = g.id
            JOIN users u ON g.user_id = u.id
            JOIN kelas k ON wk.kelas_id = k.id
            JOIN tahun_ajaran ta ON wk.tahun_ajaran_id = ta.id
            WHERE wk.id = :id AND wk.deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $result ?: false;
    }

    /**
     * Check if a teacher is homeroom teacher for specific class and year
     *
     * @param int $guruId Teacher ID
     * @param int $kelasId Class ID
     * @param int $tahunAjaranId Academic year ID
     *
     * @return bool
     */
    public function isWaliKelas(int $guruId, int $kelasId, int $tahunAjaranId): bool
    {
        $sql = '
            SELECT COUNT(*) as count FROM wali_kelas
            WHERE guru_id = :guru_id 
            AND kelas_id = :kelas_id 
            AND tahun_ajaran_id = :tahun_ajaran_id
            AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':guru_id' => $guruId,
            ':kelas_id' => $kelasId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetch(\PDO::FETCH_ASSOC)['count'] > 0;
    }

    /**
     * Get homeroom class for a specific teacher in given year
     * Returns null if teacher is not homeroom in that year
     *
     * @param int $guruId Teacher ID
     * @param int $tahunAjaranId Academic year ID
     *
     * @return array|false
     */
    public function getWaliKelasForGuru(int $guruId, int $tahunAjaranId): array|false
    {
        $sql = '
            SELECT 
                wk.*,
                k.nama_kelas,
                k.tingkat,
                k.jurusan,
                k.kapasitas,
                ta.tahun AS tahun_ajaran
            FROM wali_kelas wk
            JOIN kelas k ON wk.kelas_id = k.id
            JOIN tahun_ajaran ta ON wk.tahun_ajaran_id = ta.id
            WHERE wk.guru_id = :guru_id 
            AND wk.tahun_ajaran_id = :tahun_ajaran_id
            AND wk.deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':guru_id' => $guruId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Check if teacher is already homeroom in another class for same year
     * Used for STRICT validation: 1 guru = 1 wali per tahun
     *
     * @param int $guruId Teacher ID
     * @param int $tahunAjaranId Academic year ID
     * @param int $excludeId Optional: exclude this record ID (for updates)
     *
     * @return array|false Returns conflicting record if exists, false otherwise
     */
    public function checkGuruTahunConflict(
        int $guruId,
        int $tahunAjaranId,
        int $excludeId = 0,
    ): array|false {
        $sql = '
            SELECT 
                wk.id,
                wk.kelas_id,
                k.nama_kelas
            FROM wali_kelas wk
            JOIN kelas k ON wk.kelas_id = k.id
            WHERE wk.guru_id = :guru_id 
            AND wk.tahun_ajaran_id = :tahun_ajaran_id
            AND wk.deleted_at IS NULL
        ';
        $params = [
            ':guru_id' => $guruId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ];
        if ($excludeId > 0) {
            $sql .= ' AND wk.id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Check if a class already has an active homeroom teacher in a specific year.
     * Active means not soft deleted and not ended (`akhir_tgl` is still NULL).
     *
     * @param int $kelasId Class ID
     * @param int $tahunAjaranId Academic year ID
     * @param int $excludeId Optional record ID to exclude
     *
     * @return array|false Returns conflicting active record if exists, false otherwise
     */
    public function checkKelasTahunConflict(
        int $kelasId,
        int $tahunAjaranId,
        int $excludeId = 0,
    ): array|false {
        $sql = '
            SELECT
                wk.id,
                wk.guru_id,
                u.nama_lengkap AS guru_nama,
                k.nama_kelas
            FROM wali_kelas wk
            JOIN guru g ON wk.guru_id = g.id
            JOIN users u ON g.user_id = u.id
            JOIN kelas k ON wk.kelas_id = k.id
            WHERE wk.kelas_id = :kelas_id
            AND wk.tahun_ajaran_id = :tahun_ajaran_id
            AND wk.deleted_at IS NULL
            AND wk.akhir_tgl IS NULL
        ';
        $params = [
            ':kelas_id' => $kelasId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ];
        if ($excludeId > 0) {
            $sql .= ' AND wk.id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get active assigned class IDs grouped by academic year.
     *
     * @return array<int, array<int>> Map: tahun_ajaran_id => [kelas_id, ...]
     */
    public function getAssignedClassIdsByTahunAjaran(): array
    {
        $sql = '
            SELECT tahun_ajaran_id, kelas_id
            FROM wali_kelas
            WHERE deleted_at IS NULL
            AND akhir_tgl IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $result = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $tahunAjaranId = (int) $row['tahun_ajaran_id'];
            $kelasId = (int) $row['kelas_id'];
            if (!isset($result[$tahunAjaranId])) {
                $result[$tahunAjaranId] = [];
            }

            $result[$tahunAjaranId][] = $kelasId;
        }

        return $result;
    }

    /**
     * Create new homeroom teacher record
     * Override parent to add STRICT constraint validation (1 guru = 1 wali per tahun)
     *
     * @param array $data [guru_id, kelas_id, tahun_ajaran_id, mulai_tgl]
     *
     * @return int Last inserted ID. Returns 0 if conflict with STRICT constraint.
     */
    public function create(array $data): int
    {
        // Validation: check STRICT constraint (1 guru = 1 wali per tahun)
        $conflict = $this->checkGuruTahunConflict($data['guru_id'], $data['tahun_ajaran_id']);
        if ($conflict) {
            return 0;
            // Return 0 instead of false to match parent signature
        }

        $kelasConflict = $this->checkKelasTahunConflict(
            $data['kelas_id'],
            $data['tahun_ajaran_id'],
        );
        if ($kelasConflict) {
            return 0;
        }

        $sql = '
            INSERT INTO wali_kelas (guru_id, kelas_id, tahun_ajaran_id, mulai_tgl)
            VALUES (:guru_id, :kelas_id, :tahun_ajaran_id, :mulai_tgl)
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':guru_id' => (int) $data['guru_id'],
            ':kelas_id' => (int) $data['kelas_id'],
            ':tahun_ajaran_id' => (int) $data['tahun_ajaran_id'],
            ':mulai_tgl' => $data['mulai_tgl'] ?? date('Y-m-d'),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update homeroom teacher (change teacher for same class)
     * Override parent to support changing guru after initial assignment
     * Logic: mark old as ended, create new record
     *
     * @param int $id Current wali_kelas ID to update
     * @param array $data Update data. If contains 'guru_id', will mark old as ended and create new.
     * Otherwise will do standard update (used by parent class contract).
     *
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        // If data is empty, nothing to update
        if (empty($data)) {
            return false;
        }

        // Get existing record
        $existing = $this->findById($id);
        if (!$existing) {
            return false;
        }

        // If guru_id is in data, this is a "change teacher" operation
        if (!empty($data['guru_id'])) {
            $guruIdBaru = (int) $data['guru_id'];
            // Check new teacher doesn't conflict (1 guru = 1 wali per tahun)
            $conflict = $this->checkGuruTahunConflict(
                $guruIdBaru,
                $existing['tahun_ajaran_id'],
                $id,
            );
            if ($conflict) {
                return false;
            }

            // Mark old as ended
            $sqlMarkOld = '
                UPDATE wali_kelas 
                SET akhir_tgl = CURDATE()
                WHERE id = :id
            ';
            $stmtMarkOld = $this->pdo->prepare($sqlMarkOld);
            $stmtMarkOld->execute([':id' => $id]);
            // Create new record
            return (bool) $this->create([
                'guru_id' => $guruIdBaru,
                'kelas_id' => $existing['kelas_id'],
                'tahun_ajaran_id' => $existing['tahun_ajaran_id'],
                'mulai_tgl' => date('Y-m-d'),
            ]);
        }

        // Standard update for other fields
        $set = [];
        $params = [':id' => $id];
        foreach ($data as $column => $value) {
            $set[] = "$column = :$column";
            $params[":$column"] = $value;
        }

        $sql = 'UPDATE wali_kelas SET ' . implode(', ', $set) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Soft delete: mark as deleted
     * Override parent to ensure soft delete (parent already handles getting user_id from session)
     *
     * @param int $id Wali kelas ID
     *
     * @return bool True if successful
     */
    public function delete(int $id): bool
    {
        // Parent class already handles soft delete with user_id from session
        // No need to override, but we keep it for documentation
        return parent::delete($id);
    }

    /**
     * Restore soft-deleted record
     *
     * @param int $id Wali kelas ID
     *
     * @return bool
     */
    public function restore(int $id): bool
    {
        $sql = '
            UPDATE wali_kelas 
            SET deleted_at = NULL, deleted_by = NULL
            WHERE id = :id AND deleted_at IS NOT NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Get all homeroom teachers in active academic year
     * Convenience method for dashboard
     *
     * @return array
     */
    public function getAllActive(): array
    {
        $sql = '
            SELECT 
                wk.*,
                u.nama_lengkap AS guru_nama,
                k.nama_kelas,
                ta.tahun AS tahun_ajaran
            FROM wali_kelas wk
            JOIN guru g ON wk.guru_id = g.id
            JOIN users u ON g.user_id = u.id
            JOIN kelas k ON wk.kelas_id = k.id
            JOIN tahun_ajaran ta ON wk.tahun_ajaran_id = ta.id
            WHERE wk.deleted_at IS NULL AND ta.is_active = 1
            ORDER BY k.nama_kelas ASC
        ';
        return $this->rawQuery($sql);
    }

    /**
     * Count students in homeroom class
     *
     * @param int $kelasId Class ID
     * @param int $tahunAjaranId Academic year ID
     *
     * @return int
     */
    public function countStudentsInClass(int $kelasId, int $tahunAjaranId): int
    {
        $sql = '
            SELECT COUNT(DISTINCT sk.siswa_id) as total
            FROM siswa_kelas sk
            JOIN siswa s ON sk.siswa_id = s.id
            WHERE sk.kelas_id = :kelas_id 
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND s.deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':kelas_id' => $kelasId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return (int) $stmt->fetch(\PDO::FETCH_ASSOC)['total'];
    }
}
