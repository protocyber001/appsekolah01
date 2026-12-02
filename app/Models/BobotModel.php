<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * BobotModel — Kelola Bobot Penilaian (UH, UTS, UAS, Tugas, Praktik)
 * ═══════════════════════════════════════════════════════════════════════════
 * Bobot nilai per tahun ajaran. Total bobot HARUS = 100%
 * ═══════════════════════════════════════════════════════════════════════════
 */
class BobotModel extends Model
{
    protected string $table = 'bobot_nilai';
    protected bool $softDelete = false; // Bobot tidak pakai soft delete

    /**
     * Ambil semua bobot untuk tahun ajaran tertentu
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
            ORDER BY FIELD(jenis_nilai, 'UH', 'UTS', 'UAS', 'Tugas', 'Praktik')
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Hitung total bobot untuk tahun ajaran tertentu
     * Total HARUS = 100
     *
     * @param int $tahunAjaranId
     *
     * @return float
     */
    public function getTotalBobot(int $tahunAjaranId): float
    {
        $sql = "
            SELECT SUM(bobot) AS total 
            FROM {$this->table}
            WHERE tahun_ajaran_id = :tahun_ajaran_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (float) ($result['total'] ?? 0);
    }

    /**
     * Update bobot nilai dengan validasi
     * Transaction: loop per jenis_nilai
     *
     * @param int $tahunAjaranId
     * @param array $bobotData ['UH' => 20, 'UTS' => 30, ...]
     *
     * @return bool
     * @throws \Exception jika total != 100
     */
    public function updateBobot(int $tahunAjaranId, array $bobotData): bool
    {
        // Validasi: total harus = 100
        $total = array_sum($bobotData);
        if ($total != 100) {
            throw new \Exception("Total bobot harus 100%. Saat ini: {$total}%");
        }

        try {
            $this->pdo->beginTransaction();

            $sql = "
                INSERT INTO {$this->table} 
                (tahun_ajaran_id, jenis_nilai, bobot, updated_at) 
                VALUES (:tahun_ajaran_id, :jenis_nilai, :bobot, NOW())
                ON DUPLICATE KEY UPDATE 
                    bobot = VALUES(bobot),
                    updated_at = NOW()
            ";

            $stmt = $this->pdo->prepare($sql);

            foreach ($bobotData as $jenisNilai => $bobot) {
                // Validasi jenis nilai
                $allowedJenis = ['UH', 'UTS', 'UAS', 'Tugas', 'Praktik'];
                if (!in_array($jenisNilai, $allowedJenis)) {
                    throw new \Exception("Jenis nilai tidak valid: {$jenisNilai}");
                }

                // Validasi bobot range
                if ($bobot < 0 || $bobot > 100) {
                    throw new \Exception("Bobot {$jenisNilai} tidak valid: {$bobot}");
                }

                $stmt->execute([
                    ':tahun_ajaran_id' => $tahunAjaranId,
                    ':jenis_nilai'     => $jenisNilai,
                    ':bobot'           => $bobot
                ]);
            }

            $this->pdo->commit();
            return true;
        } catch (\Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Ambil bobot default jika belum ada setting di tahun ajaran ini
     *
     * @return array
     */
    public function getBobotDefault(): array
    {
        return [
            'UH'      => 20,
            'UTS'     => 30,
            'UAS'     => 40,
            'Tugas'   => 5,
            'Praktik' => 5
        ];
    }

    /**
     * Inisialisasi bobot untuk tahun ajaran baru
     *
     * @param int $tahunAjaranId
     *
     * @return bool
     */
    public function initBobotTahunAjaran(int $tahunAjaranId): bool
    {
        $existing = $this->getByTahunAjaran($tahunAjaranId);
        if (!empty($existing)) {
            return true; // Sudah ada
        }

        return $this->updateBobot($tahunAjaranId, $this->getBobotDefault());
    }
}
