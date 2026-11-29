<?php

/**
 * CalonSiswaModel
 * Model untuk tabel calon_siswa
 *
 * Menangani semua operasi database terkait calon siswa yang mendaftar PPDB
 * - Pendaftaran calon siswa baru
 * - Verifikasi email
 * - Update status pendaftaran
 * - Search & filter calon
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di public/index.php
 * ✓ Semua query via method di class ini
 * ✓ Menggunakan Prepared Statement untuk keamanan
 * ✓ Soft delete support (deleted_at IS NULL filter)
 */

class CalonSiswaModel extends Model
{
    protected string $table = 'calon_siswa';
    protected string $pk = 'id';
    protected bool $softDelete = true;

    /**
     * Cari calon siswa berdasarkan email
     *
     * @param string $email
     *
     * @return array|false
     */
    public function findByEmail(string $email): array|false
    {
        $sql = "SELECT * FROM {$this->table} WHERE email = :email AND deleted_at IS NULL LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Cari calon siswa berdasarkan verification token
     *
     * @param string $token
     *
     * @return array|false
     */
    public function findByVerificationToken(string $token): array|false
    {
        $sql = "
            SELECT * FROM {$this->table}
            WHERE email_verification_token = :token
            AND deleted_at IS NULL
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':token' => $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get semua calon siswa dengan filter tahun ajaran
     *
     * @param int $tahunAjaranId
     * @param string $status Filter status:
     *                           'draft', 'lengkap', 'seleksi', 'diterima', 'ditolak', 'aktif'
     * @param int $page
     * @param int $perPage
     *
     * @return array
     */
    public function getAllByTahunAjaran(
        int $tahunAjaranId,
        string $status = '',
        int $page = 1,
        int $perPage = 20
    ): array {
        $conditions = ['tahun_ajaran_id' => $tahunAjaranId];
        if (!empty($status)) {
            $conditions['status'] = $status;
        }

        return $this->paginate($page, $perPage, $conditions, 'created_at DESC');
    }

    /**
     * Ambil calon yang mendaftar dalam rentang tanggal periode seleksi tertentu.
     */
    public function getAllBySeleksi(
        int $tahunAjaranId,
        string $tanggalMulai,
        string $tanggalSelesai,
        string $status = '',
        int $page = 1,
        int $perPage = 50
    ): array {
        $params = [
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':dari'            => $tanggalMulai,
            ':sampai'          => $tanggalSelesai,
        ];

        $where = "deleted_at IS NULL
                  AND tahun_ajaran_id = :tahun_ajaran_id
                  AND DATE(created_at) BETWEEN :dari AND :sampai";

        if (!empty($status)) {
            $where .= " AND status = :status";
            $params[':status'] = $status;
        }

        // Total
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM {$this->table} WHERE $where");
        $countStmt->execute($params);
        $total    = (int) $countStmt->fetchColumn();
        $lastPage = (int) ceil($total / $perPage) ?: 1;

        // Data
        $offset   = ($page - 1) * $perPage;
        $dataStmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table} WHERE $where
              ORDER BY created_at DESC LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) {
            $dataStmt->bindValue($k, $v);
        }
        $dataStmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $dataStmt->execute();
        $data = $dataStmt->fetchAll(\PDO::FETCH_ASSOC);

        return [
            'data'      => $data,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $lastPage,
        ];
    }

