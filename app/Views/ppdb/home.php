<?php
/**
 * View: Beranda Publik PPDB
 * Path: app/Views/ppdb/home.php
 */
?>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center ppdb-home-wrap">
        <div class="col-lg-11 col-xl-10">
            <section class="ppdb-home-hero mb-4">
                <div class="ppdb-home-hero-content">
                    <span class="ppdb-home-hero-tag">Beranda Resmi PPDB</span>
                    <h1 class="ppdb-home-hero-title">Penerimaan Peserta Didik Baru</h1>
                    <p class="ppdb-home-hero-subtitle">
                        Informasi tahapan seleksi, persyaratan pendaftaran, dan akses cepat untuk daftar atau login calon siswa.
                    </p>

                    <div class="ppdb-home-cta-group">
                        <a href="<?= url('/ppdb/daftar'); ?>" class="btn btn-primary btn-lg">
                            Daftar PPDB
                        </a>
                        <a href="<?= url('/ppdb/login'); ?>" class="btn btn-outline-primary btn-lg">
                            Login Calon Siswa
                        </a>
                        <a href="<?= url('/ppdb/pengumuman'); ?>" class="btn btn-outline-secondary btn-lg">
                            Lihat Pengumuman
                        </a>
                    </div>
                </div>
            </section>

            <?php if ($registrationOpen && !empty($seleksiAktif)): ?>
            <div class="alert alert-success ppdb-home-alert mb-4">
                <strong>Pendaftaran sedang dibuka.</strong>
                Periode aktif:
                <strong><?= htmlspecialchars((string) ($seleksiAktif['nama'] ?? 'Periode Seleksi'), ENT_QUOTES, 'UTF-8'); ?></strong>
                (<?= htmlspecialchars(date('d M Y', strtotime((string) ($seleksiAktif['tanggal_mulai'] ?? 'now'))), ENT_QUOTES, 'UTF-8'); ?>
                - <?= htmlspecialchars(date('d M Y', strtotime((string) ($seleksiAktif['tanggal_selesai'] ?? 'now'))), ENT_QUOTES, 'UTF-8'); ?>).
            </div>
            <?php else: ?>
            <div class="alert alert-warning ppdb-home-alert mb-4">
                <strong>Pendaftaran belum dibuka.</strong>
                <?= htmlspecialchars((string) ($registrationInfoMessage ?? 'Periode berikutnya belum tersedia.'), ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>

            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-0">Tahapan Seleksi</h2>
                </div>
                <div class="card-body ppdb-home-stage-grid">
                    <article class="ppdb-home-stage-card">
                        <p class="ppdb-home-stage-index">Tahap 1</p>
                        <h3 class="ppdb-home-stage-title">Prestasi</h3>
                        <p class="ppdb-home-stage-percent">Kebutuhan 35%</p>
                        <p class="mb-0">Seleksi berdasarkan nilai prestasi/rekam jejak prestasi yang diverifikasi panitia.</p>
                    </article>

                    <article class="ppdb-home-stage-card">
                        <p class="ppdb-home-stage-index">Tahap 2</p>
                        <h3 class="ppdb-home-stage-title">Mandiri</h3>
                        <p class="ppdb-home-stage-percent">Kebutuhan 40%</p>
                        <p class="mb-0">Seleksi berdasarkan hasil tes seleksi.</p>
                    </article>

                    <article class="ppdb-home-stage-card">
                        <p class="ppdb-home-stage-index">Tahap 3</p>
                        <h3 class="ppdb-home-stage-title">Afirmasi</h3>
                        <p class="ppdb-home-stage-percent">Kebutuhan 25%</p>
                        <p class="mb-0">Seleksi untuk calon siswa kurang mampu berdasarkan berkas bukti tidak mampu dan hasil tes.</p>
                    </article>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-0">Aturan Domisili Tiap Tahap</h2>
                </div>
                <div class="card-body">
                    <ul class="mb-0 ps-3">
                        <li>Tahap Prestasi: minimal 90% diterima dari domisili dalam radius 15 km dari sekolah.</li>
                        <li>Tahap Mandiri: minimal 90% diterima dari domisili dalam radius 15 km dari sekolah.</li>
                        <li>Tahap Afirmasi: dikecualikan dari pengetatan domisili.</li>
                    </ul>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-0">Syarat Pendaftaran Utama</h2>
                </div>
                <div class="card-body">
                    <ul class="mb-0 ps-3 ppdb-home-requirements-list">
                        <li>Email aktif untuk verifikasi akun.</li>
                        <li>Data identitas calon siswa diisi lengkap dan valid.</li>
                        <li>Unggah berkas wajib: ijazah, akta kelahiran, rapor, KK, dan KTP orang tua/wali.</li>
                        <li>Khusus tahap afirmasi, siapkan berkas bukti tidak mampu yang sah.</li>
                        <li>Pastikan titik domisili diisi benar saat pendaftaran.</li>
                    </ul>
                </div>
            </div>

            <div class="card ppdb-home-footer-cta">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h5 mb-1">Siap mendaftar?</h2>
                        <p class="mb-0 text-muted">Lengkapi data dan dokumen sejak awal agar proses seleksi lebih cepat.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= url('/ppdb/daftar'); ?>" class="btn btn-primary">Mulai Pendaftaran</a>
                        <a href="<?= url('/ppdb/login'); ?>" class="btn btn-outline-primary">Masuk Akun PPDB</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
