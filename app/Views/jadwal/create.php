<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * View: jadwal/create.php — Form Tambah Jadwal Baru
 * ═══════════════════════════════════════════════════════════════════════════
 * Hanya bisa diakses oleh Admin.
 * Form dengan dropdown: kelas, mapel, guru, tahun ajaran
 * Plus input: hari, jam mulai, jam selesai, ruang
 * ═══════════════════════════════════════════════════════════════════════════
*/

require_once __DIR__ . '/../layouts/header.php';
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
// Pre-fill data dari query params (dari grid empty slot)
$prefill = [
    'kelas_id' => $_GET['kelas_id'] ?? '',
    'hari' => $_GET['hari'] ?? '',
    'jam_mulai' => $_GET['jam_mulai'] ?? '',
    'tahun_ajaran_id' => $_GET['tahun_ajaran_id'] ?? ''
];
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1 class="page-title">📅 <?= htmlspecialchars($title) ?></h1>
        </div>
        
        <div>
            <a href="<?= url('/jadwal') ?>" class="btn btn-outline-secondary">
                ← Kembali
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">📝 Form Jadwal Baru</h5>
                
                <form data-action="<?= url('/jadwal/tambah') ?>" 
                      data-method="POST" 
                      id="form-jadwal">
                    
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    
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
                                    <option value="<?= $k['id'] ?>" <?= $prefill['kelas_id'] == $k['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($k['nama_kelas']) ?> - Tingkat <?= htmlspecialchars($k['tingkat']) ?>
                                        <?= !empty($k['jurusan']) ? ' (' . htmlspecialchars($k['jurusan']) . ')' : '' ?>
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
                                    <option value="<?= $m['id'] ?>">
                                        <?= htmlspecialchars($m['kode']) ?> - <?= htmlspecialchars($m['nama']) ?>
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
                                    <option value="<?= $g['id'] ?>" 
                            data-nama="<?= htmlspecialchars($g['nama_lengkap']) ?>"
                                            data-nip="<?= htmlspecialchars($g['nip']) ?>">
                                        <?= htmlspecialchars($g['nama_lengkap_gelar']) ?>
                                        <small>(NIP: <?= htmlspecialchars($g['nip']) ?>)</small>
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
                                    <?php
                                    $isSelected = $prefill['tahun_ajaran_id'] ? ($ta['id'] == $prefill['tahun_ajaran_id']) : ($tahunAjaranAktif && $ta['id'] == $tahunAjaranAktif['id']);
                                    ?>
                                    <option value="<?= $ta['id'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($ta['tahun']) ?> - Semester <?= $ta['semester'] ?>
                                        <?= $ta['is_active'] ? ' (Aktif)' : '' ?>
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
                                    <option value="<?= $hari ?>" <?= $prefill['hari'] === $hari ? 'selected' : '' ?>><?= $hari ?></option>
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
                                   value="<?= htmlspecialchars($prefill['jam_mulai']) ?>" 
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
                                   placeholder="Contoh: Lab Komputer, Ruang 12A, Lapangan">
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="mt-4 d-flex justify-content-between">
                        <a href="<?= url('/jadwal') ?>" class="btn btn-outline-secondary">
                            ← Batal
                        </a>
                        
                        <button type="submit" class="btn btn-primary" id="btn-submit">
                            💾 Simpan Jadwal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Sidebar Info -->
    <div class="col-lg-4">
        <div class="card">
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

        <!-- Preview (jika ada data) -->
        <div class="card mt-3" id="preview-card" style="display: none;">
            <div class="card-body">
                <h6 class="card-title">👁️ Preview</h6>
                <div id="preview-content">
                    <!-- Akan diisi via JavaScript saat form diisi -->
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
