<?php
extract($viewData ?? []);
?>

<!-- Header -->
<div class="header-section mb-4">
    <div class="row align-items-center">
        <div class="col">
            <h1 class="h3 mb-0">
                <i class="fas fa-info-circle text-primary"></i>
                Detail Pemeliharaan
            </h1>
            <small class="text-muted">ID: <?= $pemeliharaan['id'] ?? '' ?></small>
        </div>
        <div class="col-auto">
            <span class="badge bg-<?php
                $statusColors = [
                    'terjadwal' => 'warning',
                    'sedang_dikerjakan' => 'info',
                    'selesai' => 'success',
                    'batal' => 'danger',
                ];
                echo $statusColors[$pemeliharaan['status'] ?? 'terjadwal'] ?? 'secondary';
            ?>">
                <?= htmlspecialchars($statusList[$pemeliharaan['status'] ?? ''] ?? $pemeliharaan['status'] ?? '') ?>
            </span>
        </div>
    </div>
</div>

<div class="row">
    <!-- Main Content -->
    <div class="col-lg-8">
        <!-- Informasi Aset -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-box"></i> Informasi Aset
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Kode Barang</label>
                            <div><?= htmlspecialchars($pemeliharaan['kode_barang'] ?? '-') ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Barang</label>
                            <div><?= htmlspecialchars($pemeliharaan['nama_barang'] ?? '-') ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <div><?= htmlspecialchars($pemeliharaan['kategori'] ?? '-') ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kondisi Aset</label>
                            <div>
                                <span class="badge bg-<?php
                                    $kondisiColors = [
                                        'baik' => 'success',
                                        'rusak_ringan' => 'warning',
                                        'rusak_berat' => 'danger',
                                    ];
                                    echo $kondisiColors[$pemeliharaan['kondisi'] ?? 'baik'] ?? 'secondary';
                                ?>">
                                    <?= htmlspecialchars($pemeliharaan['kondisi'] ?? '-') ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Pemeliharaan -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-tools"></i> Detail Pemeliharaan
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Tipe Pemeliharaan</label>
                            <div><?= htmlspecialchars($tikeList[$pemeliharaan['tipe_pemeliharaan'] ?? ''] ?? '-') ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Mulai</label>
                            <div><?= date('d M Y H:i', strtotime($pemeliharaan['tanggal_mulai'] ?? '')) ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tanggal Selesai</label>
                            <div><?= $pemeliharaan['tanggal_selesai'] ? date('d M Y H:i', strtotime($pemeliharaan['tanggal_selesai'])) : '-' ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Teknisi</label>
                            <div><?= htmlspecialchars($pemeliharaan['teknisi'] ?? '-') ?></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Biaya</label>
                            <div>
                                <strong>Rp <?= number_format($pemeliharaan['biaya'] ?? 0, 0, ',', '.') ?></strong>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <div>
                                <select class="form-select form-select-sm" id="quick-status-select" data-id="<?= $pemeliharaan['id'] ?>">
                                    <?php foreach ($statusList ?? [] as $key => $label): ?>
                                        <option value="<?= htmlspecialchars($key) ?>" <?= ($pemeliharaan['status'] ?? '') === $key ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Deskripsi Pekerjaan</label>
                    <div class="p-3 bg-light rounded">
                        <?= nl2br(htmlspecialchars($pemeliharaan['deskripsi'] ?? '-')) ?>
                    </div>
                </div>

                <?php if (!empty($pemeliharaan['suku_cadang_digunakan'])): ?>
                    <div class="mb-3">
                        <label class="form-label">Suku Cadang yang Digunakan</label>
                        <div class="p-3 bg-light rounded">
                            <?= nl2br(htmlspecialchars($pemeliharaan['suku_cadang_digunakan'])) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($pemeliharaan['catatan'])): ?>
                    <div class="mb-3">
                        <label class="form-label">Catatan</label>
                        <div class="p-3 bg-light rounded">
                            <?= nl2br(htmlspecialchars($pemeliharaan['catatan'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Riwayat Status -->
        <div class="card shadow-sm">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-history"></i> Riwayat Status
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($riwayat)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-inbox fa-2x mb-2 opacity-50"></i>
                        <p>Belum ada riwayat</p>
                    </div>
                <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($riwayat as $item): ?>
                            <div class="timeline-item mb-3">
                                <div class="row">
                                    <div class="col-2">
                                        <div class="timeline-dot text-primary">
                                            <i class="fas fa-circle-check"></i>
                                        </div>
                                    </div>
                                    <div class="col-10">
                                        <div class="timeline-content">
                                            <div class="small text-muted">
                                                <?= date('d M Y H:i', strtotime($item['created_at'] ?? '')) ?>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($item['user_name'] ?? 'System') ?></strong>
                                                mengubah status ke
                                                <span class="badge bg-primary">
                                                    <?= htmlspecialchars($statusList[$item['status_baru'] ?? ''] ?? $item['status_baru'] ?? '-') ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($item['keterangan'])): ?>
                                                <div class="small text-muted mt-1">
                                                    <em><?= htmlspecialchars($item['keterangan']) ?></em>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Metadata -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle"></i> Informasi
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label small">Dibuat oleh</label>
                    <div><?= htmlspecialchars($pemeliharaan['created_by_name'] ?? '-') ?></div>
                    <small class="text-muted"><?= date('d M Y H:i', strtotime($pemeliharaan['created_at'] ?? '')) ?></small>
                </div>
                <div class="mb-3">
                    <label class="form-label small">Terakhir Diperbarui</label>
                    <div><?= date('d M Y H:i', strtotime($pemeliharaan['updated_at'] ?? '')) ?></div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="card shadow-sm">
            <div class="card-body">
                <a href="/pemeliharaan/{$pemeliharaan['id']}/edit" class="btn btn-sm btn-outline-primary w-100 mb-2">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <button type="button" class="btn btn-sm btn-outline-danger w-100" id="btn-hapus" data-id="<?= $pemeliharaan['id'] ?? '' ?>">
                    <i class="fas fa-trash"></i> Hapus
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Delete -->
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
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" id="btn-confirm-hapus">Pindah ke Gudang</button>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 0;
}

.timeline-item {
    margin-bottom: 2rem;
}

.timeline-dot {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background-color: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
}

.timeline-content {
    padding-left: 15px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Quick status change
    const statusSelect = document.getElementById('quick-status-select');
    if (statusSelect) {
        statusSelect.addEventListener('change', async function() {
            const id = this.dataset.id;
            const status = this.value;

            try {
                const response = await Api.post('/api/pemeliharaan/' + id + '/status', {
                    status: status
                });

                if (response.success) {
                    UI.toast('Status berhasil diperbarui', 'success');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    UI.toast(response.message || 'Gagal memperbarui status', 'danger');
                    window.location.reload();
                }
            } catch (error) {
                UI.toast('Error: ' + error.message, 'danger');
                window.location.reload();
            }
        });
    }

    // Delete button
    const btnHapus = document.getElementById('btn-hapus');
    if (btnHapus) {
        btnHapus.addEventListener('click', function() {
            const modal = new bootstrap.Modal(document.getElementById('modal-hapus'));
            modal.show();

            const btnConfirm = document.getElementById('btn-confirm-hapus');
            btnConfirm.onclick = async function() {
                btnConfirm.disabled = true;
                try {
                    const response = await Api.post('/pemeliharaan/' + <?= $pemeliharaan['id'] ?? '' ?> + '/hapus', {});

                    if (response.success) {
                        UI.toast('Pemeliharaan berhasil dihapus', 'success');
                        setTimeout(() => {
                            window.location.href = '/pemeliharaan';
                        }, 1500);
                    } else {
                        UI.toast(response.message || 'Gagal menghapus', 'danger');
                    }
                } catch (error) {
                    UI.toast('Error: ' + error.message, 'danger');
                } finally {
                    btnConfirm.disabled = false;
                    modal.hide();
                }
            };
        });
    }
});
</script>
