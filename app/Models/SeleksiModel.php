<?php

/**
 * SeleksiModel
 * Model untuk tabel seleksi_ppdb
 *
 * Menangani semua operasi database terkait periode seleksi PPDB:
 * - Buat periode seleksi
 * - Get daftar periode seleksi
 * - Update status periode
 */

class SeleksiModel extends Model
{
    protected string $table = 'seleksi_ppdb';
    protected string $pk = 'id';

    /**
     * Get semua periode seleksi dengan optional filter tahun ajaran
     *
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getByTahunAjaran(int $tahunAjaranId): array
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE tahun_ajaran_id = :tahun_ajaran_id
            ORDER BY tanggal_mulai DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get periode seleksi aktif
     *
     * @param int $tahunAjaranId
     *
     * @return array|false
     */
    public function getActive(int $tahunAjaranId): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE tahun_ajaran_id = :tahun_ajaran_id
              AND status = 'aktif'
              AND DATE(NOW()) BETWEEN tanggal_mulai AND tanggal_selesai
            ORDER BY created_at DESC
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get periode seleksi berikutnya (yang akan datang) untuk tahun ajaran tertentu.
     */
    public function getNextOpenPeriod(int $tahunAjaranId): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE tahun_ajaran_id = :tahun_ajaran_id
              AND status IN ('draft', 'aktif')
              AND tanggal_mulai > DATE(NOW())
            ORDER BY tanggal_mulai ASC, created_at ASC
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get periode seleksi aktif global (tidak terikat tahun ajaran tertentu).
     */
    public function getActiveGlobal(): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE status = 'aktif'
              AND DATE(NOW()) BETWEEN tanggal_mulai AND tanggal_selesai
            ORDER BY tanggal_mulai DESC, created_at DESC
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get periode pendaftaran yang sedang berjalan berdasarkan rentang tanggal.
     * Prioritaskan status aktif bila ada lebih dari satu periode di rentang yang sama.
     */
    public function getCurrentRegistrationPeriodGlobal(): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE DATE(NOW()) BETWEEN tanggal_mulai AND tanggal_selesai
              AND status IN ('aktif', 'draft')
            ORDER BY
                CASE WHEN status = 'aktif' THEN 0 ELSE 1 END,
                tanggal_mulai DESC,
                created_at DESC
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get periode seleksi terbaru yang berstatus aktif (tanpa filter tanggal).
     */
    public function getLatestActiveByStatusGlobal(): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE status = 'aktif'
            ORDER BY tanggal_mulai DESC, created_at DESC
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get periode seleksi berikutnya global (yang akan datang).
     */
    public function getNextOpenPeriodGlobal(): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE status IN ('draft', 'aktif')
              AND tanggal_mulai > DATE(NOW())
            ORDER BY tanggal_mulai ASC, created_at ASC
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Ambil periode PPDB yang sedang berjalan; jika tidak ada, fallback ke periode terbaru.
     * Tidak bergantung pada tahun ajaran aktif.
     */
    public function getCurrentOrLatest(): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            ORDER BY
                CASE
                    WHEN status = 'aktif'
                      AND DATE(NOW()) BETWEEN tanggal_mulai AND tanggal_selesai THEN 0
                    WHEN status = 'aktif' THEN 1
                    ELSE 2
                END,
                tanggal_mulai DESC,
                created_at DESC
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Update status periode seleksi
     *
     * @param int $seleksiId
     * @param string $status 'draft', 'aktif', 'selesai'
     *
     * @return bool
     */
    public function updateStatus(int $seleksiId, string $status): bool
    {
        $sql = "UPDATE {$this->table} SET status = :status, updated_at = NOW() WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':status' => $status, ':id' => $seleksiId]);
    }

    /**
     * Get periode seleksi dengan calon count
     *
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getWithCalonCount(int $tahunAjaranId): array
    {
        $sql = "
            SELECT
                sp.*,
                CONCAT(ta.tahun, ' - Semester ', ta.semester) as tahun_ajaran,
                (
                    SELECT COUNT(*)
                    FROM calon_siswa cs
                    WHERE cs.tahun_ajaran_id = sp.tahun_ajaran_id
                      AND cs.deleted_at IS NULL
                      AND DATE(cs.created_at) BETWEEN sp.tanggal_mulai AND sp.tanggal_selesai
                ) as total_calon,
                COUNT(hs.id) as total_hasil,
                SUM(CASE WHEN hs.status_seleksi = 'diterima' THEN 1 ELSE 0 END) as diterima,
                SUM(CASE WHEN hs.status_seleksi = 'ditolak' THEN 1 ELSE 0 END) as ditolak,
                SUM(CASE WHEN hs.status_seleksi = 'cadangan' THEN 1 ELSE 0 END) as cadangan
            FROM {$this->table} sp
            JOIN tahun_ajaran ta ON sp.tahun_ajaran_id = ta.id
            LEFT JOIN hasil_seleksi hs ON sp.id = hs.seleksi_id
            WHERE sp.tahun_ajaran_id = :tahun_ajaran_id
            GROUP BY sp.id
            ORDER BY sp.tanggal_mulai DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get semua periode seleksi dengan calon count lintas tahun ajaran.
     * Tidak memfilter berdasarkan tahun ajaran.
     */
    public function getAllWithCalonCount(): array
    {
        $sql = "
            SELECT
                sp.*,
                CONCAT(ta.tahun, ' - Semester ', ta.semester) as tahun_ajaran,
                (
                    SELECT COUNT(*)
                    FROM calon_siswa cs
                    WHERE cs.deleted_at IS NULL
                      AND cs.tahun_ajaran_id = sp.tahun_ajaran_id
                      AND DATE(cs.created_at) BETWEEN sp.tanggal_mulai AND sp.tanggal_selesai
                ) as total_calon,
                COUNT(hs.id) as total_hasil,
                SUM(CASE WHEN hs.status_seleksi = 'diterima' THEN 1 ELSE 0 END) as diterima,
                SUM(CASE WHEN hs.status_seleksi = 'ditolak' THEN 1 ELSE 0 END) as ditolak,
                SUM(CASE WHEN hs.status_seleksi = 'cadangan' THEN 1 ELSE 0 END) as cadangan
            FROM {$this->table} sp
            LEFT JOIN tahun_ajaran ta ON sp.tahun_ajaran_id = ta.id
            LEFT JOIN hasil_seleksi hs ON sp.id = hs.seleksi_id
            GROUP BY sp.id
            ORDER BY sp.tanggal_mulai DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check apakah sudah melewati periode pendaftaran
     *
     * @param int $seleksiId
     *
     * @return bool
     */
    public function isRegistrationClosed(int $seleksiId): bool
    {
        $sql = "SELECT tanggal_selesai FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $seleksiId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return true;
        }

        return strtotime($result['tanggal_selesai']) < time();
    }

    /**
     * Check apakah sudah sampai tanggal pengumuman
     *
     * @param int $seleksiId
     *
     * @return bool
     */
    public function isAnnounced(int $seleksiId): bool
    {
        $sql = "SELECT tanggal_pengumuman FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $seleksiId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return false;
        }

        return strtotime($result['tanggal_pengumuman']) <= time();
    }
}
