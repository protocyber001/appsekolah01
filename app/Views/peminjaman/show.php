<?php
extract($viewData ?? []);
?>

<!-- Header -->
<div class="header-section mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">
            <i class="fas fa-info-circle text-primary"></i>
            Detail Peminjaman
        </h1>
        <!-- Kembalikan Aset button: Only admin/operator can return -->
        <?php if ($peminjaman['status'] === 'dipinjam' && in_array(($user_role ?? 'siswa'), ['admin', 'operator'])): ?>
            <button class="btn btn-success" id="btn-kembali">
                <i class="fas fa-undo"></i> Kembalikan Aset
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <!-- Detail Info -->
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Informasi Peminjaman</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-1">Peminjam</h6>
                        <p class="mb-3">
                            <strong><?= htmlspecialchars($peminjaman['peminjam_nama'] ?? '') ?></strong>
                            <?php 
                            $peminjamType = $peminjaman['peminjam_type'] ?? 'siswa';
                            $badge = ($peminjamType === 'guru') 
                                ? '<span class="badge bg-info">Guru</span>' 
                                : '<span class="badge bg-primary">Siswa</span>';
                            echo $badge;
                            ?>
                            <br>
                            <small class="text-muted"><?= htmlspecialchars($peminjaman['peminjam_keterangan'] ?? '') ?></small>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-1">Status</h6>
                        <p class="mb-3">
                            <?php
                            $statusBadge = [
                                'dipinjam' => ['bg-info', '📌 Sedang Dipinjam'],
                                'dikembalikan' => ['bg-success', '✅ Sudah Dikembalikan'],
                                'hilang' => ['bg-danger', '❌ Hilang'],
                                'ditahan' => ['bg-warning', '⏸️ Ditahan'],
                            ];
                            $badge = $statusBadge[$peminjaman['status']] ?? ['bg-secondary', htmlspecialchars($peminjaman['status'])];
                            ?>
                            <span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span>
                        </p>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-1">Keperluan</h6>
                        <p class="mb-3"><?= htmlspecialchars($peminjaman['keperluan'] ?? '-') ?></p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-1">Tanggal Pinjam</h6>
                        <p class="mb-3"><?= date('d/m/Y H:i', strtotime($peminjaman['tanggal_pinjam'])) ?></p>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-1">Tanggal Kembali Direncanakan</h6>
                        <p class="mb-3">
                            <?php if ($peminjaman['tanggal_kembali_direncanakan']): ?>
                                <?= date('d/m/Y H:i', strtotime($peminjaman['tanggal_kembali_direncanakan'])) ?>
                            <?php else: ?>
                                <span class="text-muted">Tidak ditentukan</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted mb-1">Tanggal Kembali Aktual</h6>
                        <p class="mb-3">
                            <?php if ($peminjaman['tanggal_kembali_aktual']): ?>
                                <?= date('d/m/Y H:i', strtotime($peminjaman['tanggal_kembali_aktual'])) ?>
                            <?php else: ?>
                                <span class="text-muted">Belum dikembalikan</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <h6 class="text-muted mb-1">Catatan Pengembalian</h6>
                        <p class="mb-0"><?= htmlspecialchars($peminjaman['catatan_pengembalian'] ?? '-') ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Aset yang Dipinjam</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Aset</th>
                            <th>Nama Aset</th>
                            <th>Kondisi Pinjam</th>
                            <th>Kondisi Kembali</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items ?? [] as $item): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($item['kode_barang']) ?></strong></td>
                                <td><?= htmlspecialchars($item['nama_barang']) ?></td>
                                <td><span class="badge bg-info"><?= htmlspecialchars($item['kondisi_saat_pinjam'] ?? 'baik') ?></span></td>
                                <td>
                                    <?php if ($item['kondisi_saat_kembali']): ?>
                                        <span class="badge bg-success"><?= htmlspecialchars($item['kondisi_saat_kembali']) ?></span>
                                        <?php if ($item['catatan_kondisi']): ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($item['catatan_kondisi']) ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Aksi</h5>
            </div>
            <div class="card-body">
                <?php 
                    // Only admin/operator can edit/delete
                    $isAdminOperator = in_array(($user_role ?? 'siswa'), ['admin', 'operator']);
                    $canEdit = $isAdminOperator && $peminjaman['status'] === 'dipinjam';
                    $editButtonClass = $canEdit ? 'btn btn-primary' : 'btn btn-primary disabled';
                    $editButtonTitle = !$isAdminOperator 
                        ? 'Hanya admin/operator yang bisa mengedit' 
                        : ($canEdit ? 'Edit peminjaman' : 'Tidak bisa diedit - aset sudah ' . htmlspecialchars($peminjaman['status']));
                ?>
                <?php if ($isAdminOperator) : ?>
                <a href="<?= url('/peminjaman/' . $peminjaman['id'] . '/edit') ?>" 
                   class="<?= $editButtonClass ?> w-100 mb-2"
                   title="<?= $editButtonTitle ?>"
                   <?= !$canEdit ? 'onclick="event.preventDefault(); return false;" style="pointer-events: none; opacity: 0.6;"' : '' ?>>
                    <i class="fas fa-edit"></i> Edit
                </a>
                <button class="btn btn-danger w-100" id="btn-hapus">
                    <i class="fas fa-trash"></i> Hapus
                </button>
                <?php else : ?>
                <div class="alert alert-info" style="margin: 0; padding: 0.75rem; font-size: 0.9rem;">
                    <i class="fas fa-lock"></i> 
                    <strong>Akses Terbatas</strong>
                    <p style="margin: 0.5rem 0 0 0; font-size: 0.85rem;">Hanya admin/operator yang dapat mengedit atau menghapus peminjaman.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Info Card -->
        <div class="card shadow-sm">
            <div class="card-body text-muted">
                <small>
                    <strong>ID Peminjaman:</strong> <?= (int)$peminjaman['id'] ?><br>
                    <strong>Dibuat oleh:</strong> <?= htmlspecialchars($peminjaman['created_by_nama'] ?? 'System') ?><br>
                    <strong>Dibuat pada:</strong> <?= date('d/m/Y H:i', strtotime($peminjaman['created_at'])) ?>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Kembalikan Aset -->
