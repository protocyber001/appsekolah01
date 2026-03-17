<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * TahunAjaranModel — Kelola Tahun Ajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * Mengelola:
 * - Data tahun ajaran
 * - Set tahun ajaran aktif
 * - Validasi penggunaan tahun ajaran
 * - NO soft delete untuk tahun ajaran
 * ═══════════════════════════════════════════════════════════════════════════
 */

class TahunAjaranModel extends Model
{
    protected string $table = 'tahun_ajaran';
    protected bool $softDelete = false;

    /**
     * Ambil semua tahun ajaran, diurutkan DESC
     */
    public function getAllTahunAjaran(): array
    {
        $sql = "
            SELECT * FROM tahun_ajaran
            ORDER BY tahun DESC, semester DESC
        ";

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil tahun ajaran yang sedang aktif
     */
    public function getAktif(): array
    {
        $sql = "
            SELECT * FROM tahun_ajaran
            WHERE is_active = 1
            LIMIT 1
        ";

        $stmt = $this->pdo->query($sql);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $result ?: [];
    }

    /**
     * Set tahun ajaran sebagai aktif (hanya satu yang aktif)
     *
     * @param int $id ID tahun ajaran
     * @return bool TRUE jika berhasil
     */
    public function setAktif(int $id): bool
    {
        try {
            // Start transaction
            $this->pdo->beginTransaction();

            // Nonaktifkan semua tahun ajaran
            $sqlDeactivate = "UPDATE tahun_ajaran SET is_active = 0";
            $this->pdo->exec($sqlDeactivate);

            // Aktifkan tahun ajaran yang dipilih
            $sqlActivate = "
                UPDATE tahun_ajaran
                SET is_active = 1
                WHERE id = :id
            ";

            $stmt = $this->pdo->prepare($sqlActivate);
            $stmt->execute([':id' => $id]);

            // Commit transaction
            $this->pdo->commit();

            return true;
        } catch (\Exception $e) {
            // Rollback jika terjadi error
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cek apakah tahun ajaran sudah dipakai di modul lain
     *
     * @param int $id ID tahun ajaran
     * @return array Jumlah penggunaan per tabel
     */
    public function isUsed(int $id): array
    {
        $result = [
            'spp'     => 0,
            'nilai'   => 0,
            'absensi' => 0,
            'jadwal'  => 0,
            'total'   => 0
        ];

        try {
            // Cek SPP
            $sql = "SELECT COUNT(*) as cnt FROM spp_payments WHERE tahun_ajaran_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            $result['spp'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['cnt'] ?? 0);

            // Cek Nilai
            $sql = "SELECT COUNT(*) as cnt FROM nilai_siswa WHERE tahun_ajaran_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            $result['nilai'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['cnt'] ?? 0);

            // Cek Absensi
            $sql = "SELECT COUNT(*) as cnt FROM absensi_siswa WHERE tahun_ajaran_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            $result['absensi'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['cnt'] ?? 0);

            // Cek Jadwal
            $sql = "SELECT COUNT(*) as cnt FROM jadwal_pelajaran WHERE tahun_ajaran_id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            $result['jadwal'] = (int)($stmt->fetch(\PDO::FETCH_ASSOC)['cnt'] ?? 0);

            // Total
            $result['total'] = $result['spp'] + $result['nilai'] + $result['absensi'] + $result['jadwal'];
        } catch (\Exception $e) {
            // Jika table tidak ada, return 0
            return $result;
        }

        return $result;
    }

    /**
     * Cek apakah kombinasi tahun + semester sudah ada (unique)
     *
     * @param string $tahun Format: "2025/2026"
     * @param string $semester "1" atau "2"
     * @param int $exceptId Exclude ID tertentu (untuk update)
     * @return bool TRUE jika unique (belum ada), FALSE jika sudah ada
     */
    public function isUnique(string $tahun, string $semester, int $exceptId = 0): bool
    {
        $sql = "
            SELECT COUNT(*) as cnt
            FROM tahun_ajaran
            WHERE tahun = :tahun
            AND semester = :semester
            AND id != :except_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun'     => $tahun,
            ':semester'  => $semester,
            ':except_id' => $exceptId
        ]);

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return ($result['cnt'] ?? 0) == 0;
    }

    /**
     * Insert tahun ajaran baru
     *
     * @param array $data Data tahun ajaran (tahun, semester, tanggal_mulai, tanggal_selesai)
     * @return int ID tahun ajaran yang baru dibuat
     */
    public function insertTahunAjaran(array $data): int
    {
        $sql = "
            INSERT INTO tahun_ajaran (tahun, semester, tanggal_mulai, tanggal_selesai, is_active, created_at, updated_at)
            VALUES (:tahun, :semester, :tanggal_mulai, :tanggal_selesai, 0, NOW(), NOW())
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun'           => $data['tahun'],
            ':semester'        => $data['semester'],
            ':tanggal_mulai'   => $data['tanggal_mulai'],
            ':tanggal_selesai' => $data['tanggal_selesai']
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update tahun ajaran
     *
     * @param int $id ID tahun ajaran
     * @param array $data Data yang akan diupdate
     * @return bool TRUE jika berhasil
     */
    public function updateTahunAjaran(int $id, array $data): bool
    {
        $sql = "
            UPDATE tahun_ajaran
            SET tahun = :tahun,
                semester = :semester,
                tanggal_mulai = :tanggal_mulai,
                tanggal_selesai = :tanggal_selesai,
                updated_at = NOW()
            WHERE id = :id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id'              => $id,
            ':tahun'           => $data['tahun'],
            ':semester'        => $data['semester'],
            ':tanggal_mulai'   => $data['tanggal_mulai'],
            ':tanggal_selesai' => $data['tanggal_selesai']
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete tahun ajaran (hard delete - tidak soft delete)
     *
     * @param int $id ID tahun ajaran
     * @return bool TRUE jika berhasil
     */
    public function deleteTahunAjaran(int $id): bool
    {
        $sql = "DELETE FROM tahun_ajaran WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
