<?php

/**
 * PemeliharaanModel — Model untuk tabel pemeliharaan
 *
 * Semua operasi database terkait pemeliharaan & perbaikan aset ada di sini.
 * Semua query menggunakan Prepared Statement.
 */
class PemeliharaanModel extends Model
{
    protected string $table = 'pemeliharaan';
    protected string $pk    = 'id';

    // ──────────────────────────────────────────────
    // CONSTANTS
    // ──────────────────────────────────────────────

    public const TIPE_PEMELIHARAAN = [
        'perawatan'   => 'Perawatan Rutin',
        'perbaikan'   => 'Perbaikan',
        'servis'      => 'Servis',
    ];

    public const STATUS = [
        'terjadwal'         => 'Terjadwal',
        'sedang_dikerjakan' => 'Sedang Dikerjakan',
        'selesai'           => 'Selesai',
        'batal'             => 'Batal',
    ];

    // ──────────────────────────────────────────────
    // READ
    // ──────────────────────────────────────────────

    /**
     * Ambil semua pemeliharaan dengan filter & paginasi
     */
    public function getFiltered(
        string $search = '',
        string $status = '',
        string $tipe = '',
        int $inventarisId = 0,
        int $page = 1,
        int $perPage = 15
    ): array {
        $where  = ['p.deleted_at IS NULL'];
        $params = [];

        if (!empty($search)) {
            $where[]           = '(i.nama_barang LIKE :search OR p.teknisi LIKE :search)';
            $params[':search'] = "%{$search}%";
        }

        if (!empty($status)) {
            $where[]          = 'p.status = :status';
            $params[':status'] = $status;
        }

        if (!empty($tipe)) {
            $where[]        = 'p.tipe_pemeliharaan = :tipe';
            $params[':tipe'] = $tipe;
        }

        if ($inventarisId > 0) {
            $where[]              = 'p.inventaris_id = :inventaris_id';
            $params[':inventaris_id'] = $inventarisId;
        }

        $whereClause = implode(' AND ', $where);

        // Total count
        $totalSql = 'SELECT COUNT(*) as cnt FROM ' . $this->table . 'p JOIN inventaris i ON '
            . 'p.inventaris_id = i.id WHERE ' . $whereClause;
        $totalStmt = $this->pdo->prepare($totalSql);
        $totalStmt->execute($params);
        $total = (int)$totalStmt->fetch(PDO::FETCH_ASSOC)['cnt'];

        // Data
        $offset = ($page - 1) * $perPage;
        $sql = "
            SELECT 
                p.*,
                i.kode_barang,
                i.nama_barang,
                i.kategori,
                u.nama_lengkap AS created_by_name
            FROM {$this->table} p
            JOIN inventaris i ON p.inventaris_id = i.id
            LEFT JOIN users u ON p.created_by = u.id
            WHERE {$whereClause}
            ORDER BY p.tanggal_mulai DESC
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'data'  => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    /**
     * Ambil detail pemeliharaan by ID
     */
    public function getDetail(int $id): ?array
    {
        $sql = "
            SELECT 
                p.*,
                i.kode_barang,
                i.nama_barang,
                i.kategori,
                i.kondisi,
                i.status as inventaris_status,
                u.nama_lengkap AS created_by_name
            FROM {$this->table} p
            JOIN inventaris i ON p.inventaris_id = i.id
            LEFT JOIN users u ON p.created_by = u.id
            WHERE p.id = :id AND p.deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Ambil riwayat status pemeliharaan
     */
    public function getRiwayat(int $pemeliharaanId): array
    {
        $sql = "
            SELECT 
                pr.*,
                u.nama_lengkap AS user_name
            FROM pemeliharaan_riwayat pr
            LEFT JOIN users u ON pr.user_id = u.id
            WHERE pr.pemeliharaan_id = :id
            ORDER BY pr.created_at DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $pemeliharaanId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil statistik pemeliharaan
     */
    public function getStatistik(): array
    {
        $sql = "
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'terjadwal' THEN 1 ELSE 0 END) as terjadwal,
                SUM(CASE WHEN status = 'sedang_dikerjakan' THEN 1 ELSE 0 END) as sedang_dikerjakan,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                SUM(CASE WHEN status = 'batal' THEN 1 ELSE 0 END) as batal,
                SUM(CASE WHEN biaya > 0 THEN biaya ELSE 0 END) as total_biaya
            FROM {$this->table}
            WHERE deleted_at IS NULL
        ";

        $stmt = $this->pdo->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Cek ada pemeliharaan di tipe yang sama untuk inventaris ini
     */
    public function isOngoingMaintenance(int $inventarisId): bool
    {
        $sql = "
            SELECT COUNT(*) as cnt
            FROM {$this->table}
            WHERE inventaris_id = :id
                AND status IN ('terjadwal', 'sedang_dikerjakan')
                AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $inventarisId]);

        return (bool)($stmt->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0);
    }

    // ──────────────────────────────────────────────
    // CREATE
    // ──────────────────────────────────────────────

    /**
     * Buat record pemeliharaan baru
     */
    public function createPemeliharaan(array $data): int
    {
        $data['tipe_pemeliharaan'] = $data['tipe_pemeliharaan'] ?? 'perawatan';
        $data['status'] = $data['status'] ?? 'terjadwal';
        $data['created_at'] = date('Y-m-d H:i:s');

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = "
            INSERT INTO {$this->table} (" . implode(', ', $columns) . ")
            VALUES (" . implode(', ', $placeholders) . ")
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_values($data));

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Tambah riwayat status change
     */
    public function addRiwayat(
        int $pemeliharaanId,
        ?string $statusLama,
        string $statusBaru,
        int $userId,
        ?string $keterangan = null,
    ): void {
        $sql = "
            INSERT INTO pemeliharaan_riwayat (pemeliharaan_id, status_lama,
                status_baru, user_id, keterangan, created_at)
            VALUES (:id, :lama, :baru, :user, :ket, NOW())
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id'   => $pemeliharaanId,
            ':lama' => $statusLama,
            ':baru' => $statusBaru,
            ':user' => $userId,
            ':ket'  => $keterangan,
        ]);
    }

    // ──────────────────────────────────────────────
    // UPDATE
    // ──────────────────────────────────────────────

    /**
     * Update pemeliharaan
     */
    public function updatePemeliharaan(int $id, array $data): bool
    {
        $data['updated_at'] = date('Y-m-d H:i:s');

        $sets = [];
        $params = [':id' => $id];

        foreach ($data as $key => $value) {
            $sets[] = "{$key} = :{$key}";
            $params[":{$key}"] = $value;
        }

        $sql = "UPDATE {$this->table} SET "
            . implode(', ', $sets)
            . " WHERE id = :id AND deleted_at IS NULL";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Update status dengan auto-logging
     */
    public function updateStatus(
        int $id,
        string $statusBaru,
        int $userId,
        ?string $keterangan = null,
    ): bool {
        // Get old status
        $old = $this->getDetail($id);
        $statusLama = $old['status'] ?? null;

        // Update status
                $updated = $this->updatePemeliharaan(
                    $id,
                    ['status' => $statusBaru,
                    'updated_by' => $userId],
                );

        // Log riwayat
        if ($updated) {
            $this->addRiwayat($id, $statusLama, $statusBaru, $userId, $keterangan);
        }

        return $updated;
    }

    // ──────────────────────────────────────────────
    // DELETE (Soft Delete)
    // ──────────────────────────────────────────────

    /**
     * Soft delete pemeliharaan
     */
    public function softDelete(int $id, int $userId): bool
    {
        return $this->updatePemeliharaan($id, [
            'deleted_at' => date('Y-m-d H:i:s'),
            'deleted_by' => $userId,
        ]);
    }
}