<div class="modal fade" id="modal-kembali" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Kembalikan Aset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="form-kembali">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Catatan Pengembalian</label>
                        <textarea name="catatan_pengembalian" class="form-control" rows="3" placeholder="Kondisi saat dikembalikan, catatan penting, dll..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Kembalikan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ensure App.BASE_URL is set up (fallback to meta tag if not already done)
    if (!App.BASE_URL) {
        App.BASE_URL = document.querySelector('meta[name="base-url"]')?.content || window.location.origin;
    }
    if (!App.CSRF_TOKEN) {
        App.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';
    }
    
    const btnKembali = document.getElementById('btn-kembali');
    const btnHapus = document.getElementById('btn-hapus');
    const modalKembali = new bootstrap.Modal(document.getElementById('modal-kembali'));

    if (btnKembali) {
        btnKembali.addEventListener('click', () => {
            modalKembali.show();
        });
    }

    document.getElementById('form-kembali')?.addEventListener('submit', async function(e) {
        e.preventDefault();
        const response = await Api.post('/peminjaman/<?= $peminjaman['id'] ?>/kembali', {
            catatan_pengembalian: this.querySelector('[name="catatan_pengembalian"]').value,
            csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || ''
        });

        if (response.success) {
            UI.toast('Aset berhasil dikembalikan', 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            UI.toast(response.message || 'Gagal mengembalikan', 'danger');
        }
    });

    btnHapus?.addEventListener('click', () => {
        if (confirm('Hapus peminjaman ini?')) {
            (async () => {
                const response = await Api.post('/peminjaman/<?= $peminjaman['id'] ?>/hapus', {
                    csrf_token: document.querySelector('meta[name="csrf-token"]')?.content || ''
                });

                if (response.success) {
                    UI.toast('Peminjaman berhasil dihapus', 'success');
                    setTimeout(() => {
                        window.location.href = '/peminjaman';
                    }, 1500);
                } else {
                    UI.toast(response.message || 'Gagal menghapus', 'danger');
                }
            })();
        }
    });
});
</script>
