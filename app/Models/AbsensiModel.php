<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * AbsensiModel — Model untuk Absensi Siswa
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani data absensi siswa (mode SD: tipe_absensi='harian')
 *
 * ATURAN:
 * ✓ Semua query wajib filter deleted_at IS NULL
 * ✓ users.nama_lengkap (BUKAN users.nama)
 * ✓ kelas.nama_kelas (BUKAN kelas.nama)
 * ═══════════════════════════════════════════════════════════════════════════
 */
class AbsensiModel extends Model
{
    protected string $table = 'absensi_siswa';
    protected bool $softDelete = true;
    /**
     * Ambil semua siswa di kelas dengan status absensi hari tertentu
     *
     * @param int $kelasId ID kelas
     * @param string $tanggal Format Y-m-d
     * @param int $tahunAjaranId ID tahun ajaran
     *
     * @return array
     */
    public function getByKelasAndTanggal(int $kelasId, string $tanggal, int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                s.id AS siswa_id,
                u.nama_lengkap,
                s.foto,
                s.nis,
                s.nisn,
                ab.id AS absensi_id,
                ab.status,
                ab.keterangan
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            INNER JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN absensi_siswa ab ON ab.siswa_id = s.id
                AND ab.tanggal = :tanggal
                AND ab.kelas_id = :kelas_id_ab
                AND ab.tipe_absensi = 'harian'
                AND ab.deleted_at IS NULL
            WHERE sk.kelas_id = :kelas_id_sk
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND s.deleted_at IS NULL
            AND s.status = 'aktif'
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'kelas_id_ab' => $kelasId,
            'kelas_id_sk' => $kelasId,
            'tanggal' => $tanggal,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Cek apakah kelas sudah absen hari ini
     *
     * @param int $kelasId
     * @param string $tanggal
     *
     * @return bool
     */
    public function sudahAbsenHariIni(int $kelasId, string $tanggal, int $tahunAjaranId): bool
    {
        $sql = "
            SELECT COUNT(*) as jumlah
            FROM absensi_siswa
            WHERE kelas_id = :kelas_id
            AND tanggal = :tanggal
            AND tahun_ajaran_id = :tahun_ajaran_id
            AND tipe_absensi = 'harian'
            AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'kelas_id' => $kelasId,
            'tanggal' => $tanggal,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
        $result = $stmt->fetch();
        return $result['jumlah'] > 0;
    }

    /**
     * Ambil guru yang mengajar jadwal pertama (jam_mulai paling awal) di hari tertentu
     *
     * @param int $kelasId
     * @param string $hari
     * @param int $tahunAjaranId
     *
     * @return array|false
     */
    public function getGuruJadwalPertama(
        int $kelasId,
        string $hari,
        int $tahunAjaranId,
    ): array|false {
        $sql = '
            SELECT 
                jp.guru_id,
                u.nama_lengkap AS nama_guru
            FROM jadwal_pelajaran jp
            JOIN guru g ON jp.guru_id = g.id
            JOIN users u ON g.user_id = u.id
            WHERE jp.kelas_id = :kelas_id
            AND jp.hari = :hari
            AND jp.tahun_ajaran_id = :tahun_ajaran_id
            AND jp.deleted_at IS NULL
            AND g.deleted_at IS NULL
            ORDER BY jp.jam_mulai ASC
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'kelas_id' => $kelasId,
            'hari' => $hari,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetch();
    }

    // ── QR CHECK-IN ──────────────────────────────────────────────────────────

    /**
     * Cek apakah siswa sudah memiliki record absensi hari ini (check-in QR).
     * Jika ada, return record-nya; jika tidak, return false.
     *
     * @param int    $siswaId
     * @param string $tanggal       Format Y-m-d
     * @param int    $kelasId
     * @param int    $tahunAjaranId
     *
     * @return array|false
     */
    public function getCheckInHariIni(
        int $siswaId,
        string $tanggal,
        int $kelasId,
        int $tahunAjaranId,
    ): array|false {
        $stmt = $this->pdo->prepare("
            SELECT id, status, waktu_check_in, keterangan
            FROM absensi_siswa
            WHERE siswa_id         = :siswa_id
              AND tanggal          = :tanggal
              AND kelas_id         = :kelas_id
              AND tahun_ajaran_id  = :ta_id
              AND tipe_absensi     = 'harian'
              AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([
            ':siswa_id' => $siswaId,
            ':tanggal' => $tanggal,
            ':kelas_id' => $kelasId,
            ':ta_id' => $tahunAjaranId,
        ]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: false;
    }

    /**
     * Simpan satu record check-in via scan QR.
     * Status default 'hadir', tipe_absensi 'harian'.
     * Kolom waktu_check_in, scan_device_id, piket_guru_id diisi dari data QR.
     *
     * @param array $data { siswa_id, kelas_id, tahun_ajaran_id, tanggal, scan_device_id,
     * piket_guru_id (nullable) }
     *
     * @return int|false  ID absensi baru, atau false jika gagal
     */
    public function checkInByQr(array $data): int|false
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO absensi_siswa (
                    tipe_absensi,
                    siswa_id,
                    kelas_id,
                    tahun_ajaran_id,
                    tanggal,
                    status,
                    waktu_check_in,
                    scan_device_id,
                    piket_guru_id,
                    keterangan,
                    created_at,
                    updated_at
                ) VALUES (
                    'harian',
                    :siswa_id,
                    :kelas_id,
                    :ta_id,
                    :tanggal,
                    'hadir',
                    TIME(NOW()),
                    :scan_device_id,
                    :piket_guru_id,
                    :keterangan,
                    NOW(),
                    NOW()
                )
            ");
            $stmt->execute([
                ':siswa_id' => $data['siswa_id'],
                ':kelas_id' => $data['kelas_id'],
                ':ta_id' => $data['tahun_ajaran_id'],
                ':tanggal' => $data['tanggal'],
                ':scan_device_id' => $data['scan_device_id'],
                ':piket_guru_id' => $data['piket_guru_id'] ?? null,
                ':keterangan' => $data['keterangan'] ?? 'Scan QR Piket',
            ]);
            return (int) $this->pdo->lastInsertId();
        } catch (\Exception $e) {
            error_log('AbsensiModel::checkInByQr error: ' . $e->getMessage());
            return false;
        }
    }

    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Simpan absensi batch dengan transaction
     *
     * @param array $absensiList Array of ['siswa_id'=>int, 'status'=>string, 'keterangan'=>string]
     * @param int $kelasId
     * @param string $tanggal
     * @param int $tahunAjaranId
     * @param int $inputBy User ID yang input
     *
     * @return bool
     */
    public function simpanAbsensiBatch(
        array $absensiList,
        int $kelasId,
        string $tanggal,
        int $tahunAjaranId,
        int $inputBy,
    ): bool {
        try {
            $this->pdo->beginTransaction();
            // Soft delete absensi lama hari ini jika ada
            $sqlDelete = '
                UPDATE absensi_siswa
                SET deleted_at = NOW(),
                    deleted_by = :deleted_by
                WHERE kelas_id = :kelas_id
                AND tanggal = :tanggal
                AND deleted_at IS NULL
            ';
            $stmtDelete = $this->pdo->prepare($sqlDelete);
            $stmtDelete->execute([
                'kelas_id' => $kelasId,
                'tanggal' => $tanggal,
                'deleted_by' => $inputBy,
            ]);
            // INSERT batch absensi baru
            $sqlInsert = "
                INSERT INTO absensi_siswa (
                    tipe_absensi, siswa_id, kelas_id, tahun_ajaran_id,
                    tanggal, status, keterangan, created_at, updated_at
                ) VALUES (
                    'harian', :siswa_id, :kelas_id, :tahun_ajaran_id,
                    :tanggal, :status, :keterangan, NOW(), NOW()
                )
            ";
            $stmtInsert = $this->pdo->prepare($sqlInsert);
            foreach ($absensiList as $absensi) {
                $stmtInsert->execute([
                    'siswa_id' => $absensi['siswa_id'],
                    'kelas_id' => $kelasId,
                    'tahun_ajaran_id' => $tahunAjaranId,
                    'tanggal' => $tanggal,
                    'status' => $absensi['status'],
                    'keterangan' => $absensi['keterangan'] ?? '',
                ]);
            }

            $this->pdo->commit();
            return true;
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log('AbsensiModel::simpanAbsensiBatch error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Rekap absensi harian (siswa yang sudah absen saja)
     *
     * @param int $kelasId
     * @param string $tanggal
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getRekapHarian(int $kelasId, string $tanggal, int $tahunAjaranId): array
    {
        $sql = '
            SELECT 
                s.id AS siswa_id,
                u.nama_lengkap,
                s.foto,
                s.nisn,
                ab.status,
                ab.keterangan
            FROM absensi_siswa ab
            JOIN siswa s ON ab.siswa_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE ab.kelas_id = :kelas_id
            AND ab.tanggal = :tanggal
            AND ab.tahun_ajaran_id = :tahun_ajaran_id
            AND ab.deleted_at IS NULL
            AND s.deleted_at IS NULL
            ORDER BY u.nama_lengkap ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'kelas_id' => $kelasId,
            'tanggal' => $tanggal,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Rekap absensi bulanan
     *
     * @param int $kelasId
     * @param int $bulan
     * @param int $tahun
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getRekapBulanan(int $kelasId, int $bulan, int $tahun, int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                s.id AS siswa_id,
                s.nis,
                s.nisn,
                u.nama_lengkap,
                COUNT(DISTINCT CASE WHEN ab.status='Hadir' THEN ab.tanggal END) AS hadir,
                COUNT(DISTINCT CASE WHEN ab.status='Sakit' THEN ab.tanggal END) AS sakit,
                COUNT(DISTINCT CASE WHEN ab.status='Izin'  THEN ab.tanggal END) AS izin,
                COUNT(DISTINCT CASE WHEN ab.status='Alpa'  THEN ab.tanggal END) AS alpa,
                COUNT(DISTINCT ab.tanggal) AS total_hari
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            INNER JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN absensi_siswa ab ON ab.siswa_id = s.id
                AND MONTH(ab.tanggal) = :bulan
                AND YEAR(ab.tanggal) = :tahun
                AND ab.kelas_id = :kelas_id_ab
                AND ab.tahun_ajaran_id = :tahun_ajaran_id_ab
                AND ab.tipe_absensi = 'harian'
                AND ab.deleted_at IS NULL
            WHERE sk.kelas_id = :kelas_id_sk
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND s.deleted_at IS NULL
            GROUP BY s.id, s.nis, s.nisn, u.nama_lengkap
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'kelas_id_ab' => $kelasId,
            'kelas_id_sk' => $kelasId,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'tahun_ajaran_id' => $tahunAjaranId,
            'tahun_ajaran_id_ab' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Rekap absensi semester (seluruh tahun ajaran)
     *
     * @param int $kelasId
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getRekapSemester(int $kelasId, int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                s.id AS siswa_id,
                u.nama_lengkap,
                COUNT(DISTINCT CASE WHEN ab.status='Hadir' THEN ab.tanggal END) AS hadir,
                COUNT(DISTINCT CASE WHEN ab.status='Sakit' THEN ab.tanggal END) AS sakit,
                COUNT(DISTINCT CASE WHEN ab.status='Izin'  THEN ab.tanggal END) AS izin,
                COUNT(DISTINCT CASE WHEN ab.status='Alpa'  THEN ab.tanggal END) AS alpa,
                COUNT(DISTINCT ab.tanggal) AS total_hari
            FROM siswa s
            INNER JOIN users u ON s.user_id = u.id
            INNER JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN absensi_siswa ab ON ab.siswa_id = s.id
                AND ab.kelas_id = :kelas_id_ab
                AND ab.tahun_ajaran_id = :tahun_ajaran_id_ab
                AND ab.tipe_absensi = 'harian'
                AND ab.deleted_at IS NULL
            WHERE sk.kelas_id = :kelas_id_sk
            AND sk.tahun_ajaran_id = :tahun_ajaran_id_sk
            AND s.deleted_at IS NULL
            GROUP BY s.id, u.nama_lengkap
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'kelas_id_ab' => $kelasId,
            'kelas_id_sk' => $kelasId,
            'tahun_ajaran_id_ab' => $tahunAjaranId,
            'tahun_ajaran_id_sk' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Statistik absensi siswa untuk view siswa/ortu
     *
     * @param int $siswaId
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getSiswaStatistik(int $siswaId, int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                COUNT(CASE WHEN status='Hadir' THEN 1 END) AS hadir,
                COUNT(CASE WHEN status='Sakit' THEN 1 END) AS sakit,
                COUNT(CASE WHEN status='Izin'  THEN 1 END) AS izin,
                COUNT(CASE WHEN status='Alpa'  THEN 1 END) AS alpa,
                COUNT(id) AS total_hari
            FROM absensi_siswa
            WHERE siswa_id = :siswa_id
            AND tahun_ajaran_id = :tahun_ajaran_id
            AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'siswa_id' => $siswaId,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetch() ?: [
            'hadir' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
            'total_hari' => 0,
        ];
    }

    /**
     * Statistik absensi hari ini per kelas (untuk dashboard)
     *
     * @param string $tanggal Format Y-m-d
     * @param int $tahunAjaranId ID tahun ajaran
     *
     * @return array Array dengan kelas_id sebagai key
     */
    public function getStatistikHariIniPerKelas(string $tanggal, int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                ab.kelas_id,
                COUNT(DISTINCT CASE WHEN ab.status='Hadir' THEN ab.siswa_id END) AS hadir,
                COUNT(DISTINCT CASE WHEN ab.status='Sakit' THEN ab.siswa_id END) AS sakit,
                COUNT(DISTINCT CASE WHEN ab.status='Izin'  THEN ab.siswa_id END) AS izin,
                COUNT(DISTINCT CASE WHEN ab.status='Alpa'  THEN ab.siswa_id END) AS alpa,
                COUNT(DISTINCT ab.siswa_id) AS total_absen
            FROM absensi_siswa ab
            WHERE ab.tanggal = :tanggal
            AND ab.tahun_ajaran_id = :tahun_ajaran_id
            AND ab.tipe_absensi = 'harian'
            AND ab.deleted_at IS NULL
            GROUP BY ab.kelas_id
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'tanggal' => $tanggal,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
        $result = [];
        while ($row = $stmt->fetch()) {
            $result[$row['kelas_id']] = [
                'hadir' => (int) $row['hadir'],
                'sakit' => (int) $row['sakit'],
                'izin' => (int) $row['izin'],
                'alpa' => (int) $row['alpa'],
                'total_absen' => (int) $row['total_absen'],
            ];
        }

        return $result;
    }

    /**
     * Statistik absensi untuk kelas tertentu di tanggal tertentu
     *
     * @param int $kelasId ID kelas
     * @param string $tanggal Format Y-m-d
     * @param int $tahunAjaranId ID tahun ajaran
     *
     * @return array
     */
    public function getStatistikByKelasAndTanggal(
        int $kelasId,
        string $tanggal,
        int $tahunAjaranId,
    ): array {
        $sql = "
            SELECT
                COUNT(CASE WHEN status='Hadir' THEN 1 END) AS hadir,
                COUNT(CASE WHEN status='Sakit' THEN 1 END) AS sakit,
                COUNT(CASE WHEN status='Izin'  THEN 1 END) AS izin,
                COUNT(CASE WHEN status='Alpa'  THEN 1 END) AS alpa,
                COUNT(id) AS total
            FROM absensi_siswa
            WHERE kelas_id = :kelas_id
            AND tanggal = :tanggal
            AND tahun_ajaran_id = :tahun_ajaran_id
            AND tipe_absensi = 'harian'
            AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'kelas_id' => $kelasId,
            'tanggal' => $tanggal,
            'tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetch() ?: [
            'hadir' => 0,
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
            'total' => 0,
        ];
    }

    /**
     * Rekap absensi semua kelas (ringkasan per kelas)
     *
     * @param int $bulan Bulan (1-12)
     * @param int $tahun Tahun
     * @param int $tahunAjaranId ID tahun ajaran
     * @param string $tipe Tipe rekap: 'bulanan' atau 'semester'
     *
     * @return array
     */
    public function getRekapSemuaKelas(
        int $bulan,
        int $tahun,
        int $tahunAjaranId,
        string $tipe = 'bulanan',
    ): array {
        if ($tipe === 'semester') {
            // Rekap semester: tidak filter bulan/tahun
            $sql = "
                SELECT 
                    k.id AS kelas_id,
                    k.nama_kelas,
                    k.tingkat,
                    COUNT(CASE WHEN ab.status='Hadir' THEN 1 END) AS hadir,
                    COUNT(CASE WHEN ab.status='Sakit' THEN 1 END) AS sakit,
                    COUNT(CASE WHEN ab.status='Izin'  THEN 1 END) AS izin,
                    COUNT(CASE WHEN ab.status='Alpa'  THEN 1 END) AS alpa,
                    COUNT(DISTINCT ab.tanggal) AS total_hari,
                    COUNT(DISTINCT ab.siswa_id) AS total_siswa
                FROM kelas k
                LEFT JOIN absensi_siswa ab ON ab.kelas_id = k.id
                    AND ab.tahun_ajaran_id = :tahun_ajaran_id
                    AND ab.tipe_absensi = 'harian'
                    AND ab.deleted_at IS NULL
                WHERE k.deleted_at IS NULL
                GROUP BY k.id, k.nama_kelas, k.tingkat
                ORDER BY k.tingkat ASC, k.nama_kelas ASC
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'tahun_ajaran_id' => $tahunAjaranId,
            ]);
        } else {
            // Rekap bulanan: filter bulan dan tahun
            $sql = "
                SELECT 
                    k.id AS kelas_id,
                    k.nama_kelas,
                    k.tingkat,
                    COUNT(CASE WHEN ab.status='Hadir' THEN 1 END) AS hadir,
                    COUNT(CASE WHEN ab.status='Sakit' THEN 1 END) AS sakit,
                    COUNT(CASE WHEN ab.status='Izin'  THEN 1 END) AS izin,
                    COUNT(CASE WHEN ab.status='Alpa'  THEN 1 END) AS alpa,
                    COUNT(DISTINCT ab.tanggal) AS total_hari,
                    COUNT(DISTINCT ab.siswa_id) AS total_siswa
                FROM kelas k
                LEFT JOIN absensi_siswa ab ON ab.kelas_id = k.id
                    AND MONTH(ab.tanggal) = :bulan
                    AND YEAR(ab.tanggal) = :tahun
                    AND ab.tahun_ajaran_id = :tahun_ajaran_id
                    AND ab.tipe_absensi = 'harian'
                    AND ab.deleted_at IS NULL
                WHERE k.deleted_at IS NULL
                GROUP BY k.id, k.nama_kelas, k.tingkat
                ORDER BY k.tingkat ASC, k.nama_kelas ASC
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                'bulan' => $bulan,
                'tahun' => $tahun,
                'tahun_ajaran_id' => $tahunAjaranId,
            ]);
        }

        return $stmt->fetchAll();
    }

    /**
     * Ambil tren absensi per bulan (untuk line chart)
     *
     * @param int $tahunAjaranId
     * @param int $tahun
     *
     * @return array [['bulan' => 'Januari', 'hadir' => 95, 'sakit' => 5, 'izin' => 3, 'alpa' => 2],
     * ...]
     */
    public function getTrenAbsensiPerBulan(int $tahunAjaranId, int $tahun): array
    {
        $sql = "
            SELECT 
                DATE_FORMAT(ab.tanggal, '%m') AS bulan_num,
                DATE_FORMAT(ab.tanggal, '%B') AS bulan,
                COUNT(CASE WHEN ab.status='Hadir' THEN 1 END) AS hadir,
                COUNT(CASE WHEN ab.status='Sakit' THEN 1 END) AS sakit,
                COUNT(CASE WHEN ab.status='Izin'  THEN 1 END) AS izin,
                COUNT(CASE WHEN ab.status='Alpa'  THEN 1 END) AS alpa
            FROM absensi_siswa ab
            WHERE YEAR(ab.tanggal) = :tahun
            AND ab.tahun_ajaran_id = :tahun_ajaran_id
            AND ab.tipe_absensi = 'harian'
            AND ab.deleted_at IS NULL
            GROUP BY bulan_num, bulan
            ORDER BY bulan_num ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun' => $tahun,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil rata-rata kehadiran per kelas
     *
     * @param int $tahunAjaranId
     *
     * @return array [['kelas_nama' => '...', 'persentase_hadir' => 95.5], ...]
     */
    public function getRataRataKehadiranPerKelas(int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                k.nama_kelas,
                ROUND(COUNT(CASE WHEN ab.status='Hadir' THEN 1 END) * 100.0 / 
                    NULLIF(COUNT(*), 0), 2) AS persentase_hadir,
                COUNT(CASE WHEN ab.status='Hadir' THEN 1 END) AS hadir,
                COUNT(CASE WHEN ab.status='Sakit' THEN 1 END) AS sakit,
                COUNT(CASE WHEN ab.status='Izin'  THEN 1 END) AS izin,
                COUNT(CASE WHEN ab.status='Alpa'  THEN 1 END) AS alpa
            FROM kelas k
            LEFT JOIN absensi_siswa ab ON ab.kelas_id = k.id
                AND ab.tahun_ajaran_id = ?
                AND ab.tipe_absensi = 'harian'
                AND ab.deleted_at IS NULL
            WHERE k.deleted_at IS NULL
            GROUP BY k.id, k.nama_kelas
            ORDER BY k.nama_kelas ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tahunAjaranId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil siswa dengan absensi tertinggi (untuk alert)
     *
     * @param int $tahunAjaranId
     * @param int $limit
     *
     * @return array
     */
    public function getSiswaWithHighestAbsensi(int $tahunAjaranId, int $limit = 10): array
    {
        $sql = "
            SELECT 
                s.id,
                u.nama_lengkap,
                s.nisn,
                k.nama_kelas,
                COUNT(CASE WHEN ab.status='Alpa' THEN 1 END) AS total_alpa,
                COUNT(CASE WHEN ab.status='Izin' THEN 1 END) AS total_izin,
                COUNT(CASE WHEN ab.status='Sakit' THEN 1 END) AS total_sakit
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id = ?
            JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN absensi_siswa ab ON s.id = ab.siswa_id 
                AND ab.tahun_ajaran_id = ?
                AND ab.tipe_absensi = 'harian'
                AND ab.deleted_at IS NULL
            WHERE s.deleted_at IS NULL
            AND s.status = 'aktif'
            GROUP BY s.id, u.nama_lengkap, s.nisn, k.nama_kelas
            HAVING total_alpa > 0
            ORDER BY total_alpa DESC
            LIMIT ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tahunAjaranId, $tahunAjaranId, $limit]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil absensi siswa berdasarkan tanggal (untuk cek sudah check-in atau belum)
     *
     * @param int $siswaId
     * @param string $tanggal Format Y-m-d
     *
     * @return array|null
     */
    public function getBySiswaAndTanggal(int $siswaId, string $tanggal): ?array
    {
        $sql = '
            SELECT *
            FROM absensi_siswa
            WHERE siswa_id = :siswa_id
            AND DATE(tanggal) = :tanggal
            AND deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':siswa_id' => $siswaId,
            ':tanggal' => $tanggal,
        ]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil detail siswa untuk absensi (nama, kelas, dll)
     *
     * @param int $siswaId
     *
     * @return array|null
     */
    public function getSiswaDetailForAbsensi(int $siswaId): ?array
    {
        $sql = '
            SELECT 
                s.id,
                u.nama_lengkap,
                s.nisn,
                s.nis,
                s.foto,
                sk.kelas_id,
                k.nama_kelas
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE s.id = :siswa_id
            AND s.deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':siswa_id' => $siswaId]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil semua siswa di kelas tertentu
     *
     * @param int $kelasId
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getSiswaByKelas(int $kelasId, int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                s.id,
                u.nama_lengkap,
                s.nisn,
                s.nis,
                s.foto
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id
            WHERE sk.kelas_id = :kelas_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND s.deleted_at IS NULL
            AND s.status = 'aktif'
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':kelas_id' => $kelasId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
