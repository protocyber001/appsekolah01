<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * PengumumanModel — Model untuk tabel pengumuman
 * ═══════════════════════════════════════════════════════════════════════════
 * Semua operasi database terkait pengumuman ada di sini.
 * Query menggunakan JOIN untuk relasi users (pembuat) dan kelas (target).
 * Semua method menggunakan Prepared Statement untuk keamanan.
 * Soft delete: DILARANG DELETE FROM — hapus pakai UPDATE deleted_at = NOW()
 * ═══════════════════════════════════════════════════════════════════════════
 */
class PengumumanModel extends Model
{
    protected string $table = 'pengumuman';
    protected string $pk = 'id';
    /**
     * Ambil semua pengumuman dengan opsional filter, pagination, dan JOIN
     * CATATAN: Method ini memiliki signature berbeda dari parent Model::getAll(),
     * sehingga dinamai getAllWithFilter() untuk menghindari conflict
     * Filter opsional yang didukung:
     * - status       : p.status = :status (draft|publish|archive)
     * - target_role  : p.target_role = :target_role
     * - kelas_id     : p.target_kelas_id = :kelas_id
     * - prioritas    : p.prioritas = :prioritas
     * - search       : p.judul LIKE :search (otomatis dibungkus %)
     *
     * @param array $filter Filter kondisi
     * @param int $limit Jumlah records per halaman
     * @param int $offset Offset untuk pagination
     *
     * @return array Array pengumuman dengan nama_pembuat dan nama_kelas
     */
    public function getAllWithFilter(array $filter = [], int $limit = 10, int $offset = 0): array
    {
        $where = [];
        $params = [];
        // Base table alias
        $sql = '
            SELECT 
                p.id,
                p.judul,
                p.isi,
                p.ringkasan,
                p.target_role,
                p.target_kelas_id,
                p.status,
                p.prioritas,
                p.tanggal_publish,
                p.tanggal_kadaluarsa,
                p.file_lampiran,
                p.file_audio,
                p.file_video,
                p.dibuat_oleh,
                p.created_at,
                p.updated_at,
                u.nama_lengkap AS nama_pembuat,
                k.nama_kelas,
                k.tingkat
            FROM pengumuman p
            INNER JOIN users u ON p.dibuat_oleh = u.id
            LEFT JOIN kelas k ON p.target_kelas_id = k.id
            WHERE p.deleted_at IS NULL
        ';
        // Filter: status
        if (!empty($filter['status'])) {
            $where[] = 'p.status = :status';
            $params[':status'] = $filter['status'];
        }

        // Filter: target_role
        if (!empty($filter['target_role'])) {
            $where[] = 'p.target_role = :target_role';
            $params[':target_role'] = $filter['target_role'];
        }

        // Filter: kelas_id (target_kelas_id)
        if (!empty($filter['kelas_id'])) {
            $where[] = 'p.target_kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        // Filter: prioritas
        if (!empty($filter['prioritas'])) {
            $where[] = 'p.prioritas = :prioritas';
            $params[':prioritas'] = (int) $filter['prioritas'];
        }

        // Filter: search di judul
        if (!empty($filter['search'])) {
            $where[] = 'p.judul LIKE :search';
            $params[':search'] = '%' . $filter['search'] . '%';
        }

        // Append WHERE conditions
        if (!empty($where)) {
            $sql .= ' AND ' . implode(' AND ', $where);
        }

        // ORDER BY
        $sql .= ' ORDER BY p.prioritas DESC, p.tanggal_publish DESC, p.created_at DESC';
        // Pagination
        $sql .= ' LIMIT :limit OFFSET :offset';
        $stmt = $this->pdo->prepare($sql);
        // Bind all parameters
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        // Bind pagination
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Hitung total pengumuman dengan filter yang sama seperti getAll
     *
     * @param array $filter Filter kondisi (sama dengan getAll)
     *
     * @return int Total count
     */
    public function countAll(array $filter = []): int
    {
        $where = [];
        $params = [];
        $sql = '
            SELECT COUNT(*) as total
            FROM pengumuman p
            INNER JOIN users u ON p.dibuat_oleh = u.id
            LEFT JOIN kelas k ON p.target_kelas_id = k.id
            WHERE p.deleted_at IS NULL
        ';
        // Filter: status
        if (!empty($filter['status'])) {
            $where[] = 'p.status = :status';
            $params[':status'] = $filter['status'];
        }

        // Filter: target_role
        if (!empty($filter['target_role'])) {
            $where[] = 'p.target_role = :target_role';
            $params[':target_role'] = $filter['target_role'];
        }

        // Filter: kelas_id
        if (!empty($filter['kelas_id'])) {
            $where[] = 'p.target_kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        // Filter: prioritas
        if (!empty($filter['prioritas'])) {
            $where[] = 'p.prioritas = :prioritas';
            $params[':prioritas'] = (int) $filter['prioritas'];
        }

        // Filter: search
        if (!empty($filter['search'])) {
            $where[] = 'p.judul LIKE :search';
            $params[':search'] = '%' . $filter['search'] . '%';
        }

        // Append WHERE conditions
        if (!empty($where)) {
            $sql .= ' AND ' . implode(' AND ', $where);
        }

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Cari pengumuman by ID dengan JOIN users dan kelas
     *
     * @param int $id ID pengumuman
     *
     * @return array|false Pengumuman detail atau false jika tidak ditemukan
     */
    public function findById(int $id): array|false
    {
        $sql = '
            SELECT 
                p.id,
                p.judul,
                p.isi,
                p.ringkasan,
                p.target_role,
                p.target_kelas_id,
                p.status,
                p.prioritas,
                p.tanggal_publish,
                p.tanggal_kadaluarsa,
                p.file_lampiran,
                p.file_audio,
                p.file_video,
                p.dibuat_oleh,
                p.created_at,
                p.updated_at,
                u.nama_lengkap AS nama_pembuat,
                k.nama_kelas,
                k.tingkat
            FROM pengumuman p
            INNER JOIN users u ON p.dibuat_oleh = u.id
            LEFT JOIN kelas k ON p.target_kelas_id = k.id
            WHERE p.id = :id
            AND p.deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: false;
    }

    /**
     * Ambil pengumuman yang dapat dilihat oleh user tertentu
     * Kriteria:
     * - Status HARUS 'publish'
     * - tanggal_publish <= hari ini ATAU tanggal_publish IS NULL
     * - tanggal_kadaluarsa IS NULL ATAU tanggal_kadaluarsa >= hari ini
     * - deleted_at IS NULL
     * - Untuk role admin: tampilkan semua
     * - Untuk role lainnya: target_role IN ('semua', :role)
     * - Jika kelas_id diberikan: tambah filter target_kelas_id
     *
     * @param string $role Role user (admin|guru|siswa|ortu)
     * @param int|null $kelasId Opsional filter kelas (untuk siswa/guru)
     *
     * @return array Pengumuman yang visible
     */
    public function getForUser(string $role, ?int $kelasId = null): array
    {
        $params = [];
        $sql = "
            SELECT 
                p.id,
                p.judul,
                p.isi,
                p.ringkasan,
                p.target_role,
                p.target_kelas_id,
                p.status,
                p.prioritas,
                p.tanggal_publish,
                p.tanggal_kadaluarsa,
                p.file_lampiran,
                p.file_audio,
                p.file_video,
                p.dibuat_oleh,
                p.created_at,
                u.nama_lengkap AS nama_pembuat,
                k.nama_kelas
            FROM pengumuman p
            INNER JOIN users u ON p.dibuat_oleh = u.id
            LEFT JOIN kelas k ON p.target_kelas_id = k.id
            WHERE p.status = 'publish'
            AND p.deleted_at IS NULL
            AND (p.tanggal_publish IS NULL OR p.tanggal_publish <= CURDATE())
            AND (p.tanggal_kadaluarsa IS NULL OR p.tanggal_kadaluarsa >= CURDATE())
        ";
        // Filter berdasarkan role
        if ($role === 'admin') {
            // Admin bisa lihat semua
        } else {
            // Non-admin: hanya yang target_role 'semua' atau sesuai role mereka
            $sql .= " AND p.target_role IN ('semua', :role)";
            $params[':role'] = $role;
        }

        // Filter kelas jika diberikan
        if ($kelasId !== null) {
            $sql .= ' AND (p.target_kelas_id IS NULL OR p.target_kelas_id = :kelas_id)';
            $params[':kelas_id'] = (int) $kelasId;
        }

        // ORDER BY
        $sql .= ' ORDER BY p.prioritas DESC, p.tanggal_publish DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Buat pengumuman baru
     * Field yang diharapkan di $data:
     * - judul, isi, ringkasan, target_role, target_kelas_id,
     * status, prioritas, tanggal_publish, tanggal_kadaluarsa,
     * file_lampiran, file_audio, file_video, dibuat_oleh
     *
     * @param array $data Data pengumuman
     *
     * @return int ID pengumuman baru (throws Exception jika gagal)
     */
    public function create(array $data): int
    {
        if (empty($data)) {
            throw new Exception('Data tidak boleh kosong untuk insert');
        }

        $columns = [];
        $placeholders = [];
        $params = [];
        // Build INSERT field dynamically
        foreach ($data as $column => $value) {
            $columns[] = $column;
            $placeholders[] = ":$column";
            $params[":$column"] = $value;
        }

        // Validasi field wajib
        $required = ['judul', 'dibuat_oleh'];
        foreach ($required as $field) {
            if (!in_array($field, $columns)) {
                throw new Exception("Field wajib '$field' tidak ada di data");
            }
        }

        $sql = '
            INSERT INTO pengumuman (' . implode(', ', $columns) . ')
            VALUES (' . implode(', ', $placeholders) . ')
        ';
        $stmt = $this->pdo->prepare($sql);
        if (!$stmt->execute($params)) {
            throw new Exception('Gagal menyimpan pengumuman ke database');
        }

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update pengumuman (only fields yang ada di $data)
     *
     * @param int $id ID pengumuman
     * @param array $data Data yang akan diupdate
     *
     * @return bool True jika berhasil
     */
    public function update(int $id, array $data): bool
    {
        if (empty($data)) {
            throw new Exception('Data tidak boleh kosong untuk update');
        }

        // Always set updated_at
        $data['updated_at'] = date('Y-m-d H:i:s');
        $set = [];
        $params = [];
        foreach ($data as $column => $value) {
            $set[] = "$column = :$column";
            $params[":$column"] = $value;
        }

        $params[':id'] = $id;
        $sql = '
            UPDATE pengumuman
            SET ' . implode(', ', $set) . '
            WHERE id = :id AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Soft delete — tandai pengumuman sebagai terhapus
     *
     * @param int $id ID pengumuman
     * @param int $userId ID user yang menghapus
     *
     * @return bool True jika berhasil
     */
    public function softDelete(int $id, int $userId): bool
    {
        $sql = '
            UPDATE pengumuman
            SET deleted_at = NOW(),
                deleted_by = :userId
            WHERE id = :id AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':userId' => $userId,
            ':id' => $id,
        ]);
    }

    /**
     * Ambil pengumuman yang sudah dihapus (direcycle bin)
     *
     * @return array Pengumuman yang sudah dihapus dengan info penghapus
     */
    public function getDeleted(): array
    {
        $sql = '
            SELECT 
                p.id,
                p.judul,
                p.isi,
                p.ringkasan,
                p.target_role,
                p.target_kelas_id,
                p.status,
                p.prioritas,
                p.tanggal_publish,
                p.tanggal_kadaluarsa,
                p.file_lampiran,
                p.file_audio,
                p.file_video,
                p.dibuat_oleh,
                p.created_at,
                p.updated_at,
                p.deleted_at,
                p.deleted_by,
                u.nama_lengkap AS nama_pembuat,
                u2.nama_lengkap AS nama_penghapus,
                k.nama_kelas
            FROM pengumuman p
            INNER JOIN users u ON p.dibuat_oleh = u.id
            LEFT JOIN users u2 ON p.deleted_by = u2.id
            LEFT JOIN kelas k ON p.target_kelas_id = k.id
            WHERE p.deleted_at IS NOT NULL
            ORDER BY p.deleted_at DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Restore pengumuman dari recycle bin
     *
     * @param int $id ID pengumuman
     *
     * @return bool True jika berhasil
     */
    public function restore(int $id): bool
    {
        $sql = '
            UPDATE pengumuman
            SET deleted_at = NULL,
                deleted_by = NULL
            WHERE id = :id AND deleted_at IS NOT NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Update status pengumuman
     *
     * @param int $id ID pengumuman
     * @param string $status Status baru (draft|publish|archive)
     *
     * @return bool True jika berhasil
     * @throws Exception Jika status tidak valid
     */
    public function updateStatus(int $id, string $status): bool
    {
        $validStatus = ['draft', 'publish', 'archive'];
        if (!in_array($status, $validStatus)) {
            throw new Exception('Status tidak valid. Harus: ' . implode('|', $validStatus));
        }

        $sql = '
            UPDATE pengumuman
            SET status = :status,
                updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':status' => $status,
            ':id' => $id,
        ]);
    }

    /**
     * Ambil pengumuman dengan status tertentu (untuk dashboard widget)
     *
     * @param string $status Status yang dicari (draft|publish|archive)
     *
     * @return array Pengumuman dengan status tersebut, tanpa pagination
     */
    public function getByStatus(string $status): array
    {
        $sql = '
            SELECT 
                p.id,
                p.judul,
                p.isi,
                p.ringkasan,
                p.target_role,
                p.target_kelas_id,
                p.status,
                p.prioritas,
                p.tanggal_publish,
                p.tanggal_kadaluarsa,
                p.file_lampiran,
                p.file_audio,
                p.file_video,
                p.dibuat_oleh,
                p.created_at,
                u.nama_lengkap AS nama_pembuat,
                k.nama_kelas
            FROM pengumuman p
            INNER JOIN users u ON p.dibuat_oleh = u.id
            LEFT JOIN kelas k ON p.target_kelas_id = k.id
            WHERE p.status = :status
            AND p.deleted_at IS NULL
            ORDER BY p.prioritas DESC, p.tanggal_publish DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':status' => $status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Hitung pengumuman per status (untuk dashboard stats)
     *
     * @return array Array dengan key status, value count contoh: ['draft' => 5, 'publish' => 12,
     * 'archive' => 3]
     */
    public function countByStatus(): array
    {
        $sql = '
            SELECT status, COUNT(*) as count
            FROM pengumuman
            WHERE deleted_at IS NULL
            GROUP BY status
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Initialize default counts
        $result = [
            'draft' => 0,
            'publish' => 0,
            'archive' => 0,
        ];
        // Fill in actual counts
        foreach ($rows as $row) {
            if (array_key_exists($row['status'], $result)) {
                $result[$row['status']] = (int) $row['count'];
            }
        }

        return $result;
    }
}
