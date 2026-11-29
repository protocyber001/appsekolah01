<?php

/**
 * BerkasModel
 * Model untuk tabel berkas_calon
 *
 * Menangani semua operasi database terkait dokumen/berkas calon siswa:
 * - Upload berkas calon
 * - Verifikasi berkas oleh admin
 * - Get berkas per calon
 * - Delete berkas
 */

class BerkasModel extends Model
{
    protected string $table = 'berkas_calon';
    protected string $pk = 'id';
    protected bool $softDelete = true;

    /**
     * Get semua berkas calon
     *
     * @param int $calonId
     *
     * @return array
     */
    public function getByCalonId(int $calonId): array
    {
        $sql = "
            SELECT b.*,
                   u.nama_lengkap AS verified_by_nama
            FROM {$this->table} b
            LEFT JOIN users u ON u.id = b.verified_by AND u.deleted_at IS NULL
            WHERE b.calon_id = :calon_id AND b.deleted_at IS NULL
            ORDER BY b.jenis_berkas ASC, b.uploaded_at DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Cari berkas spesifik calon
     *
     * @param int $calonId
     * @param string $jenisBerkas
     *
     * @return array|false
     */
    public function findByJenis(int $calonId, string $jenisBerkas): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE calon_id = :calon_id
              AND jenis_berkas = :jenis_berkas
              AND deleted_at IS NULL
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId, ':jenis_berkas' => $jenisBerkas]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Hitung jumlah berkas per jenis
     *
     * @param int $calonId
     *
     * @return array [jenis_berkas => count]
     */
    public function countByJenis(int $calonId): array
    {
        $sql = "
            SELECT jenis_berkas, COUNT(*) as total, GROUP_CONCAT(status) as statuses
            FROM {$this->table}
            WHERE calon_id = :calon_id AND deleted_at IS NULL
            GROUP BY jenis_berkas
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * Verify berkas (marking as verified)
     *
     * @param int $berkasId
     * @param int $verifiedById User ID yang verifikasi
     * @param string|null $catatan Catatan jika ada
     *
     * @return bool
     */
    public function verify(int $berkasId, int $verifiedById, ?string $catatan = null): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET status = 'verified',
                verified_at = NOW(),
                verified_by = :verified_by,
                catatan = :catatan
            WHERE id = :id AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id' => $berkasId,
            ':verified_by' => $verifiedById,
            ':catatan' => $catatan,
        ]);
    }

    /**
     * Reject berkas dengan catatan alasan penolakan
     *
     * @param int $berkasId
     * @param int $rejectedById
     * @param string $alasan Alasan penolakan
     *
     * @return bool
     */
    public function reject(int $berkasId, int $rejectedById, string $alasan): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET status = 'rejected',
                verified_at = NOW(),
                verified_by = :verified_by,
                catatan = :catatan
            WHERE id = :id AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id' => $berkasId,
            ':verified_by' => $rejectedById,
            ':catatan' => $alasan,
        ]);
    }

    /**
     * Get berkas dengan status tertentu per calon
     *
     * @param int $calonId
     * @param string $status 'pending', 'verified', 'rejected'
     *
     * @return array
     */
    public function getByStatus(int $calonId, string $status): array
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE calon_id = :calon_id AND status = :status AND deleted_at IS NULL
            ORDER BY uploaded_at DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId, ':status' => $status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Hitung berkas verified (kelengkapan dokumen)
     *
     * @param int $calonId
     *
     * @return int
     */
    public function countVerified(int $calonId): int
    {
        $sql = "
            SELECT COUNT(*) as total
            FROM {$this->table}
            WHERE calon_id = :calon_id AND status = 'verified' AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    }

    /**
     * Check kelengkapan dokumen (minimum berkas tertentu harus verified)
     *
     * @param int $calonId
     * @param array $jenisWajib List jenis berkas yang wajib ada
     *
     * @return bool true jika semua berkas wajib verified
     */
    public function isLengkap(int $calonId, array $jenisWajib = []): bool
    {
        if (empty($jenisWajib)) {
            // Default berkas yang wajib
            $jenisWajib = ['ijazah', 'akta_kelahiran', 'rapor'];
        }

        foreach ($jenisWajib as $jenis) {
            $sql = "
                SELECT COUNT(*) as total
                FROM {$this->table}
                WHERE calon_id = :calon_id
                  AND jenis_berkas = :jenis
                  AND status = 'verified'
                  AND deleted_at IS NULL
            ";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':calon_id' => $calonId, ':jenis' => $jenis]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if (($result['total'] ?? 0) === 0) {
                return false; // Berkas wajib tidak lengkap
            }
        }

        return true;
    }

    /**
     * Get berkas dengan join ke calon_siswa
     *
     * @param int $berkasId
     *
     * @return array|false
     */
    public function getWithCalonData(int $berkasId): array|false
    {
        $sql = "
            SELECT
                b.*,
                c.nama_lengkap,
                c.email,
                c.tahun_ajaran_id,
                c.status AS calon_status
            FROM {$this->table} b
            LEFT JOIN calon_siswa c ON b.calon_id = c.id
            WHERE b.id = :id AND b.deleted_at IS NULL
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $berkasId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Hitung total berkas pending verifikasi per tahun ajaran
     *
     * @param int $tahunAjaranId
     *
     * @return int
     */
    public function countPendingVerification(int $tahunAjaranId): int
    {
        $sql = "
            SELECT COUNT(*) as total
            FROM {$this->table} b
            JOIN calon_siswa c ON b.calon_id = c.id
            WHERE c.tahun_ajaran_id = :tahun_ajaran_id
              AND b.status = 'pending'
              AND b.deleted_at IS NULL
              AND c.deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    }

    /**
     * Override delete() — deleted_by di-set NULL karena calon_siswa bukan user di tabel users.
     * FK berkas_calon.deleted_by → users.id akan gagal jika session user adalah calon_siswa.
     */
    public function delete(int $id): bool
    {
        // Cek apakah session user ada di tabel users (bisa saja calon_siswa)
        $sessionUserId = $_SESSION['user']['id'] ?? null;
        $role          = $_SESSION['user']['role'] ?? '';

        // calon_siswa tidak ada di tabel users — gunakan NULL untuk deleted_by
        $deletedBy = in_array($role, ['admin', 'guru', 'siswa', 'ortu'], true)
            ? $sessionUserId
            : null;

        $sql = "UPDATE {$this->table}
                SET deleted_at = NOW(),
                    deleted_by = :deleted_by
                WHERE {$this->pk} = :id
                AND deleted_at IS NULL";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id, ':deleted_by' => $deletedBy]);
    }

    /**
     * ═══════════════════════════════════════════════════════════════════════════
     * ANALYTICS QUERIES — untuk Dashboard PPDB
     * ═══════════════════════════════════════════════════════════════════════════
     */

    /**
     * Jumlah calon dengan berkas belum lengkap breakdown gender
     * Hanya menghitung calon yang sudah terverifikasi email untuk analisis
     *
     * @param int $tahunAjaranId
     * @param array $jenisWajib Jenis berkas yang wajib
     *                           (default: ijazah, akta_kelahiran, rapor, kk, ktp_ortu)
     *
     * @return array ['total' => int, 'laki' => int, 'perempuan' => int]
     */
    public function getAnalyticsIncompleteBerkas(
        int $tahunAjaranId,
        array $jenisWajib = [],
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        if (empty($jenisWajib)) {
            $jenisWajib = ['ijazah', 'akta_kelahiran', 'rapor', 'kk', 'ktp_ortu'];
        }

        // Build IN clause with proper quotes
        $jenisStr = implode("','", array_map(fn ($x) => addslashes($x), $jenisWajib));

        $sql = "
            SELECT
                COUNT(DISTINCT cs.id) as total,
                COALESCE(SUM(CASE WHEN cs.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) as laki,
                COALESCE(SUM(CASE WHEN cs.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) as perempuan
            FROM calon_siswa cs
            WHERE cs.tahun_ajaran_id = :tahun_ajaran_id
              AND cs.email_verified_at IS NOT NULL
              AND cs.deleted_at IS NULL
              AND DATE(cs.created_at) >= COALESCE(:tanggal_mulai, DATE(cs.created_at))
              AND DATE(cs.created_at) <= COALESCE(:tanggal_selesai, DATE(cs.created_at))
              AND cs.id NOT IN (
                SELECT DISTINCT calon_id
                FROM {$this->table}
                WHERE jenis_berkas IN ('$jenisStr')
                  AND status = 'verified'
                  AND deleted_at IS NULL
                GROUP BY calon_id
                HAVING COUNT(DISTINCT jenis_berkas) = " . count($jenisWajib) . "
              )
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
     * Jumlah calon yang sudah upload semua berkas TAPI belum semua terverifikasi
     * = calon dengan semua jenis terupload (status apapun) minus yang sudah fully verified
     *
     * @param int $tahunAjaranId
     * @param array $jenisWajib Jenis berkas yang wajib
     *
     * @return array ['total' => int, 'laki' => int, 'perempuan' => int]
     */
    public function getAnalyticsUploadedNotVerified(
        int $tahunAjaranId,
        array $jenisWajib = [],
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        if (empty($jenisWajib)) {
            $jenisWajib = ['ijazah', 'akta_kelahiran', 'rapor', 'kk', 'ktp_ortu'];
        }

        $jenisStr   = implode("','", array_map(fn($x) => addslashes($x), $jenisWajib));
        $jenisCount = count($jenisWajib);

        $sql = "
            SELECT
                COUNT(DISTINCT cs.id) as total,
                COALESCE(SUM(CASE WHEN cs.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) as laki,
                COALESCE(SUM(CASE WHEN cs.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) as perempuan
            FROM calon_siswa cs
            WHERE cs.tahun_ajaran_id = :tahun_ajaran_id
              AND cs.email_verified_at IS NOT NULL
              AND cs.deleted_at IS NULL
              AND DATE(cs.created_at) >= COALESCE(:tanggal_mulai, DATE(cs.created_at))
              AND DATE(cs.created_at) <= COALESCE(:tanggal_selesai, DATE(cs.created_at))
              AND cs.id IN (
                  -- sudah upload semua jenis (status apapun)
                  SELECT calon_id
                  FROM {$this->table}
                  WHERE jenis_berkas IN ('$jenisStr')
                    AND deleted_at IS NULL
                  GROUP BY calon_id
                  HAVING COUNT(DISTINCT jenis_berkas) = $jenisCount
              )
              AND cs.id NOT IN (
                  -- belum fully verified
                  SELECT calon_id
                  FROM {$this->table}
                  WHERE jenis_berkas IN ('$jenisStr')
                    AND status = 'verified'
                    AND deleted_at IS NULL
                  GROUP BY calon_id
                  HAVING COUNT(DISTINCT jenis_berkas) = $jenisCount
              )
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total'     => (int)($result['total'] ?? 0),
            'laki'      => (int)($result['laki'] ?? 0),
            'perempuan' => (int)($result['perempuan'] ?? 0),
        ];
    }

    /**
     * Jumlah calon dengan berkas lengkap breakdown gender
     * Hanya menghitung calon yang sudah terverifikasi email untuk analisis
     *
     * @param int $tahunAjaranId
     * @param array $jenisWajib Jenis berkas yang wajib
     *
     * @return array ['total' => int, 'laki' => int, 'perempuan' => int]
     */
    public function getAnalyticsCompleteBerkas(
        int $tahunAjaranId,
        array $jenisWajib = [],
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        if (empty($jenisWajib)) {
            $jenisWajib = ['ijazah', 'akta_kelahiran', 'rapor', 'kk', 'ktp_ortu'];
        }

        // Build IN clause with proper quotes
        $jenisStr = implode("','", array_map(fn ($x) => addslashes($x), $jenisWajib));

        $sql = "
            SELECT
                COUNT(DISTINCT cs.id) as total,
                COALESCE(SUM(CASE WHEN cs.jenis_kelamin = 'L' THEN 1 ELSE 0 END), 0) as laki,
                COALESCE(SUM(CASE WHEN cs.jenis_kelamin = 'P' THEN 1 ELSE 0 END), 0) as perempuan
            FROM calon_siswa cs
            WHERE cs.tahun_ajaran_id = :tahun_ajaran_id
              AND cs.email_verified_at IS NOT NULL
              AND cs.deleted_at IS NULL
              AND DATE(cs.created_at) >= COALESCE(:tanggal_mulai, DATE(cs.created_at))
              AND DATE(cs.created_at) <= COALESCE(:tanggal_selesai, DATE(cs.created_at))
              AND cs.id IN (
                SELECT DISTINCT calon_id
                FROM {$this->table}
                WHERE jenis_berkas IN ('$jenisStr')
                  AND status = 'verified'
                  AND deleted_at IS NULL
                GROUP BY calon_id
                HAVING COUNT(DISTINCT jenis_berkas) = " . count($jenisWajib) . "
              )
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
     * Daily trend: Jumlah calon dengan berkas lengkap/belum lengkap per hari
     *
     * @param int $tahunAjaranId
     * @param array $jenisWajib Jenis berkas yang wajib
     *
     * @return array Array dengan keys: dates[], incomplete[], complete[]
     */
    public function getDailyBerkasTrend(
        int $tahunAjaranId,
        array $jenisWajib = [],
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        if (empty($jenisWajib)) {
            $jenisWajib = ['ijazah', 'akta_kelahiran', 'rapor', 'kk', 'ktp_ortu'];
        }

        $jenisStr = implode("','", array_map(fn ($x) => addslashes($x), $jenisWajib));

        // Get daily progression of complete berkas
        $sql = "
            SELECT
                DATE(cs.created_at) as tgl,
                COUNT(DISTINCT CASE
                    WHEN cs.id IN (
                        SELECT DISTINCT calon_id
                        FROM {$this->table}
                        WHERE jenis_berkas IN ('$jenisStr')
                          AND status = 'verified'
                          AND deleted_at IS NULL
                        GROUP BY calon_id
                        HAVING COUNT(DISTINCT jenis_berkas) = " . count($jenisWajib) . "
                    ) THEN cs.id
                END) as complete_count,
                COUNT(DISTINCT cs.id) as total_verified
            FROM calon_siswa cs
            WHERE cs.tahun_ajaran_id = :tahun_ajaran_id
              AND cs.email_verified_at IS NOT NULL
              AND cs.deleted_at IS NULL
              AND DATE(cs.created_at) >= COALESCE(:tanggal_mulai, DATE(cs.created_at))
              AND DATE(cs.created_at) <= COALESCE(:tanggal_selesai, DATE(cs.created_at))
            GROUP BY DATE(cs.created_at)
            ORDER BY DATE(cs.created_at) ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $dates = [];
        $incomplete = [];
        $complete = [];

        foreach ($rows as $row) {
            $dates[] = $row['tgl'];
            $complete[] = (int)$row['complete_count'];
            $incomplete[] = (int)$row['total_verified'] - (int)$row['complete_count'];
        }

        return [
            'dates' => $dates,
            'incomplete' => $incomplete,
            'complete' => $complete,
        ];
    }

    /**
     * Hitung berkas terverifikasi per jenis_berkas untuk lusa, kemarin, hari ini
     * Digunakan oleh tabel ringkasan harian di dashboard admin PPDB
     *
     * @param int $tahunAjaranId
     *
     * @return array {dates: {lusa, kemarin, hari_ini}, rows: [...],
     *                 totals: {lusa, kemarin, hari_ini}}
     */
    public function getBerkasVerifiedByDay(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $labelMap = [
            'ijazah'        => 'Ijazah',
            'akta_kelahiran' => 'Akta Kelahiran',
            'rapor'         => 'Rapor',
            'kk'            => 'Kartu Keluarga',
            'ktp_ortu'      => 'KTP Orang Tua',
            'pas_foto'      => 'Pas Foto',
        ];

        $sql = "
            SELECT
                b.jenis_berkas,
                SUM(CASE WHEN DATE(b.verified_at) = DATE_SUB(CURDATE(), INTERVAL 2 DAY)
                    THEN 1 ELSE 0 END) AS lusa,
                SUM(CASE WHEN DATE(b.verified_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
                    THEN 1 ELSE 0 END) AS kemarin,
                SUM(CASE WHEN DATE(b.verified_at) = CURDATE() THEN 1 ELSE 0 END) AS hari_ini
            FROM {$this->table} b
            JOIN calon_siswa cs ON b.calon_id = cs.id
            WHERE cs.tahun_ajaran_id = :tahun_ajaran_id
              AND DATE(cs.created_at) >= COALESCE(:tanggal_mulai, DATE(cs.created_at))
              AND DATE(cs.created_at) <= COALESCE(:tanggal_selesai, DATE(cs.created_at))
              AND b.status = 'verified'
              AND b.verified_at IS NOT NULL
              AND b.deleted_at IS NULL
              AND cs.deleted_at IS NULL
            GROUP BY b.jenis_berkas
            ORDER BY b.jenis_berkas ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Build keyed map from DB result
        $dataMap = [];
        foreach ($rawRows as $row) {
            $dataMap[$row['jenis_berkas']] = [
                'lusa'     => (int)$row['lusa'],
                'kemarin'  => (int)$row['kemarin'],
                'hari_ini' => (int)$row['hari_ini'],
            ];
        }

        // Build complete rows for all known jenis (even those with 0)
        $rows = [];
        foreach ($labelMap as $key => $label) {
            $rows[] = [
                'jenis'    => $key,
                'label'    => $label,
                'lusa'     => $dataMap[$key]['lusa'] ?? 0,
                'kemarin'  => $dataMap[$key]['kemarin'] ?? 0,
                'hari_ini' => $dataMap[$key]['hari_ini'] ?? 0,
            ];
        }

        // Compute totals
        $totals = ['lusa' => 0, 'kemarin' => 0, 'hari_ini' => 0];
        foreach ($rows as $r) {
            $totals['lusa']     += $r['lusa'];
            $totals['kemarin']  += $r['kemarin'];
            $totals['hari_ini'] += $r['hari_ini'];
        }

        return [
            'dates' => [
                'lusa'     => date('d M Y', strtotime('-2 days')),
                'kemarin'  => date('d M Y', strtotime('-1 day')),
                'hari_ini' => date('d M Y'),
            ],
            'rows'   => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * Get daily trend berkas yang sudah disetujui (verified) dengan breakdown gender
     * Menghitung berkas yang sudah di-verify per hari
     *
     * @param int $tahunAjaranId
     * @param array $jenisWajib Jenis berkas yang wajib
     *
     * @return array [dates, laki, perempuan, total_count]
     */
    public function getDailyBerkasApprovedByGender(
        int $tahunAjaranId,
        array $jenisWajib = [],
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        if (empty($jenisWajib)) {
            $jenisWajib = ['ijazah', 'akta_kelahiran', 'rapor', 'kk', 'ktp_ortu'];
        }

        $jenisStr = implode("','", array_map(fn ($x) => addslashes($x), $jenisWajib));
        $jenisCount = count($jenisWajib);

        // Hitung calon yang SEMUA berkas wajibnya sudah diverifikasi (full approval).
        // Tanggal = hari terakhir berkas wajib calon tersebut diverifikasi.
        // Satu calon hanya muncul tepat 1 kali (tidak double-count).
        $sql = "
            SELECT
                tgl,
                SUM(CASE WHEN jenis_kelamin = 'L'
                    THEN 1 ELSE 0 END) as laki_count,
                SUM(CASE WHEN jenis_kelamin = 'P'
                    THEN 1 ELSE 0 END) as perempuan_count
            FROM (
                SELECT
                    cs.id,
                    cs.jenis_kelamin,
                    DATE(MAX(b.verified_at)) as tgl
                FROM {$this->table} b
                JOIN calon_siswa cs ON b.calon_id = cs.id
                WHERE cs.tahun_ajaran_id = :tahun_ajaran_id
              AND DATE(cs.created_at) >= COALESCE(:tanggal_mulai, DATE(cs.created_at))
              AND DATE(cs.created_at) <= COALESCE(:tanggal_selesai, DATE(cs.created_at))
                  AND b.jenis_berkas IN ('$jenisStr')
                  AND b.status = 'verified'
                  AND b.verified_at IS NOT NULL
                  AND b.deleted_at IS NULL
                  AND cs.deleted_at IS NULL
                GROUP BY cs.id, cs.jenis_kelamin
                HAVING COUNT(DISTINCT b.jenis_berkas) >= $jenisCount
            ) t
            GROUP BY tgl
            ORDER BY tgl ASC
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

        foreach ($rows as $row) {
            $dates[] = $row['tgl'];
            $laki[] = (int)$row['laki_count'];
            $perempuan[] = (int)$row['perempuan_count'];
        }

        return [
            'dates' => $dates,
            'laki' => $laki,
            'perempuan' => $perempuan,
            'total_count' => count($dates),
        ];
    }

    /**
     * Akumulasi berkas terverifikasi per jenis sejak awal periode
     * Digunakan untuk section analitik akumulasi di dashboard
     *
     * @param int $tahunAjaranId
     *
     * @return array [rows => [...], totals => [...]]
     */
    public function getAccumulationVerifiedByJenis(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $labelMap = [
            'ijazah'         => 'Ijazah',
            'akta_kelahiran' => 'Akta Kelahiran',
            'rapor'          => 'Rapor',
            'kk'             => 'Kartu Keluarga',
            'ktp_ortu'       => 'KTP Orang Tua',
            'pas_foto'       => 'Pas Foto',
            'prestasi_olimpiade'       => 'Bukti Mengikuti Olimpiade',
            'prestasi_lomba_kabupaten' => 'Bukti Lomba Kabupaten',
            'prestasi_lomba_provinsi'  => 'Bukti Lomba Provinsi',
            'prestasi_lomba_nasional'  => 'Bukti Lomba Nasional',
            'prestasi_pelatihan'       => 'Bukti Pelatihan',
            'prestasi_kursus_bahasa'   => 'Bukti Kursus Bahasa',
        ];

        $sql = "
            SELECT
                b.jenis_berkas,
                COUNT(DISTINCT b.id) as total_berkas,
                COUNT(DISTINCT CASE WHEN b.status = 'verified'
                    THEN b.id ELSE NULL END) as verified_count
            FROM {$this->table} b
            JOIN calon_siswa cs ON b.calon_id = cs.id
            WHERE cs.tahun_ajaran_id = :tahun_ajaran_id
              AND DATE(cs.created_at) >= COALESCE(:tanggal_mulai, DATE(cs.created_at))
              AND DATE(cs.created_at) <= COALESCE(:tanggal_selesai, DATE(cs.created_at))
              AND b.deleted_at IS NULL
              AND cs.deleted_at IS NULL
            GROUP BY b.jenis_berkas
            ORDER BY b.jenis_berkas ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Build map dari DB result
        $dataMap = [];
        foreach ($rawRows as $row) {
            $dataMap[$row['jenis_berkas']] = [
                'total_berkas' => (int)$row['total_berkas'],
                'verified_count' => (int)$row['verified_count'],
            ];
        }

        // Build complete rows for all known jenis (even those with 0)
        $rows = [];
        $totalBerkas = 0;
        $totalVerified = 0;

        foreach ($labelMap as $key => $label) {
            $total = $dataMap[$key]['total_berkas'] ?? 0;
            $verified = $dataMap[$key]['verified_count'] ?? 0;
            $percent = $total > 0 ? round(($verified / $total) * 100, 1) : 0;

            $rows[] = [
                'jenis' => $key,
                'label' => $label,
                'total_berkas' => $total,
                'verified_count' => $verified,
                'percent' => $percent,
            ];

            $totalBerkas += $total;
            $totalVerified += $verified;
        }

        $totalPercent = $totalBerkas > 0 ? round(($totalVerified / $totalBerkas) * 100, 1) : 0;

        return [
            'rows' => $rows,
            'totals' => [
                'total_berkas' => $totalBerkas,
                'verified_count' => $totalVerified,
                'percent' => $totalPercent,
            ],
        ];
    }

    /**
     * Statistik pendaftar yang mengupload berkas prestasi per kategori
     * Breakdown berdasarkan jenis prestasi dan status verifikasi
     *
     * @param int $tahunAjaranId
     *
     * @return array ['rows' => [...], 'totals' => [...]]
     */
    public function getPrestasiUploadStatistics(
        int $tahunAjaranId,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null
    ): array {
        $labelMap = [
            'prestasi_olimpiade'       => 'Olimpiade',
            'prestasi_lomba_kabupaten' => 'Lomba Kabupaten',
            'prestasi_lomba_provinsi'  => 'Lomba Provinsi',
            'prestasi_lomba_nasional'  => 'Lomba Nasional',
            'prestasi_pelatihan'       => 'Pelatihan',
            'prestasi_kursus_bahasa'   => 'Kursus Bahasa',
        ];

        $sql = "
            SELECT
                b.jenis_berkas,
                b.status,
                COUNT(DISTINCT b.calon_id) as jumlah_calon
            FROM {$this->table} b
            JOIN calon_siswa cs ON b.calon_id = cs.id
            WHERE cs.tahun_ajaran_id = :tahun_ajaran_id
              AND DATE(cs.created_at) >= COALESCE(:tanggal_mulai, DATE(cs.created_at))
              AND DATE(cs.created_at) <= COALESCE(:tanggal_selesai, DATE(cs.created_at))
              AND b.jenis_berkas IN (
                  'prestasi_olimpiade', 'prestasi_lomba_kabupaten',
                  'prestasi_lomba_provinsi', 'prestasi_lomba_nasional',
                  'prestasi_pelatihan', 'prestasi_kursus_bahasa'
              )
              AND b.deleted_at IS NULL
              AND cs.deleted_at IS NULL
            GROUP BY b.jenis_berkas, b.status
            ORDER BY b.jenis_berkas ASC, b.status ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tanggal_mulai' => $tanggalMulai,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Build map dari DB result: jenis => status => count
        $dataMap = [];
        foreach ($rawRows as $row) {
            $jenis = $row['jenis_berkas'];
            $status = $row['status'] ?? 'pending';
            $count = (int)$row['jumlah_calon'];

            if (!isset($dataMap[$jenis])) {
                $dataMap[$jenis] = ['pending' => 0, 'verified' => 0, 'rejected' => 0];
            }
            $dataMap[$jenis][$status] = $count;
        }

        // Build complete rows for all known jenis prestasi
        $rows = [];
        $totals = ['pending' => 0, 'verified' => 0, 'rejected' => 0, 'total' => 0];

        foreach ($labelMap as $key => $label) {
            $statusBreakdown = $dataMap[$key] ?? ['pending' => 0, 'verified' => 0, 'rejected' => 0];
            $totalThisJenis = $statusBreakdown['pending'] + $statusBreakdown['verified']
                + $statusBreakdown['rejected'];

            $rows[] = [
                'jenis' => $key,
                'label' => $label,
                'pending' => $statusBreakdown['pending'],
                'verified' => $statusBreakdown['verified'],
                'rejected' => $statusBreakdown['rejected'],
                'total' => $totalThisJenis,
            ];

            $totals['pending'] += $statusBreakdown['pending'];
            $totals['verified'] += $statusBreakdown['verified'];
            $totals['rejected'] += $statusBreakdown['rejected'];
            $totals['total'] += $totalThisJenis;
        }

        return [
            'rows' => $rows,
            'totals' => $totals,
        ];
    }
}
