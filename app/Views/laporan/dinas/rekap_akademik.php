<div class="container mt-4">
    <!-- Header -->
    <div class="mb-3">
        <a href="<?= url('/laporan/dinas') ?>" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">📝 Rekap Akademik</h1>
    </div>

    <!-- Filter Form -->
    <div class="card card-filter mb-3 shadow-sm">
        <div class="card-body">
            <form method="GET" action="<?= url('/laporan/dinas/rekap-akademik') ?>" class="row g-2 align-items-end">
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
                <div class="col-md-3">
                    <label class="form-label">Tampilkan</label>
                    <select name="view_mode" class="form-select form-select-sm">
                        <option value="ringkasan" <?= ($viewMode === 'ringkasan') ? 'selected' : '' ?>>Ringkasan per Kelas</option>
                        <option value="detail" <?= ($viewMode === 'detail') ? 'selected' : '' ?>>Detail per Mata Pelajaran</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">🔍 Tampilkan</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($ringkasan) : ?>

    <!-- Chart Section -->
    <div id="laporan-dinas-chart-data" style="display:none"
         data-type="rekap_akademik"
         data-chart='<?= htmlspecialchars(json_encode($chartData ?? []), ENT_QUOTES) ?>'>
    </div>
    <div id="laporan-dinas-charts-section" class="card shadow-sm mb-4" style="display:none">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
            <h6 class="mb-0">📊 Visualisasi Data</h6>
            <button id="btn-hide-dinas-charts" class="btn btn-sm btn-outline-secondary">Sembunyikan</button>
        </div>
        <div class="card-body">
            <canvas id="chartAkademikPerKelas" height="120"></canvas>
        </div>
    </div>

    <!-- Export Buttons -->
    <div class="d-flex gap-2 mb-3 flex-wrap align-items-center">
        <button id="btn-show-dinas-charts" class="btn btn-outline-primary btn-sm">📊 Tampilkan Grafik</button>
        <a href="<?= url('/laporan/dinas/rekap-akademik?tahun_ajaran_id=' . ($selectedTa['id'] ?? '') . '&view_mode=' . htmlspecialchars($viewMode, ENT_QUOTES) . '&export=pdf') ?>"
           class="btn btn-danger btn-sm">📄 Export PDF</a>
        <a href="<?= url('/laporan/dinas/rekap-akademik?tahun_ajaran_id=' . ($selectedTa['id'] ?? '') . '&view_mode=' . htmlspecialchars($viewMode, ENT_QUOTES) . '&export=excel') ?>"
           class="btn btn-success btn-sm">📊 Export Excel</a>
        <a href="<?= url('/laporan/dinas/rekap-akademik?tahun_ajaran_id=' . ($selectedTa['id'] ?? '') . '&view_mode=' . htmlspecialchars($viewMode, ENT_QUOTES) . '&export=csv') ?>"
           class="btn btn-secondary btn-sm">📑 Export CSV</a>
    </div>

    <?php if ($viewMode === 'ringkasan') : ?>
    <!-- Ringkasan per Kelas -->
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">
            <h6 class="mb-0">Ringkasan Akademik per Kelas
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
                            <th class="text-center">Jml Siswa</th>
                            <th class="text-center">Rata-rata Nilai</th>
                            <th class="text-center">Lulus</th>
                            <th class="text-center">Total Entri</th>
                            <th class="text-center">% Lulus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ringkasan as $i => $row) : ?>
                        <?php $persen = $row['total_nilai'] > 0 ? round(($row['jumlah_lulus'] / $row['total_nilai']) * 100, 1) : 0; ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($row['nama_kelas'], ENT_QUOTES) ?></td>
                            <td class="text-center"><?= htmlspecialchars($row['tingkat'], ENT_QUOTES) ?></td>
                            <td class="text-center"><?= (int)$row['jumlah_siswa'] ?></td>
                            <td class="text-center">
                                <span class="badge <?= (float)$row['rata_rata_sekolah'] >= 75 ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= number_format((float)$row['rata_rata_sekolah'], 2) ?>
                                </span>
                            </td>
                            <td class="text-center"><?= (int)$row['jumlah_lulus'] ?></td>
                            <td class="text-center"><?= (int)$row['total_nilai'] ?></td>
                            <td class="text-center"><?= $persen ?>%</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php else : ?>
    <!-- Detail per Mata Pelajaran -->
    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">
            <h6 class="mb-0">Detail Akademik per Kelas & Mata Pelajaran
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
                            <th>Mata Pelajaran</th>
                            <th class="text-center">Rata-rata</th>
                            <th class="text-center">Tertinggi</th>
                            <th class="text-center">Terendah</th>
                            <th class="text-center">Jml Lulus</th>
                            <th class="text-center">Total Siswa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($detail as $i => $row) : ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($row['nama_kelas'], ENT_QUOTES) ?></td>
                            <td><?= htmlspecialchars($row['nama_mapel'], ENT_QUOTES) ?></td>
                            <td class="text-center">
                                <span class="badge <?= (float)$row['rata_rata'] >= 75 ? 'bg-success' : 'bg-warning text-dark' ?>">
                                    <?= number_format((float)$row['rata_rata'], 2) ?>
                                </span>
                            </td>
                            <td class="text-center"><?= number_format((float)$row['nilai_tertinggi'], 2) ?></td>
                            <td class="text-center"><?= number_format((float)$row['nilai_terendah'], 2) ?></td>
                            <td class="text-center"><?= (int)$row['jumlah_lulus'] ?></td>
                            <td class="text-center"><?= (int)$row['total_siswa'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php else : ?>
    <div class="alert alert-secondary text-center py-5">
        <div class="fs-1 mb-2">👆</div>
        <p class="mb-0">Pilih Tahun Ajaran terlebih dahulu untuk menampilkan data.</p>
    </div>
    <?php endif; ?>
</div>
