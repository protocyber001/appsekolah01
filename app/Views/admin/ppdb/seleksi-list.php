<?php
/**
 * View: List Seleksi PPDB (Admin)
 * Path: app/Views/admin/ppdb/seleksi-list.php
 */
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h3 class="page-title">
                <i class="fas fa-tasks"></i> Manajemen Seleksi PPDB
            </h3>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/admin/ppdb/seleksi/create') ?>" class="btn btn-primary">
                <i class="fas fa-plus"></i> Buat Periode Baru
            </a>
        </div>
    </div>

    <!-- Filter -->
    <div class="row mb-3">
        <div class="col-md-3">
            <label class="form-label small fw-bold">Filter Tahun Ajaran</label>
            <select id="filterTahunAjaran" class="form-select form-select-sm" data-default="<?= htmlspecialchars((string)($filterTahunAjaranId ?? '')) ?>">
                <option value="">-- Semua Tahun Ajaran --</option>
                <?php foreach ($tahunAjaranList ?? [] as $ta): ?>
                <option value="<?= htmlspecialchars((string)($ta['id'] ?? $ta)) ?>" 
                        <?= ($filterTahunAjaranId == ($ta['id'] ?? $ta)) ? 'selected' : '' ?>>
                    <?= htmlspecialchars(is_array($ta) ? ($ta['tahun'] ?? $ta['nama'] ?? '') : (string)$ta) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <!-- Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="15%">Tahun Ajaran</th>
                        <th width="20%">Nama Periode</th>
                        <th width="12%">Mulai</th>
                        <th width="12%">Selesai</th>
                        <th width="12%">Pengumuman</th>
                        <th width="10%">Status</th>
                        <th width="8%">Total</th>
                        <th width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($seleksiList)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <p class="text-muted">Belum ada periode seleksi</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($seleksiList as $seleksi): ?>
                        <tr data-seleksi-id="<?= (int)$seleksi['id'] ?>">
                            <td class="fw-bold"><?= htmlspecialchars($seleksi['tahun_ajaran']) ?></td>
                            <td><?= htmlspecialchars($seleksi['nama'] ?? 'Reguler') ?></td>
                            <td><?= date('d/m/Y', strtotime($seleksi['tanggal_mulai'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($seleksi['tanggal_selesai'])) ?></td>
                            <td><?= date('d/m/Y', strtotime($seleksi['tanggal_pengumuman'])) ?></td>
                            <td>
                                <?php
                                $now = new DateTime();
                                $start = new DateTime($seleksi['tanggal_mulai']);
                                $end = new DateTime($seleksi['tanggal_selesai']);
                                $announce = new DateTime($seleksi['tanggal_pengumuman']);
                                
                                if ($now < $start) {
                                    $badgeClass = 'secondary';
                                    $status = 'Belum Dimulai';
                                } elseif ($now < $end) {
                                    $badgeClass = 'primary';
                                    $status = 'Aktif';
                                } elseif ($now < $announce) {
                                    $badgeClass = 'warning';
                                    $status = 'Processing';
                                } else {
                                    $badgeClass = 'success';
                                    $status = 'Diumumkan';
                                }
                                ?>
                                <span class="badge bg-<?= $badgeClass ?>"><?= $status ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info" title="Total pendaftar: <?= (int)$seleksi['total_calon'] ?>">
                                    <?= (int)$seleksi['total_calon'] ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="<?= url('/admin/ppdb/seleksi/' . (int)$seleksi['id']) ?>" 
                                       class="btn btn-outline-info" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger btn-delete" 
                                            data-id="<?= (int)$seleksi['id'] ?>" title="Hapus">
                                        <i class="fas fa-trash"></i>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Filter change
    document.getElementById('filterTahunAjaran').addEventListener('change', function() {
        const value = this.value ? '?tahun_ajaran_id=' + encodeURIComponent(this.value) : '';
        window.location.href = '<?= url('/admin/ppdb/seleksi') ?>' + value;
    });
    
    // Delete button
    document.querySelectorAll('.btn-delete').forEach(btn => {
        btn.addEventListener('click', async function() {
            const id = this.dataset.id;
            const row = document.querySelector(`tr[data-seleksi-id="${id}"]`);
            
            if (confirm('Yakin akan menghapus periode ini? (Tunggu, ini soft delete - data aman)')) {
                try {
                    const response = await fetch('<?= url('/admin/ppdb/seleksi') ?>' + '/' + id, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });
                    
                    const result = await response.json();
                    if (result.success) {
                        UI.toast('Periode berhasil dihapus', 'success');
                        row.style.opacity = '0.5';
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        UI.toast(result.message || 'Gagal menghapus', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    UI.toast('Terjadi kesalahan', 'error');
                }
            }
        });
    });
});
</script>
