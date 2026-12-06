<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MengajarModel — Catatan sesi mengajar, kehadiran siswa per pertemuan,
 * dan jadwal yang tidak dilaksanakan (sakit / izin).
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * ATURAN:
 * ✗ Tidak ada query SQL di Controller
 * ✓ Semua query via Model ini
 */
class MengajarModel extends Model
{
    protected string $table = 'mengajar_sesi';

    // ── Sesi mengajar ──────────────────────────────────────────────────────

    /**
     * Simpan sesi mengajar baru, kembalikan ID-nya.
     *
     * @param array<string, mixed> $data
     */
    public function createSesi(array $data): int
    {
        $sql = '
            INSERT INTO mengajar_sesi
                (jadwal_id, guru_id, guru_asli_id, kelas_id, mapel_id,
                 tahun_ajaran_id, tanggal, jam_mulai, jam_selesai,
                 durasi_menit, sumber, bab, sub_bab, topik, ringkasan,
                 foto_path)
            VALUES
                (:jadwal_id, :guru_id, :guru_asli_id, :kelas_id, :mapel_id,
                 :tahun_ajaran_id, :tanggal, :jam_mulai, :jam_selesai,
                 :durasi_menit, :sumber, :bab, :sub_bab, :topik, :ringkasan,
                 :foto_path)
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':jadwal_id' => $data['jadwal_id'] ?: null,
            ':guru_id' => $data['guru_id'],
            ':guru_asli_id' => $data['guru_asli_id'] ?: null,
            ':kelas_id' => $data['kelas_id'],
            ':mapel_id' => $data['mapel_id'],
            ':tahun_ajaran_id' => $data['tahun_ajaran_id'],
            ':tanggal' => $data['tanggal'],
            ':jam_mulai' => $data['jam_mulai'],
            ':jam_selesai' => $data['jam_selesai'],
            ':durasi_menit' => $data['durasi_menit'],
            ':sumber' => $data['sumber'],
            ':bab' => $data['bab'] ?: null,
            ':sub_bab' => $data['sub_bab'] ?: null,
            ':topik' => $data['topik'] ?: null,
            ':ringkasan' => $data['ringkasan'] ?: null,
            ':foto_path' => $data['foto_path'] ?: null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Simpan status kehadiran satu siswa pada satu sesi (idempotent).
     */
    public function setSesiSiswa(
        int $sesiId,
        int $siswaId,
        string $status,
        ?string $keterangan = null
    ): bool {
        $sql = '
            INSERT INTO mengajar_sesi_siswa (sesi_id, siswa_id, status, keterangan)
            VALUES (:sesi_id, :siswa_id, :status, :keterangan)
            ON DUPLICATE KEY UPDATE
                status = VALUES(status),
                keterangan = VALUES(keterangan)
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':sesi_id' => $sesiId,
            ':siswa_id' => $siswaId,
            ':status' => $status === 'tidak_mengikuti' ? 'tidak_mengikuti' : 'mengikuti',
            ':keterangan' => $keterangan ?: null,
        ]);
    }

    // ── Izin / jadwal tidak dilaksanakan ───────────────────────────────────

    /**
     * Catat jadwal yang tidak dilaksanakan (sakit / izin resmi / izin pribadi).
     *
     * @param array<string, mixed> $data
     */
    public function createIzin(array $data): int
    {
        $sql = '
            INSERT INTO mengajar_izin
                (guru_id, jadwal_id, tanggal, tipe, durasi_menit, keterangan)
            VALUES
                (:guru_id, :jadwal_id, :tanggal, :tipe, :durasi_menit, :keterangan)
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':guru_id' => $data['guru_id'],
            ':jadwal_id' => $data['jadwal_id'] ?: null,
            ':tanggal' => $data['tanggal'],
            ':tipe' => $data['tipe'],
            ':durasi_menit' => $data['durasi_menit'],
            ':keterangan' => $data['keterangan'] ?: null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    // ── Statistik jam kerja ────────────────────────────────────────────────

    /**
     * Total menit sesi yang SUDAH dilaksanakan per periode.
     * Bila $guruId = 0, statistik untuk SEMUA guru (aggregate).
     *
     * @return array{hari_ini: int, minggu_ini: int, bulan_ini: int, tahun_ini: int}
     */
    public function getStatistikDilaksanakan(int $guruId): array
    {
        $guruFilter = $guruId > 0 ? 'AND guru_id = :guru_id' : '';
        $params = $guruId > 0 ? [':guru_id' => $guruId] : [];

        $sql = "
            SELECT
                SUM(CASE WHEN tanggal = CURDATE() THEN durasi_menit ELSE 0 END)
                    AS hari_ini,
                SUM(CASE
                        WHEN YEAR(tanggal) = YEAR(CURDATE())
                        AND WEEK(tanggal, 1) = WEEK(CURDATE(), 1)
                        THEN durasi_menit ELSE 0 END)
                    AS minggu_ini,
                SUM(CASE
                        WHEN YEAR(tanggal) = YEAR(CURDATE())
                        AND MONTH(tanggal) = MONTH(CURDATE())
                        THEN durasi_menit ELSE 0 END)
                    AS bulan_ini,
                SUM(CASE WHEN YEAR(tanggal) = YEAR(CURDATE()) THEN durasi_menit ELSE 0 END)
                    AS tahun_ini
            FROM mengajar_sesi
            WHERE deleted_at IS NULL
            {$guruFilter}
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'hari_ini' => (int) ($row['hari_ini'] ?? 0),
            'minggu_ini' => (int) ($row['minggu_ini'] ?? 0),
            'bulan_ini' => (int) ($row['bulan_ini'] ?? 0),
            'tahun_ini' => (int) ($row['tahun_ini'] ?? 0),
        ];
    }

    /**
     * Total menit jadwal TIDAK dilaksanakan, dikelompokkan per tipe.
     *
     * @return array{sakit: int, izin_resmi: int, izin_pribadi: int}
     */
    public function getStatistikIzin(int $guruId): array
    {
        $guruFilter = $guruId > 0 ? 'AND guru_id = :guru_id' : '';
        $params = $guruId > 0 ? [':guru_id' => $guruId] : [];

        $sql = "
            SELECT
                SUM(CASE WHEN tipe = 'sakit' THEN durasi_menit ELSE 0 END) AS sakit,
                SUM(CASE WHEN tipe = 'izin_resmi' THEN durasi_menit ELSE 0 END)
                    AS izin_resmi,
                SUM(CASE WHEN tipe = 'izin_pribadi' THEN durasi_menit ELSE 0 END)
                    AS izin_pribadi
            FROM mengajar_izin
            WHERE deleted_at IS NULL
            {$guruFilter}
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'sakit' => (int) ($row['sakit'] ?? 0),
            'izin_resmi' => (int) ($row['izin_resmi'] ?? 0),
            'izin_pribadi' => (int) ($row['izin_pribadi'] ?? 0),
        ];
    }

    /**
     * Total menit sesi MENGGANTIKAN guru lain (sumber = 'pengganti').
     */
    public function getStatistikPengganti(int $guruId): int
    {
        $sql = '
            SELECT COALESCE(SUM(durasi_menit), 0)
            FROM mengajar_sesi
            WHERE deleted_at IS NULL
            AND sumber = :sumber
            AND guru_id = :guru_id
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':sumber' => 'pengganti', ':guru_id' => $guruId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Kandidat jadwal yang dapat digantikan guru ini: jadwal guru LAIN
     * dengan mapel yang sama dengan salah satu mapel guru tsb.
     * Bila $tahunAjaranId = 0, tanpa filter tahun ajaran.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getKandidatPengganti(int $guruId, int $tahunAjaranId): array
    {
        $sql = '
            SELECT
                jp.id, jp.hari, jp.jam_mulai, jp.jam_selesai, jp.kelas_id,
                jp.mapel_id, jp.guru_id, jp.tahun_ajaran_id,
                k.nama_kelas, m.nama AS nama_mapel, m.kode AS kode_mapel,
                u.nama_lengkap AS nama_guru
            FROM jadwal_pelajaran jp
            JOIN kelas k ON jp.kelas_id = k.id AND k.deleted_at IS NULL
            JOIN mapel m ON jp.mapel_id = m.id
            JOIN guru g ON jp.guru_id = g.id AND g.deleted_at IS NULL
            JOIN users u ON g.user_id = u.id
            WHERE jp.deleted_at IS NULL
            AND jp.guru_id != :guru_id
            AND jp.mapel_id IN (
                SELECT mapel_id FROM jadwal_pelajaran
                WHERE guru_id = :guru_id2 AND deleted_at IS NULL
            )
        ';
        $params = [':guru_id' => $guruId, ':guru_id2' => $guruId];
        if ($tahunAjaranId > 0) {
            $sql .= ' AND jp.tahun_ajaran_id = :ta_id';
            $params[':ta_id'] = $tahunAjaranId;
        }
        $sql .= ' ORDER BY jp.hari, jp.jam_mulai';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Cek apakah sesi untuk jadwal + tanggal yang sama sudah dicatat
     * (mencegah duplikat penginputan di hari yang sama).
     */
    public function sesiSudahAda(int $jadwalId, string $tanggal): bool
    {
        $sql = '
            SELECT COUNT(*) FROM mengajar_sesi
            WHERE jadwal_id = :jadwal_id
            AND tanggal = :tanggal
            AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':jadwal_id' => $jadwalId, ':tanggal' => $tanggal]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Daftar riwayat sesi mengajar dengan filter.
     * Filter didukung: guru_id, kelas_id, tanggal_mulai, tanggal_akhir.
     *
     * @param array<string, mixed> $filter
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRiwayat(array $filter, int $limit = 500): array
    {
        $params = [];
        $where = [];
        if (($filter['guru_id'] ?? 0) > 0) {
            $where[] = 'ms.guru_id = :guru_id';
            $params[':guru_id'] = (int) $filter['guru_id'];
        }
        if (($filter['kelas_id'] ?? 0) > 0) {
            $where[] = 'ms.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }
        if (!empty($filter['tanggal_mulai'])) {
            $where[] = 'ms.tanggal >= :tanggal_mulai';
            $params[':tanggal_mulai'] = (string) $filter['tanggal_mulai'];
        }
        if (!empty($filter['tanggal_akhir'])) {
            $where[] = 'ms.tanggal <= :tanggal_akhir';
            $params[':tanggal_akhir'] = (string) $filter['tanggal_akhir'];
        }
        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        $limit = max(1, min(1000, $limit));

        $sql = '
            SELECT
                ms.id, ms.tanggal, ms.jam_mulai, ms.jam_selesai, ms.durasi_menit,
                ms.sumber, ms.bab, ms.sub_bab, ms.topik, ms.ringkasan, ms.foto_path,
                ms.guru_id, ms.guru_asli_id,
                k.nama_kelas,
                m.nama AS nama_mapel,
                u.nama_lengkap AS nama_guru
            FROM mengajar_sesi ms
            JOIN kelas k ON ms.kelas_id = k.id
            JOIN mapel m ON ms.mapel_id = m.id
            JOIN guru g ON ms.guru_id = g.id
            JOIN users u ON g.user_id = u.id
            ' . $whereSql . '
            ORDER BY ms.tanggal DESC, ms.jam_mulai DESC, ms.id DESC
            LIMIT ' . $limit . '
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Detail satu sesi mengajar (termasuk nama guru pengganti bila ada).
     *
     * @return array<string, mixed>|false
     */
    public function getDetail(int $id): array|false
    {
        $sql = '
            SELECT
                ms.*,
                k.nama_kelas,
                m.nama AS nama_mapel,
                u.nama_lengkap AS nama_guru,
                ua.nama_lengkap AS nama_guru_asli
            FROM mengajar_sesi ms
            JOIN kelas k ON ms.kelas_id = k.id
            JOIN mapel m ON ms.mapel_id = m.id
            JOIN guru g ON ms.guru_id = g.id
            JOIN users u ON g.user_id = u.id
            LEFT JOIN guru ga ON ms.guru_asli_id = ga.id
            LEFT JOIN users ua ON ga.user_id = ua.id
            WHERE ms.id = :id
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Daftar kehadiran siswa pada satu sesi mengajar.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSesiSiswa(int $sesiId): array
    {
        $sql = '
            SELECT
                mss.siswa_id, mss.status, mss.keterangan,
                s.nis,
                u.nama_lengkap
            FROM mengajar_sesi_siswa mss
            JOIN siswa s ON mss.siswa_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE mss.sesi_id = :sesi_id
            ORDER BY u.nama_lengkap ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':sesi_id' => $sesiId]);

        return $stmt->fetchAll();
    }
}
