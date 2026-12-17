<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Layout Sidebar — Navigation Menu
 * ═══════════════════════════════════════════════════════════════════════════
 * Menu berdasarkan role user:
 * - admin: full access
 * - guru: absensi, nilai, jadwal
 * - siswa: lihat data sendiri
 * - ortu: lihat data anak
 * ═══════════════════════════════════════════════════════════════════════════
 */
$user = $_SESSION['user'] ?? null;
$userRole = $user['role'] ?? 'guest';
$userName = $user['nama'] ?? 'User';
$currentUri = $_SERVER['REQUEST_URI'] ?? '';

// Helper function untuk active menu
function isActive($path)
{
    global $currentUri;
    // Handle null/empty string properly for PHP 8.1+ strict typing
    if (empty($currentUri) || empty($path)) {
        return '';
    }
    return str_starts_with($currentUri, $path) ? 'active' : '';
}
?>

<aside id="sidebar" class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <?php if (!empty($siteSettings['logo_sekolah'] ?? '')) : ?>
                <img src="<?= htmlspecialchars(url($siteSettings['logo_sekolah']), ENT_QUOTES); ?>"
                     alt="Logo Sekolah" class="logo-img"
                     style="max-height:48px;max-width:48px;object-fit:contain;border-radius:4px;">
            <?php else : ?>
                <div class="logo-icon">🏫</div>
            <?php endif; ?>
            <h2 title="<?= htmlspecialchars($siteSettings['nama_sekolah'] ?? APP_NAME, ENT_QUOTES); ?>">
                <?= htmlspecialchars($siteSettings['nama_sekolah'] ?? APP_NAME, ENT_QUOTES); ?>
            </h2>
        </div>
    </div>
    
    <!-- Sidebar Search -->
    <div class="sidebar-search-wrapper">
        <div class="sidebar-search-box">
            <i class="fas fa-search sidebar-search-icon"></i>
            <input
                type="text"
                id="sidebar-search-input"
                class="sidebar-search-input"
                placeholder="Cari menu... (min 3 huruf)"
                autocomplete="off"
                spellcheck="false"
            >
        </div>
        <ul id="sidebar-search-results" class="sidebar-search-results" role="listbox" style="display:none;"></ul>
    </div>

    <!-- Terakhir Dibuka: tombol chip + panel floating (dibuka via klik, ditutup via klik-luar/Escape) -->
    <div id="sidebar-recent-wrapper" class="sidebar-recent-wrapper" style="display:none;">
        <button type="button" id="sidebar-recent-toggle" class="sidebar-recent-toggle"
                aria-expanded="false" aria-controls="sidebar-recent-panel">
            <i class="fas fa-clock-rotate-left"></i>
            <span>Terakhir Dibuka</span>
            <i class="fas fa-chevron-down sidebar-recent-caret"></i>
        </button>
        <div id="sidebar-recent-panel" class="sidebar-recent-panel" hidden>
            <div class="sidebar-recent-header">
                <span>Menu yang terakhir diakses</span>
            </div>
            <ul id="sidebar-recent-list" class="sidebar-recent-list"></ul>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul class="nav-list">
            <!-- Dashboard (semua role) -->
            <li class="<?= isActive('/dashboard'); ?>">
                <a href="/dashboard">
                    <i class="fas fa-gauge-high"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <?php if ($userRole === 'admin') : ?>
                <!-- Menu Admin -->
                <li class="nav-divider">Master Data</li>
                
                <li class="<?= isActive('/tahun-ajaran'); ?>">
                    <a href="/tahun-ajaran">
                        <span class="nav-icon">📅</span>
                        <span>Tahun Ajaran</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/siswa'); ?>">
                    <a href="/siswa">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Data Siswa</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/guru'); ?>">
                    <a href="/guru">
                        <i class="fas fa-chalkboard-user"></i>
                        <span>Data Guru</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/kelas'); ?>">
                    <a href="/kelas">
                        <i class="fas fa-people-group"></i>
                        <span>Kelas</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/mapel'); ?>">
                    <a href="/mapel">
                        <i class="fas fa-book"></i>
                        <span>Mata Pelajaran</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/jadwal'); ?>">
                    <a href="/jadwal">
                        <i class="fas fa-calendar-week"></i>
                        <span>Jadwal</span>
                    </a>
                </li>

                <li class="<?= isActive('/mengajar'); ?>">
                    <a href="/mengajar">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Riwayat Mengajar</span>
                <li class="<?= isActive('/struktur-organisasi'); ?>">
                    <a href="/struktur-organisasi">
                        <i class="fas fa-sitemap"></i>
                        <span>Struktur Organisasi</span>
                    </a>
                </li>

                <li class="<?= isActive('/backup'); ?>">
                    <a href="/backup">
                        <i class="fas fa-database"></i>
                        <span>Backup Data</span>
                    </a>
                </li>

                <li class="nav-divider">Akademik</li>
                
                <li class="<?= isActive('/absensi') && !isActive('/absensi/perangkat-scan') && !isActive('/absensi/jadwal-piket') && !isActive('/absensi/kartu-qr') ? 'active' : ''; ?>">
                    <a href="/absensi">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Absensi</span>
                    </a>
                </li>

                <li class="<?= isActive('/absensi/perangkat-scan'); ?>">
                    <a href="/absensi/perangkat-scan" style="padding-left:2.2rem">
                        <i class="fas fa-mobile-alt"></i>
                        <span>↳ Perangkat Scan</span>
                    </a>
                </li>

                <li class="<?= isActive('/absensi/jadwal-piket'); ?>">
                    <a href="/absensi/jadwal-piket" style="padding-left:2.2rem">
                        <i class="fas fa-user-clock"></i>
                        <span>↳ Jadwal Piket</span>
                    </a>
                </li>

                <li class="<?= isActive('/absensi/kartu-qr'); ?>">
                    <a href="/absensi/kartu-qr" style="padding-left:2.2rem">
                        <i class="fas fa-id-card"></i>
                        <span>↳ Kartu QR</span>
                    </a>
                </li>

                <li class="<?= isActive('/nilai'); ?>">
                    <a href="/nilai">
                        <i class="fas fa-award"></i>
                        <span>Nilai</span>
                    </a>
                </li>
                
                <li class="nav-divider">E-Learning</li>
                
                <li class="<?= isActive('/e-learning'); ?>">
                    <a href="/e-learning">
                        <i class="fas fa-book-open"></i>
                        <span>E-Learning</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/forum'); ?>">
                    <a href="/forum">
                        <i class="fas fa-comments"></i>
                        <span>Forum Diskusi</span>
                    </a>
                </li>

                <li class="<?= isActive('/admin/google-classroom'); ?>">
                    <a href="/admin/google-classroom">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Integrasi Google Classroom</span>
                    </a>
                </li>
                
                <li class="nav-divider">Sarana &amp; Aset</li>

                <li class="<?= isActive('/inventaris'); ?>">
                    <a href="/inventaris">
                        <i class="fas fa-boxes-stacked"></i>
                        <span>Inventaris</span>
                    </a>
                </li>

                <li class="<?= isActive('/pemeliharaan'); ?>">
                    <a href="/pemeliharaan">
                        <i class="fas fa-hammer-wrench"></i>
                        <span>Pemeliharaan & Perbaikan</span>
                    </a>
                </li>

                <li class="<?= isActive('/peminjaman'); ?>">
                    <a href="/peminjaman">
                        <i class="fas fa-handshake"></i>
                        <span>Peminjaman Aset</span>
                    </a>
                </li>

                <li class="nav-divider">Keuangan</li>
                
                <li class="<?= isActive('/spp'); ?>">
                    <a href="/spp">
                        <i class="fas fa-credit-card"></i>
                        <span>SPP</span>
                    </a>
                </li>
                
                <li class="nav-divider">PPDB (Penerimaan Siswa Baru)</li>
                
                <li class="<?= isActive('/admin/ppdb/panitia'); ?>">
                    <a href="/admin/ppdb/panitia">
                        <i class="fas fa-user-tie"></i>
                        <span>Panitia PPDB</span>
                    </a>
                </li>

                <li class="<?= isActive('/admin/ppdb/calon-siswa'); ?>">
                    <a href="/admin/ppdb/calon-siswa">
                        <i class="fas fa-users"></i>
                        <span>Data Pendaftar</span>
                    </a>
                </li>

                <li class="<?= isActive('/admin/ppdb/dashboard'); ?>">
                    <a href="/admin/ppdb/dashboard">
                        <i class="fas fa-chart-pie"></i>
                        <span>Dashboard Analitik</span>
                    </a>
                </li>

                <li class="<?= isActive('/admin/ppdb'); ?>">
                    <a href="/admin/ppdb/seleksi">
                        <i class="fas fa-user-graduate"></i>
                        <span>Manajemen PPDB</span>
                    </a>
                </li>

                <li class="<?= isActive('/admin/ppdb/seleksi'); ?>">
                    <a href="/admin/ppdb/seleksi" style="padding-left:2.2rem">
                        <i class="fas fa-list-check"></i>
                        <span>↳ Periode Seleksi</span>
                    </a>
                </li>
                
                <li class="nav-divider">Lainnya</li>
                
                <li class="<?= isActive('/pengumuman'); ?>">
                    <a href="/pengumuman">
                        <i class="fas fa-bullhorn"></i>
                        <span>Pengumuman</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/kalender-akademik'); ?>">
                    <a href="/kalender-akademik">
                        <span class="nav-icon">📅</span>
                        <span>Kalender Akademik</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/laporan'); ?>">
                    <a href="/laporan">
                        <i class="fas fa-chart-line"></i>
                        <span>Laporan</span>
                    </a>
                </li>
                
                <li class="nav-divider">Sistem</li>
                
                <li class="<?= isActive('/manajemen-user'); ?>">
                    <a href="/manajemen-user">
                        <span class="nav-icon">👥</span>
                        <span>Manajemen User</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/gudang'); ?>">
                    <a href="/gudang">
                        <span class="nav-icon">🗑️</span>
                        <span>Gudang (Recycle Bin)</span>
                    </a>
                </li>

                <li class="<?= isActive('/pengaturan'); ?>">
                    <a href="/pengaturan">
                        <i class="fas fa-cog"></i>
                        <span>Pengaturan Website</span>
                    </a>
                </li>

                <li class="<?= isActive('/admin/pengaturan-komunikasi'); ?>">
                    <a href="/admin/pengaturan-komunikasi">
                        <span class="nav-icon">📡</span>
                        <span>Pengaturan Komunikasi</span>
                    </a>
                </li>

                <li class="<?= isActive('/sistem/info'); ?>">
                    <a href="/sistem/info">
                        <i class="fas fa-server"></i>
                        <span>Informasi Sistem</span>
                    </a>
                </li>

                <li class="<?= isActive('/activity-log'); ?>">
                    <a href="/activity-log">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Log Aktivitas</span>
                    </a>
                </li>
                
            <?php elseif ($userRole === 'guru') : ?>
                <!-- Menu Guru -->
                <?php if ($isWaliKelas) : ?>
                    <li class="nav-divider">Wali Kelas</li>
                    
                    <li class="<?= isActive('/wali-kelas'); ?>">
                        <a href="/wali-kelas/dashboard">
                            <i class="fas fa-chalkboard-user"></i>
                            <span>Wali Kelas</span>
                        </a>
                    </li>

                    <li class="<?= isActive('/wali-kelas/kenaikan'); ?>">
                        <a href="/wali-kelas/kenaikan">
                            <i class="fas fa-user-graduate"></i>
                            <span>Kenaikan Kelas</span>
                        </a>
                    </li>
                <?php endif; ?>
                
                <li class="nav-divider">Akademik</li>
                
                <li class="<?= isActive('/jadwal'); ?>">
                    <a href="/jadwal">
                        <i class="fas fa-calendar-week"></i>
                        <span>Jadwal Mengajar</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/mengajar'); ?>">
                    <a href="/mengajar">
                        <i class="fas fa-clipboard-list"></i>
                        <span>Riwayat Mengajar</span>
                <li class="<?= isActive('/struktur-organisasi'); ?>">
                    <a href="/struktur-organisasi">
                        <i class="fas fa-sitemap"></i>
                        <span>Struktur Organisasi</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/absensi'); ?>">
                    <a href="/absensi">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Absensi Kelas</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/nilai'); ?>">
                    <a href="/nilai">
                        <i class="fas fa-award"></i>
                        <span>Input Nilai</span>
                    </a>
                </li>

                <li class="<?= isActive('/e-learning'); ?>">
                    <a href="/e-learning">
                        <i class="fas fa-book-open"></i>
                        <span>E-Learning</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/forum'); ?>">
                    <a href="/forum">
                        <i class="fas fa-comments"></i>
                        <span>Forum Diskusi</span>
                    </a>
                </li>
                
                <li class="nav-divider">Informasi</li>
                
                <li class="<?= isActive('/pengumuman'); ?>">
                    <a href="/pengumuman">
                        <i class="fas fa-bullhorn"></i>
                        <span>Pengumuman</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/laporan'); ?>">
                    <a href="/laporan">
                        <i class="fas fa-chart-line"></i>
                        <span>Laporan</span>
                    </a>
                </li>
                
                <?php
                // Status panitia disinkronkan di Controller::view; view tidak query DB.
                $isPanitiaSession = ($_SESSION['user']['ppdb_role'] ?? '') === 'panitia_ppdb';