    /**
     * Search calon dalam rentang tanggal periode seleksi tertentu.
     */
    public function searchBySeleksi(
        int $tahunAjaranId,
        string $tanggalMulai,
        string $tanggalSelesai,
        string $keyword,
        int $page = 1,
        int $perPage = 50
    ): array {
        $keyword = trim($keyword);
        if (empty($keyword) || strlen($keyword) < 2) {
            return [];
        }

        $pattern = '%' . $keyword . '%';
        $params  = [
            $pattern,
            $pattern,
            $pattern,
            $pattern,
            $tahunAjaranId,
            $tanggalMulai,
            $tanggalSelesai,
        ];

        $offset = ($page - 1) * $perPage;
        $sql    = "
            SELECT * FROM {$this->table}
            WHERE deleted_at IS NULL
              AND (nama_lengkap LIKE ? OR email LIKE ? OR no_hp LIKE ? OR no_kk LIKE ?)
              AND tahun_ajaran_id = ?
              AND DATE(created_at) BETWEEN ? AND ?
            ORDER BY created_at DESC
            LIMIT " . (int)$offset . ", " . (int)$perPage;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Paginate calon siswa dengan kolom seleksi_nama (JOIN ke seleksi_ppdb via tanggal daftar).
     * Dipakai oleh halaman global /admin/ppdb/calon-siswa.
     */
    public function paginateWithSeleksi(
        int $page = 1,
        int $perPage = 25,
        int $tahunAjaranId = 0,
        string $status = '',
        string $keyword = '',
        int $seleksiId = 0,
        string $jenisBerkasNotVerify = '',
        string $berkasFilter = '',
        string $emailFilter = '',
        string $loginFilter = ''
    ): array {
        $page   = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $where  = ["cs.deleted_at IS NULL"];
        $params = [];

        if ($tahunAjaranId > 0) {
            $where[]                    = "cs.tahun_ajaran_id = :tahun_ajaran_id";
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }
        if (!empty($status)) {
            $where[]           = "cs.status = :status";
            $params[':status'] = $status;
        }
        if (!empty($keyword) && strlen($keyword) >= 2) {
            $where[]        = "(cs.nama_lengkap LIKE :kw1 OR cs.email LIKE :kw2 "
                . "OR cs.no_hp LIKE :kw3 OR cs.no_kk LIKE :kw4)";
            $kw = '%' . $keyword . '%';
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
            $params[':kw4'] = $kw;
        }

        // Filter per periode seleksi: cari tanggal_mulai/selesai dari tabel seleksi_ppdb
        $seleksiJoinType = 'LEFT';
        // Note: $seleksiId dipakai sebagai literal integer di SQL JOIN (bukan named param)
        // untuk menghindari HY093 pada PDO wrapped COUNT query.

        // Filter untuk berkas jenis tidak terverifikasi
        if (!empty($jenisBerkasNotVerify)) {
            $where[] = "EXISTS (
                SELECT 1 FROM berkas_calon b
                WHERE b.calon_id = cs.id
                  AND b.jenis_berkas = :jenis_berkas_nv
                  AND b.status != 'verified'
                  AND b.deleted_at IS NULL
            )";
            $params[':jenis_berkas_nv'] = $jenisBerkasNotVerify;
        }

        $jenisWajib = "'ijazah','akta_kelahiran','rapor','kk','ktp_ortu'";
        $jumlahWajib = 5;
        if ($berkasFilter === 'incomplete') {
                $where[] = "cs.email_verified_at IS NOT NULL";
                $where[] = "cs.id NOT IN (
                        SELECT calon_id
                        FROM berkas_calon
                        WHERE jenis_berkas IN ($jenisWajib)
                            AND status = 'verified'
                            AND deleted_at IS NULL
                        GROUP BY calon_id
                        HAVING COUNT(DISTINCT jenis_berkas) = $jumlahWajib
                )";
        } elseif ($berkasFilter === 'uploaded_not_verified') {
                $where[] = "cs.email_verified_at IS NOT NULL";
                $where[] = "cs.id IN (
                        SELECT calon_id
                        FROM berkas_calon
                        WHERE jenis_berkas IN ($jenisWajib)
                            AND deleted_at IS NULL
                        GROUP BY calon_id
                        HAVING COUNT(DISTINCT jenis_berkas) = $jumlahWajib
                )";
                $where[] = "cs.id NOT IN (
                        SELECT calon_id
                        FROM berkas_calon
                        WHERE jenis_berkas IN ($jenisWajib)
                            AND status = 'verified'
                            AND deleted_at IS NULL
                        GROUP BY calon_id
                        HAVING COUNT(DISTINCT jenis_berkas) = $jumlahWajib
                )";
        }

        if ($emailFilter === 'unverified') {
            $where[] = "cs.email_verified_at IS NULL";
        }

        if ($loginFilter === 'never_login') {
            $where[] = "cs.id NOT IN (
                SELECT DISTINCT calon_id
                FROM berkas_calon
                WHERE deleted_at IS NULL
            )";
        }

        $whereStr = implode(' AND ', $where);

        if ($seleksiId > 0) {
            // Untuk periode terpilih, sertakan calon yang terhubung lewat hasil_seleksi
            // agar data penawaran/duplikasi antarseleksi juga muncul di daftar calon.
            // Gunakan literal integer (sudah di-cast) di JOIN ON untuk menghindari HY093.
            $sid = (int)$seleksiId;
            $joinSql = "
                SELECT cs.*,
                       sp_filter.id   AS seleksi_id,
                       sp_filter.nama AS seleksi_nama
                FROM {$this->table} cs
                INNER JOIN seleksi_ppdb sp_filter
                        ON sp_filter.id = {$sid}
                LEFT JOIN hasil_seleksi hs_filter
                        ON hs_filter.calon_id = cs.id
                       AND hs_filter.seleksi_id = {$sid}
                WHERE $whereStr
                  AND (
                        DATE(cs.created_at) BETWEEN sp_filter.tanggal_mulai
                            AND sp_filter.tanggal_selesai
                        OR hs_filter.id IS NOT NULL
                  )
            ";
        } else {
            $joinSql = "
                SELECT cs.*,
                       sp_filter.id   AS seleksi_id,
                       sp_filter.nama AS seleksi_nama
                FROM {$this->table} cs
                {$seleksiJoinType} JOIN seleksi_ppdb sp_filter
                       ON sp_filter.tahun_ajaran_id = cs.tahun_ajaran_id
                      AND DATE(cs.created_at) BETWEEN sp_filter.tanggal_mulai
                          AND sp_filter.tanggal_selesai
                WHERE $whereStr
            ";
        }

        // count
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM ({$joinSql}) _c");
        $countStmt->execute($params);
        $total    = (int) $countStmt->fetchColumn();
        $lastPage = (int) ceil($total / $perPage) ?: 1;

        // data
        $dataStmt = $this->pdo->prepare(
            $joinSql . " ORDER BY cs.created_at DESC LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) {
            $dataStmt->bindValue($k, $v);
        }
        $dataStmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $dataStmt->execute();

        return [
            'data'      => $dataStmt->fetchAll(\PDO::FETCH_ASSOC),
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $lastPage,
        ];
    }

    /**
     * Hitung total calon siswa per tahun ajaran
     *
     * @param int $tahunAjaranId
     * @param string $status (optional)
     *
     * @return int
     */
    public function countByTahunAjaran(int $tahunAjaranId, string $status = ''): int
    {
        $conditions = ['tahun_ajaran_id' => $tahunAjaranId];
        if (!empty($status)) {
            $conditions['status'] = $status;
        }
        return $this->count($conditions);
    }

    /**
     * Hitung calon yang mendaftar dalam rentang tanggal periode seleksi.
     */
    public function countBySeleksi(
        int $tahunAjaranId,
        string $tanggalMulai,
        string $tanggalSelesai,
        string $status = ''
    ): int {
        $params = [
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':dari'            => $tanggalMulai,
            ':sampai'          => $tanggalSelesai,
        ];
        $extra = '';
        if (!empty($status)) {
            $extra = ' AND status = :status';
            $params[':status'] = $status;
        }
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM {$this->table}
             WHERE deleted_at IS NULL
               AND tahun_ajaran_id = :tahun_ajaran_id
               AND DATE(created_at) BETWEEN :dari AND :sampai
               $extra"
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Statistik per-status calon dalam rentang tanggal periode seleksi.
     */
    public function getStatisticBySeleksi(
        int $tahunAjaranId,
        string $tanggalMulai,
        string $tanggalSelesai
    ): array {
        $stmt = $this->pdo->prepare(
            "SELECT status, COUNT(*) as total
             FROM {$this->table}
             WHERE deleted_at IS NULL
               AND tahun_ajaran_id = :tahun_ajaran_id
               AND DATE(created_at) BETWEEN :dari AND :sampai
             GROUP BY status"
        );
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':dari'            => $tanggalMulai,
            ':sampai'          => $tanggalSelesai,
        ]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * Search calon siswa berdasarkan nama, email, no_hp, nisn
     *
     * @param int $tahunAjaranId (0 = all tahun ajaran)
     * @param string $keyword
     * @param int $page
     * @param int $perPage
     *
     * @return array
     */
    public function search(
        int $tahunAjaranId,
        string $keyword,
        int $page = 1,
        int $perPage = 20
    ): array {
        $keyword = trim($keyword);
        if (empty($keyword) || strlen($keyword) < 2) {
            return [];
        }

        $searchPattern = '%' . $keyword . '%';
        $offset = ($page - 1) * $perPage;

        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE deleted_at IS NULL
              AND (
                nama_lengkap LIKE ?
                OR email LIKE ?
                OR no_hp LIKE ?
                OR no_kk LIKE ?
              )
        ";

        $params = [
            $searchPattern,
            $searchPattern,
            $searchPattern,
            $searchPattern,
        ];

        // Add tahun_ajaran_id filter if provided
        if (!empty($tahunAjaranId)) {
            $sql .= " AND tahun_ajaran_id = ? ";
            $params[] = $tahunAjaranId;
        }

        // Use integer concatenation for LIMIT (safe since they're integers)
        $sql .= " ORDER BY created_at DESC LIMIT " . (int)$offset . ", " . (int)$perPage;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verify email calon siswa
     *
     * @param int $calonId
     *
     * @return bool
     */
    public function verifyEmail(int $calonId): bool
    {
        $sql = "UPDATE {$this->table}
            SET email_verified_at = NOW(), status = 'lengkap'
            WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $calonId]);
    }

    /**
     * Update status pendaftaran calon
     *
     * @param int $calonId
     * @param string $status
     * @param string|null $catatan
     *
     * @return bool
     */
    public function updateStatus(int $calonId, string $status, ?string $catatan = null): bool
    {
        $sql = "UPDATE {$this->table} SET status = :status WHERE id = :id AND deleted_at IS NULL";
        $params = [':status' => $status, ':id' => $calonId];

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Update status pembayaran
     *
     * @param int $calonId
     * @param string $statusPembayaran 'belum', 'lunas', 'gratis'
     *
     * @return bool
     */
    public function updateStatusPembayaran(int $calonId, string $statusPembayaran): bool
    {
        $sql = "UPDATE {$this->table}
            SET status_pembayaran = :status
            WHERE id = :id AND deleted_at IS NULL";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':status' => $statusPembayaran, ':id' => $calonId]);
    }

    /**
     * Store email verification token
     *
     * @param int $calonId
     * @param string $token Verification token
     *
     * @return bool
     */
    public function storeVerificationToken(int $calonId, string $token): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET email_verification_token = :token,
                email_verified_at = NULL
            WHERE id = :id AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':token' => $token,
            ':id' => $calonId
        ]);
    }

    /**
     * Mark email as verified
     *
     * @param int $calonId
     *
     * @return bool
     */
    public function markEmailVerified(int $calonId): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET email_verified_at = NOW(),
                email_verification_token = NULL,
                status = CASE
                    WHEN status = 'draft' THEN 'lengkap'
                    ELSE status
                END
            WHERE id = :id AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $calonId]);
    }

    /**
     * Get calon siswa dengan join ke tahun ajaran
     *
     * @param int $calonId
     *
     * @return array|false
     */
    public function getWithTahunAjaran(int $calonId): array|false
    {
        $sql = "
            SELECT
                cs.*,
                ta.tahun,
                ta.semester,
                ta.is_active
            FROM {$this->table} cs
            LEFT JOIN tahun_ajaran ta ON cs.tahun_ajaran_id = ta.id
            WHERE cs.id = :id AND cs.deleted_at IS NULL
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $calonId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Ambil periode seleksi yang memuat tanggal daftar calon.
     * Dipakai untuk guard akses role panitia pada detail/edit data calon.
     */
    public function getSeleksiByCalonId(int $calonId): array|false
    {
        $sql = "
            SELECT
                sp.id,
                sp.nama,
                sp.tahun_ajaran_id,
                sp.tanggal_mulai,
                sp.tanggal_selesai,
                sp.status
            FROM {$this->table} cs
            INNER JOIN seleksi_ppdb sp
                    ON sp.tahun_ajaran_id = cs.tahun_ajaran_id
                   AND DATE(cs.created_at) BETWEEN sp.tanggal_mulai AND sp.tanggal_selesai
            WHERE cs.id = :calon_id
              AND cs.deleted_at IS NULL
            ORDER BY sp.tanggal_mulai DESC, sp.created_at DESC
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Statistik calon siswa per status
     *
     * @param int $tahunAjaranId
     *
     * @return array [status => count]
     */
    public function getStatisticByStatus(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "
            SELECT status, COUNT(*) as total
            FROM {$this->table}
            WHERE tahun_ajaran_id = :tahun_ajaran_id AND deleted_at IS NULL
              AND DATE(created_at) >= COALESCE(:tanggal_mulai, DATE(created_at))
              AND DATE(created_at) <= COALESCE(:tanggal_selesai, DATE(created_at))
            GROUP BY status
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * Statistik calon siswa per status dengan breakdown gender.
     *
     * @param int $tahunAjaranId
     * @param string $status
     *
     * @return array ['total' => int, 'laki' => int, 'perempuan' => int]
     */
    public function getAnalyticsByStatus(
        int $tahunAjaranId,
        string $status,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) as laki,
                SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) as perempuan
            FROM {$this->table}
            WHERE tahun_ajaran_id = :tahun_ajaran_id
              AND status = :status
              AND deleted_at IS NULL
              AND DATE(created_at) >= COALESCE(:tanggal_mulai, DATE(created_at))
              AND DATE(created_at) <= COALESCE(:tanggal_selesai, DATE(created_at))
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':status' => $status,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int)($result['total'] ?? 0),
            'laki' => (int)($result['laki'] ?? 0),
            'perempuan' => (int)($result['perempuan'] ?? 0),
        ];
    }

    /**
     * Get calon diterima (untuk registrasi ulang)
     *
     * @param int $tahunAjaranId
     * @param int $page
     * @param int $perPage
     *
     * @return array
     */
    public function getDiterimaForRegistration(
        int $tahunAjaranId,
        int $page = 1,
        int $perPage = 20
    ): array {
        $conditions = [
            'tahun_ajaran_id' => $tahunAjaranId,
            'status' => 'diterima',
            'status_pembayaran' => 'lunas', // Harus sudah lunas pembayaran
        ];

        return $this->paginate($page, $perPage, $conditions, 'created_at ASC');
    }

    /**
     * ═══════════════════════════════════════════════════════════════════════════
     * ANALYTICS QUERIES — untuk Dashboard PPDB
     * ═══════════════════════════════════════════════════════════════════════════
     */

    /**
     * Jumlah pendaftar unik dengan breakdown gender
     *
     * @param int $tahunAjaranId
     *
     * @return array ['total' => int, 'laki' => int, 'perempuan' => int]
     */
    public function getAnalyticsRegistrants(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) as laki,
                SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) as perempuan
            FROM {$this->table}
            WHERE tahun_ajaran_id = :tahun_ajaran_id AND deleted_at IS NULL
              AND DATE(created_at) >= COALESCE(:tanggal_mulai, DATE(created_at))
              AND DATE(created_at) <= COALESCE(:tanggal_selesai, DATE(created_at))
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int)($result['total'] ?? 0),
            'laki' => (int)($result['laki'] ?? 0),
            'perempuan' => (int)($result['perempuan'] ?? 0),
        ];
    }

    /**
     * Jumlah pendaftar verified email dengan breakdown gender
     *
     * @param int $tahunAjaranId
     *
     * @return array ['total' => int, 'laki' => int, 'perempuan' => int]
     */
    public function getAnalyticsVerified(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "
            SELECT
                COUNT(*) as total,
                SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) as laki,
                SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) as perempuan
            FROM {$this->table}
            WHERE tahun_ajaran_id = :tahun_ajaran_id
              AND email_verified_at IS NOT NULL
              AND deleted_at IS NULL
                            AND DATE(created_at) >= COALESCE(:tanggal_mulai, DATE(created_at))
                            AND DATE(created_at) <= COALESCE(:tanggal_selesai, DATE(created_at))
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int)($result['total'] ?? 0),
            'laki' => (int)($result['laki'] ?? 0),
            'perempuan' => (int)($result['perempuan'] ?? 0),
        ];
    }

    /**
     * Jumlah pendaftar yang aktif (telah upload berkas) dengan breakdown gender
     * Menunjukkan calon yang telah login dan melakukan aksi setelah registrasi
     *
     * @param int $tahunAjaranId
     *
     * @return array ['total' => int, 'laki' => int, 'perempuan' => int]
     */
    public function getAnalyticsWithLogin(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "
            SELECT
                COUNT(DISTINCT cs.id) as total,
                SUM(CASE WHEN cs.jenis_kelamin = 'L' THEN 1 ELSE 0 END) as laki,
                SUM(CASE WHEN cs.jenis_kelamin = 'P' THEN 1 ELSE 0 END) as perempuan
            FROM {$this->table} cs
            WHERE cs.id IN (
                SELECT DISTINCT bc.calon_id
                FROM berkas_calon bc
                WHERE bc.deleted_at IS NULL
            )
            AND cs.tahun_ajaran_id = :tahun_ajaran_id
            AND cs.deleted_at IS NULL
            AND DATE(cs.created_at) >= COALESCE(:tanggal_mulai, DATE(cs.created_at))
            AND DATE(cs.created_at) <= COALESCE(:tanggal_selesai, DATE(cs.created_at))
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total' => (int)($result['total'] ?? 0),
            'laki' => (int)($result['laki'] ?? 0),
            'perempuan' => (int)($result['perempuan'] ?? 0),
        ];
    }

    /**
     * Jumlah pengunjung unik (proxy: total calon) untuk periode PPDB terpilih.
     *
     * @return int
     */
    public function getUniqueVisitors(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): int {
        $sql = "
            SELECT COUNT(*) as total
            FROM calon_siswa
            WHERE deleted_at IS NULL
              AND tahun_ajaran_id = :tahun_ajaran_id
              AND DATE(created_at) >= COALESCE(:tanggal_mulai, DATE(created_at))
              AND DATE(created_at) <= COALESCE(:tanggal_selesai, DATE(created_at))
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return (int)($result['total'] ?? 0);
    }

    /**
     * Daily trend: Jumlah pendaftar unik per hari selama masa pendaftaran
     *
     * @param int $tahunAjaranId
     *
     * @return array Array dengan keys: dates[], registrants[], verified[], with_login[]
     */
    public function getDailyAnalyticsTrend(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "
            SELECT
                DATE(created_at) as tgl,
                COUNT(*) as daily_count,
                SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END) as verified_count,
                SUM(CASE WHEN id IN (
                    SELECT DISTINCT calon_id FROM berkas_calon WHERE deleted_at IS NULL
                ) THEN 1 ELSE 0 END) as active_count
            FROM {$this->table}
                        WHERE tahun_ajaran_id = :tahun_ajaran_id AND deleted_at IS NULL
                            AND DATE(created_at) >= COALESCE(:tanggal_mulai, DATE(created_at))
                            AND DATE(created_at) <= COALESCE(:tanggal_selesai, DATE(created_at))
            GROUP BY DATE(created_at)
            ORDER BY DATE(created_at) ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Transform to cumulative counts for trend visualization
        $dates = [];
        $registrants = [];
        $verified = [];
        $active = [];

        $totalReg = 0;
        $totalVer = 0;
        $totalAct = 0;

        foreach ($rows as $row) {
            $dates[] = $row['tgl'];
            $totalReg += (int)$row['daily_count'];
            $totalVer += (int)$row['verified_count'];
            $totalAct += (int)$row['active_count'];

            $registrants[] = $totalReg;
            $verified[] = $totalVer;
            $active[] = $totalAct;
        }

        return [
            'dates' => $dates,
            'registrants' => $registrants,
            'verified' => $verified,
            'with_login' => $active,
        ];
    }

    /**
     * Daily breakdown: Pendaftar per hari (tidak kumulatif)
     *
     * @param int $tahunAjaranId
     *
     * @return array Array dengan keys: dates[], daily_counts[]
     */
    public function getDailyRegistrants(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $sql = "
            SELECT
                DATE(created_at) as tgl,
                jenis_kelamin,
                COUNT(*) as cnt
            FROM {$this->table}
                        WHERE tahun_ajaran_id = :tahun_ajaran_id AND deleted_at IS NULL
                            AND DATE(created_at) >= COALESCE(:tanggal_mulai, DATE(created_at))
                            AND DATE(created_at) <= COALESCE(:tanggal_selesai, DATE(created_at))
            GROUP BY DATE(created_at), jenis_kelamin
            ORDER BY DATE(created_at) ASC, jenis_kelamin ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $dates = [];
        $laki = [];
        $perempuan = [];
        $datesMap = [];

        // Build a map of dates and counts by gender
        foreach ($rows as $row) {
            $tgl = $row['tgl'];
            if (!isset($datesMap[$tgl])) {
                $datesMap[$tgl] = ['L' => 0, 'P' => 0];
            }
            $datesMap[$tgl][$row['jenis_kelamin']] = (int)$row['cnt'];
        }

        // Convert map to arrays
        foreach ($datesMap as $tgl => $counts) {
            $dates[] = $tgl;
            $laki[] = $counts['L'] ?? 0;
            $perempuan[] = $counts['P'] ?? 0;
        }

        return [
            'dates' => $dates,
            'counts' => array_map(fn ($l, $p) => $l + $p, $laki, $perempuan),
            'laki' => $laki,
            'perempuan' => $perempuan
        ];
    }

    /**
     * Distribusi pendaftar per provinsi lahir, dengan breakdown jenis kelamin
     *
     * @param int $tahunAjaranId (0 = semua tahun ajaran)
     *
     * @return array [{provinsi, total, laki, perempuan}] ordered by total DESC
     */
    public function getDistribusiProvinsi(
        int $tahunAjaranId = 0,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $where  = "deleted_at IS NULL AND provinsi_lahir IS NOT NULL AND provinsi_lahir <> ''";
        $params = [];

        if ($tahunAjaranId > 0) {
            $where   .= ' AND tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }
        if ($tanggalMulai !== null && $tanggalSelesai !== null) {
            $where .= ' AND DATE(created_at) BETWEEN :tanggal_mulai AND :tanggal_selesai';
            $params[':tanggal_mulai'] = $tanggalMulai;
            $params[':tanggal_selesai'] = $tanggalSelesai;
        }

        $stmt = $this->pdo->prepare("
            SELECT
                provinsi_lahir AS provinsi,
                COUNT(*) AS total,
                SUM(jenis_kelamin = 'L') AS laki,
                SUM(jenis_kelamin = 'P') AS perempuan
            FROM {$this->table}
            WHERE {$where}
            GROUP BY provinsi_lahir
            ORDER BY total DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Distribusi pendaftar per kabupaten lahir, dengan breakdown jenis kelamin
     *
     * @param int $tahunAjaranId (0 = semua tahun ajaran)
     *
     * @return array [{kabupaten, provinsi, total, laki, perempuan}] ordered by total DESC
     */
    public function getDistribusiKabupatenLahir(
        int $tahunAjaranId = 0,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $where  = "deleted_at IS NULL AND kota_lahir IS NOT NULL AND kota_lahir <> ''";
        $params = [];

        if ($tahunAjaranId > 0) {
            $where   .= ' AND tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }
        if ($tanggalMulai !== null && $tanggalSelesai !== null) {
            $where .= ' AND DATE(created_at) BETWEEN :tanggal_mulai AND :tanggal_selesai';
            $params[':tanggal_mulai'] = $tanggalMulai;
            $params[':tanggal_selesai'] = $tanggalSelesai;
        }

        $stmt = $this->pdo->prepare("
            SELECT
                kota_lahir      AS kabupaten,
                provinsi_lahir  AS provinsi,
                COUNT(*) AS total,
                SUM(jenis_kelamin = 'L') AS laki,
                SUM(jenis_kelamin = 'P') AS perempuan
            FROM {$this->table}
            WHERE {$where}
            GROUP BY kota_lahir, provinsi_lahir
            ORDER BY total DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Distribusi pendaftar per provinsi domisili, dengan breakdown jenis kelamin
     *
     * @param int $tahunAjaranId (0 = semua tahun ajaran)
     *
     * @return array [{provinsi, total, laki, perempuan}] ordered by total DESC
     */
    public function getDistribusiProvinsiDomisili(
        int $tahunAjaranId = 0,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $where  = "deleted_at IS NULL AND provinsi_domisili IS NOT NULL
            AND provinsi_domisili <> ''";
        $params = [];

        if ($tahunAjaranId > 0) {
            $where   .= ' AND tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }
        if ($tanggalMulai !== null && $tanggalSelesai !== null) {
            $where .= ' AND DATE(created_at) BETWEEN :tanggal_mulai AND :tanggal_selesai';
            $params[':tanggal_mulai'] = $tanggalMulai;
            $params[':tanggal_selesai'] = $tanggalSelesai;
        }

        $stmt = $this->pdo->prepare("
            SELECT
                provinsi_domisili AS provinsi,
                COUNT(*) AS total,
                SUM(jenis_kelamin = 'L') AS laki,
                SUM(jenis_kelamin = 'P') AS perempuan
            FROM {$this->table}
            WHERE {$where}
            GROUP BY provinsi_domisili
            ORDER BY total DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Distribusi pendaftar per kecamatan domisili, dengan breakdown jenis kelamin
     *
     * @param int $tahunAjaranId (0 = semua tahun ajaran)
     *
     * @return array [{kecamatan, kota, total, laki, perempuan}] ordered by total DESC
     */
    public function getDistribusiKecamatanDomisili(
        int $tahunAjaranId = 0,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $where  = "deleted_at IS NULL AND kecamatan_domisili IS NOT NULL
            AND kecamatan_domisili <> ''";
        $params = [];

        if ($tahunAjaranId > 0) {
            $where   .= ' AND tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }
        if ($tanggalMulai !== null && $tanggalSelesai !== null) {
            $where .= ' AND DATE(created_at) BETWEEN :tanggal_mulai AND :tanggal_selesai';
            $params[':tanggal_mulai'] = $tanggalMulai;
            $params[':tanggal_selesai'] = $tanggalSelesai;
        }

        $stmt = $this->pdo->prepare("
            SELECT
                kecamatan_domisili AS kecamatan,
                kota_domisili      AS kota,
                COUNT(*)           AS total,
                SUM(jenis_kelamin = 'L') AS laki,
                SUM(jenis_kelamin = 'P') AS perempuan
            FROM {$this->table}
            WHERE {$where}
            GROUP BY kecamatan_domisili, kota_domisili
            ORDER BY total DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil koordinat domisili individual per pendaftar (yang memiliki lat/lon).
     */
    public function getDomisiliCoordinates(
        int $tahunAjaranId = 0,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $where  = "deleted_at IS NULL
                   AND lat_domisili IS NOT NULL AND lat_domisili <> 0
                   AND lon_domisili IS NOT NULL AND lon_domisili <> 0";
        $params = [];

        if ($tahunAjaranId > 0) {
            $where .= ' AND tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }
        if ($tanggalMulai !== null && $tanggalSelesai !== null) {
            $where .= ' AND DATE(created_at) BETWEEN :tanggal_mulai AND :tanggal_selesai';
            $params[':tanggal_mulai'] = $tanggalMulai;
            $params[':tanggal_selesai'] = $tanggalSelesai;
        }

        $stmt = $this->pdo->prepare("
            SELECT id, nama_lengkap, lat_domisili, lon_domisili,
                   desa_domisili, kecamatan_domisili, kota_domisili, provinsi_domisili
            FROM {$this->table}
            WHERE {$where}
            ORDER BY id
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
