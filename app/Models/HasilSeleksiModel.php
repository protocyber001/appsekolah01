<?php

/**
 * HasilSeleksiModel
 * Model untuk tabel hasil_seleksi
 *
 * Menangani semua operasi database terkait hasil seleksi PPDB:
 * - Insert hasil seleksi
 * - Update ranking & status
 * - Get hasil seleksi calon
 */

class HasilSeleksiModel extends Model
{
    protected string $table = 'hasil_seleksi';
    protected string $pk = 'id';

    /**
     * Get hasil seleksi calon
     * @param int $calonId
     * @param int $seleksiId
     * @return array|false
     */
    public function getByCalon(int $calonId, int $seleksiId): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE calon_id = :calon_id AND seleksi_id = :seleksi_id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId, ':seleksi_id' => $seleksiId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get hasil seleksi dengan join ke calon_siswa
     * @param int $calonId
     * @param int $seleksiId
     * @return array|false
     */
    public function getWithCalonData(int $calonId, int $seleksiId): array|false
    {
        $sql = "
            SELECT
                hs.*,
                cs.nama_lengkap,
                cs.email,
                cs.no_hp,
                cs.tanggal_lahir,
                cs.status_pembayaran
            FROM {$this->table} hs
            LEFT JOIN calon_siswa cs ON hs.calon_id = cs.id
            WHERE hs.calon_id = :calon_id AND hs.seleksi_id = :seleksi_id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId, ':seleksi_id' => $seleksiId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get hasil seleksi per periode dengan sorting
     * @param int $seleksiId
     * @param string $statusFilter 'diterima', 'ditolak', 'cadangan', atau '' (semua)
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getBySeleksi(int $seleksiId, string $statusFilter = '', int $page = 1, int $perPage = 20): array
    {
        $conditions = ['seleksi_id' => $seleksiId];
        if (!empty($statusFilter)) {
            $conditions['status_seleksi'] = $statusFilter;
        }

        return $this->paginate($page, $perPage, $conditions, 'urutan_rangking ASC, nilai_akhir DESC');
    }

    /**
     * Get hasil seleksi dengan detail calon
     * @param int $seleksiId
     * @param string $statusFilter
     * @param int $page
     * @param int $perPage
     * @return array
     */
    public function getDetailBySeleksi(int $seleksiId, string $statusFilter = '', int $page = 1, int $perPage = 20): array
    {
        $conditions = ['hs.seleksi_id' => $seleksiId];
        $whereClause = "hs.seleksi_id = :seleksi_id";

        if (!empty($statusFilter)) {
            $whereClause .= " AND hs.status_seleksi = :status";
        }

        $sql = "
            SELECT
                hs.*,
                cs.nama_lengkap,
                cs.email,
                cs.no_hp,
                cs.tanggal_lahir,
                cs.jenis_kelamin,
                cs.status,
                cs.status_pembayaran
            FROM {$this->table} hs
            LEFT JOIN calon_siswa cs ON hs.calon_id = cs.id
            WHERE " . $whereClause . "
            ORDER BY hs.urutan_rangking ASC, hs.nilai_akhir DESC
            LIMIT " . (($page - 1) * $perPage) . ", " . $perPage;

        $stmt = $this->pdo->prepare($sql);
        $params = [':seleksi_id' => $seleksiId];
        if (!empty($statusFilter)) {
            $params[':status'] = $statusFilter;
        }
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update status hasil seleksi
     * @param int $hasilSeleksiId
     * @param string $statusSeleksi 'diterima', 'ditolak', 'cadangan'
     * @return bool
     */
    public function updateStatus(int $hasilSeleksiId, string $statusSeleksi): bool
    {
        $sql = "UPDATE {$this->table} SET status_seleksi = :status WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':status' => $statusSeleksi, ':id' => $hasilSeleksiId]);
    }

    /**
     * Update ranking & score
     * @param int $hasilSeleksiId
     * @param float $nilaiAkhir
     * @param int $urutanRanking
     * @return bool
     */
    public function updateRanking(int $hasilSeleksiId, float $nilaiAkhir, int $urutanRanking): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET nilai_akhir = :nilai_akhir,
                urutan_rangking = :urutan_rangking
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':nilai_akhir' => $nilaiAkhir,
            ':urutan_rangking' => $urutanRanking,
            ':id' => $hasilSeleksiId,
        ]);
    }

    /**
     * Batch update ranking untuk seleksi (setelah proses seleksi)
     * @param int $seleksiId
     * @param int $tipeSort 1=nilai desc, 2=nilai asc, 3=fifo
     * @param int $maxDiterima Jumlah maksimal yang diterima
     * @return bool
     */
    public function batchUpdateRanking(int $seleksiId, int $tipeSort = 1, int $maxDiterima = 0): bool
    {
        // Get hasil yang akan diranking
        $orderBy = match ($tipeSort) {
            2 => 'nilai_akhir ASC',
            3 => 'hs.created_at ASC',
            default => 'nilai_akhir DESC',
        };

        $sql = "
            SELECT hs.id, hs.nilai_akhir
            FROM {$this->table} hs
            WHERE hs.seleksi_id = :seleksi_id
            ORDER BY " . $orderBy;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':seleksi_id' => $seleksiId]);
        $hasil = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Update dengan ranking
        $urutan = 1;
        foreach ($hasil as $h) {
            $statusNew = ($maxDiterima > 0 && $urutan <= $maxDiterima) ? 'diterima' : 'ditolak';

            $updateSql = "
                UPDATE {$this->table}
                SET urutan_rangking = :urutan,
                    status_seleksi = :status
                WHERE id = :id
            ";

            $updateStmt = $this->pdo->prepare($updateSql);
            if (
                !$updateStmt->execute([
                    ':urutan' => $urutan,
                    ':status' => $statusNew,
                    ':id' => $h['id'],
                ])
            ) {
                return false;
            }

            $urutan++;
        }

        return true;
    }

    /**
     * Hitung jumlah hasil seleksi per status
     * @param int $seleksiId
     * @return array [status => count]
     */
    public function countByStatus(int $seleksiId): array
    {
        $sql = "
            SELECT status_seleksi, COUNT(*) as total
            FROM {$this->table}
            WHERE seleksi_id = :seleksi_id
            GROUP BY status_seleksi
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':seleksi_id' => $seleksiId]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * Get nilai minimum untuk ranking tertentu
     * @param int $seleksiId
     * @param int $urutanMax
     * @return float|false
     */
    public function getMinValueForRank(int $seleksiId, int $urutanMax): float|false
    {
        $sql = "
            SELECT MIN(nilai_akhir) as min_value
            FROM {$this->table}
            WHERE seleksi_id = :seleksi_id
              AND urutan_rangking <= :urutan
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':seleksi_id' => $seleksiId, ':urutan' => $urutanMax]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result['min_value'] ?? false;
    }
}
