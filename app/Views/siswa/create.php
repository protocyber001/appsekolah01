<?php

/**
 * View: Form Tambah Siswa
 * Data dari Controller: $kelas (array)
 */

?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Tambah Siswa Baru</h1>
        <p>Isi semua data yang diperlukan. Field bertanda <span class="required">*</span> wajib diisi.</p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/siswa') ?>" class="btn btn-outline">&larr; Kembali</a>
    </div>
</div>

<div class="form-card">
    <form id="form-siswa" 
          data-action="<?= url('/siswa/tambah') ?>"
          method="POST" 
          enctype="multipart/form-data"
          novalidate>

        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <!-- Tab Navigation -->
        <div class="form-tabs">
            <div class="tab-nav">
                <button type="button" class="tab-btn active" data-tab="akun">
                    📋 Informasi Akun Login
                </button>
                <button type="button" class="tab-btn" data-tab="data-siswa">
                    👤 Data Siswa
                </button>
                <button type="button" class="tab-btn" data-tab="orang-tua">
                    👨‍👩‍👧 Data Orang Tua
                </button>
                <button type="button" class="tab-btn" data-tab="foto">
                    📷 Foto Siswa
                </button>
                <button type="button" class="tab-btn" data-tab="tambahan">
                    ℹ️ Informasi Tambahan
                </button>
            </div>

            <!-- Tab 1: Informasi Akun Login -->
            <div class="tab-pane active" data-tab="akun">
                <fieldset>
                    <legend>Informasi Akun Login</legend>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nama_lengkap">Nama Lengkap <span class="required">*</span></label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" 
                                   class="form-control" maxlength="100" required>
                            <span class="form-error" id="error-nama_lengkap"></span>
                        </div>
                        <div class="form-group">
                            <label for="email">Email <span class="required">*</span></label>
                            <input type="email" id="email" name="email" 
                                   class="form-control" maxlength="100" required>
                            <span class="form-error" id="error-email"></span>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password" 
                                   class="form-control" minlength="8" required
                                   autocomplete="new-password">
                            <span class="form-error" id="error-password"></span>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Konfirmasi Password <span class="required">*</span></label>
                            <input type="password" id="password_confirmation" name="password_confirmation" 
                                   class="form-control" minlength="8" required
                                   autocomplete="new-password">
                            <span class="form-error" id="error-password_confirmation"></span>
                        </div>
                    </div>
                </fieldset>
            </div>

            <!-- Tab 2: Data Siswa -->
            <div class="tab-pane" data-tab="data-siswa">
                <fieldset>
                    <legend>Data Siswa</legend>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nisn">NISN <span class="required">*</span></label>
                            <input type="text" id="nisn" name="nisn" 
                                   class="form-control" maxlength="10" pattern="\d{10}" required
                                   placeholder="10 digit angka">
                            <span class="form-error" id="error-nisn"></span>
                        </div>
                        <div class="form-group">
                            <label for="nis">NIS <span class="required">*</span></label>
                            <input type="text" id="nis" name="nis" 
                                   class="form-control" maxlength="20" required>
                            <span class="form-error" id="error-nis"></span>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="jenis_kelamin">Jenis Kelamin <span class="required">*</span></label>
                            <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                                <option value="">— Pilih —</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                            <span class="form-error" id="error-jenis_kelamin"></span>
                        </div>
                        <div class="form-group">
                            <label for="kelas_id">Kelas <span class="required">*</span></label>
                            <select id="kelas_id" name="kelas_id" class="form-control" required>
                                <option value="">— Pilih Kelas —</option>
                                <?php foreach ($kelas as $k) :
                                    ?>
                                    <option value="<?= (int)$k['id'] ?>">
                                        <?= htmlspecialchars($k['nama_kelas'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                    <?php
                                endforeach; ?>
                            </select>
                            <span class="form-error" id="error-kelas_id"></span>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="tempat_lahir">Tempat Lahir</label>
                            <input type="text" id="tempat_lahir" name="tempat_lahir" 
                                   class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="tanggal_lahir">Tanggal Lahir <span class="required">*</span></label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" 
                                   class="form-control" required>
                            <span class="form-error" id="error-tanggal_lahir"></span>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="agama">Agama</label>
                            <select id="agama" name="agama" class="form-control">
                                <option value="">— Pilih —</option>
                                <option value="Islam">Islam</option>
                                <option value="Kristen">Kristen</option>
                                <option value="Katolik">Katolik</option>
                                <option value="Hindu">Hindu</option>
                                <option value="Buddha">Buddha</option>
                                <option value="Konghucu">Konghucu</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="no_hp">No HP Siswa</label>
                            <input type="text" id="no_hp" name="no_hp" 
                                   class="form-control" maxlength="20">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="alamat">Alamat Lengkap</label>
                        <textarea id="alamat" name="alamat" class="form-control" rows="3"></textarea>
                    </div>
                </fieldset>
            </div>

            <!-- Tab 3: Data Orang Tua -->
            <div class="tab-pane" data-tab="orang-tua">
                <fieldset>
                    <legend>Data Orang Tua</legend>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="nama_ayah">Nama Ayah</label>
                            <input type="text" id="nama_ayah" name="nama_ayah" 
                                   class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="nama_ibu">Nama Ibu</label>
                            <input type="text" id="nama_ibu" name="nama_ibu" 
                                   class="form-control" maxlength="100">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="pekerjaan_ayah">Pekerjaan Ayah</label>
                            <input type="text" id="pekerjaan_ayah" name="pekerjaan_ayah" 
                                   class="form-control" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="pekerjaan_ibu">Pekerjaan Ibu</label>
                            <input type="text" id="pekerjaan_ibu" name="pekerjaan_ibu" 
                                   class="form-control" maxlength="100">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="no_hp_ortu">No HP Orang Tua</label>
                            <input type="text" id="no_hp_ortu" name="no_hp_ortu" 
                                   class="form-control" maxlength="20">
                        </div>
                    </div>
                </fieldset>
            </div>

            <!-- Tab 4: Foto Siswa -->
            <div class="tab-pane" data-tab="foto">
                <fieldset>
                    <legend>Foto Siswa</legend>
                    <div class="form-group">
                        <label for="foto">Upload Foto</label>
                        <input type="file" id="foto" name="foto" 
                               class="form-control" accept="image/jpeg,image/png,image/webp">
                        <small class="form-hint">Format: JPG, PNG, WebP. Maksimal 2MB.</small>
                        <div id="foto-preview" class="foto-preview"></div>
                        <span class="form-error" id="error-foto"></span>
                    </div>
                </fieldset>
            </div>

            <!-- Tab 5: Informasi Tambahan -->
            <div class="tab-pane" data-tab="tambahan">
                <fieldset>
                    <legend>Informasi Tambahan</legend>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tanggal_masuk">Tanggal Masuk</label>
                            <input type="date" id="tanggal_masuk" name="tanggal_masuk" 
                                   class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="aktif" selected>Aktif</option>
                                <option value="alumni">Alumni</option>
                                <option value="pindah">Pindah</option>
                                <option value="keluar">Keluar</option>
                            </select>
                        </div>
                    </div>
                </fieldset>
            </div>
        </div>

        <!-- Buttons -->
        <div class="form-actions">
            <button type="submit" class="btn btn-primary" id="btn-submit">
                Simpan Data Siswa
            </button>
            <a href="<?= url('/siswa') ?>" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
