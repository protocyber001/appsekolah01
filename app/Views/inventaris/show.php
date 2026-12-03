<?php
/**
 * View: Detail Barang / Aset
 * Data: $item, $log, $kondisiList, $statusList, $kategoriList
 */
$kondisiBadge = [
    'baik' => 'badge bg-success',
    'rusak_ringan' => 'badge bg-warning text-dark',
    'rusak_berat' => 'badge bg-danger',
];
$statusBadge = [
    'tersedia' => 'badge bg-success',
    'dipinjam' => 'badge bg-info text-dark',
    'perbaikan' => 'badge bg-warning text-dark',
    'dihapuskan' => 'badge bg-secondary',
];
?>

<div class="page-header">
    <div class="page-header-left">
        <h1><?= htmlspecialchars($item['nama_barang'], ENT_QUOTES); ?></h1>
        <p>Kode: <strong><?= htmlspecialchars($item['kode_barang'], ENT_QUOTES); ?></strong></p>
    </div>
    <div class="page-header-right d-flex gap-2">
        <a href="/inventaris/<?= (int) $item['id']; ?>/edit" class="btn btn-primary">
            <i class="fas fa-edit"></i> Edit
        </a>
        <button type="button" class="btn btn-success btn-sm"
                data-id="<?= (int) $item['id']; ?>"
                data-nama="<?= htmlspecialchars($item['nama_barang'], ENT_QUOTES); ?>"
                id="btn-duplikat-detail">
            📋 Duplikat
        </button>
        <button type="button" class="btn btn-danger btn-sm"
                data-id="<?= (int) $item['id']; ?>"
                data-nama="<?= htmlspecialchars($item['nama_barang'], ENT_QUOTES); ?>"
                id="btn-hapus-detail">
            🗑️ Pindah ke Gudang
        </button>
    </div>
</div>

