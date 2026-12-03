<?php

/**
 * RegistrasiUlangModel
 * Model untuk tabel registrasi_ulang
 *
 * Menangani semua operasi terkait registrasi ulang siswa diterima (konversi calon_siswa -> siswa
 * aktif):
 * - Create registrasi ulang
 * - Finalisasi registrasi (create user + siswa)
 * - Get daftar registrasi ulang
 */
class RegistrasiUlangModel extends Model
{
    protected string $table = 'registrasi_ulang';
    protected string $pk = 'id';
    protected bool $softDelete = true;

    /**
     * Get registrasi ulang calon
     *
     * @param int $calonId
     *
     * @return array|false
     */
    public function getByCalonId(int $calonId): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE calon_id = :calon_id AND deleted_at IS NULL
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get registrasi ulang dengan detail calon & siswa
     *
     * @param int $registrasiId
     *
     * @return array|false
     */
    public function getWithDetails(int $registrasiId): array|false
    {
        $sql = "
            SELECT
                ru.*,
                cs.nama_lengkap,
                cs.email,
                cs.no_hp,
                cs.tanggal_lahir,
                cs.jenis_kelamin,
                k.nama_kelas,
                k.tingkat,
                u.nama_lengkap as nama_user,
                u.is_active as user_active
            FROM {$this->table} ru
            LEFT JOIN calon_siswa cs ON ru.calon_id = cs.id
            LEFT JOIN kelas k ON ru.kelas_id = k.id
            LEFT JOIN users u ON ru.user_id = u.id
            WHERE ru.id = :id AND ru.deleted_at IS NULL
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $registrasiId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get daftar registrasi ulang per tahun ajaran
     *
     * @param int $tahunAjaranId
     * @param string $status 'draft', 'selesai', ''
     * @param int $page
     * @param int $perPage
     *
     * @return array
     */
    public function getByTahunAjaran(
        int $tahunAjaranId,
        string $status = '',
        int $page = 1,
        int $perPage = 20,
    ): array {
        $conditions = [];

        // Join ke calon_siswa untuk get tahun_ajaran_id
        $sql = "
            SELECT
                ru.*,
                cs.nama_lengkap,
                cs.email,
                k.nama_kelas
            FROM {$this->table} ru
            LEFT JOIN calon_siswa cs ON ru.calon_id = cs.id
            LEFT JOIN kelas k ON ru.kelas_id = k.id
            WHERE cs.tahun_ajaran_id = :tahun_ajaran_id
              AND ru.deleted_at IS NULL" . (
            !empty($status) ? ' AND ru.status = :status' : ''
        ) . '
            ORDER BY ru.tanggal_registrasi DESC
            LIMIT ' . (($page - 1) * $perPage) . ', ' . $perPage;

        $stmt = $this->pdo->prepare($sql);
        $params = [':tahun_ajaran_id' => $tahunAjaranId];
        if (!empty($status)) {
            $params[':status'] = $status;
        }

        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get registrasi ulang per kelas
     *
     * @param int $kelasId
     * @param string $status
     * @param int $page
     * @param int $perPage
     *
     * @return array
     */
    public function getByKelas(
        int $kelasId,
        string $status = 'selesai',
        int $page = 1,
        int $perPage = 20,
    ): array {
        $conditions = ['kelas_id' => $kelasId];
        if (!empty($status)) {
            $conditions['status'] = $status;
        }

        return $this->paginate($page, $perPage, $conditions, 'tanggal_registrasi ASC');
    }

    /**
     * Update status registrasi ulang
     *
     * @param int $registrasiId
     * @param string $status 'draft', 'selesai', 'dibatalkan'
     *
     * @return bool
     */
    public function updateStatus(int $registrasiId, string $status): bool
    {
        $sql = 'UPDATE ' . $this->table . 'SET status = :status, updated_at = NOW() WHERE id = :id '
            . 'AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':status' => $status, ':id' => $registrasiId]);
    }

    /**
     * Update siswa_id setelah conversion
     *
     * @param int $registrasiId
     * @param int $siswaId
     *
     * @return bool
     */
    public function setSiswaId(int $registrasiId, int $siswaId): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET siswa_id = :siswa_id, status = 'selesai'
            WHERE id = :id AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':siswa_id' => $siswaId, ':id' => $registrasiId]);
    }

    /**
     * Check apakah NISN sudah ada (terhindar duplikat)
     *
     * @param string $nisn
     *
     * @return bool
     */
    public function nisnExists(string $nisn): bool
    {
        // Check di tabel registrasi_ulang
        $sql1 = 'SELECT COUNT(*) as cnt FROM ' . $this->table . 'WHERE nisn = :nisn AND deleted_at '
            . 'IS NULL';
        $stmt1 = $this->pdo->prepare($sql1);
        $stmt1->execute([':nisn' => $nisn]);
        $result1 = $stmt1->fetch(PDO::FETCH_ASSOC);

        if (($result1['cnt'] ?? 0) > 0) {
            return true;
        }

        // Check di tabel siswa
        $sql2 = 'SELECT COUNT(*) as cnt FROM siswa WHERE nisn = :nisn AND deleted_at IS NULL';
        $stmt2 = $this->pdo->prepare($sql2);
        $stmt2->execute([':nisn' => $nisn]);
        $result2 = $stmt2->fetch(PDO::FETCH_ASSOC);

        return ($result2['cnt'] ?? 0) > 0;
    }

    /**
     * Check apakah NIS sudah ada
     *
     * @param string $nis
     *
     * @return bool
     */
    public function nisExists(string $nis): bool
    {
        // Check di tabel registrasi_ulang
        $sql1 = 'SELECT COUNT(*) as cnt FROM ' . $this->table . 'WHERE nis = :nis AND deleted_at '
            . 'IS NULL';
        $stmt1 = $this->pdo->prepare($sql1);
        $stmt1->execute([':nis' => $nis]);
        $result1 = $stmt1->fetch(PDO::FETCH_ASSOC);

        if (($result1['cnt'] ?? 0) > 0) {
            return true;
        }

        // Check di tabel siswa
        $sql2 = 'SELECT COUNT(*) as cnt FROM siswa WHERE nis = :nis AND deleted_at IS NULL';
        $stmt2 = $this->pdo->prepare($sql2);
        $stmt2->execute([':nis' => $nis]);
        $result2 = $stmt2->fetch(PDO::FETCH_ASSOC);

        return ($result2['cnt'] ?? 0) > 0;
    }

    /**
     * Generate NISN otomatis (format: 9 digit)
     *
     * @return string
     */
    public function generateNISN(): string
    {
        do {
            // Format: random numeric, bisa mulai dari prefix tahun atau sequence
            $nisn = str_pad((string) random_int(1000000, 9999999), 10, '0', STR_PAD_LEFT);
        } while ($this->nisnExists($nisn));

        return $nisn;
    }

    /**
     * Generate NIS otomatis (format bisa disesuaikan per sekolah)
     *
     * @param int $kelasId
     * @param int $urutanDiKelas Urutan di kelas (1, 2, 3, ...)
     *
     * @return string
     */
    public function generateNIS(int $kelasId, int $urutanDiKelas = 1): string
    {
        // Format: [KelasID][TahunMasuk][Urutan]
        // Contoh: 01.2026.001 (Kelas 01, tahun 2026, urutan 001)
        $tahun = date('Y');
        $nis = str_pad((string) $kelasId, 2, '0', STR_PAD_LEFT)
            . '.'
            . $tahun
            . '.'
            . str_pad((string) $urutanDiKelas, 3, '0', STR_PAD_LEFT);

        // Jika sudah ada, increment urutan
        $counter = $urutanDiKelas;
        while ($this->nisExists($nis)) {
            $counter++;
            $nis = str_pad((string) $kelasId, 2, '0', STR_PAD_LEFT)
                . '.'
                . $tahun
                . '.'
                . str_pad((string) $counter, 3, '0', STR_PAD_LEFT);
        }

        return $nis;
    }

    /**
     * Hitung total registrasi ulang selesai per kelas
     *
     * @param int $kelasId
     *
     * @return int
     */
    public function countByKelas(int $kelasId): int
    {
        $sql = "
            SELECT COUNT(*) as total
            FROM {$this->table}
            WHERE kelas_id = :kelas_id AND status = 'selesai' AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':kelas_id' => $kelasId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    }

    /**
     * Statistik registrasi ulang per status
     *
     * @param int $tahunAjaranId
     *
     * @return array [status => count]
     */
    public function getStatisticByStatus(int $tahunAjaranId): array
    {
        $sql = "
            SELECT ru.status, COUNT(*) as total
            FROM {$this->table} ru
            LEFT JOIN calon_siswa cs ON ru.calon_id = cs.id
            WHERE cs.tahun_ajaran_id = :tahun_ajaran_id AND ru.deleted_at IS NULL
            GROUP BY ru.status
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
