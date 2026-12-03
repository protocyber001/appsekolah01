<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LaporanModel — Model untuk semua query Laporan
 * ═══════════════════════════════════════════════════════════════════════════
 * Menyediakan method untuk mengambil data laporan:
 * - Siswa (data, statistik)
 * - Absensi (detail, rekap)
 * - Nilai (detail, rekap)
 * - SPP (detail, rekap)
 *
 * + Helper method untuk dropdown filter
 * ═══════════════════════════════════════════════════════════════════════════
 */
class LaporanModel extends Model
{
    /**
     * Nama tabel — dummy untuk LaporanModel
     * Model ini menggunakan custom query via rawQuery(),
     * bukan standard CRUD methods
     */
    protected string $table = 'laporan_dummy';
    // ═════════════════════════════════════════════════════════════════════════
    // LAPORAN SISWA
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Ambil data siswa dengan filter opsional
     *
     * @param array $filter Filter: kelas_id, tahun_ajaran_id, jenis_kelamin, siswa_id
     *
     * @return array Data siswa
     */
    public function getSiswaReport(array $filter = []): array
    {
        $conditions = [
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'sk.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        if (!empty($filter['jenis_kelamin'])) {
            $conditions[] = 's.jenis_kelamin = :jenis_kelamin';
            $params[':jenis_kelamin'] = $filter['jenis_kelamin'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 's.id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT
                s.id, s.nis, s.nisn, u.nama_lengkap,
                s.jenis_kelamin, s.tanggal_lahir, s.tempat_lahir,
                s.alamat, s.no_hp_ortu,
                k.nama_kelas, ta.tahun AS nama_tahun_ajaran
            FROM siswa s
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN tahun_ajaran ta ON ta.id = sk.tahun_ajaran_id
            WHERE {$where}
            ORDER BY k.nama_kelas ASC, u.nama_lengkap ASC
        ";
        return $this->rawQuery($sql, $params);
    }

    /**
     * Ambil statistik siswa
     *
     * @param array $filter Filter sama dengan getSiswaReport
     *
     * @return array Statistik [total_siswa, total_laki, total_perempuan, per_kelas]
     */
    public function getSiswaStats(array $filter = []): array
    {
        // Query 1: Total keseluruhan - gunakan subquery untuk menghindari duplikasi
        $conditions = [
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'sk.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        if (!empty($filter['jenis_kelamin'])) {
            $conditions[] = 's.jenis_kelamin = :jenis_kelamin';
            $params[':jenis_kelamin'] = $filter['jenis_kelamin'];
        }

        $where = implode(' AND ', $conditions);
        // Subquery untuk mendapatkan distinct students dengan attributes mereka
        $sql = "
            SELECT 
                COUNT(*) AS total_siswa,
                SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) AS total_laki,
                SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) AS total_perempuan
            FROM (
                SELECT DISTINCT s.id, s.jenis_kelamin
                FROM siswa s
                JOIN users u ON u.id = s.user_id
                LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
                WHERE {$where}
            ) AS distinct_students
        ";
        $result = $this->rawQuery($sql, $params);
        $stats = $result[0] ?? [];
        // Query 2: Group by kelas
        $sqlPerKelas = "
            SELECT 
                k.nama_kelas,
                COUNT(DISTINCT s.id) AS jumlah
            FROM siswa s
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE {$where}
            GROUP BY k.id, k.nama_kelas
            ORDER BY k.nama_kelas ASC
        ";
        $perKelas = $this->rawQuery($sqlPerKelas, $params);
        $stats['per_kelas'] = $perKelas;
        return $stats;
    }

