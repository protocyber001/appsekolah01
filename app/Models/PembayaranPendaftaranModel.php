<?php

/**
 * PembayaranPendaftaranModel
 * Model untuk tabel pembayaran_pendaftaran
 *
 * Menangani semua operasi database terkait pembayaran uang pendaftaran PPDB:
 * - Insert pembayaran pending
 * - Verify pembayaran
 * - Get riwayat pembayaran
 */
class PembayaranPendaftaranModel extends Model
{
    protected string $table = 'pembayaran_pendaftaran';
    protected string $pk = 'id';
    protected bool $softDelete = true;

    /**
     * Get pembayaran calon untuk seleksi tertentu
     *
     * @param int $calonId
     * @param int $seleksiId
     *
     * @return array|false
     */
    public function getByCalon(int $calonId, int $seleksiId = 0): array|false
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE calon_id = :calon_id AND deleted_at IS NULL
        ";
        $params = [':calon_id' => $calonId];
        if ($seleksiId > 0) {
            $sql .= ' AND seleksi_id = :seleksi_id';
            $params[':seleksi_id'] = $seleksiId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get riwayat pembayaran calon (semua periode)
     *
     * @param int $calonId
     *
     * @return array
     */
    public function getHistoryByCalon(int $calonId): array
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE calon_id = :calon_id AND deleted_at IS NULL
            ORDER BY created_at DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get pembayaran dengan status pending
     *
     * @param int $page
     * @param int $perPage
     *
     * @return array
     */
    public function getPending(int $page = 1, int $perPage = 20): array
    {
        $conditions = ['status' => 'pending'];
        return $this->paginate($page, $perPage, $conditions, 'created_at DESC');
    }

    /**
     * Get pembayaran pending kadaluarsa (expired)
     *
     * @return array
     */
    public function getExpired(): array
    {
        $sql = "
            SELECT *
            FROM {$this->table}
            WHERE status = 'pending'
              AND expired_at IS NOT NULL
              AND expired_at < NOW()
              AND deleted_at IS NULL
            ORDER BY expired_at ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Verify pembayaran
     *
     * @param int $pembayaranId
     * @param int $verifiedById User ID yang verify
     *
     * @return bool
     */
    public function verify(int $pembayaranId, int $verifiedById): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET status = 'verified',
                tanggal_bayar = NOW(),
                verified_at = NOW(),
                verified_by = :verified_by
            WHERE id = :id AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $pembayaranId, ':verified_by' => $verifiedById]);
    }

    /**
     * Update status pembayaran
     *
     * @param int $pembayaranId
     * @param string $status 'pending', 'verified', 'expired', 'refunded', 'gratis'
     *
     * @return bool
     */
    public function updateStatus(int $pembayaranId, string $status): bool
    {
        $updateData = ['status' => $status];

        if ($status === 'verified') {
            $updateData['tanggal_bayar'] = date('Y-m-d H:i:s');
            $updateData['verified_at'] = date('Y-m-d H:i:s');
        }

        return $this->update($pembayaranId, $updateData);
    }

    /**
     * Update status pembayaran dari gateway callback
     *
     * @param int $pembayaranId
     * @param string $noReferensi Transaction/Invoice ID dari gateway
     * @param string $status Payment status dari gateway
     *
     * @return bool
     */
    public function updateFromGateway(int $pembayaranId, string $noReferensi, string $status): bool
    {
        $mappedStatus = match ($status) {
            'settlement' => 'verified',
            'pending' => 'pending',
            'cancel' => 'expired',
            'expire' => 'expired',
            'failure' => 'expired',
            'refund' => 'refunded',
            default => 'pending',
        };

        $sql = "
            UPDATE {$this->table}
            SET status = :status,
                no_referensi = :no_referensi,
                tanggal_bayar = IF(:is_verified, NOW(), tanggal_bayar),
                verified_at = IF(:is_verified, NOW(), verified_at)
            WHERE id = :id AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':status' => $mappedStatus,
            ':no_referensi' => $noReferensi,
            ':is_verified' => ($mappedStatus === 'verified' ? 1 : 0),
            ':id' => $pembayaranId,
        ]);
    }

    /**
     * Get pembayaran dengan detail calon
     *
     * @param int $pembayaranId
     *
     * @return array|false
     */
    public function getWithCalonData(int $pembayaranId): array|false
    {
        $sql = "
            SELECT
                pb.*,
                cs.nama_lengkap,
                cs.email,
                cs.no_hp,
                cs.status,
                cs.status_pembayaran as status_pembayaran_calon,
                sp.nama as periode_seleksi,
                sp.tanggal_pengumuman
            FROM {$this->table} pb
            LEFT JOIN calon_siswa cs ON pb.calon_id = cs.id
            LEFT JOIN seleksi_ppdb sp ON pb.seleksi_id = sp.id
            WHERE pb.id = :id AND pb.deleted_at IS NULL
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $pembayaranId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Hitung total pembayaran per status
     *
     * @param int $seleksiId
     *
     * @return array [status => count]
     */
    public function countByStatus(int $seleksiId): array
    {
        $sql = "
            SELECT status, COUNT(*) as total
            FROM {$this->table}
            WHERE seleksi_id = :seleksi_id AND deleted_at IS NULL
            GROUP BY status
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':seleksi_id' => $seleksiId]);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * Hitung total nominal pembayaran (untuk laporan)
     *
     * @param int $seleksiId
     * @param string $status 'verified', atau '' untuk semua
     *
     * @return float
     */
    public function getTotalNominal(int $seleksiId, string $status = 'verified'): float
    {
        $whereClause = 'pb.seleksi_id = :seleksi_id AND pb.deleted_at IS NULL';
        if (!empty($status)) {
            $whereClause .= ' AND pb.status = :status';
        }

        $sql = "
            SELECT COALESCE(SUM(pb.nominal), 0) as total
            FROM {$this->table} pb
            WHERE " . $whereClause;

        $stmt = $this->pdo->prepare($sql);
        $params = [':seleksi_id' => $seleksiId];
        if (!empty($status)) {
            $params[':status'] = $status;
        }

        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return floatval($result['total'] ?? 0);
    }

    /**
     * Mark expired pembayaran
     *
     * @param int $pembayaranId
     *
     * @return bool
     */
    public function markExpired(int $pembayaranId): bool
    {
        $sql = "
            UPDATE {$this->table}
            SET status = 'expired'
            WHERE id = :id AND status = 'pending' AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $pembayaranId]);
    }
}
