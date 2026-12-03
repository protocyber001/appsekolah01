<?php

/**
 * PeminjamanModel
 * Model untuk mengelola peminjaman inventaris
 *
 * Routes:
 *   GET  /peminjaman                    → index (list semua peminjaman)
 *   GET  /peminjaman/tambah             → create (form tambah)
 *   POST /peminjaman/tambah             → store (simpan)
 *   GET  /peminjaman/{id}               → show (detail + riwayat)
 *   GET  /peminjaman/{id}/edit          → edit (form edit)
 *   POST /peminjaman/{id}/edit          → update (simpan perubahan)
 *   POST /peminjaman/{id}/kembali       → returnitem (update status kembali)
 *
 *   API:
 *   GET  /api/peminjaman                → apiIndex (list + filter)
 *   POST /api/peminjaman/{id}/kembali   → apiReturn (mark as returned)
 */
class PeminjamanModel extends Model
{
    protected string $table = 'peminjaman';

    /**
     * Status enum values
     */
    public const STATUS = [
        'dipinjam' => '📌 Sedang Dipinjam',
        'dikembalikan' => '✅ Sudah Dikembalikan',
        'hilang' => '❌ Hilang',
        'ditahan' => '⏸️ Ditahan',
    ];

    /**
     * Get filtered peminjaman dengan pagination
     *
     * @param string $search - Cari by peminjam_nama, keperluan
     * @param string $status - Filter by status
     * @param int $page
     * @param int $perPage
     *
     * @return array ['data' => [...], 'total' => int]
     */
    public function getFiltered(
        string $search = '',
        string $status = '',
        int $page = 1,
        int $perPage = 15
    ): array {
        $where  = ['p.deleted_at IS NULL'];
        $params = [];

        if (!empty($search)) {
            $where[]           = '(p.peminjam_nama LIKE :search OR p.keperluan LIKE :search)';
            $params[':search'] = "%{$search}%";
        }

        if (!empty($status)) {
            $where[]          = 'p.status = :status';
            $params[':status'] = $status;
        }

        $whereClause = implode(' AND ', $where);
        $offset      = ($page - 1) * $perPage;

        // Total count
        $countSql  = "SELECT COUNT(*) FROM {$this->table} p WHERE {$whereClause}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Data dengan user info
        $dataSql = "
            SELECT p.*,
                   u.nama_lengkap AS created_by_nama
            FROM {$this->table} p
            LEFT JOIN users u ON p.created_by = u.id
            WHERE {$whereClause}
            ORDER BY p.tanggal_pinjam DESC
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
        ";
        $stmt = $this->pdo->prepare($dataSql);
        $stmt->execute($params);

        return [
            'data'  => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    /**
     * Get detail peminjaman by ID + detail items + riwayat
     */
    public function getDetail(int $id): ?array
    {
        $sql = "
            SELECT p.*,
                   u.nama_lengkap AS created_by_nama
            FROM {$this->table} p
            LEFT JOIN users u ON p.created_by = u.id
            WHERE p.id = :id AND p.deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get items yang dipinjam untuk peminjaman tertentu
     */
    public function getDetailItems(int $peminjamanId): array
    {
        $sql = "
            SELECT pd.*,
                   i.kode_barang,
                   i.nama_barang,
                   i.kategori,
                   i.kondisi
            FROM peminjaman_detail pd
            JOIN inventaris i ON pd.inventaris_id = i.id
            WHERE pd.peminjaman_id = :peminjaman_id
            ORDER BY pd.id
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':peminjaman_id' => $peminjamanId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create peminjaman baru
     */
    public function createPeminjaman(array $data): int
    {
        $sql = "
            INSERT INTO {$this->table} (
                peminjam_id,
                peminjam_nama,
                peminjam_keterangan,
                tanggal_pinjam,
                tanggal_kembali_direncanakan,
                status,
                keperluan,
                created_by,
                created_at
            ) VALUES (
                :peminjam_id,
                :peminjam_nama,
                :peminjam_keterangan,
                :tanggal_pinjam,
                :tanggal_kembali_direncanakan,
                :status,
                :keperluan,
                :created_by,
                NOW()
            )
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':peminjam_id'                  => $data['peminjam_id'],
            ':peminjam_nama'                => $data['peminjam_nama'] ?? '',
            ':peminjam_keterangan'          => $data['peminjam_keterangan'] ?? null,
            ':tanggal_pinjam'               => $data['tanggal_pinjam'],
            ':tanggal_kembali_direncanakan' => $data['tanggal_kembali_direncanakan'] ?? null,
            ':status'                       => $data['status'] ?? 'dipinjam',
            ':keperluan'                    => $data['keperluan'] ?? null,
            ':created_by'                   => $data['created_by'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Add detail item ke peminjaman
     */
    public function addDetailItem(int $peminjamanId, array $item): bool
    {
        $sql = "
            INSERT INTO peminjaman_detail (
                peminjaman_id,
                inventaris_id,
                kondisi_saat_pinjam,
                created_at
            ) VALUES (
                :peminjaman_id,
                :inventaris_id,
                :kondisi_saat_pinjam,
                NOW()
            )
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':peminjaman_id'      => $peminjamanId,
            ':inventaris_id'      => $item['inventaris_id'],
            ':kondisi_saat_pinjam' => $item['kondisi_saat_pinjam'] ?? 'baik',
        ]);
    }

    /**
     * Update peminjaman
     */
    public function updatePeminjaman(int $id, array $data): bool
    {
        $updates = [
            'peminjam_id = :peminjam_id',
            'peminjam_type = :peminjam_type',
            'peminjam_nama = :peminjam_nama',
            'peminjam_keterangan = :peminjam_keterangan',
            'tanggal_kembali_direncanakan = :tanggal_kembali_direncanakan',
            'keperluan = :keperluan',
            'updated_by = :updated_by',
            'updated_at = NOW()',
        ];

        $sql = "UPDATE {$this->table} SET " . implode(', ', $updates) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':id'                           => $id,
            ':peminjam_id'                  => $data['peminjam_id'],
            ':peminjam_type'                => $data['peminjam_type'] ?? 'siswa',
            ':peminjam_nama'                => $data['peminjam_nama'] ?? '',
            ':peminjam_keterangan'          => $data['peminjam_keterangan'] ?? null,
            ':tanggal_kembali_direncanakan' => $data['tanggal_kembali_direncanakan'] ?? null,
            ':keperluan'                    => $data['keperluan'] ?? null,
            ':updated_by'                   => $data['updated_by'] ?? null,
        ]);
    }

    /**
     * Mark peminjaman as returned + update detail items
     */
    public function markAsReturned(int $id, array $data): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET status = 'dikembalikan',
                tanggal_kembali_aktual = NOW(),
                catatan_pengembalian = :catatan,
                updated_by = :updated_by,
                updated_at = NOW()
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id'       => $id,
            ':catatan'  => $data['catatan_pengembalian'] ?? null,
            ':updated_by' => $data['updated_by'] ?? null,
        ]);
    }

    /**
     * Update kondisi detail item saat dikembalikan
     */
    public function updateDetailCondition(int $detailId, array $data): bool
    {
        $sql = "
            UPDATE peminjaman_detail
            SET kondisi_saat_kembali = :kondisi,
                catatan_kondisi = :catatan,
                biaya_ganti = :biaya,
                updated_at = NOW()
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id'      => $detailId,
            ':kondisi' => $data['kondisi_saat_kembali'] ?? 'baik',
            ':catatan' => $data['catatan_kondisi'] ?? null,
            ':biaya'   => $data['biaya_ganti'] ?? 0,
        ]);
    }

    /**
     * Soft delete peminjaman
     */
    public function softDelete(int $id, int $userId): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET deleted_at = NOW(),
                deleted_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id, ':user_id' => $userId]);
    }

    /**
     * Get statistics for dashboard
     */
    public function getStatistics(): array
    {
        $stats = [];

        // Total peminjaman
        $result = $this->pdo->query(
            "SELECT COUNT(*) as cnt FROM {$this->table} WHERE deleted_at IS NULL"
        );
        $stats['total'] = (int)$result->fetchColumn();

        // Masih dipinjam
        $result = $this->pdo->query('SELECT COUNT(*) as cnt FROM ' . $this->table . 'WHERE status '
            . '= \'dipinjam\' AND deleted_at IS NULL');
        $stats['dipinjam'] = (int)$result->fetchColumn();

        // Dikembalikan
        $result = $this->pdo->query('SELECT COUNT(*) as cnt FROM ' . $this->table . 'WHERE status '
            . '= \'dikembalikan\' AND deleted_at IS NULL');
        $stats['dikembalikan'] = (int)$result->fetchColumn();

        // Hilang
        $result = $this->pdo->query('SELECT COUNT(*) as cnt FROM ' . $this->table . 'WHERE status '
            . '= \'hilang\' AND deleted_at IS NULL');
        $stats['hilang'] = (int)$result->fetchColumn();

        return $stats;
    }
}
