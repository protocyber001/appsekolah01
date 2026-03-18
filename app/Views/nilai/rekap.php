<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div id="nilai-rekap-app" class="container-fluid">
    
    <!-- Header -->
    <div class="page-header">
        <h1>📊 Rekap Nilai Siswa</h1>
        <p class="text-muted">Lihat rekap nilai keseluruhan dan peringkat kelas</p>
    </div>

    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Filter Rekap</h5>
            <form id="form-filter-rekap" method="GET" action="<?= url('/nilai/rekap') ?>">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="filter-kelas" class="form-label">Kelas <span class="text-danger">*</span></label>
                        <select class="form-select" id="filter-kelas" name="kelas_id" required>
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($kelas as $k) : ?>
                                <option value="<?= $k['id'] ?>" <?= $kelasId == $k['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['nama_kelas']) ?> - Kelas <?= htmlspecialchars($k['tingkat']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="filter-tahun-ajaran" class="form-label">Tahun Ajaran</label>
                        <select class="form-select" id="filter-tahun-ajaran" name="tahun_ajaran_id">
                            <?php foreach ($tahunAjaran as $ta) : ?>
                                <option value="<?= $ta['id'] ?>" <?= $tahunAjaranId == $ta['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($ta['tahun']) ?> - Semester <?= htmlspecialchars($ta['semester']) ?>
                                    <?= $ta['is_active'] ? '(Aktif)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label><br>
                        <button type="submit" class="btn btn-primary">
                            🔍 Tampilkan Rekap
                        </button>
                        <button type="button" class="btn btn-success btn-export" data-format="excel">
                            📥 Export Excel
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if ($rekapData) : ?>
        <!-- Rekap Table -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Rekap Nilai Semua Mata Pelajaran</h5>
                
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="tabel-rekap-nilai">
                        <thead class="table-light">
                            <tr>
                                <th rowspan="2" class="text-center">Peringkat</th>
                                <th rowspan="2">Nama Siswa</th>
                                <th rowspan="2">NISN</th>
                                <?php foreach ($rekapData['mapel'] as $m) : ?>
                                    <th class="text-center"><?= htmlspecialchars($m['kode']) ?></th>
                                <?php endforeach; ?>
                                <th rowspan="2" class="text-center">Rata-rata</th>
                            </tr>
                            <tr>
                                <?php foreach ($rekapData['mapel'] as $m) : ?>
                                    <th class="text-center" style="font-size: 11px;">
                                        <?= htmlspecialchars($m['nama_mapel']) ?>
                                    </th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rekapData['siswa'] as $siswa) : ?>
                                <tr>
                                    <td class="text-center">
                                        <strong><?= $siswa['peringkat'] ?></strong>
                                    </td>
                                    <td><?= htmlspecialchars($siswa['nama_lengkap']) ?></td>
                                    <td><?= htmlspecialchars($siswa['nisn']) ?></td>
                                    
                                    <?php foreach ($rekapData['mapel'] as $m) : ?>
                                        <td class="text-center">
                                            <?php
                                            $nilai = $siswa['mapel'][$m['kode']] ?? 0;
                                            if ($nilai > 0) {
                                                $badgeClass = $nilai >= 70 ? 'bg-success' : 'bg-danger';
                                                echo "<span class='badge $badgeClass'>" . number_format($nilai, 1) . "</span>";
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                    <?php endforeach; ?>
                                    
                                    <td class="text-center">
                                        <?php if ($siswa['rata_rata'] > 0) : ?>
                                            <strong class="text-primary"><?= number_format($siswa['rata_rata'], 2) ?></strong>
                                        <?php else : ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Chart -->
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Grafik Rata-rata Nilai per Siswa</h5>
                <canvas id="chart-rekap-nilai" height="80"></canvas>
            </div>
        </div>

    <?php else : ?>
        <div class="alert alert-info">
            <strong>ℹï¸ Info:</strong> Pilih kelas untuk menampilkan rekap nilai.
        </div>
    <?php endif; ?>

</div>

<!-- Chart.js CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

<?php if ($rekapData) : ?>
<script>
// Data untuk Chart.js - pass dari PHP
const rekapChartData = <?= json_encode($rekapData) ?>;
</script>
<?php endif; ?>
