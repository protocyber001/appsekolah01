<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * LaporanDinasModel — Model untuk laporan khusus Dinas Pendidikan
 * ═══════════════════════════════════════════════════════════════════════════
 * Query agregat data sekolah dalam format standar untuk pelaporan ke
 * Dinas Pendidikan: rekap siswa, akademik, dan kehadiran.
 * ═══════════════════════════════════════════════════════════════════════════
 */

class LaporanDinasModel extends Model
{
    protected string $table = 'siswa';

    // ─────────────────────────────────────────────────────────────────────
    // REKAP SISWA
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Rekap jumlah siswa per kelas, dikelompokkan per jenis kelamin.
     *
     * @param int $tahunAjaranId
     *
     * @return array  [{ kelas_id, nama_kelas, tingkat, jurusan, laki, perempuan, total }]
     */
    public function getRekapSiswaPerKelas(int $tahunAjaranId): array
    {
        $sql = "
            SELECT
                k.id   AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                k.jurusan,
                SUM(CASE WHEN s.jenis_kelamin = 'L' THEN 1 ELSE 0 END) AS laki,
                SUM(CASE WHEN s.jenis_kelamin = 'P' THEN 1 ELSE 0 END) AS perempuan,
                COUNT(sk.siswa_id) AS total
            FROM kelas k
            LEFT JOIN siswa_kelas sk ON sk.kelas_id = k.id
                AND sk.tahun_ajaran_id = :tahun_ajaran_id
            LEFT JOIN siswa s ON s.id = sk.siswa_id AND s.deleted_at IS NULL
            WHERE k.deleted_at IS NULL
            GROUP BY k.id, k.nama_kelas, k.tingkat, k.jurusan
            ORDER BY k.tingkat, k.jurusan, k.nama_kelas
        ";
        return $this->rawQuery($sql, [':tahun_ajaran_id' => $tahunAjaranId]);
    }

    /**
     * Total keseluruhan siswa (L/P/total) untuk tahun ajaran tertentu.
     */
    public function getTotalSiswa(int $tahunAjaranId): array
    {
        $sql = "
            SELECT
                SUM(CASE WHEN s.jenis_kelamin = 'L' THEN 1 ELSE 0 END) AS laki,
                SUM(CASE WHEN s.jenis_kelamin = 'P' THEN 1 ELSE 0 END) AS perempuan,
                COUNT(sk.siswa_id) AS total
            FROM siswa_kelas sk
            JOIN siswa s ON s.id = sk.siswa_id AND s.deleted_at IS NULL
            WHERE sk.tahun_ajaran_id = :tahun_ajaran_id
        ";
        $result = $this->rawQuery($sql, [':tahun_ajaran_id' => $tahunAjaranId]);
        return $result[0] ?? ['laki' => 0, 'perempuan' => 0, 'total' => 0];
    }

    // ─────────────────────────────────────────────────────────────────────
    // REKAP AKADEMIK
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Rata-rata nilai dan tingkat kelulusan per kelas per mata pelajaran.
     *
     * @return array [{ kelas_id, nama_kelas, nama_mapel, rata_rata, jumlah_lulus, jumlah_siswa,
     * persen_lulus }]
     */
    public function getRekapAkademikPerKelas(int $tahunAjaranId): array
    {
        $sql = "
            SELECT
                k.id   AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                mp.id  AS mapel_id,
                mp.nama AS nama_mapel,
                ROUND(AVG(n.nilai), 2) AS rata_rata,
                MAX(n.nilai)           AS nilai_tertinggi,
                MIN(n.nilai)           AS nilai_terendah,
                                SUM(
                    CASE WHEN n.nilai >= COALESCE(km.nilai_kkm,
                    70) THEN 1 ELSE 0 END,
                ) AS jumlah_lulus,
                COUNT(DISTINCT n.siswa_id) AS total_siswa
            FROM nilai_siswa n
            JOIN mapel mp ON mp.id = n.mapel_id AND mp.deleted_at IS NULL
            JOIN siswa s ON s.id = n.siswa_id AND s.deleted_at IS NULL
            JOIN siswa_kelas sk ON sk.siswa_id = n.siswa_id
                AND sk.tahun_ajaran_id = n.tahun_ajaran_id
            JOIN kelas k ON k.id = sk.kelas_id AND k.deleted_at IS NULL
            LEFT JOIN kkm km ON km.mapel_id = n.mapel_id
                AND km.tahun_ajaran_id = n.tahun_ajaran_id
            WHERE n.tahun_ajaran_id = :tahun_ajaran_id
            GROUP BY k.id, k.nama_kelas, k.tingkat, mp.id, mp.nama
            ORDER BY k.tingkat, k.nama_kelas, mp.nama
        ";
        return $this->rawQuery($sql, [':tahun_ajaran_id' => $tahunAjaranId]);
    }

