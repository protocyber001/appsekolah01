<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div class="container-fluid">
    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-center">
        <div>
            <h1>💳 Generate Tagihan SPP</h1>
            <p class="text-muted">Buat tagihan SPP bulanan untuk semua siswa aktif</p>
        </div>
        <a href="/spp" class="btn btn-outline-secondary">← Kembali</a>
    </div>

    <!-- Form Generate -->
    <div class="card">
        <div class="card-body">
            <form id="form-generate-tagihan" 
                  data-action="<?= url('/spp/generate'); ?>"
                  data-method="POST">
                
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="bulan-generate" class="form-label">Bulan <span class="text-danger">*</span></label>
                        <select class="form-select" id="bulan-generate" name="bulan" required>
                            <?php for ($b = 1; $b <= 12; $b++) : ?>
                                <option value="<?= $b; ?>" <?= $b == date('n') ? 'selected' : ''; ?>>
                                    <?= date('F', mktime(0, 0, 0, $b, 1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="tahun-generate" class="form-label">Tahun <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="tahun-generate" name="tahun" 
                               value="<?= date('Y'); ?>" min="2000" required>
                    </div>

                    <div class="col-md-4">
                        <label for="tahun-ajaran-generate" class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                        <input type="hidden" name="tahun_ajaran_id" value="<?= $tahunAjaranAktif['id'] ?? 0; ?>">
                        <input type="text" class="form-control" disabled 
                               value="<?= htmlspecialchars($tahunAjaranAktif['tahun'] ?? '-'); ?>">
                        <small class="form-text text-muted">(Otomatis Tahun Ajaran Aktif)</small>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="nominal-spp" class="form-label">Nominal SPP <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" id="nominal-spp" name="nominal" 
                                   value="<?= $nominalDefault; ?>" step="1000" min="1000" required>
                        </div>
                    </div>
                </div>

                <!-- Alert jika sudah di-generate -->
                <div class="alert alert-info d-none" id="alert-sudah-generate" role="alert">
                    ℹ️ Tagihan untuk bulan ini sudah pernah di-generate sebelumnya
                </div>

                <!-- Preview -->
                <div class="alert alert-light border" id="preview-generate">
                    <strong>Preview:</strong><br>
                    Akan membuat tagihan untuk semua siswa aktif di tahun ajaran 
                    <strong id="preview-ta">-</strong>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary" id="btn-generate">
                        ✅ Generate Tagihan
                    </button>
                    <a href="/spp" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar Hasil Generate Tagihan -->
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="mb-0">📋 Daftar Hasil Generate Tagihan</h5>
        </div>
        <div class="card-body">
            <?php if (empty($daftarGenerate)) : ?>
                <p class="text-muted mb-0">Belum ada tagihan yang di-generate.</p>
            <?php else : ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Bulan</th>
                                <th>Tahun</th>
                                <th>Tahun Ajaran</th>
                                <th class="text-center">Jumlah Tagihan</th>
                                <th class="text-end">Nominal/Siswa</th>
                                <th class="text-end">Total Nominal</th>
                                <th class="text-center">Lunas</th>
                                <th class="text-center">Belum</th>
                                <th class="text-end">Tunggakan</th>
                                <th>Waktu Generate</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-daftar-generate">
                            <tr>
                                <td colspan="11" class="text-center text-muted">Memuat data...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
