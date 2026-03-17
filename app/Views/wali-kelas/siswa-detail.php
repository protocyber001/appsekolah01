<?php
/**
 * View: Detail Siswa (Guru Wali)
 * Path: /wali-kelas/siswa/{siswa_id}
 * 
 * Data passed from controller:
 * - $siswa: object { id, nis, nisn, nama_lengkap, jenis_kelamin, tempat_lahir, tanggal_lahir, ... }
 * - $waliKelas: object { kelas_id, guru_id, tahun_ajaran_id, ... }
 * - $kelas: object { id, nama_kelas, tingkat, jurusan, ... }
 * - $absensiStats: array { hadir, izin, sakit, alfa }
 * - $nilaiStats: array { rata_nilai, nilai_tertinggi, nilai_terendah }
 */
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-3">
                <i class="fas fa-user"></i> Detail Siswa
            </h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?php echo url('/wali-kelas/siswa'); ?>" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <div class="row">
        <!-- Profile Card -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-id-card"></i> Data Pribadi
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-sm-4 text-muted">Nama</div>
                        <div class="col-sm-8">
                            <strong><?php echo htmlspecialchars($siswa['nama_lengkap'] ?? 'N/A'); ?></strong>
                        </div>
                    </div>
                    <hr>
                    
                    <div class="row mb-3">
                        <div class="col-sm-4 text-muted">NIS</div>
                        <div class="col-sm-8">
                            <strong><?php echo htmlspecialchars($siswa['nis'] ?? '-'); ?></strong>
                        </div>
                    </div>
                    <hr>
                    
                    <div class="row mb-3">
                        <div class="col-sm-4 text-muted">NISN</div>
                        <div class="col-sm-8">
                            <?php echo htmlspecialchars($siswa['nisn'] ?? '-'); ?>
                        </div>
                    </div>
                    <hr>
                    
                    <div class="row mb-3">
                        <div class="col-sm-4 text-muted">Jenis Kelamin</div>
                        <div class="col-sm-8">
                            <span class="badge bg-light text-dark">
                                <?php echo htmlspecialchars($siswa['jenis_kelamin'] ?? '-'); ?>
                            </span>
                        </div>
                    </div>
                    <hr>
                    
                    <div class="row mb-3">
                        <div class="col-sm-4 text-muted">TTL</div>
                        <div class="col-sm-8">
                            <?php 
                            $ttl = (isset($siswa['tempat_lahir']) ? htmlspecialchars($siswa['tempat_lahir']) : '-')
                                 . ', ' 
                                 . (isset($siswa['tanggal_lahir']) ? date('d M Y', strtotime($siswa['tanggal_lahir'])) : '-');
                            echo $ttl;
                            ?>
                        </div>
                    </div>
                    <hr>
                    
                    <div class="row">
                        <div class="col-sm-4 text-muted">Alamat</div>
                        <div class="col-sm-8">
                            <?php echo htmlspecialchars($siswa['alamat'] ?? '-'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Card -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-bar"></i> Statistik Akademik
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Attendance Stats -->
                    <h6 class="mb-3 text-muted">Kehadiran Bulan Ini</h6>
                    <div class="row mb-4">
                        <div class="col-6 col-md-3 text-center mb-3">
                            <div class="display-6 text-success">
                                <?php echo (int)($absensiStats['hadir'] ?? 0); ?>
                            </div>
                            <small class="text-muted">Hadir</small>
                        </div>
                        <div class="col-6 col-md-3 text-center mb-3">
                            <div class="display-6 text-warning">
                                <?php echo (int)($absensiStats['izin'] ?? 0); ?>
                            </div>
                            <small class="text-muted">Izin</small>
                        </div>
                        <div class="col-6 col-md-3 text-center mb-3">
                            <div class="display-6 text-danger">
                                <?php echo (int)($absensiStats['sakit'] ?? 0); ?>
                            </div>
                            <small class="text-muted">Sakit</small>
                        </div>
                        <div class="col-6 col-md-3 text-center mb-3">
                            <div class="display-6 text-secondary">
                                <?php echo (int)($absensiStats['alfa'] ?? 0); ?>
                            </div>
                            <small class="text-muted">Alfa</small>
                        </div>
                    </div>

                    <hr>

                    <!-- Grade Stats -->
                    <h6 class="mb-3 text-muted">Nilai Akademik</h6>
                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <small class="text-muted">Rata-rata</small>
                            <div class="display-6 text-primary">
                                <?php echo number_format((float)($nilaiStats['rata_nilai'] ?? 0), 2, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <small class="text-muted">Tertinggi</small>
                            <div class="display-6 text-success">
                                <?php echo number_format((float)($nilaiStats['nilai_tertinggi'] ?? 0), 2, ',', '.'); ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted">Terendah</small>
                            <div class="display-6 text-danger">
                                <?php echo number_format((float)($nilaiStats['nilai_terendah'] ?? 0), 2, ',', '.'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Class Info Card -->
            <div class="card mt-3">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chalkboard-user"></i> Informasi Kelas
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-sm-4 text-muted">Kelas</div>
                        <div class="col-sm-8">
                            <strong><?php echo htmlspecialchars($kelas['nama_kelas'] ?? 'N/A'); ?></strong>
                        </div>
                    </div>
                    <hr>
                    
                    <div class="row mb-3">
                        <div class="col-sm-4 text-muted">Tingkat</div>
                        <div class="col-sm-8">
                            <?php echo htmlspecialchars($kelas['tingkat'] ?? '-'); ?>
                        </div>
                    </div>
                    <hr>
                    
                    <div class="row">
                        <div class="col-sm-4 text-muted">Jurusan</div>
                        <div class="col-sm-8">
                            <?php echo htmlspecialchars($kelas['jurusan'] ?? '-'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-4 mb-4">
        <div class="col-12">
            <div class="d-flex gap-2">
                <a href="<?php echo url('/wali-kelas/absensi'); ?>" class="btn btn-outline-primary">
                    <i class="fas fa-clipboard-list"></i> Lihat Absensi Semua
                </a>
                <a href="<?php echo url('/wali-kelas/nilai'); ?>" class="btn btn-outline-primary">
                    <i class="fas fa-chart-line"></i> Lihat Nilai Semua
                </a>
            </div>
        </div>
    </div>
</div>
