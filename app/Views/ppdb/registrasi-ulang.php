<?php
/**
 * View: Registrasi Ulang Calon Siswa menjadi Siswa Baru
 * Path: app/Views/ppdb/registrasi-ulang.php
 */
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Header -->
            <div class="card card-header-success mb-4">
                <div class="card-body text-center">
                    <h2 class="card-title mb-0">Registrasi Ulang</h2>
                    <p class="text-white small mb-0 mt-2">Finalisasi Penerimaan sebagai Siswa Baru</p>
                </div>
            </div>

            <!-- Status Alert -->
            <?php if ($registrasiStatus === 'completed'): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i>
                <strong>Registrasi Berhasil!</strong> Anda telah terdaftar sebagai siswa baru.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php elseif ($registrasiStatus === 'cancelled'): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-times-circle"></i>
                <strong>Registrasi Dibatalkan</strong>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Info Calon -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Data Calon Siswa</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">Nama Lengkap</label>
                            <p><?= htmlspecialchars($calonSiswa['nama_lengkap']); ?></p>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">Email</label>
                            <p><?= htmlspecialchars($calonSiswa['email']); ?></p>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">Tanggal Lahir</label>
                            <p><?= date('d/m/Y', strtotime($calonSiswa['tanggal_lahir'])); ?></p>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">Jenis Kelamin</label>
                            <p><?= $calonSiswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'; ?></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">Tempat Lahir</label>
                            <p><?= htmlspecialchars($calonSiswa['tempat_lahir']); ?></p>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted fw-bold small">No HP</label>
                            <p><?= htmlspecialchars($calonSiswa['no_hp']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Registrasi -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Data Pendaftaran Siswa Baru</h5>
                </div>
                <div class="card-body">
                    <form id="formRegistrasiUlang" method="POST" action="<?= url('/ppdb/registrasi-ulang/finalize'); ?>" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>" />

                        <!-- Kelas -->
                        <div class="mb-4">
                            <label for="kelas_id" class="form-label fw-bold">
                                Kelas <span class="text-danger">*</span>
                            </label>
                            <select class="form-select form-select-lg" id="kelas_id" name="kelas_id" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($kelasList ?? [] as $kelas): ?>
                                <option value="<?= (int) $kelas['id']; ?>">
                                    <?= htmlspecialchars($kelas['nama_kelas']); ?> 
                                    (<?= htmlspecialchars($kelas['tahun_ajaran']); ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback" id="error-kelas_id"></div>
                        </div>

                        <!-- NISN (pre-generated) -->
                        <div class="mb-4">
                            <label for="nisn" class="form-label fw-bold">
                                NISN (Nomor Induk Siswa Nasional) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-lg">
                                <input type="text" class="form-control" id="nisn" name="nisn" 
                                       value="<?= htmlspecialchars($autoNisn ?? ''); ?>" 
                                       placeholder="Auto-generated" readonly />
                                <button type="button" class="btn btn-outline-secondary" id="btnRegeneratNisn" title="Generate ulang">
                                    <i class="fas fa-sync"></i>
                                </button>
                            </div>
                            <small class="text-muted">NISN dihasilkan otomatis berdasarkan tahun ajaran dan urutan pendaftar</small>
                            <div class="invalid-feedback" id="error-nisn"></div>
                        </div>

                        <!-- NIS (pre-generated) -->
                        <div class="mb-4">
                            <label for="nis" class="form-label fw-bold">
                                NIS (Nomor Induk Siswa) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group input-group-lg">
                                <input type="text" class="form-control" id="nis" name="nis" 
                                       value="<?= htmlspecialchars($autoNis ?? ''); ?>" 
                                       placeholder="Auto-generated" readonly />
                                <button type="button" class="btn btn-outline-secondary" id="btnRegeneratNis" title="Generate ulang">
                                    <i class="fas fa-sync"></i>
                                </button>
                            </div>
                            <small class="text-muted">NIS dihasilkan otomatis berdasarkan kelas yang dipilih</small>
                            <div class="invalid-feedback" id="error-nis"></div>
                        </div>

                        <!-- Acknowledgement -->
                        <div class="mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="chkAcknowledge" required />
                                <label class="form-check-label" for="chkAcknowledge">
                                    Saya setuju dengan semua persyaratan dan data yang telah saya masukkan adalah benar dan dapat dipertanggungjawabkan
                                </label>
                            </div>
                            <div class="invalid-feedback" id="error-acknowledge" style="display: block;">
                                Anda harus menyetujui persyaratan
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg" id="btnSubmit">
                                <i class="fas fa-check-circle"></i> Finalisasi Registrasi
                            </button>
                            <a href="<?= url('/ppdb/pengumuman'); ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Info Penting -->
            <div class="card card-warning">
                <div class="card-header">
                    <h5 class="card-title mb-0">Informasi Penting</h5>
                </div>
                <div class="card-body small">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-info-circle text-info"></i>
                            Pastikan semua data sudah korekt sebelum finalisasi
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-info-circle text-info"></i>
                            NISN dan NIS tidak dapat diubah setelah finalisasi
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-info-circle text-info"></i>
                            Anda akan menerima kartu pelajar dalam waktu 1-2 minggu
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-info-circle text-info"></i>
                            Semua data akan disinkronkan ke sistem akademik sekolah
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formRegistrasiUlang');
    const btnSubmit = document.getElementById('btnSubmit');
    const kelasSelect = document.getElementById('kelas_id');
    
    // Regenerate NISN
    document.getElementById('btnRegeneratNisn').addEventListener('click', async function() {
        try {
            const response = await Api.post('<?= url('/api/ppdb/generate-nisn'); ?>', {});
            if (response.success) {
                document.getElementById('nisn').value = response.data.nisn;
            } else {
                UI.toast('Gagal generate NISN', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            UI.toast('Terjadi kesalahan', 'error');
        }
    });
    
    // Regenerate NIS
    document.getElementById('btnRegeneratNis').addEventListener('click', async function() {
        const kelasId = kelasSelect.value;
        if (!kelasId) {
            UI.toast('Pilih kelas terlebih dahulu', 'warning');
            return;
        }
        
        try {
            const response = await Api.post('<?= url('/api/ppdb/generate-nis'); ?>', {
                kelas_id: kelasId
            });
            if (response.success) {
                document.getElementById('nis').value = response.data.nis;
            } else {
                UI.toast('Gagal generate NIS', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            UI.toast('Terjadi kesalahan', 'error');
        }
    });
    
    // Generate NIS when kelas changes
    kelasSelect.addEventListener('change', async function() {
        if (!this.value) return;
        
        try {
            const response = await Api.post('<?= url('/api/ppdb/generate-nis'); ?>', {
                kelas_id: this.value
            });
            if (response.success) {
                document.getElementById('nis').value = response.data.nis;
            }
        } catch (error) {
            console.error('Error:', error);
        }
    });
    
    // Form submit
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        // Clear errors
        document.querySelectorAll('.invalid-feedback').forEach(el => {
            if (el.id !== 'error-acknowledge') {
                el.textContent = '';
            }
        });
        
        // Validate
        if (!document.getElementById('chkAcknowledge').checked) {
            document.getElementById('error-acknowledge').style.display = 'block';
            return;
        }
        
        const formData = new FormData(form);
        
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Meningkatkan...';
        
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                UI.toast('Registrasi berhasil! Anda sekarang menjadi siswa aktif.', 'success');
                setTimeout(() => {
                    window.location.href = '<?= url('/ppdb/dashboard'); ?>';
                }, 2000);
            } else {
                UI.toast(result.message || 'Gagal menyelesaikan registrasi', 'error');
                if (result.errors) {
                    Object.entries(result.errors).forEach(([field, msg]) => {
                        const el = document.getElementById('error-' + field);
                        if (el) el.textContent = msg;
                    });
                }
            }
        } catch (error) {
            console.error('Error:', error);
            UI.toast('Terjadi kesalahan: ' + error.message, 'error');
        } finally {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = '<i class="fas fa-check-circle"></i> Finalisasi Registrasi';
        }
    });
});
</script>
