<?php

/**
 * View: Dashboard Wali Kelas
 * Path: app/Views/wali-kelas/dashboard.php
 * Route: GET /wali-kelas/dashboard
 */

$title = $title ?? '🏠 Dashboard Wali Kelas';
$waliKelas = $waliKelas ?? null;
$siswaCount = $siswaCount ?? 0;
$absensiHariIni = $absensiHariIni ?? [];
$siswaKelas = $siswaKelas ?? [];
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="h3">
            🏠 Dashboard Wali Kelas
        </h1>
        <?php if ($waliKelas) :
            ?>
            <p class="text-muted">
                Kelas: <strong><?= htmlspecialchars($waliKelas['nama_kelas'], ENT_QUOTES) ?></strong>
                | Tingkat: <?= htmlspecialchars($waliKelas['tingkat'], ENT_QUOTES) ?>
                <?= $waliKelas['jurusan'] ? '| Jurusan: ' . htmlspecialchars($waliKelas['jurusan'], ENT_QUOTES) : '' ?>
                | Tahun: <?= htmlspecialchars($waliKelas['tahun_ajaran'], ENT_QUOTES) ?>
            </p>
            <?php
        endif; ?>
    </div>
</div>

<!-- Info Cards -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">👥 Jumlah Siswa</h5>
                <h2 class="display-6"><?= (int)$siswaCount ?></h2>
                <p class="text-muted small">di kelas ini</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">✅ Hadir Hari Ini</h5>
                <h2 class="display-6 text-success"><?= (int)($absensiHariIni['hadir'] ?? 0) ?></h2>
                <p class="text-muted small">siswa</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">🏥 Sakit</h5>
                <h2 class="display-6 text-warning"><?= (int)($absensiHariIni['sakit'] ?? 0) ?></h2>
                <p class="text-muted small">siswa</p>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">❌ Alfa</h5>
                <h2 class="display-6 text-danger"><?= (int)($absensiHariIni['alfa'] ?? 0) ?></h2>
                <p class="text-muted small">siswa</p>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <h5 class="mb-3">⚡ Aksi Cepat</h5>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= url('/wali-kelas/siswa') ?>" class="btn btn-primary">
                👥 Lihat Daftar Siswa
            </a>
            <a href="<?= url('/wali-kelas/absensi') ?>" class="btn btn-outline-primary">
                📋 Absensi Kelas
            </a>
            <a href="<?= url('/wali-kelas/nilai') ?>" class="btn btn-outline-primary">
                📊 Lihat Nilai Kelas
            </a>
        </div>
    </div>
</div>

<!-- Recent Students -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-light">
                <h5 class="mb- 0">📋 Daftar Siswa Kelas (Ringkas)</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Jenis Kelamin</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($siswaKelas)) :
                            ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    📭 Belum ada siswa di kelas ini
                                </td>
                            </tr>
                            <?php
                        else :
                            ?>
                            <?php foreach ($siswaKelas as $idx => $siswa) :
                                ?>
                                <?php $namaSiswa = (string)($siswa['nama_lengkap'] ?? $siswa['nama'] ?? ''); ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><code><?= htmlspecialchars($siswa['nis'], ENT_QUOTES) ?></code></td>
                                    <td><?= htmlspecialchars($namaSiswa, ENT_QUOTES) ?></td>
                                    <td><?= $siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                                    <td>
                                        <a href="<?= url("/wali-kelas/siswa/{$siswa['id']}") ?>" class="btn btn-sm btn-link">
                                            📄 Detail
                                        </a>
                                    </td>
                                </tr>
                                <?php
                            endforeach; ?>
                            <?php
                        endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                <a href="<?= url('/wali-kelas/siswa') ?>" class="btn btn-link btn-sm">
                    Lihat Semua Siswa →
                </a>
            </div>
        </div>
    </div>
</div>
