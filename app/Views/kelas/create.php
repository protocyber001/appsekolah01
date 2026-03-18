<?php

/**
 * View: Formulir Tambah Kelas Baru
 * Data dari Controller: $guru (array — daftar guru untuk wali kelas)
 */

?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Tambah Kelas Baru</h1>
        <p>Lengkapi formulir di bawah untuk menambahkan kelas</p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/kelas') ?>" class="btn btn-outline">
            ← Kembali
        </a>
    </div>
</div>

<div class="form-container">
    <form id="form-kelas"
          data-action="<?= url('/kelas/tambah') ?>"
          method="POST">

        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

        <!-- Section: Data Kelas -->
        <div class="form-section">
            <h3 class="form-section-title">Informasi Kelas</h3>

            <div class="form-row">
                <div class="form-group">
                    <label for="nama_kelas" class="form-label required">Nama Kelas</label>
                    <input type="text"
                           id="nama_kelas"
                           name="nama_kelas"
                           class="form-control"
                           placeholder="Contoh: X IPA 1"
                           maxlength="50"
                           required>
                    <span id="error-nama_kelas" class="form-error"></span>
                </div>

                <div class="form-group">
                    <label for="tingkat" class="form-label required">Tingkat</label>
                    <select id="tingkat" name="tingkat" class="form-control" required>
                        <option value="">— Pilih —</option>
                        <option value="10">10 (X)</option>
                        <option value="11">11 (XI)</option>
                        <option value="12">12 (XII)</option>
                    </select>
                    <span id="error-tingkat" class="form-error"></span>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="jurusan" class="form-label">Jurusan</label>
                    <input type="text"
                           id="jurusan"
                           name="jurusan"
                           class="form-control"
                           placeholder="IPA / IPS / Bahasa (opsional)"
                           maxlength="50">
                    <span id="error-jurusan" class="form-error"></span>
                </div>

                <div class="form-group">
                    <label for="kapasitas" class="form-label required">Kapasitas</label>
                    <input type="number"
                           id="kapasitas"
                           name="kapasitas"
                           class="form-control"
                           value="30"
                           min="1"
                           max="60"
                           required>
                    <small class="form-hint">Jumlah maksimal siswa (1–60)</small>
                    <span id="error-kapasitas" class="form-error"></span>
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="form-actions">
            <button type="button" class="btn btn-outline" onclick="window.location.href='<?= url('/kelas') ?>'">
                Batal
            </button>
            <button type="submit" id="btn-submit" class="btn btn-primary">
                Simpan Data Kelas
            </button>
        </div>
    </form>
</div>
