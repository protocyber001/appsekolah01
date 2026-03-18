<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * View: pengumuman/create.php — Form Buat Pengumuman Baru
 * ═══════════════════════════════════════════════════════════════════════════
*/

require_once ROOT_PATH . '/app/Views/layouts/header.php';
$activePage = 'pengumuman';
?>

<div class="container mt-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h1 class="page-title">➕ Buat Pengumuman Baru</h1>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= url('/pengumuman') ?>" class="btn btn-secondary">
                ← Kembali
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="card">
        <div class="card-body">
            <form id="form-pengumuman" 
                  data-action="<?= url('/pengumuman/tambah') ?>"
                  data-method="POST"
                  enctype="multipart/form-data">
                
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

                <!-- Judul -->
                <div class="mb-3">
                    <label for="judul" class="form-label">Judul <span class="text-danger">*</span></label>
                    <input type="text" 
                           id="judul" 
                           name="judul" 
                           class="form-control" 
                           placeholder="Masukkan judul pengumuman"
                           maxlength="255"
                           required>
                    <small class="form-text text-muted" id="err-judul"></small>
                </div>

                <!-- Konten -->
                <div class="mb-3">
                    <label for="konten" class="form-label">Konten <span class="text-danger">*</span></label>
                    <textarea id="konten" 
                              name="konten" 
                              class="form-control" 
                              rows="6"
                              placeholder="Masukkan konten pengumuman..."
                              required></textarea>
                    <small class="form-text text-muted" id="err-konten"></small>
                </div>

                <div class="row">
                    <!-- Target -->
                    <div class="col-md-6 mb-3">
                        <label for="target" class="form-label">Target <span class="text-danger">*</span></label>
                        <select id="target" 
                                name="target" 
                                class="form-select" 
                                required>
                            <option value="">-- Pilih Target --</option>
                            <option value="semua">Semua</option>
                            <option value="siswa">Siswa</option>
                            <option value="guru">Guru</option>
                            <option value="ortu">Orang Tua</option>
                            <option value="kelas">Kelas Tertentu</option>
                        </select>
                        <small class="form-text text-muted" id="err-target"></small>
                    </div>

                    <!-- Kelas (muncul jika target=kelas) -->
                    <div class="col-md-6 mb-3" id="div-kelas" style="display: none;">
                        <label for="kelas_id" class="form-label">Kelas <span class="text-danger">*</span></label>
                        <select id="kelas_id" 
                                name="kelas_id" 
                                class="form-select">
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($kelas as $k) :
                                ?>
                                <option value="<?= $k['id'] ?>">
                                    <?= htmlspecialchars($k['nama_kelas']) ?>
                                </option>
                                <?php
                            endforeach; ?>
                        </select>
                        <small class="form-text text-muted" id="err-kelas_id"></small>
                    </div>
                </div>

                <div class="row">
                    <!-- Tanggal Publish -->
                    <div class="col-md-6 mb-3">
                        <label for="tanggal_publish" class="form-label">Tanggal Publish <span class="text-danger">*</span></label>
                        <input type="datetime-local" 
                               id="tanggal_publish" 
                               name="tanggal_publish" 
                               class="form-control"
                               value="<?= date('Y-m-d\TH:i') ?>"
                               required>
                        <small class="form-text text-muted" id="err-tanggal_publish"></small>
                    </div>

                    <!-- Tanggal Expired -->
                    <div class="col-md-6 mb-3">
                        <label for="tanggal_expired" class="form-label">Tanggal Expired (Opsional)</label>
                        <input type="datetime-local" 
                               id="tanggal_expired" 
                               name="tanggal_expired" 
                               class="form-control">
                        <small class="form-text text-muted">Biarkan kosong jika tidak ada batasan</small>
                        <small class="form-text text-muted" id="err-tanggal_expired" style="display: block;"></small>
                    </div>
                </div>

                <!-- Lampiran -->
                <div class="mb-3">
                    <label for="lampiran" class="form-label">Lampiran (Opsional)</label>
                    <input type="file" 
                           id="lampiran" 
                           name="lampiran" 
                           class="form-control"
                           accept=".jpg,.jpeg,.png,.pdf">
                    <small class="form-text text-muted">
                        Format: JPG, PNG, PDF | Ukuran maksimal: 5MB
                    </small>
                    <small class="form-text text-muted" id="err-lampiran" style="display: block;"></small>
                </div>

                <!-- Pin Checkbox -->
                <div class="mb-3">
                    <div class="form-check">
                        <input type="checkbox" 
                               id="is_pinned" 
                               name="is_pinned" 
                               class="form-check-input" 
                               value="1">
                        <label class="form-check-label" for="is_pinned">
                            📌 Jadikan pengumuman penting (tampil di atas)
                        </label>
                    </div>
                </div>

                <!-- Tombol -->
                <div class="mb-0">
                    <button type="submit" class="btn btn-primary" id="btn-submit">
                        💾 Simpan Pengumuman
                    </button>
                    <a href="<?= url('/pengumuman') ?>" class="btn btn-secondary">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
