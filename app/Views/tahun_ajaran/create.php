<?php require_once ROOT_PATH . '/app/Views/layouts/header.php'; ?>

<div class="container-fluid">
    <!-- Header -->
    <div class="page-header">
        <h1>➕ Tambah Tahun Ajaran</h1>
    </div>

    <!-- Form Card -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form id="form-tahun-ajaran" 
                          data-action="<?= url('/tahun-ajaran/tambah') ?>"
                          method="POST">
                        
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

                        <!-- Tahun -->
                        <div class="mb-3">
                            <label for="tahun" class="form-label">Tahun Ajaran <span class="text-danger">*</span></label>
                            <input type="text" 
                                   class="form-control w-100" 
                                   id="tahun" 
                                   name="tahun" 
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
                                <option value="1">1 (Ganjil)</option>
                                <option value="2">2 (Genap)</option>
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
                                   required>
                            <div class="invalid-feedback" id="tanggal_selesai-error"></div>
                        </div>

                        <!-- Buttons -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                💾 Simpan
                            </button>
                            <a href="<?= url('/tahun-ajaran') ?>" class="btn btn-outline-secondary">
                                ❌ Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
