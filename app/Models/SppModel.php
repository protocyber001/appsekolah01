<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * SppModel — Kelola Pembayaran SPP
 * ═══════════════════════════════════════════════════════════════════════════
 * Mengelola:
 * - Tagihan SPP per siswa per bulan
 * - Pembayaran SPP
 * - Rekap pembayaran
 * - Soft delete untuk semua operasi hapus
 * ═══════════════════════════════════════════════════════════════════════════
 */
class SppModel extends Model
{
    protected string $table = 'spp_payments';
    protected bool $softDelete = true;
    /**
     * Ambil SPP berdasarkan bulan, tahun, dengan filter kelas
     */
    public function getByBulanTahun(
        int $bulan,
        int $tahun,
        int $tahunAjaranId,
        int $kelasId = 0,
    ): array {
        $sql = '
            SELECT sp.id, sp.siswa_id, sp.tahun_ajaran_id, sp.bulan, sp.tahun,
                   sp.nominal, sp.tanggal_bayar, sp.status, sp.metode_bayar,
                   sp.bukti_bayar, sp.keterangan,
                   u.nama_lengkap, s.nisn, s.nis,
                   k.nama_kelas, k.tingkat
            FROM spp_payments sp
            JOIN siswa s ON sp.siswa_id = s.id
            JOIN users u ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
                AND sk.id = (
                    SELECT MAX(sk2.id) FROM siswa_kelas sk2
                    WHERE sk2.siswa_id = s.id
                )
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE sp.bulan = :bulan
            AND sp.tahun = :tahun
            AND sp.tahun_ajaran_id = :tahun_ajaran_id
            AND sp.deleted_at IS NULL
            AND s.deleted_at IS NULL
        ';
        $params = [
            ':bulan' => $bulan,
            ':tahun' => $tahun,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ];
        if ($kelasId > 0) {
            $sql .= ' AND k.id = :kelas_id';
            $params[':kelas_id'] = $kelasId;
        }

        $sql .= ' ORDER BY u.nama_lengkap ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil semua tagihan SPP untuk satu siswa di tahun ajaran tertentu
     */
    public function getBySiswa(int $siswaId, int $tahunAjaranId): array
    {
        $sql = '
            SELECT sp.*, u.nama_lengkap, s.nisn, s.nis
            FROM spp_payments sp
            JOIN siswa s ON sp.siswa_id = s.id
            JOIN users u ON s.user_id = u.id
            WHERE sp.siswa_id = :siswa_id
            AND sp.tahun_ajaran_id = :tahun_ajaran_id
            AND sp.deleted_at IS NULL
            AND s.deleted_at IS NULL
            ORDER BY sp.tahun ASC, sp.bulan ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':siswa_id' => $siswaId,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil data SPP lengkap dengan siswa + user untuk halaman bukti
     */
    public function getBuktiById(int $id): array
    {
        $sql = '
            SELECT sp.*, 
                   u.nama_lengkap, s.nisn, s.nis, s.foto,
                   k.nama_kelas, k.tingkat
            FROM spp_payments sp
            JOIN siswa s ON sp.siswa_id = s.id
            JOIN users u ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
                AND sk.id = (
                    SELECT MAX(sk2.id) FROM siswa_kelas sk2
                    WHERE sk2.siswa_id = s.id
                )
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE sp.id = :id
            AND sp.deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Ambil data tunggakan (belum dan terlambat) per siswa
     */
    public function getTunggakan(int $tahunAjaranId, int $kelasId = 0): array
    {
        $sql = "
            SELECT sp.siswa_id, u.nama_lengkap, s.nisn, 
                   k.nama_kelas, k.tingkat,
                   COUNT(*) as jumlah_bulan_tunggak,
                   SUM(sp.nominal) as total_tunggakan
            FROM spp_payments sp
            JOIN siswa s ON sp.siswa_id = s.id
            JOIN users u ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
                AND sk.tahun_ajaran_id = sp.tahun_ajaran_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE sp.tahun_ajaran_id = :tahun_ajaran_id
            AND sp.status IN ('belum', 'terlambat')
            AND sp.deleted_at IS NULL
            AND s.deleted_at IS NULL
        ";
        $params = [
            ':tahun_ajaran_id' => $tahunAjaranId,
        ];
        if ($kelasId > 0) {
            $sql .= ' AND k.id = :kelas_id';
            $params[':kelas_id'] = $kelasId;
        }

        $sql .= ' GROUP BY sp.siswa_id, u.nama_lengkap, s.nisn, k.nama_kelas, k.tingkat
                   ORDER BY total_tunggakan DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil rekap pembayaran per bulan
     */
    public function getRekapBulanan(int $tahun, int $tahunAjaranId): array
    {
        $sql = "
            SELECT sp.bulan,
                   COUNT(*) as total_tagihan,
                   SUM(CASE WHEN sp.status = 'lunas' THEN 1 ELSE 0 END) as lunas,
                   SUM(CASE WHEN sp.status = 'belum' THEN 1 ELSE 0 END) as belum,
                   SUM(CASE WHEN sp.status = 'terlambat' THEN 1 ELSE 0 END) as terlambat,
                   SUM(CASE WHEN sp.status IN ('lunas', 'terlambat')
                       THEN sp.nominal ELSE 0 END) as total_pemasukan
            FROM spp_payments sp
            WHERE sp.tahun = :tahun
            AND sp.tahun_ajaran_id = :tahun_ajaran_id
            AND sp.deleted_at IS NULL
            GROUP BY sp.bulan
            ORDER BY sp.bulan ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tahun' => $tahun,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil statistik dashboard untuk bulan ini
     */
    public function getStatistikDashboard(
        int $tahunAjaranId,
        int $bulan = 0,
        int $tahun = 0,
        int $kelasId = 0,
    ): array {
        // Jika tidak ada parameter, gunakan bulan/tahun sekarang
        if ($bulan == 0) {
            $bulan = (int) date('n');
        }
        if ($tahun == 0) {
            $tahun = (int) date('Y');
        }

        $bulanIni = $bulan;
        $tahunIni = $tahun;
        // Statistik bulan yang dipilih
        $conditions = [
            'sp.bulan = :bulan',
            'sp.tahun = :tahun',
            'sp.tahun_ajaran_id = :tahun_ajaran_id',
            'sp.deleted_at IS NULL',
        ];
        $params = [
            ':bulan' => $bulan,
            ':tahun' => $tahun,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ];
        // Tambahkan filter kelas jika ada
        if ($kelasId > 0) {
            $conditions[] = 'sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = $kelasId;
        }

        $where = implode(' AND ', $conditions);
        $sqlBulanIni = "
            SELECT COUNT(*) as total_tagihan,
                   COUNT(CASE WHEN sp.status IN ('lunas', 'terlambat') THEN 1 END) as lunas,
                   COUNT(CASE WHEN sp.status = 'belum' THEN 1 END) as belum,
                   SUM(CASE WHEN sp.status = 'belum' THEN sp.nominal ELSE 0 END)
                       as total_belum_rp,
                   SUM(CASE WHEN sp.status IN ('lunas', 'terlambat')
                           AND sp.tanggal_bayar IS NOT NULL
                           THEN sp.nominal ELSE 0 END) as total_pemasukan
            FROM spp_payments sp
            JOIN siswa s ON s.id = sp.siswa_id AND s.deleted_at IS NULL
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id =
                sp.tahun_ajaran_id
            WHERE {$where}
        ";
        $stmt = $this->pdo->prepare($sqlBulanIni);
        $stmt->execute($params);
        $bulanData = $stmt->fetch(\PDO::FETCH_ASSOC);
        // Tunggakan = tagihan bulan-bulan SEBELUM bulan terpilih yang belum dibayar
        // (status terlambat berarti sudah dibayar, hanya melewati batas tanggal 10)
        $sqlTunggakan = "
            SELECT COALESCE(SUM(sp.nominal), 0) as total_tunggakan
            FROM spp_payments sp
            JOIN siswa s ON s.id = sp.siswa_id AND s.deleted_at IS NULL
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id =
                sp.tahun_ajaran_id
            WHERE (sp.tahun < :tahun_batas
                OR (sp.tahun = :tahun_sama AND sp.bulan < :bulan_batas))
            AND sp.tahun_ajaran_id = :tahun_ajaran_id
            AND sp.status = 'belum'
            AND sp.deleted_at IS NULL
        ";
        $paramsT = [
            ':bulan_batas' => $bulan,
            ':tahun_batas' => $tahun,
            ':tahun_sama' => $tahun,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ];
        if ($kelasId > 0) {
            $sqlTunggakan .= ' AND sk.kelas_id = :kelas_id';
            $paramsT[':kelas_id'] = $kelasId;
        }

        $stmt = $this->pdo->prepare($sqlTunggakan);
        $stmt->execute($paramsT);
        $tunggakan = $stmt->fetch(\PDO::FETCH_ASSOC);
        // Hitung persentase
        $totalTagihan = $bulanData['total_tagihan'] ?? 0;
        $totalLunas = $bulanData['lunas'] ?? 0;
        $persentaseLunas = $totalTagihan > 0 ? ($totalLunas / $totalTagihan) * 100 : 0;
        return [
            'total_tagihan_bulan_ini' => $totalTagihan,
            'total_lunas_bulan_ini' => $totalLunas,
            'total_belum_bulan_ini' => $bulanData['belum'] ?? 0,
            'total_tagihan_belum' => (float) ($bulanData['total_belum_rp'] ?? 0),
            'total_pemasukan_bulan_ini' => (float) ($bulanData['total_pemasukan'] ?? 0),
            'total_tunggakan' => (float) ($tunggakan['total_tunggakan'] ?? 0),
            'persentase_lunas' => round($persentaseLunas, 2),
        ];
    }

    /**
     * Hitung pemasukan hari ini (tanggal sekarang, status lunas/terlambat)
     */
    public function getStatistikHariIni(): array
    {
        $tanggalIni = date('Y-m-d');
        $sql = "
            SELECT 
                COALESCE(SUM(nominal), 0) as total_pemasukan
            FROM spp_payments
            WHERE DATE(tanggal_bayar) = :tanggal_bayar
            AND status IN ('lunas', 'terlambat')
            AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tanggal_bayar' => $tanggalIni]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return [
            'total_pemasukan_hari_ini' => (float) ($result['total_pemasukan'] ?? 0),
        ];
    }

    /**
     * Hitung pemasukan minggu berjalan (Senin s.d. hari ini)
     */
    public function getStatistikMingguIni(): array
    {
        // Minggu berjalan = Senin s.d. HARI INI (dihitung deterministik
        // tanpa keyword relatif seperti 'this monday' yang resolusinya
        // bisa ambigu di beberapa versi/konfigurasi PHP, sehingga range
        // tidak pernah melewatkan hari ini: Hari Ini > 0 pasti ikut
        // terhitung di Minggu Ini)
        $selisih = (int) date('N') - 1; // 0 = Senin, 6 = Minggu
        $tanggalSenin = date('Y-m-d', strtotime("-{$selisih} days"));
        $tanggalSelesai = date('Y-m-d');

        $sql = "
            SELECT 
                COALESCE(SUM(nominal), 0) as total_pemasukan
            FROM spp_payments
            WHERE DATE(tanggal_bayar) >= :tanggal_mulai
            AND DATE(tanggal_bayar) <= :tanggal_selesai
            AND status IN ('lunas', 'terlambat')
            AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':tanggal_mulai' => $tanggalSenin,
            ':tanggal_selesai' => $tanggalSelesai,
        ]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return [
            'total_pemasukan_minggu_ini' => (float) ($result['total_pemasukan'] ?? 0),
        ];
    }

    /**
     * Statistik gabungan SEMUA bulan pada satu tahun ajaran
     * Untuk kartu Total Tagihan & Total Tunggakan (semua bulan)
     *
     * @param int $tahunAjaranId
     * @param int $kelasId
     *
     * @return array
     */
    public function getStatistikTotalTahunAjaran(int $tahunAjaranId, int $kelasId = 0): array
    {
        $sql = "
            SELECT COUNT(*) as total_tagihan,
                   COUNT(CASE WHEN sp.status = 'belum' THEN 1 END) as belum_all,
                   COUNT(CASE WHEN sp.status IN ('lunas', 'terlambat') THEN 1 END)
                       as lunas_all,
                   COALESCE(SUM(CASE WHEN sp.status = 'belum'
                           AND (sp.tahun < :tahun_min
                               OR (sp.tahun = :tahun_eq AND sp.bulan < :bulan_lt))
                           THEN sp.nominal ELSE 0 END), 0) as total_tunggakan,
                   COALESCE(SUM(CASE WHEN sp.status = 'belum'
                           AND sp.bulan = :bulan_eq AND sp.tahun = :tahun_now
                           THEN sp.nominal ELSE 0 END), 0) as total_tagihan_belum
            FROM spp_payments sp
            JOIN siswa s ON s.id = sp.siswa_id AND s.deleted_at IS NULL
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id =
                sp.tahun_ajaran_id
            WHERE sp.tahun_ajaran_id = :tahun_ajaran_id
            AND sp.deleted_at IS NULL
        ";
        $params = [
            ':tahun_ajaran_id' => $tahunAjaranId,
            ':tahun_min' => (int) date('Y'),
            ':tahun_eq' => (int) date('Y'),
            ':tahun_now' => (int) date('Y'),
            ':bulan_lt' => (int) date('n'),
            ':bulan_eq' => (int) date('n'),
        ];
        if ($kelasId > 0) {
            $sql .= ' AND sk.kelas_id = :kelas_id';
            $params[':kelas_id'] = $kelasId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        return [
            'total_tagihan_all' => (int) ($row['total_tagihan'] ?? 0),
            // Sisa tagihan yang masih belum dibayar (semua bulan) —
            // berkurang seiring transaksi pembayaran
            'total_belum_all' => (int) ($row['belum_all'] ?? 0),
            'total_lunas_all' => (int) ($row['lunas_all'] ?? 0),
            'total_tunggakan_all' => (float) ($row['total_tunggakan'] ?? 0),
            'total_tagihan_belum_all' => (float) ($row['total_tagihan_belum'] ?? 0),
        ];
    }

    /**
     * Ambil daftar tunggakan (status belum) per siswa beserta rincian bulan
     * Untuk tabel Daftar SPP belum diterima di halaman /spp
     *
     * @param int $tahunAjaranId
     * @param int $kelasId
     *
     * @return array Satu baris per tagihan belum dibayar
     */
    public function getTunggakanDetail(int $tahunAjaranId, int $kelasId = 0): array
    {
        $sql = "
            SELECT sp.id, sp.siswa_id, sp.bulan, sp.tahun, sp.nominal,
                   u.nama_lengkap, k.id as kelas_id, k.nama_kelas
            FROM spp_payments sp
            JOIN siswa s ON s.id = sp.siswa_id AND s.deleted_at IS NULL
            JOIN users u ON u.id = s.user_id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
                AND sk.tahun_ajaran_id = sp.tahun_ajaran_id
            LEFT JOIN kelas k ON sk.kelas_id = k.id
            WHERE sp.tahun_ajaran_id = :tahun_ajaran_id
            AND sp.status = 'belum'
            AND sp.deleted_at IS NULL
        ";
        $params = [':tahun_ajaran_id' => $tahunAjaranId];
        if ($kelasId > 0) {
            $sql .= ' AND k.id = :kelas_id';
            $params[':kelas_id'] = $kelasId;
        }

        $sql .= ' ORDER BY u.nama_lengkap ASC, sp.tahun ASC, sp.bulan ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil beberapa tagihan berdasarkan id (untuk validasi pembayaran massal)
     *
     * @param array $ids
     *
     * @return array
     */
    public function getByIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids), fn ($i) => $i > 0));
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $sql = '
            SELECT id, siswa_id, bulan, tahun, nominal, status
            FROM spp_payments
            WHERE id IN (' . $placeholders . ')
            AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($ids);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Bayar beberapa tagihan tunggakan sekaligus dalam satu transaksi
     *
     * @param array $ids Daftar id spp_payments yang dibayar
     * @param string $tanggalBayar Y-m-d
     * @param string $metode tunai|transfer
     * @param string $keterangan Catatan transaksi (masuk kolom keterangan)
     *
     * @return int Jumlah tagihan yang berhasil dibayar
     */
    public function bayarTunggakan(
        array $ids,
        string $tanggalBayar,
        string $metode,
        string $keterangan,
    ): int {
        if ($ids === []) {
            return 0;
        }

        $hari = (int) date('d', strtotime($tanggalBayar));
        $status = $hari <= 10 ? 'lunas' : 'terlambat';
        $this->pdo->beginTransaction();
        try {
            $sql = '
                UPDATE spp_payments
                SET status = :status,
                    tanggal_bayar = :tanggal_bayar,
                    metode_bayar = :metode,
                    keterangan = :keterangan,
                    updated_at = NOW()
                WHERE id = :id
                AND status = :status_lama
                AND deleted_at IS NULL
            ';
            $stmt = $this->pdo->prepare($sql);
            $jumlah = 0;
            foreach ($ids as $id) {
                $stmt->execute([
                    ':status' => $status,
                    ':tanggal_bayar' => $tanggalBayar,
                    ':metode' => $metode,
                    ':keterangan' => $keterangan,
                    ':id' => (int) $id,
                    ':status_lama' => 'belum',
                ]);
                $jumlah += $stmt->rowCount();
            }

            $this->pdo->commit();
            return $jumlah;
        } catch (\Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cek apakah tagihan bulan ini sudah di-generate
     */
    public function sudahGenerateTagihan(int $bulan, int $tahun, int $tahunAjaranId): bool
    {
        $sql = '
            SELECT COUNT(*) as cnt
            FROM spp_payments
            WHERE bulan = :bulan
            AND tahun = :tahun
            AND tahun_ajaran_id = :tahun_ajaran_id
            AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':bulan' => $bulan,
            ':tahun' => $tahun,
            ':tahun_ajaran_id' => $tahunAjaranId,
        ]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return ($result['cnt'] ?? 0) > 0;
    }

    /**
     * Generate tagihan SPP bulanan untuk semua siswa aktif
     *
     * @param int $bulan Bulan 1-12
     * @param int $tahun Tahun
     * @param int $tahunAjaranId ID tahun ajaran
     * @param float $nominal Nominal SPP
     *
     * @return int Jumlah tagihan yang dibuat
     */
    public function generateTagihanBulanan(
        int $bulan,
        int $tahun,
        int $tahunAjaranId,
        float $nominal,
    ): int {
        try {
            // Start transaction
            $this->pdo->beginTransaction();
            // Ambil semua siswa aktif
            // Note: SPP ditagihkan ke semua siswa aktif, tidak tergantung tahun ajaran
            // tahun_ajaran_id di spp_payments hanya untuk pengelompokan rekap
            $sqlSiswa = "
                SELECT DISTINCT s.id
                FROM siswa s
                WHERE s.deleted_at IS NULL
                AND s.status = 'aktif'
            ";
            $stmt = $this->pdo->prepare($sqlSiswa);
            $stmt->execute([]);
            $siswaList = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            // Insert tagihan untuk setiap siswa yang belum ada
            $sqlInsert = "
                INSERT IGNORE INTO spp_payments
                (siswa_id, tahun_ajaran_id, bulan, tahun, nominal, status, created_at, updated_at)
                VALUES (:siswa_id, :tahun_ajaran_id, :bulan, :tahun, :nominal,
                    'belum', NOW(), NOW())
            ";
            $stmt = $this->pdo->prepare($sqlInsert);
            $jumlahDibuat = 0;
            foreach ($siswaList as $siswa) {
                $stmt->execute([
                    ':siswa_id' => $siswa['id'],
                    ':tahun_ajaran_id' => $tahunAjaranId,
                    ':bulan' => $bulan,
                    ':tahun' => $tahun,
                    ':nominal' => $nominal,
                ]);
                $jumlahDibuat += $stmt->rowCount();
            }

            // Commit transaction
            $this->pdo->commit();
            return $jumlahDibuat;
        } catch (\Exception $e) {
            // Rollback jika terjadi error
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Ambil daftar hasil generate tagihan per bulan + tahun ajaran
     * Untuk tabel riwayat generate di halaman /spp/tagihan
     *
     * @param int $tahunAjaranId Batasi pada tahun ajaran tertentu (0 = semua)
     *
     * @return array
     */
    public function getDaftarGenerate(int $tahunAjaranId = 0): array
    {
        $sql = "
            SELECT sp.tahun_ajaran_id, sp.tahun, sp.bulan,
                   ta.tahun as tahun_ajaran_nama, ta.semester,
                   COUNT(*) as total_tagihan,
                   COALESCE(SUM(sp.nominal), 0) as total_nominal,
                   COALESCE(AVG(sp.nominal), 0) as nominal_per_siswa,
                   SUM(CASE WHEN sp.status IN ('lunas', 'terlambat')
                       THEN 1 ELSE 0 END) as lunas,
                   SUM(CASE WHEN sp.status = 'belum' THEN 1 ELSE 0 END) as belum,
                   SUM(CASE WHEN sp.status = 'belum' THEN sp.nominal ELSE 0 END)
                       as tunggakan,
                   MIN(sp.created_at) as waktu_generate
            FROM spp_payments sp
            LEFT JOIN tahun_ajaran ta ON ta.id = sp.tahun_ajaran_id
            WHERE sp.deleted_at IS NULL
        ";
        $params = [];
        if ($tahunAjaranId > 0) {
            $sql .= ' AND sp.tahun_ajaran_id = :tahun_ajaran_id';
            $params[':tahun_ajaran_id'] = $tahunAjaranId;
        }

        $sql .= '
            GROUP BY sp.tahun_ajaran_id, ta.tahun, ta.semester, sp.tahun, sp.bulan
            ORDER BY sp.tahun DESC, sp.bulan DESC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Catat pembayaran SPP
     */
    public function bayarSpp(int $id, array $data): void
    {
        // Tentukan status berdasarkan tanggal bayar
        $tanggalBayar = $data['tanggal_bayar'];
        $hari = (int) date('d', strtotime($tanggalBayar));
        $status = $hari <= 10 ? 'lunas' : 'terlambat';
        $sql = '
            UPDATE spp_payments
            SET status = :status,
                tanggal_bayar = :tanggal_bayar,
                metode_bayar = :metode_bayar,
                bukti_bayar = :bukti_bayar,
                keterangan = :keterangan,
                updated_at = NOW()
            WHERE id = :id
            AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':status' => $status,
            ':tanggal_bayar' => $tanggalBayar,
            ':metode_bayar' => $data['metode_bayar'],
            ':bukti_bayar' => $data['bukti_bayar'] ?? null,
            ':keterangan' => $data['keterangan'] ?? null,
        ]);
    }

    /**
     * Ambil nominal SPP default dari settings
     */
    public function getNominalDefault(): float
    {
        $sql = "SELECT value FROM settings WHERE key_name = 'nominal_spp' LIMIT 1";
        $stmt = $this->pdo->query($sql);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (float) ($result['value'] ?? 0);
    }

    /**
     * Ambil tahun ajaran yang aktif
     */
    public function getTahunAjaranAktif(): array
    {
        $sql = 'SELECT * FROM tahun_ajaran WHERE is_active = 1 LIMIT 1';
        $stmt = $this->pdo->query($sql);
        $ta = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$ta) {
            $sql = 'SELECT * FROM tahun_ajaran ORDER BY tahun DESC, semester DESC LIMIT 1';
            $stmt = $this->pdo->query($sql);
            $ta = $stmt->fetch(\PDO::FETCH_ASSOC);
        }

        return $ta ?: ['id' => 0, 'tahun' => date('Y'), 'semester' => 1];
    }

    /**
     * Ambil semua tahun ajaran
     */
    public function getAllTahunAjaran(): array
    {
        $sql = 'SELECT * FROM tahun_ajaran ORDER BY tahun DESC, semester DESC';
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Cek dan inisiliasi settings nominal_spp jika belum ada
     */
    public function initNominalSppIfNotExists(): void
    {
        $sql = "
            INSERT IGNORE INTO settings (key_name, label, value, created_at, updated_at)
            VALUES ('nominal_spp', 'Nominal SPP Default', '150000', NOW(), NOW())
        ";
        $this->pdo->query($sql);
    }

    /**
     * Ambil riwayat pembayaran SPP per tahun ajaran
     * Menampilkan: total siswa, total tagihan, total bayar, tunggakan per tahun ajaran
     */
    public function getRiwayatSppByTahunAjaran(): array
    {
        $sql = "
            SELECT 
                ta.id,
                ta.tahun,
                ta.semester,
                ta.is_active,
                COUNT(DISTINCT sp.siswa_id) as total_siswa,
                SUM(CASE WHEN sp.status IN ('lunas', 'terlambat')
                    THEN sp.nominal ELSE 0 END) as total_bayar,
                SUM(sp.nominal) as total_tagihan,
                SUM(CASE WHEN sp.status = 'belum' THEN sp.nominal ELSE 0 END) as tunggakan,
                COUNT(DISTINCT CASE WHEN sp.status IN ('lunas', 'terlambat')
                    THEN sp.siswa_id END) as jumlah_lunas,
                COUNT(DISTINCT CASE WHEN sp.status = 'belum' THEN sp.siswa_id END) as jumlah_belum
            FROM tahun_ajaran ta
            LEFT JOIN spp_payments sp ON ta.id = sp.tahun_ajaran_id AND sp.deleted_at IS NULL
            GROUP BY ta.id, ta.tahun, ta.semester, ta.is_active
            ORDER BY ta.tahun DESC, ta.semester DESC
        ";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil statistik SPP per kelas (jumlah lunas vs tunggakan)
     *
     * @param int $tahunAjaranId
     *
     * @return array [['kelas_nama' => '...', 'lunas' => 20, 'belum' => 5, 'persentase_lunas' =>
     * 80], ...]
     */
    public function getStatistikSppPerKelas(int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                k.nama_kelas,
                COUNT(DISTINCT CASE WHEN sp.status IN ('lunas', 'terlambat')
                    THEN sp.siswa_id END) AS lunas,
                COUNT(DISTINCT CASE WHEN sp.status = 'belum' THEN sp.siswa_id END) AS belum,
                ROUND(COUNT(DISTINCT CASE WHEN sp.status IN ('lunas', 'terlambat')
                    THEN sp.siswa_id END) * 100.0 /
                    NULLIF(COUNT(DISTINCT sp.siswa_id), 0), 2) AS persentase_lunas,
                SUM(CASE WHEN sp.status IN ('lunas', 'terlambat')
                    THEN sp.nominal ELSE 0 END) AS total_terbayar,
                SUM(CASE WHEN sp.status = 'belum' THEN sp.nominal ELSE 0 END) AS total_tunggakan
            FROM kelas k
            LEFT JOIN siswa_kelas sk ON k.id = sk.kelas_id AND sk.tahun_ajaran_id = ?
            LEFT JOIN siswa s ON sk.siswa_id = s.id AND s.deleted_at IS NULL
            LEFT JOIN spp_payments sp ON s.id = sp.siswa_id 
                AND sp.tahun_ajaran_id = ? 
                AND sp.deleted_at IS NULL
            WHERE k.deleted_at IS NULL
            GROUP BY k.id, k.nama_kelas
            ORDER BY k.nama_kelas ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tahunAjaranId, $tahunAjaranId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil jumlah siswa dengan tunggakan SPP
     *
     * @param int $tahunAjaranId
     *
     * @return int
     */
    public function countSiswaWithArrears(int $tahunAjaranId): int
    {
        $sql = "
            SELECT COUNT(DISTINCT siswa_id) as total
            FROM spp_payments
            WHERE tahun_ajaran_id = :tahun_ajaran_id
            AND status = 'belum'
            AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Ambil total tunggakan SPP
     *
     * @param int $tahunAjaranId
     *
     * @return float
     */
    public function getTotalArrears(int $tahunAjaranId): float
    {
        $sql = "
            SELECT COALESCE(SUM(nominal), 0) as total
            FROM spp_payments
            WHERE tahun_ajaran_id = :tahun_ajaran_id
            AND status = 'belum'
            AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (float) ($result['total'] ?? 0);
    }

    /**
     * Ambil siswa dengan tunggakan SPP tertinggi
     *
     * @param int $tahunAjaranId
     * @param int $limit
     *
     * @return array
     */
    public function getSiswaWithHighestArrears(int $tahunAjaranId, int $limit = 10): array
    {
        $sql = "
            SELECT 
                s.id,
                u.nama_lengkap,
                s.nisn,
                k.nama_kelas,
                SUM(CASE WHEN sp.status = 'belum' THEN sp.nominal ELSE 0 END) AS total_tunggakan,
                COUNT(CASE WHEN sp.status = 'belum' THEN 1 END) AS bulan_belum
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id = ?
            JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN spp_payments sp ON s.id = sp.siswa_id 
                AND sp.tahun_ajaran_id = ? 
                AND sp.deleted_at IS NULL
            WHERE s.deleted_at IS NULL
            AND s.status = 'aktif'
            GROUP BY s.id, u.nama_lengkap, s.nisn, k.nama_kelas
            HAVING total_tunggakan > 0
            ORDER BY total_tunggakan DESC
            LIMIT ?
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tahunAjaranId, $tahunAjaranId, $limit]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil detail pembayaran SPP untuk kwitansi
     *
     * @param int $paymentId
     *
     * @return array|null
     */
    public function getPaymentDetail(int $paymentId): ?array
    {
        $sql = '
            SELECT 
                sp.id,
                sp.siswa_id,
                sp.bulan,
                sp.tahun,
                sp.nominal,
                sp.tanggal_bayar,
                sp.status,
                sp.metode_bayar,
                u.nama_lengkap,
                s.nisn,
                k.nama_kelas
            FROM spp_payments sp
            JOIN siswa s ON sp.siswa_id = s.id
            JOIN users u ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id
            JOIN kelas k ON sk.kelas_id = k.id
            WHERE sp.id = :id
            AND sp.deleted_at IS NULL
            AND s.deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $paymentId]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Cari pembayaran berdasarkan order ID dari payment gateway
     *
     * @param string $orderId
     *
     * @return array|null
     */
    public function findByOrderId(string $orderId): ?array
    {
        $sql = '
            SELECT sp.* FROM spp_payments sp
            WHERE sp.order_id = :order_id
            AND sp.deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':order_id' => $orderId]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Update status pembayaran SPP
     *
     * @param int $id
     * @param string $status (lunas|belum|gagal|pending)
     * @param array $data Additional fields to update
     *
     * @return bool
     */
    public function updatePaymentStatus(int $id, string $status, array $data = []): bool
    {
        $updates = ['status = :status', 'updated_at = NOW()'];
        $bindings = [':id' => $id, ':status' => $status];
        if (isset($data['tanggal_bayar'])) {
            $updates[] = 'tanggal_bayar = :tanggal_bayar';
            $bindings[':tanggal_bayar'] = $data['tanggal_bayar'];
        }

        if (isset($data['metode_bayar'])) {
            $updates[] = 'metode_bayar = :metode_bayar';
            $bindings[':metode_bayar'] = $data['metode_bayar'];
        }

        if (isset($data['order_id'])) {
            $updates[] = 'order_id = :order_id';
            $bindings[':order_id'] = $data['order_id'];
        }

        $sql = 'UPDATE spp_payments SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($bindings);
    }

    /**
     * Store payment order tracking info
     *
     * @param array $data
     *
     * @return bool
     */
    public function storePaymentOrder(array $data): bool
    {
        // Update spp_payments dengan order_id dan snap_token
        $sql = '
            UPDATE spp_payments
            SET order_id = :order_id,
                snap_token = :snap_token,
                updated_at = NOW()
            WHERE id = :payment_id
        ';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':payment_id' => $data['payment_id'],
            ':order_id' => $data['order_id'],
            ':snap_token' => $data['snap_token'],
        ]);
    }
}
