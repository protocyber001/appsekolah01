<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * KkmModel — Kelola KKM (Kriteria Ketuntasan Minimal) per Mapel
 * ═══════════════════════════════════════════════════════════════════════════
 * KKM per mapel per tahun ajaran
 * ═══════════════════════════════════════════════════════════════════════════
 */
class KkmModel extends Model
{
    protected string $table = 'kkm';
    protected bool $softDelete = false; // KKM tidak pakai soft delete

    /**
     * Ambil semua KKM untuk tahun ajaran tertentu
     *
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getByTahunAjaran(int $tahunAjaranId): array
    {
        $sql = "
            SELECT k.*, 
                   m.kode AS kode_mapel, 
                   m.nama AS nama_mapel
            FROM {$this->table} k
            JOIN mapel m ON k.mapel_id = m.id
            WHERE k.tahun_ajaran_id = :tahun_ajaran_id
            AND m.deleted_at IS NULL
            AND m.is_active = 1
            ORDER BY m.nama ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil KKM untuk mapel tertentu di tahun ajaran tertentu
     * Jika tidak ada, return nilai default dari settings
     *
     * @param int $mapelId
     * @param int $tahunAjaranId
     *
     * @return float
     */
    public function getKkmMapel(int $mapelId, int $tahunAjaranId): float
    {
        $sql = "
            SELECT nilai_kkm 
            FROM {$this->table}
            WHERE mapel_id = :mapel_id
            AND tahun_ajaran_id = :tahun_ajaran_id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':mapel_id'        => $mapelId,
            ':tahun_ajaran_id' => $tahunAjaranId
        ]);

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($result) {
            return (float) $result['nilai_kkm'];
        }

        // Ambil dari settings jika tidak ada
        return $this->getKkmDefault();
    }

    /**
     * Ambil nilai KKM default dari tabel settings
     *
     * @return float
     */
    private function getKkmDefault(): float
    {
        $sql = "
            SELECT value 
            FROM settings 
            WHERE key_name = 'kkm_default' 
            LIMIT 1
        ";

        $stmt = $this->pdo->query($sql);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $result ? (float) $result['value'] : 70.00;
    }

    /**
     * Update atau insert KKM untuk mapel tertentu
     *
     * @param int $mapelId
     * @param int $tahunAjaranId
     * @param float $nilaiKkm
     * @param string|null $keterangan
     *
     * @return bool
     */
    public function updateKkm(
        int $mapelId,
        int $tahunAjaranId,
        float $nilaiKkm,
        ?string $keterangan = null,
    ): bool
    {
        // Validasi nilai KKM
        if ($nilaiKkm < 0 || $nilaiKkm > 100) {
            throw new \Exception("Nilai KKM harus antara 0-100");
        }

        $sql = "
            INSERT INTO {$this->table} 
            (mapel_id, tahun_ajaran_id, nilai_kkm, keterangan, created_at, updated_at)
            VALUES (:mapel_id, :tahun_ajaran_id, :nilai_kkm, :keterangan, NOW(), NOW())
            ON DUPLICATE KEY UPDATE 
                nilai_kkm = VALUES(nilai_kkm),
                keterangan = VALUES(keterangan),
                updated_at = NOW()
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':mapel_id'        => $mapelId,
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':nilai_kkm'       => $nilaiKkm,
            ':keterangan'      => $keterangan
        ]);
    }

    /**
     * Inisialisasi KKM untuk semua mapel aktif di tahun ajaran tertentu
     *
     * @param int $tahunAjaranId
     *
     * @return bool
     */
    public function initKkmTahunAjaran(int $tahunAjaranId): bool
    {
        $defaultKkm = $this->getKkmDefault();

        $sql = "
            INSERT IGNORE INTO {$this->table} 
            (mapel_id, tahun_ajaran_id, nilai_kkm, created_at, updated_at)
            SELECT id, :tahun_ajaran_id, :nilai_kkm, NOW(), NOW()
            FROM mapel
            WHERE deleted_at IS NULL
            AND is_active = 1
        ";

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':nilai_kkm'       => $defaultKkm
        ]);
    }

    /**
     * Batch update KKM untuk multiple mapel
     *
     * @param int $tahunAjaranId
     * @param array $kkmData [mapel_id => nilai_kkm, ...]
     *
     * @return bool
     */
    public function updateKkmBatch(int $tahunAjaranId, array $kkmData): bool
    {
        try {
            $this->pdo->beginTransaction();

            foreach ($kkmData as $mapelId => $nilaiKkm) {
                $this->updateKkm((int)$mapelId, $tahunAjaranId, (float)$nilaiKkm);
            }

            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Cari tahun ajaran sebelumnya yang memiliki data KKM
     *
     * @param int $tahunAjaranId
     *
     * @return int|null Tahun ajaran ID sebelumnya yang punya KKM, atau null jika tidak ada
     */
    public function findPreviousTahunAjaranWithKkm(int $tahunAjaranId): ?int
    {
        $sql = "
            SELECT DISTINCT k.tahun_ajaran_id
            FROM {$this->table} k
            WHERE k.tahun_ajaran_id < :tahun_ajaran_id
            ORDER BY k.tahun_ajaran_id DESC
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return $result ? (int)$result['tahun_ajaran_id'] : null;
    }

    /**
     * Duplikat KKM dari tahun ajaran sumber ke tahun ajaran target
     * Hanya duplikat mapel yang ada di sumber dan tidak ada di target
     *
     * @param int $sourceTahunAjaranId
     * @param int $targetTahunAjaranId
     *
     * @return int Jumlah record yang ditambahkan
     */
    public function duplicateKkmFromTahunAjaran(
        int $sourceTahunAjaranId,
        int $targetTahunAjaranId,
    ): int
    {
        // Insert KKM dari source ke target, abaikan yang sudah ada
        $sql = "
            INSERT IGNORE INTO {$this->table} (mapel_id, tahun_ajaran_id,
                nilai_kkm, created_at, updated_at)
            SELECT mapel_id, :target_tahun_ajaran_id, nilai_kkm, NOW(), NOW()
            FROM {$this->table}
            WHERE tahun_ajaran_id = :source_tahun_ajaran_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':source_tahun_ajaran_id' => $sourceTahunAjaranId,
            ':target_tahun_ajaran_id' => $targetTahunAjaranId
        ]);

        return $stmt->rowCount();
    }
}
