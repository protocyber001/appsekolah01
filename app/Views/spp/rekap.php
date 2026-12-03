<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div class="container-fluid">
    <!-- Header -->
    <div class="page-header">
        <h1>📊 Rekap Pembayaran SPP</h1>
        <p class="text-muted">Laporan pembayaran SPP per bulan dan tunggakan siswa</p>
    </div>

    <!-- Filter -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">Filter</h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="filter-tahun-rekap" class="form-label">Tahun</label>
                    <input type="number" class="form-control" id="filter-tahun-rekap" 
                           value="<?= $tahun; ?>" min="2000">
                </div>
                <div class="col-md-4">
                    <label for="filter-kelas-rekap" class="form-label">Kelas</label>
                    <select class="form-select" id="filter-kelas-rekap">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($kelas ?? [] as $k) : ?>
                            <option value="<?= $k['id']; ?>" <?= $k['id'] == ($kelasId ?? 0) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($k['nama_kelas']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">&nbsp;</label><br>
                    <button type="button" class="btn btn-primary" id="btn-filter-rekap">
                        🔍 Filter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Rekap Bulanan -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">Rekap Bulanan Tahun <?= $tahun; ?></h5>
            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Bulan</th>
                            <th class="text-center">Total Tagihan</th>
                            <th class="text-center">Lunas</th>
                            <th class="text-center">Belum</th>
                            <th class="text-center">Terlambat</th>
                            <th class="text-end">Pemasukan</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-rekap">
                        <?php if (empty($rekap)) : ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">Tidak ada data rekap</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($rekap as $r) : ?>
                                <tr>
                                    <td>
                                        <strong>
                                            <?= date('F', mktime(0, 0, 0, $r['bulan'], 1)); ?>
                                        </strong>
                                    </td>
                                    <td class="text-center"><?= (int) $r['total_tagihan']; ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-success"><?= (int) $r['lunas']; ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-warning"><?= (int) $r['belum']; ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-danger"><?= (int) $r['terlambat']; ?></span>
                                    </td>
                                    <td class="text-end">
                                        <strong>Rp <?= number_format($r['total_pemasukan'] ?? 0, 0, ',', '.'); ?></strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Chart Pemasukan -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">Grafik Pemasukan SPP per Bulan</h5>
            <canvas id="chart-pemasukan" height="80"></canvas>
        </div>
    </div>

    <!-- Tunggakan Siswa -->
    <div class="card">
        <div class="card-body">
            <h5 class="card-title mb-3">Daftar Siswa dengan Tunggakan</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th class="text-center">Bulan Tunggak</th>
                            <th class="text-end">Total Tunggakan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-tunggakan">
                        <?php if (empty($tunggakan)) : ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">Tidak ada tunggakan</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($tunggakan as $idx => $t) : ?>
                                <tr>
                                    <td><?= $idx + 1; ?></td>
                                    <td><?= htmlspecialchars($t['nama_lengkap']); ?></td>
                                    <td><?= htmlspecialchars($t['nama_kelas'] ?? '-'); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-danger"><?= (int) $t['jumlah_bulan_tunggak']; ?> bulan</span>
                                    </td>
                                    <td class="text-end">
                                        <strong>Rp <?= number_format($t['total_tunggakan'], 0, ',', '.'); ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <a href="/spp?kelas_id=0" class="btn btn-sm btn-info">
                                            💳 Lihat
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
