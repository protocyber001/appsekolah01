<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * View: jadwal/edit.php — Form Edit Jadwal
 * ═══════════════════════════════════════════════════════════════════════════
 * Hanya bisa diakses oleh Admin.
 * Form sama seperti create, tapi dengan data jadwal ter-populate
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../layouts/header.php';
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title">📅 <?= htmlspecialchars($title); ?></h1>
        </div>
        
        <div>
            <a href="/jadwal" class="btn btn-outline-secondary">
                ← Kembali
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">✏️ Edit Jadwal</h5>
                
                <form data-action="<?= url("/jadwal/{$jadwal['id']}/edit"); ?>" 
                      data-method="POST" 
                      id="form-jadwal">
                    
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">
                    
                    <div class="row g-3">
                        <!-- Kelas -->
                        <div class="col-md-6">
                            <label for="kelas_id" class="form-label">
                                Kelas <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="kelas_id" name="kelas_id" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($kelas as $k) :
                                    ?>
                                    <option value="<?= $k['id']; ?>" <?= $jadwal['kelas_id'] == $k['id'] ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($k['nama_kelas']); ?> - Tingkat <?= htmlspecialchars($k['tingkat']); ?>
                                        <?= !empty($k['jurusan']) ? ' (' . htmlspecialchars($k['jurusan']) . ')' : ''; ?>
                                    </option>
                                    <?php
                                endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <!-- Mata Pelajaran -->
                        <div class="col-md-6">
                            <label for="mapel_id" class="form-label">
                                Mata Pelajaran <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="mapel_id" name="mapel_id" required>
                                <option value="">-- Pilih Mata Pelajaran --</option>
                                <?php foreach ($mapel as $m) :
                                    ?>
                                    <option value="<?= $m['id']; ?>" <?= $jadwal['mapel_id'] == $m['id'] ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($m['kode']); ?> - <?= htmlspecialchars($m['nama']); ?>
                                    </option>
                                    <?php
                                endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <!-- Guru -->
                        <div class="col-md-6">
                            <label for="guru_id" class="form-label">
                                Guru <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="guru_id" name="guru_id" required>
                                <option value="">-- Pilih Guru --</option>
                                <?php foreach ($guru as $g) :
                                    ?>
                                    <option value="<?= $g['id']; ?>" <?= $jadwal['guru_id'] == $g['id'] ? 'selected' : ''; ?>
                                            data-nama="<?= htmlspecialchars($g['nama_lengkap']); ?>"
                                            data-nip="<?= htmlspecialchars($g['nip']); ?>">
                                        <?= htmlspecialchars($g['nama_lengkap_gelar']); ?>
                                        <small>(NIP: <?= htmlspecialchars($g['nip']); ?>)</small>
                                    </option>
                                    <?php
                                endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <!-- Tahun Ajaran -->
                        <div class="col-md-6">
                            <label for="tahun_ajaran_id" class="form-label">
                                Tahun Ajaran <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="tahun_ajaran_id" name="tahun_ajaran_id" required>
                                <option value="">-- Pilih Tahun Ajaran --</option>
                                <?php foreach ($tahunAjaran as $ta) :
                                    ?>
                                    <option value="<?= $ta['id']; ?>" <?= $jadwal['tahun_ajaran_id'] == $ta['id'] ? 'selected' : ''; ?>>
                                        <?= htmlspecialchars($ta['tahun']); ?> - Semester <?= $ta['semester']; ?>
                                        <?= $ta['is_active'] ? ' (Aktif)' : ''; ?>
                                    </option>
                                    <?php
                                endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <!-- Hari -->
                        <div class="col-md-4">
                            <label for="hari" class="form-label">
                                Hari <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="hari" name="hari" required>
                                <option value="">-- Pilih Hari --</option>
                                <?php foreach ($hariList as $hari) :
                                    ?>
                                    <option value="<?= $hari; ?>" <?= $jadwal['hari'] === $hari ? 'selected' : ''; ?>>
                                        <?= $hari; ?>
                                    </option>
                                    <?php
                                endforeach; ?>
                            </select>
                            <div class="invalid-feedback"></div>
                        </div>

                        <!-- Jam Mulai -->
                        <div class="col-md-4">
                            <label for="jam_mulai" class="form-label">
                                Jam Mulai <span class="text-danger">*</span>
                            </label>
                            <input type="time" 
                                   class="form-control" 
                                   id="jam_mulai" 
                                   name="jam_mulai" 
                                   value="<?= htmlspecialchars($jadwal['jam_mulai']); ?>"
                                   required>
                            <div class="invalid-feedback"></div>
                            <small class="form-text text-muted">Format: HH:MM (contoh: 08:00)</small>
                        </div>

                        <!-- Jam Selesai -->
                        <div class="col-md-4">
                            <label for="jam_selesai" class="form-label">
                                Jam Selesai <span class="text-danger">*</span>
                            </label>
                            <input type="time" 
                                   class="form-control" 
                                   id="jam_selesai" 
                                   name="jam_selesai" 
                                   value="<?= htmlspecialchars($jadwal['jam_selesai']); ?>"
                                   required>
                            <div class="invalid-feedback"></div>
                            <small class="form-text text-muted">Harus lebih besar dari jam mulai</small>
                        </div>

                        <!-- Ruang -->
                        <div class="col-12">
                            <label for="ruang" class="form-label">
                                Ruang <span class="text-muted">(Opsional)</span>
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="ruang" 
                                   name="ruang" 
                                   value="<?= htmlspecialchars($jadwal['ruang'] ?? ''); ?>"
                                   placeholder="Contoh: Lab Komputer, Ruang 12A, Lapangan">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="mt-4 d-flex justify-content-between">
                        <a href="/jadwal" class="btn btn-outline-secondary">
                            ← Batal
                        </a>
                        
                        <button type="submit" class="btn btn-primary" id="btn-submit">
                            💾 Perbarui Jadwal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Sidebar Info -->
    <div class="col-lg-4">
        <!-- Info Jadwal Saat Ini -->
        <div class="card">
            <div class="card-body">
                <h6 class="card-title">📋 Jadwal Saat Ini</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                    <tr>
                        <td><strong>Kelas:</strong></td>
                        <td><?= htmlspecialchars($jadwal['nama_kelas']); ?> - <?= htmlspecialchars($jadwal['tingkat']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Mapel:</strong></td>
                        <td><?= htmlspecialchars($jadwal['nama_mapel']); ?> (<?= htmlspecialchars($jadwal['kode_mapel']); ?>)</td>
                    </tr>
                    <tr>
                        <td><strong>Guru:</strong></td>
                        <td><?= htmlspecialchars($jadwal['nama_guru']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Waktu:</strong></td>
                        <td>
                            <?= htmlspecialchars($jadwal['hari']); ?><br>
                            <?= htmlspecialchars($jadwal['jam_mulai']); ?> - <?= htmlspecialchars($jadwal['jam_selesai']); ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Ruang:</strong></td>
                        <td><?= !empty($jadwal['ruang']) ? htmlspecialchars($jadwal['ruang']) : '-'; ?></td>
                    </tr>
                    <tr>
                        <td><strong>Tahun Ajaran:</strong></td>
                        <td><?= htmlspecialchars($jadwal['tahun']); ?> - Semester <?= htmlspecialchars($jadwal['semester']); ?></td>
                    </tr>
                </table>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-body">
                <h6 class="card-title">💡 Petunjuk</h6>
                <ul class="list-unstyled small text-muted">
                    <li>• Pastikan tidak ada jadwal yang bentrok di hari dan jam yang sama</li>
                    <li>• Guru tidak bisa mengajar di dua kelas bersamaan</li>
                    <li>• Kelas tidak bisa memiliki dua pelajaran di jam yang sama</li>
                    <li>• Jam selesai harus lebih besar dari jam mulai</li>
                    <li>• Ruang bersifat opsional</li>
                </ul>
            </div>
        </div>

        <!-- Preview (jika ada perubahan) -->
        <div class="card mt-3" id="preview-card" style="display: none;">
            <div class="card-body">
                <h6 class="card-title">👁️ Preview Perubahan</h6>
                <div id="preview-content">
                    <!-- Akan diisi via JavaScript saat form diubah -->
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
