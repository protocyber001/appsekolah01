<?php
extract($viewData ?? []);
?>

<!-- Header -->
<div class="header-section mb-4">
    <div class="row align-items-center">
        <div class="col">
            <h1 class="h3 mb-0">
                <i class="fas fa-hammer-wrench text-primary"></i>
                Pemeliharaan & Perbaikan Aset
            </h1>
        </div>
        <div class="col-auto">
            <button class="btn btn-primary" id="btn-tambah">
                <i class="fas fa-plus"></i> Tambah Pemeliharaan
            </button>
        </div>
    </div>
</div>

<!-- Statistik Cards -->
<div class="row mb-4 stats-grid">
    <div class="col-lg-3">
        <div class="card card-stat shadow-sm">
            <div class="card-body">
                <div class="row">
                    <div class="col-8">
                        <div class="stat-value"><?= $statistik['total'] ?? 0; ?></div>
                        <div class="stat-label">Total Pemeliharaan</div>
                    </div>
                    <div class="col-4 text-end">
                        <i class="fas fa-list fa-2x text-primary opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card card-stat shadow-sm">
            <div class="card-body">
                <div class="row">
                    <div class="col-8">
                        <div class="stat-value"><?= $statistik['terjadwal'] ?? 0; ?></div>
                        <div class="stat-label">Terjadwal</div>
                    </div>
                    <div class="col-4 text-end">
                        <i class="fas fa-calendar text-warning fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card card-stat shadow-sm">
            <div class="card-body">
                <div class="row">
                    <div class="col-8">
                        <div class="stat-value"><?= $statistik['sedang_dikerjakan'] ?? 0; ?></div>
                        <div class="stat-label">Sedang Dikerjakan</div>
                    </div>
                    <div class="col-4 text-end">
                        <i class="fas fa-cog fa-2x text-info opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card card-stat shadow-sm">
            <div class="card-body">
                <div class="row">
                    <div class="col-8">
                        <div class="stat-value"><?= $statistik['selesai'] ?? 0; ?></div>
                        <div class="stat-label">Selesai</div>
                    </div>
                    <div class="col-4 text-end">
                        <i class="fas fa-check-circle fa-2x text-success opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Search -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Cari Aset / Teknisi</label>
                <input type="text" class="form-control" id="search" placeholder="Nama barang, teknisi...">
            </div>

            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select class="form-select" id="status">
                    <option value="">Semua Status</option>
                    <?php foreach ($statusList ?? [] as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key); ?>">
                            <?= htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Tipe</label>
                <select class="form-select" id="tipe">
                    <option value="">Semua Tipe</option>
                    <?php foreach ($tikeList ?? [] as $key => $label): ?>
                        <option value="<?= htmlspecialchars($key); ?>">
                            <?= htmlspecialchars($label); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-outline-secondary w-100" id="btn-reset">
                    <i class="fas fa-redo"></i> Reset
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Data Table -->
<div class="card shadow-sm">
    <div class="card-body">
        <div class="loading-spinner d-none" id="loading">
            <div class="spinner-border text-primary" role="status"></div>
        </div>

        <div id="table-container">
            <table class="table table-hover mb-0" id="data-table">
                <thead class="table-light">
                    <tr>
                        <th>Aset</th>
                        <th>Tipe</th>
                        <th>Tanggal Mulai</th>
                        <th>Teknisi</th>
                        <th>Biaya</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Populated by JS -->
                </tbody>
            </table>
            <div class="text-center text-muted py-4" id="empty-state">
                <i class="fas fa-inbox fa-3x mb-3 opacity-50"></i>
                <p>Belum ada data pemeliharaan</p>
            </div>
        </div>

        <!-- Pagination -->
        <nav id="pagination-container" class="mt-4"></nav>
    </div>
</div>

<!-- Modals -->

<!-- Modal Status Update -->
<div class="modal fade" id="modal-status" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="form-status">
                    <input type="hidden" id="status-pemeliharaan-id">
                    <div class="mb-3">
                        <label class="form-label">Status Baru</label>
                        <select class="form-select" id="status-baru" required>
                            <option value="">-- Pilih Status --</option>
                            <?php foreach ($statusList ?? [] as $key => $label): ?>
                                <option value="<?= htmlspecialchars($key); ?>">
                                    <?= htmlspecialchars($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan (Opsional)</label>
                        <textarea class="form-control" id="status-keterangan" rows="3" placeholder="Catatan perubahan status..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btn-submit-status">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="modal-hapus" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus pemeliharaan ini?</p>
                <p class="text-muted"><small>Data akan dipindahkan ke gudang dan dapat dikembalikan kapan saja.</small></p>
            </div>
            <div class="modal-footer">
                <input type="hidden" id="hapus-pemeliharaan-id">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btn-submit-hapus">Pindah ke Gudang</button>
            </div>
        </div>
    </div>
</div>

<!-- Data attributes untuk JS -->
<div id="app"
     data-bs-tike-list='<?= htmlspecialchars(json_encode($tikeList ?? []), ENT_QUOTES); ?>'
     data-bs-status-list='<?= htmlspecialchars(json_encode($statusList ?? []), ENT_QUOTES); ?>'
     style="display: none;"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    PemeliharaanModule.init();
});
</script>
