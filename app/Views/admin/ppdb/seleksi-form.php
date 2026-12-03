<?php
/**
 * View: Form Seleksi PPDB (Admin)
 * Path: app/Views/admin/ppdb/seleksi-form.php
 */
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8">
            <!-- Header -->
            <h3 class="page-title mb-4">
                <i class="fas fa-plus-circle"></i>
                <?= isset($seleksi) ? 'Edit Periode Seleksi' : 'Buat Periode Seleksi Baru'; ?>
            </h3>

            <!-- Form -->
            <div class="card">
                <div class="card-body">
                    <form id="formSeleksi" method="POST" 
                          action="<?= isset($seleksi)
                                   ? url('/admin/ppdb/seleksi/' . (int) $seleksi['id'])
                                   : url('/admin/ppdb/seleksi'); ?>" 
                          novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>" />
                        <?php if (isset($seleksi)): ?>
                        <input type="hidden" name="_method" value="PUT" />
                        <?php endif; ?>

                        <!-- Tahun Ajaran -->
                        <div class="mb-4">
                            <label for="tahun_ajaran_id" class="form-label fw-bold">
                                Tahun Ajaran <span class="text-danger">*</span>
                            </label>
                            <select class="form-select form-select-lg" id="tahun_ajaran_id" name="tahun_ajaran_id" required>
                                <option value="">-- Pilih Tahun Ajaran --</option>
                                <?php foreach ($tahunAjaranList ?? [] as $ta): ?>
                                    <?php
                                    $taId = is_array($ta) ? (int) ($ta['id'] ?? 0) : (int) $ta;
                                    $taDisplay = is_array($ta) ? htmlspecialchars($ta['tahun'] ?? $ta['nama'] ?? '') : htmlspecialchars((string) $ta);
                                    ?>
                                <option value="<?= $taId; ?>"
                                        <?= (isset($seleksi) && $seleksi['tahun_ajaran_id'] == $taId) ? 'selected' : ''; ?>>
                                    <?= $taDisplay; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback" id="error-tahun_ajaran_id"></div>
                        </div>

                        <!-- Nama Periode -->
                        <div class="mb-4">
                            <label for="nama" class="form-label fw-bold">Nama Periode</label>
                            <input type="text" class="form-control form-control-lg" id="nama" name="nama" 
                                   placeholder="Contoh: Reguler, Khusus, dll"
                                   value="<?= htmlspecialchars($seleksi['nama'] ?? ''); ?>" />
                            <small class="text-muted">Kosongkan untuk 'Reguler'</small>
                            <div class="invalid-feedback" id="error-nama"></div>
                        </div>

                        <!-- Tanggal Mulai -->
                        <div class="mb-4">
                            <label for="tanggal_mulai" class="form-label fw-bold">
                                Tanggal Mulai Pendaftaran <span class="text-danger">*</span>
                            </label>
                            <input type="datetime-local" class="form-control form-control-lg" 
                                   id="tanggal_mulai" name="tanggal_mulai" required
                                   value="<?= isset($seleksi) ? date('Y-m-d\TH:i', strtotime($seleksi['tanggal_mulai'])) : ''; ?>" />
                            <div class="invalid-feedback" id="error-tanggal_mulai"></div>
                        </div>

                        <!-- Tanggal Selesai -->
                        <div class="mb-4">
                            <label for="tanggal_selesai" class="form-label fw-bold">
                                Tanggal Selesai Pendaftaran <span class="text-danger">*</span>
                            </label>
                            <input type="datetime-local" class="form-control form-control-lg" 
                                   id="tanggal_selesai" name="tanggal_selesai" required
                                   value="<?= isset($seleksi) ? date('Y-m-d\TH:i', strtotime($seleksi['tanggal_selesai'])) : ''; ?>" />
                            <div class="invalid-feedback" id="error-tanggal_selesai"></div>
                        </div>

                        <!-- Tanggal Pengumuman -->
                        <div class="mb-4">
                            <label for="tanggal_pengumuman" class="form-label fw-bold">
                                Tanggal Pengumuman <span class="text-danger">*</span>
                            </label>
                            <input type="datetime-local" class="form-control form-control-lg" 
                                   id="tanggal_pengumuman" name="tanggal_pengumuman" required
                                   value="<?= isset($seleksi) ? date('Y-m-d\TH:i', strtotime($seleksi['tanggal_pengumuman'])) : ''; ?>" />
                            <div class="invalid-feedback" id="error-tanggal_pengumuman"></div>
                        </div>

                        <!-- Keterangan -->
                        <div class="mb-4">
                            <label for="keterangan" class="form-label fw-bold">Keterangan</label>
                            <textarea class="form-control form-control-lg" id="keterangan" name="keterangan" 
                                      rows="4" placeholder="Informasi tambahan tentang periode ini">
