<?php
/**
 * View: Proses Seleksi PPDB (Admin)
 * Path: app/Views/admin/ppdb/seleksi-proses.php
 */
$namaTahap = strtolower(trim((string) ($seleksi['nama'] ?? '')));
$isAfirmasi = str_contains($namaTahap, 'afirmasi');
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-md-8">
            <!-- Header -->
            <h3 class="page-title mb-4">
                <i class="fas fa-cog"></i> Proses Seleksi
            </h3>

            <!-- Info Alert -->
            <div class="alert alert-info">
                <h5 class="alert-heading">
                    <i class="fas fa-info-circle"></i> Perhatian
                </h5>
                <p>
                    Proses ini akan menjalankan pemeringkatan otomatis berdasarkan kriteria yang ditentukan.
                    Calon siswa akan diberi status: <strong>Diterima</strong>, <strong>Cadangan</strong>, atau <strong>Ditolak</strong>
                </p>
                <hr />
                <p class="mb-0">Setelah proses selesai, Anda dapat melakukan penyesuaian manual jika diperlukan.</p>
            </div>

            <!-- Configuration Form -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="card-title mb-0">Konfigurasi Proses</h5>
                </div>
                <div class="card-body">
                    <form id="formProses" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>" />

                        <!-- Tipe Sorting -->
                        <div class="mb-4">
                            <label for="tipeSort" class="form-label fw-bold">Metode Pemeringkatan <span class="text-danger">*</span></label>
                            <select class="form-select form-select-lg" id="tipeSort" name="tipe_sort" required>
                                <option value="">-- Pilih Metode --</option>
                                <option value="1">Nilai Tertinggi (Descending)</option>
                                <option value="2">Nilai Terendah (Ascending)</option>
                                <option value="3">FIFO - Pendaftar Lebih Dulu (First In First Out)</option>
                            </select>
                            <small class="text-muted d-block mt-2">
                                <strong>Nilai Tertinggi:</strong> Calon dengan nilai tes lebih tinggi mendapat prioritas<br/>
                                <strong>Nilai Terendah:</strong> Calon dengan nilai tes lebih rendah mendapat prioritas<br/>
                                <strong>FIFO:</strong> Calon yang mendaftar lebih dulu mendapat prioritas
                            </small>
                            <div class="invalid-feedback" id="error-tipeSort"></div>
                        </div>

                        <!-- Jumlah Diterima -->
                        <div class="mb-4">
                            <label for="maxDiterima" class="form-label fw-bold">Maksimal Calon Diterima <span class="text-danger">*</span></label>
                            <input type="number" class="form-control form-control-lg" id="maxDiterima" name="max_diterima" 
                                   placeholder="Kosongkan/isi 0 untuk hitung otomatis dari persentase kebutuhan tahap" min="0" value="<?= (int) ($defaultMaxDiterima ?? 0); ?>" required />
                            <small class="text-muted">
                                Total calon pendaftar: <strong><?= (int) $totalCalonCount; ?></strong>
                            </small>
                            <div class="invalid-feedback" id="error-maxDiterima"></div>
                        </div>

                        <!-- Jumlah Cadangan -->
                        <div class="mb-4">
                            <label for="maxCadangan" class="form-label fw-bold">Maksimal Calon Cadangan</label>
                            <input type="number" class="form-control form-control-lg" id="maxCadangan" name="max_cadangan" 
                                   placeholder="Contoh: 50 (kosongkan jika tidak perlu)" min="0" value="<?= (int) ($defaultMaxCadangan ?? 0); ?>" />
                            <small class="text-muted">Sisa calon akan mendapat status Ditolak. Kosongkan jika semua yang tidak diterima langsung ditolak.</small>
                        </div>

                        <div class="alert alert-warning">
                            <p class="mb-2"><strong>Policy Aktif Tahap Ini</strong></p>
                            <p class="mb-1">Persentase kebutuhan tahap: <strong><?= (int) ($seleksi['persentase_kebutuhan'] ?? 100); ?>%</strong></p>
                            <?php if ($isAfirmasi): ?>
                            <p class="mb-0">Tahap ini: <strong>Afirmasi</strong> (pengetatan domisili tidak diterapkan).</p>
                            <?php else: ?>
                            <p class="mb-1">Kuota domisili dalam radius: <strong><?= (int) ($seleksi['persentase_domisili'] ?? 90); ?>%</strong></p>
                            <p class="mb-0">Radius domisili: <strong><?= htmlspecialchars((string) ($seleksi['radius_domisili_km'] ?? '15')); ?> km</strong></p>
                            <?php endif; ?>
                        </div>

                        <!-- Submit -->
                        <div class="d-flex gap-2 mt-5">
                            <button type="submit" class="btn btn-success btn-lg" id="btnProses">
                                <i class="fas fa-play"></i> Mulai Proses Seleksi
                            </button>
                            <a href="<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id']); ?>" class="btn btn-secondary btn-lg">
                                <i class="fas fa-arrow-left"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="col-md-4">
            <div class="card card-warning mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">Catatan Penting</h5>
                </div>
                <div class="card-body small">
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="fas fa-check text-success"></i>
                            Pastikan semua calon sudah lengkap dokumen
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success"></i>
                            Persiapkan nilai tes (jika ada) sebelum proses
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success"></i>
                            Proses ini akan memperbarui ranking dan status
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success"></i>
                            Hasil dapat disesuaikan secara manual setelahnya
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success"></i>
                            Backup data sebelum menjalankan proses ini
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Statistic -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Statistik</h5>
                </div>
                <div class="card-body small">
                    <div class="mb-3">
                        <label class="text-muted">Total Pendaftar</label>
                        <p class="h6 mb-0"><?= (int) $totalCalonCount; ?></p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted">Sudah Lengkap Berkas</label>
                        <p class="h6 mb-0"><?= (int) $calonLengkapCount; ?></p>
                    </div>
                    <div class="mb-3">
                        <label class="text-muted">Sudah Ada Nilai Tes</label>
                        <p class="h6 mb-0"><?= (int) $calonDenganNilaiCount; ?></p>
                    </div>
                    <hr />
                    <div class="alert alert-sm alert-info">
                        <i class="fas fa-lightbulb"></i>
                        Calon tanpa nilai tes akan dianggap nilai 0 atau FIFO
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Progress Section (Hidden initially) -->
    <div class="row mt-4" id="progressSection" style="display: none;">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Progress Proses</h5>
                </div>
                <div class="card-body">
                    <div class="progress mb-3" style="height: 25px;">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" 
                             id="progressBar" role="progressbar" style="width: 0%">
                            0%
                        </div>
                    </div>
                    <p id="progressText" class="text-muted small mb-0">Menyiapkan proses...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Result Section (Hidden initially) -->
    <div class="row mt-4" id="resultSection" style="display: none;">
        <div class="col-md-12">
            <div class="card border-success">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-check-circle"></i> Proses Selesai
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 text-center mb-3">
                            <h4 class="text-success" id="resultDiterima">-</h4>
                            <p class="text-muted small">Diterima</p>
                        </div>
                        <div class="col-md-3 text-center mb-3">
                            <h4 class="text-warning" id="resultCadangan">-</h4>
                            <p class="text-muted small">Cadangan</p>
                        </div>
                        <div class="col-md-3 text-center mb-3">
                            <h4 class="text-danger" id="resultDitolak">-</h4>
                            <p class="text-muted small">Ditolak</p>
                        </div>
                        <div class="col-md-3 text-center mb-3">
                            <h4 class="text-primary" id="resultTotal">-</h4>
                            <p class="text-muted small">Total Diproses</p>
                        </div>
                    </div>
                    <hr />
                    <div class="d-flex gap-2">
                        <a href="<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id'] . '/hasil'); ?>" 
                           class="btn btn-primary">
                            <i class="fas fa-chart-line"></i> Lihat Hasil Lengkap
                        </a>
                        <a href="<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id']); ?>" 
                           class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formProses');
    const btnProses = document.getElementById('btnProses');
    const progressSection = document.getElementById('progressSection');
    const resultSection = document.getElementById('resultSection');
    
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        // Validate
        document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
        
        const tipeSort = document.getElementById('tipeSort').value;
        const maxDiterima = parseInt(document.getElementById('maxDiterima').value || '0', 10);
        
        if (!tipeSort) {
            document.getElementById('error-tipeSort').textContent = 'Pilih metode pemeringkatan';
            return;
        }
        
        if (Number.isNaN(maxDiterima) || maxDiterima < 0) {
            document.getElementById('error-maxDiterima').textContent = 'Masukkan angka 0 atau lebih';
            return;
        }
        
        // Show progress
        progressSection.style.display = 'block';
        form.style.display = 'none';
        btnProses.disabled = true;
        
        try {
            // Simulate progress
            let progress = 0;
            const progressInterval = setInterval(() => {
                if (progress < 90) {
                    progress += Math.random() * 30;
                    updateProgress(Math.min(progress, 90));
                }
            }, 500);
            
            // Send request
            const formData = new FormData(form);
            const response = await fetch('<?= url('/admin/ppdb/seleksi/' . (int) $seleksi['id'] . '/proses'); ?>', {
                method: 'POST',
                body: formData
            });
            
            clearInterval(progressInterval);
            updateProgress(100);
            
            const result = await response.json();
            
            if (result.success) {
                // Show results
                document.getElementById('resultDiterima').textContent = result.data.diterima || 0;
                document.getElementById('resultCadangan').textContent = result.data.cadangan || 0;
                document.getElementById('resultDitolak').textContent = result.data.ditolak || 0;
                document.getElementById('resultTotal').textContent = result.data.total || 0;
                
                resultSection.style.display = 'block';
                
                UI.toast('Proses seleksi berhasil!', 'success');
            } else {
                progressSection.style.display = 'none';
                form.style.display = 'block';
                btnProses.disabled = false;
                UI.toast(result.message || 'Gagal memproses seleksi', 'error');
            }
        } catch (error) {
            console.error('Error:', error);
            progressSection.style.display = 'none';
            form.style.display = 'block';
            btnProses.disabled = false;
            UI.toast('Terjadi kesalahan: ' + error.message, 'error');
        }
    });
    
    function updateProgress(percent) {
        const bar = document.getElementById('progressBar');
        const text = document.getElementById('progressText');
        bar.style.width = percent + '%';
        bar.textContent = Math.round(percent) + '%';
        
        if (percent < 30) text.textContent = 'Validasi data calon...';
        else if (percent < 60) text.textContent = 'Menghitung ranking...';
        else if (percent < 90) text.textContent = 'Menentukan status...';
        else text.textContent = 'Finalisasi data...';
    }
});
</script>