    // ═════════════════════════════════════════════════════════════════════════
    // LAPORAN ABSENSI
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Ambil detail absensi dengan filter
     *
     * @param array $filter Filter: kelas_id, siswa_id, bulan, tahun, status
     *
     * @return array Data absensi
     */
    public function getAbsensiReport(array $filter = [], int $limit = 25, int $offset = 0): array
    {
        $conditions = [
            'a.deleted_at IS NULL',
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'a.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'a.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 'a.siswa_id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        if (!empty($filter['bulan'])) {
            $conditions[] = 'MONTH(a.tanggal) = :bulan';
            $params[':bulan'] = (int) $filter['bulan'];
        }

        if (!empty($filter['tahun'])) {
            $conditions[] = 'YEAR(a.tanggal) = :tahun';
            $params[':tahun'] = (int) $filter['tahun'];
        }

        if (!empty($filter['status'])) {
            $conditions[] = 'a.status = :status';
            $params[':status'] = $filter['status'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                s.nis, u.nama_lengkap, k.nama_kelas,
                a.tanggal, a.status, a.keterangan
            FROM absensi_siswa a
            JOIN siswa s ON s.id = a.siswa_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN kelas k ON k.id = a.kelas_id
            WHERE {$where}
            ORDER BY a.tanggal ASC, u.nama_lengkap ASC
            LIMIT :limit OFFSET :offset
        ";
        $params[':limit'] = (int) $limit;
        $params[':offset'] = (int) $offset;
        return $this->rawQuery($sql, $params);
    }

    /**
     * Ambil daftar tahun ajaran
     *
     * @return array List tahun ajaran dengan columns: id, tahun, semester, is_active
     */
    public function getTahunAjaranList(): array
    {
        $sql = 'SELECT id, tahun, semester, is_active FROM tahun_ajaran ORDER BY tahun DESC, '
            . 'semester ASC';
        return $this->rawQuery($sql);
    }

    /**
     * Ambil tahun ajaran aktif
     *
     * @return array Single record tahun ajaran yang aktif
     */
    public function getActiveTahunAjaran(): array
    {
        $sql = 'SELECT id, tahun, semester, is_active FROM tahun_ajaran WHERE is_active = 1 '
            . 'LIMIT 1';
        $result = $this->rawQuery($sql);
        return $result[0] ?? [];
    }

    /**
     * Ambil rekap absensi per siswa dengan pagination
     *
     * @param array $filter Filter sama dengan getAbsensiReport (tanpa status)
     * @param int $limit Jumlah records per halaman (default: 25)
     * @param int $offset Offset untuk pagination (default: 0)
     *
     * @return array Rekap siswa dengan jml_hadir, jml_sakit, jml_izin, jml_alpha, total_hari,
     * persen_hadir
     */
    public function getAbsensiRekap(array $filter = [], int $limit = 25, int $offset = 0): array
    {
        $conditions = [
            'a.deleted_at IS NULL',
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'a.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'a.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 'a.siswa_id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        if (!empty($filter['bulan'])) {
            $conditions[] = 'MONTH(a.tanggal) = :bulan';
            $params[':bulan'] = (int) $filter['bulan'];
        }

        if (!empty($filter['tahun'])) {
            $conditions[] = 'YEAR(a.tanggal) = :tahun';
            $params[':tahun'] = (int) $filter['tahun'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                s.nis, u.nama_lengkap, k.nama_kelas,
                SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS jml_hadir,
                SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS jml_sakit,
                SUM(CASE WHEN a.status = 'Izin'  THEN 1 ELSE 0 END) AS jml_izin,
                SUM(CASE WHEN a.status = 'Alpa'  THEN 1 ELSE 0 END) AS jml_alpha,
                (SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) + 
                 SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) + 
                 SUM(CASE WHEN a.status = 'Izin'  THEN 1 ELSE 0 END) + 
                 SUM(CASE WHEN a.status = 'Alpa'  THEN 1 ELSE 0 END)) AS total_hari,
                ROUND(SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) / 
                      NULLIF(SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) + 
                             SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) + 
                             SUM(CASE WHEN a.status = 'Izin'  THEN 1 ELSE 0 END) + 
                             SUM(
                                 CASE WHEN a.status = 'Alpa'  THEN 1 ELSE 0 END),
                                 0) * 100, 1) AS persen_hadir,
                             )
            FROM absensi_siswa a
            JOIN siswa s ON s.id = a.siswa_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN kelas k ON k.id = a.kelas_id
            WHERE {$where}
            GROUP BY a.siswa_id, s.nis, u.nama_lengkap, k.id, k.nama_kelas
            ORDER BY u.nama_lengkap ASC
            LIMIT :limit OFFSET :offset
        ";
        $params[':limit'] = (int) $limit;
        $params[':offset'] = (int) $offset;
        return $this->rawQuery($sql, $params);
    }

    /**
     * Hitung total record untuk pagination
     *
     * @param array $filter
     *
     * @return int Total records
     */
    public function countAbsensiRekap(array $filter = []): int
    {
        $conditions = [
            'a.deleted_at IS NULL',
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'a.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'a.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 'a.siswa_id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        if (!empty($filter['bulan'])) {
            $conditions[] = 'MONTH(a.tanggal) = :bulan';
            $params[':bulan'] = (int) $filter['bulan'];
        }

        if (!empty($filter['tahun'])) {
            $conditions[] = 'YEAR(a.tanggal) = :tahun';
            $params[':tahun'] = (int) $filter['tahun'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT COUNT(DISTINCT a.siswa_id) AS total
            FROM absensi_siswa a
            JOIN siswa s ON s.id = a.siswa_id
            JOIN users u ON u.id = s.user_id
            WHERE {$where}
        ";
        $result = $this->rawQuery($sql, $params);
        return (int) ($result[0]['total'] ?? 0);
    }

    /**
     * Ambil statistik absensi keseluruhan
     *
     * @param array $filter
     *
     * @return array Statistik [total_hadir, total_sakit, total_izin, total_alpha, total_hari,
     * persen_hadir_rata]
     */
    public function getAbsensiStats(array $filter = []): array
    {
        $conditions = [
            'a.deleted_at IS NULL',
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'a.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'a.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 'a.siswa_id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        if (!empty($filter['bulan'])) {
            $conditions[] = 'MONTH(a.tanggal) = :bulan';
            $params[':bulan'] = (int) $filter['bulan'];
        }

        if (!empty($filter['tahun'])) {
            $conditions[] = 'YEAR(a.tanggal) = :tahun';
            $params[':tahun'] = (int) $filter['tahun'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
                SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit,
                SUM(CASE WHEN a.status = 'Izin'  THEN 1 ELSE 0 END) AS total_izin,
                SUM(CASE WHEN a.status = 'Alpa'  THEN 1 ELSE 0 END) AS total_alpha,
                (SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) + 
                 SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) + 
                 SUM(CASE WHEN a.status = 'Izin'  THEN 1 ELSE 0 END) + 
                 SUM(CASE WHEN a.status = 'Alpa'  THEN 1 ELSE 0 END)) AS total_hari,
                ROUND(SUM(CASE WHEN a.status='Hadir' THEN 1 ELSE 0 END) / 
                      NULLIF(SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) + 
                             SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) + 
                             SUM(CASE WHEN a.status = 'Izin'  THEN 1 ELSE 0 END) + 
                             SUM(
                                 CASE WHEN a.status = 'Alpa'  THEN 1 ELSE 0 END),
                                 0) * 100, 1) AS persen_hadir_rata,
                             )
            FROM absensi_siswa a
            JOIN siswa s ON s.id = a.siswa_id
            JOIN users u ON u.id = s.user_id
            WHERE {$where}
        ";
        $result = $this->rawQuery($sql, $params);
        return $result[0] ?? [];
    }

    // ═════════════════════════════════════════════════════════════════════════
    // LAPORAN NILAI
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Ambil detail nilai dengan filter
     *
     * @param array $filter Filter: kelas_id, siswa_id, mapel_id, tahun_ajaran_id, semester, jenis
     *
     * @return array Data nilai
     */
    public function getNilaiReport(array $filter = []): array
    {
        $conditions = [
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
            'm.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 'n.siswa_id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        if (!empty($filter['mapel_id'])) {
            $conditions[] = 'n.mapel_id = :mapel_id';
            $params[':mapel_id'] = (int) $filter['mapel_id'];
        }

        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'n.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        if (!empty($filter['jenis'])) {
            $conditions[] = 'n.jenis_nilai = :jenis_nilai';
            $params[':jenis_nilai'] = $filter['jenis'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                s.nis, u.nama_lengkap, k.nama_kelas,
                m.nama AS nama_mapel, km.nilai_kkm AS kkm,
                n.jenis_nilai AS jenis, n.nilai, n.keterangan,
                (n.nilai >= COALESCE(km.nilai_kkm, 0)) AS lulus
            FROM nilai_siswa n
            JOIN siswa s ON s.id = n.siswa_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id =
                n.tahun_ajaran_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            JOIN mapel m ON m.id = n.mapel_id
            LEFT JOIN kkm km ON km.mapel_id = n.mapel_id AND km.tahun_ajaran_id = n.tahun_ajaran_id
            WHERE {$where}
            ORDER BY k.nama_kelas, u.nama_lengkap, m.nama, n.jenis_nilai
        ";
        return $this->rawQuery($sql, $params);
    }

    /**
     * Ambil nilai dengan pivot jenis_nilai menjadi kolom
     * Untuk tab "Detail per Nilai" — 1 baris per siswa+mapel, kolom jenis_nilai (UH, UTS, UAS, dll)
     *
     * @param array $filter Filter: kelas_id, siswa_id, mapel_id, tahun_ajaran_id
     *
     * @return array Data pivoted
     */
    public function getNilaiReportPivoted(array $filter = []): array
    {
        $conditions = [
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
            'm.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 'n.siswa_id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        if (!empty($filter['mapel_id'])) {
            $conditions[] = 'n.mapel_id = :mapel_id';
            $params[':mapel_id'] = (int) $filter['mapel_id'];
        }

        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'n.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                s.id AS siswa_id,
                s.nis,
                u.nama_lengkap,
                k.nama_kelas,
                m.id AS mapel_id,
                m.nama AS nama_mapel,
                km.nilai_kkm AS kkm,
                MAX(CASE WHEN n.jenis_nilai = 'UH' THEN n.nilai ELSE NULL END) AS nilai_uh,
                MAX(CASE WHEN n.jenis_nilai = 'UTS' THEN n.nilai ELSE NULL END) AS nilai_uts,
                MAX(CASE WHEN n.jenis_nilai = 'UAS' THEN n.nilai ELSE NULL END) AS nilai_uas,
                MAX(CASE WHEN n.jenis_nilai = 'Tugas' THEN n.nilai ELSE NULL END) AS nilai_tugas,
                MAX(CASE WHEN n.jenis_nilai = 'Praktik' THEN n.nilai ELSE NULL
                    END) AS nilai_praktik,
                ROUND(AVG(n.nilai), 1) AS nilai_rata,
                MAX(CASE WHEN n.nilai >= COALESCE(km.nilai_kkm, 0) THEN 1 ELSE 0 END) AS lulus
            FROM nilai_siswa n
            INNER JOIN siswa s ON s.id = n.siswa_id
            INNER JOIN users u ON u.id = s.user_id
            INNER JOIN mapel m ON m.id = n.mapel_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id =
                n.tahun_ajaran_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN kkm km ON km.mapel_id = n.mapel_id AND km.tahun_ajaran_id = n.tahun_ajaran_id
            WHERE {$where}
            GROUP BY s.id, m.id, k.id
            ORDER BY k.nama_kelas, u.nama_lengkap, m.nama
        ";
        return $this->rawQuery($sql, $params);
    }

    /**
     * Ambil rekap nilai per siswa
     *
     * @param array $filter
     *
     * @return array Rekap dengan rata_nilai, nilai_tertinggi, nilai_terendah, jml_lulus, jml_nilai
     */
    public function getNilaiRekap(array $filter = []): array
    {
        $conditions = [
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
            'm.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 'n.siswa_id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        if (!empty($filter['mapel_id'])) {
            $conditions[] = 'n.mapel_id = :mapel_id';
            $params[':mapel_id'] = (int) $filter['mapel_id'];
        }

        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'n.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                s.id as siswa_id,
                s.nis, 
                u.nama_lengkap, 
                k.nama_kelas,
                AVG(n.nilai) AS rata_nilai,
                MAX(n.nilai) AS nilai_tertinggi,
                MIN(n.nilai) AS nilai_terendah,
                COUNT(CASE WHEN n.nilai >= COALESCE(km.nilai_kkm, 0) THEN 1 END) AS jml_lulus,
                COUNT(n.id) AS jml_nilai
            FROM nilai_siswa n
            JOIN siswa s ON s.id = n.siswa_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id =
                n.tahun_ajaran_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            JOIN mapel m ON m.id = n.mapel_id
            LEFT JOIN kkm km ON km.mapel_id = n.mapel_id AND km.tahun_ajaran_id = n.tahun_ajaran_id
            WHERE {$where}
            GROUP BY s.id, s.nis, u.nama_lengkap, k.id, k.nama_kelas
            ORDER BY rata_nilai DESC
        ";
        return $this->rawQuery($sql, $params);
    }

    /**
     * Ambil statistik nilai keseluruhan
     *
     * @param array $filter
     *
     * @return array Statistik [rata_kelas, nilai_tertinggi, nilai_terendah, jumlah_lulus,
     * total_nilai]
     */
    public function getNilaiStats(array $filter = []): array
    {
        $conditions = [
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
            'm.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'n.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                AVG(n.nilai) AS rata_kelas,
                MAX(n.nilai) AS nilai_tertinggi,
                MIN(n.nilai) AS nilai_terendah,
                COUNT(CASE WHEN n.nilai >= COALESCE(km.nilai_kkm, 0) THEN 1 END) AS jumlah_lulus,
                COUNT(n.id) AS total_nilai
            FROM nilai_siswa n
            JOIN siswa s ON s.id = n.siswa_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id =
                n.tahun_ajaran_id
            JOIN mapel m ON m.id = n.mapel_id
            LEFT JOIN kkm km ON km.mapel_id = n.mapel_id AND km.tahun_ajaran_id = n.tahun_ajaran_id
            WHERE {$where}
        ";
        $result = $this->rawQuery($sql, $params);
        return $result[0] ?? [];
    }

    /**
     * Ambil raport lengkap (semua nilai per mapel) untuk siswa tertentu
     *
     * @param int $siswaId ID Siswa
     * @param int $tahunAjaranId ID Tahun Ajaran (opsional)
     *
     * @return array Data raport siswa dengan semua nilai per mapel
     */
    public function getNilaiRaportBySiswa(int $siswaId, ?int $tahunAjaranId = null): array
    {
        $params = [':siswa_id' => $siswaId];
        $conditions = [
            'n.siswa_id = :siswa_id',
            'n.deleted_at IS NULL',
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
            'm.deleted_at IS NULL',
        ];
        if ($tahunAjaranId) {
            $conditions[] = 'n.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                n.id,
                s.id AS siswa_id,
                s.nis,
                u.nama_lengkap,
                k.id AS kelas_id,
                k.nama_kelas,
                m.id AS mapel_id,
                m.nama AS nama_mapel,
                m.kode AS kode_mapel,
                n.nilai_uh,
                n.nilai_uts,
                n.nilai_uas,
                n.nilai_tugas,
                n.nilai_praktik,
                n.nilai_rata,
                n.tahun_ajaran_id,
                ta.tahun,
                ta.semester,
                COALESCE(km.nilai_kkm, 0) AS kkm,
                n.nilai_rata >= COALESCE(km.nilai_kkm, 0) AS lulus,
                n.catatan
            FROM nilai_siswa n
            JOIN siswa s ON s.id = n.siswa_id
            JOIN users u ON u.id = s.user_id
            JOIN mapel m ON m.id = n.mapel_id
            JOIN tahun_ajaran ta ON ta.id = n.tahun_ajaran_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id =
                n.tahun_ajaran_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN kkm km ON km.mapel_id = n.mapel_id AND km.tahun_ajaran_id = n.tahun_ajaran_id
            WHERE {$where}
            ORDER BY ta.tahun DESC, ta.semester DESC, m.nama ASC
        ";
        return $this->rawQuery($sql, $params);
    }

    /**
     * Ambil riwayat nilai siswa di satu kelas sepanjang masa
     * (untuk wali kelas melihat progress siswa)
     *
     * @param int $siswaId
     * @param int $kelasId    Kelas yang diampu sebagai wali kelas
     *
     * @return array Nilai dikelompok per tahun_ajaran + mapel
     */
    public function getNilaiHistoryBySiswaAndKelas(int $siswaId, int $kelasId): array
    {
        $sql = "
            SELECT 
                m.id AS mapel_id,
                m.nama AS nama_mapel,
                m.kode AS kode_mapel,
                ta.id AS tahun_ajaran_id,
                ta.tahun,
                ta.semester,
                MAX(CASE WHEN n.jenis_nilai = 'UH'      THEN n.nilai ELSE NULL END) AS nilai_uh,
                MAX(CASE WHEN n.jenis_nilai = 'UTS'     THEN n.nilai ELSE NULL END) AS nilai_uts,
                MAX(CASE WHEN n.jenis_nilai = 'UAS'     THEN n.nilai ELSE NULL END) AS nilai_uas,
                MAX(CASE WHEN n.jenis_nilai = 'Tugas'   THEN n.nilai ELSE NULL END) AS nilai_tugas,
                MAX(CASE WHEN n.jenis_nilai = 'Praktik' THEN n.nilai ELSE NULL
                    END) AS nilai_praktik,
                SUM(n.nilai * COALESCE(bn.bobot, 0) / 100) AS nilai_rata,
                COALESCE(km.nilai_kkm, 0) AS kkm,
                SUM(n.nilai * COALESCE(bn.bobot, 0) / 100) >= COALESCE(km.nilai_kkm, 0) AS lulus
            FROM nilai_siswa n
            JOIN mapel m ON m.id = n.mapel_id
            JOIN tahun_ajaran ta ON ta.id = n.tahun_ajaran_id
            JOIN siswa_kelas sk ON n.siswa_id = sk.siswa_id 
                                AND n.tahun_ajaran_id = sk.tahun_ajaran_id
                                AND sk.kelas_id = :kelas_id
            LEFT JOIN bobot_nilai bn ON bn.jenis_nilai = n.jenis_nilai
                                    AND bn.tahun_ajaran_id = n.tahun_ajaran_id
            LEFT JOIN kkm km ON km.mapel_id = m.id AND km.tahun_ajaran_id = ta.id
            WHERE n.siswa_id = :siswa_id
              AND m.deleted_at IS NULL
            GROUP BY ta.id, m.id
            ORDER BY ta.tahun DESC, ta.semester DESC, m.nama ASC
        ";
        return $this->rawQuery($sql, [
            ':siswa_id' => $siswaId,
            ':kelas_id' => $kelasId,
        ]);
    }

    /**
     * Ambil history nilai siswa (tanpa filter kelas) — untuk admin access
     *
     * @param int $siswaId ID siswa
     *
     * @return array Nilai history siswa
     */
    public function getNilaiHistoryBySiswa(int $siswaId): array
    {
        $sql = "
            SELECT 
                m.id AS mapel_id,
                m.nama AS nama_mapel,
                m.kode AS kode_mapel,
                ta.id AS tahun_ajaran_id,
                ta.tahun,
                ta.semester,
                sk.kelas_id,
                k.nama_kelas,
                MAX(CASE WHEN n.jenis_nilai = 'UH'      THEN n.nilai ELSE NULL END) AS nilai_uh,
                MAX(CASE WHEN n.jenis_nilai = 'UTS'     THEN n.nilai ELSE NULL END) AS nilai_uts,
                MAX(CASE WHEN n.jenis_nilai = 'UAS'     THEN n.nilai ELSE NULL END) AS nilai_uas,
                MAX(CASE WHEN n.jenis_nilai = 'Tugas'   THEN n.nilai ELSE NULL END) AS nilai_tugas,
                MAX(CASE WHEN n.jenis_nilai = 'Praktik' THEN n.nilai ELSE NULL
                    END) AS nilai_praktik,
                SUM(n.nilai * COALESCE(bn.bobot, 0) / 100) AS nilai_rata,
                COALESCE(km.nilai_kkm, 0) AS kkm,
                SUM(n.nilai * COALESCE(bn.bobot, 0) / 100) >= COALESCE(km.nilai_kkm, 0) AS lulus
            FROM nilai_siswa n
            JOIN mapel m ON m.id = n.mapel_id
            JOIN tahun_ajaran ta ON ta.id = n.tahun_ajaran_id
            LEFT JOIN siswa_kelas sk ON n.siswa_id = sk.siswa_id 
                                     AND n.tahun_ajaran_id = sk.tahun_ajaran_id
            LEFT JOIN kelas k ON k.id = sk.kelas_id
            LEFT JOIN bobot_nilai bn ON bn.jenis_nilai = n.jenis_nilai
                                    AND bn.tahun_ajaran_id = n.tahun_ajaran_id
            LEFT JOIN kkm km ON km.mapel_id = m.id AND km.tahun_ajaran_id = ta.id
            WHERE n.siswa_id = :siswa_id
              AND m.deleted_at IS NULL
            GROUP BY ta.id, m.id, sk.kelas_id
            ORDER BY ta.tahun DESC, ta.semester DESC, m.nama ASC
        ";
        return $this->rawQuery($sql, [
            ':siswa_id' => $siswaId,
        ]);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // LAPORAN SPP
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Ambil detail SPP dengan filter
     *
     * @param array $filter Filter: kelas_id, siswa_id, bulan, tahun, status
     *
     * @return array Data SPP
     */
    public function getSppReport(array $filter = []): array
    {
        $conditions = [
            'sp.deleted_at IS NULL',
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 'sp.siswa_id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        if (!empty($filter['bulan'])) {
            $conditions[] = 'sp.bulan = :bulan';
            $params[':bulan'] = (int) $filter['bulan'];
        }

        if (!empty($filter['tahun'])) {
            $conditions[] = 'sp.tahun = :tahun';
            $params[':tahun'] = (int) $filter['tahun'];
        }

        if (!empty($filter['status'])) {
            $conditions[] = 'sp.status = :status';
            $params[':status'] = $filter['status'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                s.nis, u.nama_lengkap, k.nama_kelas,
                sp.bulan, sp.tahun,
                sp.nominal, sp.status,
                sp.tanggal_bayar, sp.metode_bayar, sp.keterangan
            FROM spp_payments sp
            JOIN siswa s ON s.id = sp.siswa_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE {$where}
            ORDER BY k.nama_kelas, u.nama_lengkap, sp.tahun, sp.bulan
        ";
        return $this->rawQuery($sql, $params);
    }

    /**
     * Ambil rekap SPP per siswa
     *
     * @param array $filter
     *
     * @return array Rekap dengan total_tagihan, total_bayar, tunggakan, jml_lunas,
     * total_tagihan_bulan
     */
    public function getSppRekap(array $filter = []): array
    {
        $conditions = [
            'sp.deleted_at IS NULL',
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 'sp.siswa_id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        if (!empty($filter['bulan'])) {
            $conditions[] = 'sp.bulan = :bulan';
            $params[':bulan'] = (int) $filter['bulan'];
        }

        if (!empty($filter['tahun'])) {
            $conditions[] = 'sp.tahun = :tahun';
            $params[':tahun'] = (int) $filter['tahun'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                s.nis, u.nama_lengkap, k.nama_kelas,
                SUM(sp.nominal) AS total_tagihan,
                SUM(CASE WHEN sp.status = 'lunas' THEN sp.nominal ELSE 0 END) AS total_bayar,
                SUM(CASE WHEN sp.status != 'lunas' THEN sp.nominal ELSE 0 END) AS tunggakan,
                SUM(CASE WHEN sp.status = 'lunas' THEN 1 ELSE 0 END) AS jml_lunas,
                COUNT(*) AS total_tagihan_bulan
            FROM spp_payments sp
            JOIN siswa s ON s.id = sp.siswa_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE {$where}
            GROUP BY sp.siswa_id, s.nis, u.nama_lengkap, k.id, k.nama_kelas
            ORDER BY u.nama_lengkap ASC
        ";
        return $this->rawQuery($sql, $params);
    }

    /**
     * Ambil statistik SPP keseluruhan
     *
     * @param array $filter
     *
     * @return array Statistik [total_tagihan, total_terbayar, total_tunggakan, jumlah_siswa_lunas,
     * jumlah_siswa_belum, persen_lunas]
     */
    public function getSppStats(array $filter = []): array
    {
        $conditions = [
            'sp.deleted_at IS NULL',
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['bulan'])) {
            $conditions[] = 'sp.bulan = :bulan';
            $params[':bulan'] = (int) $filter['bulan'];
        }

        if (!empty($filter['tahun'])) {
            $conditions[] = 'sp.tahun = :tahun';
            $params[':tahun'] = (int) $filter['tahun'];
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT 
                SUM(sp.nominal) AS total_tagihan,
                SUM(CASE WHEN sp.status = 'lunas' THEN sp.nominal ELSE 0 END) AS total_terbayar,
                SUM(CASE WHEN sp.status != 'lunas' THEN sp.nominal ELSE 0 END) AS total_tunggakan,
                COUNT(DISTINCT CASE WHEN sp.status = 'lunas' THEN sp.siswa_id
                    END) AS jumlah_siswa_lunas,
                COUNT(DISTINCT CASE WHEN sp.status != 'lunas' THEN sp.siswa_id
                    END) AS jumlah_siswa_belum,
                ROUND(
                    SUM(CASE WHEN sp.status = 'lunas' THEN sp.nominal ELSE 0 END) / 
                    SUM(sp.nominal) * 100, 1
                ) AS persen_lunas
            FROM spp_payments sp
            JOIN siswa s ON s.id = sp.siswa_id
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            WHERE {$where}
        ";
        $result = $this->rawQuery($sql, $params);
        return $result[0] ?? [];
    }

    // ═════════════════════════════════════════════════════════════════════════
    // HELPER METHODS FOR FILTER DROPDOWNS
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Ambil daftar kelas
     * Jika $guruId: hanya kelas yang guru tersebut mengajar
     *
     * @param ?int $guruId
     *
     * @return array
     */
    public function getKelasList(?int $guruId = null): array
    {
        if ($guruId !== null) {
            $sql = '
                SELECT DISTINCT k.id, k.nama_kelas FROM kelas k
                JOIN jadwal_pelajaran j ON j.kelas_id = k.id
                WHERE j.guru_id = :guru_id AND k.deleted_at IS NULL AND j.deleted_at IS NULL
                ORDER BY k.nama_kelas ASC
            ';
            return $this->rawQuery($sql, [':guru_id' => $guruId]);
        }

        $sql = '
            SELECT id, nama_kelas FROM kelas
            WHERE deleted_at IS NULL
            ORDER BY nama_kelas ASC
        ';
        return $this->rawQuery($sql, []);
    }

    /**
     * Ambil daftar siswa per kelas
     *
     * @param int $kelasId
     *
     * @return array
     */
    public function getSiswaByKelas(int $kelasId): array
    {
        $sql = '
            SELECT DISTINCT s.id, s.nis, u.nama_lengkap
            FROM siswa s
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            WHERE sk.kelas_id = :kelas_id AND s.deleted_at IS NULL
            ORDER BY u.nama_lengkap ASC
        ';
        return $this->rawQuery($sql, [':kelas_id' => $kelasId]);
    }

    /**
     * Ambil daftar mapel berdasarkan kelas (dan opsional tahun ajaran)
     * Sumber: nilai_siswa → siswa_kelas (bukan jadwal_pelajaran yg bisa kosong)
     *
     * @param ?int $kelasId
     * @param ?int $tahunAjaranId
     *
     * @return array
     */
    public function getMapelByKelas(?int $kelasId = null, ?int $tahunAjaranId = null): array
    {
        if ($kelasId !== null) {
            $params = [':kelas_id' => $kelasId];
            $taCond = '';
            if ($tahunAjaranId !== null) {
                $taCond = 'AND n.tahun_ajaran_id = :tahun_ajaran_id';
                $params[':tahun_ajaran_id'] = $tahunAjaranId;
            }
            $sql = "
                SELECT DISTINCT m.id, m.nama AS nama_mapel
                FROM nilai_siswa n
                JOIN siswa_kelas sk ON sk.siswa_id = n.siswa_id
                                   AND sk.tahun_ajaran_id = n.tahun_ajaran_id
                JOIN mapel m ON m.id = n.mapel_id
                WHERE sk.kelas_id = :kelas_id
                  {$taCond}
                  AND m.deleted_at IS NULL
                ORDER BY m.nama ASC
            ";
            return $this->rawQuery($sql, $params);
        }

        $sql = '
            SELECT id, nama AS nama_mapel FROM mapel
            WHERE deleted_at IS NULL
            ORDER BY nama ASC
        ';
        return $this->rawQuery($sql, []);
    }

    /**
     * Ambil mapel yang diajarkan guru di kelas & tahun ajaran tertentu
     * Sumber: jadwal_pelajaran (lebih reliable — tidak perlu nilai_siswa dulu)
     *
     * @param int      $kelasId
     * @param int|null $tahunAjaranId
     * @param int      $guruId
     *
     * @return array
     */
    public function getMapelByKelasAndGuru(int $kelasId, ?int $tahunAjaranId, int $guruId): array
    {
        $params = [
            ':kelas_id' => $kelasId,
            ':guru_id' => $guruId,
        ];
        $taCond = '';
        if ($tahunAjaranId !== null) {
            $taCond = 'AND jp.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }
        $sql = "
            SELECT DISTINCT m.id, m.nama AS nama_mapel
            FROM jadwal_pelajaran jp
            JOIN mapel m ON m.id = jp.mapel_id
            WHERE jp.kelas_id = :kelas_id
              AND jp.guru_id  = :guru_id
              {$taCond}
              AND jp.deleted_at IS NULL
              AND m.deleted_at IS NULL
            ORDER BY m.nama ASC
        ";
        return $this->rawQuery($sql, $params);
    }

    /**
     * Ambil laporan siswa dengan pagination
     *
     * @param array  $filter Filter conditions
     * @param int    $page   Nomor halaman (1-indexed)
     * @param int    $limit  Jumlah item per halaman
     *
     * @return array Array dengan keys: data, total, page, limit, pages
     */
    public function getSiswaReportPaginated(
        array $filter = [],
        int $page = 1,
        int $limit = 30,
    ): array {
        // Validasi
        $page = max(1, (int) $page);
        $limit = max(1, min(100, (int) $limit));
        $offset = ($page - 1) * $limit;
        // Build WHERE conditions
        $conditions = [
            's.deleted_at IS NULL',
            'u.deleted_at IS NULL',
        ];
        $params = [];
        if (!empty($filter['kelas_id'])) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = (int) $filter['kelas_id'];
        }

        if (!empty($filter['tahun_ajaran_id'])) {
            $conditions[] = 'sk.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = (int) $filter['tahun_ajaran_id'];
        }

        if (!empty($filter['jenis_kelamin'])) {
            $conditions[] = 's.jenis_kelamin = :jenis_kelamin';
            $params[':jenis_kelamin'] = $filter['jenis_kelamin'];
        }

        if (!empty($filter['siswa_id'])) {
            $conditions[] = 's.id = :siswa_id';
            $params[':siswa_id'] = (int) $filter['siswa_id'];
        }

        $where = implode(' AND ', $conditions);
        // Get total count
        $countSql = 'SELECT COUNT(DISTINCT s.id) as total FROM siswa s JOIN users u ON u.id = '
            . 's.user_id LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id LEFT JOIN kelas k ON '
            . 'sk.kelas_id = k.id LEFT JOIN tahun_ajaran ta ON ta.id = sk.tahun_ajaran_id WHERE '
            . $where;
        $countResult = $this->rawQuery($countSql, $params);
        $total = (int) ($countResult[0]['total'] ?? 0);
        $pages = ceil($total / $limit);
        // Get paginated data
        $sql = "
            SELECT DISTINCT
                s.id, s.nis, s.nisn, u.nama_lengkap,
                s.jenis_kelamin, s.tanggal_lahir, s.tempat_lahir,
                s.alamat, s.no_hp_ortu,
                k.nama_kelas, ta.tahun AS nama_tahun_ajaran
            FROM siswa s
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN tahun_ajaran ta ON ta.id = sk.tahun_ajaran_id
            WHERE {$where}
            ORDER BY k.nama_kelas ASC, u.nama_lengkap ASC
            LIMIT :offset, :limit
        ";
        $params[':offset'] = $offset;
        $params[':limit'] = $limit;
        $data = $this->rawQuery($sql, $params);
        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => $pages,
        ];
    }
}
