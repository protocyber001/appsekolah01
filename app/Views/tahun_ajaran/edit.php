<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div class="container-fluid">
    <!-- Header -->
    <div class="page-header">
        <h1>✏️ Edit Tahun Ajaran</h1>
    </div>

    <!-- Warnings -->
    <?php if (!empty($tahunAjaran)) : ?>
        <?php if ($tahunAjaran['is_active'] == 1) : ?>
            <div class="alert alert-warning" role="alert">
                <strong>⚠️ Perhatian:</strong> Ini adalah tahun ajaran yang sedang aktif. Perubahan di sini akan mempengaruhi semua modul.
            </div>
        <?php endif; ?>
        
        <?php if (!empty($tahunAjaran['usage']) && $tahunAjaran['usage']['total'] > 0) : ?>
            <div class="alert alert-info" role="alert">
                <strong>ℹ️ Info:</strong> Tahun ajaran ini sudah memiliki data terkait. Beberapa field mungkin tidak bisa diubah.
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Form Card -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form id="form-tahun-ajaran" 
                          data-action="<?= url('/tahun-ajaran/' . (int) $tahunAjaran['id'] . '/edit'); ?>"
                          method="POST">
                        
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

                        <!-- Tahun -->
                        <div class="mb-3">
                            <label for="tahun" class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control w-100" 
                                   id="tahun" 
                                   name="tahun" 
                                   value="<?= htmlspecialchars($tahunAjaran['tahun'] ?? ''); ?>"
                                   placeholder="Contoh: 2025/2026"
                                   pattern="\d{4}/\d{4}"
                                   required>
                            <small class="form-text text-muted">Format: YYYY/YYYY (contoh: 2025/2026)</small>
                            <div class="invalid-feedback" id="tahun-error"></div>
                        </div>

                        <!-- Semester -->
                        <div class="mb-3">
                            <label for="semester" class="form-label">Semester <span class="text-danger">*</span></label>
                            <select class="form-select w-100" id="semester" name="semester" required>
                                <option value="">-- Pilih Semester --</option>
                                <option value="1" <?= ($tahunAjaran['semester'] ?? '') == '1' ? 'selected' : ''; ?>>1 (Ganjil)</option>
                                <option value="2" <?= ($tahunAjaran['semester'] ?? '') == '2' ? 'selected' : ''; ?>>2 (Genap)</option>
                            </select>
                            <div class="invalid-feedback" id="semester-error"></div>
                        </div>

                        <!-- Tanggal Mulai -->
                        <div class="mb-3">
                            <label for="tanggal_mulai" class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" 
                                   class="form-control w-100" 
                                   id="tanggal_mulai" 
                                   name="tanggal_mulai" 
                                   value="<?= htmlspecialchars($tahunAjaran['tanggal_mulai'] ?? ''); ?>"
                                   required>
                            <div class="invalid-feedback" id="tanggal_mulai-error"></div>
                        </div>

                        <!-- Tanggal Selesai -->
                        <div class="mb-3">
                            <label for="tanggal_selesai" class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" 
                                   class="form-control w-100" 
                                   id="tanggal_selesai" 
                                   name="tanggal_selesai" 
                                   value="<?= htmlspecialchars($tahunAjaran['tanggal_selesai'] ?? ''); ?>"
                                   required>
                            <div class="invalid-feedback" id="tanggal_selesai-error"></div>
                        </div>

                        <!-- Status Aktif -->
                        <?php if ($tahunAjaran['is_active'] == 1) : ?>
                            <div class="mb-3">
                                <div class="alert alert-success" role="alert">
                                    <strong>🟢 Sedang Aktif</strong>
                                    <p class="mb-0 mt-2 small">Tahun ajaran aktif tidak bisa dinonaktifkan langsung. Aktifkan tahun ajaran lain untuk menggantinya.</p>
                                </div>
                            </div>
                        <?php else : ?>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" 
                                       type="checkbox"
                                       id="is_active" 
                                       name="is_active" 
                                       value="1"
                                       <?= ($tahunAjaran['is_active'] ?? 0) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_active">
                                    <strong>Jadikan Tahun Ajaran Aktif</strong>
                                    <small class="text-muted d-block">Hanya satu tahun ajaran yang bisa aktif. Mengaktifkan ini akan menonaktifkan yang lain.</small>
                                </label>
                            </div>
                        <?php endif; ?>

                        <!-- Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                💾 Simpan Perubahan
                            </button>
                            <a href="/tahun-ajaran" class="btn btn-outline-secondary">
                                ❌ Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
