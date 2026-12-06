<?php

// VERSION: 2.1 - Fix PDO parameter binding issue (2026-03-25 09:50)
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * UserModel — Model untuk tabel users
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani semua query terkait users.
 * ═══════════════════════════════════════════════════════════════════════════
 */
class UserModel extends Model
{
    protected string $table = 'users';
    protected bool $softDelete = true;
    /**
     * Ambil user dengan detail kelas jika siswa
     *
     * @param int $id User ID
     *
     * @return array|false User data dengan kelas_id, atau false jika tidak ditemukan
     */
    /**
     * Cari user staff berdasarkan token kartu QR (kolom users.qr_token).
     * Dipakai login via scan kartu QR staff — selalu lanjut ke
     * verifikasi PIN faktor kedua.
     *
     * @param string $qrToken Token yang tercetak di kartu QR staff
     *
     * @return array|false ['user_id','email','nama_lengkap','role','is_active',
     *                     'qr_pin_hash'] atau false
     */
    public function findByQrToken(string $qrToken): array|false
    {
        $stmt = $this->pdo->prepare(
            'SELECT id AS user_id, email, nama_lengkap, role, is_active,'
            . ' qr_pin_hash'
            . ' FROM users'
            . ' WHERE qr_token = :token AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([':token' => $qrToken]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? $row : false;
    }

    /**
     * Set token kartu QR staff (null = regenerasi otomatis).
     * Token acak 32 karakter alfanumerik, unik.
     */
    public function setQrToken(int $id, ?string $token = null): string
    {
        if ($token === null) {
            $token = bin2hex(random_bytes(16));
        }

        $stmt = $this->pdo->prepare(
            'UPDATE users SET qr_token = :token, updated_at = NOW()'
            . ' WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':token' => $token, ':id' => $id]);

        return $token;
    }

    /**
     * Set / hapus hash PIN kartu QR staff (null = hapus PIN,
     * kartu QR otomatis nonaktif).
     */
    public function setQrPinHash(int $id, ?string $pinHash): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE users SET qr_pin_hash = :hash, updated_at = NOW()'
            . ' WHERE id = :id AND deleted_at IS NULL'
        );

        return $stmt->execute([':hash' => $pinHash, ':id' => $id]);
    }

    /**
     * Ambil hash PIN kartu QR staff untuk verifikasi challenge.
     *
     * @return string|false Hash PIN atau false jika tidak ada
     */
    public function getQrPinHash(int $userId): string|false
    {
        $stmt = $this->pdo->prepare(
            'SELECT qr_pin_hash FROM users'
            . ' WHERE id = :id AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $hash = $stmt->fetchColumn();

        return $hash !== false ? (string) $hash : false;
    }

    public function findById(int $id): array|false
    {
        $sql = 'SELECT u.*,
                       s.alamat AS alamat_siswa,
                       g.alamat AS alamat_guru,
                       COALESCE(s.id, 0) AS siswa_id,
                       COALESCE(sk.kelas_id, 0) AS kelas_id
                FROM users u
                LEFT JOIN siswa s ON u.id = s.user_id AND s.deleted_at IS NULL
                LEFT JOIN guru g ON u.id = g.user_id AND g.deleted_at IS NULL
                LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
                WHERE u.id = :id AND u.deleted_at IS NULL
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            // Prioritaskan alamat dari tabel role-specific
            $user['alamat_lengkap'] = $user['alamat_siswa']
                ?? $user['alamat_guru']
                ?? $user['alamat_lengkap']
                ?? null;
        }

        return $user;
    }

