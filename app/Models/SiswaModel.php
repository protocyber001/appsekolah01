<?php

/**
 * SiswaModel - Model untuk tabel siswa
 *
 * Semua operasi database terkait siswa ada di sini.
 * Query menggunakan JOIN untuk relasi users dan kelas.
 * Semua method menggunakan Prepared Statement untuk keamanan.
 */
class SiswaModel extends Model
{
    protected string $table = 'siswa';
    protected string $pk = 'id';
    /**
     * Ambil semua siswa dengan data user dan kelas
     * Optionally filter by tahun_ajaran_id
     *
     * @param int $tahunAjaranId Optional tahun_ajaran_id to filter
     *
     * @return array
     */
    public function getAllWithKelas(int $tahunAjaranId = 0): array
    {
        $sql = '
            SELECT DISTINCT
                s.id,
                s.nisn,
                s.nis,
                s.jenis_kelamin,
                s.tempat_lahir,
                s.tanggal_lahir,
                s.agama,
                s.no_hp,
                s.nama_ayah,
                s.nama_ibu,
                s.pekerjaan_ayah,
                s.pekerjaan_ibu,
                s.no_hp_ortu,
                s.alamat,
                s.foto,
                s.tanggal_masuk,
                s.status,
                s.created_at,
                u.id AS user_id,
                u.email,
                u.nama_lengkap AS nama,
                u.is_active,
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                ta.tahun AS tahun_ajaran,
                ta.semester
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN tahun_ajaran ta ON sk.tahun_ajaran_id = ta.id
            WHERE s.deleted_at IS NULL AND u.deleted_at IS NULL
        ';

        // Add tahun_ajaran filter if specified
        if ($tahunAjaranId > 0) {
            $sql .= ' AND sk.tahun_ajaran_id = :tahun_ajaran_id';
        }

        $sql .= ' ORDER BY u.nama_lengkap ASC';
        $stmt = $this->pdo->prepare($sql);

        if ($tahunAjaranId > 0) {
            $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        } else {
            $stmt->execute();
        }

        return $stmt->fetchAll();
    }

    /**
     * Ambil detail siswa by ID dengan semua relasi
     *
     * @param int $id ID siswa
     *
     * @return array|false
     */
    public function findByIdWithDetail(int $id): array|false
    {
        $sql = '
            SELECT 
                s.*,
                u.email,
                u.nama_lengkap,
                u.is_active,
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                k.jurusan
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE s.id = :id
            AND s.deleted_at IS NULL AND u.deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: false;
    }

    /**
     * Cari siswa berdasarkan NISN
     *
     * @param string $nisn
     *
     * @return array|false
     */
    public function findByNisn(string $nisn): array|false
    {
        $sql = 'SELECT * FROM siswa WHERE nisn = :nisn LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':nisn' => $nisn]);
        return $stmt->fetch() ?: false;
    }

    /**
     * Cari siswa berdasarkan NIS
     *
     * @param string $nis
     *
     * @return array|false
     */
    public function findByNis(string $nis): array|false
    {
        $sql = 'SELECT * FROM siswa WHERE nis = :nis LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':nis' => $nis]);
        return $stmt->fetch() ?: false;
    }

