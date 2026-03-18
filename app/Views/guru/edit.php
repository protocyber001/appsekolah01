<?php

/**
 * View: Formulir Edit Data Guru
 * Data dari Controller: $guru (array), $mapel (array)
*/

// ID mapel yang sudah diampu (untuk centang checkbox)
$mapelDiampuIds = array_column($guru['mapel'] ?? [], 'id');
?>

<div class="page-header">
    <div class="page-header-left">
        <h1>Edit Data Guru</h1>
        <p>Perbarui informasi guru <?= htmlspecialchars($guru['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></p>
    </div>
    <div class="page-header-right">
        <a href="<?= url('/guru') ?>" class="btn btn-outline">
            ← Kembali
        </a>
    </div>
</div>

<div class="form-container">
    <form id="form-guru" 
          data-action="<?= url('/guru/' . $guru['id'] . '/edit') ?>" 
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
                               value="<?= htmlspecialchars($guru['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                               required>
                        <span id="error-nama_lengkap" class="form-error"></span>
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label required">Email</label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-control" 
                               value="<?= htmlspecialchars($guru['email'], ENT_QUOTES, 'UTF-8') ?>"
                               required>
                        <span id="error-email" class="form-error"></span>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password" class="form-label">Password Baru</label>
                            <div class="password-input-group">
                                <input type="password" 
                                       id="password" 
                                       name="password" 
                                       class="form-control" 
                                       placeholder="Kosongkan jika tidak diubah"
                                       autocomplete="new-password">
                                <button type="button" class="btn btn-sm btn-secondary" id="suggest-password-btn" title="Generate password terkuat">
                                    <i class="fas fa-magic"></i> Saran Password
                                </button>
                            </div>
                            <span id="error-password" class="form-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="password_confirmation" class="form-label">Konfirmasi Password Baru</label>
                            <input type="password" 
                                   id="password_confirmation" 
                                   name="password_confirmation" 
                                   class="form-control" 
                                   placeholder="Ketik ulang password baru"
                                   autocomplete="new-password">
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
                                   value="<?= htmlspecialchars($guru['nip'], ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                            <span id="error-nip" class="form-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="jenis_kelamin" class="form-label required">Jenis Kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                                <option value="">— Pilih —</option>
                                <option value="L" <?= $guru['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="P" <?= $guru['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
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
                                   value="<?= htmlspecialchars($guru['tempat_lahir'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <span id="error-tempat_lahir" class="form-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                            <input type="date" 
                                   id="tanggal_lahir" 
                                   name="tanggal_lahir" 
                                   class="form-control"
                                   value="<?= htmlspecialchars($guru['tanggal_lahir'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <span id="error-tanggal_lahir" class="form-error"></span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="no_hp" class="form-label required">No HP</label>
                        <input type="text" 
                               id="no_hp" 
                               name="no_hp" 
                               class="form-control" 
                               value="<?= htmlspecialchars($guru['no_hp'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <span id="error-no_hp" class="form-error"></span>
                    </div>

                    <div class="form-group">
                        <label for="alamat" class="form-label">Alamat</label>
                        <textarea id="alamat" 
                                  name="alamat" 
                                  class="form-control" 
                                  rows="3"><?= htmlspecialchars($guru['alamat'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <span id="error-alamat" class="form-error"></span>
                    </div>

                    <div class="form-group">
                        <label for="gelar_belakang" class="form-label">Gelar Belakang</label>
                        <input type="text" 
                               id="gelar_belakang" 
                               name="gelar_belakang" 
                               class="form-control" 
                               value="<?= htmlspecialchars($guru['gelar_belakang'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                                           value="<?= (int)$m['id'] ?>"
                                           <?= in_array($m['id'], $mapelDiampuIds) ? 'checked' : '' ?>>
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
                    
                    <?php if (!empty($guru['foto'])) :
                        ?>
                        <div class="current-foto">
                            <label class="form-label">Foto Saat Ini:</label><br>
                            <img src="<?= url('/uploads/foto_guru/' . $guru['foto']) ?>" 
                                 alt="Foto Guru" 
                                 class="foto-preview-img">
                        </div>
                        <?php
                    endif; ?>
                    
                    <div class="form-group">
                        <label for="foto" class="form-label">Upload Foto Baru</label>
                        <input type="file" 
                               id="foto" 
                               name="foto" 
                               class="form-control" 
                               accept="image/jpeg,image/png,image/webp">
                        <small class="form-hint">Format: JPG, PNG, WEBP. Maksimal 2 MB. Kosongkan jika tidak diubah.</small>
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
                Perbarui Data Guru
            </button>
        </div>
    </form>
</div>
