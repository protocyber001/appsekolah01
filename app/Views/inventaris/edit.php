<?php
/**
 * View: Edit Barang / Aset
 * Data: $item (array), $kategoriList, $kondisiList, $statusList, $sumberDana
 */
?>

<div id="inventaris-form-app" data-id="<?= (int) $item['id']; ?>">

    <div class="page-header">
        <div class="page-header-left">
            <h1>Edit Barang / Aset</h1>
            <p><?= htmlspecialchars($item['kode_barang'], ENT_QUOTES); ?> — <?= htmlspecialchars($item['nama_barang'], ENT_QUOTES); ?></p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="form-inventaris" novalidate enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? ''; ?>">

                <!-- IDENTITAS BARANG -->
                <h6 class="section-label" style="font-weight:600;color:#495057;border-bottom:1px solid #dee2e6;padding-bottom:.5rem;margin-bottom:1rem;">
                    <i class="fas fa-tag"></i> Identitas Barang
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label">Kode Barang <span class="text-danger">*</span></label>
                        <input type="text" name="kode_barang" id="kode_barang" class="form-control"
                               value="<?= htmlspecialchars($item['kode_barang'], ENT_QUOTES); ?>"
                               required maxlength="50">
                        <div class="invalid-feedback" id="err-kode_barang"></div>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                        <input type="text" name="nama_barang" id="nama_barang" class="form-control"
                               value="<?= htmlspecialchars($item['nama_barang'], ENT_QUOTES); ?>"
                               required maxlength="200">
                        <div class="invalid-feedback" id="err-nama_barang"></div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Kategori <span class="text-danger">*</span></label>
                        <select name="kategori" id="kategori" class="form-control" required>
                            <?php foreach ($kategoriList as $k => $l) : ?>
                                <option value="<?= $k; ?>" <?= $item['kategori'] === $k ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($l); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Merk / Produsen</label>
                        <input type="text" name="merk" id="merk" class="form-control"
                               value="<?= htmlspecialchars($item['merk'] ?? '', ENT_QUOTES); ?>" maxlength="100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Model / Tipe</label>
                        <input type="text" name="model" id="model_barang" class="form-control"
                               value="<?= htmlspecialchars($item['model'] ?? '', ENT_QUOTES); ?>" maxlength="100">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Spesifikasi</label>
                        <textarea name="spesifikasi" id="spesifikasi" class="form-control" rows="2"><?= htmlspecialchars($item['spesifikasi'] ?? '', ENT_QUOTES); ?></textarea>
                    </div>
                </div>

                <!-- DATA PENGADAAN -->
                <h6 class="section-label" style="font-weight:600;color:#495057;border-bottom:1px solid #dee2e6;padding-bottom:.5rem;margin-bottom:1rem;">
                    <i class="fas fa-receipt"></i> Data Pengadaan
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label">Tahun Pengadaan</label>
                        <input type="number" name="tahun_pengadaan" id="tahun_pengadaan" class="form-control"
                               value="<?= htmlspecialchars($item['tahun_pengadaan'] ?? '', ENT_QUOTES); ?>"
                               min="2000" max="<?= date('Y') + 1; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sumber Dana</label>
                        <select name="sumber_dana" id="sumber_dana" class="form-control">
                            <option value="">— Pilih —</option>
                            <?php foreach ($sumberDana as $k => $l) : ?>
                                <option value="<?= $k; ?>" <?= ($item['sumber_dana'] ?? '') === $k ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($l); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Harga Perolehan (Rp)</label>
                        <input type="text" name="harga_perolehan" id="harga_perolehan" class="form-control"
                               value="<?= number_format((float) ($item['harga_perolehan'] ?? 0), 0, ',', '.'); ?>"
                               inputmode="numeric">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Jumlah <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah" id="jumlah" class="form-control"
                               value="<?= (int) $item['jumlah']; ?>" min="1" required>
                        <div class="invalid-feedback" id="err-jumlah"></div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="satuan" id="satuan" class="form-control"
                               value="<?= htmlspecialchars($item['satuan'] ?? 'unit', ENT_QUOTES); ?>" maxlength="30">
                    </div>
                </div>

                <!-- KONDISI & STATUS -->
                <h6 class="section-label" style="font-weight:600;color:#495057;border-bottom:1px solid #dee2e6;padding-bottom:.5rem;margin-bottom:1rem;">
                    <i class="fas fa-clipboard-check"></i> Kondisi &amp; Penempatan
                </h6>
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label">Kondisi <span class="text-danger">*</span></label>
                        <select name="kondisi" id="kondisi" class="form-control" required>
                            <?php foreach ($kondisiList as $k => $l) : ?>
                                <option value="<?= $k; ?>" <?= $item['kondisi'] === $k ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($l); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" id="status_barang" class="form-control" required>
                            <?php foreach ($statusList as $k => $l) : ?>
                                <option value="<?= $k; ?>" <?= $item['status'] === $k ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($l); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Keterangan Perubahan</label>
                        <input type="text" name="keterangan_perubahan" id="keterangan_perubahan" class="form-control"
                               placeholder="Alasan jika kondisi/status berubah...">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Lokasi / Ruang</label>
                        <input type="text" name="lokasi" id="lokasi" class="form-control"
                               value="<?= htmlspecialchars($item['lokasi'] ?? '', ENT_QUOTES); ?>" maxlength="200">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Foto Barang</label>
                        <?php if (!empty($item['foto'])) : ?>
                            <div class="mb-2">
                                <img src="<?= url('/storage/inventaris/' . htmlspecialchars($item['foto'], ENT_QUOTES)); ?>"
                                     alt="Foto barang" style="height:80px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;">
                                <div class="form-text">Unggah foto baru untuk mengganti.</div>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="foto" id="foto" class="form-control"
                               accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG / PNG / WEBP, maks. 2 MB. Kosongkan jika tidak ingin mengubah foto.</div>
                        <div class="invalid-feedback" id="err-foto"></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" id="keterangan" class="form-control" rows="2"><?= htmlspecialchars($item['keterangan'] ?? '', ENT_QUOTES); ?></textarea>
                    </div>
                </div>

                <!-- TOMBOL -->
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary" id="btn-simpan">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a href="/inventaris/<?= (int) $item['id']; ?>" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

</div>
