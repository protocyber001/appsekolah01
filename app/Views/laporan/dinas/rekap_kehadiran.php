<div class="container mt-4">
    <!-- Header -->
    <div class="mb-3">
        <a href="/laporan/dinas" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">📋 Rekap Kehadiran</h1>
    </div>

    <!-- Filter Form -->
    <div class="card card-filter mb-3 shadow-sm">
        <div class="card-body">
            <form method="GET" action="<?= url('/laporan/dinas/rekap-kehadiran'); ?>" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                    <select name="tahun_ajaran_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        <?php foreach ($tahunAjaranList as $ta) : ?>
                            <?php $isActive = isset($ta['is_active']) && $ta['is_active']; ?>
                            <option value="<?= (int) $ta['id']; ?>"
                                <?= ($selectedTa && $selectedTa['id'] == $ta['id']) ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($ta['tahun'], ENT_QUOTES); ?> - Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES); ?><?= $isActive ? ' ✓ (Aktif)' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Bulan</label>
                    <select name="bulan" class="form-select form-select-sm">
                        <option value="">Semua Bulan</option>
                        <?php
                        $bulanNamas = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            foreach ($bulanNamas as $idx => $namaBln) :
                ?>
                        <option value="<?= $idx + 1; ?>" <?= ($bulan == $idx + 1) ? 'selected' : ''; ?>>
                            <?= $namaBln; ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tahun</label>
                    <input type="number" name="tahun" class="form-control form-control-sm"
                           value="<?= (int) $tahun; ?>" min="2020" max="2035" placeholder="cth: 2024">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">🔍 Tampilkan</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($rekap) : ?>

    <!-- Stats Cards -->
    <?php
    $totalHadir = array_sum(array_column($rekap, 'total_hadir'));
        $totalSakit = array_sum(array_column($rekap, 'total_sakit'));
        $totalIzin = array_sum(array_column($rekap, 'total_izin'));
        $totalAlpa = array_sum(array_column($rekap, 'total_alpa'));
        $totalHari = array_sum(array_column($rekap, 'total_hari'));
        $persenHadir = $totalHari > 0 ? round(($totalHadir / $totalHari) * 100, 1) : 0;
        ?>
    <div class="row g-3 mb-4">
        <div class="col-md-2 col-6">
            <div class="card text-center border-success shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-3 fw-bold text-success"><?= $totalHadir; ?></div>
                    <div class="small text-muted">Hadir</div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card text-center border-info shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-3 fw-bold text-info"><?= $totalSakit; ?></div>
                    <div class="small text-muted">Sakit</div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card text-center border-warning shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-3 fw-bold text-warning"><?= $totalIzin; ?></div>
                    <div class="small text-muted">Izin</div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card text-center border-danger shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-3 fw-bold text-danger"><?= $totalAlpa; ?></div>
                    <div class="small text-muted">Alpa</div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card text-center border-secondary shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-3 fw-bold text-secondary"><?= $totalHari; ?></div>
                    <div class="small text-muted">Total</div>
                </div>
            </div>
        </div>
        <div class="col-md-2 col-6">
            <div class="card text-center border-primary shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-3 fw-bold text-primary"><?= $persenHadir; ?>%</div>
                    <div class="small text-muted">% Hadir</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart Section -->
    <div id="laporan-dinas-chart-data" style="display:none"
         data-type="rekap_kehadiran"
         data-chart='<?= htmlspecialchars(json_encode($chartData ?? []), ENT_QUOTES); ?>'>
    </div>
    <div id="laporan-dinas-charts-section" class="card shadow-sm mb-4" style="display:none">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h6 class="mb-0">📊 Visualisasi Data</h6>
            <button id="btn-hide-dinas-charts" class="btn btn-sm btn-outline-secondary">Sembunyikan</button>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <canvas id="chartKehadiranPerKelas" height="120"></canvas>
                </div>
                <div class="col-md-4">
                    <canvas id="chartKehadiranSummary" height="220"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Buttons -->
    <?php
        $qsTa = 'tahun_ajaran_id=' . ($selectedTa['id'] ?? '');
        $qsBulan = $bulan ? '&bulan=' . (int) $bulan : '';
        $qsTahun = $tahun ? '&tahun=' . (int) $tahun : '';
        $qsBase = $qsTa . $qsBulan . $qsTahun;
        ?>
    <div class="d-flex gap-2 mb-3 flex-wrap align-items-center">
        <button id="btn-show-dinas-charts" class="btn btn-outline-primary btn-sm">📊 Tampilkan Grafik</button>
        <a href="/laporan/dinas/rekap-kehadiran?<?= $qsBase; ?>&export=pdf"
           class="btn btn-danger btn-sm">📄 Export PDF</a>
        <a href="/laporan/dinas/rekap-kehadiran?<?= $qsBase; ?>&export=excel"
           class="btn btn-success btn-sm">📊 Export Excel</a>
        <a href="/laporan/dinas/rekap-kehadiran?<?= $qsBase; ?>&export=csv"
           class="btn btn-secondary btn-sm">📑 Export CSV</a>
    </div>

    <!-- Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-warning">
            <h6 class="mb-0">Rekap Kehadiran per Kelas
                <?php if ($bulanNama) : ?>
                — <?= htmlspecialchars($bulanNama, ENT_QUOTES); ?> <?= (int) $tahun; ?>
                <?php elseif ($selectedTa) : ?>
                — Tahun Ajaran <?= htmlspecialchars($selectedTa['tahun'], ENT_QUOTES); ?>
                <?php endif; ?>
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center" style="width:50px">No</th>
                            <th>Kelas</th>
                            <th class="text-center">Tingkat</th>
                            <th class="text-center text-success">Hadir</th>
                            <th class="text-center text-info">Sakit</th>
                            <th class="text-center text-warning">Izin</th>
                            <th class="text-center text-danger">Alpa</th>
                            <th class="text-center">Total</th>
                            <th class="text-center">% Hadir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rekap as $i => $row) : ?>
                        <tr>
                            <td class="text-center"><?= $i + 1; ?></td>
                            <td><?= htmlspecialchars($row['nama_kelas'], ENT_QUOTES); ?></td>
                            <td class="text-center"><?= htmlspecialchars($row['tingkat'], ENT_QUOTES); ?></td>
                            <td class="text-center text-success fw-bold"><?= (int) $row['total_hadir']; ?></td>
                            <td class="text-center text-info"><?= (int) $row['total_sakit']; ?></td>
                            <td class="text-center text-warning"><?= (int) $row['total_izin']; ?></td>
                            <td class="text-center text-danger"><?= (int) $row['total_alpa']; ?></td>
                            <td class="text-center"><?= (int) $row['total_hari']; ?></td>
                            <td class="text-center">
                                <span class="badge <?= (float) $row['persen_hadir'] >= 80 ? 'bg-success' : ((float) $row['persen_hadir'] >= 70 ? 'bg-warning text-dark' : 'bg-danger'); ?>">
                                    <?= number_format((float) $row['persen_hadir'], 1); ?>%
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-secondary fw-bold">
                        <tr>
                            <td colspan="3" class="text-end">TOTAL</td>
                            <td class="text-center text-success"><?= $totalHadir; ?></td>
                            <td class="text-center text-info"><?= $totalSakit; ?></td>
                            <td class="text-center text-warning"><?= $totalIzin; ?></td>
                            <td class="text-center text-danger"><?= $totalAlpa; ?></td>
                            <td class="text-center"><?= $totalHari; ?></td>
                            <td class="text-center"><?= $persenHadir; ?>%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <?php else : ?>
    <div class="alert alert-secondary text-center py-5">
        <div class="fs-1 mb-2">👆</div>
        <p class="mb-0">Pilih Tahun Ajaran terlebih dahulu untuk menampilkan data.</p>
    </div>
    <?php endif; ?>
</div>
