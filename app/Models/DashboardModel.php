<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * DashboardModel — Dashboard Data Layer
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani semua query dan business logic untuk dashboard berbagai role
 * ═══════════════════════════════════════════════════════════════════════════
 */

class DashboardModel extends Model
{
    /**
     * Dashboard model tidak langsung query tabel tertentu,
     * tapi mengagregasi data dari multiple models
     */
    protected string $table = 'dashboard';

    /**
     * Get dashboard data untuk Admin
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     * @return array Dashboard data dengan statistik lengkap
     */
    public function getAdminDashboard(?string $tahunAjaranId = null): array
    {
        $today = date('Y-m-d');
        
        // Get models
        $siswaModel = new SiswaModel();
        $guruModel = new GuruModel();
        $kelasModel = new KelasModel();
        $absensiModel = new AbsensiModel();
        $nilaiModel = new NilaiModel();
        $sppModel = new SppModel();
        
        // Get active tahun ajaran if not specified
        if (!$tahunAjaranId) {
            $tahunAjaran = $kelasModel->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaran ? $tahunAjaran['id'] : null;
        }
        
        // Basic statistics
        $data = [
            'total_siswa' => $siswaModel->countAktifSiswa(),
            'total_guru' => $guruModel->countAktifGuru(),
            'total_kelas' => $kelasModel->countAktifKelas(),
        ];
        
        // Attendance statistics for today
        if ($tahunAjaranId) {
            $statistikPerKelas = $absensiModel->getStatistikHariIniPerKelas($today, $tahunAjaranId);
            
            $totalHadir = 0;
            $totalSakit = 0;
            $totalIzin = 0;
            $totalAlpa = 0;
            
            foreach ($statistikPerKelas as $stat) {
                $totalHadir += $stat['hadir'];
                $totalSakit += $stat['sakit'];
                $totalIzin += $stat['izin'];
                $totalAlpa += $stat['alpa'];
            }
            
            $data['siswa_hadir_hari_ini'] = $totalHadir;
            $data['siswa_sakit_hari_ini'] = $totalSakit;
            $data['siswa_izin_hari_ini'] = $totalIzin;
            $data['siswa_alpa_hari_ini'] = $totalAlpa;
        } else {
            $data['siswa_hadir_hari_ini'] = 0;
            $data['siswa_sakit_hari_ini'] = 0;
            $data['siswa_izin_hari_ini'] = 0;
            $data['siswa_alpa_hari_ini'] = 0;
        }
        
        return $data;
    }
    
    /**
     * Get analytics data untuk admin dashboard
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     * @return array Analytics data (grades, attendance, performance, etc)
     */
    public function getAdminAnalytics(?string $tahunAjaranId = null): array
    {
        if (!$tahunAjaranId) {
            $kelasModel = new KelasModel();
            $tahunAjaran = $kelasModel->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaran ? $tahunAjaran['id'] : null;
        }
        
        $nilaiModel = new NilaiModel();
        $absensiModel = new AbsensiModel();
        $sppModel = new SppModel();
        
        $data = [];
        
        if ($tahunAjaranId) {
            // Academic analytics
            $data['nilaiPerKelas'] = $nilaiModel->getRataRataNilaiPerKelas($tahunAjaranId);
            $data['distribusiGrade'] = $nilaiModel->getDistribusiGradePerKelas($tahunAjaranId);
            $data['kehadiranPerKelas'] = $absensiModel->getRataRataKehadiranPerKelas($tahunAjaranId);
            $data['trenAbsensi'] = $absensiModel->getTrenAbsensiPerBulan($tahunAjaranId, date('Y'));
            $data['topPerformers'] = $nilaiModel->getTopPerformers($tahunAjaranId, 5);
            $data['bottomPerformers'] = $nilaiModel->getBottomPerformers($tahunAjaranId, 5);
            $data['siswaWithHighestAbsensi'] = $absensiModel->getSiswaWithHighestAbsensi($tahunAjaranId, 5);
            
            // SPP analytics
            $data['sppPerKelas'] = $sppModel->getStatistikSppPerKelas($tahunAjaranId);
            $data['siswaArrears'] = $sppModel->countSiswaWithArrears($tahunAjaranId);
            $data['totalArrears'] = $sppModel->getTotalArrears($tahunAjaranId);
            $data['siswaWithHighestArrears'] = $sppModel->getSiswaWithHighestArrears($tahunAjaranId, 5);
        } else {
            // Empty arrays if no active tahun ajaran
            $data['nilaiPerKelas'] = [];
            $data['distribusiGrade'] = [];
            $data['kehadiranPerKelas'] = [];
            $data['trenAbsensi'] = [];
            $data['topPerformers'] = [];
            $data['bottomPerformers'] = [];
            $data['siswaWithHighestAbsensi'] = [];
            $data['sppPerKelas'] = [];
            $data['siswaArrears'] = 0;
            $data['totalArrears'] = 0;
            $data['siswaWithHighestArrears'] = [];
        }
        
        return $data;
    }
    