    /**
     * Find user by email
     *
     * @param string $email Email user
     *
     * @return array|false User data atau false
     */
    public function findByEmail(string $email): array|false
    {
        $sql = 'SELECT * FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil semua users dengan role tertentu
     *
     * @param string $role Role yang dicari
     *
     * @return array Array of users
     */
    public function findByRole(string $role): array
    {
        $sql = 'SELECT * FROM users 
                WHERE role = :role AND deleted_at IS NULL
                ORDER BY nama_lengkap ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':role' => $role]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Kandidat kepala sekolah: user aktif dengan role admin/guru.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getKandidatKepalaSekolah(): array
    {
        $sql = '
            SELECT id, nama_lengkap, role
            FROM users
            WHERE role IN (:role1, :role2)
            AND is_active = 1
            AND deleted_at IS NULL
            ORDER BY nama_lengkap ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':role1' => 'admin', ':role2' => 'guru']);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Kandidat pegawai struktur organisasi: user aktif role admin/guru,
     * lengkap dengan mata pelajaran yang diampu (untuk role guru).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getKandidatPegawai(): array
    {
        $sql = '
            SELECT u.id, u.nama_lengkap, u.role,
                GROUP_CONCAT(DISTINCT m.nama ORDER BY m.nama SEPARATOR ", ")
                AS mapel_diampu
            FROM users u
            LEFT JOIN guru g ON g.user_id = u.id AND g.deleted_at IS NULL
            LEFT JOIN guru_mapel gm ON gm.guru_id = g.id
            LEFT JOIN mapel m ON m.id = gm.mapel_id AND m.deleted_at IS NULL
            WHERE u.role IN (:role1, :role2)
            AND u.is_active = 1
            AND u.deleted_at IS NULL
            GROUP BY u.id, u.nama_lengkap, u.role
            ORDER BY u.nama_lengkap ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':role1' => 'admin', ':role2' => 'guru']);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil semua users (untuk admin) dengan filter + search + pagination
     *
     * @param string $search Kata kunci pencarian nama/email
     * @param string $role   Filter role ('admin','guru','siswa','ortu','') - kosong = semua
     * @param string $status Filter status ('aktif','nonaktif','') - kosong = semua
     * @param int    $page   Halaman (mulai dari 1)
     * @param int    $perPage Jumlah per halaman
     *
     * @return array ['data' => [], 'total' => int, 'page' => int, 'perPage' => int, 'totalPages' =>
     * int]
     */
    public function getAllWithFilter(
        string $search = '',
        string $role = '',
        string $status = '',
        int $page = 1,
        int $perPage = 20,
    ): array {
        $where = ['u.deleted_at IS NULL'];
        $filterParams = [];
        if (!empty($search)) {
            $where[] = '(u.nama_lengkap LIKE :search_name OR u.email LIKE '
                . ':search_email)';
            $filterParams[':search_name'] = '%' . $search . '%';
            $filterParams[':search_email'] = '%' . $search . '%';
        }
        if (!empty($role) && in_array($role, ['admin', 'guru', 'siswa', 'ortu'])) {
            $where[] = 'u.role = :role';
            $filterParams[':role'] = $role;
        }
        if ($status === 'aktif') {
            $where[] = 'u.is_active = 1';
        } elseif ($status === 'nonaktif') {
            $where[] = 'u.is_active = 0';
        }

        $whereClause = implode(' AND ', $where);
        // Total count — gunakan filterParams saja (tanpa limit/offset)
        $countSql = "SELECT COUNT(*) AS total FROM users u WHERE {$whereClause}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($filterParams);
        $total = (int) ($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
        // Data dengan pagination — tambah limit/offset ke params baru
        $offset = ($page - 1) * $perPage;
        $params = array_merge($filterParams, [
            ':limit' => $perPage,
            ':offset' => $offset,
        ]);
        $sql = "SELECT u.id, u.email, u.nama_lengkap, u.role, u.is_active,
                       u.nomor_telp, u.last_login, u.created_at,
                       u.updated_at
                FROM users u
                WHERE {$whereClause}
                ORDER BY u.nama_lengkap ASC
                LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        // bind INT params agar LIMIT/OFFSET benar
        foreach ($params as $key => $val) {
            if ($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, $val, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $val);
            }
        }
        $stmt->execute();
        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Ambil semua users (untuk admin) — alias lama, tanpa filter
     *
     * @param int $page    Halaman (untuk pagination)
     * @param int $perPage Jumlah per halaman
     *
     * @return array ['data' => [], 'total' => int]
     */
    public function getAllPaginated(int $page = 1, int $perPage = 20): array
    {
        return $this->getAllWithFilter('', '', '', $page, $perPage);
    }

    /**
     * Buat akun user baru (oleh admin)
     *
     * @param array $data ['email','password','nama_lengkap','role','is_active','nomor_telp']
     *
     * @return int Last inserted ID
     */
    public function createUser(array $data): int
    {
        $sql = 'INSERT INTO users
                    (email, password, nama_lengkap, role, is_active,
                        nomor_telp, created_at, updated_at)
                VALUES
                    (
                        :email,
                        :password,
                        :nama_lengkap,
                        :role,
                        :is_active,
                        :nomor_telp,
                        NOW(),
                        NOW()
                    )';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':email' => $data['email'],
            ':password' => $data['password'],
            ':nama_lengkap' => $data['nama_lengkap'],
            ':role' => $data['role'],
            ':is_active' => $data['is_active'] ?? 1,
            ':nomor_telp' => $data['nomor_telp'] ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update data user (oleh admin)
     * Tidak mengubah password — gunakan resetPassword() untuk itu.
     *
     * @param int   $id   User ID
     * @param array $data ['nama_lengkap','role','is_active','nomor_telp']
     *
     * @return bool
     */
    public function updateUser(int $id, array $data): bool
    {
        $sql = 'UPDATE users
                SET nama_lengkap = :nama_lengkap,
                    role         = :role,
                    is_active    = :is_active,
                    nomor_telp   = :nomor_telp,
                    updated_at   = NOW()
                WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':nama_lengkap' => $data['nama_lengkap'],
            ':role' => $data['role'],
            ':is_active' => $data['is_active'],
            ':nomor_telp' => $data['nomor_telp'] ?? null,
            ':id' => $id,
        ]);
    }

    /**
     * Soft delete user (oleh admin)
     *
     * @param int $id        User ID yang akan dihapus
     * @param int $deletedBy User ID yang melakukan penghapusan
     *
     * @return bool
     */
    public function softDelete(int $id, int $deletedBy): bool
    {
        $sql = 'UPDATE users
                SET deleted_at = NOW(),
                    deleted_by = :deleted_by
                WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id, ':deleted_by' => $deletedBy]);
    }

    /**
     * Toggle status aktif/nonaktif user
     *
     * @param int $id User ID
     *
     * @return bool
     */
    public function toggleStatus(int $id): bool
    {
        $sql = 'UPDATE users
                SET is_active  = IF(is_active = 1, 0, 1),
                    updated_at = NOW()
                WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Reset password user (oleh admin)
     *
     * @param int    $id             User ID
     * @param string $hashedPassword Password baru (sudah di-hash bcrypt)
     *
     * @return bool
     */
    public function resetPassword(int $id, string $hashedPassword): bool
    {
        $sql = 'UPDATE users
                SET password   = :password,
                    updated_at = NOW()
                WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':password' => $hashedPassword, ':id' => $id]);
    }

    /**
     * Cek apakah email sudah digunakan (untuk validasi unik)
     *
     * @param string   $email     Email yang dicek
     * @param int|null $excludeId User ID yang dikecualikan (untuk edit)
     *
     * @return bool
     */
    public function isEmailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId) {
            $sql = 'SELECT id FROM users WHERE email = :email AND id != :exclude AND '
                . 'deleted_at IS NULL LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':email' => $email, ':exclude' => $excludeId]);
        } else {
            $sql = 'SELECT id FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':email' => $email]);
        }

        return (bool) $stmt->fetch();
    }

    /**
     * Hitung jumlah user per role (untuk statistik di index)
     *
     * @return array ['admin' => int, 'guru' => int, 'siswa' => int, 'ortu' => int, 'total' => int]
     */
    public function countByRole(): array
    {
        $sql = 'SELECT role, COUNT(*) AS jumlah
                 FROM users
                 WHERE deleted_at IS NULL
                 GROUP BY role';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = ['admin' => 0, 'guru' => 0, 'siswa' => 0, 'ortu' => 0, 'total' => 0];
        foreach ($rows as $row) {
            $result[$row['role']] = (int) $row['jumlah'];
            $result['total'] += (int) $row['jumlah'];
        }

        return $result;
    }
}
