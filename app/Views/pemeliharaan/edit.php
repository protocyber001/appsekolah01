<?php
extract($viewData ?? []);
?>

<!-- Header -->
<div class="header-section mb-4">
    <h1 class="h3 mb-0">
        <i class="fas fa-edit text-primary"></i>
        Edit Pemeliharaan
    </h1>
    <small class="text-muted">ID: <?= $pemeliharaan['id'] ?? ''; ?></small>
</div>

<!-- Form -->
<div class="card shadow-sm">
    <div class="card-body">
        <form id="form-pemeliharaan" method="POST" action="">
            <!-- Identitas Pemeliharaan -->
            <div class="section mb-4">
                <h5 class="section-title mb-3">
                    <i class="fas fa-info-circle"></i> Identitas Pemeliharaan
                </h5>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Aset</label>
                            <input type="text" class="form-control" readonly value="[<?= htmlspecialchars($pemeliharaan['kode_barang']); ?>] <?= htmlspecialchars($pemeliharaan['nama_barang']); ?>">
                            <small class="form-text text-muted">Aset tidak dapat diubah</small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Tipe Pemeliharaan <span class="text-danger">*</span></label>
                            <select name="tipe_pemeliharaan" class="form-select" required>
                                <option value="">-- Pilih Tipe --</option>
                                <?php foreach ($tikeList ?? [] as $key => $label): ?>
                                    <option value="<?= htmlspecialchars($key); ?>" <?= ($pemeliharaan['tipe_pemeliharaan'] ?? '') === $key ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="tanggal_mulai" class="form-control" value="<?= ($pemeliharaan['tanggal_mulai'] ?? '') ? str_replace(' ', 'T', $pemeliharaan['tanggal_mulai']) : ''; ?>" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="datetime-local" name="tanggal_selesai" class="form-control" value="<?= ($pemeliharaan['tanggal_selesai'] ?? '') ? str_replace(' ', 'T', $pemeliharaan['tanggal_selesai']) : ''; ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail Pemeliharaan -->
            <div class="section mb-4">
                <h5 class="section-title mb-3">
                    <i class="fas fa-tools"></i> Detail Pemeliharaan
                </h5>

                <div class="mb-3">
                    <label class="form-label">Deskripsi Pekerjaan <span class="text-danger">*</span></label>
                    <textarea name="deskripsi" class="form-control" rows="3" required><?= htmlspecialchars($pemeliharaan['deskripsi'] ?? ''); ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Teknisi</label>
                            <input type="text" name="teknisi" class="form-control" value="<?= htmlspecialchars($pemeliharaan['teknisi'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Biaya (Rp)</label>
                            <input type="text" name="biaya" class="form-control" value="<?= ($pemeliharaan['biaya'] ?? 0) > 0 ? number_format($pemeliharaan['biaya'], 0, ',', '.') : '0'; ?>" inputmode="numeric">
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Suku Cadang yang Digunakan</label>
                    <textarea name="suku_cadang_digunakan" class="form-control" rows="2"><?= htmlspecialchars($pemeliharaan['suku_cadang_digunakan'] ?? ''); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="">-- Pilih Status --</option>
                        <?php foreach ($statusList ?? [] as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key); ?>" <?= ($pemeliharaan['status'] ?? '') === $key ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Catatan -->
            <div class="section mb-4">
                <h5 class="section-title mb-3">
                    <i class="fas fa-sticky-note"></i> Catatan Tambahan
                </h5>

                <div class="mb-3">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan" class="form-control" rows="3"><?= htmlspecialchars($pemeliharaan['catatan'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Metadata -->
            <div class="section mb-4 p-3 bg-light rounded">
                <div class="row">
                    <div class="col-md-6">
                        <small class="text-muted">
                            <i class="fas fa-user"></i> Dibuat oleh: <strong><?= htmlspecialchars($pemeliharaan['created_by_name'] ?? '-'); ?></strong><br>
                            <i class="fas fa-calendar"></i> Tanggal: <strong><?= date('d M Y H:i', strtotime($pemeliharaan['created_at'] ?? '')); ?></strong>
                        </small>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <small class="text-muted">
                            <i class="fas fa-history"></i> Diperbarui: <strong><?= date('d M Y H:i', strtotime($pemeliharaan['updated_at'] ?? '')); ?></strong>
                        </small>
                    </div>
                </div>
            </div>

            <!-- Error Messages -->
            <div id="error-messages" class="alert alert-danger d-none">
                <ul class="mb-0"></ul>
            </div>

            <!-- Buttons -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
                <a href="/pemeliharaan/{$pemeliharaan['id']}/show" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Batal
                </a>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('form-pemeliharaan');

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const formData = new FormData(form);
        const btn = form.querySelector('[type="submit"]');
        const errorDiv = document.getElementById('error-messages');

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';

        try {
            const response = await Api.post('/pemeliharaan/<?= $pemeliharaan['id'] ?? ''; ?>/edit', Object.fromEntries(formData));

            if (response.success) {
                UI.toast('Pemeliharaan berhasil diperbarui', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                if (response.errors) {
                    errorDiv.classList.remove('d-none');
                    const list = errorDiv.querySelector('ul');
                    list.innerHTML = '';
                    Object.values(response.errors).forEach(msg => {
                        list.innerHTML += '<li>' + msg + '</li>';
                    });
                } else {
                    UI.toast(response.message || 'Gagal memperbarui pemeliharaan', 'danger');
                }
            }
        } catch (error) {
            UI.toast('Error: ' + error.message, 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Simpan Perubahan';
        }
    });

    // Format currency input
    const biayaInput = form.querySelector('input[name="biaya"]');
    if (biayaInput) {
        biayaInput.addEventListener('change', function() {
            if (this.value) {
                this.value = parseInt(this.value.replace(/\D/g, '')).toLocaleString('id-ID');
            }
        });
    }
});
</script>
