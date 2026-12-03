<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * KelasModel — Model untuk tabel kelas
 * ═══════════════════════════════════════════════════════════════════════════
 * Struktur tabel kelas:
 *   - id, nama_kelas, tingkat, jurusan, kapasitas
 *   - deleted_at, deleted_by, created_at, updated_at
 *
 * Relasi siswa via siswa_kelas pivot table dengan tahun_ajaran_id
 * ═══════════════════════════════════════════════════════════════════════════
 */
class KelasModel extends Model
{
    protected string $table = 'kelas';
    protected string $pk = 'id';
    protected bool $softDelete = true;
    /**
     * Ambil semua kelas dengan jumlah siswa (filter tahun ajaran AKTIF)
     *
     * @param int|null $tahunAjaranId Jika null, ambil tahun ajaran aktif
     *
     * @return array
     */
    public function getAllWithJumlahSiswa(?int $tahunAjaranId = null): array
    {
        // Jika tahun ajaran tidak diberikan, ambil yang aktif
        if ($tahunAjaranId === null) {
            $activeTahun = $this->getTahunAjaranAktif();
            $tahunAjaranId = $activeTahun ? $activeTahun['id'] : 0;
        }

        // Jika tidak ada tahun ajaran aktif, return array kosong
        if ($tahunAjaranId === 0) {
            return [];
        }

        $sql = '
            SELECT
                k.id,
                k.nama_kelas,
                k.tingkat,
                k.jurusan,
                k.kapasitas,
                k.created_at,
                k.updated_at,
                COUNT(DISTINCT sk.siswa_id) AS jumlah_siswa
            FROM kelas k
            LEFT JOIN siswa_kelas sk ON k.id = sk.kelas_id 
                AND sk.tahun_ajaran_id = :tahun_ajaran_id
            LEFT JOIN siswa s ON sk.siswa_id = s.id AND s.deleted_at IS NULL
            WHERE k.deleted_at IS NULL
            GROUP BY k.id
            ORDER BY k.tingkat ASC, k.nama_kelas ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        return $stmt->fetchAll();
    }

