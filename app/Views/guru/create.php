<?php

/**
 * View: Formulir Tambah Guru Baru
 * Data dari Controller: $mapel (array)
 */

?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Tambah Guru Baru</h1>
        <p>Lengkapi formulir di bawah untuk menambahkan data guru</p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/guru') ?>" class="btn btn-outline">
            ← Kembali
        </a>
    </div>
</div>

<div class="form-container">
    <form id="form-guru" 
          data-action="<?= url('/guru/tambah') ?>" 
          method="POST" 
          enctype="multipart/form-data">
        
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

        <!-- Tab Navigation -->
        <div class="form-tabs">
            <div class="tab-nav">
                <button type="button" class="tab-btn active" data-tab="akun">
                    📋 Informasi Akun
                </button>
                <button type="button" class="tab-btn" data-tab="data-guru">
                    👤 Data Guru
                </button>
                <button type="button" class="tab-btn" data-tab="mapel">
                    📚 Mata Pelajaran
                </button>
                <button type="button" class="tab-btn" data-tab="foto">
                    📷 Foto Profil
                </button>
            </div>

            <!-- Tab Panes -->
            <!-- Tab 1: Informasi Akun -->
            <div class="tab-pane active" data-tab="akun">
                <div class="form-section">
                    <h3 class="form-section-title">Informasi Akun</h3>
                    
                    <div class="form-group">
                        <label for="nama_lengkap" class="form-label required">Nama Lengkap</label>
                        <input type="text" 
                               id="nama_lengkap" 
                               name="nama_lengkap" 
                               class="form-control" 
                               placeholder="Nama lengkap guru"
                               required>
                        <span id="error-nama_lengkap" class="form-error"></span>
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label required">Email</label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-control" 
                               placeholder="email@example.com"
                               required>
                        <span id="error-email" class="form-error"></span>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password" class="form-label required">Password</label>
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-control" 
                                   placeholder="Minimal 8 karakter"
                                   autocomplete="new-password"
                                   required>
                            <span id="error-password" class="form-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="password_confirmation" class="form-label required">Konfirmasi Password</label>
                            <input type="password" 
                                   id="password_confirmation" 
                                   name="password_confirmation" 
                                   class="form-control" 
                                   placeholder="Ketik ulang password"
                                   autocomplete="new-password"
                                   required>
                            <span id="error-password_confirmation" class="form-error"></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Data Guru -->
            <div class="tab-pane" data-tab="data-guru">
                <div class="form-section">
                    <h3 class="form-section-title">Data Guru</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nip" class="form-label required">NIP</label>
                            <input type="text" 
                                   id="nip" 
                                   name="nip" 
                                   class="form-control" 
                                   placeholder="Nomor Induk Pegawai"
                                   required>
                            <span id="error-nip" class="form-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="jenis_kelamin" class="form-label required">Jenis Kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                                <option value="">— Pilih —</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                            <span id="error-jenis_kelamin" class="form-error"></span>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="tempat_lahir" class="form-label">Tempat Lahir</label>
                            <input type="text" 
                                   id="tempat_lahir" 
                                   name="tempat_lahir" 
                                   class="form-control" 
                                   placeholder="Kota/Kabupaten">
                            <span id="error-tempat_lahir" class="form-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                            <input type="date" 
                                   id="tanggal_lahir" 
                                   name="tanggal_lahir" 
                                   class="form-control">
                            <span id="error-tanggal_lahir" class="form-error"></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="no_hp" class="form-label required">No HP</label>
                        <input type="text" 
                               id="no_hp" 
                               name="no_hp" 
                               class="form-control" 
                               placeholder="08xxxxxxxxxx">
                        <span id="error-no_hp" class="form-error"></span>
                    </div>

                    <div class="form-group">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea id="alamat" 
                                  name="alamat" 
                                  class="form-control" 
                                  rows="3" 
                                  placeholder="Alamat lengkap"></textarea>
                        <span id="error-alamat" class="form-error"></span>
                    </div>

                    <div class="form-group">
                        <label for="gelar_belakang" class="form-label">Gelar Belakang</label>
                        <input type="text" 
                               id="gelar_belakang" 
                               name="gelar_belakang" 
                               class="form-control" 
                               placeholder="Contoh: S.Pd., M.Pd., Ph.D.">
                        <span id="error-gelar_belakang" class="form-error"></span>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Mata Pelajaran yang Diampu -->
            <div class="tab-pane" data-tab="mapel">
                <div class="form-section">
                    <h3 class="form-section-title">Mata Pelajaran yang Diampu</h3>
                    
                    <div class="form-group">
                        <label class="form-label required">Pilih Mapel (minimal 1)</label>
                        <div class="checkbox-group">
                            <?php foreach ($mapel as $m) :
                                ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" 
                                           name="mapel_ids[]" 
                                           value="<?= (int)$m['id'] ?>">
                                    <span><?= htmlspecialchars($m['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                                </label>
                                <?php
                            endforeach; ?>
                        </div>
                        <span id="error-mapel_ids" class="form-error"></span>
                    </div>
                </div>
            </div>

            <!-- Tab 4: Foto Profil -->
            <div class="tab-pane" data-tab="foto">
                <div class="form-section">
                    <h3 class="form-section-title">Foto Profil</h3>
                    
                    <div class="form-group">
                        <label for="foto" class="form-label">Upload Foto</label>
                        <input type="file" 
                               id="foto" 
                               name="foto" 
                               class="form-control" 
                               accept="image/jpeg,image/png,image/webp">
                        <small class="form-hint">Format: JPG, PNG, WEBP. Maksimal 2 MB.</small>
                        <span id="error-foto" class="form-error"></span>
                        <div id="foto-preview" class="foto-preview"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Actions -->
        <div class="form-actions">
            <button type="button" class="btn btn-outline" onclick="window.location.href='<?= url('/guru') ?>'">
                Batal
            </button>
            <button type="submit" id="btn-submit" class="btn btn-primary">
                Simpan Data Guru
            </button>
        </div>
    </form>
</div>
