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
     *
     * @param int $calonId
     * @param int $seleksiId
     *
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

    private function getSchoolCoordinates(): array
    {
        $sql = "
            SELECT nama_pengaturan, nilai_pengaturan
            FROM pengaturan
            WHERE nama_pengaturan IN ('latitude_sekolah', 'longitude_sekolah')
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $row) {
            $key = (string) ($row['nama_pengaturan'] ?? '');
            $map[$key] = (string) ($row['nilai_pengaturan'] ?? '');
        }

        return [
            'lat' => isset($map['latitude_sekolah']) ? (float) $map['latitude_sekolah'] : null,
            'lon' => isset($map['longitude_sekolah']) ? (float) $map['longitude_sekolah'] : null,
        ];
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }

    private function isWithinRadius(
        array $row,
        float $schoolLat,
        float $schoolLon,
        float $radiusKm
    ): bool {
        $lat = isset($row['lat_domisili']) ? (float) $row['lat_domisili'] : 0.0;
        $lon = isset($row['lon_domisili']) ? (float) $row['lon_domisili'] : 0.0;

        if ($lat === 0.0 && $lon === 0.0) {
            return false;
        }

        $distanceKm = $this->haversineKm($lat, $lon, $schoolLat, $schoolLon);
        return $distanceKm <= $radiusKm;
    }

    /**
     * Get hasil seleksi dengan join ke calon_siswa
     *
     * @param int $calonId
     * @param int $seleksiId
     *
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
     * Cek apakah calon memiliki hasil di seleksi LAIN (berbeda dari currentSeleksiId).
     * Digunakan untuk mendeteksi calon cadangan yang sudah menerima penawaran
     * ke periode berikutnya.
     *
     * @return array|false — row hasil_seleksi + nama seleksi tujuan, atau false
     */
    public function getOtherSeleksiResultForCalon(int $calonId, int $currentSeleksiId): array|false
    {
        $sql = "
            SELECT hs.*, s.nama AS seleksi_nama
            FROM {$this->table} hs
            JOIN seleksi_ppdb s ON hs.seleksi_id = s.id
            WHERE hs.calon_id = :calon_id
              AND hs.seleksi_id != :current_seleksi_id
              AND hs.deleted_at IS NULL
            ORDER BY hs.created_at DESC
            LIMIT 1
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':calon_id' => $calonId, ':current_seleksi_id' => $currentSeleksiId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Get hasil seleksi per periode dengan sorting
     *
     * @param int $seleksiId
     * @param string $statusFilter 'diterima', 'ditolak', 'cadangan', atau '' (semua)
     * @param int $page
     * @param int $perPage
     *
     * @return array
     */
    public function getBySeleksi(
        int $seleksiId,
        string $statusFilter = '',
        int $page = 1,
        int $perPage = 20
    ): array {
        $conditions = ['seleksi_id' => $seleksiId];
        if (!empty($statusFilter)) {
            $conditions['status_seleksi'] = $statusFilter;
        }

        return $this->paginate(
            $page,
            $perPage,
            $conditions,
            'urutan_rangking ASC, nilai_akhir DESC'
        );
    }

    /**
     * Get hasil seleksi dengan detail calon
     *
     * @param int $seleksiId
     * @param string $statusFilter
     * @param int $page
     * @param int $perPage
     *
     * @return array
     */
    public function getDetailBySeleksi(
        int $seleksiId,
        string $statusFilter = '',
        int $page = 1,
        int $perPage = 20
    ): array {
        $conditions = ['hs.seleksi_id' => $seleksiId];
        $whereClause = 'hs.seleksi_id = :seleksi_id';

        if (!empty($statusFilter)) {
            $whereClause .= ' AND hs.status_seleksi = :status';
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
            WHERE " . $whereClause . '
            ORDER BY hs.urutan_rangking ASC, hs.nilai_akhir DESC
            LIMIT ' . (($page - 1) * $perPage) . ', ' . $perPage;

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
     *
     * @param int $hasilSeleksiId
     * @param string $statusSeleksi 'diterima', 'ditolak', 'cadangan'
     *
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
     *
     * @param int $hasilSeleksiId
     * @param float $nilaiAkhir
     * @param int $urutanRanking
     *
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
     *
     * @param int $seleksiId
     * @param int $tipeSort 1=nilai desc, 2=nilai asc, 3=fifo
     * @param int $maxDiterima Jumlah maksimal yang diterima
     * @param int $maxCadangan Jumlah maksimal yang dijadikan cadangan
     * @param array $domisiliConfig Konfigurasi domisili: apply_domisili,
     *                               persentase_domisili, radius_domisili_km
     *
     * @return array|false
     */
    public function batchUpdateRanking(
        int $seleksiId,
        int $tipeSort = 1,
        int $maxDiterima = 0,
        int $maxCadangan = 0,
        array $domisiliConfig = []
    ): array|false {
        // Get hasil yang akan diranking
        $orderBy = match ($tipeSort) {
            2 => 'nilai_akhir ASC',
            3 => 'hs.created_at ASC',
            default => 'nilai_akhir DESC',
        };

        $sql = "
            SELECT hs.id, hs.nilai_akhir, hs.created_at, cs.lat_domisili, cs.lon_domisili,
                EXISTS (
                    SELECT 1
                    FROM berkas_calon b
                    WHERE b.calon_id = hs.calon_id
                      AND b.deleted_at IS NULL
                      AND b.jenis_berkas LIKE 'prestasi_%'
                ) AS has_prestasi_berkas
            FROM {$this->table} hs
            LEFT JOIN calon_siswa cs ON hs.calon_id = cs.id
            WHERE hs.seleksi_id = :seleksi_id
                            AND cs.deleted_at IS NULL
            ORDER BY " . $orderBy;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':seleksi_id' => $seleksiId]);
        $hasil = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = count($hasil);
        if ($total === 0) {
            return [
                'total' => 0,
                'diterima' => 0,
                'cadangan' => 0,
                'ditolak' => 0,
            ];
        }

        $maxDiterima = max(0, min($maxDiterima, $total));
        $maxCadangan = max(0, min($maxCadangan, max(0, $total - $maxDiterima)));

        $acceptedIds = [];
        $applyDomisili = (bool) ($domisiliConfig['apply_domisili'] ?? true);
        $domisiliPercent = (int) ($domisiliConfig['persentase_domisili'] ?? 90);
        $domisiliPercent = max(1, min(100, $domisiliPercent));
        $radiusDomisiliKm = (float) ($domisiliConfig['radius_domisili_km'] ?? 15.0);
        $prestasiAutoLolosTop = max(0, (int) ($domisiliConfig['prestasi_auto_lolos_top'] ?? 0));

        // Prioritaskan auto-lolos prestasi: ambil N pendaftar berkas prestasi
        // pertama sesuai urutan ranking.
        if ($prestasiAutoLolosTop > 0) {
            $prestasiPicked = 0;
            foreach ($hasil as $row) {
                if ($prestasiPicked >= $prestasiAutoLolosTop) {
                    break;
                }

                $hasPrestasi = (int) ($row['has_prestasi_berkas'] ?? 0) === 1;
                if ($hasPrestasi) {
                    $acceptedIds[(int) $row['id']] = true;
                    $prestasiPicked++;
                }
            }
        }

        $remainingAcceptedQuota = max(0, $maxDiterima - count($acceptedIds));

        $schoolCoords = $this->getSchoolCoordinates();
        $schoolLat = $schoolCoords['lat'];
        $schoolLon = $schoolCoords['lon'];

        if (
            $applyDomisili && $remainingAcceptedQuota > 0 && $radiusDomisiliKm > 0
            && $schoolLat !== null && $schoolLon !== null
        ) {
            $withinRadius = [];
            $outsideRadius = [];

            foreach ($hasil as $row) {
                if (isset($acceptedIds[(int) $row['id']])) {
                    continue;
                }

                if (
                    $this->isWithinRadius(
                        $row,
                        (float) $schoolLat,
                        (float) $schoolLon,
                        $radiusDomisiliKm
                    )
                ) {
                    $withinRadius[] = $row;
                } else {
                    $outsideRadius[] = $row;
                }
            }

            $withinCount = min(count($withinRadius), $remainingAcceptedQuota);
            $maxTotalByRatio = (int) floor(($withinCount * 100) / $domisiliPercent);
            if ($maxTotalByRatio < $withinCount) {
                $maxTotalByRatio = $withinCount;
            }

            $finalAccepted = min($remainingAcceptedQuota, $maxTotalByRatio);
            $outsideAllowed = max(0, $finalAccepted - $withinCount);

            $acceptedRows = array_merge(
                array_slice($withinRadius, 0, $withinCount),
                array_slice($outsideRadius, 0, $outsideAllowed)
            );

            foreach ($acceptedRows as $row) {
                $acceptedIds[(int) $row['id']] = true;
            }
        } else {
            $fallbackAccepted = [];
            foreach ($hasil as $row) {
                if (isset($acceptedIds[(int) $row['id']])) {
                    continue;
                }

                $fallbackAccepted[] = $row;
            }

            foreach (array_slice($fallbackAccepted, 0, $remainingAcceptedQuota) as $row) {
                $acceptedIds[(int) $row['id']] = true;
            }
        }

        $remainingIds = [];
        foreach ($hasil as $row) {
            $id = (int) $row['id'];
            if (!isset($acceptedIds[$id])) {
                $remainingIds[] = $id;
            }
        }

        $cadanganIds = [];
        foreach (array_slice($remainingIds, 0, $maxCadangan) as $id) {
            $cadanganIds[$id] = true;
        }

        $diterimaCount = 0;
        $cadanganCount = 0;
        $ditolakCount = 0;

        // Update dengan ranking
        $this->pdo->beginTransaction();
        $urutan = 1;
        foreach ($hasil as $row) {
            $id = (int) $row['id'];
            if (isset($acceptedIds[$id])) {
                $statusNew = 'diterima';
                $diterimaCount++;
            } elseif (isset($cadanganIds[$id])) {
                $statusNew = 'cadangan';
                $cadanganCount++;
            } else {
                $statusNew = 'ditolak';
                $ditolakCount++;
            }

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
                    ':id' => $id,
                ])
            ) {
                $this->pdo->rollBack();
                return false;
            }

            $urutan++;
        }

        $this->pdo->commit();
        return [
            'total' => $total,
            'diterima' => $diterimaCount,
            'cadangan' => $cadanganCount,
            'ditolak' => $ditolakCount,
        ];
    }

    /**
     * Hitung jumlah hasil seleksi per status
     *
     * @param int $seleksiId
     *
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
        $raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $stats = [
            'diterima' => 0,
            'cadangan' => 0,
            'ditolak' => 0,
            'total' => 0,
        ];

        foreach ($raw as $status => $count) {
            $statusKey = (string) $status;
            $countValue = (int) $count;

            if (array_key_exists($statusKey, $stats)) {
                $stats[$statusKey] = $countValue;
            }

            $stats['total'] += $countValue;
        }

        return $stats;
    }

    public function countByStatusFilter(int $seleksiId, string $statusFilter = ''): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE seleksi_id = :seleksi_id";
        $params = [':seleksi_id' => $seleksiId];

        if ($statusFilter !== '') {
            $sql .= ' AND status_seleksi = :status';
            $params[':status'] = $statusFilter;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getCadanganByResultIds(int $seleksiId, array $resultIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $resultIds)));
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "
            SELECT hs.id, hs.calon_id, hs.nilai_akhir, hs.urutan_rangking, hs.status_seleksi,
                   cs.nama_lengkap, cs.email
            FROM {$this->table} hs
            INNER JOIN calon_siswa cs ON cs.id = hs.calon_id
            WHERE hs.seleksi_id = ?
              AND hs.status_seleksi = 'cadangan'
              AND hs.id IN ({$placeholders})
            ORDER BY hs.urutan_rangking ASC, hs.nilai_akhir DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$seleksiId], $ids));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function duplicateResultToSeleksiByHasilId(
        int $sourceHasilId,
        int $targetSeleksiId
    ): array|false {
        $sqlSource = "
            SELECT hs.id, hs.calon_id, hs.nilai_akhir, hs.urutan_rangking,
                   src.nama AS source_seleksi_nama
            FROM {$this->table} hs
            INNER JOIN seleksi_ppdb src ON src.id = hs.seleksi_id
            WHERE hs.id = :id
            LIMIT 1
        ";
        $stmtSource = $this->pdo->prepare($sqlSource);
        $stmtSource->execute([':id' => $sourceHasilId]);
        $source = $stmtSource->fetch(PDO::FETCH_ASSOC);
        if (!$source) {
            return false;
        }

        $calonId = (int) ($source['calon_id'] ?? 0);
        if ($calonId <= 0) {
            return false;
        }

        $stmtExisting = $this->pdo->prepare(
            "SELECT id FROM {$this->table}
             WHERE calon_id = :calon_id AND seleksi_id = :seleksi_id LIMIT 1"
        );
        $stmtExisting->execute([
            ':calon_id' => $calonId,
            ':seleksi_id' => $targetSeleksiId,
        ]);
        $existing = $stmtExisting->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            return [
                'created' => false,
                'already_exists' => true,
                'id' => (int) ($existing['id'] ?? 0),
            ];
        }

        $catatan = 'Penawaran seleksi lanjutan dari periode '
            . (string) ($source['source_seleksi_nama'] ?? '-');
        $stmtInsert = $this->pdo->prepare(
            "INSERT INTO {$this->table}
                (calon_id, seleksi_id, status_seleksi, nilai_akhir,
                 urutan_rangking, catatan, created_at, updated_at)
             VALUES (:calon_id, :seleksi_id, 'cadangan', :nilai_akhir,
                     NULL, :catatan, NOW(), NOW())"
        );

        $ok = $stmtInsert->execute([
            ':calon_id' => $calonId,
            ':seleksi_id' => $targetSeleksiId,
            ':nilai_akhir' => $source['nilai_akhir'],
            ':catatan' => $catatan,
        ]);

        if (!$ok) {
            return false;
        }

        return [
            'created' => true,
            'already_exists' => false,
            'id' => (int) $this->pdo->lastInsertId(),
        ];
    }

    /**
     * Get nilai minimum untuk ranking tertentu
     *
     * @param int $seleksiId
     * @param int $urutanMax
     *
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

    /**
     * Set top non-accepted applicants to accepted for one selection period.
     * Scope can be limited to the first N rows shown on hasil page.
     *
     * @param int $seleksiId
     * @param int $topCount
     * @param int $displayLimit
     *
     * @return array|false
     */
    public function setTopNonDiterimaToDiterima(
        int $seleksiId,
        int $topCount = 10,
        int $displayLimit = 0
    ): array|false {
        $topCount = max(1, $topCount);
        $displayLimit = max(0, $displayLimit);

        $limitTop = (int) $topCount;
        $limitDisplay = (int) $displayLimit;

        if ($limitDisplay > 0) {
            $sql = "
                SELECT t.id
                FROM (
                    SELECT id, status_seleksi
                    FROM {$this->table}
                    WHERE seleksi_id = :seleksi_id
                    ORDER BY urutan_rangking ASC, nilai_akhir DESC
                    LIMIT {$limitDisplay}
                ) t
                WHERE t.status_seleksi <> 'diterima'
                LIMIT {$limitTop}
            ";
        } else {
            $sql = "
                SELECT id
                FROM {$this->table}
                WHERE seleksi_id = :seleksi_id
                  AND status_seleksi <> 'diterima'
                ORDER BY urutan_rangking ASC, nilai_akhir DESC
                LIMIT {$limitTop}
            ";
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':seleksi_id' => $seleksiId]);
        $ids = array_map(
            static fn (array $row): int => (int) ($row['id'] ?? 0),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));

        if (empty($ids)) {
            return [
                'updated' => 0,
                'selected' => 0,
                'top_count' => $limitTop,
                'display_limit' => $limitDisplay,
            ];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $updateSql = "
            UPDATE {$this->table}
            SET status_seleksi = 'diterima'
            WHERE id IN ({$placeholders})
              AND status_seleksi <> 'diterima'
        ";

        $this->pdo->beginTransaction();
        $updateStmt = $this->pdo->prepare($updateSql);
        if (!$updateStmt->execute($ids)) {
            $this->pdo->rollBack();
            return false;
        }

        $updated = (int) $updateStmt->rowCount();
        $this->pdo->commit();

        return [
            'updated' => $updated,
            'selected' => count($ids),
            'top_count' => $limitTop,
            'display_limit' => $limitDisplay,
        ];
    }
}