    /**
     * Ambil daftar tahun ajaran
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
        return $stmt->fetch() ?: false;
    }

    /**
     * Hitung jumlah siswa di sebuah kelas (untuk tahun ajaran AKTIF)
     *
     * @param int $kelasId
     * @param int|null $tahunAjaranId Jika null, ambil tahun ajaran aktif
     *
     * @return int
     */
    public function countSiswaPerKelas(int $kelasId, ?int $tahunAjaranId = null): int
    {
        // Jika tahun ajaran tidak diberikan, ambil yang aktif
        if ($tahunAjaranId === null) {
            $activeTahun = $this->getTahunAjaranAktif();
            $tahunAjaranId = $activeTahun ? $activeTahun['id'] : 0;
        }

        // Jika tidak ada tahun ajaran aktif, return 0
        if ($tahunAjaranId === 0) {
            return 0;
        }

        $sql = '
            SELECT COUNT(*) AS total
            FROM siswa_kelas sk
            INNER JOIN siswa s ON sk.siswa_id = s.id
            WHERE sk.kelas_id = :kelas_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND s.deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':kelas_id' => $kelasId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Ambil daftar siswa di kelas (untuk tahun ajaran AKTIF)
     *
     * @param int $kelasId
     * @param int|null $tahunAjaranId Jika null, ambil tahun ajaran aktif
     *
     * @return array
     */
    public function getSiswaByKelas(int $kelasId, ?int $tahunAjaranId = null): array
    {
        // Jika tahun ajaran tidak diberikan, ambil yang aktif
        if ($tahunAjaranId === null) {
            $activeTahun = $this->getTahunAjaranAktif();
            $tahunAjaranId = $activeTahun ? $activeTahun['id'] : 0;
        }

        // Jika tidak ada tahun ajaran aktif, return array kosong
        if ($tahunAjaranId === 0) {
            return [];
        }

        $sql = '
            SELECT
                s.id,
                s.nisn,
                s.nis,
                s.jenis_kelamin,
                s.status,
                u.nama_lengkap AS nama,
                u.email
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            INNER JOIN siswa_kelas sk ON sk.siswa_id = s.id
            WHERE sk.kelas_id = :kelas_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND s.deleted_at IS NULL
            ORDER BY u.nama_lengkap ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':kelas_id' => $kelasId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Cek duplikat nama kelas (per tingkat)
     *
     * @param string $namaKelas
     * @param string $tingkat
     * @param int|null $excludeId ID kelas yang dikecualikan (untuk update)
     *
     * @return bool
     */
    public function isDuplicate(string $namaKelas, string $tingkat, ?int $excludeId = null): bool
    {
        $sql = '
            SELECT id FROM kelas
            WHERE nama_kelas = :nama_kelas
            AND tingkat = :tingkat
            AND deleted_at IS NULL
        ';
        $params = [
            ':nama_kelas' => $namaKelas,
            ':tingkat' => $tingkat,
        ];
        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $sql .= ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch() !== false;
    }

    /**
     * Hitung total kelas aktif (tidak dihapus)
     *
     * @return int
     */
    public function countAktifKelas(): int
    {
        $sql = 'SELECT COUNT(*) AS total FROM kelas WHERE deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Search kelas berdasarkan nama atau jurusan
     *
     * @param string $keyword
     *
     * @return array
     */
    public function searchKelas(string $keyword): array
    {
        $sql = '
            SELECT
                k.id,
                k.nama_kelas,
                k.tingkat,
                k.jurusan,
                k.kapasitas,
                k.created_at,
                COUNT(DISTINCT sk.siswa_id) AS jumlah_siswa
            FROM kelas k
            LEFT JOIN siswa_kelas sk ON k.id = sk.kelas_id
            LEFT JOIN siswa s ON sk.siswa_id = s.id AND s.deleted_at IS NULL
            WHERE k.deleted_at IS NULL
            AND (k.nama_kelas LIKE :keyword OR k.jurusan LIKE :keyword2)
            GROUP BY k.id
            ORDER BY k.tingkat ASC, k.nama_kelas ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':keyword' => '%' . $keyword . '%',
            ':keyword2' => '%' . $keyword . '%',
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Get kelas sederajat (same level/parallel classes)
     * Digunakan untuk duplikasi materi ke kelas yang setara
     *
     * @param string $tingkat Tingkat kelas (e.g. '10', '11', '12')
     * @param int|null $excludeKelasId ID kelas yang dikecualikan (biasanya kelas materi sumber)
     *
     * @return array
     */
    public function getKelasSederajat(string $tingkat, ?int $excludeKelasId = null): array
    {
        $sql = '
            SELECT id, nama_kelas, tingkat, jurusan, kapasitas
            FROM kelas
            WHERE tingkat = :tingkat
            AND deleted_at IS NULL
        ';
        $params = [':tingkat' => $tingkat];
        if ($excludeKelasId) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeKelasId;
        }

        $sql .= ' ORDER BY nama_kelas ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Paginate kelas dengan jumlah siswa (filter tahun ajaran AKTIF)
     *
     * @param int $page
     * @param int $perPage
     * @param string|null $search Keyword pencarian
     * @param int|null $tahunAjaranId Jika null, ambil tahun ajaran aktif
     *
     * @return array
     */
    public function paginateWithJumlahSiswa(
        int $page = 1,
        int $perPage = 20,
        ?string $search = null,
        ?int $tahunAjaranId = null,
    ): array {
        // Jika tahun ajaran tidak diberikan, ambil yang aktif
        if ($tahunAjaranId === null) {
            $activeTahun = $this->getTahunAjaranAktif();
            $tahunAjaranId = $activeTahun ? $activeTahun['id'] : 0;
        }

        $page = max(1, $page);
        $params = [];
        $where = ['k.deleted_at IS NULL'];
        if (!empty($search)) {
            $where[] = '(k.nama_kelas LIKE :search OR k.jurusan LIKE :search2)';
            $params[':search'] = '%' . $search . '%';
            $params[':search2'] = '%' . $search . '%';
        }

        $sqlWhere = implode(' AND ', $where);
        // Count total
        $sqlCount = "SELECT COUNT(*) AS total FROM kelas k WHERE {$sqlWhere}";
        $stmtCount = $this->pdo->prepare($sqlCount);
        $stmtCount->execute($params);
        $total = (int) $stmtCount->fetch()['total'];
        // Data query — filter siswa berdasarkan tahun ajaran aktif
        if ($tahunAjaranId > 0) {
            $sql = "
                SELECT
                    k.id,
                    k.nama_kelas,
                    k.tingkat,
                    k.jurusan,
                    k.kapasitas,
                    k.created_at,
                    COUNT(DISTINCT sk.siswa_id) AS jumlah_siswa
                FROM kelas k
                LEFT JOIN siswa_kelas sk ON k.id = sk.kelas_id 
                    AND sk.tahun_ajaran_id = :tahun_ajaran_id
                LEFT JOIN siswa s ON sk.siswa_id = s.id AND s.deleted_at IS NULL
                WHERE {$sqlWhere}
                GROUP BY k.id
                ORDER BY k.tingkat ASC, k.nama_kelas ASC
                LIMIT :limit OFFSET :offset
            ";
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        } else {
            // Fallback jika tidak ada tahun ajaran aktif
            $sql = "
                SELECT
                    k.id,
                    k.nama_kelas,
                    k.tingkat,
                    k.jurusan,
                    k.kapasitas,
                    k.created_at,
                    0 AS jumlah_siswa
                FROM kelas k
                WHERE {$sqlWhere}
                ORDER BY k.tingkat ASC, k.nama_kelas ASC
                LIMIT :limit OFFSET :offset
            ";
        }

        $offset = ($page - 1) * $perPage;
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Get kelas taught by a specific guru (via wali_kelas) for active tahun ajaran
     * Used to show which classes a guru can create forums/materials for
     *
     * @param int $guruId ID of the guru/teacher
     * @param int|null $tahunAjaranId Specific academic year (null = use active year)
     *
     * @return array List of classes with id, nama_kelas, tingkat, jurusan, kapasitas
     */
    public function getAllByGuru(int $guruId, ?int $tahunAjaranId = null): array
    {
        // If tahun ajaran not provided, use the active one
        if ($tahunAjaranId === null) {
            $activeTahun = $this->getTahunAjaranAktif();
            $tahunAjaranId = $activeTahun ? $activeTahun['id'] : 0;
        }

        // If no active academic year exists, return empty array
        if ($tahunAjaranId === 0) {
            return [];
        }

        $sql = '
            SELECT
                k.id,
                k.nama_kelas,
                k.tingkat,
                k.jurusan,
                k.kapasitas,
                k.created_at,
                k.updated_at
            FROM kelas k
            INNER JOIN wali_kelas wk ON k.id = wk.kelas_id
            WHERE wk.guru_id = :guru_id
            AND wk.tahun_ajaran_id = :tahun_ajaran_id
            AND k.deleted_at IS NULL
            AND wk.deleted_at IS NULL
            ORDER BY k.tingkat ASC, k.nama_kelas ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':guru_id' => $guruId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
