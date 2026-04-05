<?php
/**
 * View: Hasil Seleksi PPDB (Admin)
 * Path: app/Views/admin/ppdb/seleksi-hasil.php
 */
?>

<div class="container-fluid mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h3 class="page-title">
                <i class="fas fa-chart-bar"></i> Hasil Seleksi
            </h3>
            <p class="text-muted">
                <?= htmlspecialchars($tahun_ajaran['nama'] ?? 'N/A') ?> - 
                <?= htmlspecialchars($seleksi['nama'] ?? 'Reguler') ?>
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/admin/ppdb/seleksi/' . (int)$seleksi['id']) ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <!-- Summary Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title text-success mb-0"><?= (int)($statistikHasil['diterima'] ?? 0) ?></h4>
                    <p class="text-muted small mb-0">Diterima</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title text-warning mb-0"><?= (int)($statistikHasil['cadangan'] ?? 0) ?></h4>
                    <p class="text-muted small mb-0">Cadangan</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title text-danger mb-0"><?= (int)($statistikHasil['ditolak'] ?? 0) ?></h4>
                    <p class="text-muted small mb-0">Ditolak</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="card-title text-primary mb-0"><?= (int)($statistikHasil['total'] ?? 0) ?></h4>
                    <p class="text-muted small mb-0">Total</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="row mb-3">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" class="form-control" id="searchInput" placeholder="Cari nama, email..." />
            </div>
        </div>
        <div class="col-md-3">
            <select id="filterStatus" class="form-select">
                <option value="">-- Semua Status --</option>
                <option value="diterima">Diterima</option>
                <option value="cadangan">Cadangan</option>
                <option value="ditolak">Ditolak</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="button" class="btn btn-outline-secondary w-100" id="btnExport">
                <i class="fas fa-download"></i> Export
            </button>
        </div>
    </div>

    <!-- Results Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0" id="tableHasil">
                <thead class="table-light">
                    <tr>
                        <th width="5%">Ranking</th>
                        <th width="5%">No</th>
                        <th width="20%">Nama Calon</th>
                        <th width="15%">Email</th>
                        <th width="10%">Nilai Tes</th>
                        <th width="10%">Status</th>
                        <th width="15%">Catatan</th>
                        <th width="5%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($hasilList)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <p class="text-muted">Belum ada hasil seleksi. Jalankan proses seleksi terlebih dahulu.</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($hasilList as $no => $hasil): ?>
                        <tr data-hasil-id="<?= (int)$hasil['id'] ?>" class="hasil-row">
                            <td class="text-center fw-bold">
                                <?php if ($hasil['urutan_rangking']): ?>
                                <span class="badge bg-info">#<?= (int)$hasil['urutan_rangking'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><?= $no + 1 ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($hasil['nama_lengkap'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($hasil['email'] ?? '-') ?></td>
                            <td class="text-center">
                                <?php if ($hasil['nilai_tes'] !== null): ?>
                                <strong><?= number_format($hasil['nilai_tes'], 2) ?></strong>
                                <?php else: ?>
                                <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $statusBadges = [
                                    'diterima' => 'success',
                                    'ditolak' => 'danger',
                                    'cadangan' => 'warning',
                                ];
                                $status = $hasil['status'] ?? 'ditolak';
                                $badgeClass = $statusBadges[$status] ?? 'secondary';
                                ?>
                                <span class="badge bg-<?= $badgeClass ?> status-badge" data-status="<?= $status ?>">
                                    <?= ucfirst($status) ?>
                                </span>
                            </td>
                            <td class="small">
                                <span class="catatan-text"><?= htmlspecialchars($hasil['catatan'] ?? '-') ?></span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-warning btn-edit" 
                                            data-id="<?= (int)$hasil['id'] ?>" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if (!empty($pagination)): ?>
    <div class="row mt-3">
        <div class="col-md-12">
            <nav>
                <ul class="pagination pagination-sm justify-content-center">
                    <?php foreach ($pagination as $link): ?>
                        <?php if ($link['active']): ?>
                        <li class="page-item active">
                            <span class="page-link"><?= htmlspecialchars($link['label']) ?></span>
                        </li>
                        <?php elseif ($link['url']): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= htmlspecialchars($link['url']) ?>">
                                <?= htmlspecialchars($link['label']) ?>
                            </a>
                        </li>
                        <?php else: ?>
                        <li class="page-item disabled">
                            <span class="page-link"><?= htmlspecialchars($link['label']) ?></span>
                        </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Edit Hasil -->
