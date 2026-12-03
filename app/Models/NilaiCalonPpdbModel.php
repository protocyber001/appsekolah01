<?php

/**
 * NilaiCalonPpdbModel
 * Model untuk tabel nilai_calon_ppdb
 */
class NilaiCalonPpdbModel extends Model
{
    protected string $table = 'nilai_calon_ppdb';
    protected string $pk = 'id';
    protected bool $softDelete = true;

    /**
     * Pastikan row nilai awal tersedia untuk calon+seleksi.
     * - Jika row aktif sudah ada: tidak membuat duplikat.
     * - Jika hanya ada row soft-delete: restore row tersebut.
     * - Jika belum ada sama sekali: insert row baru dengan nilai default 0.
     */
    public function ensureInitialZeroRow(int $calonId, int $seleksiId): bool
    {
        if ($calonId <= 0 || $seleksiId <= 0) {
            return false;
        }

        $existing = $this->findOneWhere([
            'calon_id' => $calonId,
            'seleksi_id' => $seleksiId,
        ]);

        if ($existing) {
            return false;
        }

        $restoreSql = "
            UPDATE {$this->table}
            SET deleted_at = NULL,
                deleted_by = NULL,
                updated_at = NOW()
            WHERE calon_id = :calon_id
              AND seleksi_id = :seleksi_id
              AND deleted_at IS NOT NULL
            ORDER BY id DESC
            LIMIT 1
        ";
        $restoreStmt = $this->pdo->prepare($restoreSql);
        $restoreStmt->execute([
            ':calon_id' => $calonId,
            ':seleksi_id' => $seleksiId,
        ]);

        if ($restoreStmt->rowCount() > 0) {
            return true;
        }

        $insertSql = "
            INSERT INTO {$this->table}
                (
                    calon_id, seleksi_id, nilai_ujian_internal, nilai_tka,
                    nilai_rapor_8_9, poin_prestasi_raw, nilai_prestasi,
                    nilai_akhir_komposit, input_at, catatan
                )
            SELECT
                :calon_id, :seleksi_id, 0, 0, 0, 0, 0, 0, NOW(), :catatan
            FROM DUAL
            WHERE NOT EXISTS (
                SELECT 1
                FROM {$this->table}
                WHERE calon_id = :calon_id_exists
                  AND seleksi_id = :seleksi_id_exists
                  AND deleted_at IS NULL
            )
        ";
        $insertStmt = $this->pdo->prepare($insertSql);
        $insertStmt->execute([
            ':calon_id' => $calonId,
            ':seleksi_id' => $seleksiId,
            ':catatan' => 'Auto-seed nilai awal setelah dokumen wajib upload lengkap',
            ':calon_id_exists' => $calonId,
            ':seleksi_id_exists' => $seleksiId,
        ]);

        return $insertStmt->rowCount() > 0;
    }

    private function ensureHistoryTableExists(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }

        $sql = '
            CREATE TABLE IF NOT EXISTS nilai_calon_ppdb_history (
                id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
                nilai_calon_ppdb_id INT UNSIGNED NOT NULL,
                calon_id INT UNSIGNED NOT NULL,
                seleksi_id INT UNSIGNED NOT NULL,
                changed_by INT UNSIGNED NULL,
                changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                old_nilai_ujian_internal DECIMAL(5,2) NULL,
                old_nilai_tka DECIMAL(5,2) NULL,
                old_nilai_rapor_8_9 DECIMAL(5,2) NULL,
                old_poin_prestasi_raw INT NULL,
                old_nilai_prestasi DECIMAL(5,2) NULL,
                old_nilai_akhir_komposit DECIMAL(5,2) NULL,
                new_nilai_ujian_internal DECIMAL(5,2) NULL,
                new_nilai_tka DECIMAL(5,2) NULL,
                new_nilai_rapor_8_9 DECIMAL(5,2) NULL,
                new_poin_prestasi_raw INT NULL,
                new_nilai_prestasi DECIMAL(5,2) NULL,
                new_nilai_akhir_komposit DECIMAL(5,2) NULL,
                note VARCHAR(255) NULL,
                INDEX idx_nilai_calon_hist_calon (calon_id),
                INDEX idx_nilai_calon_hist_seleksi (seleksi_id),
                INDEX idx_nilai_calon_hist_changed_at (changed_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ';

        $this->pdo->exec($sql);
        $checked = true;
    }

    public function getListWithCalon(
        int $seleksiId,
        int $page = 1,
        int $limit = 25,
        string $search = '',
        string $status = '',
        bool $hasPrestasi = false,
        bool $hasBelumInput = false
    ): array {
        $offset = max(0, ($page - 1) * $limit);
        $params = [':seleksi_id' => $seleksiId];

        $where = 'cs.deleted_at IS NULL AND csn.deleted_at IS NULL '
            . 'AND csn.seleksi_id = :seleksi_id';
        if ($search !== '') {
            $where .= ' AND (cs.nama_lengkap LIKE :search_nama '
                . 'OR cs.email LIKE :search_email OR cs.no_hp LIKE :search_hp)';
            $searchLike = '%' . $search . '%';
            $params[':search_nama'] = $searchLike;
            $params[':search_email'] = $searchLike;
            $params[':search_hp'] = $searchLike;
        }
        if ($status !== '') {
            $where .= ' AND cs.status = :status';
            $params[':status'] = $status;
        }
        if ($hasPrestasi) {
            $where .= ' AND EXISTS (SELECT 1 FROM berkas_calon b '
                . "WHERE b.calon_id = cs.id AND b.jenis_berkas LIKE 'prestasi_%' "
                . 'AND b.deleted_at IS NULL)';
        }
        if ($hasBelumInput) {
            $where .= ' AND (COALESCE(csn.nilai_ujian_internal, 0) = 0 '
                . 'AND COALESCE(csn.nilai_tka, 0) = 0 '
                . 'AND COALESCE(csn.nilai_rapor_8_9, 0) = 0)';
        }

        $countSql = "
            SELECT COUNT(*)
            FROM nilai_calon_ppdb csn
            INNER JOIN calon_siswa cs ON cs.id = csn.calon_id
            WHERE {$where}
        ";
        $stmt = $this->pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $sql = "
            SELECT
                csn.id,
                csn.calon_id,
                csn.seleksi_id,
                csn.nilai_ujian_internal,
                csn.nilai_tka,
                csn.nilai_rapor_8_9,
                csn.poin_prestasi_raw,
                csn.nilai_prestasi,
                csn.nilai_akhir_komposit,
                csn.updated_at,
                (
                    SELECT COUNT(*) + 1
                    FROM nilai_calon_ppdb r
                    INNER JOIN calon_siswa rc ON rc.id = r.calon_id
                    WHERE r.seleksi_id = csn.seleksi_id
                      AND r.deleted_at IS NULL
                      AND rc.deleted_at IS NULL
                      AND (
                          r.nilai_akhir_komposit > csn.nilai_akhir_komposit
                          OR (
                              r.nilai_akhir_komposit = csn.nilai_akhir_komposit
                              AND r.calon_id < csn.calon_id
                          )
                      )
                ) AS ranking_global,
                cs.nama_lengkap,
                cs.email,
                cs.no_hp,
                cs.status
            FROM nilai_calon_ppdb csn
            INNER JOIN calon_siswa cs ON cs.id = csn.calon_id
            WHERE {$where}
            ORDER BY csn.nilai_akhir_komposit DESC, cs.id ASC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'last_page' => max(1, (int) ceil($total / $limit)),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    public function getExportRows(
        int $seleksiId,
        string $search = '',
        string $status = '',
        bool $hasPrestasi = false,
        bool $hasBelumInput = false
    ): array {
        $params = [':seleksi_id' => $seleksiId];
        $where = 'cs.deleted_at IS NULL AND csn.deleted_at IS NULL '
            . 'AND csn.seleksi_id = :seleksi_id';

        if ($search !== '') {
            $where .= ' AND (cs.nama_lengkap LIKE :search_nama '
                . 'OR cs.email LIKE :search_email OR cs.no_hp LIKE :search_hp)';
            $searchLike = '%' . $search . '%';
            $params[':search_nama'] = $searchLike;
            $params[':search_email'] = $searchLike;
            $params[':search_hp'] = $searchLike;
        }
        if ($status !== '') {
            $where .= ' AND cs.status = :status';
            $params[':status'] = $status;
        }
        if ($hasPrestasi) {
            $where .= ' AND EXISTS (SELECT 1 FROM berkas_calon b '
                . "WHERE b.calon_id = cs.id AND b.jenis_berkas LIKE 'prestasi_%' "
                . 'AND b.deleted_at IS NULL)';
        }
        if ($hasBelumInput) {
            $where .= ' AND (COALESCE(csn.nilai_ujian_internal, 0) = 0 '
                . 'AND COALESCE(csn.nilai_tka, 0) = 0 '
                . 'AND COALESCE(csn.nilai_rapor_8_9, 0) = 0)';
        }

        $sql = "
            SELECT
                cs.id AS calon_id,
                cs.nama_lengkap,
                cs.email,
                cs.no_hp,
                cs.status,
                csn.nilai_ujian_internal,
                csn.nilai_tka,
                csn.nilai_rapor_8_9,
                csn.poin_prestasi_raw,
                csn.nilai_prestasi,
                csn.nilai_akhir_komposit,
                csn.updated_at
            FROM nilai_calon_ppdb csn
            INNER JOIN calon_siswa cs ON cs.id = csn.calon_id
            WHERE {$where}
            ORDER BY csn.nilai_akhir_komposit DESC, cs.id ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function syncPrestasiComponentsBySeleksi(int $seleksiId): void
    {
        $sql = "
            UPDATE nilai_calon_ppdb n
            LEFT JOIN (
                SELECT
                    pcs.calon_siswa_id AS calon_id,
                    COALESCE(SUM(
                        COALESCE(
                            pcs.poin_prestasi,
                            ROUND(
                                COALESCE(ppm.poin_base, 0) *
                                CASE pcs.peringkat
                                    WHEN '1st' THEN 1.00
                                    WHEN '2nd' THEN 0.80
                                    WHEN '3rd' THEN 0.60
                                    WHEN 'peserta' THEN 0.30
                                    ELSE 0.20
                                END
                            )
                        )
                    ), 0) AS total_poin
                FROM prestasi_calon_siswa pcs
                LEFT JOIN poin_prestasi_master ppm
                       ON ppm.jenis_prestasi = pcs.jenis_prestasi
                      AND ppm.tingkat = pcs.tingkat
                      AND ppm.aktif = 1
                WHERE pcs.is_deleted = 0
                  AND pcs.verified = 1
                GROUP BY pcs.calon_siswa_id
            ) p ON p.calon_id = n.calon_id
            SET
                n.poin_prestasi_raw = COALESCE(p.total_poin, 0),
                n.nilai_prestasi = LEAST(100, GREATEST(0, COALESCE(p.total_poin, 0))),
                n.nilai_akhir_komposit = ROUND(
                    (n.nilai_ujian_internal * COALESCE(n.bobot_internal, 0.30)) +
                    (n.nilai_tka * COALESCE(n.bobot_tka, 0.30)) +
                    (n.nilai_rapor_8_9 * COALESCE(n.bobot_rapor, 0.30)) +
                    (LEAST(100, GREATEST(0, COALESCE(p.total_poin, 0)))
                    * COALESCE(n.bobot_prestasi, 0.10))
                , 2),
                n.updated_at = NOW()
            WHERE n.seleksi_id = :seleksi_id
              AND n.deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':seleksi_id' => $seleksiId]);

        // Sinkronkan ke hasil_seleksi (nilai_akhir)
        $syncSql = "
            INSERT INTO hasil_seleksi (
                calon_id, seleksi_id, status_seleksi, nilai_akhir,
                urutan_rangking, catatan, created_at, updated_at
            )
            SELECT
                n.calon_id,
                n.seleksi_id,
                'cadangan',
                n.nilai_akhir_komposit,
                NULL,
                'Sync otomatis komponen prestasi',
                NOW(),
                NOW()
            FROM nilai_calon_ppdb n
            WHERE n.seleksi_id = :seleksi_id
              AND n.deleted_at IS NULL
            ON DUPLICATE KEY UPDATE
                nilai_akhir = VALUES(nilai_akhir),
                updated_at = NOW()
        ";
        $syncStmt = $this->pdo->prepare($syncSql);
        $syncStmt->execute([':seleksi_id' => $seleksiId]);

        $this->rerankSeleksi($seleksiId);
    }

    public function updateKomponenNilai(
        int $calonId,
        int $seleksiId,
        array $nilaiData,
        ?int $inputBy = null
    ): bool {
        $bobotInternal = 0.30;
        $bobotTka = 0.30;
        $bobotRapor = 0.30;
        $bobotPrestasi = 0.10;

        $nilaiInternal = (float) $nilaiData['nilai_ujian_internal'];
        $nilaiTka = (float) $nilaiData['nilai_tka'];
        $nilaiRapor = (float) $nilaiData['nilai_rapor_8_9'];
        $existing = $this->findOneWhere([
            'calon_id' => $calonId,
            'seleksi_id' => $seleksiId,
        ]);
        if (!$existing) {
            return false;
        }

        $prestasi = $this->getPrestasiComponentByCalon($calonId);
        $poinPrestasiRaw = (int) $prestasi['poin_prestasi_raw'];
        $nilaiPrestasi = (float) $prestasi['nilai_prestasi'];

        $nilaiAkhir = round(
            ($nilaiInternal * $bobotInternal)
            + ($nilaiTka * $bobotTka)
            + ($nilaiRapor * $bobotRapor)
            + ($nilaiPrestasi * $bobotPrestasi),
            2
        );

        $sql = '
            UPDATE nilai_calon_ppdb
            SET nilai_ujian_internal = :nilai_internal,
                nilai_tka = :nilai_tka,
                nilai_rapor_8_9 = :nilai_rapor,
                poin_prestasi_raw = :poin_prestasi_raw,
                nilai_prestasi = :nilai_prestasi,
                nilai_akhir_komposit = :nilai_akhir,
                input_by = :input_by,
                input_at = NOW(),
                updated_at = NOW()
            WHERE calon_id = :calon_id
              AND seleksi_id = :seleksi_id
              AND deleted_at IS NULL
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $ok = $stmt->execute([
            ':nilai_internal' => $nilaiInternal,
            ':nilai_tka' => $nilaiTka,
            ':nilai_rapor' => $nilaiRapor,
            ':poin_prestasi_raw' => $poinPrestasiRaw,
            ':nilai_prestasi' => $nilaiPrestasi,
            ':nilai_akhir' => $nilaiAkhir,
            ':input_by' => $inputBy,
            ':calon_id' => $calonId,
            ':seleksi_id' => $seleksiId,
        ]);

        if (!$ok || $stmt->rowCount() <= 0) {
            return false;
        }

        $this->insertHistory(
            (int) $existing['id'],
            $calonId,
            $seleksiId,
            $existing,
            [
                'nilai_ujian_internal' => $nilaiInternal,
                'nilai_tka' => $nilaiTka,
                'nilai_rapor_8_9' => $nilaiRapor,
                'poin_prestasi_raw' => $poinPrestasiRaw,
                'nilai_prestasi' => $nilaiPrestasi,
                'nilai_akhir_komposit' => $nilaiAkhir,
            ],
            $inputBy
        );

        $this->syncHasilSeleksi($calonId, $seleksiId, $nilaiAkhir);
        $this->rerankSeleksi($seleksiId);

        return true;
    }

    public function getPrestasiComponentByCalon(int $calonId): array
    {
        $sql = "
            SELECT
                COALESCE(SUM(
                    COALESCE(
                        pcs.poin_prestasi,
                        ROUND(
                            COALESCE(ppm.poin_base, 0) *
                            CASE pcs.peringkat
                                WHEN '1st' THEN 1.00
                                WHEN '2nd' THEN 0.80
                                WHEN '3rd' THEN 0.60
                                WHEN 'peserta' THEN 0.30
                                ELSE 0.20
                            END
                        )
                    )
                ), 0) AS total_poin
            FROM prestasi_calon_siswa pcs
            LEFT JOIN poin_prestasi_master ppm
                   ON ppm.jenis_prestasi = pcs.jenis_prestasi
                  AND ppm.tingkat = pcs.tingkat
                  AND ppm.aktif = 1
            WHERE pcs.calon_siswa_id = :calon_id
              AND pcs.is_deleted = 0
              AND pcs.verified = 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId]);
        $raw = (int) $stmt->fetchColumn();
        $nilaiPrestasi = (float) min(100, max(0, $raw));

