<?php
extract($viewData ?? []);
?>

<!-- Header -->
<div class="header-section mb-4">
    <h1 class="h3 mb-0">
        <i class="fas fa-plus text-primary"></i>
        Tambah Pemeliharaan Baru
    </h1>
</div>

<!-- Form -->
<div class="card shadow-sm">
    <div class="card-body">
        <form id="form-pemeliharaan" method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? ''; ?>">
            
            <!-- Identitas Pemeliharaan -->
            <div class="section mb-4">
                <h5 class="section-title mb-3">
                    <i class="fas fa-info-circle"></i> Identitas Pemeliharaan
                </h5>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Pilih Aset <span class="text-danger">*</span></label>
                            <select name="inventaris_id" class="form-select" required>
                                <option value="">-- Pilih Aset --</option>
                                <?php foreach ($inventaris ?? [] as $item): ?>
                                    <option value="<?= (int) $item['id']; ?>">
                                        [<?= htmlspecialchars($item['kode_barang']); ?>]
                                        <?= htmlspecialchars($item['nama_barang']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Aset yang akan dipelihara</small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Tipe Pemeliharaan <span class="text-danger">*</span></label>
                            <select name="tipe_pemeliharaan" class="form-select" required>
                                <option value="">-- Pilih Tipe --</option>
                                <?php foreach ($tipeList ?? [] as $key => $label): ?>
                                    <option value="<?= htmlspecialchars($key); ?>">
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
                            <input type="datetime-local" name="tanggal_mulai" class="form-control" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="datetime-local" name="tanggal_selesai" class="form-control">
                            <small class="form-text text-muted">Opsional, diisi jika pemeliharaan sudah selesai</small>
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
                    <textarea name="deskripsi" class="form-control" rows="3" required placeholder="Jelaskan pekerjaan pemeliharaan yang akan dilakukan..."></textarea>
                    <small class="form-text text-muted">Minimal 5 karakter</small>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Teknisi</label>
                            <input type="text" name="teknisi" class="form-control" placeholder="Nama teknisi yang bertanggung jawab">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="mb-3">
                            <label class="form-label">Biaya (Rp)</label>
                            <input type="text" name="biaya" class="form-control" placeholder="0" inputmode="numeric">
                            <small class="form-text text-muted">Format: angka tanpa separator</small>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">Suku Cadang yang Digunakan</label>
                    <textarea name="suku_cadang_digunakan" class="form-control" rows="2" placeholder="Daftar suku cadang yang digunakan (jika ada)..."></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        <option value="">-- Pilih Status --</option>
                        <?php foreach ($statusList ?? [] as $key => $label): ?>
                            <option value="<?= htmlspecialchars($key); ?>" <?= $key === 'terjadwal' ? 'selected' : ''; ?>>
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
                    <textarea name="catatan" class="form-control" rows="3" placeholder="Catatan atau keterangan tambahan..."></textarea>
                </div>
            </div>

            <!-- Error Messages -->
            <div id="error-messages" class="alert alert-danger d-none">
                <ul class="mb-0"></ul>
            </div>

            <!-- Buttons -->
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Pemeliharaan
                </button>
                <a href="/pemeliharaan" class="btn btn-secondary">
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
            const response = await Api.post('/pemeliharaan/tambah', Object.fromEntries(formData));

            if (response.success) {
                UI.toast('Pemeliharaan berhasil ditambahkan', 'success');
                setTimeout(() => {
                    window.location.href = '/pemeliharaan/' + response.data.id + '/show';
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
                    UI.toast(response.message || 'Gagal menambahkan pemeliharaan', 'danger');
                }
            }
        } catch (error) {
            UI.toast('Error: ' + error.message, 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Simpan Pemeliharaan';
        }
    });

    // Format currency input
    const biayaInput = form.querySelector('input[name="biaya"]');
    if (biayaInput) {
        biayaInput.addEventListener('change', function() {
            if (this.value) {
                this.value = parseInt(this.value).toLocaleString('id-ID');
            }
        });
    }
});
</script>