<div class="row g-4">
    <!-- Kolom kiri: info utama -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header"><strong><i class="fas fa-info-circle"></i> Informasi Barang</strong></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label text-muted small">Kategori</label>
                        <div><?= htmlspecialchars($kategoriList[$item['kategori']] ?? $item['kategori'], ENT_QUOTES); ?></div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label text-muted small">Merk / Model</label>
                        <div>
                            <?= htmlspecialchars($item['merk'] ?? '—', ENT_QUOTES); ?>
                            <?php if (!empty($item['model'])) : ?>
                                / <?= htmlspecialchars($item['model'], ENT_QUOTES); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($item['spesifikasi'])) : ?>
                        <div class="col-12">
                            <label class="form-label text-muted small">Spesifikasi</label>
                            <div style="white-space:pre-wrap;"><?= htmlspecialchars($item['spesifikasi'], ENT_QUOTES); ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="col-sm-3">
                        <label class="form-label text-muted small">Tahun Pengadaan</label>
                        <div><?= htmlspecialchars($item['tahun_pengadaan'] ?? '—', ENT_QUOTES); ?></div>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label text-muted small">Sumber Dana</label>
                        <div><?= htmlspecialchars(\InventarisModel::SUMBER_DANA[$item['sumber_dana'] ?? ''] ?? ($item['sumber_dana'] ?? '—'), ENT_QUOTES); ?></div>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label text-muted small">Harga Perolehan</label>
                        <div>Rp <?= number_format((float) ($item['harga_perolehan'] ?? 0), 0, ',', '.'); ?></div>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label text-muted small">Jumlah / Satuan</label>
                        <div><?= (int) $item['jumlah']; ?> <?= htmlspecialchars($item['satuan'] ?? 'unit', ENT_QUOTES); ?></div>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label text-muted small">Kondisi</label>
                        <div>
                            <span class="<?= $kondisiBadge[$item['kondisi']] ?? 'badge bg-secondary'; ?>">
                                <?= htmlspecialchars($kondisiList[$item['kondisi']] ?? $item['kondisi'], ENT_QUOTES); ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label text-muted small">Status</label>
                        <div>
                            <span class="<?= $statusBadge[$item['status']] ?? 'badge bg-secondary'; ?>">
                                <?= htmlspecialchars($statusList[$item['status']] ?? $item['status'], ENT_QUOTES); ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label text-muted small">Lokasi</label>
                        <div><?= htmlspecialchars($item['lokasi'] ?? '—', ENT_QUOTES); ?></div>
                    </div>
                    <?php if (!empty($item['keterangan'])) : ?>
                        <div class="col-12">
                            <label class="form-label text-muted small">Keterangan</label>
                            <div><?= htmlspecialchars($item['keterangan'], ENT_QUOTES); ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Riwayat kondisi -->
        <div class="card">
            <div class="card-header"><strong><i class="fas fa-history"></i> Riwayat Perubahan Kondisi</strong></div>
            <div class="card-body p-0">
                <?php if (empty($log)) : ?>
                    <p class="text-muted p-3 mb-0">Belum ada riwayat perubahan kondisi.</p>
                <?php else : ?>
                    <table class="data-table mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Kondisi</th>
                                <th>Status</th>
                                <th>Keterangan</th>
                                <th>Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($log as $l) : ?>
                                <tr>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($l['created_at'])), ENT_QUOTES); ?></td>
                                    <td>
                                        <?php if ($l['kondisi_lama']) : ?>
                                            <span class="<?= $kondisiBadge[$l['kondisi_lama']] ?? 'badge bg-secondary'; ?>">
                                                <?= htmlspecialchars($kondisiList[$l['kondisi_lama']] ?? $l['kondisi_lama']); ?>
                                            </span>
                                            → 
                                        <?php endif; ?>
                                        <span class="<?= $kondisiBadge[$l['kondisi_baru']] ?? 'badge bg-secondary'; ?>">
                                            <?= htmlspecialchars($kondisiList[$l['kondisi_baru']] ?? $l['kondisi_baru']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($l['status_lama']) : ?>
                                            <span class="<?= $statusBadge[$l['status_lama']] ?? 'badge bg-secondary'; ?>" style="font-size:.7rem;">
                                                <?= htmlspecialchars($statusList[$l['status_lama']] ?? $l['status_lama']); ?>
                                            </span> →
                                        <?php endif; ?>
                                        <span class="<?= $statusBadge[$l['status_baru']] ?? 'badge bg-secondary'; ?>" style="font-size:.7rem;">
                                            <?= htmlspecialchars($statusList[$l['status_baru']] ?? $l['status_baru']); ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($l['keterangan'] ?? '—', ENT_QUOTES); ?></td>
                                    <td><?= htmlspecialchars($l['user_nama'] ?? '—', ENT_QUOTES); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kolom kanan: foto & metadata -->
    <div class="col-lg-4">
        <?php if (!empty($item['foto'])) : ?>
            <div class="card mb-4">
                <div class="card-header"><strong><i class="fas fa-image"></i> Foto Barang</strong></div>
                <div class="card-body text-center">
                    <img src="<?= url('/storage/inventaris/' . htmlspecialchars($item['foto'], ENT_QUOTES)); ?>"
                         alt="Foto <?= htmlspecialchars($item['nama_barang'], ENT_QUOTES); ?>"
                         style="max-width:100%;max-height:300px;object-fit:contain;border-radius:6px;">
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><strong><i class="fas fa-clock"></i> Metadata</strong></div>
            <div class="card-body">
                <dl class="mb-0" style="display:grid;grid-template-columns:auto 1fr;gap:.3rem .75rem;">
                    <dt class="text-muted small">Ditambahkan</dt>
                    <dd class="small"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($item['created_at'])), ENT_QUOTES); ?></dd>
                    <dt class="text-muted small">Oleh</dt>
                    <dd class="small"><?= htmlspecialchars($item['created_by_nama'] ?? '—', ENT_QUOTES); ?></dd>
                    <dt class="text-muted small">Terakhir diubah</dt>
                    <dd class="small"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($item['updated_at'])), ENT_QUOTES); ?></dd>
                    <dt class="text-muted small">Oleh</dt>
                    <dd class="small"><?= htmlspecialchars($item['updated_by_nama'] ?? '—', ENT_QUOTES); ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="modal-hapus" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pindah ke Gudang?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Data <strong id="hapus-nama-barang"><?= htmlspecialchars($item['nama_barang'], ENT_QUOTES); ?></strong> tidak akan hilang dan dapat dikembalikan kapan saja oleh Admin.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btn-konfirmasi-hapus"
                        class="btn btn-danger"
                        data-id="<?= (int) $item['id']; ?>">
                    🗑️ Pindah ke Gudang
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-duplikat" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Duplikat Barang?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Barang <strong id="duplikat-nama-barang"><?= htmlspecialchars($item['nama_barang'], ENT_QUOTES); ?></strong> akan diduplikat sebagai item baru dengan tahun pengadaan <strong><?= date('Y'); ?></strong>.</p>
                <p class="small text-muted">Semua detail akan disalin, tetapi Anda dapat mengubahnya nanti.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btn-konfirmasi-duplikat"
                        class="btn btn-success"
                        data-id="<?= (int) $item['id']; ?>">
                    📋 Duplikat
                </button>
            </div>
        </div>
    </div>
</div>

<div id="inventaris-form-app" data-id="<?= (int) $item['id']; ?>"></div>
