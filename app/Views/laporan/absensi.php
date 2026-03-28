<div class="container mt-4">
    <!-- Header -->
    <div class="mb-3">
        <a href="<?= url('/laporan') ?>" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">📋 Laporan Absensi</h1>
    </div>



    <!-- Filter Form -->
    <div class="card card-filter mb-3 shadow-sm">
        <div class="card-body">
            <form method="GET" action="<?= url('/laporan/absensi') ?>" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                    <select name="tahun_ajaran_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Tahun Ajaran --</option>
                        <?php foreach ($tahunAjaranList as $ta) : ?>
                            <?php
                                $isActive = isset($ta['is_active']) && $ta['is_active'];
                                $activeLabel = $isActive ? ' ✓ (Aktif)' : '';
                            ?>
                            <option value="<?= (int)$ta['id'] ?>"
                                <?= ($filter['tahun_ajaran_id'] == $ta['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ta['tahun'], ENT_QUOTES) ?> - Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES) ?><?= htmlspecialchars($activeLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Kelas <span class="text-danger">*</span></label>
                    <select name="kelas_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelasList as $kelas) : ?>
                            <option value="<?= htmlspecialchars($kelas['id'], ENT_QUOTES) ?>"
                                <?= ($filter['kelas_id'] == $kelas['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kelas['nama_kelas'], ENT_QUOTES) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Bulan</label>
                    <select name="bulan" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <?php
                            $bulan_names = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                        foreach ($bulan_names as $idx => $nama_bulan) :
                            ?>
                            <option value="<?= $idx + 1 ?>" 
                            <?= ($filter['bulan'] == ($idx + 1)) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($nama_bulan, ENT_QUOTES) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Tahun</label>
                    <input type="number" name="tahun" class="form-control form-control-sm" 
                           value="<?= (int)($filter['tahun'] ?? date('Y')) ?>" min="2000" max="2099">
                </div>

                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        <option value="H" <?= ($filter['status'] === 'H') ? 'selected' : '' ?>>Hadir</option>
                        <option value="S" <?= ($filter['status'] === 'S') ? 'selected' : '' ?>>Sakit</option>
                        <option value="I" <?= ($filter['status'] === 'I') ? 'selected' : '' ?>>Izin</option>
                        <option value="A" <?= ($filter['status'] === 'A') ? 'selected' : '' ?>>Alpha</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary">🔍 Filter</button>
                    <a href="<?= url('/laporan/absensi') ?>" class="btn btn-sm btn-secondary">↻ Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Alert: Pilih Filter Terlebih Dahulu -->
    <?php if (empty($filter['tahun_ajaran_id']) || empty($filter['kelas_id'])) : ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <strong>⚠️ Perhatian:</strong> Silakan pilih <strong>Tahun Ajaran</strong> dan <strong>Kelas</strong> di filter untuk menampilkan data absensi.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <?php if (!empty($filter['tahun_ajaran_id']) && !empty($filter['kelas_id'])) : ?>
    <div class="row g-2 mb-3">
        <div class="col-md">
            <div class="card bg-success text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">✅ Hadir</h6>
                    <h2 class="mb-0"><?= (int)($stats['total_hadir'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card bg-warning text-dark text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">🤒 Sakit</h6>
                    <h2 class="mb-0"><?= (int)($stats['total_sakit'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card bg-info text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">📝 Izin</h6>
                    <h2 class="mb-0"><?= (int)($stats['total_izin'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card bg-danger text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">❌ Alpha</h6>
                    <h2 class="mb-0"><?= (int)($stats['total_alpha'] ?? 0) ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card bg-primary text-white text-center shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-0">📊 % Kehadiran</h6>
                    <h2 class="mb-0"><?= number_format((float)($stats['persen_hadir_rata'] ?? 0), 1) ?>%</h2>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Visualisasi Chart (ditampilkan & diisi oleh laporan-charts.js) -->
    <?php if (!empty($chartData)) : ?>
    <div id="laporan-chart-data" style="display:none"
         data-type="absensi"
         data-chart='<?= $chartData ?>'></div>
    <div id="laporan-charts-section" class="mb-3" style="display:none">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <strong>📊 Visualisasi Data Absensi</strong>
                <button id="btn-toggle-charts" class="btn btn-sm btn-outline-secondary">▼ Sembunyikan</button>
            </div>
            <div class="card-body" id="laporan-charts-inner">
                <div class="row">
                    <div class="col-md-4">
                        <h6 class="text-center text-muted mb-2">Sebaran Status Kehadiran</h6>
                        <canvas id="chartAbsensiSummary" height="200"></canvas>
                    </div>
                    <div class="col-md-8">
                        <h6 class="text-center text-muted mb-2">% Kehadiran per Siswa (20 Terendah)</h6>
                        <canvas id="chartAbsensiPerSiswa" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Export Buttons -->
    <?php if (!empty($filter['tahun_ajaran_id']) && !empty($filter['kelas_id'])) : ?>
    <div class="mb-3">
        <span class="text-muted me-2">📥 Export:</span>
        <a href="<?= url('/laporan/absensi/print?' . http_build_query($filter)) ?>"
           target="_blank" 
           class="btn btn-sm btn-outline-primary"
           id="btnPrint">
           🖨️ Print</a>
        <a href="<?= url('/laporan/absensi?' . http_build_query(array_merge($filter, ['format' => 'pdf']))) ?>"
           class="btn btn-sm btn-outline-danger"
           id="btnPdf">
           📄 PDF</a>
        <a href="<?= url('/laporan/absensi?' . http_build_query(array_merge($filter, ['format' => 'excel']))) ?>"
           class="btn btn-sm btn-outline-success"
           id="btnExcel">
           📊 Excel</a>
        <a href="<?= url('/laporan/absensi?' . http_build_query(array_merge($filter, ['format' => 'csv']))) ?>"
           class="btn btn-sm btn-outline-secondary"
           id="btnCsv">
           📋 CSV</a>
    </div>
    <?php endif; ?>

    <!-- Data Empty State -->
    <?php if (empty($filter['tahun_ajaran_id']) || empty($filter['kelas_id'])) : ?>
        <div class="alert alert-info text-center py-5" style="border: 2px dashed #0c63e4; background-color: #e7f3ff;">
            <h5 class="mb-2">📋 Laporan Absensi</h5>
            <p class="mb-0 text-muted">Pilih <strong>Tahun Ajaran</strong> dan <strong>Kelas</strong> di filter untuk menampilkan data absensi siswa</p>
        </div>
    <?php else : ?>
    <!-- Dynamic Title -->
    <div class="mb-3">
        <h5 class="mb-0">
            <?php
                $title_parts = ['📋 Laporan Absensi'];

            if (!empty($filter['tahun_ajaran_id'])) {
                $ta_info = '';
                foreach ($tahunAjaranList as $ta) {
                    if ($ta['id'] == $filter['tahun_ajaran_id']) {
                        $ta_info = $ta['tahun'];
                        break;
                    }
                }
                if (!empty($ta_info)) {
                    $title_parts[] = htmlspecialchars($ta_info, ENT_QUOTES);
                }
            }

            if (!empty($filter['kelas_id'])) {
                $kelas_name = '';
                foreach ($kelasList as $kelas) {
                    if ($kelas['id'] == $filter['kelas_id']) {
                        $kelas_name = $kelas['nama_kelas'];
                        break;
                    }
                }
                if (!empty($kelas_name)) {
                    $title_parts[] = htmlspecialchars($kelas_name, ENT_QUOTES);
                }
            }

            if (!empty($filter['bulan'])) {
                $bulan_names = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                $bulan_name = $bulan_names[$filter['bulan']] ?? '';
                if (!empty($bulan_name)) {
                    $title_parts[] = $bulan_name;
                }
            }

                echo implode(' - ', $title_parts);
            ?>
        </h5>
    </div>

    <!-- Rekap Akumulasi per Siswa -->
    <div class="card shadow-sm mb-4" id="content-rekap">
        <div class="table-responsive card shadow-sm">
            <table class="table table-hover mb-0">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th class="text-center">Hadir</th>
                        <th class="text-center">Sakit</th>
                        <th class="text-center">Izin</th>
                        <th class="text-center">Alpha</th>
                        <th class="text-center">Total</th>
                        <th class="text-center">% Hadir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rekap)) : ?>
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">Tidak ada data rekap absensi.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($rekap as $idx => $item) : ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td><code><?= htmlspecialchars($item['nis'] ?? '', ENT_QUOTES) ?></code></td>
                                <td><?= htmlspecialchars($item['nama_lengkap'] ?? '', ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($item['nama_kelas'] ?? '', ENT_QUOTES) ?></td>
                                <td class="text-center"><?= (int)($item['jml_hadir'] ?? 0) ?></td>
                                <td class="text-center"><?= (int)($item['jml_sakit'] ?? 0) ?></td>
                                <td class="text-center"><?= (int)($item['jml_izin'] ?? 0) ?></td>
                                <td class="text-center"><?= (int)($item['jml_alpha'] ?? 0) ?></td>
                                <td class="text-center"><?= (int)($item['total_hari'] ?? 0) ?></td>
                                <td class="text-center persen-kehadiran 
                                    <?php
                                        $persen = (float)($item['persen_hadir'] ?? 0);
                                        echo ($persen < 75) ? 'text-danger fw-bold' : '';
                                    ?>">
                                    <?= number_format($persen, 1) ?>%
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>