    /**
     * Get dashboard data untuk Guru
     * @param int $guruId ID guru
     * @param string|null $date Tanggal untuk filter (default hari ini)
     * @return array Dashboard data guru
     */
    public function getGuruDashboard(int $userId, ?string $date = null): array
    {
        if (!$date) {
            $date = date('Y-m-d');
        }

        $guruModel = new GuruModel();
        $jadwalModel = new JadwalModel();
        $waliKelasModel = new WaliKelasModel();

        // Get guru data including ID
        $guru = $guruModel->getByUserId($userId);
        $jadwalHariIni = [];
        $waliKelas = null;

        if ($guru) {
            // Get current day name in Indonesian
            $dayNum = date('w', strtotime($date)); // 0=Sunday, 1=Monday, ..., 6=Saturday
            $daysId = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $hari = $daysId[$dayNum];

            // Get active school year
            $tahunAjaranAktif = $jadwalModel->getTahunAjaranAktif();
            if ($tahunAjaranAktif) {
                $jadwalHariIni = $jadwalModel->getByGuruDanHari(
                    $guru['id'],
                    $hari,
                    $tahunAjaranAktif['id']
                );
                
                // Get wali kelas if guru is homeroom teacher in active year
                $waliKelas = $waliKelasModel->getWaliKelasForGuru($guru['id'], $tahunAjaranAktif['id']);
                
                // If guru is a homeroom teacher, get student count for their class
                if ($waliKelas) {
                    $siswaModel = new SiswaModel();
                    $waliKelas['jumlah_siswa'] = $siswaModel->countSiswaByKelas($waliKelas['kelas_id']);
                }

                // --- Nilai kosong alerts ---
                $nilaiModel = new NilaiModel();

                // List siswa di kelas wali kelas yang ada nilai kosong (any mapel)
                if ($waliKelas) {
                    $nilaiKosongWaliKelas = $nilaiModel->getSiswaKelasNilaiKosong(
                        (int)$waliKelas['kelas_id'],
                        (int)$tahunAjaranAktif['id']
                    );
                }

                // List siswa mapel yang diampu guru masih kosong (all classes guru teaches)
                $nilaiKosongMapelGuru = $nilaiModel->getSiswaMapelGuruNilaiKosong(
                    (int)$guru['id'],
                    (int)$tahunAjaranAktif['id']
                );
            }
        }

        return [
            'jadwal_hari_ini'      => $jadwalHariIni,
            'kelas_diampu'         => [],    // TODO: GuruMapelModel::getKelasByGuru($guruId)
            'waliKelas'            => $waliKelas,           // Wali kelas data (if any)
            'nilaiKosongWaliKelas' => $nilaiKosongWaliKelas ?? [],  // Siswa kelas wali yg nilai kosong
            'nilaiKosongMapelGuru' => $nilaiKosongMapelGuru ?? [],  // Siswa mapel guru yg nilai kosong
        ];
    }
    
    /**
     * Get dashboard data untuk Siswa
     * @param int $siswaId ID siswa
     * @param string|null $date Tanggal untuk filter (default hari ini)
     * @return array Dashboard data siswa
     */
    public function getSiswaDashboard(int $siswaId, ?string $date = null): array
    {
        if (!$date) {
            $date = date('Y-m-d');
        }

        $siswaModel = new SiswaModel();
        $jadwalModel = new JadwalModel();

        // Get student data including class
        $siswa = $siswaModel->getByUserId($siswaId);
        $jadwalHariIni = [];

        if ($siswa && !empty($siswa['kelas_id'])) {
            // Get current day name in Indonesian
            $dayNum = date('w', strtotime($date)); // 0=Sunday, 1=Monday, ..., 6=Saturday
            $daysId = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $hari = $daysId[$dayNum];

            // Get active school year
            $tahunAjaranAktif = $jadwalModel->getTahunAjaranAktif();
            if ($tahunAjaranAktif) {
                $jadwalHariIni = $jadwalModel->getByKelasDanHari(
                    $siswa['kelas_id'],
                    $hari,
                    $tahunAjaranAktif['id']
                );
            }
        }

        return [
            'jadwal_hari_ini' => $jadwalHariIni,
            'nilai_terbaru' => [],   // TODO: NilaiModel::getLatestBySiswa($siswaId)
            'tagihan_spp' => 0,      // TODO: SppModel::getTagihanBySiswa($siswaId)
        ];
    }
    
    /**
     * Get dashboard data untuk Orang Tua
     * @param int $ortuId ID orang tua
     * @return array Dashboard data orang tua
     */
    public function getOrtuDashboard(int $ortuId): array
    {
        return [
            'data_anak' => [],       // TODO: SiswaModel::getByOrangTua($ortuId)
            'tagihan_spp' => 0,      // TODO: SppModel::getTagihanByOrangTua($ortuId)
        ];
    }
    
    /**
     * Get summary statistics data
     * @param string|null $tahunAjaranId Tahun ajaran ID untuk filter
     * @return array Summary data (siswa, guru, kelas counts)
     */
    public function getSummaryStatistics(?string $tahunAjaranId = null): array
    {
        $siswaModel = new SiswaModel();
        $guruModel = new GuruModel();
        $kelasModel = new KelasModel();
        
        return [
            'total_siswa' => $siswaModel->countAktifSiswa(),
            'total_guru' => $guruModel->countAktifGuru(),
            'total_kelas' => $kelasModel->countAktifKelas(),
        ];
    }
}
