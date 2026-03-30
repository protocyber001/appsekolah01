<?php

/**
 * View: Form Edit Siswa
 * Data dari Controller: $siswa (array), $kelas (array)
 */

?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Edit Data Siswa</h1>
        <p>Mengubah data: <strong><?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></strong></p>
    </div>
    <div class="page-header-right">
        <a href="/siswa" class="btn btn-outline">&larr; Kembali</a>
    </div>
</div>

<div class="form-card">
    <form id="form-siswa" 
          method="POST" 
          action="<?= url('/siswa/' . (int)$siswa['id'] . '/edit') ?>"
          data-action="<?= url('/siswa/' . (int)$siswa['id'] . '/edit') ?>"
          data-id="<?= (int)$siswa['id'] ?>"
          enctype="multipart/form-data"
          novalidate>

        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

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
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" 
                               class="form-control" maxlength="100" required
                               value="<?= htmlspecialchars($siswa['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="form-error" id="error-nama_lengkap"></span>
                    </div>
                    <div class="form-group">
                        <label for="email">Email <span class="required">*</span></label>
                        <input type="email" id="email" name="email" 
                               class="form-control" maxlength="100" required
                               value="<?= htmlspecialchars($siswa['email'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="form-error" id="error-email"></span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password Baru</label>
                        <div class="password-input-group">
                            <input type="password" id="password" name="password" 
                                   class="form-control" minlength="8"
                                   placeholder="Kosongkan jika tidak ingin mengubah"
                                   autocomplete="new-password">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="suggest-password-btn" 
                                    title="Generate password acak yang mudah dibaca">
                                <i class="fas fa-magic"></i> Saran
                            </button>
                        </div>
                        <span class="form-error" id="error-password"></span>
                        <small class="form-hint">Minimal 8 karakter. Biarkan kosong jika tidak ingin mengubah.</small>
                    </div>
                    <div class="form-group">
                        <label for="password_confirmation">Konfirmasi Password Baru</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" 
                               class="form-control" minlength="8"
                               autocomplete="new-password">
                        <span class="form-error" id="error-password_confirmation"></span>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Data Siswa -->
            <div class="tab-pane" data-tab="data-siswa">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nisn">NISN <span class="required">*</span></label>
                        <input type="text" id="nisn" name="nisn" 
                               class="form-control" maxlength="10" pattern="\d{10}" required
                               value="<?= htmlspecialchars($siswa['nisn'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="form-error" id="error-nisn"></span>
                    </div>
                    <div class="form-group">
                        <label for="nis">NIS <span class="required">*</span></label>
                        <input type="text" id="nis" name="nis" 
                               class="form-control" maxlength="20" required
                               value="<?= htmlspecialchars($siswa['nis'], ENT_QUOTES, 'UTF-8') ?>">
                        <span class="form-error" id="error-nis"></span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="jenis_kelamin">Jenis Kelamin <span class="required">*</span></label>
                        <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                            <option value="">— Pilih —</option>
                            <option value="L" <?= $siswa['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                            <option value="P" <?= $siswa['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
                        </select>
                        <span class="form-error" id="error-jenis_kelamin"></span>
                    </div>
                    <div class="form-group">
                        <label for="kelas_id">Kelas <span class="required">*</span></label>
                        <select id="kelas_id" name="kelas_id" class="form-control" required>
                            <option value="">— Pilih Kelas —</option>
                            <?php foreach ($kelas as $k) :
                                ?>
                                <option value="<?= (int)$k['id'] ?>"
                                    <?= (($siswa['kelas_id'] ?? 0) == $k['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['nama_kelas'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                                <?php
                            endforeach; ?>
                        </select>
                        <span class="form-error" id="error-kelas_id"></span>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group" style="flex: 0 0 100%;">
                        <label for="provinsi_lahir">Provinsi Tempat Lahir</label>
                        <select id="provinsi_lahir" name="provinsi_lahir" class="form-control">
                            <option value="">— Pilih Provinsi —</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="kabupaten_lahir">Kabupaten/Kota</label>
                        <select id="kabupaten_lahir" name="kabupaten_lahir" class="form-control">
                            <option value="">— Pilih Kabupaten —</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="kecamatan_lahir">Kecamatan</label>
                        <select id="kecamatan_lahir" name="kecamatan_lahir" class="form-control">
                            <option value="">— Pilih Kecamatan —</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="desa_lahir">Desa/Kelurahan</label>
                        <select id="desa_lahir" name="desa_lahir" class="form-control">
                            <option value="">— Pilih Desa —</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="tanggal_lahir">Tanggal Lahir <span class="required">*</span></label>
                        <input type="date" id="tanggal_lahir" name="tanggal_lahir" 
                               class="form-control" required
                               value="<?= htmlspecialchars($siswa['tanggal_lahir'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <span class="form-error" id="error-tanggal_lahir"></span>
                    </div>
                </div>

                <!-- Hidden fields untuk store location codes -->
                <input type="hidden" id="provinsi_lahir_code" name="provinsi_lahir_code" value="<?= htmlspecialchars($siswa['provinsi_lahir_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" id="kabupaten_lahir_code" name="kabupaten_lahir_code" value="<?= htmlspecialchars($siswa['kabupaten_lahir_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" id="kecamatan_lahir_code" name="kecamatan_lahir_code" value="<?= htmlspecialchars($siswa['kecamatan_lahir_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" id="desa_lahir_code" name="desa_lahir_code" value="<?= htmlspecialchars($siswa['desa_lahir_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" id="tempat_lahir" name="tempat_lahir" value="<?= htmlspecialchars($siswa['tempat_lahir'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="agama">Agama</label>
                        <select id="agama" name="agama" class="form-control">
                            <option value="">— Pilih —</option>
                            <?php
                                $agamaList = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
                            foreach ($agamaList as $ag) :
                                ?>
                                <option value="<?= $ag ?>" <?= ($siswa['agama'] ?? '') === $ag ? 'selected' : '' ?>>
                                <?= $ag ?>
                                </option>
                                <?php
                            endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="no_hp">No HP Siswa</label>
                        <input type="text" id="no_hp" name="no_hp" 
                               class="form-control" maxlength="20"
                               value="<?= htmlspecialchars($siswa['no_hp'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <!-- Alamat Location Selector Block -->
                <div class="form-row">
                    <div class="form-group" style="flex: 0 0 100%;">
                        <label for="provinsi_alamat_siswa">Provinsi Alamat</label>
                        <select id="provinsi_alamat_siswa" name="provinsi_alamat_siswa" class="form-control">
                            <option value="">— Pilih Provinsi —</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="kabupaten_alamat_siswa">Kabupaten/Kota</label>
                        <select id="kabupaten_alamat_siswa" name="kabupaten_alamat_siswa" class="form-control">
                            <option value="">— Pilih Kabupaten —</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="kecamatan_alamat_siswa">Kecamatan</label>
                        <select id="kecamatan_alamat_siswa" name="kecamatan_alamat_siswa" class="form-control">
                            <option value="">— Pilih Kecamatan —</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="desa_alamat_siswa">Desa/Kelurahan</label>
                        <select id="desa_alamat_siswa" name="desa_alamat_siswa" class="form-control">
                            <option value="">— Pilih Desa —</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="alamat">Alamat Lengkap</label>
                    <textarea id="alamat" name="alamat" class="form-control" rows="3"><?= htmlspecialchars($siswa['alamat'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <!-- Hidden fields untuk store alamat location codes -->
                <input type="hidden" id="provinsi_alamat_code" name="provinsi_alamat_code" value="<?= htmlspecialchars($siswa['provinsi_alamat_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" id="kabupaten_alamat_code" name="kabupaten_alamat_code" value="<?= htmlspecialchars($siswa['kabupaten_alamat_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" id="kecamatan_alamat_code" name="kecamatan_alamat_code" value="<?= htmlspecialchars($siswa['kecamatan_alamat_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" id="desa_alamat_code" name="desa_alamat_code" value="<?= htmlspecialchars($siswa['desa_alamat_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <!-- Tab 3: Data Orang Tua -->
            <div class="tab-pane" data-tab="orang-tua">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama_ayah">Nama Ayah</label>
                        <input type="text" id="nama_ayah" name="nama_ayah" 
                               class="form-control" maxlength="100"
                               value="<?= htmlspecialchars($siswa['nama_ayah'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="nama_ibu">Nama Ibu</label>
                        <input type="text" id="nama_ibu" name="nama_ibu" 
                               class="form-control" maxlength="100"
                               value="<?= htmlspecialchars($siswa['nama_ibu'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="pekerjaan_ayah">Pekerjaan Ayah</label>
                        <input type="text" id="pekerjaan_ayah" name="pekerjaan_ayah" 
                               class="form-control" maxlength="100"
                               value="<?= htmlspecialchars($siswa['pekerjaan_ayah'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="pekerjaan_ibu">Pekerjaan Ibu</label>
                        <input type="text" id="pekerjaan_ibu" name="pekerjaan_ibu" 
                               class="form-control" maxlength="100"
                               value="<?= htmlspecialchars($siswa['pekerjaan_ibu'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="no_hp_ortu">No HP Orang Tua</label>
                        <input type="text" id="no_hp_ortu" name="no_hp_ortu" 
                               class="form-control" maxlength="20"
                               value="<?= htmlspecialchars($siswa['no_hp_ortu'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>
            </div>

            <!-- Tab 4: Foto Siswa -->
            <div class="tab-pane" data-tab="foto">
                <div class="form-group">
                    <div class="foto-current">
                        <img src="<?= !empty($siswa['foto']) ? url('/uploads/foto_siswa/' . htmlspecialchars($siswa['foto'], ENT_QUOTES, 'UTF-8')) : '#' ?>" 
                             alt="Foto siswa" class="foto-thumbnail" id="current-foto"
                             style="<?= empty($siswa['foto']) ? 'display:none;' : '' ?>"
                             onerror="if(this.nextElementSibling) this.nextElementSibling.style.display='block'; this.style.display='none';">
                        <div class="foto-placeholder" style="width: 150px; height: 150px; background-color: #f0f0f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-bottom: 10px; <?= !empty($siswa['foto']) ? 'display:none;' : '' ?>">
                            <span style="font-size: 48px; color: #999;">📷</span>
                        </div>
                        <small style="<?= empty($siswa['foto']) ? 'color: #999;' : '' ?>"><?= !empty($siswa['foto']) ? 'Foto saat ini' : 'Belum ada foto' ?></small>
                    </div>
                    <label for="foto">Upload Foto Baru</label>
                    <input type="file" id="foto" name="foto" 
                           class="form-control" accept="image/jpeg,image/png,image/webp">
                    <small class="form-hint">Format: JPG, PNG, WebP. Maksimal 2MB. Biarkan kosong jika tidak ingin mengubah.</small>
                    <div id="foto-preview" class="foto-preview"></div>
                    <span class="form-error" id="error-foto"></span>
                </div>
            </div>

            <!-- Tab 5: Informasi Tambahan -->
            <div class="tab-pane" data-tab="tambahan">
                <div class="form-row">
                    <div class="form-group">
                        <label for="tanggal_masuk">Tanggal Masuk</label>
                        <input type="date" id="tanggal_masuk" name="tanggal_masuk" 
                               class="form-control"
                               value="<?= htmlspecialchars($siswa['tanggal_masuk'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <?php
                                $statusList = ['aktif', 'alumni', 'pindah', 'keluar'];
                            foreach ($statusList as $st) :
                                ?>
                                <option value="<?= $st ?>" <?= ($siswa['status'] ?? '') === $st ? 'selected' : '' ?>>
                                <?= ucfirst($st) ?>
                                </option>
                                <?php
                            endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Buttons -->
        <div class="form-actions">
            <button type="submit" class="btn btn-primary" id="btn-submit">
                Simpan Perubahan
            </button>
            <a href="/siswa" class="btn btn-outline">Batal</a>
        </div>
    </form>
</div>
