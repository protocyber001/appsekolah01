<div class="container mt-4">
    <!-- Header -->
    <div class="mb-3">
        <a href="<?= url('/laporan/dinas') ?>" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">👨‍🎓 Rekap Jumlah Siswa</h1>
    </div>

    <!-- Filter Form -->
    <div class="card card-filter mb-3 shadow-sm">
        <div class="card-body">
            <form method="GET" action="<?= url('/laporan/dinas/rekap-siswa') ?>" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                    <select name="tahun_ajaran_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        <?php foreach ($tahunAjaranList as $ta) : ?>
                            <?php $isActive = isset($ta['is_active']) && $ta['is_active']; ?>
                            <option value="<?= (int)$ta['id'] ?>"
                                <?= ($selectedTa && $selectedTa['id'] == $ta['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ta['tahun'], ENT_QUOTES) ?> - Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES) ?><?= $isActive ? ' ✓ (Aktif)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">🔍 Tampilkan</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($rekap) : ?>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card text-center border-primary shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-2 fw-bold text-primary"><?= (int)($totals['total'] ?? 0) ?></div>
                    <div class="small text-muted">Total Siswa</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center border-info shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-2 fw-bold text-info"><?= (int)($totals['laki'] ?? 0) ?></div>
                    <div class="small text-muted">Laki-laki</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center border-danger shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-2 fw-bold text-danger"><?= (int)($totals['perempuan'] ?? 0) ?></div>
                    <div class="small text-muted">Perempuan</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center border-success shadow-sm">
                <div class="card-body py-3">
                    <div class="fs-2 fw-bold text-success"><?= count($rekap) ?></div>
                    <div class="small text-muted">Jumlah Kelas</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart Section -->
    <div id="laporan-dinas-chart-data" style="display:none"
         data-type="rekap_siswa"
         data-chart='<?= htmlspecialchars(json_encode($chartData ?? []), ENT_QUOTES) ?>'>
    </div>
    <div id="laporan-dinas-charts-section" class="card shadow-sm mb-4" style="display:none">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h6 class="mb-0">📊 Visualisasi Data</h6>
            <button id="btn-hide-dinas-charts" class="btn btn-sm btn-outline-secondary">Sembunyikan</button>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <canvas id="chartSiswaPerKelas" height="120"></canvas>
                </div>
                <div class="col-md-4">
                    <canvas id="chartSiswaGender" height="220"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Export Buttons -->
    <div class="d-flex gap-2 mb-3 flex-wrap align-items-center">
        <button id="btn-show-dinas-charts" class="btn btn-outline-primary btn-sm">📊 Tampilkan Grafik</button>
        <a href="<?= url('/laporan/dinas/rekap-siswa?tahun_ajaran_id=' . ($selectedTa['id'] ?? '') . '&export=pdf') ?>"
           class="btn btn-danger btn-sm">📄 Export PDF</a>
        <a href="<?= url('/laporan/dinas/rekap-siswa?tahun_ajaran_id=' . ($selectedTa['id'] ?? '') . '&export=excel') ?>"
           class="btn btn-success btn-sm">📊 Export Excel</a>
        <a href="<?= url('/laporan/dinas/rekap-siswa?tahun_ajaran_id=' . ($selectedTa['id'] ?? '') . '&export=csv') ?>"
           class="btn btn-secondary btn-sm">📑 Export CSV</a>
    </div>

    <!-- Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h6 class="mb-0">Rekap Jumlah Siswa
                <?php if ($selectedTa) : ?>
                — Tahun Ajaran <?= htmlspecialchars($selectedTa['tahun'], ENT_QUOTES) ?>, Semester <?= htmlspecialchars($selectedTa['semester'], ENT_QUOTES) ?>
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
                            <th>Jurusan</th>
                            <th class="text-center">L</th>
                            <th class="text-center">P</th>
                            <th class="text-center">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rekap as $i => $row) : ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($row['nama_kelas'], ENT_QUOTES) ?></td>
                            <td class="text-center"><?= htmlspecialchars($row['tingkat'], ENT_QUOTES) ?></td>
                            <td><?= htmlspecialchars($row['jurusan'] ?? '-', ENT_QUOTES) ?></td>
                            <td class="text-center"><?= (int)$row['laki'] ?></td>
                            <td class="text-center"><?= (int)$row['perempuan'] ?></td>
                            <td class="text-center fw-bold"><?= (int)$row['total'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-secondary fw-bold">
                        <tr>
                            <td colspan="4" class="text-end">JUMLAH TOTAL</td>
                            <td class="text-center"><?= (int)($totals['laki'] ?? 0) ?></td>
                            <td class="text-center"><?= (int)($totals['perempuan'] ?? 0) ?></td>
                            <td class="text-center"><?= (int)($totals['total'] ?? 0) ?></td>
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