<div class="modal fade" id="modalEditHasil" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Hasil Seleksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nama Calon</label>
                    <p id="editNamaCalon" class="text-muted"></p>
                </div>

                <div class="mb-3">
                    <label for="editStatus" class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="editStatus">
                        <option value="diterima">✓ Diterima</option>
                        <option value="cadangan">⟳ Cadangan</option>
                        <option value="ditolak">✗ Ditolak</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="editNilaiTes" class="form-label fw-bold">Nilai Tes</label>
                    <input type="number" class="form-control" id="editNilaiTes" step="0.01" />
                </div>

                <div class="mb-3">
                    <label for="editUrutanRangking" class="form-label fw-bold">Urutan Ranking</label>
                    <input type="number" class="form-control" id="editUrutanRangking" />
                </div>

                <div class="mb-3">
                    <label for="editCatatan" class="form-label fw-bold">Catatan</label>
                    <textarea class="form-control" id="editCatatan" rows="3" placeholder="Catatan khusus untuk calon ini"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="btnSaveEdit">Simpan Perubahan</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('modalEditHasil'));
    let currentHasilId = null;
    
    // Edit button
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', async function() {
            currentHasilId = this.dataset.id;
            const row = document.querySelector(`tr[data-hasil-id="${currentHasilId}"]`);
            
            try {
                const response = await Api.get('<?= url('/api/ppdb/hasil') ?>/' + currentHasilId);
                
                if (response.success) {
                    const hasil = response.data;
                    document.getElementById('editNamaCalon').textContent = hasil.nama_lengkap;
                    document.getElementById('editStatus').value = hasil.status;
                    document.getElementById('editNilaiTes').value = hasil.nilai_tes || '';
                    document.getElementById('editUrutanRangking').value = hasil.urutan_rangking || '';
                    document.getElementById('editCatatan').value = hasil.catatan || '';
                    
                    modal.show();
                } else {
                    UI.toast('Gagal memuat data', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                UI.toast('Terjadi kesalahan', 'error');
            }
        });
    });
    
    // Save edit
    document.getElementById('btnSaveEdit').addEventListener('click', async function() {
        if (!currentHasilId) return;
        
        const status = document.getElementById('editStatus').value;
        const nilaiTes = document.getElementById('editNilaiTes').value;
        const urutanRangking = document.getElementById('editUrutanRangking').value;
        const catatan = document.getElementById('editCatatan').value;
        
        try {
            const response = await Api.put(
                '<?= url('/api/ppdb/hasil') ?>/' + currentHasilId,
                {
                    status: status,
                    nilai_tes: nilaiTes ? parseFloat(nilaiTes) : null,
                    urutan_rangking: urutanRangking ? parseInt(urutanRangking) : null,
                    catatan: catatan
                }
            );
            
            if (response.success) {
                const row = document.querySelector(`tr[data-hasil-id="${currentHasilId}"]`);
                if (row) {
                    row.querySelector('.status-badge').textContent = status;
                    row.querySelector('.status-badge').dataset.status = status;
                    row.querySelector('.catatan-text').textContent = catatan || '-';
                }
                
                modal.hide();
                UI.toast('Perubahan berhasil disimpan!', 'success');
            } else {
                UI.toast(response.message || 'Gagal menyimpan', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            UI.toast('Terjadi kesalahan', 'error');
        }
    });
    
    // Search & filter
    document.getElementById('searchInput').addEventListener('keyup', filterTable);
    document.getElementById('filterStatus').addEventListener('change', filterTable);
    
    function filterTable() {
        const searchVal = document.getElementById('searchInput').value.toLowerCase();
        const statusVal = document.getElementById('filterStatus').value.toLowerCase();
        
        document.querySelectorAll('.hasil-row').forEach(row => {
            const text = row.textContent.toLowerCase();
            const statusMatch = !statusVal || text.includes(statusVal);
            const searchMatch = !searchVal || text.includes(searchVal);
            
            row.style.display = (statusMatch && searchMatch) ? '' : 'none';
        });
    }
    
    // Export
    document.getElementById('btnExport').addEventListener('click', function() {
        UI.toast('Fitur export segera hadir', 'info');
    });
});
</script>
