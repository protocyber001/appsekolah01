<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div id="spp-app" class="container-fluid">
    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-center">
        <div>
            <h1>💰 Pembayaran SPP</h1>
            <p class="text-muted">Kelola pembayaran SPP siswa</p>
        </div>
        <?php if (!($isSiswa ?? false)) : ?>
            <a href="<?= url('/spp/tagihan') ?>" class="btn btn-primary">
                💳 Generate Tagihan
            </a>
        <?php endif; ?>
    </div>

    <!-- Statistics Cards -->
    <?php if (!($isSiswa ?? false)) : ?>
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card bg-primary text-white">
                <div class="stat-value" id="stat-pemasukan">Rp 0</div>
                <div class="stat-label">Pemasukan Bulan Ini</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-info text-white">
                <div class="stat-value" id="stat-total-tagihan"><?= $statistik['total_tagihan_bulan_ini'] ?? 0 ?></div>
                <div class="stat-label">Total Tagihan</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-success text-white">
                <div class="stat-value" id="stat-lunas"><?= $statistik['total_lunas_bulan_ini'] ?? 0 ?></div>
                <div class="stat-label">Sudah Lunas</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card bg-warning text-white">
                <div class="stat-value" id="stat-belum"><?= $statistik['total_belum_bulan_ini'] ?? 0 ?></div>
                <div class="stat-label">Belum Bayar</div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-card bg-success text-white">
                <div class="stat-value" id="stat-pemasukan-hari-ini">Rp 0</div>
                <div class="stat-label">Pemasukan Hari Ini</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-info text-white">
                <div class="stat-value" id="stat-pemasukan-minggu-ini">Rp 0</div>
                <div class="stat-label">Pemasukan Minggu Ini</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-danger text-white">
                <div class="stat-value" id="stat-tunggakan">Rp 0</div>
                <div class="stat-label">Total Tunggakan</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-secondary text-white">
                <div class="stat-value" id="stat-persentase">0%</div>
                <div class="stat-label">% Kepatuhan Bayar</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card bg-dark text-white">
                <div class="stat-value" id="stat-rekap">→</div>
                <div class="stat-label"><a href="<?= url('/spp/rekap') ?>" class="text-white text-decoration-none">Lihat Rekap Bulanan</a></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filter Card -->
    <?php if (!($isSiswa ?? false)) : ?>
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">Filter Pencarian</h5>
            <div class="row g-3">
                <div class="col-md-2">
                    <label for="filter-tahun-ajaran" class="form-label">Tahun Ajaran</label>
                    <select class="form-select" id="filter-tahun-ajaran">
                        <option value="">-- Semua --</option>
                        <?php foreach ($tahunAjaran ?? [] as $ta) : ?>
                            <option value="<?= (int)$ta['id'] ?>" <?= ($tahunAjaranId ?? 0) == $ta['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ta['tahun'], ENT_QUOTES, 'UTF-8') ?> - Sem <?= (int)$ta['semester'] ?>
                                <?= $ta['is_active'] ? ' (Aktif)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="filter-bulan" class="form-label">Bulan</label>
                    <select class="form-select" id="filter-bulan">
                        <?php for ($b = 1; $b <= 12; $b++) : ?>
                            <option value="<?= $b ?>" <?= $b == ($bulan ?? 1) ? 'selected' : '' ?>>
                                <?= date('F', mktime(0, 0, 0, $b, 1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="filter-tahun" class="form-label">Tahun</label>
                    <input type="number" class="form-control" id="filter-tahun" value="<?= $tahun ?? date('Y') ?>" min="2000">
                </div>
                <div class="col-md-3">
                    <label for="filter-kelas" class="form-label">Kelas</label>
                    <select class="form-select" id="filter-kelas">
                        <option value="">-- Semua Kelas --</option>
                        <?php foreach ($kelas ?? [] as $k) : ?>
                            <option value="<?= $k['id'] ?>" <?= $k['id'] == ($kelasId ?? 0) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($k['nama_kelas']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">&nbsp;</label><br>
                    <button type="button" class="btn btn-primary" id="btn-filter-spp">
                        🔍 Filter
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- SPP Table -->
    <div class="card">
        <div class="card-body">
            <h5 class="card-title mb-3">Daftar SPP</h5>
            <div class="table-responsive">
                <table class="table table-hover" id="tabel-spp">
                    <thead class="table-light">
                        <tr>
                            <th width="50">No</th>
                            <th>Nama Siswa</th>
                            <?php if (!($isSiswa ?? false)) : ?>
                                <th>Kelas</th>
                                <th>Bulan/Tahun</th>
                            <?php endif; ?>
                            <th width="120" class="text-end">Nominal</th>
                            <th>Tgl Bayar</th>
                            <th>Metode</th>
                            <th class="text-center">Status</th>
                            <th width="150" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-spp">
                        <tr>
                            <td colspan="<?= ($isSiswa ?? false) ? '7' : '9' ?>" class="text-center text-muted">
                                <?php if ($isSiswa ?? false) : ?>
                                    Tidak ada data SPP
                                <?php else : ?>
                                    Pilih filter bulan dan tahun untuk melihat data
                                <?php endif; ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Riwayat SPP per Tahun Ajaran (untuk lihat tunggakan dari tahun sebelumnya) -->
    <?php if (!($isSiswa ?? false)) : ?>
    <div class="card mt-4">
        <div class="card-body">
            <h5 class="card-title mb-3">📊 Riwayat SPP per Tahun Ajaran</h5>
            <p class="text-muted mb-3">Ringkasan pembayaran SPP dari semua tahun ajaran - gunakan untuk mengecek tunggakan dari tahun sebelumnya</p>
            <div class="table-responsive">
                <table class="table table-sm table-hover" id="tabel-riwayat-spp">
                    <thead class="table-light">
                        <tr>
                            <th>Tahun Ajaran</th>
                            <th class="text-center">Total Siswa</th>
                            <th class="text-end">Total Tagihan</th>
                            <th class="text-end">Total Bayar</th>
                            <th class="text-end">Tunggakan</th>
                            <th class="text-center">Lunas</th>
                            <th class="text-center">Belum</th>
                            <th class="text-center">% Kepatuhan</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-riwayat-spp">
                        <tr>
                            <td colspan="8" class="text-center text-muted">Memuat data...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.stat-card {
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}
.stat-value {
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 5px;
}
.stat-label {
    font-size: 12px;
    opacity: 0.9;
}
</style>
