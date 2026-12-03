<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * GuruModel — Model untuk tabel guru
 * ═══════════════════════════════════════════════════════════════════════════
 * Semua operasi database terkait guru ada di sini.
 * Query menggunakan JOIN untuk relasi users dan mapel.
 * Semua method menggunakan Prepared Statement untuk keamanan.
 * ═══════════════════════════════════════════════════════════════════════════
*/

class GuruModel extends Model
{
    protected string $table = 'guru';
    protected string $pk = 'id';
    protected bool $softDelete = true;
/**
 * Ambil semua guru (untuk dropdown/selection)
 *
 * @return array
 */
    public function getAllGuru(): array
    {
        $sql = "
            SELECT 
                g.id,
                u.nama_lengkap,
                g.gelar_depan,
                g.gelar_belakang,
                CONCAT(
                    COALESCE(g.gelar_depan, ''), ' ',
                    u.nama_lengkap, ' ',
                    COALESCE(g.gelar_belakang, '')
                ) AS nama_lengkap_gelar
            FROM guru g
            INNER JOIN users u ON u.id = g.user_id
            WHERE g.deleted_at IS NULL AND u.deleted_at IS NULL
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil semua guru dengan data user dan mapel yang diampu
     *
     * @return array
     */
    public function getAllWithMapel(): array
    {
        $sql = "
            SELECT 
                g.id,
                g.nip,
                g.gelar_depan,
                g.gelar_belakang,
                g.jenis_kelamin,
                g.tempat_lahir,
                g.tanggal_lahir,
                g.no_hp,
                g.alamat,
                g.foto,
                g.created_at,
                u.id AS user_id,
                u.email,
                u.nama_lengkap AS nama,
                u.is_active,
                GROUP_CONCAT(m.nama ORDER BY m.nama SEPARATOR ', ') AS mapel_diampu,
                GROUP_CONCAT(DISTINCT k.nama_kelas ORDER BY k.nama_kelas
                    SEPARATOR ', ') AS wali_kelas_diampu
            FROM guru g
            INNER JOIN users u ON u.id = g.user_id
            LEFT JOIN guru_mapel gm ON gm.guru_id = g.id
            LEFT JOIN mapel m ON m.id = gm.mapel_id AND m.deleted_at IS NULL
            LEFT JOIN wali_kelas wk ON wk.guru_id = g.id 
                AND wk.deleted_at IS NULL
                AND wk.tahun_ajaran_id = (
                    SELECT id FROM tahun_ajaran 
                    WHERE is_active = 1 LIMIT 1
                )
            LEFT JOIN kelas k ON k.id = wk.kelas_id AND k.deleted_at IS NULL
            WHERE g.deleted_at IS NULL AND u.deleted_at IS NULL
            GROUP BY g.id, g.nip, g.gelar_depan, g.gelar_belakang, g.jenis_kelamin, 
                     g.tempat_lahir, g.tanggal_lahir, g.no_hp, g.alamat, g.foto, 
                     g.created_at, u.id, u.email, u.nama_lengkap, u.is_active
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Override paginate() untuk include JOIN dengan users dan mapel
     *
     * @param int $page Current page (1-based)
     * @param int $perPage Records per page
     * @param array $conditions Tidak digunakan (untuk kompatibilitas parent class)
     * @param string $orderBy Tidak digunakan (untuk kompatibilitas parent class)
     *
     * @return array ['data' => [], 'total' => n, 'page' => n, 'per_page' => n]
     */
    public function paginate(
        int $page = 1,
        int $perPage = 20,
        array $conditions = [],
        string $orderBy = 'id DESC',
    ): array {
        // Pastikan page minimal 1
        $page = max(1, $page);
// Count total guru (tidak dihapus)
        $sqlCount = "
            SELECT COUNT(DISTINCT g.id) as total
            FROM guru g
            INNER JOIN users u ON u.id = g.user_id
            WHERE g.deleted_at IS NULL AND u.deleted_at IS NULL
        ";
        $stmtCount = $this->pdo->prepare($sqlCount);
        $stmtCount->execute();
        $total = (int) $stmtCount->fetch()['total'];
// Build query dengan JOIN dan pagination
        $sql = "
            SELECT 
                g.id,
                g.nip,
                g.gelar_depan,
                g.gelar_belakang,
                g.jenis_kelamin,
                g.tempat_lahir,
                g.tanggal_lahir,
                g.no_hp,
                g.alamat,
                g.foto,
                g.created_at,
                u.id AS user_id,
                u.email,
                u.nama_lengkap AS nama,
                u.is_active,
                GROUP_CONCAT(m.nama ORDER BY m.nama SEPARATOR ', ') AS mapel_diampu,
                GROUP_CONCAT(DISTINCT k.nama_kelas ORDER BY k.nama_kelas
                    SEPARATOR ', ') AS wali_kelas_diampu
            FROM guru g
            INNER JOIN users u ON u.id = g.user_id
            LEFT JOIN guru_mapel gm ON gm.guru_id = g.id
            LEFT JOIN mapel m ON m.id = gm.mapel_id AND m.deleted_at IS NULL
            LEFT JOIN wali_kelas wk ON wk.guru_id = g.id 
                AND wk.deleted_at IS NULL
                AND wk.tahun_ajaran_id = (
                    SELECT id FROM tahun_ajaran 
                    WHERE is_active = 1 LIMIT 1
                )
            LEFT JOIN kelas k ON k.id = wk.kelas_id AND k.deleted_at IS NULL
            WHERE g.deleted_at IS NULL AND u.deleted_at IS NULL
            GROUP BY g.id, g.nip, g.gelar_depan, g.gelar_belakang, g.jenis_kelamin, 
                     g.tempat_lahir, g.tanggal_lahir, g.no_hp, g.alamat, g.foto, 
                     g.created_at, u.id, u.email, u.nama_lengkap, u.is_active
            ORDER BY u.nama_lengkap ASC
            LIMIT :limit OFFSET :offset
        ";
        $offset = ($page - 1) * $perPage;
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetchAll();
        return [
            'data'      => $data,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => (int) ceil($total / $perPage)
        ];
    }

    /**
     * Ambil detail guru by ID dengan semua relasi
     *
     * @param int $id ID guru
     *
     * @return array|false
     */
    /**
     * Ambil data guru berdasarkan user_id
     *
     * @param int $userId ID dari tabel users
     *
     * @return array|false Data guru atau false jika tidak ditemukan
     */
    public function getByUserId(int $userId): array|false
    {
        $sql = "
            SELECT g.*, u.nama_lengkap, u.email, u.is_active
            FROM guru g
            JOIN users u ON g.user_id = u.id
            WHERE g.user_id = :user_id
            AND g.deleted_at IS NULL
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch() ?: false;
    }

    public function findByIdWithDetail(int $id): array|false
    {
        $sql = "
            SELECT 
                g.*,
                u.email,
                u.nama_lengkap,
                u.is_active
            FROM guru g
            INNER JOIN users u ON u.id = g.user_id
            WHERE g.id = :id
            AND g.deleted_at IS NULL AND u.deleted_at IS NULL
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        if (!$result) {
            return false;
        }

        // Ambil mapel yang diampu (hanya aktif untuk backward compatibility)
        $sqlMapel = "
            SELECT m.id, m.nama, m.kode
            FROM guru_mapel gm
            INNER JOIN mapel m ON m.id = gm.mapel_id
            WHERE gm.guru_id = :guru_id AND m.deleted_at IS NULL
            ORDER BY m.nama ASC
        ";
        $stmtMapel = $this->pdo->prepare($sqlMapel);
        $stmtMapel->execute([':guru_id' => $id]);
        $result['mapel'] = $stmtMapel->fetchAll();
        return $result;
    }

    /**
     * Ambil SEMUA mapel yang pernah diampu guru (aktif + di gudang)
     *
     * @param int $guruId
     *
     * @return array
     */
    public function getMapelByGuru(int $guruId): array
    {
        $sql = "
            SELECT 
                m.id,
                m.kode,
                m.nama,
                m.deleted_at,
                CASE 
                    WHEN m.deleted_at IS NULL THEN 'aktif'
                    ELSE 'gudang'
                END AS status_mapel
            FROM guru_mapel gm
            INNER JOIN mapel m ON gm.mapel_id = m.id
            WHERE gm.guru_id = :guru_id
            ORDER BY m.deleted_at IS NULL DESC, m.nama ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':guru_id' => $guruId]);
        return $stmt->fetchAll();
    }

