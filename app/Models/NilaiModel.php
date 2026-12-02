<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * NilaiModel — Kelola Nilai Siswa (UH, UTS, UAS, Tugas, Praktik)
 * ═══════════════════════════════════════════════════════════════════════════
 * Nilai siswa per mapel per tahun ajaran
 * TIDAK pakai soft delete - nilai bersifat permanen
 * ═══════════════════════════════════════════════════════════════════════════
 */
class NilaiModel extends Model
{
    protected string $table = 'nilai_siswa';
    protected bool $softDelete = false; // Nilai tidak soft delete

    /**
     * Ambil semua nilai siswa di kelas untuk mapel tertentu
     * Include LEFT JOIN ke nilai_siswa untuk semua jenis nilai
     *
     * @param int $kelasId
     * @param int $mapelId
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getNilaiSiswaByKelasMapel(int $kelasId, int $mapelId, int $tahunAjaranId): array
    {
        // Try primary: siswa terdaftar di siswa_kelas untuk tahun ajaran ini
        $sql1 = "
            SELECT 
                s.id AS siswa_id,
                u.nama_lengkap,
                s.nisn,
                s.nis,
                s.foto,
                ns.id AS nilai_id,
                ns.jenis_nilai,
                ns.nilai,
                ns.keterangan
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN nilai_siswa ns ON ns.siswa_id = s.id
                AND ns.mapel_id = :mapel_id
                AND ns.tahun_ajaran_id = :tahun_ajaran_ns
            WHERE sk.kelas_id = :kelas_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_sk
            AND s.deleted_at IS NULL
            AND s.status = 'aktif'
            ORDER BY u.nama_lengkap ASC
        ";

        $stmt = $this->pdo->prepare($sql1);
        $stmt->execute([
            ':kelas_id'        => $kelasId,
            ':mapel_id'        => $mapelId,
            ':tahun_ajaran_ns' => $tahunAjaranId,
            ':tahun_ajaran_sk' => $tahunAjaranId
        ]);

        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Fallback: jika kosong, ambil dari siswa yang pernah di kelas ini (tahun ajaran manapun)
        // tetapi masih aktif
        if (empty($rows)) {
            $sql2 = "
                SELECT DISTINCT
                    s.id AS siswa_id,
                    u.nama_lengkap,
                    s.nisn,
                    s.nis,
                    s.foto,
                    ns.id AS nilai_id,
                    ns.jenis_nilai,
                    ns.nilai,
                    ns.keterangan
                FROM siswa s
                JOIN users u ON s.user_id = u.id
                JOIN siswa_kelas sk ON s.id = sk.siswa_id
                LEFT JOIN nilai_siswa ns ON ns.siswa_id = s.id
                    AND ns.mapel_id = :mapel_id
                    AND ns.tahun_ajaran_id = :tahun_ajaran_ns
                WHERE sk.kelas_id = :kelas_id
                AND s.deleted_at IS NULL
                AND s.status = 'aktif'
                ORDER BY u.nama_lengkap ASC
            ";

            $stmt = $this->pdo->prepare($sql2);
            $stmt->execute([
                ':kelas_id'        => $kelasId,
                ':mapel_id'        => $mapelId,
                ':tahun_ajaran_ns' => $tahunAjaranId,
            ]);

            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        // Reorganize data: group by siswa, lalu nest nilai per jenis
        $siswaMap = [];
        foreach ($rows as $row) {
            $siswaId = $row['siswa_id'];

            if (!isset($siswaMap[$siswaId])) {
                $siswaMap[$siswaId] = [
                    'siswa_id'     => $siswaId,
                    'nama_lengkap' => $row['nama_lengkap'],
                    'nisn'         => $row['nisn'],
                    'nis'          => $row['nis'],
                    'foto'         => $row['foto'],
                    'kkm'          => (float)($row['kkm'] ?? 0), // Simpan KKM dari SQL
                    'nilai'        => [] // Array of jenis_nilai => nilai
                ];
            }

            if ($row['jenis_nilai']) {
                $siswaMap[$siswaId]['nilai'][$row['jenis_nilai']] = [
                    'nilai_id'   => $row['nilai_id'],
                    'nilai'      => $row['nilai'],
                    'keterangan' => $row['keterangan']
                ];
            }
        }

        // Enrich each student with calculated nilai_akhir (average of all components)
        foreach ($siswaMap as &$siswa) {
            $nilaiArray = [];
            foreach ($siswa['nilai'] as $jenis => $data) {
                if ($data['nilai'] && $data['nilai'] > 0) {
                    $nilaiArray[] = (float)$data['nilai'];
                }
            }
            $siswa['nilai_akhir'] = !empty($nilaiArray)
                ? round(array_sum($nilaiArray) / count($nilaiArray), 2)
                : 0;
        }
        unset($siswa);

        return array_values($siswaMap);
    }

    /**
     * Hitung nilai akhir berbobot per siswa di kelas untuk mapel tertentu
     *
     * @param int $kelasId
     * @param int $mapelId
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getNilaiAkhirByKelas(int $kelasId, int $mapelId, int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                s.id AS siswa_id,
                u.nama_lengkap,
                s.nisn,
                SUM(ns.nilai * (bn.bobot / 100)) AS nilai_akhir,
                k.nilai_kkm AS kkm
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id
            LEFT JOIN nilai_siswa ns ON ns.siswa_id = s.id
                AND ns.mapel_id = :mapel_id
                AND ns.tahun_ajaran_id = :tahun_ajaran_id
            LEFT JOIN bobot_nilai bn ON bn.jenis_nilai = ns.jenis_nilai
                AND bn.tahun_ajaran_id = :tahun_ajaran_id
            LEFT JOIN kkm k ON k.mapel_id = :mapel_id
                AND k.tahun_ajaran_id = :tahun_ajaran_id
            WHERE sk.kelas_id = :kelas_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND s.deleted_at IS NULL
            AND s.status = 'aktif'
            GROUP BY s.id, u.nama_lengkap, s.nisn, k.nilai_kkm
            ORDER BY nilai_akhir DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':kelas_id'        => $kelasId,
            ':mapel_id'        => $mapelId,
            ':tahun_ajaran_id' => $tahunAjaranId
        ]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil rekap nilai SEMUA mapel untuk semua siswa di kelas
     * Return: nama_siswa, [mapel1], [mapel2], ..., rata_rata, peringkat_kelas
     *
     * @param int $kelasId
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getRekapNilaiKelas(int $kelasId, int $tahunAjaranId): array
    {
        // Ambil semua siswa di kelas
        $sqlSiswa = "
            SELECT 
                s.id AS siswa_id,
                u.nama_lengkap,
                s.nis,
                s.nisn
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id
            WHERE sk.kelas_id = :kelas_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND s.deleted_at IS NULL
            AND s.status = 'aktif'
            ORDER BY u.nama_lengkap ASC
        ";

        $stmt = $this->pdo->prepare($sqlSiswa);
        $stmt->execute([':kelas_id' => $kelasId, ':tahun_ajaran_id' => $tahunAjaranId]);
        $siswaList = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Ambil semua mapel aktif untuk tahun ajaran ini
        $sqlMapel = "
            SELECT DISTINCT 
                m.id AS mapel_id,
                m.kode,
                m.nama AS nama_mapel
            FROM mapel m
            JOIN jadwal_pelajaran jp ON m.id = jp.mapel_id
            WHERE jp.kelas_id = :kelas_id
            AND jp.tahun_ajaran_id = :tahun_ajaran_id
            AND m.deleted_at IS NULL
            AND m.is_active = 1
            AND jp.deleted_at IS NULL
            ORDER BY m.nama ASC
        ";

        $stmt = $this->pdo->prepare($sqlMapel);
        $stmt->execute([':kelas_id' => $kelasId, ':tahun_ajaran_id' => $tahunAjaranId]);
        $mapelList = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        // Untuk setiap siswa, hitung nilai akhir per mapel
        $rekap = [];
        foreach ($siswaList as $siswa) {
            $siswaData = [
                'siswa_id'     => $siswa['siswa_id'],
                'nama_lengkap' => $siswa['nama_lengkap'],
                'nis'          => $siswa['nis'] ?? null,
                'nisn'         => $siswa['nisn'],
                'mapel'        => [],
                'total_nilai'  => 0,
                'jumlah_mapel' => 0,
                'rata_rata'    => 0
            ];

            foreach ($mapelList as $mapel) {
                $nilaiAkhir = $this->getNilaiAkhirSiswaMapel(
                    $siswa['siswa_id'],
                    $mapel['mapel_id'],
                    $tahunAjaranId
                );

                $siswaData['mapel'][$mapel['kode']] = $nilaiAkhir;

                if ($nilaiAkhir > 0) {
                    $siswaData['total_nilai'] += $nilaiAkhir;
                    $siswaData['jumlah_mapel']++;
                }
            }

            if ($siswaData['jumlah_mapel'] > 0) {
                $siswaData['rata_rata'] = $siswaData['total_nilai'] / $siswaData['jumlah_mapel'];
            }

            $rekap[] = $siswaData;
        }

        // Sort by rata-rata DESC untuk peringkat
        usort($rekap, function ($a, $b) {
            return $b['rata_rata'] <=> $a['rata_rata'];
        });

        // Assign peringkat
        $peringkat = 1;
        foreach ($rekap as &$data) {
            $data['peringkat'] = $peringkat++;
        }

        return [
            'siswa' => $rekap,
            'mapel' => $mapelList
        ];
    }

    /**
     * Helper: Hitung nilai akhir untuk 1 siswa 1 mapel
     *
     * @param int $siswaId
     * @param int $mapelId
     * @param int $tahunAjaranId
     *
     * @return float
     */
    private function getNilaiAkhirSiswaMapel(int $siswaId, int $mapelId, int $tahunAjaranId): float
    {
        $sql = "
            SELECT SUM(ns.nilai * (bn.bobot / 100)) AS nilai_akhir
            FROM nilai_siswa ns
            JOIN bobot_nilai bn ON bn.jenis_nilai = ns.jenis_nilai
                AND bn.tahun_ajaran_id = ns.tahun_ajaran_id
            WHERE ns.siswa_id = :siswa_id
            AND ns.mapel_id = :mapel_id
            AND ns.tahun_ajaran_id = :tahun_ajaran_id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':siswa_id'        => $siswaId,
            ':mapel_id'        => $mapelId,
            ':tahun_ajaran_id' => $tahunAjaranId
        ]);

        $result = $stmt->fetch(\PDO::FETCH_ASSOC);
        return (float) ($result['nilai_akhir'] ?? 0);
    }

    /**
     * Ambil peringkat siswa di kelas
     *
     * @param int $kelasId
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getPeringkatKelas(int $kelasId, int $tahunAjaranId): array
    {
        $rekap = $this->getRekapNilaiKelas($kelasId, $tahunAjaranId);
        return $rekap['siswa'];
    }

    /**
     * Ambil peringkat siswa setingkat (semua kelas dengan tingkat sama)
     *
     * @param int $tingkat
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getPeringkatSetingkat(int $tingkat, int $tahunAjaranId): array
    {
        // Ambil semua kelas dengan tingkat yang sama
        $sqlKelas = "
            SELECT id 
            FROM kelas 
            WHERE tingkat = :tingkat
            AND deleted_at IS NULL
        ";

        $stmt = $this->pdo->prepare($sqlKelas);
        $stmt->execute([':tingkat' => $tingkat]);
        $kelasList = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        if (empty($kelasList)) {
            return [];
        }

        // Gabungkan semua siswa dari kelas-kelas tersebut
        $allSiswa = [];

        foreach ($kelasList as $kelasId) {
            $rekap = $this->getRekapNilaiKelas($kelasId, $tahunAjaranId);
            $allSiswa = array_merge($allSiswa, $rekap['siswa']);
        }

        // Sort ulang by rata-rata DESC
        usort($allSiswa, function ($a, $b) {
            return $b['rata_rata'] <=> $a['rata_rata'];
        });

        // Assign peringkat ulang
        $peringkat = 1;
        foreach ($allSiswa as &$data) {
            $data['peringkat_setingkat'] = $peringkat++;
        }

        return $allSiswa;
    }

    /**
     * Ambil peringkat siswa — di kelas sendiri dan di seluruh kelas setingkat (paralel)
     *
     * @param int $siswaId
     * @param int $tahunAjaranId
     *
     * @return array|null null jika siswa tidak memiliki kelas
     */
    public function getPeringkatSiswaById(int $siswaId, int $tahunAjaranId): ?array
    {
        // Ambil kelas_id, tingkat, dan nama_kelas siswa
        $stmt = $this->pdo->prepare("
            SELECT sk.kelas_id, k.tingkat, k.nama_kelas
            FROM siswa_kelas sk
            JOIN kelas k ON sk.kelas_id = k.id
            WHERE sk.siswa_id = :siswa_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND k.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':siswa_id' => $siswaId, ':tahun_ajaran_id' => $tahunAjaranId]);
        $kelas = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$kelas) {
            return null;
        }

        $kelasId = (int) $kelas['kelas_id'];
        $tingkat = $kelas['tingkat']; // string: '10', '11', '12'

        // --- Peringkat di kelas sendiri ---
        $rekapKelas = $this->getRekapNilaiKelas($kelasId, $tahunAjaranId);
        $listKelas  = $rekapKelas['siswa'];
        $totalKelas = count($listKelas);

        $peringkatKelas = null;
        $rataRata = 0.0;
        foreach ($listKelas as $s) {
            if ((int) $s['siswa_id'] === $siswaId) {
                $peringkatKelas = (int) $s['peringkat'];
                $rataRata       = (float) $s['rata_rata'];
                break;
            }
        }

        // --- Peringkat setingkat (kelas paralel) ---
        $listParalel  = $this->getPeringkatSetingkat((int) $tingkat, $tahunAjaranId);
        $totalParalel = count($listParalel);

        $peringkatParalel = null;
        foreach ($listParalel as $s) {
            if ((int) $s['siswa_id'] === $siswaId) {
                $peringkatParalel = (int) $s['peringkat_setingkat'];
                break;
            }
        }

        return [
            'peringkat_kelas'   => $peringkatKelas,
            'total_kelas'       => $totalKelas,
            'peringkat_paralel' => $peringkatParalel,
            'total_paralel'     => $totalParalel,
            'rata_rata'         => $rataRata,
            'nama_kelas'        => $kelas['nama_kelas'],
            'tingkat'           => $tingkat,
        ];
    }

    /**
     * Ambil semua nilai untuk 1 siswa
     *
     * @param int $siswaId
     * @param int $tahunAjaranId
     *
     * @return array
     */
    public function getNilaiBySiswa(int $siswaId, int $tahunAjaranId): array
    {
        // Ambil kelas siswa
        $sqlKelas = "
            SELECT kelas_id, tingkat
            FROM siswa_kelas sk
            JOIN kelas k ON sk.kelas_id = k.id
            WHERE sk.siswa_id = :siswa_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND k.deleted_at IS NULL
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sqlKelas);
        $stmt->execute([':siswa_id' => $siswaId, ':tahun_ajaran_id' => $tahunAjaranId]);
        $kelasInfo = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$kelasInfo) {
            return [];
        }

        // Ambil semua mapel yang diajarkan di kelas ini
        $sqlMapel = "
            SELECT DISTINCT 
                m.id AS mapel_id,
                m.kode,
                m.nama AS nama_mapel
            FROM mapel m
            JOIN jadwal_pelajaran jp ON m.id = jp.mapel_id
            WHERE jp.kelas_id = :kelas_id
            AND jp.tahun_ajaran_id = :tahun_ajaran_id
            AND m.deleted_at IS NULL
            AND m.is_active = 1
            AND jp.deleted_at IS NULL
            ORDER BY m.nama ASC
        ";

        $stmt = $this->pdo->prepare($sqlMapel);
        $stmt->execute([
            ':kelas_id'        => $kelasInfo['kelas_id'],
            ':tahun_ajaran_id' => $tahunAjaranId
        ]);
        $mapelList = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $nilai = [];
        foreach ($mapelList as $mapel) {
            // Ambil nilai detail per jenis
            $sqlNilai = "
                SELECT jenis_nilai, nilai, keterangan
                FROM nilai_siswa
                WHERE siswa_id = :siswa_id
                AND mapel_id = :mapel_id
                AND tahun_ajaran_id = :tahun_ajaran_id
            ";

            $stmt = $this->pdo->prepare($sqlNilai);
            $stmt->execute([
                ':siswa_id'        => $siswaId,
                ':mapel_id'        => $mapel['mapel_id'],
                ':tahun_ajaran_id' => $tahunAjaranId
            ]);
            $nilaiDetail = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            // Hitung nilai akhir
            $nilaiAkhir = $this->getNilaiAkhirSiswaMapel(
                $siswaId,
                $mapel['mapel_id'],
                $tahunAjaranId,
            );

            // Ambil KKM
            $kkmModel = new KkmModel();
            $kkm = $kkmModel->getKkmMapel($mapel['mapel_id'], $tahunAjaranId);

            $nilai[] = [
                'mapel_id'    => $mapel['mapel_id'],
                'kode_mapel'  => $mapel['kode'],
                'nama_mapel'  => $mapel['nama_mapel'],
                'detail'      => $nilaiDetail,
                'nilai_akhir' => $nilaiAkhir,
                'kkm'         => $kkm,
                'lulus'       => $nilaiAkhir >= $kkm,
                'grade'       => $this->getNilaiGrade($nilaiAkhir),
                'predikat'    => $this->getPredikat($this->getNilaiGrade($nilaiAkhir)),
                'grade_class' => $this->getGradeClass($this->getNilaiGrade($nilaiAkhir))
            ];
        }

        return $nilai;
    }

    /**
     * Simpan nilai batch untuk kelas-mapel tertentu
     *
     * @param array $nilaiList [['siswa_id'=>1,'jenis_nilai'=>'UH','nilai'=>85],...]
     * @param int $mapelId
     * @param int $tahunAjaranId
     * @param int $inputBy User ID yang input
     *
     * @return bool
     */
    public function simpanNilaiBatch(
        array $nilaiList,
        int $mapelId,
        int $tahunAjaranId,
        int $inputBy,
    ): bool
    {
        try {
            $this->pdo->beginTransaction();

            $sql = "
                INSERT INTO {$this->table} 
                (siswa_id, mapel_id, tahun_ajaran_id, jenis_nilai, nilai,
                    keterangan, created_at, updated_at)
                VALUES (:siswa_id, :mapel_id, :tahun_ajaran_id, :jenis_nilai,
                    :nilai, :keterangan, NOW(), NOW())
                ON DUPLICATE KEY UPDATE 
                    nilai = VALUES(nilai),
                    keterangan = VALUES(keterangan),
                    updated_at = NOW()
            ";

            $stmt = $this->pdo->prepare($sql);

            foreach ($nilaiList as $item) {
                // Validasi
                if (!isset($item['siswa_id'], $item['jenis_nilai'], $item['nilai'])) {
                    continue;
                }

                $nilai = (float) $item['nilai'];

                // Skip jika nilai kosong/null (tidak input)
                if ($nilai < 0) {
                    continue;
                }

                // Validasi range
                if ($nilai > 100) {
                    throw new \Exception("Nilai tidak boleh lebih dari 100");
                }

                $stmt->execute([
                    ':siswa_id'        => (int) $item['siswa_id'],
                    ':mapel_id'        => $mapelId,
                    ':tahun_ajaran_id' => $tahunAjaranId,
                    ':jenis_nilai'     => $item['jenis_nilai'],
                    ':nilai'           => $nilai,
                    ':keterangan'      => $item['keterangan'] ?? null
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
     * Ambil tahun ajaran aktif dengan fallback
     *
     * @return array|false
     */
    public function getTahunAjaranAktif()
    {
        $stmt = $this->pdo->query("SELECT * FROM tahun_ajaran WHERE is_active = 1 LIMIT 1");
        $ta = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$ta) {
            // Fallback: ambil tahun ajaran terakhir
            $stmt = $this->pdo->query("SELECT * FROM tahun_ajaran ORDER BY id DESC LIMIT 1");
            $ta = $stmt->fetch(\PDO::FETCH_ASSOC);
        }

        return $ta ?: ['id' => 0, 'tahun' => date('Y'), 'semester' => 1];
    }

    /**
     * Ambil semua tahun ajaran
     *
     * @return array
     */
    public function getTahunAjaranList(): array
    {
        $stmt = $this->pdo->query('SELECT id, tahun, semester, is_active FROM tahun_ajaran ' .
            . 'ORDER BY tahun DESC, semester DESC');
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil siswa_id dari user_id berdasarkan role
     *
     * @param int $userId
     * @param string $userRole
     *
     * @return int
     */
    public function getSiswaIdFromUser(int $userId, string $userRole): int
    {
        if ($userRole === 'siswa') {
            $stmt = $this->pdo->prepare("SELECT id FROM siswa WHERE user_id = :user_id LIMIT 1");
            $stmt->execute([':user_id' => $userId]);
            $siswa = $stmt->fetch(\PDO::FETCH_ASSOC);
            return (int) ($siswa['id'] ?? 0);
        } else {
            // Ortu: ambil siswa_id anak (simplified - asumsi 1 anak)
            $stmt = $this->pdo->prepare("
                SELECT s.id 
                FROM siswa s
                JOIN users u ON s.user_id = u.id
                WHERE u.id = :user_id OR u.email LIKE CONCAT('%', :user_id, '%')
                LIMIT 1
            ");
            $stmt->execute([':user_id' => $userId]);
            $siswa = $stmt->fetch(\PDO::FETCH_ASSOC);
            return (int) ($siswa['id'] ?? 0);
        }
    }

    /**
     * Ambil info kelas siswa berdasarkan siswa_id dan tahun ajaran
     *
     * @param int $siswaId
     * @param int $tahunAjaranId
     *
     * @return array|false
     */
    public function getKelasInfoBySiswa(int $siswaId, int $tahunAjaranId)
    {
        $stmt = $this->pdo->prepare("
            SELECT k.nama_kelas, k.tingkat
            FROM siswa_kelas sk
            JOIN kelas k ON sk.kelas_id = k.id
            WHERE sk.siswa_id = :siswa_id
            AND sk.tahun_ajaran_id = :tahun_ajaran_id
            AND k.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':siswa_id' => $siswaId, ':tahun_ajaran_id' => $tahunAjaranId]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Konversi nilai numerik menjadi grade letter (A, B, C, D, E)
     * Skala:
     * - A: 85 - 100
     * - B: 75 - 84
     * - C: 65 - 74
     * - D: 55 - 64
     * - E: < 55
     *
     * @param float $nilai Nilai numerik
     *
     * @return string Grade letter
     */
    public function getNilaiGrade(float $nilai): string
    {
        if ($nilai >= 85) {
            return 'A';
        } elseif ($nilai >= 75) {
            return 'B';
        } elseif ($nilai >= 65) {
            return 'C';
        } elseif ($nilai >= 55) {
            return 'D';
        } else {
            return 'E';
        }
    }

    /**
     * Get deskripsi predikat dari grade letter
     *
     * @param string $grade Grade letter (A, B, C, D, E)
     *
     * @return string Predikat deskripsi
     */
    public function getPredikat(string $grade): string
    {
        $predikat = [
            'A' => 'Sangat Baik',
            'B' => 'Baik',
            'C' => 'Cukup',
            'D' => 'Kurang',
            'E' => 'Sangat Kurang'
        ];
        return $predikat[$grade] ?? 'Tidak Ada';
    }

    /**
     * Get CSS class untuk styling grade badge
     *
     * @param string $grade Grade letter
     *
     * @return string CSS class name
     */
    public function getGradeClass(string $grade): string
    {
        $class = [
            'A' => 'badge-success',    // Hijau
            'B' => 'badge-info',       // Biru
            'C' => 'badge-warning',    // Kuning
            'D' => 'badge-orange',     // Orange
            'E' => 'badge-danger'      // Merah
        ];
        return $class[$grade] ?? 'badge-secondary';
    }
    /**
     * Get detail siswa untuk raport PDF
     *
     * @param int $siswaId
     *
     * @return array|null
     */
    public function getSiswaDetail(int $siswaId, int $tahunAjaranId = 0): ?array
    {
        $sql = "
            SELECT 
                s.id,
                s.user_id,
                s.nisn,
                s.nis,
                s.jenis_kelamin,
                s.tempat_lahir,
                s.tanggal_lahir,
                s.foto,
                s.no_hp,
                u.nama_lengkap,
                u.email,
                COALESCE(gu.nama_lengkap, 'N/A') AS wali_kelas_nama,
                COALESCE(gu2.email, '-') AS wali_kelas_email
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id = ?
            LEFT JOIN wali_kelas wk ON sk.kelas_id = wk.kelas_id AND
                wk.tahun_ajaran_id = ? AND wk.deleted_at IS NULL
            LEFT JOIN guru g ON wk.guru_id = g.id AND g.deleted_at IS NULL
            LEFT JOIN users gu ON g.user_id = gu.id
            LEFT JOIN users gu2 ON g.user_id = gu2.id
            WHERE s.id = ?
            AND s.deleted_at IS NULL
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tahunAjaranId, $tahunAjaranId, $siswaId]);
        return $stmt->fetch(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil rata-rata nilai per kelas (untuk chart)
     *
     * @param int $tahunAjaranId
     *
     * @return array [['kelas_nama' => '...', 'rata_rata' => 75.5], ...]
     */
    public function getRataRataNilaiPerKelas(int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                k.nama_kelas,
                ROUND(AVG(ns.nilai), 2) AS rata_rata,
                COUNT(DISTINCT s.id) AS total_siswa
            FROM kelas k
            LEFT JOIN siswa_kelas sk ON k.id = sk.kelas_id AND sk.tahun_ajaran_id = ?
            LEFT JOIN siswa s ON sk.siswa_id = s.id AND s.deleted_at IS NULL AND s.status = 'aktif'
            LEFT JOIN nilai_siswa ns ON s.id = ns.siswa_id AND ns.tahun_ajaran_id = ?
            WHERE k.deleted_at IS NULL
            GROUP BY k.id, k.nama_kelas
            ORDER BY k.nama_kelas ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tahunAjaranId, $tahunAjaranId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil distribusi grade per kelas
     *
     * @param int $tahunAjaranId
     *
     * @return array [['kelas_nama' => '...', 'A' => 5, 'B' => 8, ...], ...]
     */
    public function getDistribusiGradePerKelas(int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                k.nama_kelas,
                SUM(CASE WHEN ns.nilai >= 85 THEN 1 ELSE 0 END) AS grade_a,
                SUM(CASE WHEN ns.nilai >= 75 AND ns.nilai < 85 THEN 1 ELSE 0 END) AS grade_b,
                SUM(CASE WHEN ns.nilai >= 65 AND ns.nilai < 75 THEN 1 ELSE 0 END) AS grade_c,
                SUM(CASE WHEN ns.nilai >= 55 AND ns.nilai < 65 THEN 1 ELSE 0 END) AS grade_d,
                SUM(CASE WHEN ns.nilai < 55 THEN 1 ELSE 0 END) AS grade_e,
                COUNT(DISTINCT ns.id) AS total_nilai
            FROM kelas k
            LEFT JOIN siswa_kelas sk ON k.id = sk.kelas_id AND sk.tahun_ajaran_id = ?
            LEFT JOIN siswa s ON sk.siswa_id = s.id AND s.deleted_at IS NULL AND s.status = 'aktif'
            LEFT JOIN nilai_siswa ns ON s.id = ns.siswa_id AND ns.tahun_ajaran_id =
                ? AND ns.nilai > 0
            WHERE k.deleted_at IS NULL
            GROUP BY k.id, k.nama_kelas
            ORDER BY k.nama_kelas ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tahunAjaranId, $tahunAjaranId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil top performers (siswa dengan rata-rata nilai tertinggi)
     *
     * @param int $tahunAjaranId
     * @param int $limit
     *
     * @return array
     */
    public function getTopPerformers(int $tahunAjaranId, int $limit = 5): array
    {
        $sql = "
            SELECT 
                s.id,
                u.nama_lengkap,
                s.nisn,
                ROUND(AVG(ns.nilai), 2) AS rata_rata,
                k.nama_kelas
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id = ?
            JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN nilai_siswa ns ON s.id = ns.siswa_id AND ns.tahun_ajaran_id =
                ? AND ns.nilai > 0
            WHERE s.deleted_at IS NULL
            AND s.status = 'aktif'
            GROUP BY s.id, u.nama_lengkap, s.nisn, k.nama_kelas
            HAVING rata_rata > 0
            ORDER BY rata_rata DESC
            LIMIT ?
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tahunAjaranId, $tahunAjaranId, $limit]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil bottom performers (siswa dengan rata-rata nilai terendah)
     *
     * @param int $tahunAjaranId
     * @param int $limit
     *
     * @return array
     */
    public function getBottomPerformers(int $tahunAjaranId, int $limit = 5): array
    {
        $sql = "
            SELECT 
                s.id,
                u.nama_lengkap,
                s.nisn,
                ROUND(AVG(ns.nilai), 2) AS rata_rata,
                k.nama_kelas
            FROM siswa s
            JOIN users u ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id AND sk.tahun_ajaran_id = ?
            JOIN kelas k ON sk.kelas_id = k.id
            LEFT JOIN nilai_siswa ns ON s.id = ns.siswa_id AND ns.tahun_ajaran_id =
                ? AND ns.nilai > 0
            WHERE s.deleted_at IS NULL
            AND s.status = 'aktif'
            GROUP BY s.id, u.nama_lengkap, s.nisn, k.nama_kelas
            HAVING rata_rata > 0
            ORDER BY rata_rata ASC
            LIMIT ?
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$tahunAjaranId, $tahunAjaranId, $limit]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil statistik ketuntasan KKM per kelas
     *
     * @param int $tahunAjaranId
     *
     * @return array [['kelas_nama' => '...', 'lulus' => 25, 'tidak_lulus' => 5, 'persentase_lulus'
     * => 83.33], ...]
     */
    public function getStatistikKetuntasanPerKelas(int $tahunAjaranId): array
    {
        $sql = "
            SELECT 
                k.nama_kelas,
                SUM(CASE WHEN (ns.nilai >= k.kkm AND k.kkm > 0) OR (ns.nilai >=
                    75 AND k.kkm IS NULL) THEN 1 ELSE 0 END) AS lulus,
                SUM(CASE WHEN (ns.nilai < k.kkm AND k.kkm > 0) OR (ns.nilai <
                    75 AND k.kkm IS NULL) THEN 1 ELSE 0 END) AS tidak_lulus,
                ROUND(SUM(CASE WHEN (ns.nilai >= k.kkm AND k.kkm > 0) OR
                    (ns.nilai >= 75 AND k.kkm IS NULL) THEN 1 ELSE 0 END) * 100.0 / 
                    NULLIF(COUNT(DISTINCT ns.id), 0), 2) AS persentase_lulus
            FROM kelas k
            LEFT JOIN siswa_kelas sk ON k.id = sk.kelas_id AND sk.tahun_ajaran_id = :tahun_ajaran_id
            LEFT JOIN siswa s ON sk.siswa_id = s.id AND s.deleted_at IS NULL AND s.status = 'aktif'
            LEFT JOIN nilai_siswa ns ON s.id = ns.siswa_id AND ns.tahun_ajaran_id =
                :tahun_ajaran_id AND ns.nilai > 0
            WHERE k.deleted_at IS NULL
            AND k.tahun_ajaran_id = :tahun_ajaran_id
            GROUP BY k.id, k.nama_kelas
            ORDER BY k.nama_kelas ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_ajaran_id' => $tahunAjaranId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil siswa di kelas wali kelas yang ada nilai kosong (mapel/jenis apapun)
     * Digunakan di dashboard guru — kartu peringatan wali kelas
     * Logika: setiap (siswa × mapel) seharusnya punya 5 jenis nilai.
     * Siswa yang total terisi < (jumlah_mapel × 5) dianggap belum lengkap.
     *
     * @param int $kelasId       ID kelas yang diwalii
     * @param int $tahunAjaranId ID tahun ajaran aktif
     * @param int $limit         Maks baris dikembalikan (default 25)
     *
     * @return array             ['siswa_id', 'nama_lengkap', 'nis', 'nisn', 'total_mapel',
     * 'total_expected', 'total_terisi', 'jumlah_kosong']
     */
    public function getSiswaKelasNilaiKosong(
        int $kelasId,
        int $tahunAjaranId,
        int $limit = 25,
    ): array
    {
        $sql = "
            SELECT
                s.id                                                                   AS siswa_id,
                u.nama_lengkap,
                s.nis,
                s.nisn,
                COUNT(DISTINCT jp.mapel_id)
                           AS total_mapel,
                (COUNT(DISTINCT jp.mapel_id) * 5)
                           AS total_expected,
                                COUNT(
                    DISTINCT CONCAT(ns.mapel_id,
                    '|',
                    ns.jenis_nilai),
                )               AS total_terisi,
                ((COUNT(DISTINCT jp.mapel_id) * 5)
                                        - COUNT(
                        DISTINCT CONCAT(ns.mapel_id,
                        '|',
                        ns.jenis_nilai),
                    ))        AS jumlah_kosong
            FROM siswa s
            JOIN users u  ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id
                AND sk.kelas_id        = :kelas_id
                AND sk.tahun_ajaran_id = :tahun_ajaran_sk
            JOIN (
                SELECT DISTINCT mapel_id
                FROM jadwal_pelajaran
                WHERE kelas_id        = :kelas_id2
                  AND tahun_ajaran_id = :tahun_ajaran_jp
                  AND deleted_at IS NULL
            ) AS jp ON 1 = 1
            LEFT JOIN nilai_siswa ns ON ns.siswa_id        = s.id
                AND ns.mapel_id        = jp.mapel_id
                AND ns.tahun_ajaran_id = :tahun_ajaran_ns
            WHERE s.deleted_at IS NULL
              AND s.status = 'aktif'
            GROUP BY s.id, u.nama_lengkap, s.nis, s.nisn
            HAVING jumlah_kosong > 0
            ORDER BY jumlah_kosong DESC, u.nama_lengkap ASC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':kelas_id', $kelasId, \PDO::PARAM_INT);
        $stmt->bindValue(':tahun_ajaran_sk', $tahunAjaranId, \PDO::PARAM_INT);
        $stmt->bindValue(':kelas_id2', $kelasId, \PDO::PARAM_INT);
        $stmt->bindValue(':tahun_ajaran_jp', $tahunAjaranId, \PDO::PARAM_INT);
        $stmt->bindValue(':tahun_ajaran_ns', $tahunAjaranId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Ambil siswa yang nilai mapel yang diampu guru masih kosong
     * Satu baris per (siswa × mapel), sehingga satu siswa bisa muncul
     * lebih dari sekali jika guru mengampu beberapa mapel.
     * Logika: setiap (siswa × mapel yang diajarkan guru di kelas itu)
     * seharusnya punya tepat 5 jenis nilai. Baris dengan < 5 dikembalikan.
     *
     * @param int $guruId        ID guru (tabel guru.id)
     * @param int $tahunAjaranId ID tahun ajaran aktif
     * @param int $limit         Maks baris dikembalikan (default 25)
     *
     * @return array             ['siswa_id', 'nama_lengkap', 'nis', 'nisn', 'nama_kelas',
     * 'mapel_id', 'nama_mapel', 'total_expected', 'total_terisi', 'jumlah_kosong']
     */
    public function getSiswaMapelGuruNilaiKosong(
        int $guruId,
        int $tahunAjaranId,
        int $limit = 25,
    ): array
    {
        $sql = "
            SELECT
                s.id                                    AS siswa_id,
                u.nama_lengkap,
                s.nis,
                s.nisn,
                k.nama_kelas,
                m.id                                    AS mapel_id,
                m.nama                                  AS nama_mapel,
                5                                       AS total_expected,
                COUNT(DISTINCT ns.jenis_nilai)          AS total_terisi,
                (5 - COUNT(DISTINCT ns.jenis_nilai))    AS jumlah_kosong
            FROM siswa s
            JOIN users u  ON s.user_id = u.id
            JOIN siswa_kelas sk ON s.id = sk.siswa_id
                AND sk.tahun_ajaran_id = :tahun_ajaran_sk
            JOIN kelas k ON sk.kelas_id = k.id
            JOIN (
                SELECT DISTINCT kelas_id, mapel_id
                FROM jadwal_pelajaran
                WHERE guru_id         = :guru_id
                  AND tahun_ajaran_id = :tahun_ajaran_jp
                  AND deleted_at IS NULL
            ) AS jp ON sk.kelas_id = jp.kelas_id
            JOIN mapel m ON m.id = jp.mapel_id AND m.deleted_at IS NULL
            LEFT JOIN nilai_siswa ns ON ns.siswa_id        = s.id
                AND ns.mapel_id        = jp.mapel_id
                AND ns.tahun_ajaran_id = :tahun_ajaran_ns
            WHERE s.deleted_at IS NULL
              AND s.status = 'aktif'
            GROUP BY s.id, u.nama_lengkap, s.nis, s.nisn, k.nama_kelas, m.id, m.nama
            HAVING jumlah_kosong > 0
            ORDER BY k.nama_kelas ASC, m.nama ASC, jumlah_kosong DESC, u.nama_lengkap ASC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':guru_id', $guruId, \PDO::PARAM_INT);
        $stmt->bindValue(':tahun_ajaran_sk', $tahunAjaranId, \PDO::PARAM_INT);
        $stmt->bindValue(':tahun_ajaran_jp', $tahunAjaranId, \PDO::PARAM_INT);
        $stmt->bindValue(':tahun_ajaran_ns', $tahunAjaranId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
