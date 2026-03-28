<div class="container mt-4">
    <!-- Header -->
    <div class="mb-3">
        <a href="<?= url('/laporan') ?>" class="btn btn-sm btn-secondary">← Kembali</a>
        <h1 class="h3 d-inline-block ms-2">💰 Laporan SPP & Keuangan</h1>
    </div>



    <!-- Filter Form -->
    <div class="card card-filter mb-3 shadow-sm">
        <div class="card-body">
            <form method="GET" action="<?= url('/laporan/spp') ?>" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">Kelas</label>
                    <select name="kelas_id" class="form-select form-select-sm">
                        <option value="">Semua</option>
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
                        <option value="lunas" <?= ($filter['status'] === 'lunas') ? 'selected' : '' ?>>Lunas</option>
                        <option value="belum" <?= ($filter['status'] === 'belum') ? 'selected' : '' ?>>Belum</option>
                        <option value="cicilan" <?= ($filter['status'] === 'cicilan') ? 'selected' : '' ?>>Cicilan</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <button type="submit" class="btn btn-sm btn-primary">🔍 Filter</button>
                    <a href="<?= url('/laporan/spp') ?>" class="btn btn-sm btn-secondary">↻ Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Statistics Cards (Rupiah Format) -->
    <div class="row g-2 mb-3">
        <div class="col-md">
            <div class="card bg-primary text-white shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-1">💰 Total Tagihan</h6>
                    <h5 class="mb-0">Rp <?= number_format((int)($stats['total_tagihan'] ?? 0), 0, ',', '.') ?></h5>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card bg-success text-white shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-1">✅ Total Terbayar</h6>
                    <h5 class="mb-0">Rp <?= number_format((int)($stats['total_terbayar'] ?? 0), 0, ',', '.') ?></h5>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card bg-danger text-white shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-1">❌ Total Tunggakan</h6>
                    <h5 class="mb-0">Rp <?= number_format((int)($stats['total_tunggakan'] ?? 0), 0, ',', '.') ?></h5>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card bg-info text-white shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-1">👥 Siswa Lunas</h6>
                    <h5 class="mb-0"><?= (int)($stats['jumlah_siswa_lunas'] ?? 0) ?></h5>
                </div>
            </div>
        </div>
        <div class="col-md">
            <div class="card bg-warning text-dark shadow-sm">
                <div class="card-body">
                    <h6 class="card-title mb-1">📊 % Lunas</h6>
                    <h5 class="mb-0"><?= number_format((float)($stats['persen_lunas'] ?? 0), 1) ?>%</h5>
                </div>
            </div>
        </div>
    </div>

    <!-- Visualisasi Chart (ditampilkan & diisi oleh laporan-charts.js) -->
    <?php if (!empty($chartData)) : ?>
    <div id="laporan-chart-data" style="display:none"
         data-type="spp"
         data-chart='<?= $chartData ?>'></div>
    <div id="laporan-charts-section" class="mb-3" style="display:none">
        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center py-2">
                <strong>📊 Visualisasi Data SPP</strong>
                <button id="btn-toggle-charts" class="btn btn-sm btn-outline-secondary">▼ Sembunyikan</button>
            </div>
            <div class="card-body" id="laporan-charts-inner">
                <div class="row">
                    <div class="col-md-4">
                        <h6 class="text-center text-muted mb-2">Status Pembayaran SPP</h6>
                        <canvas id="chartSppStatus" height="200"></canvas>
                    </div>
                    <div class="col-md-8">
                        <h6 class="text-center text-muted mb-2">Tunggakan per Siswa (Top 15)</h6>
                        <canvas id="chartSppTunggakan" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Export Buttons -->
    <div class="mb-3">
        <span class="text-muted me-2">📥 Export:</span>
        <a href="<?= url('/laporan/spp/print?' . http_build_query($filter)) ?>"
           target="_blank" 
           class="btn btn-sm btn-outline-primary"
           id="btnPrint"
           <?= (empty($filter['kelas_id']) || empty($filter['tahun'])) ? 'title="Pilih Kelas dan Tahun terlebih dahulu" disabled style="pointer-events: none; opacity: 0.5;" onclick="return false;"' : '' ?>>
           🖨️ Print</a>
        <a href="<?= url('/laporan/spp?' . http_build_query(array_merge($filter, ['format' => 'pdf']))) ?>"
           class="btn btn-sm btn-outline-danger"
           id="btnPdf"
           <?= (empty($filter['kelas_id']) || empty($filter['tahun'])) ? 'title="Pilih Kelas dan Tahun terlebih dahulu" onclick="return false;" style="pointer-events: none; opacity: 0.5; cursor: not-allowed;"' : '' ?>>
           📄 PDF</a>
        <a href="<?= url('/laporan/spp?' . http_build_query(array_merge($filter, ['format' => 'excel']))) ?>"
           class="btn btn-sm btn-outline-success"
           id="btnExcel"
           <?= (empty($filter['kelas_id']) || empty($filter['tahun'])) ? 'title="Pilih Kelas dan Tahun terlebih dahulu" onclick="return false;" style="pointer-events: none; opacity: 0.5; cursor: not-allowed;"' : '' ?>>
           📊 Excel</a>
        <a href="<?= url('/laporan/spp?' . http_build_query(array_merge($filter, ['format' => 'csv']))) ?>"
           class="btn btn-sm btn-outline-secondary"
           id="btnCsv"
           <?= (empty($filter['kelas_id']) || empty($filter['tahun'])) ? 'title="Pilih Kelas dan Tahun terlebih dahulu" onclick="return false;" style="pointer-events: none; opacity: 0.5; cursor: not-allowed;"' : '' ?>>
           📋 CSV</a>
    </div>
    
    <?php if (empty($filter['kelas_id']) || empty($filter['tahun'])) : ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <strong>ℹ️ Perhatian:</strong> Silakan pilih <strong>Kelas</strong> dan <strong>Tahun</strong> di filter untuk mengaktifkan fitur export.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link tab-btn" id="tab-detail" data-target="detail">📋 Detail</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link tab-btn active" id="tab-rekap" data-target="rekap">📊 Rekap per Siswa</button>
        </li>
    </ul>

    <!-- Tab 1: Detail -->
    <div class="tab-content" id="content-detail" style="display: none;">
        <div class="table-responsive card shadow-sm">
            <table class="table table-hover mb-0">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Bulan</th>
                        <th class="text-end">Nominal</th>
                        <th class="text-center">Status</th>
                        <th>Tgl Bayar</th>
                        <th>No Kwitansi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($laporan)) : ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Tidak ada data SPP.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($laporan as $idx => $item) : ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td><code><?= htmlspecialchars($item['nis'] ?? '', ENT_QUOTES) ?></code></td>
                                <td><?= htmlspecialchars($item['nama_lengkap'] ?? '', ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($item['nama_kelas'] ?? '', ENT_QUOTES) ?></td>
                                <td><?php
                                if (!empty($item['bulan'])) {
                                    $bulan_obj = date_create($item['bulan']);
                                    echo $bulan_obj ? htmlspecialchars($bulan_obj->format('M Y'), ENT_QUOTES) : '';
                                }
                                ?></td>
                                <td class="text-end">Rp <?= number_format((int)($item['jumlah'] ?? 0), 0, ',', '.') ?></td>
                                <td class="text-center">
                                    <?php
                                        $status = $item['status'] ?? '';
                                        $badge_class = [
                                            'lunas' => 'success',
                                            'belum' => 'danger',
                                            'cicilan' => 'warning'
                                        ][$status] ?? 'secondary';
                                        ?>
                                    <span class="badge bg-<?= $badge_class ?>"><?= htmlspecialchars(ucfirst($status), ENT_QUOTES) ?></span>
                                </td>
                                <td><?php
                                if (!empty($item['tgl_bayar'])) {
                                    echo htmlspecialchars(date_create($item['tgl_bayar'])->format('d/m/Y'), ENT_QUOTES);
                                } else {
                                    echo '-';
                                }
                                ?></td>
                                <td><?= htmlspecialchars($item['no_kwitansi'] ?? '-', ENT_QUOTES) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tab 2: Rekap per Siswa (Default) -->
    <div class="tab-content active" id="content-rekap">
        <div class="table-responsive card shadow-sm">
            <table class="table table-hover mb-0">
                <thead class="table-dark sticky-top">
                    <tr>
                        <th>No</th>
                        <th>NIS</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th class="text-end">Total Tagihan</th>
                        <th class="text-end">Terbayar</th>
                        <th class="text-end">Tunggakan</th>
                        <th class="text-center">Bln Lunas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rekap)) : ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Tidak ada data rekap SPP.</td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($rekap as $idx => $item) : ?>
                            <tr <?php
                                $tunggakan = (int)($item['tunggakan'] ?? 0);
                            if ($tunggakan > 0) {
                                echo 'class="table-danger"';
                            }
                            ?>>
                                <td><?= $idx + 1 ?></td>
                                <td><code><?= htmlspecialchars($item['nis'] ?? '', ENT_QUOTES) ?></code></td>
                                <td><?= htmlspecialchars($item['nama_lengkap'] ?? '', ENT_QUOTES) ?></td>
                                <td><?= htmlspecialchars($item['nama_kelas'] ?? '', ENT_QUOTES) ?></td>
                                <td class="text-end">Rp <?= number_format((int)($item['total_tagihan'] ?? 0), 0, ',', '.') ?></td>
                                <td class="text-end text-success fw-bold">Rp <?= number_format((int)($item['total_bayar'] ?? 0), 0, ',', '.') ?></td>
                                <td class="text-end text-danger fw-bold">Rp <?= number_format($tunggakan, 0, ',', '.') ?></td>
                                <td class="text-center"><?= (int)($item['jml_lunas'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const target = this.dataset.target;
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('content-' + target).classList.add('active');
            });
        });
    });
</script>