<?= htmlspecialchars($seleksi['keterangan'] ?? ''); ?></textarea>
                            <div class="invalid-feedback" id="error-keterangan"></div>
                        </div>

                        <div class="card bg-light border-0 mb-4">
                            <div class="card-body">
                                <h6 class="fw-bold mb-3">
                                    <i class="fas fa-percent"></i> Konfigurasi Kebutuhan dan Domisili
                                </h6>

                                <div class="mb-3">
                                    <label for="persentase_kebutuhan" class="form-label fw-bold">
                                        Persentase Kebutuhan Tahap (%)
                                    </label>
                                    <input type="number" class="form-control" id="persentase_kebutuhan" name="persentase_kebutuhan"
                                           min="1" max="100"
                                           value="<?= (int) ($seleksi['persentase_kebutuhan'] ?? 100); ?>" />
                                    <small class="text-muted">Contoh: Prestasi 35, Mandiri 40, Afirmasi 25.</small>
                                    <div class="invalid-feedback" id="error-persentase_kebutuhan"></div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3 mb-md-0">
                                        <label for="persentase_domisili" class="form-label fw-bold">
                                            Minimal Domisili Dalam Radius (%)
                                        </label>
                                        <input type="number" class="form-control" id="persentase_domisili" name="persentase_domisili"
                                               min="1" max="100"
                                               value="<?= (int) ($seleksi['persentase_domisili'] ?? 90); ?>" />
                                        <div class="invalid-feedback" id="error-persentase_domisili"></div>
                                    </div>

                                    <div class="col-md-6">
                                        <label for="radius_domisili_km" class="form-label fw-bold">
                                            Radius Domisili (km)
                                        </label>
                                        <input type="number" class="form-control" id="radius_domisili_km" name="radius_domisili_km"
                                               min="1" max="200" step="0.1"
                                               value="<?= htmlspecialchars((string) ($seleksi['radius_domisili_km'] ?? '15')); ?>" />
                                        <div class="invalid-feedback" id="error-radius_domisili_km"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-lg" id="btnSubmit">
                                <i class="fas fa-save"></i>
                                <?= isset($seleksi) ? 'Update Periode' : 'Buat Periode'; ?>
                            </button>
                            <a href="<?= url('/admin/ppdb/seleksi'); ?>" class="btn btn-secondary btn-lg">
                                <i class="fas fa-arrow-left"></i> Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="col-md-4">
            <div class="card card-info">
                <div class="card-header">
                    <h5 class="card-title mb-0">Panduan</h5>
                </div>
                <div class="card-body small">
                    <p><strong>Tahun Ajaran:</strong> Wajib dipilih, tentukan tahun ajaran berlaku periode ini</p>
                    
                    <p><strong>Tanggal Mulai:</strong> Kapan calon siswa bisa mulai mendaftar</p>
                    
                    <p><strong>Tanggal Selesai:</strong> Batas akhir pendaftaran (harus lebih besar dari Mulai)</p>
                    
                    <p><strong>Tanggal Pengumuman:</strong> Kapan hasil seleksi diumumkan ke publik (harus lebih besar dari Selesai)</p>
                    
                    <hr />
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <p class="mb-0">Urutan waktu harus: Mulai &lt; Selesai &lt; Pengumuman</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formSeleksi');
    const btnSubmit = document.getElementById('btnSubmit');
    
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        // Clear errors
        document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
        
        const formData = new FormData(form);
        
        // Debug: Log form data
        console.log('Form Data:', {
            tahun_ajaran_id: formData.get('tahun_ajaran_id'),
            nama: formData.get('nama'),
            tanggal_mulai: formData.get('tanggal_mulai'),
            tanggal_selesai: formData.get('tanggal_selesai'),
            tanggal_pengumuman: formData.get('tanggal_pengumuman'),
            keterangan: formData.get('keterangan'),
            persentase_kebutuhan: formData.get('persentase_kebutuhan'),
            persentase_domisili: formData.get('persentase_domisili'),
            radius_domisili_km: formData.get('radius_domisili_km'),
            csrf_token: formData.get('csrf_token') ? 'SET' : 'MISSING'
        });
        
        btnSubmit.disabled = true;
        const originalText = btnSubmit.innerHTML;
        btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
        
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const result = await response.json();
            
            console.log('Response:', { status: response.status, result: result });
            
            if (result.success) {
                UI.toast('Periode berhasil disimpan!', 'success');
                setTimeout(() => {
                    window.location.href = '<?= url('/admin/ppdb/seleksi'); ?>';
                }, 1500);
            } else {
                UI.toast(result.message || 'Gagal menyimpan periode', 'error');
                if (result.errors) {
                    console.log('Validation Errors:', result.errors);
                    Object.entries(result.errors).forEach(([field, msg]) => {
                        const el = document.getElementById('error-' + field);
                        if (el) {
                            el.textContent = msg;
                            el.style.display = 'block';
                        }
                    });
                }
            }
        } catch (error) {
            console.error('Fetch Error:', error);
            UI.toast('Terjadi kesalahan: ' + error.message, 'error');
        } finally {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = originalText;
        }
    });
});
</script>
