<!-- Dashboard Content Area -->
<div class="dashboard-header">
    <h1>Dashboard <?= ucfirst($user['role']) ?></h1>
    <p>Selamat datang, <strong><?= htmlspecialchars($user['nama']) ?></strong></p>
</div>

<?php if (($unread_messages ?? 0) > 0) : ?>
<!-- Unread Messages Notification -->
<div class="alert alert-info alert-dismissible fade show" role="alert" style="margin-bottom: 2rem;">
    <i class="fas fa-envelope"></i>
    <strong>Anda memiliki <?= $unread_messages ?> pesan belum dibaca.</strong>
    <a href="<?= url('/pesan') ?>" class="alert-link">Buka Pesan</a>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<?php if ($user['role'] === 'admin') : ?>
    <!-- Admin Dashboard -->
    <div class="dashboard-cards">
        <div class="card">
            <div class="card-icon" style="background: #007bff;">
                <span>👨‍🎓</span>
            </div>
            <div class="card-content">
                <h3><?= $total_siswa ?? 0 ?></h3>
                <p>Total Siswa</p>
            </div>
        </div>
        
        <div class="card">
            <div class="card-icon" style="background: #28a745;">
                <span>👨‍🏫</span>
            </div>
            <div class="card-content">
                <h3><?= $total_guru ?? 0 ?></h3>
                <p>Total Guru</p>
            </div>
        </div>
        
        <div class="card">
            <div class="card-icon" style="background: #ffc107;">
                <span>🏫</span>
            </div>
            <div class="card-content">
                <h3><?= $total_kelas ?? 0 ?></h3>
                <p>Total Kelas</p>
            </div>
        </div>
    </div>
    
    <!-- Statistik Absensi Hari Ini -->
    <div style="margin-top: 2rem; margin-bottom: 2rem;">
        <h3 style="margin-bottom: 1rem; font-weight: bold;">📊 Statistik Absensi Hari Ini</h3>
        <div class="dashboard-cards">
            <div class="card" style="border-left: 4px solid #28a745;">
                <div class="card-icon" style="background: #d4edda;">
                    <span>✓</span>
                </div>
                <div class="card-content">
                    <h3 style="color: #155724;"><?= $siswa_hadir_hari_ini ?? 0 ?></h3>
                    <p>Siswa Hadir</p>
                </div>
            </div>
            
            <div class="card" style="border-left: 4px solid #ffc107;">
                <div class="card-icon" style="background: #fff3cd;">
                    <span>🤒</span>
                </div>
                <div class="card-content">
                    <h3 style="color: #856404;"><?= $siswa_sakit_hari_ini ?? 0 ?></h3>
                    <p>Siswa Sakit</p>
                </div>
            </div>
            
            <div class="card" style="border-left: 4px solid #17a2b8;">
                <div class="card-icon" style="background: #d1ecf1;">
                    <span>📄</span>
                </div>
                <div class="card-content">
                    <h3 style="color: #0c5460;"><?= $siswa_izin_hari_ini ?? 0 ?></h3>
                    <p>Siswa Izin</p>
                </div>
            </div>
            
            <div class="card" style="border-left: 4px solid #dc3545;">
                <div class="card-icon" style="background: #f8d7da;">
                    <span>✗</span>
                </div>
                <div class="card-content">
                    <h3 style="color: #721c24;"><?= $siswa_alpa_hari_ini ?? 0 ?></h3>
                    <p>Siswa Alpa</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Charts -->
    <div class="analytics-grid">
        <!-- Rata-rata Nilai Per Kelas -->
        <div class="chart-card">
            <h4>📈 Rata-Rata Nilai Per Kelas</h4>
            <canvas id="chartNilaiPerKelas" height="80"></canvas>
        </div>

        <!-- Kehadiran Per Kelas -->
        <div class="chart-card">
            <h4>📊 Persentase Kehadiran Per Kelas</h4>
            <canvas id="chartKehadiran" height="80"></canvas>
        </div>

        <!-- Distribusi Grade -->
        <div class="chart-card">
            <h4>📌 Distribusi Grade Per Kelas</h4>
            <canvas id="chartDistribusiGrade" height="80"></canvas>
        </div>

        <!-- SPP Status -->
        <div class="chart-card">
            <h4>💰 Status Pembayaran SPP Per Kelas</h4>
            <canvas id="chartSpp" height="80"></canvas>
        </div>

        <!-- Tren Absensi -->
        <div class="chart-card">
            <h4>📉 Tren Absensi Per Bulan</h4>
            <canvas id="chartTrenAbsensi" height="80"></canvas>
        </div>

        <!-- Alert Box: Tunggakan SPP -->
        <div class="alert-card alert-spp">
            <h4>💳 Alert: Tunggakan SPP</h4>
            <p><strong><?= $siswaArrears ?? 0 ?></strong> siswa memiliki tunggakan</p>
            <p>Total Tunggakan: <span style="color: #dc3545; font-weight: bold;">Rp <?= number_format($totalArrears, 0, ',', '.') ?></span></p>
        </div>
    </div>

    <!-- Top & Bottom Performers -->
    <div class="performers-section">
        <div class="performers-card">
            <h4>🌟 Top 5 Prestasi Akademik</h4>
            <div class="table-responsive">
                <table class="performers-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>NISN</th>
                            <th>Kelas</th>
                            <th>Rata-Rata</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($topPerformers)) : ?>
                            <?php foreach ($topPerformers as $performer) : ?>
                                <tr>
                                    <td><?= htmlspecialchars($performer['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($performer['nisn']) ?></td>
                                    <td><?= htmlspecialchars($performer['nama_kelas']) ?></td>
                                    <td><strong><?= number_format($performer['rata_rata'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr><td colspan="4" style="text-align: center; color: #999;">Data tidak tersedia</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="performers-card">
            <h4>⚠️ 5 Akademik Membutuhkan Bantuan</h4>
            <div class="table-responsive">
                <table class="performers-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>NISN</th>
                            <th>Kelas</th>
                            <th>Rata-Rata</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bottomPerformers)) : ?>
                            <?php foreach ($bottomPerformers as $performer) : ?>
                                <tr>
                                    <td><?= htmlspecialchars($performer['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($performer['nisn']) ?></td>
                                    <td><?= htmlspecialchars($performer['nama_kelas']) ?></td>
                                    <td><strong style="color: #dc3545;"><?= number_format($performer['rata_rata'], 2) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr><td colspan="4" style="text-align: center; color: #999;">Data tidak tersedia</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- High Absence Alert -->
    <?php if (!empty($siswaWithHighestAbsensi)) : ?>
    <div style="margtable-responsivem;">
        <h3 style="color: #dc3545; margin-bottom: 1rem;">⚠️ Siswa dengan Absensi Tertinggi</h3>
        <div class="alert-table">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>NISN</th>
                        <th>Kelas</th>
                        <th>Total Alpa</th>
                        <th>Total Izin</th>
                        <th>Total Sakit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($siswaWithHighestAbsensi as $siswa) : ?>
                        <tr>
                            <td><?= htmlspecialchars($siswa['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($siswa['nisn']) ?></td>
                            <td><?= htmlspecialchars($siswa['nama_kelas']) ?></td>
                            <td><strong style="color: #dc3545;"><?= $siswa['total_alpa'] ?></strong></td>
                            <td><?= $siswa['total_izin'] ?></td>
                            <td><?= $siswa['total_sakit'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="dashboard-info">
        <div class="info-box">
            <h2>Selamat Datang di Sistem Manajemen Sekolah</h2>
            <p>Anda login sebagai <strong>Administrator</strong>. Gunakan menu di samping untuk mengelola data sekolah.</p>
            
            <h3 style="margin-top: 1.5rem;">Fitur Utama:</h3>
            <ul>
                <li>📋 Manajemen Data Siswa & Guru</li>
                <li>📚 Manajemen Kelas & Jadwal</li>
                <li>📊 Input & Rekap Absensi</li>
                <li>📝 Input & Rekap Nilai</li>
                <li>💰 Manajemen Pembayaran SPP</li>
                <li>📢 Pengumuman Sekolah</li>
                <li>📈 Laporan & Statistik</li>
            </ul>
        </div>
    </div>

<?php elseif ($user['role'] === 'guru') : ?>
    <!-- Guru Dashboard -->
    
    <!-- Kelas Saya (Wali Kelas) Card -->
    <?php if (!empty($waliKelas ?? null)) : ?>
    <div style="margin-bottom: 2rem;">
        <h3 style="margin-bottom: 1rem; font-weight: bold;">
            <i class="fas fa-chalkboard-user"></i> Kelas Saya (Wali Kelas)
        </h3>
        <div class="dashboard-cards">
            <div class="card" style="border-left: 4px solid #007bff; cursor: pointer;" 
                 onclick="window.location.href='<?= url('/wali-kelas/dashboard') ?>'">
                <div class="card-icon" style="background: #e7f3ff;">
                    <span>📚</span>
                </div>
                <div class="card-content">
                    <h3><?= htmlspecialchars($waliKelas['nama_kelas'] ?? 'N/A') ?></h3>
                    <p>
                        Tingkat: <?= htmlspecialchars($waliKelas['tingkat'] ?? '-') ?> 
                        | Siswa: <?= (int)($waliKelas['jumlah_siswa'] ?? 0) ?>
                    </p>
                    <small style="color: #0066cc;">
                        <i class="fas fa-arrow-right"></i> Klik untuk membuka dashboard Wali Kelas
                    </small>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="guru-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 2rem;">
        <!-- Jadwal Mengajar Hari Ini -->
        <div class="card" style="display: block; padding: 1.5rem;">
            <h4 style="margin: 0 0 1rem 0; font-weight: bold;">
                📅 Jadwal Mengajar Hari Ini
                <small style="font-weight: normal; color: #666;">(<?= date('l, d M Y') ?>)</small>
            </h4>
            <?php if (empty($jadwal_hari_ini ?? [])) : ?>
                <p style="color: #888; font-style: italic; margin: 0;">Tidak ada jadwal mengajar hari ini.</p>
            <?php else : ?>
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <?php foreach ($jadwal_hari_ini as $j) : ?>
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0.75rem; background: #f8f9fa; border-radius: 6px; border-left: 3px solid #007bff;">
                        <span style="font-size: 0.8rem; color: #555; min-width: 90px; font-weight: 600;">
                            <?= htmlspecialchars(substr($j['jam_mulai'], 0, 5)) ?>–<?= htmlspecialchars(substr($j['jam_selesai'], 0, 5)) ?>
                        </span>
                        <div>
                            <div style="font-weight: 600; font-size: 0.9rem;"><?= htmlspecialchars($j['nama_mapel']) ?></div>
                            <div style="font-size: 0.8rem; color: #666;">
                                Kelas <?= htmlspecialchars($j['nama_kelas']) ?>
                                <?= !empty($j['ruang']) ? '· ' . htmlspecialchars($j['ruang']) : '' ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Menu Cepat -->
        <div class="card" style="display: block; padding: 1.5rem;">
            <h4 style="margin: 0 0 1rem 0; font-weight: bold;">⚡ Menu Cepat</h4>
            <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                <a href="<?= url('/absensi') ?>" style="display: flex; align-items: center; gap: 0.6rem; padding: 0.6rem 0.75rem; background: #f0f9ff; border-radius: 6px; text-decoration: none; color: #0066cc; font-weight: 500;">
                    <span>📊</span> Input Absensi Kelas
                </a>
                <a href="<?= url('/nilai') ?>" style="display: flex; align-items: center; gap: 0.6rem; padding: 0.6rem 0.75rem; background: #f0fff4; border-radius: 6px; text-decoration: none; color: #1a7a3a; font-weight: 500;">
                    <span>📝</span> Input Nilai Siswa
                </a>
                <a href="<?= url('/jadwal') ?>" style="display: flex; align-items: center; gap: 0.6rem; padding: 0.6rem 0.75rem; background: #fffbf0; border-radius: 6px; text-decoration: none; color: #7a5a00; font-weight: 500;">
                    <span>📅</span> Lihat Jadwal Mengajar
                </a>
                <a href="<?= url('/pengumuman') ?>" style="display: flex; align-items: center; gap: 0.6rem; padding: 0.6rem 0.75rem; background: #fff0f3; border-radius: 6px; text-decoration: none; color: #7a0022; font-weight: 500;">
                    <span>📢</span> Lihat Pengumuman
                </a>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════
         PANEL 1 — Siswa Kelas Wali yang Nilai Masih Kosong
         Hanya tampil jika guru adalah wali kelas
         ═══════════════════════════════════════════════════════════ -->
    <?php if (!empty($waliKelas ?? null) && !empty($nilaiKosongWaliKelas ?? [])) : ?>
    <div style="margin-bottom: 2rem;">
        <div class="card" style="display: block; padding: 0; overflow: hidden; border-left: 4px solid #e67e22;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.25rem; background: #fff8f0; border-bottom: 1px solid #fde8cc;">
                <h4 style="margin: 0; font-weight: bold; color: #a04000;">
                    ⚠️ Nilai Belum Lengkap — Kelas <?= htmlspecialchars($waliKelas['nama_kelas'] ?? '') ?>
                    <span style="font-size: 0.8rem; font-weight: normal; color: #c0392b; margin-left: 0.5rem; background: #fde8cc; padding: 2px 8px; border-radius: 10px;">
                        <?= count($nilaiKosongWaliKelas) ?> siswa
                    </span>
                </h4>
                <a href="<?= url('/nilai') ?>" style="font-size: 0.8rem; color: #e67e22; text-decoration: none; font-weight: 500; white-space: nowrap;">
                    📝 Input Nilai →
                </a>
            </div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr style="background: #fef3e8;">
                            <th style="padding: 0.6rem 1rem; text-align: left; font-weight: 600; color: #6b3a00; border-bottom: 1px solid #fde8cc;">#</th>
                            <th style="padding: 0.6rem 1rem; text-align: left; font-weight: 600; color: #6b3a00; border-bottom: 1px solid #fde8cc;">Nama Siswa</th>
                            <th style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; color: #6b3a00; border-bottom: 1px solid #fde8cc;">NIS</th>
                            <th style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; color: #6b3a00; border-bottom: 1px solid #fde8cc;">Mapel</th>
                            <th style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; color: #6b3a00; border-bottom: 1px solid #fde8cc;">Nilai Terisi</th>
                            <th style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; color: #c0392b; border-bottom: 1px solid #fde8cc;">Kosong</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($nilaiKosongWaliKelas as $i => $row) : ?>
                        <tr style="border-bottom: 1px solid #fef3e8; <?= ($i % 2 === 1) ? 'background: #fffaf5;' : '' ?>">
                            <td style="padding: 0.55rem 1rem; color: #888;"><?= $i + 1 ?></td>
                            <td style="padding: 0.55rem 1rem; font-weight: 500;"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center; color: #555;"><?= htmlspecialchars($row['nis'] ?? '-') ?></td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center; color: #555;"><?= (int)$row['total_mapel'] ?></td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center;">
                                <span style="color: #1a7a3a;"><?= (int)$row['total_terisi'] ?></span>
                                <span style="color: #aaa;"> / </span>
                                <span style="color: #555;"><?= (int)$row['total_expected'] ?></span>
                            </td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center;">
                                <span style="background: #c0392b; color: #fff; font-weight: 700; font-size: 0.8rem; padding: 2px 8px; border-radius: 10px;">
                                    <?= (int)$row['jumlah_kosong'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="padding: 0.6rem 1.25rem; background: #fef3e8; font-size: 0.78rem; color: #888; border-top: 1px solid #fde8cc;">
                Menampilkan maks. 25 siswa · Kolom "Kosong" = jumlah komponen nilai (UH/UTS/UAS/Tugas/Praktik) yang belum diisi di semua mapel kelas ini
            </div>
        </div>
    </div>
    <?php elseif (!empty($waliKelas ?? null) && empty($nilaiKosongWaliKelas ?? [])) : ?>
    <div style="margin-bottom: 2rem;">
        <div class="card" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.25rem; border-left: 4px solid #28a745; background: #f0fff4;">
            <span style="font-size: 1.2rem;">✅</span>
            <span style="font-size: 0.9rem; color: #155724; font-weight: 500;">
                Semua nilai siswa Kelas <?= htmlspecialchars($waliKelas['nama_kelas'] ?? '') ?> sudah lengkap.
            </span>
        </div>
    </div>
    <?php endif; ?>

    <!-- ═══════════════════════════════════════════════════════════
         PANEL 2 — Siswa yang Nilai Mapel Diampu Masih Kosong
         Tampil untuk semua guru (ada/tidaknya wali kelas)
         ═══════════════════════════════════════════════════════════ -->
    <?php if (!empty($nilaiKosongMapelGuru ?? [])) : ?>
    <div style="margin-bottom: 2rem;">
        <div class="card" style="display: block; padding: 0; overflow: hidden; border-left: 4px solid #c0392b;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem 1.25rem; background: #fff5f5; border-bottom: 1px solid #fad0d0;">
                <h4 style="margin: 0; font-weight: bold; color: #7b0000;">
                    🔴 Nilai Mapel Saya Belum Lengkap
                    <span style="font-size: 0.8rem; font-weight: normal; color: #c0392b; margin-left: 0.5rem; background: #fad0d0; padding: 2px 8px; border-radius: 10px;">
                        <?= count($nilaiKosongMapelGuru) ?> baris
                    </span>
                </h4>
                <a href="<?= url('/nilai') ?>" style="font-size: 0.8rem; color: #c0392b; text-decoration: none; font-weight: 500; white-space: nowrap;">
                    📝 Input Nilai →
                </a>
            </div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                    <thead>
                        <tr style="background: #fef5f5;">
                            <th style="padding: 0.6rem 1rem; text-align: left; font-weight: 600; color: #7b0000; border-bottom: 1px solid #fad0d0;">#</th>
                            <th style="padding: 0.6rem 1rem; text-align: left; font-weight: 600; color: #7b0000; border-bottom: 1px solid #fad0d0;">Nama Siswa</th>
                            <th style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; color: #7b0000; border-bottom: 1px solid #fad0d0;">NIS</th>
                            <th style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; color: #7b0000; border-bottom: 1px solid #fad0d0;">Kelas</th>
                            <th style="padding: 0.6rem 0.75rem; text-align: left; font-weight: 600; color: #7b0000; border-bottom: 1px solid #fad0d0;">Mapel</th>
                            <th style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; color: #7b0000; border-bottom: 1px solid #fad0d0;">Terisi</th>
                            <th style="padding: 0.6rem 0.75rem; text-align: center; font-weight: 600; color: #c0392b; border-bottom: 1px solid #fad0d0;">Kosong</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($nilaiKosongMapelGuru as $i => $row) : ?>
                        <tr style="border-bottom: 1px solid #fef5f5; <?= ($i % 2 === 1) ? 'background: #fffafa;' : '' ?>">
                            <td style="padding: 0.55rem 1rem; color: #888;"><?= $i + 1 ?></td>
                            <td style="padding: 0.55rem 1rem; font-weight: 500;"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center; color: #555;"><?= htmlspecialchars($row['nis'] ?? '-') ?></td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center;">
                                <span style="background: #e8f0ff; color: #1a3c8f; font-size: 0.78rem; padding: 2px 7px; border-radius: 10px; font-weight: 600;">
                                    <?= htmlspecialchars($row['nama_kelas']) ?>
                                </span>
                            </td>
                            <td style="padding: 0.55rem 0.75rem; color: #333;"><?= htmlspecialchars($row['nama_mapel']) ?></td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center;">
                                <span style="color: #1a7a3a;"><?= (int)$row['total_terisi'] ?></span>
                                <span style="color: #aaa;"> / 5</span>
                            </td>
                            <td style="padding: 0.55rem 0.75rem; text-align: center;">
                                <span style="background: #c0392b; color: #fff; font-weight: 700; font-size: 0.8rem; padding: 2px 8px; border-radius: 10px;">
                                    <?= (int)$row['jumlah_kosong'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="padding: 0.6rem 1.25rem; background: #fef5f5; font-size: 0.78rem; color: #888; border-top: 1px solid #fad0d0;">
                Menampilkan maks. 25 baris · Kolom "Kosong" = jumlah komponen (UH/UTS/UAS/Tugas/Praktik) yang belum diisi untuk mapel tersebut
            </div>
        </div>
    </div>
    <?php else : ?>
    <div style="margin-bottom: 2rem;">
        <div class="card" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.9rem 1.25rem; border-left: 4px solid #28a745; background: #f0fff4;">
            <span style="font-size: 1.2rem;">✅</span>
            <span style="font-size: 0.9rem; color: #155724; font-weight: 500;">
                Semua nilai mapel yang Anda ampu sudah lengkap.
            </span>
        </div>
    </div>
    <?php endif; ?>

<?php elseif ($user['role'] === 'siswa') : ?>
    <!-- Siswa Dashboard -->
    <div class="dashboard-info">
        <div class="info-box">
            <h2>Dashboard Siswa</h2>
            <p>Selamat datang, <strong><?= htmlspecialchars($user['nama']) ?></strong></p>
            
            <h3>Jadwal Pelajaran Hari Ini:</h3>
            <?php if (empty($jadwal_hari_ini ?? [])) : ?>
                <p style="color: #666; font-style: italic;">Tidak ada jadwal pelajaran hari ini.</p>
            <?php else : ?>
                <!-- TODO: Loop jadwal_hari_ini -->
                <p>Data jadwal akan ditampilkan di sini.</p>
            <?php endif; ?>
            
            <h3 style="margin-top: 1.5rem;">Informasi Cepat:</h3>
            <ul>
                <li>� <a href="<?= url('/profil') ?>">Profil</a></li>
                <li>📝 <a href="<?= url('/nilai/saya') ?>">Lihat Nilai Saya</a></li>
                <li>📊 <a href="<?= url('/absensi') ?>">Lihat Absensi Saya</a></li>
                <li>📅 <a href="<?= url('/jadwal') ?>">Jadwal Pelajaran</a></li>
                <li>💰 <a href="<?= url('/spp') ?>">Tagihan SPP</a></li>
                <li>📢 <a href="<?= url('/pengumuman') ?>">Pengumuman</a></li>
            </ul>
        </div>
    </div>

<?php elseif ($user['role'] === 'ortu') : ?>
    <!-- Orang Tua Dashboard -->
    <div class="dashboard-info">
        <div class="info-box">
            <h2>Dashboard Orang Tua</h2>
            <p>Selamat datang, <strong><?= htmlspecialchars($user['nama']) ?></strong></p>
            
            <h3>Data Anak:</h3>
            <?php if (empty($data_anak ?? [])) : ?>
                <p style="color: #666; font-style: italic;">Data anak belum terdaftar.</p>
            <?php else : ?>
                <!-- TODO: Loop data_anak -->
                <p>Data anak akan ditampilkan di sini.</p>
            <?php endif; ?>
            
            <h3 style="margin-top: 1.5rem;">Menu Cepat:</h3>
            <ul>
                <li>📝 <a href="<?= url('/nilai') ?>">Lihat Nilai Anak</a></li>
                <li>📊 <a href="<?= url('/absensi') ?>">Lihat Absensi Anak</a></li>
                <li>💰 <a href="<?= url('/spp') ?>">Tagihan SPP</a></li>
                <li>📢 <a href="<?= url('/pengumuman') ?>">Pengumuman</a></li>
            </ul>
        </div>
    </div>

<?php endif; ?>

<style>
    .guru-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    @media (max-width: 768px) {
        .guru-grid {
            grid-template-columns: 1fr;
        }
    }
    .dashboard-header {
        margin-bottom: 2rem;
    }
    
    .dashboard-header h1 {
        margin: 0 0 0.5rem 0;
        color: #333;
    }
    
    .dashboard-header p {
        margin: 0;
        color: #666;
    }
    
    .dashboard-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .card {
        background: white;
        border-radius: 8px;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .card-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    
    .card-content h3 {
        margin: 0 0 0.25rem 0;
        font-size: 2rem;
        color: #333;
    }
    
    .card-content p {
        margin: 0;
        color: #666;
        font-size: 0.9rem;
    }
    
    /* Analytics Charts */
    .analytics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(400px, 100%), 1fr));
        gap: 2rem;
        margin: 2rem 0;
    }
    
    .chart-card {
        background: white;
        border-radius: 8px;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        min-width: 0;
        overflow: hidden;
    }
    
    .chart-card h4 {
        margin: 0 0 1rem 0;
        color: #333;
        font-size: 1.1rem;
    }
    
    .alert-card {
        background: white;
        border-radius: 8px;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        border-left: 4px solid;
    }
    
    .alert-spp {
        border-left-color: #dc3545;
        background-color: #fff8f9;
    }
    
    .alert-card h4 {
        margin: 0 0 1rem 0;
        color: #333;
    }
    
    .alert-card p {
        margin: 0.5rem 0;
        color: #555;
    }
    
    /* Top & Bottom Performers */
    .performers-section {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(400px, 100%), 1fr));
        gap: 2rem;
        margin: 2rem 0;
    }
    
    .performers-card {
        background: white;
        border-radius: 8px;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        min-width: 0;
        overflow-x: auto;
    }
    
    .performers-card h4 {
        margin: 0 0 1rem 0;
        color: #333;
        font-size: 1.1rem;
    }
    
    .performers-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }
    
    .performers-table th {
        background-color: #f8f9fa;
        padding: 0.75rem;
        text-align: left;
        border-bottom: 1px solid #dee2e6;
        font-weight: 600;
        color: #333;
    }
    
    .performers-table td {
        padding: 0.75rem;
        border-bottom: 1px solid #dee2e6;
    }
    
    .performers-table tbody tr:hover {
        background-color: #f8f9fa;
    }
    
    /* Alert Table */
    .alert-table {
        overflow-x: auto;
    }
    
    .alert-table table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.9rem;
    }
    
    .alert-table th {
        background-color: #ffe6e6;
        padding: 0.75rem;
        text-align: left;
        border-bottom: 1px solid #ffcccc;
        font-weight: 600;
        color: #333;
    }
    
    .alert-table td {
        padding: 0.75rem;
        border-bottom: 1px solid #ffcccc;
    }
    
    .alert-table tbody tr:hover {
        background-color: #fff9f9;
    }
    
    .dashboard-info {
        margin-top: 2rem;
    }
    
    .info-box {
        background: white;
        border-radius: 8px;
        padding: 2rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .info-box h2 {
        margin: 0 0 1rem 0;
        color: #333;
    }
    
    .info-box h3 {
        margin: 1.5rem 0 0.75rem 0;
        color: #555;
        font-size: 1.1rem;
    }
    
    .info-box ul {
        margin: 0.5rem 0;
        padding-left: 1.5rem;
    }
    
    .info-box ul li {
        margin-bottom: 0.5rem;
        color: #555;
    }
    
    .info-box ul li a {
        color: #007bff;
        text-decoration: none;
    }
    
    .info-box ul li a:hover {
        text-decoration: underline;
    }
</style>

<!-- Chart.js dari CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartColor = {
        primary: 'rgba(0, 123, 255, 0.7)',
        success: 'rgba(40, 167, 69, 0.7)',
        danger: 'rgba(220, 53, 69, 0.7)',
        warning: 'rgba(255, 193, 7, 0.7)',
        info: 'rgba(23, 162, 184, 0.7)',
        secondary: 'rgba(108, 117, 125, 0.7)',
    };
    
    const chartBorderColor = {
        primary: 'rgb(0, 123, 255)',
        success: 'rgb(40, 167, 69)',
        danger: 'rgb(220, 53, 69)',
        warning: 'rgb(255, 193, 7)',
        info: 'rgb(23, 162, 184)',
        secondary: 'rgb(108, 117, 125)',
    };
    
    // Chart 1: Rata-Rata Nilai Per Kelas
    const nilaiData = <?= $nilaiPerKelas ?? '[]' ?>;
    if (nilaiData.length > 0) {
        const ctxNilai = document.getElementById('chartNilaiPerKelas');
        if (ctxNilai) {
            new Chart(ctxNilai, {
                type: 'bar',
                data: {
                    labels: nilaiData.map(d => d.nama_kelas),
                    datasets: [{
                        label: 'Rata-Rata Nilai',
                        data: nilaiData.map(d => parseFloat(d.rata_rata) || 0),
                        backgroundColor: chartColor.primary,
                        borderColor: chartBorderColor.primary,
                        borderWidth: 1,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: { beginAtZero: true, max: 100 }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    }
    
    // Chart 2: Kehadiran Per Kelas
    const kehadiranData = <?= $kehadiranPerKelas ?? '[]' ?>;
    if (kehadiranData.length > 0) {
        const ctxKehadiran = document.getElementById('chartKehadiran');
        if (ctxKehadiran) {
            new Chart(ctxKehadiran, {
                type: 'bar',
                data: {
                    labels: kehadiranData.map(d => d.nama_kelas),
                    datasets: [{
                        label: 'Persentase Hadir',
                        data: kehadiranData.map(d => parseFloat(d.persentase_hadir) || 0),
                        backgroundColor: chartColor.success,
                        borderColor: chartBorderColor.success,
                        borderWidth: 1,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: { beginAtZero: true, max: 100 }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    }
    
    // Chart 3: Distribusi Grade
    const gradeData = <?= $distribusiGrade ?? '[]' ?>;
    if (gradeData.length > 0) {
        const ctxGrade = document.getElementById('chartDistribusiGrade');
        if (ctxGrade) {
            new Chart(ctxGrade, {
                type: 'bar',
                data: {
                    labels: gradeData.map(d => d.nama_kelas),
                    datasets: [
                        {
                            label: 'Grade A',
                            data: gradeData.map(d => d.grade_a || 0),
                            backgroundColor: 'rgba(40, 167, 69, 0.7)',
                            borderColor: 'rgb(40, 167, 69)',
                            borderWidth: 1,
                        },
                        {
                            label: 'Grade B',
                            data: gradeData.map(d => d.grade_b || 0),
                            backgroundColor: 'rgba(23, 162, 184, 0.7)',
                            borderColor: 'rgb(23, 162, 184)',
                            borderWidth: 1,
                        },
                        {
                            label: 'Grade C',
                            data: gradeData.map(d => d.grade_c || 0),
                            backgroundColor: 'rgba(255, 193, 7, 0.7)',
                            borderColor: 'rgb(255, 193, 7)',
                            borderWidth: 1,
                        },
                        {
                            label: 'Grade D',
                            data: gradeData.map(d => d.grade_d || 0),
                            backgroundColor: 'rgba(255, 152, 0, 0.7)',
                            borderColor: 'rgb(255, 152, 0)',
                            borderWidth: 1,
                        },
                        {
                            label: 'Grade E',
                            data: gradeData.map(d => d.grade_e || 0),
                            backgroundColor: 'rgba(220, 53, 69, 0.7)',
                            borderColor: 'rgb(220, 53, 69)',
                            borderWidth: 1,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        x: { stacked: false },
                        y: { stacked: false, beginAtZero: true }
                    }
                }
            });
        }
    }
    
    // Chart 4: SPP Status Per Kelas
    const sppData = <?= $sppPerKelas ?? '[]' ?>;
    if (sppData.length > 0) {
        const ctxSpp = document.getElementById('chartSpp');
        if (ctxSpp) {
            new Chart(ctxSpp, {
                type: 'bar',
                data: {
                    labels: sppData.map(d => d.nama_kelas),
                    datasets: [
                        {
                            label: 'Lunas',
                            data: sppData.map(d => d.lunas || 0),
                            backgroundColor: 'rgba(40, 167, 69, 0.7)',
                            borderColor: 'rgb(40, 167, 69)',
                            borderWidth: 1,
                        },
                        {
                            label: 'Belum Lunas',
                            data: sppData.map(d => d.belum || 0),
                            backgroundColor: 'rgba(220, 53, 69, 0.7)',
                            borderColor: 'rgb(220, 53, 69)',
                            borderWidth: 1,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }
    }
    
    // Chart 5: Tren Absensi
    const trenData = <?= $trenAbsensi ?? '[]' ?>;
    if (trenData.length > 0) {
        const ctxTren = document.getElementById('chartTrenAbsensi');
        if (ctxTren) {
            new Chart(ctxTren, {
                type: 'line',
                data: {
                    labels: trenData.map(d => d.bulan),
                    datasets: [
                        {
                            label: 'Hadir',
                            data: trenData.map(d => d.hadir || 0),
                            borderColor: 'rgb(40, 167, 69)',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            tension: 0.4,
                            fill: true,
                        },
                        {
                            label: 'Sakit',
                            data: trenData.map(d => d.sakit || 0),
                            borderColor: 'rgb(255, 193, 7)',
                            backgroundColor: 'rgba(255, 193, 7, 0.1)',
                            tension: 0.4,
                            fill: true,
                        },
                        {
                            label: 'Izin',
                            data: trenData.map(d => d.izin || 0),
                            borderColor: 'rgb(23, 162, 184)',
                            backgroundColor: 'rgba(23, 162, 184, 0.1)',
                            tension: 0.4,
                            fill: true,
                        },
                        {
                            label: 'Alpa',
                            data: trenData.map(d => d.alpa || 0),
                            borderColor: 'rgb(220, 53, 69)',
                            backgroundColor: 'rgba(220, 53, 69, 0.1)',
                            tension: 0.4,
                            fill: true,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }
    }
});
</script>
