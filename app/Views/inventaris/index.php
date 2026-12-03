<?php
/**
 * View: Daftar Inventaris
 * Data: $statistik, $statistikKategori, $kategoriList, $kondisiList, $statusList
 */
?>

<!-- App container with config data for JS -->
<div id="inventaris-app"
     data-kategori='<?= htmlspecialchars(json_encode($kategoriList), ENT_QUOTES, 'UTF-8'); ?>'
     data-kondisi='<?= htmlspecialchars(json_encode($kondisiList), ENT_QUOTES, 'UTF-8'); ?>'
     data-status='<?= htmlspecialchars(json_encode($statusList), ENT_QUOTES, 'UTF-8'); ?>'>

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-left">
            <h1>Manajemen Inventaris</h1>
            <p>Kelola seluruh aset dan barang milik sekolah</p>
        </div>
        <div class="page-header-right">
            <a href="/inventaris/tambah" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Barang
            </a>
        </div>
    </div>

    <!-- Statistik Cards -->
    <div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:1.5rem;">
        <div class="stat-card" style="background:#fff;border-radius:8px;padding:1rem;box-shadow:0 1px 4px rgba(0,0,0,.08);border-left:4px solid #0d6efd;">
            <div style="font-size:.8rem;color:#6c757d;text-transform:uppercase;letter-spacing:.05em;">Total Jenis Barang</div>
            <div style="font-size:2rem;font-weight:700;color:#0d6efd;"><?= number_format((int) ($statistik['total'] ?? 0)); ?></div>
            <div style="font-size:.8rem;color:#6c757d;"><?= number_format((int) ($statistik['total_unit'] ?? 0)); ?> unit keseluruhan</div>
        </div>
        <div class="stat-card" style="background:#fff;border-radius:8px;padding:1rem;box-shadow:0 1px 4px rgba(0,0,0,.08);border-left:4px solid #198754;">
            <div style="font-size:.8rem;color:#6c757d;text-transform:uppercase;letter-spacing:.05em;">Kondisi Baik</div>
            <div style="font-size:2rem;font-weight:700;color:#198754;"><?= number_format((int) ($statistik['baik'] ?? 0)); ?></div>
            <div style="font-size:.8rem;color:#6c757d;">Tersedia: <?= number_format((int) ($statistik['tersedia'] ?? 0)); ?></div>
        </div>
        <div class="stat-card" style="background:#fff;border-radius:8px;padding:1rem;box-shadow:0 1px 4px rgba(0,0,0,.08);border-left:4px solid #ffc107;">
            <div style="font-size:.8rem;color:#6c757d;text-transform:uppercase;letter-spacing:.05em;">Rusak Ringan</div>
            <div style="font-size:2rem;font-weight:700;color:#ffc107;"><?= number_format((int) ($statistik['rusak_ringan'] ?? 0)); ?></div>
            <div style="font-size:.8rem;color:#6c757d;">Perbaikan: <?= number_format((int) ($statistik['perbaikan'] ?? 0)); ?></div>
        </div>
        <div class="stat-card" style="background:#fff;border-radius:8px;padding:1rem;box-shadow:0 1px 4px rgba(0,0,0,.08);border-left:4px solid #dc3545;">
            <div style="font-size:.8rem;color:#6c757d;text-transform:uppercase;letter-spacing:.05em;">Rusak Berat</div>
            <div style="font-size:2rem;font-weight:700;color:#dc3545;"><?= number_format((int) ($statistik['rusak_berat'] ?? 0)); ?></div>
        </div>
        <div class="stat-card" style="background:#fff;border-radius:8px;padding:1rem;box-shadow:0 1px 4px rgba(0,0,0,.08);border-left:4px solid #6f42c1;">
            <div style="font-size:.8rem;color:#6c757d;text-transform:uppercase;letter-spacing:.05em;">Total Nilai Aset</div>
            <div style="font-size:1.3rem;font-weight:700;color:#6f42c1;">Rp <?= number_format((float) ($statistik['total_nilai'] ?? 0), 0, ',', '.'); ?></div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar" style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:1rem;align-items:center;">
        <input type="text" id="search-inventaris" class="form-control"
               placeholder="Cari nama / kode barang / lokasi..." style="max-width:280px;">
        <select id="filter-kategori" class="form-control" style="max-width:180px;">
            <option value="">— Semua Kategori —</option>
            <?php foreach ($kategoriList as $key => $label) : ?>
                <option value="<?= htmlspecialchars($key, ENT_QUOTES); ?>"><?= htmlspecialchars($label, ENT_QUOTES); ?></option>
            <?php endforeach; ?>
        </select>
        <select id="filter-kondisi" class="form-control" style="max-width:160px;">
            <option value="">— Semua Kondisi —</option>
            <?php foreach ($kondisiList as $key => $label) : ?>
                <option value="<?= htmlspecialchars($key, ENT_QUOTES); ?>"><?= htmlspecialchars($label, ENT_QUOTES); ?></option>
            <?php endforeach; ?>
        </select>
        <select id="filter-status" class="form-control" style="max-width:160px;">
            <option value="">— Semua Status —</option>
            <?php foreach ($statusList as $key => $label) : ?>
                <option value="<?= htmlspecialchars($key, ENT_QUOTES); ?>"><?= htmlspecialchars($label, ENT_QUOTES); ?></option>
            <?php endforeach; ?>
        </select>
        <button id="btn-reset-filter" class="btn btn-outline">Reset</button>
    </div>

    <!-- Tabel -->
    <div class="table-responsive">
        <table class="data-table" id="tabel-inventaris">
            <thead>
                <tr>
                    <th width="50">No</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Kondisi</th>
                    <th>Status</th>
                    <th>Jumlah</th>
                    <th>Lokasi</th>
                    <th width="130">Aksi</th>
                </tr>
            </thead>
            <tbody id="tbody-inventaris">
                <tr>
                    <td colspan="9" class="text-center">
                        <div class="spinner"></div>
                        <p>Memuat data...</p>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="pagination-inventaris" class="pagination-wrapper" style="margin-top:1rem;"></div>

</div>

<!-- Modal: Update Kondisi / Status (quick edit) -->
<div class="modal fade" id="modal-kondisi" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update Kondisi &amp; Status</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="kondisi-item-id">
                <div class="mb-3">
                    <label class="form-label">Nama Barang</label>
                    <input type="text" id="kondisi-item-nama" class="form-control" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label">Kondisi <span class="text-danger">*</span></label>
                    <select id="kondisi-kondisi" class="form-control">
                        <?php foreach ($kondisiList as $k => $l) : ?>
                            <option value="<?= $k; ?>"><?= htmlspecialchars($l); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select id="kondisi-status" class="form-control">
                        <?php foreach ($statusList as $k => $l) : ?>
                            <option value="<?= $k; ?>"><?= htmlspecialchars($l); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Keterangan Perubahan</label>
                    <textarea id="kondisi-keterangan" class="form-control" rows="2"
                              placeholder="Alasan perubahan kondisi (opsional)..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btn-simpan-kondisi" class="btn btn-primary">Simpan</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Konfirmasi Hapus -->
<div class="modal fade" id="modal-hapus" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pindah ke Gudang?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Data <strong id="hapus-nama-barang"></strong> tidak akan hilang dan dapat dikembalikan kapan saja oleh Admin.</p>
            </div>
            <div class="modal-footer">
                <input type="hidden" id="hapus-item-id">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btn-konfirmasi-hapus" class="btn btn-danger">🗑️ Pindah ke Gudang</button>
            </div>
        </div>
    </div>
</div>