    /**
     * Cari siswa berdasarkan nomor induk (NISN atau NIS) untuk absen manual
     * di portal scan (kasus kartu QR hilang).
     *
     * Konsisten dengan findByQrToken: join users untuk nama_lengkap,
     * filter soft-delete siswa & user, dan hanya siswa yang datanya valid.
     *
     * @param string $nomorInduk NISN atau NIS (hanya digit)
     *
     * @return array|false
     */
    public function findByNomorInduk(string $nomorInduk): array|false
    {
        $stmt = $this->pdo->prepare('
            SELECT
                s.id,
                s.nisn,
                s.nis,
                s.foto,
                s.status           AS status_siswa,
                u.nama_lengkap,
                u.id               AS user_id
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            WHERE (s.nisn = :nomor OR s.nis = :nomor)
              AND s.deleted_at IS NULL
              AND u.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([':nomor' => $nomorInduk]);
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
            $sql = 'SELECT id FROM users WHERE email = :email AND id != :user_id LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':email' => $email, ':user_id' => $excludeUserId]);
        } else {
            $sql = 'SELECT id FROM users WHERE email = :email LIMIT 1';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':email' => $email]);
        }
        return $stmt->fetch() !== false;
    }

    /**
     * Buat siswa baru (INSERT ke users dan siswa dalam transaksi)
     *
     * @param array $data Data lengkap siswa dan user
     *
     * @return int ID siswa yang baru dibuat
     * @throws Exception Jika gagal
     */
    public function createSiswa(array $data): int
    {
        $this->pdo->beginTransaction();
        try {
            // 1. Insert ke tabel users
            $sqlUser = "
                INSERT INTO users (email, password, nama_lengkap, role, is_active, created_at)
                VALUES (:email, :password, :nama_lengkap, 'siswa', 1, NOW())
            ";
            $stmtUser = $this->pdo->prepare($sqlUser);
            $stmtUser->execute([
                ':email' => $data['email'],
                ':password' => $data['password'], // sudah di-hash di controller
                ':nama_lengkap' => $data['nama_lengkap'],
            ]);
            $userId = (int) $this->pdo->lastInsertId();
            // 2. Insert ke tabel siswa
            $sqlSiswa = '
                INSERT INTO siswa (
                    user_id, nisn, nis, jenis_kelamin, tempat_lahir, tanggal_lahir,
                    agama, no_hp, nama_ayah, nama_ibu, pekerjaan_ayah, pekerjaan_ibu,
                    no_hp_ortu, alamat, foto, tanggal_masuk, status, created_at
                ) VALUES (
                    :user_id, :nisn, :nis, :jenis_kelamin, :tempat_lahir, :tanggal_lahir,
                    :agama, :no_hp, :nama_ayah, :nama_ibu, :pekerjaan_ayah, :pekerjaan_ibu,
                    :no_hp_ortu, :alamat, :foto, :tanggal_masuk, :status, NOW()
                )
            ';
            $stmtSiswa = $this->pdo->prepare($sqlSiswa);
            $stmtSiswa->execute([
                        ':user_id' => $userId,
                        ':nisn' => $data['nisn'],
                        ':nis' => $data['nis'],
                        ':jenis_kelamin' => $data['jenis_kelamin'],
                        ':tempat_lahir' => $data['tempat_lahir'] ?? null,
                        ':tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                        ':agama' => $data['agama'] ?? null,
                        ':no_hp' => $data['no_hp'] ?? null,
                        ':nama_ayah' => $data['nama_ayah'] ?? null,
                        ':nama_ibu' => $data['nama_ibu'] ?? null,
                        ':pekerjaan_ayah' => $data['pekerjaan_ayah'] ?? null,
                        ':pekerjaan_ibu' => $data['pekerjaan_ibu'] ?? null,
                        ':no_hp_ortu' => $data['no_hp_ortu'] ?? null,
                        ':alamat' => $data['alamat'] ?? null,
                        ':foto' => $data['foto'] ?? null,
                        ':tanggal_masuk' => $data['tanggal_masuk'] ?? date('Y-m-d'),
                        ':status' => $data['status'] ?? 'aktif',
            ]);
            $siswaId = (int) $this->pdo->lastInsertId();
            // 3. Insert relasi siswa_kelas jika kelas_id ada
            if (!empty($data['kelas_id'])) {
                $sqlKelas = '
                    INSERT INTO siswa_kelas (siswa_id, kelas_id, tahun_ajaran_id)
                    SELECT :siswa_id, :kelas_id, id FROM tahun_ajaran WHERE is_active = 1 LIMIT 1
                ';
                $stmtKelas = $this->pdo->prepare($sqlKelas);
                $stmtKelas->execute([
                    ':siswa_id' => $siswaId,
                    ':kelas_id' => (int) $data['kelas_id'],
                ]);
            }

            $this->pdo->commit();
            return $siswaId;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Update data siswa dan user
     *
     * @param int $id ID siswa
     * @param array $siswaData Data tabel siswa
     * @param array $userData Data tabel users
     *
     * @return bool
     * @throws Exception Jika gagal
     */
    public function updateSiswa(int $id, array $siswaData, array $userData): bool
    {
        $this->pdo->beginTransaction();
        try {
            // Ambil user_id dari siswa
            $stmtGet = $this->pdo->prepare('SELECT user_id FROM siswa WHERE id = :id');
            $stmtGet->execute([':id' => $id]);
            $siswa = $stmtGet->fetch();
            if (!$siswa) {
                throw new Exception("Siswa dengan ID {$id} tidak ditemukan.");
            }

            // 1. Update tabel users
            $sqlUser = '
                UPDATE users 
                SET nama_lengkap = :nama_lengkap,
                    email = :email,
                    updated_at = NOW()
                WHERE id = :user_id
            ';
            $stmtUser = $this->pdo->prepare($sqlUser);
            $stmtUser->execute([
                ':nama_lengkap' => $userData['nama_lengkap'],
                ':email' => $userData['email'],
                ':user_id' => $siswa['user_id'],
            ]);
            // Update password hanya jika diisi
            if (!empty($userData['password'])) {
                $sqlPass = 'UPDATE users SET password = :password WHERE id = :user_id';
                $stmtPass = $this->pdo->prepare($sqlPass);
                $stmtPass->execute([
                    ':password' => $userData['password'], // sudah di-hash
                    ':user_id' => $siswa['user_id'],
                ]);
            }

            // 2. Update tabel siswa
            $sqlSiswa = '
                UPDATE siswa SET
                    nisn = :nisn,
                    nis = :nis,
                    jenis_kelamin = :jenis_kelamin,
                    tempat_lahir = :tempat_lahir,
                    tanggal_lahir = :tanggal_lahir,
                    agama = :agama,
                    no_hp = :no_hp,
                    nama_ayah = :nama_ayah,
                    nama_ibu = :nama_ibu,
                    pekerjaan_ayah = :pekerjaan_ayah,
                    pekerjaan_ibu = :pekerjaan_ibu,
                    no_hp_ortu = :no_hp_ortu,
                    alamat = :alamat,
                    tanggal_masuk = :tanggal_masuk,
                    status = :status,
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
            ';
            // Tambahkan update foto jika ada
            if (isset($siswaData['foto'])) {
                $sqlSiswa = str_replace(
                    'updated_at = NOW()',
                    'foto = :foto, updated_at = NOW()',
                    $sqlSiswa,
                );
            }

            $paramsSiswa = [
                ':nisn' => $siswaData['nisn'],
                ':nis' => $siswaData['nis'],
                ':jenis_kelamin' => $siswaData['jenis_kelamin'],
                ':tempat_lahir' => $siswaData['tempat_lahir'] ?? null,
                ':tanggal_lahir' => $siswaData['tanggal_lahir'] ?? null,
                ':agama' => $siswaData['agama'] ?? null,
                ':no_hp' => $siswaData['no_hp'] ?? null,
                ':nama_ayah' => $siswaData['nama_ayah'] ?? null,
                ':nama_ibu' => $siswaData['nama_ibu'] ?? null,
                ':pekerjaan_ayah' => $siswaData['pekerjaan_ayah'] ?? null,
                ':pekerjaan_ibu' => $siswaData['pekerjaan_ibu'] ?? null,
                ':no_hp_ortu' => $siswaData['no_hp_ortu'] ?? null,
                ':alamat' => $siswaData['alamat'] ?? null,
                ':tanggal_masuk' => $siswaData['tanggal_masuk'] ?? date('Y-m-d'),
                ':status' => $siswaData['status'] ?? 'aktif',
                ':provinsi_lahir_code' => $siswaData['provinsi_lahir_code'] ?? null,
                ':kabupaten_lahir_code' => $siswaData['kabupaten_lahir_code'] ?? null,
                ':kecamatan_lahir_code' => $siswaData['kecamatan_lahir_code'] ?? null,
                ':desa_lahir_code' => $siswaData['desa_lahir_code'] ?? null,
                ':provinsi_alamat_code' => $siswaData['provinsi_alamat_code'] ?? null,
                ':kabupaten_alamat_code' => $siswaData['kabupaten_alamat_code'] ?? null,
                ':kecamatan_alamat_code' => $siswaData['kecamatan_alamat_code'] ?? null,
                ':desa_alamat_code' => $siswaData['desa_alamat_code'] ?? null,
                ':id' => $id,
            ];
            if (isset($siswaData['foto'])) {
                $paramsSiswa[':foto'] = $siswaData['foto'];
            }

            $stmtSiswa = $this->pdo->prepare($sqlSiswa);
            $stmtSiswa->execute($paramsSiswa);
            // 3. Update relasi siswa_kelas jika kelas_id ada
            if (isset($siswaData['kelas_id'])) {
                // Hapus relasi lama di tahun ajaran aktif
                $sqlDelKelas = '
                    DELETE sk FROM siswa_kelas sk
                    INNER JOIN tahun_ajaran ta ON ta.id = sk.tahun_ajaran_id AND ta.is_active = 1
                    WHERE sk.siswa_id = :siswa_id
                ';
                $stmtDel = $this->pdo->prepare($sqlDelKelas);
                $stmtDel->execute([':siswa_id' => $id]);
                // Insert relasi baru jika kelas_id tidak kosong
                if (!empty($siswaData['kelas_id'])) {
                    $sqlInsKelas = '
                        INSERT INTO siswa_kelas (siswa_id, kelas_id, tahun_ajaran_id)
                        SELECT :siswa_id, :kelas_id, id FROM
                            tahun_ajaran WHERE is_active = 1 LIMIT 1
                    ';
                    $stmtIns = $this->pdo->prepare($sqlInsKelas);
                    $stmtIns->execute([
                        ':siswa_id' => $id,
                        ':kelas_id' => (int) $siswaData['kelas_id'],
                    ]);
                }
            }

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Soft Delete siswa beserta user account-nya
     *
     * @param int $id ID siswa
     *
     * @return bool
     * @throws Exception Jika gagal
     */
    public function deleteSiswa(int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
            // Ambil user_id dari siswa
            $stmt = $this->pdo->prepare(
                'SELECT user_id FROM siswa WHERE id = :id AND deleted_at IS NULL'
            );
            $stmt->execute([':id' => $id]);
            $siswa = $stmt->fetch();
            if (!$siswa) {
                $this->pdo->rollBack();
                return false;
            }

            // Ambil user_id dari session untuk deleted_by
            $userId = $_SESSION['user']['id'] ?? 0;
            // Soft delete siswa
            $stmtSiswa = $this->pdo->prepare('
                UPDATE siswa 
                SET deleted_at = NOW(), deleted_by = :user_id 
                WHERE id = :id AND deleted_at IS NULL
            ');
            $stmtSiswa->execute([':id' => $id, ':user_id' => $userId]);
            // Soft delete user
            $stmtUser = $this->pdo->prepare('
                UPDATE users 
                SET deleted_at = NOW(), deleted_by = :user_id 
                WHERE id = :target_user_id AND deleted_at IS NULL
            ');
            $stmtUser->execute([':target_user_id' => $siswa['user_id'], ':user_id' => $userId]);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Restore siswa yang sudah di-soft delete
     *
     * @param int $id ID siswa
     *
     * @return bool
     * @throws Exception Jika gagal
     */
    public function restoreSiswa(int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
            // Ambil user_id dari siswa
            $stmt = $this->pdo->prepare(
                'SELECT user_id FROM siswa WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $stmt->execute([':id' => $id]);
            $siswa = $stmt->fetch();
            if (!$siswa) {
                $this->pdo->rollBack();
                return false;
            }

            // Restore siswa
            $stmtSiswa = $this->pdo->prepare('
                UPDATE siswa 
                SET deleted_at = NULL, deleted_by = NULL 
                WHERE id = :id AND deleted_at IS NOT NULL
            ');
            $stmtSiswa->execute([':id' => $id]);
            // Restore user
            $stmtUser = $this->pdo->prepare('
                UPDATE users 
                SET deleted_at = NULL, deleted_by = NULL 
                WHERE id = :user_id AND deleted_at IS NOT NULL
            ');
            $stmtUser->execute([':user_id' => $siswa['user_id']]);
            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Ambil semua siswa yang sudah dihapus (untuk Gudang)
     *
     * @return array
     */
    public function getTrashedSiswa(): array
    {
        $sql = '
            SELECT 
                s.id,
                s.nisn,
                s.nis,
                s.jenis_kelamin,
                s.foto,
                s.deleted_at,
                u.id AS user_id,
                u.email,
                u.nama_lengkap AS nama,
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat
            FROM siswa s
            INNER JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON sk.siswa_id = s.id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE s.deleted_at IS NOT NULL
            ORDER BY s.deleted_at DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Cari siswa berdasarkan keyword (nama atau NISN)
     *
     * @param string $keyword
     * @param int $kelasId Filter by kelas (0 = semua)
     * @param int $tahunAjaranId Filter by tahun ajaran (0 = semua)
     *
     * @return array
     */
    public function search(string $keyword, int $kelasId = 0, int $tahunAjaranId = 0): array
    {
        $sql = '
            SELECT 
                s.id,
                s.nisn,
                s.nis,
                s.jenis_kelamin,
                s.no_hp_ortu,
                s.foto,
                s.status,
                u.id AS user_id,
                u.nama_lengkap AS nama_lengkap,
                u.nama_lengkap AS nama,
                u.email,
                u.is_active,
                k.nama_kelas,
                k.tingkat,
                ta.tahun AS tahun_ajaran,
                ta.semester
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN tahun_ajaran ta ON sk.tahun_ajaran_id = ta.id
            WHERE (u.nama_lengkap LIKE :keyword1 OR s.nisn LIKE :keyword2 OR s.nis LIKE :keyword3)
            AND s.deleted_at IS NULL AND u.deleted_at IS NULL
        ';
        $keywordParam = '%' . $keyword . '%';
        $params = [
            ':keyword1' => $keywordParam,
            ':keyword2' => $keywordParam,
            ':keyword3' => $keywordParam,
        ];
        if ($kelasId > 0) {
            $sql .= ' AND sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = $kelasId;
        }

        // Add tahun_ajaran filter if specified
        if ($tahunAjaranId > 0) {
            $sql .= ' AND sk.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }

        $sql .= ' ORDER BY s.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Ambil siswa by kelas
     * Optionally filter by tahun_ajaran_id
     *
     * @param int $kelasId
     * @param int $tahunAjaranId Optional tahun_ajaran_id to filter
     *
     * @return array
     */
    public function getByKelas(int $kelasId, int $tahunAjaranId = 0): array
    {
        $sql = '
            SELECT 
                s.id,
                s.nisn,
                s.nis,
                s.jenis_kelamin,
                s.no_hp_ortu,
                s.foto,
                s.status,
                u.id AS user_id,
                u.nama_lengkap AS nama_lengkap,
                u.nama_lengkap AS nama,
                u.email,
                u.is_active,
                k.nama_kelas,
                k.tingkat,
                ta.tahun AS tahun_ajaran,
                ta.semester
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            INNER JOIN siswa_kelas sk ON s.id = sk.siswa_id
            INNER JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN tahun_ajaran ta ON sk.tahun_ajaran_id = ta.id
            WHERE sk.kelas_id = :kelas_id
            AND s.deleted_at IS NULL
        ';
        // Add tahun_ajaran filter if specified
        if ($tahunAjaranId > 0) {
            $sql .= ' AND sk.tahun_ajaran_id = :tahun_ajaran_id';
        }

        $sql .= ' ORDER BY u.nama_lengkap ASC';
        $stmt = $this->pdo->prepare($sql);
        $params = [':kelas_id' => $kelasId];
        if ($tahunAjaranId > 0) {
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }

        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Hitung total siswa (tidak dihapus)
     *
     * @return int
     */
    public function countAktifSiswa(): int
    {
        $sql = 'SELECT COUNT(*) as total FROM siswa WHERE deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Hitung jumlah siswa per kelas (untuk dashboard)
     *
     * @return array [['kelas_nama' => 'X-A', 'jumlah' => 30], ...]
     */
    public function countByKelas(): array
    {
        $sql = '
            SELECT 
                k.nama_kelas AS kelas_nama,
                k.tingkat,
                COUNT(s.id) AS jumlah
            FROM kelas k
            LEFT JOIN siswa_kelas sk ON sk.kelas_id = k.id
            LEFT JOIN siswa s ON s.id = sk.siswa_id AND s.deleted_at IS NULL
            GROUP BY k.id, k.nama_kelas, k.tingkat
            ORDER BY k.tingkat ASC, k.nama_kelas ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Hitung jumlah siswa di suatu kelas untuk tahun ajaran aktif
     *
     * @param int $kelasId
     *
     * @return int
     */
    public function countSiswaByKelas(int $kelasId): int
    {
        $sql = '
            SELECT COUNT(s.id) as total 
            FROM siswa s
            INNER JOIN siswa_kelas sk ON s.id = sk.siswa_id
            INNER JOIN tahun_ajaran ta ON sk.tahun_ajaran_id = ta.id
            WHERE sk.kelas_id = :kelas_id
            AND s.deleted_at IS NULL
            AND ta.is_active = 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':kelas_id' => $kelasId]);
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Ambil data siswa berdasarkan user_id
     * Digunakan untuk halaman /absensi/saya (siswa/ortu)
     *
     * @param int $userId user_id dari session
     *
     * @return array|false Data siswa dengan detail user dan kelas, atau false jika tidak ditemukan
     */
    public function getByUserId(int $userId): array|false
    {
        $sql = '
            SELECT 
                s.id,
                s.nisn,
                s.nis,
                s.jenis_kelamin,
                s.tempat_lahir,
                s.tanggal_lahir,
                s.agama,
                s.no_hp,
                s.alamat,
                s.foto,
                s.tanggal_masuk,
                s.status,
                u.id AS user_id,
                u.email,
                u.nama_lengkap AS nama,
                u.is_active,
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                k.jurusan,
                sk.tahun_ajaran_id
            FROM siswa s
            INNER JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON sk.siswa_id = s.id
            LEFT JOIN kelas k ON k.id = sk.kelas_id AND k.deleted_at IS NULL
            WHERE s.user_id = :user_id
            AND s.deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Ambil kelas siswa untuk tahun ajaran spesifik
     */
    public function getKelasByUserId(int $userId, int $tahunAjaranId): array|false
    {
        $sql = '
            SELECT 
                sk.id,
                sk.siswa_id,
                sk.kelas_id,
                sk.tahun_ajaran_id,
                k.id AS kelas_id,
                k.nama_kelas
            FROM siswa s
            INNER JOIN siswa_kelas sk ON sk.siswa_id = s.id
            INNER JOIN kelas k ON k.id = sk.kelas_id AND k.deleted_at IS NULL
            WHERE s.user_id = :user_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND s.deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetch();
    }

    /**
     * Ambil kelas siswa dengan fallback ke tahun ajaran terakhir
     * Mencoba tahun ajaran aktif terlebih dahulu, jika tidak ada coba tahun ajaran terakhir
     *
     * @param int $userId ID user/siswa
     *
     * @return array|false
     */
    public function getKelasCurrent(int $userId): array|false
    {
        // First try: get from active tahun_ajaran
        $sql = '
            SELECT 
                sk.siswa_id,
                sk.tahun_ajaran_id,
                k.id AS kelas_id,
                k.nama_kelas,
                ta.tahun
            FROM siswa s
            INNER JOIN siswa_kelas sk ON sk.siswa_id = s.id
            INNER JOIN kelas k ON k.id = sk.kelas_id AND k.deleted_at IS NULL
            INNER JOIN tahun_ajaran ta ON sk.tahun_ajaran_id = ta.id
            WHERE s.user_id = :user_id
            AND ta.is_active = 1
            AND s.deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        if ($result) {
            return $result;
        }

        // Fallback: get from most recent tahun_ajaran
        $sql = '
            SELECT 
                sk.siswa_id,
                sk.tahun_ajaran_id,
                k.id AS kelas_id,
                k.nama_kelas,
                ta.tahun
            FROM siswa s
            INNER JOIN siswa_kelas sk ON sk.siswa_id = s.id
            INNER JOIN kelas k ON k.id = sk.kelas_id AND k.deleted_at IS NULL
            INNER JOIN tahun_ajaran ta ON sk.tahun_ajaran_id = ta.id
            WHERE s.user_id = :user_id
            AND s.deleted_at IS NULL
            ORDER BY ta.tahun DESC
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil semua kelas (id, nama_kelas, tingkat) untuk pemetaan naik kelas
     *
     * @return array
     */
    public function getSemuaKelas(): array
    {
        $sql = '
            SELECT id, nama_kelas, tingkat
            FROM kelas
            ORDER BY tingkat ASC, nama_kelas ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Cari kelas tujuan naik kelas: tingkat + 1 dengan akhiran nama
     * kelas yang sama (mis. "7A" -> "8A", "10 IPA 1" -> "11 IPA 1").
     *
     * @param array $kelasAsal Baris kelas (nama_kelas, tingkat)
     * @param array $daftarKelas Semua kelas (id, nama_kelas, tingkat)
     *
     * @return array{kelas: array|null, alasan: string|null}
     */
    public function cariKelasNaik(array $kelasAsal, array $daftarKelas): array
    {
        $namaAsal = trim((string) $kelasAsal['nama_kelas']);
        if (!preg_match('/^(\d+)(.*)$/', $namaAsal, $m)) {
            return [
                'kelas' => null,
                'alasan' => 'Nama kelas "' . $namaAsal . '" tidak diawali angka tingkat',
            ];
        }

        $tingkatBaru = (int) $m[1] + 1;
        $akhiran = trim($m[2]);
        $targetNama = $tingkatBaru . ($akhiran !== '' ? ' ' . $akhiran : '');

        foreach ($daftarKelas as $k) {
            $cocokPersis = ((int) $k['tingkat'] === $tingkatBaru)
                && (strcasecmp(trim((string) $k['nama_kelas']), $targetNama) === 0);
            if ($cocokPersis) {
                return ['kelas' => $k, 'alasan' => null];
            }
        }

        // Fallback: kelas tingkat+1 dengan akhiran sama tanpa spasi
        foreach ($daftarKelas as $k) {
            $namaK = strtolower(trim((string) $k['nama_kelas']));
            $cocokAkhiran = ((int) $k['tingkat'] === $tingkatBaru)
                && ($akhiran !== '')
                && str_ends_with($namaK, strtolower($akhiran));
            if ($cocokAkhiran) {
                return ['kelas' => $k, 'alasan' => null];
            }
        }

        $adaTingkat = false;
        foreach ($daftarKelas as $k) {
            if (trim((string) $k['tingkat']) === (string) $tingkatBaru) {
                $adaTingkat = true;
                break;
            }
        }

        $alasan = $adaTingkat
            ? 'Kelas "' . $targetNama . '" tidak ditemukan'
              . ' (tingkat ' . $tingkatBaru . ' ada, nama tidak cocok)'
            : 'Kelas tingkat ' . $tingkatBaru . ' belum dibuat (kelas tertinggi)';

        return [
            'kelas' => null,
            'alasan' => $alasan,
        ];
    }

    /**
     * Ubah status siswa (mis. 'pindah', 'keluar') — dipakai alat kenaikan
     * kelas oleh wali kelas
     *
     * @param int $siswaId
     * @param string $status
     *
     * @return bool
     */
    public function updateStatusSiswa(int $siswaId, string $status): bool
    {
        $sql = '
            UPDATE siswa
            SET status = :status, updated_at = NOW()
            WHERE id = :id
            AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':status' => $status,
            ':id' => (int) $siswaId,
        ]);
    }

    /**
     * Ambil kelas siswa dari siswa_kelas (tahun ajaran manapun - ambil record pertama)
     *
     * @param int $siswaId
     *
     * @return array|false
     */
    public function getKelasBySiswaId(int $siswaId)
    {
        $sql = '
            SELECT DISTINCT
                sk.kelas_id,
                k.nama_kelas,
                k.tingkat
            FROM siswa_kelas sk
            JOIN kelas k ON sk.kelas_id = k.id
            WHERE sk.siswa_id = :siswa_id
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':siswa_id' => (int) $siswaId]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Hapus siswa dari kelas untuk tahun ajaran tertentu
     *
     * @param int $siswaId
     * @param int $tahunAjaranId
     *
     * @return int Banyak baris yang dihapus
     */
    public function deleteSiswaKelas(int $siswaId, int $tahunAjaranId): int
    {
        $sql = '
            DELETE FROM siswa_kelas
            WHERE siswa_id = :siswa_id
            AND tahun_ajaran_id = :tahun_ajaran_id
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':siswa_id' => (int) $siswaId,
            ':tahun_ajaran_id' => (int) $tahunAjaranId,
        ]);
        return $stmt->rowCount();
    }

    /**
     * Assign siswa ke kelas untuk tahun ajaran tertentu
     *
     * @param int $siswaId
     * @param int $kelasId
     * @param int $tahunAjaranId
     *
     * @return bool
     */
    public function insertSiswaKelas(int $siswaId, int $kelasId, int $tahunAjaranId): bool
    {
        $sql = '
            INSERT INTO siswa_kelas (siswa_id, kelas_id, tahun_ajaran_id)
            VALUES (:siswa_id, :kelas_id, :tahun_ajaran_id)
            ON DUPLICATE KEY UPDATE
                kelas_id = VALUES(kelas_id),
                tahun_ajaran_id = VALUES(tahun_ajaran_id)
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':siswa_id' => (int) $siswaId,
            ':kelas_id' => (int) $kelasId,
            ':tahun_ajaran_id' => (int) $tahunAjaranId,
        ]);
    }

    /**
     * Exclude siswa yang sudah memiliki tahun_ajaran_id tertentu
     * Gunakan untuk "get all siswa NOT in this tahun_ajaran"
     *
     * @param array $siswaData Array siswa dari query
     * @param int $excludeTahunAjaranId tahun_ajaran_id untuk di-exclude
     *
     * @return array Filtered data without siswa in exclude tahun_ajaran
     */
    public function excludeByTahunAjaran(array $siswaData, int $excludeTahunAjaranId): array
    {
        if ($excludeTahunAjaranId <= 0) {
            return $siswaData;
        }

        return array_filter($siswaData, function ($siswa) use ($excludeTahunAjaranId) {

            // Check if siswa has this tahun_ajaran assignment
            $sql = '
                SELECT sk.tahun_ajaran_id 
                FROM siswa_kelas sk 
                WHERE sk.siswa_id = :siswa_id 
                AND sk.tahun_ajaran_id = :tahun_ajaran_id
                LIMIT 1
            ';
            $stmt = $this->pdo->prepare($sql);
            try {
                $stmt->execute([
                    ':siswa_id' => (int) $siswa['id'],
                    ':tahun_ajaran_id' => (int) $excludeTahunAjaranId,
                ]);
            } catch (Exception $e) {
                // If query fails, skip this siswa (include it)
                return true;
            }
            // Return true if NOT found (include in result), false if found (exclude from result)
            return $stmt->fetch() === false;
        });
    }

    /**
     * Filter siswa data by tahun_ajaran_id
     *
     * @param array $siswaData Array of siswa data (from getAllWithKelas, getByKelas, or search)
     * @param int $tahunAjaranId tahun_ajaran_id to filter by
     *
     * @return array Filtered data with only siswa from specific tahun_ajaran
     */
    public function filterByTahunAjaran(array $siswaData, int $tahunAjaranId): array
    {
        if ($tahunAjaranId <= 0) {
            return $siswaData;
        }

        return array_filter($siswaData, function ($siswa) use ($tahunAjaranId) {

            // Need to check if siswa has this tahun_ajaran assignment
            // We need to do a database lookup for each siswa
            // to verify their tahun_ajaran_id matches the filter
            $sql = '
                SELECT sk.tahun_ajaran_id 
                FROM siswa_kelas sk 
                WHERE sk.siswa_id = :siswa_id 
                AND sk.tahun_ajaran_id = :tahun_ajaran_id
                LIMIT 1
            ';
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':siswa_id' => $siswa['id'],
                ':tahun_ajaran_id' => $tahunAjaranId,
            ]);
            return $stmt->fetch() !== false;
        });
    }

    // ═══════════════════════════════════════════════════════════════════════
    // QR TOKEN — generate, lookup, regenerate
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Generate & simpan QR token baru untuk satu siswa.
     * Memanggil QrTokenHelper::generateFromSettings() agar ikut pengaturan admin.
     *
     * @param int $siswaId
     *
     * @return string Token yang baru disimpan
     */
    public function generateQrToken(int $siswaId): string
    {
        require_once APP_PATH . '/Helpers/QrTokenHelper.php';
        require_once APP_PATH . '/Models/PengaturanModel.php';
        $token = QrTokenHelper::generateFromSettings($siswaId);
        $stmt = $this->pdo->prepare('
            UPDATE siswa
            SET qr_token              = :token,
                qr_token_generated_at = NOW(),
                updated_at            = NOW()
            WHERE id         = :id
              AND deleted_at IS NULL
        ');
        $stmt->execute([':token' => $token, ':id' => $siswaId]);
        return $token;
    }

    /**
     * Lookup siswa berdasarkan qr_token yang di-scan petugas.
     * Return data lengkap siswa + nama kelas untuk ditampilkan di portal.
     *
     * @param string $token  Token hasil scan QR
     *
     * @return array|false   false jika tidak ditemukan / siswa sudah dihapus
     */
    public function findByQrToken(string $token): array|false
    {
        $stmt = $this->pdo->prepare('
            SELECT
                s.id,
                s.nisn,
                s.nis,
                s.foto,
                s.qr_token,
                s.qr_token_generated_at,
                s.status           AS status_siswa,
                u.nama_lengkap,
                u.id               AS user_id
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            WHERE s.qr_token  = :token
              AND s.deleted_at IS NULL
              AND u.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([':token' => $token]);
        return $stmt->fetch() ?: false;
    }

    /**
     * Ambil kelas aktif siswa untuk tahun ajaran tertentu.
     * Digunakan saat check-in via QR untuk menentukan kelas_id absensi.
     *
     * @param int $siswaId
     * @param int $tahunAjaranId
     *
     * @return array|false  ['kelas_id', 'nama_kelas', 'tingkat'] atau false
     */
    public function getKelasAktif(int $siswaId, int $tahunAjaranId): array|false
    {
        $stmt = $this->pdo->prepare('
            SELECT
                sk.kelas_id,
                k.nama_kelas,
                k.tingkat
            FROM siswa_kelas sk
            INNER JOIN kelas k ON sk.kelas_id = k.id
            WHERE sk.siswa_id         = :siswa_id
              AND sk.tahun_ajaran_id  = :tahun_ajaran_id
            LIMIT 1
        ');
        $stmt->execute([
            ':siswa_id' => $siswaId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Pastikan siswa punya qr_token — jika belum, generate otomatis.
     * Dipakai saat admin membuka halaman detail siswa atau cetak kartu.
     *
     * @param int $siswaId
     *
     * @return string Token (existing atau baru)
     */
    public function ensureQrToken(int $siswaId): string
    {
        $stmt = $this->pdo->prepare('
            SELECT qr_token FROM siswa WHERE id = :id AND deleted_at IS NULL LIMIT 1
        ');
        $stmt->execute([':id' => $siswaId]);
        $row = $stmt->fetch();
        if ($row && !empty($row['qr_token'])) {
            return $row['qr_token'];
        }

        return $this->generateQrToken($siswaId);
    }

    /**
     * Regenerate token massal untuk SEMUA siswa aktif.
     * Dipakai saat admin mengubah setting qr_token_length / qr_token_prefix.
     *
     * @return int Jumlah siswa yang token-nya diperbarui
     */
    public function regenerateAllTokens(): int
    {
        require_once APP_PATH . '/Helpers/QrTokenHelper.php';
        require_once APP_PATH . '/Models/PengaturanModel.php';
        $stmt = $this->pdo->query("
            SELECT id FROM siswa WHERE deleted_at IS NULL AND status = 'aktif'
        ");
        $siswaList = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $count = 0;
        foreach ($siswaList as $siswaId) {
            $token = QrTokenHelper::generateFromSettings((int) $siswaId);
            $upd = $this->pdo->prepare('
                UPDATE siswa
                SET qr_token = :token, qr_token_generated_at = NOW(), updated_at = NOW()
                WHERE id = :id
            ');
            $upd->execute([':token' => $token, ':id' => $siswaId]);
            $count++;
        }

        return $count;
    }

    /**
     * Ambil siswa per kelas lengkap dengan qr_token untuk cetak kartu QR.
     * Token di-generate otomatis jika siswa belum punya.
     */
    public function getSiswaForKartuQr(int $kelasId, int $tahunAjaranId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT
                s.id,
                s.nisn,
                s.nis,
                s.foto,
                s.qr_token,
                s.qr_token_generated_at,
                u.nama_lengkap,
                k.id    AS kelas_id,
                k.nama_kelas,
                k.tingkat
            FROM siswa s
            INNER JOIN users u       ON s.user_id         = u.id
            INNER JOIN siswa_kelas sk ON sk.siswa_id      = s.id
            INNER JOIN kelas k        ON sk.kelas_id      = k.id
            WHERE sk.kelas_id        = :kelas_id
              AND sk.tahun_ajaran_id = :tahun_ajaran_id
              AND s.deleted_at       IS NULL
              AND u.deleted_at       IS NULL
            ORDER BY u.nama_lengkap ASC
        ');
        $stmt->execute([
            ':kelas_id' => $kelasId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        $rows = $stmt->fetchAll();
        // Pastikan semua siswa punya token
        foreach ($rows as &$row) {
            if (empty($row['qr_token'])) {
                $row['qr_token'] = $this->ensureQrToken((int) $row['id']);
            }
        }
        unset($row);
        return $rows;
    }

    /**
     * Update data siswa berdasarkan user_id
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
        // Whitelist kolom yang boleh diupdate
        $allowedColumns = [
            'nisn', 'nis', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'agama',
            'no_hp', 'nama_ayah', 'nama_ibu', 'pekerjaan_ayah', 'pekerjaan_ibu',
            'no_hp_ortu', 'alamat', 'foto', 'tanggal_masuk', 'status',
        ];
        foreach ($data as $key => $value) {
            if (in_array($key, $allowedColumns)) {
                $setClauses[] = "{$key} = :{$key}";
                $params[":{$key}"] = $value;
            }
        }

        if (empty($setClauses)) {
            return false;
            // Tidak ada field valid untuk diupdate
        }

        $sql = 'UPDATE siswa SET '
            . implode(', ', $setClauses)
            . ', updated_at = NOW() WHERE user_id = :user_id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    /**
     * Data login siswa berdasarkan qr_token kartu QR (untuk login via scan QR).
     * Berbeda dengan findByQrToken(): memuat email, role, dan is_active
     * yang dibutuhkan untuk membuat session login.
     *
     * @param string $qrToken Token permanen yang tercetak di kartu QR siswa
     *
     * @return array|false Data siswa + user terkait, atau false jika tidak ada
     */
    public function findLoginDataByToken(string $qrToken): array|false
    {
        return $this->findLoginDataBy('s.qr_token', $qrToken);
    }

    /**
     * Data login siswa berdasarkan ID siswa (format QR harian siswa_{id}_{tanggal})
     *
     * @param int $siswaId ID siswa
     *
     * @return array|false Data siswa + user terkait, atau false jika tidak ada
     */
    public function findLoginDataBySiswaId(int $siswaId): array|false
    {
        return $this->findLoginDataBy('s.id', $siswaId);
    }

    /**
     * Helper bersama untuk lookup data login siswa aktif + user terkait
     *
     * @param string     $column Kolom pencarian (s.qr_token | s.id)
     * @param string|int $value  Nilai yang dicari
     *
     * @return array|false
     */
    private function findLoginDataBy(string $column, string|int $value): array|false
    {
        $sql = '
            SELECT
                s.id AS siswa_id,
                s.nisn,
                s.nis,
                s.qr_token,
                u.id AS user_id,
                u.email,
                u.nama_lengkap,
                u.role,
                u.is_active,
                s.status AS status_siswa
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            WHERE ' . $column . ' = :value
            AND s.deleted_at IS NULL
            AND u.deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':value' => $value]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result !== false ? $result : false;
    }
}
