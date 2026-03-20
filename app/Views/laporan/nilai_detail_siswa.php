<div class="container mt-4">
    <!-- Header & Breadcrumb -->
    <div class="mb-3">
        <a href="<?= url('/laporan/nilai') ?>" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">👤 Detail Nilai Siswa</h1>
    </div>

    <!-- Student Card -->
    <div class="card shadow-sm mb-3">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">📋 Data Siswa</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-2">
                        <strong>Nama:</strong> <?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES) ?>
                    </p>
                    <p class="mb-2">
                        <strong>NIS:</strong> <code><?= htmlspecialchars($siswa['nis'], ENT_QUOTES) ?></code>
                    </p>
                    <p class="mb-0">
                        <strong>Jenis Kelamin:</strong> 
                        <?php
                            $jk = $siswa['jenis_kelamin'] ?? '';
                            echo $jk === 'L' ? '🧑‍🦱 Laki-laki' : ($jk === 'P' ? '👩 Perempuan' : '-');
                        ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <p class="mb-2">
                        <strong>Tanggal Lahir:</strong> 
                        <?= !empty($siswa['tanggal_lahir']) ? date('d M Y', strtotime($siswa['tanggal_lahir'])) : '-' ?>
                    </p>
                    <p class="mb-0">
                        <strong>Kelas:</strong> <?= htmlspecialchars(!empty($waliKelas) && !empty($waliKelas['nama_kelas']) ? $waliKelas['nama_kelas'] : '-', ENT_QUOTES) ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Overall Statistics -->
    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <div class="card bg-info text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">📚 Total Mapel</h6>
                    <h2 class="mb-0"><?= (int)$allStats['total_mapel_all'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-primary text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">📊 Rata-rata</h6>
                    <h2 class="mb-0"><?= number_format((float)($allStats['rata_semua'] ?? 0), 1, ',', '.') ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">✅ Lulus</h6>
                    <h2 class="mb-0"><?= (int)$allStats['lulus_all'] ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">❌ Tidak Lulus</h6>
                    <h2 class="mb-0"><?= (int)$allStats['tidak_lulus_all'] ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Nilai per Semester -->
    <?php if (empty($nilaiHistory)) : ?>
        <div class="card border-warning shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                <div style="font-size:3rem">📭</div>
                <h5 class="mt-3">Belum Ada Data Nilai</h5>
                <p class="mb-0">Siswa ini belum memiliki data nilai di kelas ini.</p>
            </div>
        </div>
    <?php else : ?>
        <?php foreach ($semesterList as $tahunKey) : ?>
            <?php $tahunData = $historyByTahun[$tahunKey]; ?>
            <?php $tahunStats = $stats[$tahunKey]; ?>
            
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-light">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            📅 <?= htmlspecialchars($tahunData['tahun'], ENT_QUOTES) ?> — 
                            Semester <?= htmlspecialchars($tahunData['semester'], ENT_QUOTES) ?>
                        </h5>
                        <span class="badge bg-info">
                            Rata-rata: <?= number_format((float)($tahunStats['rata_rata'] ?? 0), 1, ',', '.') ?>
                        </span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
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
                            <?php foreach ($tahunData['nilaiList'] as $idx => $nilai) : ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($nilai['nama_mapel'], ENT_QUOTES) ?></strong>
                                        <small class="text-muted">(<?= htmlspecialchars($nilai['kode_mapel'] ?? '', ENT_QUOTES) ?>)</small>
                                    </td>
                                    <td class="text-center">
                                        <?php $uh = (float)($nilai['nilai_uh'] ?? 0); ?>
                                        <span><?= $uh > 0 ? number_format($uh, 1, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php $uts = (float)($nilai['nilai_uts'] ?? 0); ?>
                                        <span><?= $uts > 0 ? number_format($uts, 1, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php $uas = (float)($nilai['nilai_uas'] ?? 0); ?>
                                        <span><?= $uas > 0 ? number_format($uas, 1, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php $tugas = (float)($nilai['nilai_tugas'] ?? 0); ?>
                                        <span><?= $tugas > 0 ? number_format($tugas, 1, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php $praktik = (float)($nilai['nilai_praktik'] ?? 0); ?>
                                        <span><?= $praktik > 0 ? number_format($praktik, 1, ',', '.') : '-' ?></span>
                                    </td>
                                    <td class="text-center fw-bold">
                                        <?php
                                            $rata = (float)($nilai['nilai_rata'] ?? 0);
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
                                        <?= (int)($nilai['kkm'] ?? 0) > 0 ? (int)$nilai['kkm'] : '<span class="text-muted">-</span>' ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= ($nilai['lulus'] ?? false) ? 'bg-success' : 'bg-danger' ?>">
                                            <?= ($nilai['lulus'] ?? false) ? 'Lulus' : 'Belum' ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php if (!empty($nilai['catatan'])) : ?>
                                    <tr class="table-secondary">
                                        <td colspan="10">
                                            <small>📝 <em><?= htmlspecialchars($nilai['catatan'], ENT_QUOTES) ?></em></small>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endforeach; ?>
    <?php endif; ?>

</div>

<style>
    .nilai-cell {
        background-color: #f8f9fa;
        font-weight: 500;
    }
    .table-secondary small {
        display: block;
        padding: 0.25rem 0.5rem;
    }
</style>
