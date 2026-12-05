<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<div id="rekap-app" class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>📊 Rekap Absensi</h2>
        </div>
        <a href="/absensi" class="btn btn-secondary">← Kembali</a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Filter Rekap</h5>
        </div>
        <div class="card-body" id="filter-rekap-card">
            <form method="GET" action="<?= url('/absensi/rekap'); ?>" id="filter-form">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                        <select name="tahun_ajaran_id" class="form-select" required>
                            <?php foreach ($tahunAjaranList as $ta) : ?>
                                <option value="<?= (int) $ta['id']; ?>" 
                                        <?= $filter['tahun_ajaran_id'] == $ta['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($ta['tahun'], ENT_QUOTES); ?> - Semester <?= htmlspecialchars($ta['semester'], ENT_QUOTES); ?>
                                    <?= $ta['is_active'] ? '✓ (Aktif)' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Kelas <span class="text-danger">*</span></label>
                        <select name="kelas_id" class="form-select" id="filter-kelas" required>
                            <option value="">– Pilih Kelas –</option>
                            <?php foreach ($kelas as $k) : ?>
                                <option value="<?= (int) $k['id']; ?>" 
                                        <?= $filter['kelas_id'] == $k['id'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($k['nama_kelas'], ENT_QUOTES); ?> (Tingkat <?= htmlspecialchars($k['tingkat'], ENT_QUOTES); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Tipe Rekap</label>
                        <select name="tipe" class="form-select" id="tipe-rekap">
                            <option value="bulanan" <?= $filter['tipe'] === 'bulanan' ? 'selected' : ''; ?>>Bulanan</option>
                            <option value="semester" <?= $filter['tipe'] === 'semester' ? 'selected' : ''; ?>>Semester</option>
                        </select>
                    </div>

                    <div class="col-md-2" id="filter-bulan">
                        <label class="form-label">Bulan</label>
                        <select name="bulan" class="form-select">
                            <?php
                            $bulanList = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                                          'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
foreach ($bulanList as $idx => $namaBulan) :
    ?>
                                <option value="<?= $idx + 1; ?>" <?= $filter['bulan'] == ($idx + 1) ? 'selected' : ''; ?>>
                                    <?= $namaBulan; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2" id="filter-tahun">
                        <label class="form-label">Tahun</label>
                        <select name="tahun" class="form-select">
                            <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--) : ?>
                                <option value="<?= $y; ?>" <?= $filter['tahun'] == $y ? 'selected' : ''; ?>>
                                    <?= $y; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-md-12 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary">🔍 Tampilkan</button>
                        <a href="/absensi/rekap" class="btn btn-secondary">Reset</a>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Statistik Rekap -->
        <?php if (!empty($rekap)) : ?>
        <div class="card-footer bg-light border-top">
            <h6 class="mb-3 fw-bold">📊 Statistik</h6>
            <div class="row text-center">
                <div class="col-md-3">
                    <div class="stat-box p-3 rounded" style="background: #d4edda; border: 1px solid #c3e6cb;">
                        <div class="stat-number" style="font-size: 1.8rem; font-weight: bold; color: #155724;">
                            <?=
                            $filter['kelas_id'] === 0 ? array_sum(array_column($rekap, 'hadir')) : array_sum(array_column($rekap, 'hadir'));
            ?>
                        </div>
                        <div class="stat-label" style="color: #155724; font-size: 0.9rem;">✅ Hadir</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box p-3 rounded" style="background: #fff3cd; border: 1px solid #ffeeba;">
                        <div class="stat-number" style="font-size: 1.8rem; font-weight: bold; color: #856404;">
                            <?=
            $filter['kelas_id'] === 0 ? array_sum(array_column($rekap, 'sakit')) : array_sum(array_column($rekap, 'sakit'));
            ?>
                        </div>
                        <div class="stat-label" style="color: #856404; font-size: 0.9rem;">🤒 Sakit</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box p-3 rounded" style="background: #d1ecf1; border: 1px solid #bee5eb;">
                        <div class="stat-number" style="font-size: 1.8rem; font-weight: bold; color: #0c5460;">
                            <?=
            $filter['kelas_id'] === 0 ? array_sum(array_column($rekap, 'izin')) : array_sum(array_column($rekap, 'izin'));
            ?>
                        </div>
                        <div class="stat-label" style="color: #0c5460; font-size: 0.9rem;">📋 Izin</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-box p-3 rounded" style="background: #f8d7da; border: 1px solid #f5c6cb;">
                        <div class="stat-number" style="font-size: 1.8rem; font-weight: bold; color: #721c24;">
                            <?=
            $filter['kelas_id'] === 0 ? array_sum(array_column($rekap, 'alpa')) : array_sum(array_column($rekap, 'alpa'));
            ?>
                        </div>
                        <div class="stat-label" style="color: #721c24; font-size: 0.9rem;">❌ Alpa</div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($rekap)) : ?>
        <div class="card shadow">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    Rekap <?= ucfirst($filter['tipe']); ?>
                    <?php if ($filter['tipe'] === 'bulanan') : ?>
                        - <?= $bulanList[$filter['bulan'] - 1]; ?> <?= $filter['tahun']; ?>
                    <?php else : ?>
                        - <?= $tahunAjaranSelected ? htmlspecialchars($tahunAjaranSelected['tahun'], ENT_QUOTES) : 'Semester'; ?> (Semester <?= $tahunAjaranSelected ? htmlspecialchars($tahunAjaranSelected['semester'], ENT_QUOTES) : ''; ?>)
                    <?php endif; ?>
                    <?php if ($tahunAjaranSelected && $filter['kelas_id'] > 0) : ?>
                        <br><small class="text-muted">
                            📅 <?= htmlspecialchars($tahunAjaranSelected['tahun'], ENT_QUOTES); ?> (Semester <?= htmlspecialchars($tahunAjaranSelected['semester'], ENT_QUOTES); ?>) 
                            | 📚 Kelas <?= $kelasSelected ? htmlspecialchars($kelasSelected['nama_kelas'], ENT_QUOTES) : 'N/A'; ?>
                        </small>
                    <?php endif; ?>
                    <?php if ($filter['kelas_id'] === 0) : ?>
                        <small class="text-muted">(Semua Kelas)</small>
                    <?php endif; ?>
                </h5>
                <?php
                $exportQuery = http_build_query([
                    'tahun_ajaran_id' => $filter['tahun_ajaran_id'],
                    'kelas_id' => $filter['kelas_id'],
                    'tipe' => $filter['tipe'],
                    'bulan' => $filter['tipe'] === 'bulanan' ? $filter['bulan'] : null,
                    'tahun' => $filter['tahun'],
                ]);
                $exportUrl = url('/absensi/rekap') . '?' . $exportQuery;
                ?>
                <div class="btn-group btn-group-sm">
                    <a href="<?= $exportUrl; ?>&format=pdf" class="btn btn-success">📄 PDF</a>
                    <a href="<?= $exportUrl; ?>&format=excel" class="btn btn-outline-success">📊 Excel</a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <?php if ($filter['kelas_id'] === 0) : ?>
                        <!-- Tabel Ringkasan Per Kelas -->
                        <table class="table table-hover table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Kelas</th>
                                    <th class="text-center">Tingkat</th>
                                    <th class="text-center">Total Siswa</th>
                                    <th class="text-center" width="10%">
                                        <span class="badge bg-success">Hadir</span>
                                    </th>
                                    <th class="text-center" width="10%">
                                        <span class="badge bg-warning">Sakit</span>
                                    </th>
                                    <th class="text-center" width="10%">
                                        <span class="badge bg-info">Izin</span>
                                    </th>
                                    <th class="text-center" width="10%">
                                        <span class="badge bg-danger">Alpa</span>
                                    </th>
                                    <th class="text-center" width="10%">Total Hari</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rekap as $idx => $r) : ?>
                                    <tr>
                                        <td><?= $idx + 1; ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($r['nama_kelas'], ENT_QUOTES); ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary"><?= htmlspecialchars($r['tingkat'], ENT_QUOTES); ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?= (int) $r['total_siswa']; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-success"><?= (int) $r['hadir']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-warning"><?= (int) $r['sakit']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info"><?= (int) $r['izin']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-danger"><?= (int) $r['alpa']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <strong><?= (int) $r['total_hari']; ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-secondary">
                                <tr>
                                    <th colspan="4" class="text-end">TOTAL:</th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'hadir')); ?></th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'sakit')); ?></th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'izin')); ?></th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'alpa')); ?></th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'total_hari')); ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    <?php else : ?>
                        <!-- Tabel Detail Per Siswa -->
                        <table class="table table-hover table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Siswa</th>
                                    <th class="text-center">
                                        <span class="badge bg-success">Hadir</span>
                                    </th>
                                    <th class="text-center">
                                        <span class="badge bg-warning">Sakit</span>
                                    </th>
                                    <th class="text-center" width="12%">
                                        <span class="badge bg-info">Izin</span>
                                    </th>
                                    <th class="text-center" width="12%">
                                        <span class="badge bg-danger">Alpa</span>
                                    </th>
                                    <th class="text-center" width="10%">Total Hari</th>
                                    <th class="text-center" width="12%">% Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rekap as $idx => $r) : ?>
                                    <?php
                    $totalHari = (int) $r['total_hari'];
                                    $persenHadir = $totalHari > 0 ? round(($r['hadir'] / $totalHari) * 100, 1) : 0;
                                    $badgeClass = $persenHadir >= 75 ? 'bg-success' : ($persenHadir >= 50 ? 'bg-warning' : 'bg-danger');
                                    ?>
                                    <tr>
                                        <td><?= $idx + 1; ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($r['nama_lengkap'], ENT_QUOTES); ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-success"><?= (int) $r['hadir']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-warning"><?= (int) $r['sakit']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info"><?= (int) $r['izin']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-danger"><?= (int) $r['alpa']; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <strong><?= $totalHari; ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= $badgeClass; ?>"><?= $persenHadir; ?>%</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-secondary">
                                <tr>
                                    <th colspan="2" class="text-end">TOTAL:</th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'hadir')); ?></th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'sakit')); ?></th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'izin')); ?></th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'alpa')); ?></th>
                                    <th class="text-center"><?= array_sum(array_column($rekap, 'total_hari')); ?></th>
                                    <th></th>
                                </tr>
                            </tfoot>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php else : ?>
        <div class="alert alert-secondary">
            ℹ️ Pilih periode untuk menampilkan rekap absensi.
        </div>
    <?php endif; ?>

    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted">📝 Keterangan</h6>
                    <ul class="mb-0">
                        <li><span class="badge bg-success">Hijau</span> = Kehadiran ≥ 75%</li>
                        <li><span class="badge bg-warning">Kuning</span> = Kehadiran 50-74%</li>
                        <li><span class="badge bg-danger">Merah</span> = Kehadiran < 50%</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('filter-form');
    const tipeRekap = document.getElementById('tipe-rekap');
    const filterBulan = document.getElementById('filter-bulan');
    const filterTahun = document.getElementById('filter-tahun');
    const filterKelas = document.getElementById('filter-kelas');

    // Toggle visibility filter bulan/tahun saat tipe berubah
    const toggleFilters = () => {
        const isBulanan = tipeRekap.value === 'bulanan';
        filterBulan.style.display = isBulanan ? 'block' : 'none';
        filterTahun.style.display = isBulanan ? 'block' : 'none';
    };

    if (tipeRekap) {
        toggleFilters();
        tipeRekap.addEventListener('change', toggleFilters);
    }

    // Validasi form: kelas harus dipilih
    if (filterForm) {
        filterForm.addEventListener('submit', (e) => {
            if (!filterKelas.value) {
                e.preventDefault();
                UI.toast('warning', 'Silakan pilih kelas terlebih dahulu');
                filterKelas.focus();
                return false;
            }
        });
    }

    // Export button (placeholder)
    const btnExport = document.getElementById('btn-export');
    if (btnExport) {
        btnExport.addEventListener('click', () => {
            UI.toast('info', 'Fitur export akan tersedia pada update berikutnya');
        });
    }
});
</script>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

