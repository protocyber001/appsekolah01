<?php

/**
 * View: Formulir Edit Data Kelas
 * Data dari Controller: $kelas (array), $jumlah_siswa (int),
 *                       $tahun_ajaran_aktif (array|false)
 */

?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Edit Data Kelas</h1>
        <p>Perbarui informasi kelas <?= htmlspecialchars($kelas['nama_kelas'], ENT_QUOTES, 'UTF-8') ?></p>
        
        <!-- Badge: Tahun Ajaran Aktif -->
        <?php if ($tahun_ajaran_aktif) :
            ?>
            <div style="margin-top: 8px;">
                <span class="badge badge-info">
                    📅 Tahun Ajaran: <?= htmlspecialchars($tahun_ajaran_aktif['tahun'], ENT_QUOTES, 'UTF-8') ?>
                    (Semester <?= htmlspecialchars($tahun_ajaran_aktif['semester'], ENT_QUOTES, 'UTF-8') ?>)
                </span>
            </div>
            <?php
        else :
            ?>
            <div style="margin-top: 8px;">
                <span class="badge badge-warning">⚠️ Tidak Ada Tahun Ajaran Aktif</span>
            </div>
            <?php
        endif; ?>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/kelas') ?>" class="btn btn-outline">
            ← Kembali
        </a>
    </div>
</div>

<div class="form-container">
    <form id="form-kelas"
          data-action="<?= url('/kelas/' . $kelas['id'] . '/edit') ?>"
          method="POST">

        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

        <!-- Info jumlah siswa aktif (jika ada) -->
        <?php if ($jumlah_siswa > 0) :
            ?>
            <div class="alert alert-info">
                Kelas ini memiliki <strong><?= $jumlah_siswa ?></strong> siswa aktif.
            </div>
            <?php
        endif; ?>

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
                           value="<?= htmlspecialchars($kelas['nama_kelas'], ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="50"
                           required>
                    <span id="error-nama_kelas" class="form-error"></span>
                </div>

                <div class="form-group">
                    <label for="tingkat" class="form-label required">Tingkat</label>
                    <select id="tingkat" name="tingkat" class="form-control" required>
                        <option value="">— Pilih —</option>
                        <option value="10" <?= ($kelas['tingkat'] === '10') ? 'selected' : '' ?>>10 (X)</option>
                        <option value="11" <?= ($kelas['tingkat'] === '11') ? 'selected' : '' ?>>11 (XI)</option>
                        <option value="12" <?= ($kelas['tingkat'] === '12') ? 'selected' : '' ?>>12 (XII)</option>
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
                           value="<?= htmlspecialchars($kelas['jurusan'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="50">
                    <span id="error-jurusan" class="form-error"></span>
                </div>

                <div class="form-group">
                    <label for="kapasitas" class="form-label required">Kapasitas</label>
                    <input type="number"
                           id="kapasitas"
                           name="kapasitas"
                           class="form-control"
                           value="<?= (int)$kelas['kapasitas'] ?>"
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
                Perbarui Data Kelas
            </button>
        </div>
    </form>
</div>