        return [
            'poin_prestasi_raw' => $raw,
            'nilai_prestasi' => $nilaiPrestasi,
        ];
    }

    public function getHistoryByCalon(int $calonId, int $seleksiId, int $limit = 30): array
    {
        $this->ensureHistoryTableExists();

        $limit = max(1, min(200, $limit));
        $sql = '
            SELECT
                h.*,
                u.nama_lengkap AS changed_by_name
            FROM nilai_calon_ppdb_history h
            LEFT JOIN users u ON u.id = h.changed_by
            WHERE h.calon_id = :calon_id
              AND h.seleksi_id = :seleksi_id
            ORDER BY h.changed_at DESC, h.id DESC
            LIMIT :limit
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':calon_id', $calonId, PDO::PARAM_INT);
        $stmt->bindValue(':seleksi_id', $seleksiId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getNilaiDanRankingByCalon(int $calonId, int $seleksiId): array|false
    {
        $sql = '
            SELECT
                t.nilai_akhir_komposit,
                (
                    SELECT COUNT(*) + 1
                    FROM nilai_calon_ppdb r
                    INNER JOIN calon_siswa rc ON rc.id = r.calon_id
                    WHERE r.seleksi_id = t.seleksi_id
                      AND r.deleted_at IS NULL
                      AND rc.deleted_at IS NULL
                      AND (
                          r.nilai_akhir_komposit > t.nilai_akhir_komposit
                          OR (
                              r.nilai_akhir_komposit = t.nilai_akhir_komposit
                              AND r.calon_id < t.calon_id
                          )
                      )
                ) AS ranking_global
            FROM nilai_calon_ppdb t
            INNER JOIN calon_siswa cs ON cs.id = t.calon_id
            WHERE t.calon_id = :calon_id
              AND t.seleksi_id = :seleksi_id
              AND t.deleted_at IS NULL
              AND cs.deleted_at IS NULL
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':calon_id' => $calonId,
            ':seleksi_id' => $seleksiId,
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    private function insertHistory(
        int $nilaiCalonPpdbId,
        int $calonId,
        int $seleksiId,
        array $oldData,
        array $newData,
        ?int $changedBy
    ): void {
        $this->ensureHistoryTableExists();

        $sql = '
            INSERT INTO nilai_calon_ppdb_history (
                nilai_calon_ppdb_id, calon_id, seleksi_id, changed_by, changed_at,
                old_nilai_ujian_internal, old_nilai_tka, old_nilai_rapor_8_9,
                old_poin_prestasi_raw, old_nilai_prestasi, old_nilai_akhir_komposit,
                new_nilai_ujian_internal, new_nilai_tka, new_nilai_rapor_8_9,
                new_poin_prestasi_raw, new_nilai_prestasi, new_nilai_akhir_komposit,
                note
            ) VALUES (
                :nilai_calon_ppdb_id, :calon_id, :seleksi_id, :changed_by, NOW(),
                :old_nilai_internal, :old_nilai_tka, :old_nilai_rapor,
                :old_poin_prestasi_raw, :old_nilai_prestasi, :old_nilai_akhir,
                :new_nilai_internal, :new_nilai_tka, :new_nilai_rapor,
                :new_poin_prestasi_raw, :new_nilai_prestasi, :new_nilai_akhir,
                :note
            )
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nilai_calon_ppdb_id' => $nilaiCalonPpdbId,
            ':calon_id' => $calonId,
            ':seleksi_id' => $seleksiId,
            ':changed_by' => $changedBy,
            ':old_nilai_internal' => (float) ($oldData['nilai_ujian_internal'] ?? 0),
            ':old_nilai_tka' => (float) ($oldData['nilai_tka'] ?? 0),
            ':old_nilai_rapor' => (float) ($oldData['nilai_rapor_8_9'] ?? 0),
            ':old_poin_prestasi_raw' => (int) ($oldData['poin_prestasi_raw'] ?? 0),
            ':old_nilai_prestasi' => (float) ($oldData['nilai_prestasi'] ?? 0),
            ':old_nilai_akhir' => (float) ($oldData['nilai_akhir_komposit'] ?? 0),
            ':new_nilai_internal' => (float) ($newData['nilai_ujian_internal'] ?? 0),
            ':new_nilai_tka' => (float) ($newData['nilai_tka'] ?? 0),
            ':new_nilai_rapor' => (float) ($newData['nilai_rapor_8_9'] ?? 0),
            ':new_poin_prestasi_raw' => (int) ($newData['poin_prestasi_raw'] ?? 0),
            ':new_nilai_prestasi' => (float) ($newData['nilai_prestasi'] ?? 0),
            ':new_nilai_akhir' => (float) ($newData['nilai_akhir_komposit'] ?? 0),
            ':note' => 'Perubahan via form Input Nilai PPDB',
        ]);
    }

    private function syncHasilSeleksi(int $calonId, int $seleksiId, float $nilaiAkhir): void
    {
        $sql = "
            INSERT INTO hasil_seleksi (
                calon_id, seleksi_id, status_seleksi, nilai_akhir,
                urutan_rangking, catatan, created_at, updated_at
            ) VALUES (
                :calon_id, :seleksi_id, 'cadangan', :nilai_akhir, NULL,
                'Sync dari nilai_calon_ppdb', NOW(), NOW()
            )
            ON DUPLICATE KEY UPDATE
                nilai_akhir = VALUES(nilai_akhir),
                updated_at = NOW()
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':calon_id' => $calonId,
            ':seleksi_id' => $seleksiId,
            ':nilai_akhir' => $nilaiAkhir,
        ]);
    }

    private function rerankSeleksi(int $seleksiId): void
    {
        $stmt = $this->pdo->prepare('
            SELECT id
            FROM hasil_seleksi
            WHERE seleksi_id = :seleksi_id
              AND deleted_at IS NULL
            ORDER BY nilai_akhir DESC, id ASC
        ');
        $stmt->execute([':seleksi_id' => $seleksiId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $updateStmt = $this->pdo->prepare('
            UPDATE hasil_seleksi
            SET urutan_rangking = :rank,
                updated_at = NOW()
            WHERE id = :id
        ');

        $rank = 1;
        foreach ($rows as $row) {
            $updateStmt->execute([
                ':rank' => $rank,
                ':id' => (int) $row['id'],
            ]);
            $rank++;
        }
    }
}
