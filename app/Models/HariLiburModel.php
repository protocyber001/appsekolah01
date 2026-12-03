<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * HariLiburModel — Kelola hari libur nasional, lokal, dan cuti sekolah
 * ═══════════════════════════════════════════════════════════════════════════
 */
class HariLiburModel extends Model
{
    protected string $table = 'hari_libur';
    protected bool $softDelete = true;
    /**
     * Ambil daftar hari libur per tahun ajaran
     *
     * @param int $tahunAjaranId
     * @param string $jenis Filter by jenis (null = semua)
     *
     * @return array
     */
    public function getByTahunAjaran(int $tahunAjaranId, ?string $jenis = null): array
    {
        $sql = '
            SELECT hl.*, u.nama_lengkap as creator_name
            FROM hari_libur hl
            LEFT JOIN users u ON hl.created_by = u.id
            WHERE hl.tahun_ajaran_id = :tahun_ajaran_id
            AND hl.deleted_at IS NULL
        ';
        if ($jenis) {
            $sql .= ' AND hl.jenis = :jenis';
        }

        $sql .= ' ORDER BY hl.tanggal ASC';
        $stmt = $this->pdo->prepare($sql);
        $bindings = [':tahun_ajaran_id' => $tahunAjaranId];
        if ($jenis) {
            $bindings[':jenis'] = $jenis;
        }

        $stmt->execute($bindings);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Cek apakah tanggal tertentu adalah hari libur
     *
     * @param int $tahunAjaranId
     * @param string $tanggal (format: YYYY-MM-DD)
     *
     * @return array|null Libur info atau null jika bukan libur
     */
    public function isLibur(int $tahunAjaranId, string $tanggal): ?array
    {
        $sql = '
            SELECT id, nama, jenis, keterangan
            FROM hari_libur
            WHERE tahun_ajaran_id = :tahun_ajaran_id
            AND tanggal = :tanggal
            AND deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal' => $tanggal,
        ]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Ambil hari libur dalam range tanggal
     *
     * @param int $tahunAjaranId
     * @param string $dateStart
     * @param string $dateEnd
     *
     * @return array
     */
    public function getByDateRange(int $tahunAjaranId, string $dateStart, string $dateEnd): array
    {
        $sql = '
            SELECT id, nama, tanggal, jenis, keterangan
            FROM hari_libur
            WHERE tahun_ajaran_id = :tahun_ajaran_id
            AND tanggal >= :date_start
            AND tanggal <= :date_end
            AND deleted_at IS NULL
            ORDER BY tanggal ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':date_start' => $dateStart,
            ':date_end' => $dateEnd,
        ]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Create hari libur
     *
     * @param array $data { 'tahun_ajaran_id': 1, 'nama': 'Hari Raya Idul Fitri', 'tanggal':
     * '2026-04-10', 'jenis': 'nasional', 'keterangan': '...' }
     * @param int $userId
     *
     * @return int ID
     */
    public function createLibur(array $data, int $userId): int
    {
        $sql = '
            INSERT INTO hari_libur
            (tahun_ajaran_id, nama, tanggal, jenis, keterangan, created_by)
            VALUES
            (:tahun_ajaran_id, :nama, :tanggal, :jenis, :keterangan, :created_by)
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $data['tahun_ajaran_id'],
            ':nama' => $data['nama'],
            ':tanggal' => $data['tanggal'],
            ':jenis' => $data['jenis'] ?? 'nasional',
            ':keterangan' => $data['keterangan'] ?? null,
            ':created_by' => $userId,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update hari libur
     *
     * @param int $id
     * @param array $data
     *
     * @return bool
     */
    public function updateLibur(int $id, array $data): bool
    {
        $updates = [];
        $bindings = [':id' => $id];
        $fields = ['nama', 'tanggal', 'jenis', 'keterangan'];
        foreach ($fields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = :$field";
                $bindings[":$field"] = $data[$field];
            }
        }

        if (empty($updates)) {
            return true;
        }

        $updates[] = 'updated_at = NOW()';
        $sql = 'UPDATE hari_libur SET '
            . implode(', ', $updates)
            . ' WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($bindings);
    }

    /**
     * Delete hari libur (soft delete)
     *
     * @param int $id
     * @param int $userId
     *
     * @return bool
     */
    public function deleteLibur(int $id, int $userId): bool
    {
        $sql = '
            UPDATE hari_libur
            SET deleted_at = NOW(), deleted_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id, ':user_id' => $userId]);
    }

    /**
     * Bulk create libur (untuk import libur nasional, dll)
     *
     * @param array $liburList [{nama, tanggal, jenis}, ...]
     * @param int $tahunAjaranId
     * @param int $userId
     *
     * @return int Jumlah berhasil dibuat
     */
    public function bulkCreate(array $liburList, int $tahunAjaranId, int $userId): int
    {
        $count = 0;
        foreach ($liburList as $libur) {
            try {
                // Check if already exists
                $existing = $this->isLibur($tahunAjaranId, $libur['tanggal']);
                if (!$existing) {
                    $this->createLibur([
                        'tahun_ajaran_id' => $tahunAjaranId,
                        'nama' => $libur['nama'],
                        'tanggal' => $libur['tanggal'],
                        'jenis' => $libur['jenis'] ?? 'nasional',
                        'keterangan' => $libur['keterangan'] ?? null,
                    ], $userId);
                    $count++;
                }
            } catch (\Exception $e) {
                // Skip if duplicate or error
                continue;
            }
        }
        return $count;
    }
}
