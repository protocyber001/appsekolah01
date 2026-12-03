<?php
/**
 * View: Daftar Calon Siswa (Admin)
 * Path: app/Views/admin/ppdb/seleksi-calon.php
 */
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h3 class="page-title">
                <i class="fas fa-list"></i> Daftar Calon Siswa
            </h3>
            <p class="text-muted">
                <?= htmlspecialchars($tahunAjaran['nama'] ?? 'N/A'); ?> - 
                <?= htmlspecialchars($seleksi['nama'] ?? 'Reguler'); ?>
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id']); ?>" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <!-- Filter & Search -->
    <form method="GET" action="" id="formFilterCalon" class="row mb-3 g-2 align-items-center">
        <input type="hidden" name="seleksi_id" value="<?= (int) $seleksi['id']; ?>">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-search"></i></span>
                <input type="text" class="form-control" name="cari" id="searchInput"
                       placeholder="Cari nama, email, no HP..."
                       value="<?= htmlspecialchars($searchQuery ?? ''); ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="status" id="filterStatus" class="form-select">
                <option value="">-- Semua Status --</option>
                <?php foreach (['draft' => 'Draft', 'lengkap' => 'Lengkap', 'seleksi' => 'Seleksi', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $val => $lbl): ?>
                <option value="<?= $val; ?>" <?= ($statusFilter ?? '') === $val ? 'selected' : ''; ?>><?= $lbl; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-auto">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Filter
            </button>
            <a href="?" class="btn btn-outline-secondary ms-1">
                <i class="fas fa-times"></i> Reset
            </a>
        </div>
        <div class="col-md-auto ms-auto">
            <span class="text-muted small">
                Menampilkan <strong><?= number_format(count($calonList)); ?></strong>
                dari <strong><?= number_format($totalCalon); ?></strong> calon
                (halaman <?= $page; ?> / <?= $totalPage; ?>)
            </span>
        </div>
    </form>

    <!-- Table -->
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0" id="tableCalonSiswa">
                <thead class="table-light">
                    <tr>
                        <th width="5%">No</th>
                        <th width="20%">Nama Lengkap</th>
                        <th width="20%">Email / No HP</th>
                        <th width="10%">Status Pendaftar</th>
                        <th width="10%">Berkas</th>
                        <th width="10%">Hasil</th>
                        <th width="10%">Pembayaran</th>
                        <th width="5%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($calonList)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <p class="text-muted">Belum ada calon siswa</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php $no = ($page - 1) * $perPage;
                        foreach ($calonList as $calon): $no++; ?>
                        <tr data-calon-id="<?= (int) ($calon['id'] ?? 0); ?>">
                            <td class="text-center"><?= $no; ?></td>
                            <td class="fw-bold"><?= htmlspecialchars($calon['nama_lengkap']); ?></td>
                            <td class="small">
                                <div><?= htmlspecialchars($calon['email']); ?></div>
                                <div class="text-muted"><?= htmlspecialchars($calon['no_hp']); ?></div>
                            </td>
                            <td>
                                <?php
                                $statusBadges = [
                                    'draft' => ['secondary', 'Draft'],
                                    'lengkap' => ['primary', 'Lengkap'],
                                    'seleksi' => ['info', 'Seleksi'],
                                    'diterima' => ['success', 'Diterima'],
                                    'ditolak' => ['danger', 'Ditolak'],
                                ];
                            $status = $calon['status'] ?? 'draft';
                            [$badgeClass, $badgeText] = $statusBadges[$status] ?? ['secondary', $status];
                            ?>
                                <span class="badge bg-<?= $badgeClass; ?>"><?= $badgeText; ?></span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info"><?= (int) $calon['berkas_count']; ?></span>
                            </td>
                            <td>
                                <?php if (!empty($calon['hasil_status'])): ?>
                                    <?php
                                $hasilBadges = [
                                    'diterima' => 'success',
                                    'ditolak' => 'danger',
                                    'cadangan' => 'warning',
                                ];
                                    ?>
                                    <span class="badge bg-<?= $hasilBadges[$calon['hasil_status']] ?? 'secondary'; ?>">
                                        <?= ucfirst($calon['hasil_status']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($calon['pembayaran_status'])): ?>
                                    <?php
                                    $bayarBadges = [
                                        'verified' => 'success',
                                        'pending' => 'warning',
                                        'expired' => 'danger',
                                        'gratis' => 'info',
                                    ];
                                    ?>
                                    <span class="badge bg-<?= $bayarBadges[$calon['pembayaran_status']] ?? 'secondary'; ?>">
                                        <?= ucfirst($calon['pembayaran_status']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-info btn-view" 
                                            data-id="<?= (int) $calon['id']; ?>" title="Lihat Detail">
                                        <i class="fas fa-eye"></i>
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
                            <span class="page-link"><?= htmlspecialchars($link['label']); ?></span>
                        </li>
                        <?php elseif ($link['url']): ?>
                        <li class="page-item">
                            <a class="page-link" href="<?= htmlspecialchars($link['url']); ?>">
                                <?= htmlspecialchars($link['label']); ?>
                            </a>
                        </li>
                        <?php else: ?>
                        <li class="page-item disabled">
                            <span class="page-link"><?= htmlspecialchars($link['label']); ?></span>
                        </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal Detail Calon -->
<div class="modal fade" id="modalDetailCalon" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Calon Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalDetailContent">
                <i class="fas fa-spinner fa-spin"></i> Memuat...
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('modalDetailCalon'));
    
    // View button
    document.querySelectorAll('.btn-view').forEach(btn => {
        btn.addEventListener('click', async function() {
            const calonId = this.dataset.id;
            const contentDiv = document.getElementById('modalDetailContent');
            
            try {
                const response = await Api.get('<?= url('/api/ppdb/calon'); ?>/' + calonId);
                
                if (response.success) {
                    const calon = response.data;
                    let html = `
                        <div class="row mb-3">
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-bold">Nama Lengkap</label>
                                <p>${calon.nama_lengkap}</p>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-bold">Email</label>
                                <p>${calon.email}</p>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-bold">No HP</label>
                                <p>${calon.no_hp}</p>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-bold">Status</label>
                                <p><span class="badge bg-primary">${calon.status}</span></p>
                            </div>
                        </div>
                        <div class="row mb-3">
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-bold">Tanggal Lahir</label>
                                <p>${calon.tanggal_lahir}</p>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-bold">Jenis Kelamin</label>
                                <p>${calon.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan'}</p>
                            </div>
                        </div>
                        <hr />
                        <p class="small text-muted">
                            Terdaftar: ${new Date(calon.created_at).toLocaleDateString('id-ID')}
                        </p>
                    `;
                    contentDiv.innerHTML = html;
                    modal.show();
                } else {
                    contentDiv.innerHTML = '<div class="alert alert-danger">Gagal memuat data</div>';
                }
            } catch (error) {
                console.error('Error:', error);
                contentDiv.innerHTML = '<div class="alert alert-danger">Terjadi kesalahan</div>';
            }
        });
    });
    
    // Search filter
    document.getElementById('searchInput').addEventListener('keyup', function() {
        filterTable();
    });
    
    document.getElementById('filterStatus').addEventListener('change', function() {
        filterTable();
    });
    
    function filterTable() {
        const searchVal = document.getElementById('searchInput').value.toLowerCase();
        const statusVal = document.getElementById('filterStatus').value.toLowerCase();
        
        document.querySelectorAll('#tableCalonSiswa tbody tr').forEach(row => {
            if (row.textContent.includes('Belum ada')) return;
            
            const text = row.textContent.toLowerCase();
            const statusMatch = !statusVal || text.includes(statusVal);
            const searchMatch = !searchVal || text.includes(searchVal);
            
            row.style.display = (statusMatch && searchMatch) ? '' : 'none';
        });
    }
    
    // Export button
    document.getElementById('btnExport').addEventListener('click', function() {
        // Implementasi export ke CSV/Excel
        UI.toast('Fitur export segera hadir', 'info');
    });
});
</script>
