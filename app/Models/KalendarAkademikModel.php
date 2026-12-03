<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * KalendarAkademikModel — Kelola kalender akademik, libur, dan kegiatan sekolah
 * ═══════════════════════════════════════════════════════════════════════════
 */
class KalendarAkademikModel extends Model
{
    protected string $table = 'kalender_akademik';
    protected bool $softDelete = true;
    /**
     * Ambil semua event kalender per tahun ajaran
     *
     * @param int $tahunAjaranId
     * @param string $tipe Filter by tipe (null = semua)
     *
     * @return array
     */
    public function getByTahunAjaran(int $tahunAjaranId, ?string $tipe = null): array
    {
        $sql = '
            SELECT ka.*, u.nama_lengkap as creator_name
            FROM kalender_akademik ka
            LEFT JOIN users u ON ka.created_by = u.id
            WHERE ka.tahun_ajaran_id = :tahun_ajaran_id
            AND ka.deleted_at IS NULL
        ';
        if ($tipe) {
            $sql .= ' AND ka.tipe = :tipe';
        }

        $sql .= ' ORDER BY ka.tanggal_mulai ASC';
        $stmt = $this->pdo->prepare($sql);
        $bindings = [':tahun_ajaran_id' => $tahunAjaranId];
        if ($tipe) {
            $bindings[':tipe'] = $tipe;
        }

        $stmt->execute($bindings);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil event antara 2 tanggal (untuk calendar view)
     *
     * @param int $tahunAjaranId
     * @param string $dateStart (format: YYYY-MM-DD)
     * @param string $dateEnd
     *
     * @return array
     */
    public function getEventsByDateRange(
        int $tahunAjaranId,
        string $dateStart,
        string $dateEnd,
    ): array {
        $sql = "
            SELECT 
                'kalender' as event_type,
                id, judul as title, deskripsi as description,
                tanggal_mulai as start_date, tanggal_selesai as end_date,
                tipe, warna as color
            FROM kalender_akademik
            WHERE tahun_ajaran_id = ?
            AND deleted_at IS NULL
            AND (
                (tanggal_mulai >= ? AND tanggal_mulai <= ?)
                OR (tanggal_selesai >= ? AND tanggal_selesai <= ?)
                OR (tanggal_mulai <= ? AND tanggal_selesai >= ?)
            )
            
            UNION ALL
            
            SELECT 
                'hari_libur' as event_type,
                id, nama as title, keterangan as description,
                tanggal as start_date, tanggal as end_date,
                jenis as tipe, '#dc3545' as color
            FROM hari_libur
            WHERE tahun_ajaran_id = ?
            AND deleted_at IS NULL
            AND tanggal >= ? AND tanggal <= ?
            
            ORDER BY start_date ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $tahunAjaranId,
            $dateStart,
            $dateEnd,
            $dateStart,
            $dateEnd,
            $dateStart,
            $dateEnd,
            $tahunAjaranId,
            $dateStart,
            $dateEnd,
        ]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Create event kalender
     *
     * @param array $data { 'tahun_ajaran_id': 1, 'judul': 'Ujian Akhir Semester', 'tanggal_mulai':
     * '2026-05-01', 'tanggal_selesai': '2026-05-15', 'tipe': 'ujian', 'deskripsi': '...', 'warna':
     * '#ffc107' }
     * @param int $userId
     *
     * @return int Event ID
     */
    public function createEvent(array $data, int $userId): int
    {
        $sql = '
            INSERT INTO kalender_akademik 
            (tahun_ajaran_id, judul, deskripsi, tanggal_mulai, tanggal_selesai,
                tipe, warna, created_by)
            VALUES
            (:tahun_ajaran_id, :judul, :deskripsi, :tanggal_mulai,
                :tanggal_selesai, :tipe, :warna, :created_by)
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $data['tahun_ajaran_id'],
            ':judul' => $data['judul'],
            ':deskripsi' => $data['deskripsi'] ?? null,
            ':tanggal_mulai' => $data['tanggal_mulai'],
            ':tanggal_selesai' => $data['tanggal_selesai'],
            ':tipe' => $data['tipe'] ?? 'kegiatan',
            ':warna' => $data['warna'] ?? '#007bff',
            ':created_by' => $userId,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update event kalender
     *
     * @param int $id
     * @param array $data
     *
     * @return bool
     */
    public function updateEvent(int $id, array $data): bool
    {
        $updates = [];
        $bindings = [':id' => $id];
        $fields = ['judul', 'deskripsi', 'tanggal_mulai', 'tanggal_selesai', 'tipe', 'warna'];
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
        $sql = 'UPDATE kalender_akademik SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($bindings);
    }

    /**
     * Delete event (soft delete)
     *
     * @param int $id
     * @param int $userId
     *
     * @return bool
     */
    public function deleteEvent(int $id, int $userId): bool
    {
        $sql = '
            UPDATE kalender_akademik
            SET deleted_at = NOW(), deleted_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id, ':user_id' => $userId]);
    }

    /**
     * Restore event (dari soft delete)
     *
     * @param int $id
     *
     * @return bool
     */
    public function restoreEvent(int $id): bool
    {
        $sql = '
            UPDATE kalender_akademik
            SET deleted_at = NULL, deleted_by = NULL
            WHERE id = :id
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}
