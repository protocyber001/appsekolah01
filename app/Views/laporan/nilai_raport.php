<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="mb-3">
        <a href="<?= url('/laporan/nilai?' . http_build_query([
            'tahun_ajaran_id' => $filter['tahun_ajaran_id'],
            'kelas_id' => $filter['kelas_id'],
            'mapel_id' => $filter['mapel_id']
        ])) ?>" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">📄 Raport Siswa</h1>
    </div>

    <!-- Info Siswa -->
    <div class="row mb-3">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-2"><strong>NIS:</strong> <code><?= htmlspecialchars($siswa['nis'] ?? '', ENT_QUOTES) ?></code></p>
                            <p class="mb-0"><strong>Nama:</strong> <?= htmlspecialchars($siswa['nama_lengkap'] ?? '', ENT_QUOTES) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Tanggal Lahir:</strong> <?= !empty($siswa['tanggal_lahir']) ? date('d M Y', strtotime($siswa['tanggal_lahir'])) : '-' ?></p>
                            <p class="mb-0"><strong>Jenis Kelamin:</strong> <?= ($siswa['jenis_kelamin'] === 'L') ? 'Laki-laki' : (($siswa['jenis_kelamin'] === 'P') ? 'Perempuan' : '-') ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card bg-primary text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">Rata-rata Semua Mapel</h6>
                    <h2 class="mb-0"><?= number_format((float)($stats['rata_semua'] ?? 0), 1, ',', '.') ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik -->
    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">Total Mapel</h6>
                    <h3 class="mb-0 text-info"><?= (int)($stats['total_mapel'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">✅ Lulus KKM</h6>
                    <h3 class="mb-0 text-success"><?= (int)($stats['lulus_count'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">❌ Tidak Lulus</h6>
                    <h3 class="mb-0 text-danger"><?= (int)($stats['tidak_lulus_count'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">🖨️ Opsi</h6>
                    <div class="btn-group btn-group-sm mt-2" role="group">
                        <button type="button" class="btn btn-outline-primary" onclick="window.print()" title="Print Raport">
                            🖨️
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active tab-btn" id="tab-mapel" data-target="mapel">
                📚 Per Mata Pelajaran
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link tab-btn" id="tab-tahun" data-target="tahun">
                📅 Per Tahun Ajaran
            </button>
        </li>
    </ul>

    <!-- Tab 1: Per Mata Pelajaran -->
    <div class="tab-content active" id="content-mapel">
        <?php if (empty($raport)) : ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <h5 class="alert-heading">⚠️ Data Raport Kosong</h5>
                <p class="mb-0">
                    Siswa <strong><?= htmlspecialchars($siswa['nama_lengkap'] ?? '', ENT_QUOTES) ?></strong> 
                    belum memiliki data nilai. Silakan input nilai terlebih dahulu di modul Nilai.
                </p>
                <hr>
                <a href="<?= url('/nilai') ?>" class="btn btn-sm btn-primary">📝 Input Nilai</a>
            </div>
        <?php else : ?>
        <div class="table-responsive card shadow-sm">
            <table class="table table-hover mb-0">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th>Mata Pelajaran</th>
                        <th class="text-center">UH</th>
                        <th class="text-center">UTS</th>
                        <th class="text-center">UAS</th>
                        <th class="text-center">Tugas</th>
                        <th class="text-center">Praktik</th>
                        <th class="text-center">Rata-rata</th>
                        <th class="text-center">KKM</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($raport)) : ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                Tidak ada data raport untuk siswa ini.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($raportByMapel as $mapelNama => $nilai) : ?>
                            <?php $nilaiFirst = $nilai[0]; ?>
                            <tr <?= !$nilaiFirst['lulus'] ? 'class="table-danger"' : '' ?>>
                                <td>
                                    <strong><?= htmlspecialchars($mapelNama, ENT_QUOTES) ?></strong><br>
                                    <small class="text-muted"><?= htmlspecialchars($nilaiFirst['tahun'], ENT_QUOTES) ?> - Semester <?= htmlspecialchars($nilaiFirst['semester'], ENT_QUOTES) ?></small>
                                </td>
                                <td class="text-center nilai-cell">
                                    <?php $uh = (float)($nilaiFirst['nilai_uh'] ?? 0); ?>
                                    <span><?= $uh > 0 ? number_format($uh, 2, ',', '.') : '-' ?></span>
                                </td>
                                <td class="text-center nilai-cell">
                                    <?php $uts = (float)($nilaiFirst['nilai_uts'] ?? 0); ?>
                                    <span><?= $uts > 0 ? number_format($uts, 2, ',', '.') : '-' ?></span>
                                </td>
                                <td class="text-center nilai-cell">
                                    <?php $uas = (float)($nilaiFirst['nilai_uas'] ?? 0); ?>
                                    <span><?= $uas > 0 ? number_format($uas, 2, ',', '.') : '-' ?></span>
                                </td>
                                <td class="text-center nilai-cell">
                                    <?php $tugas = (float)($nilaiFirst['nilai_tugas'] ?? 0); ?>
                                    <span><?= $tugas > 0 ? number_format($tugas, 2, ',', '.') : '-' ?></span>
                                </td>
                                <td class="text-center nilai-cell">
                                    <?php $praktik = (float)($nilaiFirst['nilai_praktik'] ?? 0); ?>
                                    <span><?= $praktik > 0 ? number_format($praktik, 2, ',', '.') : '-' ?></span>
                                </td>
                                <td class="text-center nilai-cell fw-bold">
                                    <?php
                                        $rata = (float)($nilaiFirst['nilai_rata'] ?? 0);
                                        $class = '';
                                    if ($rata >= 85) {
                                        $class = 'text-success';
                                    } elseif ($rata >= 70) {
                                        $class = 'text-warning';
                                    } elseif ($rata > 0) {
                                        $class = 'text-danger';
                                    }
                                    ?>
                                    <span class="<?= $class ?>"><?= number_format($rata, 1, ',', '.') ?></span>
                                </td>
                                <td class="text-center">
                                    <span><?= (int)($nilaiFirst['kkm'] ?? 0) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $nilaiFirst['lulus'] ? 'bg-success' : 'bg-danger' ?>">
                                        <?= $nilaiFirst['lulus'] ? '✅ Lulus' : '❌ Tidak Lulus' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Tab 2: Per Tahun Ajaran -->
    <div class="tab-content" id="content-tahun">
        <?php if (empty($raport)) : ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <h5 class="alert-heading">⚠️ Data Raport Kosong</h5>
                <p class="mb-0">
                    Siswa <strong><?= htmlspecialchars($siswa['nama_lengkap'] ?? '', ENT_QUOTES) ?></strong> 
                    belum memiliki data nilai. Silakan input nilai terlebih dahulu di modul Nilai.
                </p>
                <hr>
                <a href="<?= url('/nilai') ?>" class="btn btn-sm btn-primary">📝 Input Nilai</a>
            </div>
        <?php else : ?>
        <div class="table-responsive card shadow-sm">
            <table class="table table-hover mb-0">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th>Tahun Ajaran</th>
                        <th>Mata Pelajaran</th>
                        <th class="text-center">Nilai UH</th>
                        <th class="text-center">Nilai UTS</th>
                        <th class="text-center">Nilai UAS</th>
                        <th class="text-center">Nilai Tugas</th>
                        <th class="text-center">Nilai Praktik</th>
                        <th class="text-center">Rata-rata</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($raportByTahun)) : ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                Tidak ada data raport untuk tahun ajaran ini.
                            </td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($raportByTahun as $tahunKey => $nilaiList) : ?>
                            <?php $firstItem = $nilaiList[0]; ?>
                            <tr class="table-primary fw-bold">
                                <td colspan="9">
                                    📅 <?= htmlspecialchars($firstItem['tahun'], ENT_QUOTES) ?> - Semester <?= htmlspecialchars($firstItem['semester'], ENT_QUOTES) ?>
                                </td>
                            </tr>
                            <?php foreach ($nilaiList as $item) : ?>
                                <tr <?= !$item['lulus'] ? 'class="table-warning"' : '' ?>>
                                    <td></td>
                                    <td><?= htmlspecialchars($item['nama_mapel'], ENT_QUOTES) ?></td>
                                    <td class="text-center nilai-cell">
                                        <?php $uh = (float)($item['nilai_uh'] ?? 0); ?>
                                        <?= $uh > 0 ? number_format($uh, 2, ',', '.') : '-' ?>
                                    </td>
                                    <td class="text-center nilai-cell">
                                        <?php $uts = (float)($item['nilai_uts'] ?? 0); ?>
                                        <?= $uts > 0 ? number_format($uts, 2, ',', '.') : '-' ?>
                                    </td>
                                    <td class="text-center nilai-cell">
                                        <?php $uas = (float)($item['nilai_uas'] ?? 0); ?>
                                        <?= $uas > 0 ? number_format($uas, 2, ',', '.') : '-' ?>
                                    </td>
                                    <td class="text-center nilai-cell">
                                        <?php $tugas = (float)($item['nilai_tugas'] ?? 0); ?>
                                        <?= $tugas > 0 ? number_format($tugas, 2, ',', '.') : '-' ?>
                                    </td>
                                    <td class="text-center nilai-cell">
                                        <?php $praktik = (float)($item['nilai_praktik'] ?? 0); ?>
                                        <?= $praktik > 0 ? number_format($praktik, 2, ',', '.') : '-' ?>
                                    </td>
                                    <td class="text-center nilai-cell fw-bold">
                                        <?php $rata = (float)($item['nilai_rata'] ?? 0); ?>
                                        <span class="<?= $rata >= 70 ? 'text-success' : 'text-danger' ?>">
                                            <?= number_format($rata, 1, ',', '.') ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $item['lulus'] ? 'bg-success' : 'bg-danger' ?>">
                                            <?= $item['lulus'] ? '✅' : '❌' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<style>
    .tab-btn {
        background: none;
        border: 1px solid #dee2e6;
        cursor: pointer;
        padding: 0.5rem 1rem;
        border-radius: 0.25rem 0.25rem 0 0;
    }
    .tab-btn.active {
        background: #fff;
        border-bottom-color: #fff;
        font-weight: 600;
    }
    /* semua panel sembunyi by default */
    .tab-content {
        display: none !important;
    }
    /* hanya panel aktif yang tampil */
    .tab-content.active {
        display: block !important;
    }
    
    @media print {
        .btn, .nav-tabs, .container-fluid > .mb-3, .row.mb-3 {
            display: none !important;
        }
        body {
            margin: 0;
            padding: 10mm;
        }
        .table {
            font-size: 11px;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.tab-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = this.dataset.target;
                document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
                document.querySelectorAll('.tab-content').forEach(function (c) { c.classList.remove('active'); });
                this.classList.add('active');
                var el = document.getElementById('content-' + target);
                if (el) { el.classList.add('active'); }
            });
        });
    });
</script>

<?php require_once ROOT_PATH . '/app/Views/layouts/footer.php'; ?>