    /**
     * Ringkasan akademik per kelas (satu baris per kelas, rata semua mapel).
     */
    public function getRingkasanAkademikPerKelas(int $tahunAjaranId): array
    {
        $sql = "
            SELECT
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                COUNT(DISTINCT n.siswa_id)  AS jumlah_siswa,
                ROUND(AVG(n.nilai), 2)       AS rata_rata_sekolah,
                                SUM(
                    CASE WHEN n.nilai >= COALESCE(km.nilai_kkm,
                    70) THEN 1 ELSE 0 END,
                ) AS jumlah_lulus,
                COUNT(n.id)                  AS total_nilai
            FROM nilai_siswa n
            JOIN mapel mp ON mp.id = n.mapel_id AND mp.deleted_at IS NULL
            JOIN siswa s ON s.id = n.siswa_id AND s.deleted_at IS NULL
            JOIN siswa_kelas sk ON sk.siswa_id = n.siswa_id
                AND sk.tahun_ajaran_id = n.tahun_ajaran_id
            JOIN kelas k ON k.id = sk.kelas_id AND k.deleted_at IS NULL
            LEFT JOIN kkm km ON km.mapel_id = n.mapel_id
                AND km.tahun_ajaran_id = n.tahun_ajaran_id
            WHERE n.tahun_ajaran_id = :tahun_ajaran_id
            GROUP BY k.id, k.nama_kelas, k.tingkat
            ORDER BY k.tingkat, k.nama_kelas
        ";
        return $this->rawQuery($sql, [':tahun_ajaran_id' => $tahunAjaranId]);
    }

    // ─────────────────────────────────────────────────────────────────────
    // REKAP KEHADIRAN
    // ─────────────────────────────────────────────────────────────────────

    /**
     * Rekap persentase kehadiran per kelas untuk suatu periode.
     *
     * @param int      $tahunAjaranId
     * @param int|null $bulan   (0 = semua bulan)
     * @param int|null $tahun
     *
     * @return array [{ kelas_id, nama_kelas, tingkat, total_hadir, total_sakit, total_izin,
     * total_alpa, total_hari, persen_hadir }]
     */
    public function getRekapKehadiranPerKelas(
        int $tahunAjaranId,
        ?int $bulan = null,
        ?int $tahun = null,
    ): array
    {
        $conditions = [
            "a.deleted_at IS NULL",
            "s.deleted_at IS NULL",
            "k.deleted_at IS NULL",
            "a.tahun_ajaran_id = :tahun_ajaran_id",
        ];
        $params = [':tahun_ajaran_id' => $tahunAjaranId];

        if ($bulan) {
            $conditions[] = "MONTH(a.tanggal) = :bulan";
            $params[':bulan'] = $bulan;
        }
        if ($tahun) {
            $conditions[] = "YEAR(a.tanggal) = :tahun";
            $params[':tahun'] = $tahun;
        }

        $where = implode(' AND ', $conditions);
        $sql = "
            SELECT
                k.id AS kelas_id,
                k.nama_kelas,
                k.tingkat,
                k.jurusan,
                SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
                SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit,
                SUM(CASE WHEN a.status = 'Izin'  THEN 1 ELSE 0 END) AS total_izin,
                SUM(CASE WHEN a.status = 'Alpa'  THEN 1 ELSE 0 END) AS total_alpa,
                COUNT(*) AS total_hari,
                ROUND(
                    SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) /
                    NULLIF(COUNT(*), 0) * 100
                , 1) AS persen_hadir
            FROM absensi_siswa a
            JOIN siswa s ON s.id = a.siswa_id
            JOIN kelas k ON k.id = a.kelas_id
            WHERE {$where}
            GROUP BY k.id, k.nama_kelas, k.tingkat, k.jurusan
            ORDER BY k.tingkat, k.nama_kelas
        ";
        return $this->rawQuery($sql, $params);
    }

    // ─────────────────────────────────────────────────────────────────────
    // HELPER
    // ─────────────────────────────────────────────────────────────────────

    public function getTahunAjaranList(): array
    {
        return $this->rawQuery(
            "SELECT id, tahun, semester, is_active FROM tahun_ajaran
             ORDER BY tahun DESC, semester DESC"
        );
    }

    public function getTahunAjaranById(int $id): ?array
    {
        $rows = $this->rawQuery(
            "SELECT id, tahun, semester, is_active FROM tahun_ajaran WHERE id = :id LIMIT 1",
            [':id' => $id]
        );
        return $rows[0] ?? null;
    }

    public function getActiveTahunAjaran(): ?array
    {
        $rows = $this->rawQuery(
            "SELECT id, tahun, semester FROM tahun_ajaran WHERE is_active = 1 LIMIT 1"
        );
        return $rows[0] ?? null;
    }
}