    /**
     * Cari guru berdasarkan NIP
     *
     * @param string $nip
     *
     * @return array|false
     */
    public function findByNip(string $nip): array|false
    {
        $sql = "SELECT * FROM guru WHERE nip = :nip AND deleted_at IS NULL LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':nip' => $nip]);
        return $stmt->fetch() ?: false;
    }

    /**
     * Cek apakah email sudah terdaftar di tabel users
     *
     * @param string $email Email yang akan dicek
     * @param int|null $excludeUserId Kecualikan user_id tertentu (untuk update)
     *
     * @return bool
     */
    public function isEmailExists(string $email, ?int $excludeUserId = null): bool
    {
        if ($excludeUserId !== null) {
            $sql = 'SELECT id FROM users WHERE email = :email AND id != :user_id AND '
                . 'deleted_at IS NULL LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':email' => $email, ':user_id' => $excludeUserId]);
        } else {
            $sql = "SELECT id FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':email' => $email]);
        }
        return $stmt->fetch() !== false;
    }

    /**
     * Buat guru baru (INSERT ke users, guru, dan guru_mapel dalam transaksi)
     *
     * @param array $userData Data user (email, password, nama_lengkap)
     * @param array $guruData Data guru (nip, jenis_kelamin, dll)
     * @param array $mapelIds Array ID mapel yang diampu
     *
     * @return int ID guru yang baru dibuat
     * @throws Exception Jika gagal
     */
    public function createGuru(array $userData, array $guruData, array $mapelIds): int
    {
        $this->pdo->beginTransaction();
        try {
        // 1. Insert ke tabel users
            $sqlUser = "
                INSERT INTO users (email, password, nama_lengkap, role, is_active, created_at)
                VALUES (:email, :password, :nama_lengkap, 'guru', 1, NOW())
            ";
            $stmtUser = $this->pdo->prepare($sqlUser);
            $stmtUser->execute([
                ':email'        => $userData['email'],
                ':password'     => $userData['password'],
                ':nama_lengkap' => $userData['nama_lengkap']
            ]);
            $userId = (int) $this->pdo->lastInsertId();
        // 2. Insert ke tabel guru
                    $sqlGuru = "
                INSERT INTO guru (
                    user_id, nip, gelar_depan, gelar_belakang, jenis_kelamin, 
                    tempat_lahir, tanggal_lahir, no_hp, alamat, foto, created_at
                ) VALUES (
                    :user_id, :nip, :gelar_depan, :gelar_belakang, :jenis_kelamin, 
                    :tempat_lahir, :tanggal_lahir, :no_hp, :alamat, :foto, NOW()
                )
            ";
            $stmtGuru = $this->pdo->prepare($sqlGuru);
            $stmtGuru->execute([
                        ':user_id'        => $userId,
                        ':nip'            => $guruData['nip'],
                        ':gelar_depan'    => $guruData['gelar_depan'] ?? null,
                        ':gelar_belakang' => $guruData['gelar_belakang'] ?? null,
                        ':jenis_kelamin'  => $guruData['jenis_kelamin'],
                        ':tempat_lahir'   => $guruData['tempat_lahir'] ?? null,
                        ':tanggal_lahir'  => $guruData['tanggal_lahir'] ?? null,
                        ':no_hp'          => $guruData['no_hp'] ?? null,
                        ':alamat'         => $guruData['alamat'] ?? null,
                        ':foto'           => $guruData['foto'] ?? null
            ]);
            $guruId = (int) $this->pdo->lastInsertId();
        // 3. Insert relasi guru_mapel
            if (!empty($mapelIds)) {
                $sqlMapel = 'INSERT INTO guru_mapel (guru_id, mapel_id, created_at) VALUES '
                    . '(:guru_id, :mapel_id, NOW())';
                $stmtMapel = $this->pdo->prepare($sqlMapel);
                foreach ($mapelIds as $mapelId) {
                        $stmtMapel->execute([
                                        ':guru_id'  => $guruId,
                                        ':mapel_id' => (int) $mapelId
                            ]);
                }
            }

                    $this->pdo->commit();
            return $guruId;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update data guru, user, dan mapel
     *
     * @param int $id ID guru
     * @param array $userData Data tabel users
     * @param array $guruData Data tabel guru
     * @param array $mapelIds Array ID mapel yang diampu
     *
     * @return bool
     * @throws Exception Jika gagal
     */
    public function updateGuru(int $id, array $userData, array $guruData, array $mapelIds): bool
    {
        $this->pdo->beginTransaction();
        try {
        // Ambil user_id dari guru
            $stmtGet = $this->pdo->prepare(
                "SELECT user_id FROM guru WHERE id = :id AND deleted_at IS NULL"
            );
            $stmtGet->execute([':id' => $id]);
            $guru = $stmtGet->fetch();
            if (!$guru) {
                throw new Exception("Guru dengan ID {$id} tidak ditemukan.");
            }

            // 1. Update tabel users
            $sqlUser = "
                UPDATE users 
                SET nama_lengkap = :nama_lengkap,
                    email = :email,
                    updated_at = NOW()
                WHERE id = :user_id
            ";
            $stmtUser = $this->pdo->prepare($sqlUser);
            $stmtUser->execute([
                ':nama_lengkap' => $userData['nama_lengkap'],
                ':email'        => $userData['email'],
                ':user_id'      => $guru['user_id']
            ]);
        // Update password hanya jika diisi
            if (!empty($userData['password'])) {
                $sqlPass = "UPDATE users SET password = :password WHERE id = :user_id";
                $stmtPass = $this->pdo->prepare($sqlPass);
                $stmtPass->execute([
                    ':password' => $userData['password'],
                    ':user_id'  => $guru['user_id']
                ]);
            }

                    // 2. Update tabel guru
                    $sqlGuru = "
                UPDATE guru SET
                    nip = :nip,
                    gelar_depan = :gelar_depan,
                    gelar_belakang = :gelar_belakang,
                    jenis_kelamin = :jenis_kelamin,
                    tempat_lahir = :tempat_lahir,
                    tanggal_lahir = :tanggal_lahir,
                    no_hp = :no_hp,
                    alamat = :alamat,
                    alamat_location_code = :alamat_location_code,
                    provinsi_lahir_code = :provinsi_lahir_code,
                    kabupaten_lahir_code = :kabupaten_lahir_code,
                    kecamatan_lahir_code = :kecamatan_lahir_code,
                    desa_lahir_code = :desa_lahir_code,
                    provinsi_alamat_code = :provinsi_alamat_code,
                    kabupaten_alamat_code = :kabupaten_alamat_code,
                    kecamatan_alamat_code = :kecamatan_alamat_code,
                    desa_alamat_code = :desa_alamat_code,
                    updated_at = NOW()
                WHERE id = :id
            ";
        // Tambahkan update foto jika ada
            if (isset($guruData['foto'])) {
                $sqlGuru = str_replace(
                    'updated_at = NOW()',
                    'foto = :foto, updated_at = NOW()',
                    $sqlGuru,
                );
            }

                    $paramsGuru = [
                        ':nip'            => $guruData['nip'],
                        ':gelar_depan'    => $guruData['gelar_depan'] ?? null,
                        ':gelar_belakang' => $guruData['gelar_belakang'] ?? null,
                        ':jenis_kelamin'  => $guruData['jenis_kelamin'],
                        ':tempat_lahir'   => $guruData['tempat_lahir'] ?? null,
                        ':tanggal_lahir'  => $guruData['tanggal_lahir'] ?? null,
                        ':no_hp'          => $guruData['no_hp'] ?? null,
                        ':alamat'         => $guruData['alamat'] ?? null,
                        ':alamat_location_code' => $guruData['alamat_location_code'] ?? null,
                        ':provinsi_lahir_code'   => $guruData['provinsi_lahir_code'] ?? null,
                        ':kabupaten_lahir_code'  => $guruData['kabupaten_lahir_code'] ?? null,
                        ':kecamatan_lahir_code'  => $guruData['kecamatan_lahir_code'] ?? null,
                        ':desa_lahir_code'       => $guruData['desa_lahir_code'] ?? null,
                        ':provinsi_alamat_code'  => $guruData['provinsi_alamat_code'] ?? null,
                        ':kabupaten_alamat_code' => $guruData['kabupaten_alamat_code'] ?? null,
                        ':kecamatan_alamat_code' => $guruData['kecamatan_alamat_code'] ?? null,
                        ':desa_alamat_code'      => $guruData['desa_alamat_code'] ?? null,
                        ':id'             => $id
                    ];
                    if (isset($guruData['foto'])) {
                        $paramsGuru[':foto'] = $guruData['foto'];
                    }

                    $stmtGuru = $this->pdo->prepare($sqlGuru);
                    $stmtGuru->execute($paramsGuru);
        // 3. Update relasi guru_mapel - HANYA jika ada mapel_ids yang dikirim
        // Jika mapel_ids kosong (tidak dikirim), pertahankan relasi yang sudah ada
                    if (!empty($mapelIds)) {
                        // Hard delete relasi lama (ini boleh karena tabel relasi, bukan data utama)
                        $stmtDelMapel = $this->pdo->prepare(
                            "DELETE FROM guru_mapel WHERE guru_id = :guru_id"
                        );
                        $stmtDelMapel->execute([':guru_id' => $id]);

                        // Insert relasi baru
                        $sqlMapel = 'INSERT INTO guru_mapel (guru_id, mapel_id, created_at) '
                            . 'VALUES (:guru_id, :mapel_id, NOW())';
                        $stmtMapel = $this->pdo->prepare($sqlMapel);
                        foreach ($mapelIds as $mapelId) {
                            $stmtMapel->execute([
                                ':guru_id'  => $id,
                                ':mapel_id' => (int) $mapelId
                            ]);
                        }
                    }
        // Jika mapelIds kosong/tidak dikirim, relasi mapel tetap tidak berubah

                    $this->pdo->commit();
                    return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Soft Delete guru beserta user account-nya
     *
     * @param int $id ID guru
     *
     * @return bool
     * @throws Exception Jika gagal
     */
    public function deleteGuru(int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
        // Ambil user_id dari guru
            $stmt = $this->pdo->prepare(
                "SELECT user_id FROM guru WHERE id = :id AND deleted_at IS NULL"
            );
            $stmt->execute([':id' => $id]);
            $guru = $stmt->fetch();
            if (!$guru) {
                $this->pdo->rollBack();
                return false;
            }

            // Ambil user_id dari session untuk deleted_by
            $userId = $_SESSION['user']['id'] ?? 0;
        // Soft delete guru
            $stmtGuru = $this->pdo->prepare("
                UPDATE guru 
                SET deleted_at = NOW(), deleted_by = :user_id 
                WHERE id = :id AND deleted_at IS NULL
            ");
            $stmtGuru->execute([':id' => $id, ':user_id' => $userId]);
        // Soft delete user
                    $stmtUser = $this->pdo->prepare("
                UPDATE users 
                SET deleted_at = NOW(), deleted_by = :user_id 
                WHERE id = :target_user_id AND deleted_at IS NULL
            ");
            $stmtUser->execute([':target_user_id' => $guru['user_id'], ':user_id' => $userId]);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Restore guru yang sudah di-soft delete
     *
     * @param int $id ID guru
     *
     * @return bool
     * @throws Exception Jika gagal
     */
    public function restoreGuru(int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
        // Ambil user_id dari guru
            $stmt = $this->pdo->prepare(
                "SELECT user_id FROM guru WHERE id = :id AND deleted_at IS NOT NULL"
            );
            $stmt->execute([':id' => $id]);
            $guru = $stmt->fetch();
            if (!$guru) {
                $this->pdo->rollBack();
                return false;
            }

            // Restore guru
            $stmtGuru = $this->pdo->prepare("
                UPDATE guru 
                SET deleted_at = NULL, deleted_by = NULL 
                WHERE id = :id AND deleted_at IS NOT NULL
            ");
            $stmtGuru->execute([':id' => $id]);
        // Restore user
                    $stmtUser = $this->pdo->prepare("
                UPDATE users 
                SET deleted_at = NULL, deleted_by = NULL 
                WHERE id = :user_id AND deleted_at IS NOT NULL
            ");
            $stmtUser->execute([':user_id' => $guru['user_id']]);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Ambil semua guru yang sudah dihapus (untuk Gudang)
     *
     * @return array
     */
    public function getTrashedGuru(): array
    {
        $sql = "
            SELECT 
                g.id,
                g.nip,
                g.gelar_depan,
                g.gelar_belakang,
                g.jenis_kelamin,
                g.foto,
                g.deleted_at,
                u.id AS user_id,
                u.email,
                u.nama_lengkap AS nama
            FROM guru g
            INNER JOIN users u ON u.id = g.user_id
            WHERE g.deleted_at IS NOT NULL
            ORDER BY g.deleted_at DESC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Cari guru berdasarkan keyword (nama atau NIP)
     *
     * @param string $keyword
     *
     * @return array
     */
    public function search(string $keyword): array
    {
        $sql = "
            SELECT 
                g.id,
                g.nip,
                g.gelar_depan,
                g.gelar_belakang,
                g.jenis_kelamin,
                g.no_hp,
                g.foto,
                u.id AS user_id,
                u.email,
                u.nama_lengkap AS nama,
                u.is_active,
                GROUP_CONCAT(m.nama ORDER BY m.nama SEPARATOR ', ') AS mapel_diampu,
                GROUP_CONCAT(DISTINCT k.nama_kelas ORDER BY k.nama_kelas
                    SEPARATOR ', ') AS wali_kelas_diampu
            FROM guru g
            INNER JOIN users u ON u.id = g.user_id
            LEFT JOIN guru_mapel gm ON gm.guru_id = g.id
            LEFT JOIN mapel m ON m.id = gm.mapel_id AND m.deleted_at IS NULL
            LEFT JOIN wali_kelas wk ON wk.guru_id = g.id 
                AND wk.deleted_at IS NULL
                AND wk.tahun_ajaran_id = (
                    SELECT id FROM tahun_ajaran 
                    WHERE is_active = 1 LIMIT 1
                )
            LEFT JOIN kelas k ON k.id = wk.kelas_id AND k.deleted_at IS NULL
            WHERE (u.nama_lengkap LIKE :keyword1 OR g.nip LIKE :keyword2)
            AND g.deleted_at IS NULL AND u.deleted_at IS NULL
            GROUP BY g.id, g.nip, g.gelar_depan, g.gelar_belakang, g.jenis_kelamin, 
                     g.no_hp, g.foto, u.id, u.email, u.nama_lengkap, u.is_active
            ORDER BY u.nama_lengkap ASC
        ";
        $keywordParam = '%' . $keyword . '%';
        $params = [
            ':keyword1' => $keywordParam,
            ':keyword2' => $keywordParam
        ];
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Ambil guru yang mengampu mapel tertentu
     *
     * @param int $mapelId
     *
     * @return array
     */
    public function getByMapel(int $mapelId): array
    {
        $sql = "
            SELECT 
                g.id,
                g.nip,
                u.nama_lengkap AS nama,
                u.email
            FROM guru g
            INNER JOIN users u ON u.id = g.user_id
            INNER JOIN guru_mapel gm ON gm.guru_id = g.id
            WHERE gm.mapel_id = :mapel_id
            AND g.deleted_at IS NULL AND u.deleted_at IS NULL
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':mapel_id' => $mapelId]);
        return $stmt->fetchAll();
    }

    /**
     * Hitung total guru (tidak dihapus)
     *
     * @return int
     */
    public function countAktifGuru(): int
    {
        $sql = "SELECT COUNT(*) as total FROM guru WHERE deleted_at IS NULL";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Cek apakah guru mengampu mapel tertentu
     *
     * @param int $userId
     * @param int $mapelId
     *
     * @return bool
     */
    public function isGuruMengampuMapel(int $userId, int $mapelId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) AS count
            FROM guru_mapel gm
            JOIN guru g ON gm.guru_id = g.id
            WHERE g.user_id = :user_id
            AND gm.mapel_id = :mapel_id
            AND g.deleted_at IS NULL
        ");
        $stmt->execute([':user_id' => $userId, ':mapel_id' => $mapelId]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return ($result['count'] ?? 0) > 0;
    }

    /**
     * Ambil mapel yang diampu guru berdasarkan user_id
     *
     * @param int $userId
     *
     * @return array
     */
    public function getMapelByGuruUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT DISTINCT m.*
            FROM mapel m
            JOIN guru_mapel gm ON m.id = gm.mapel_id
            JOIN guru g ON gm.guru_id = g.id
            WHERE g.user_id = :user_id
            AND m.deleted_at IS NULL
            AND m.is_active = 1
            AND g.deleted_at IS NULL
            ORDER BY m.nama ASC
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Update data guru berdasarkan user_id
     *
     * @param int $userId ID dari tabel users
     * @param array $data Data yang akan diupdate (e.g., ['no_hp' => '...', 'alamat' => '...'])
     *
     * @return bool True jika berhasil, false jika gagal
     */
    public function updateByUserId(int $userId, array $data): bool
    {
        if (empty($data)) {
            return false;
        }

        $setClauses = [];
        $params = [':user_id' => $userId];
        foreach ($data as $key => $value) {
        // Whitelist kolom yang boleh diupdate
            if (
                in_array(
                    $key,
                    ['nip',
                    'gelar_depan',
                    'gelar_belakang',
                    'jenis_kelamin',
                    'tempat_lahir',
                    'tanggal_lahir',
                    'no_hp',
                    'alamat',
                    'foto'],
                )
            ) {
                $setClauses[] = "{$key} = :{$key}";
                $params[":{$key}"] = $value;
            }
        }

        if (empty($setClauses)) {
            return false;
// Tidak ada field valid untuk diupdate
        }

        $sql = "UPDATE guru SET "
            . implode(', ', $setClauses)
            . ", updated_at = NOW() WHERE user_id = :user_id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
}