$_ppdbAccessIsPanitia = $isPanitiaSession;
include APP_PATH . '/Views/partials/ppdb_access_state.php';
?>
                <li class="nav-divider"><?= $isPanitiaSession ? 'PPDB (Panitia)' : 'PPDB (Terbatas)'; ?></li>

                <li class="<?= $isPanitiaSession && isActive('/admin/ppdb/calon-siswa') ? 'active' : ''; ?>">
                    <a href="<?= $isPanitiaSession ? '/admin/ppdb/calon-siswa' : '#'; ?>"
                       <?= $isPanitiaSession ? '' : 'aria-disabled="true" tabindex="-1" style="opacity:.65;pointer-events:none;" title="' . htmlspecialchars($_ppdbAccessLockTitle, ENT_QUOTES, 'UTF-8') . '"'; ?>>
                        <i class="<?= $isPanitiaSession ? 'fas fa-users' : 'fas fa-lock'; ?>"></i>
                        <span>Data Pendaftar<?= $isPanitiaSession ? '' : ' (Panitia)'; ?></span>
                    </a>
                </li>

                <li class="<?= $isPanitiaSession && isActive('/admin/ppdb/dashboard') ? 'active' : ''; ?>">
                    <a href="<?= $isPanitiaSession ? '/admin/ppdb/dashboard' : '#'; ?>"
                       <?= $isPanitiaSession ? '' : 'aria-disabled="true" tabindex="-1" style="opacity:.65;pointer-events:none;" title="' . htmlspecialchars($_ppdbAccessLockTitle, ENT_QUOTES, 'UTF-8') . '"'; ?>>
                        <i class="<?= $isPanitiaSession ? 'fas fa-chart-pie' : 'fas fa-lock'; ?>"></i>
                        <span>Dashboard Analitik<?= $isPanitiaSession ? '' : ' (Panitia)'; ?></span>
                    </a>
                </li>

                <li class="<?= $isPanitiaSession && isActive('/admin/ppdb/seleksi') ? 'active' : ''; ?>">
                    <a href="<?= $isPanitiaSession ? '/admin/ppdb/seleksi' : '#'; ?>"
                       <?= $isPanitiaSession ? '' : 'aria-disabled="true" tabindex="-1" style="opacity:.65;pointer-events:none;" title="' . htmlspecialchars($_ppdbAccessLockTitle, ENT_QUOTES, 'UTF-8') . '"'; ?>>
                        <i class="<?= $isPanitiaSession ? 'fas fa-list-check' : 'fas fa-lock'; ?>"></i>
                        <span>Periode Seleksi<?= $isPanitiaSession ? '' : ' (Panitia)'; ?></span>
                    </a>
                </li>

                <li class="<?= $isPanitiaSession && isActive('/admin/ppdb/nilai') ? 'active' : ''; ?>">
                    <a href="<?= $isPanitiaSession ? '/admin/ppdb/nilai' : '#'; ?>"
                       <?= $isPanitiaSession ? '' : 'aria-disabled="true" tabindex="-1" style="opacity:.65;pointer-events:none;" title="' . htmlspecialchars($_ppdbAccessLockTitle, ENT_QUOTES, 'UTF-8') . '"'; ?>>
                        <i class="<?= $isPanitiaSession ? 'fas fa-clipboard-check' : 'fas fa-lock'; ?>"></i>
                        <span>Input Nilai PPDB<?= $isPanitiaSession ? '' : ' (Panitia)'; ?></span>
                    </a>
                </li>

                <li class="<?= $isPanitiaSession && isActive('/admin/ppdb/prestasi') ? 'active' : ''; ?>">
                    <a href="<?= $isPanitiaSession ? '/admin/ppdb/prestasi' : '#'; ?>"
                       <?= $isPanitiaSession ? '' : 'aria-disabled="true" tabindex="-1" style="opacity:.65;pointer-events:none;" title="' . htmlspecialchars($_ppdbAccessLockTitle, ENT_QUOTES, 'UTF-8') . '"'; ?>>
                        <i class="<?= $isPanitiaSession ? 'fas fa-award' : 'fas fa-lock'; ?>"></i>
                        <span>Nilai Prestasi PPDB<?= $isPanitiaSession ? '' : ' (Panitia)'; ?></span>
                    </a>
                </li>

                <?php if (!$isPanitiaSession): ?>
                    <li>
                        <a href="#" aria-disabled="true" tabindex="-1" style="opacity:.8;pointer-events:none;">
                            <i class="fas fa-info-circle text-warning"></i>
                            <span><?= htmlspecialchars($_ppdbAccessInfoText, ENT_QUOTES, 'UTF-8'); ?></span>
                        </a>
                    </li>
                <?php endif; ?>
                
            <?php elseif ($userRole === 'siswa') : ?>
                <!-- Menu Siswa -->
                <li class="nav-divider">Data Saya</li>
                
                <li class="<?= isActive('/jadwal'); ?>">
                    <a href="/jadwal">
                        <i class="fas fa-calendar-week"></i>
                        <span>Jadwal Pelajaran</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/struktur-organisasi'); ?>">
                    <a href="/struktur-organisasi">
                        <i class="fas fa-sitemap"></i>
                        <span>Struktur Organisasi</span>
                    </a>
                </li>
                <li class="<?= isActive('/nilai'); ?>">
                    <a href="/nilai/saya">
                        <i class="fas fa-award"></i>
                        <span>Nilai Saya</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/absensi'); ?>">
                    <a href="/absensi">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Kehadiran Saya</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/spp'); ?>">
                    <a href="/spp">
                        <i class="fas fa-credit-card"></i>
                        <span>Pembayaran SPP</span>
                    </a>
                </li>

                <li class="<?= isActive('/e-learning'); ?>">
                    <a href="/e-learning">
                        <i class="fas fa-book-open"></i>
                        <span>E-Learning</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/forum'); ?>">
                    <a href="/forum">
                        <i class="fas fa-comments"></i>
                        <span>Forum Diskusi</span>
                    </a>
                </li>
                
                <li class="nav-divider">Informasi</li>
                
                <li class="<?= isActive('/pengumuman'); ?>">
                    <a href="/pengumuman">
                        <i class="fas fa-bullhorn"></i>
                        <span>Pengumuman</span>
                    </a>
                </li>
                
            <?php elseif ($userRole === 'ortu') : ?>
                <!-- Menu Orang Tua -->
                <li class="nav-divider">Data Anak</li>
                
                <li class="<?= isActive('/jadwal'); ?>">
                    <a href="/jadwal">
                        <i class="fas fa-calendar-week"></i>
                        <span>Jadwal Pelajaran</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/struktur-organisasi'); ?>">
                    <a href="/struktur-organisasi">
                        <i class="fas fa-sitemap"></i>
                        <span>Struktur Organisasi</span>
                    </a>
                </li>
                <li class="<?= isActive('/nilai'); ?>">
                    <a href="/nilai/saya">
                        <i class="fas fa-award"></i>
                        <span>Nilai Anak</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/absensi'); ?>">
                    <a href="/absensi">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Kehadiran Anak</span>
                    </a>
                </li>
                
                <li class="<?= isActive('/spp'); ?>">
                    <a href="/spp">
                        <i class="fas fa-credit-card"></i>
                        <span>Tagihan SPP</span>
                    </a>
                </li>
                
                <li class="nav-divider">Informasi</li>
                
                <li class="<?= isActive('/pengumuman'); ?>">
                    <a href="/pengumuman">
                        <i class="fas fa-bullhorn"></i>
                        <span>Pengumuman</span>
                    </a>
                </li>
            
            <?php elseif ($userRole === 'calon' || $userRole === 'calon_siswa') : ?>
                <!-- Menu Calon Siswa (Peserta PPDB) -->
                <li class="nav-divider">PPDB</li>

                <li class="<?= isActive('/ppdb') && !isActive('/ppdb/dashboard') && !isActive('/ppdb/dokumen') && !isActive('/ppdb/pengumuman') ? 'active' : ''; ?>">
                    <a href="<?= url('/ppdb'); ?>">
                        <i class="fas fa-home"></i>
                        <span>Home</span>
                    </a>
                </li>

                <li class="<?= isActive('/ppdb/dashboard'); ?>">
                    <a href="<?= url('/ppdb/dashboard'); ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="<?= isActive('/ppdb/dokumen'); ?>">
                    <a href="<?= url('/ppdb/dokumen'); ?>">
                        <i class="fas fa-file-upload"></i>
                        <span>Dokumen Persyaratan</span>
                    </a>
                </li>

                <li class="<?= isActive('/ppdb/pengumuman'); ?>">
                    <a href="<?= url('/ppdb/pengumuman'); ?>">
                        <i class="fas fa-bell"></i>
                        <span>Pengumuman</span>
                    </a>
                </li>

            <?php endif; ?>
            <?php if ($userRole !== 'calon_siswa' && $userRole !== 'calon'): ?>
            <li class="<?= isActive('/pesan'); ?>">
                <a href="/pesan">
                    <i class="fas fa-comments"></i>
                    <span>Pesan</span>
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Akun (semua role) -->
            <li class="nav-divider">Akun</li>
            
            <li class="<?= isActive('/profil'); ?>">
                <a href="/profil">
                    <i class="fas fa-user"></i>
                    <span>Profil Saya</span>
                </a>
            </li>
            
            <?php if ($userRole !== 'calon_siswa' && $userRole !== 'calon'): ?>
            <li class="<?= isActive('/profil/ubah-email'); ?>">
                <a href="/profil/ubah-email">
                    <span class="nav-icon">✉️</span>
                    <span>Ubah Email</span>
                </a>
            </li>
            
            <li class="<?= isActive('/profil/ubah-password'); ?>">
                <a href="/profil/ubah-password">
                    <span class="nav-icon">🔐</span>
                    <span>Ubah Password</span>
                </a>
            </li>

            <li class="<?= isActive('/pengaturan-notifikasi'); ?>">
                <a href="/pengaturan-notifikasi">
                    <span class="nav-icon">🔔</span>
                    <span>Pengaturan Notifikasi</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>
    
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <?= strtoupper(substr($userName, 0, 1)); ?>
            </div>
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($userName); ?></div>
                <div class="user-role"><?= htmlspecialchars(ucfirst($userRole)); ?></div>
            </div>
        </div>
        <a href="<?= ($userRole ?? '') === 'calon_siswa' ? url('/ppdb/logout') : url('/logout'); ?>" class="btn-logout" title="Logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Keluar</span>
        </a>
    </div>
</aside>
