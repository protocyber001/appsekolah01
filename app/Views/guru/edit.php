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
        <p>Perbarui informasi guru <?= htmlspecialchars($guru['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?></p>
    </div>
    <div class="page-header-right">
        <a href="/guru" class="btn btn-outline">
            ← Kembali
        </a>
    </div>
</div>

<div class="form-container">
    <form id="form-guru" 
          data-action="<?= url('/guru/' . $guru['id'] . '/edit'); ?>" 
          method="POST" 
          enctype="multipart/form-data">
        
        <!-- CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? ''; ?>">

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
                               value="<?= htmlspecialchars($guru['nama_lengkap'], ENT_QUOTES, 'UTF-8'); ?>"
                               required>
                        <span id="error-nama_lengkap" class="form-error"></span>
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label required">Email</label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               class="form-control" 
                               value="<?= htmlspecialchars($guru['email'], ENT_QUOTES, 'UTF-8'); ?>"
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
                                   value="<?= htmlspecialchars($guru['nip'], ENT_QUOTES, 'UTF-8'); ?>"
                                   required>
                            <span id="error-nip" class="form-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="jenis_kelamin" class="form-label required">Jenis Kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                                <option value="">— Pilih —</option>
                                <option value="L" <?= $guru['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="P" <?= $guru['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                            <span id="error-jenis_kelamin" class="form-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="no_hp" class="form-label required">No HP</label>
                            <input type="text" 
                                   id="no_hp" 
                                   name="no_hp" 
                                   class="form-control" 
                                   value="<?= htmlspecialchars($guru['no_hp'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                            <span id="error-no_hp" class="form-error"></span>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="gelar_belakang" class="form-label">Gelar Belakang</label>
                            <input type="text" 
                                   id="gelar_belakang" 
                                   name="gelar_belakang" 
                                   class="form-control" 
                                   value="<?= htmlspecialchars($guru['gelar_belakang'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                   placeholder="Contoh: S.Pd., M.Pd., Ph.D.">
                            <span id="error-gelar_belakang" class="form-error"></span>
                        </div>
                    </div>

                    <!-- Tempat Lahir & Tanggal Lahir: Location & Birth Date Block -->
                    <div class="form-section">
                        <h3 class="form-section-title">Tempat Lahir & Tanggal Lahir</h3>
                        
                        <!-- Row 1: Provinsi (Full Width) -->
                        <div class="form-row">
                            <div class="form-group">
                                <label for="provinsi" class="form-label">
                                    Provinsi Tempat Lahir
                                    <span id="spinner-provinsi" class="location-spinner" style="display: none;">
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                    </span>
                                </label>
                                <select id="provinsi" 
                                        name="provinsi" 
                                        class="form-control location-selector" 
                                        data-level="provinsi">
                                    <option value="">— Pilih Provinsi —</option>
                                </select>
                                <span id="error-provinsi" class="form-error"></span>
                            </div>
                        </div>

                        <!-- Row 2: Kabupaten, Kecamatan, Desa -->
                        <div class="form-row">
                            <div class="form-group">
                                <label for="kabupaten" class="form-label">
                                    Kabupaten/Kota
                                    <span id="spinner-kabupaten" class="location-spinner" style="display: none;">
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                    </span>
                                </label>
                                <select id="kabupaten" 
                                        name="kabupaten" 
                                        class="form-control location-selector" 
                                        data-level="kabupaten"
                                        disabled>
                                    <option value="">— Pilih Kabupaten —</option>
                                </select>
                                <span id="error-kabupaten" class="form-error"></span>
                            </div>

                            <div class="form-group">
                                <label for="kecamatan" class="form-label">
                                    Kecamatan
                                    <span id="spinner-kecamatan" class="location-spinner" style="display: none;">
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                    </span>
                                </label>
                                <select id="kecamatan" 
                                        name="kecamatan" 
                                        class="form-control location-selector" 
                                        data-level="kecamatan"
                                        disabled>
                                    <option value="">— Pilih Kecamatan —</option>
                                </select>
                                <span id="error-kecamatan" class="form-error"></span>
                            </div>

                            <div class="form-group">
                                <label for="desa" class="form-label">
                                    Desa/Kelurahan
                                    <span id="spinner-desa" class="location-spinner" style="display: none;">
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                    </span>
                                </label>
                                <select id="desa" 
                                        name="desa" 
                                        class="form-control location-selector" 
                                        data-level="desa"
                                        disabled>
                                    <option value="">— Pilih Desa —</option>
                                </select>
                                <span id="error-desa" class="form-error"></span>
                            </div>
                        </div>

                        <!-- Row 3: Tanggal Lahir -->
                        <div class="form-row">
                            <div class="form-group">
                                <label for="tanggal_lahir" class="form-label">Tanggal Lahir</label>
                                <input type="date" 
                                       id="tanggal_lahir" 
                                       name="tanggal_lahir" 
                                       class="form-control"
                                       value="<?= htmlspecialchars($guru['tanggal_lahir'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <span id="error-tanggal_lahir" class="form-error"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden fields untuk store tempat_lahir levels -->
                    <input type="hidden" 
                           id="provinsi_lahir_code" 
                           name="provinsi_lahir_code" 
                           value="<?= htmlspecialchars($guru['provinsi_lahir_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" 
                           id="kabupaten_lahir_code" 
                           name="kabupaten_lahir_code" 
                           value="<?= htmlspecialchars($guru['kabupaten_lahir_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" 
                           id="kecamatan_lahir_code" 
                           name="kecamatan_lahir_code" 
                           value="<?= htmlspecialchars($guru['kecamatan_lahir_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" 
                           id="desa_lahir_code" 
                           name="desa_lahir_code" 
                           value="<?= htmlspecialchars($guru['desa_lahir_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    
                    <!-- Legacy field for backward compatibility -->
                    <input type="hidden" 
                           id="tempat_lahir" 
                           name="tempat_lahir" 
                           value="<?= htmlspecialchars($guru['tempat_lahir'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

                    <!-- Alamat: Location Selector Block -->
                    <div class="form-section">
                        <h3 class="form-section-title">Alamat Domisili</h3>
                        
                        <!-- Row 1: Provinsi (Full Width) -->
                        <div class="form-row">
                            <div class="form-group">
                                <label for="provinsi_alamat" class="form-label">
                                    Provinsi
                                    <span id="spinner-provinsi-alamat" class="location-spinner" style="display: none;">
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                    </span>
                                </label>
                                <select id="provinsi_alamat" 
                                        name="provinsi_alamat" 
                                        class="form-control location-selector" 
                                        data-level="provinsi_alamat">
                                    <option value="">— Pilih Provinsi —</option>
                                </select>
                                <span id="error-provinsi_alamat" class="form-error"></span>
                            </div>
                        </div>

                        <!-- Row 2: Kabupaten, Kecamatan, Desa -->
                        <div class="form-row">
                            <div class="form-group">
                                <label for="kabupaten_alamat" class="form-label">
                                    Kabupaten/Kota
                                    <span id="spinner-kabupaten-alamat" class="location-spinner" style="display: none;">
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                    </span>
                                </label>
                                <select id="kabupaten_alamat" 
                                        name="kabupaten_alamat" 
                                        class="form-control location-selector" 
                                        data-level="kabupaten_alamat"
                                        disabled>
                                    <option value="">— Pilih Kabupaten —</option>
                                </select>
                                <span id="error-kabupaten_alamat" class="form-error"></span>
                            </div>

                            <div class="form-group">
                                <label for="kecamatan_alamat" class="form-label">
                                    Kecamatan
                                    <span id="spinner-kecamatan-alamat" class="location-spinner" style="display: none;">
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                    </span>
                                </label>
                                <select id="kecamatan_alamat" 
                                        name="kecamatan_alamat" 
                                        class="form-control location-selector" 
                                        data-level="kecamatan_alamat"
                                        disabled>
                                    <option value="">— Pilih Kecamatan —</option>
                                </select>
                                <span id="error-kecamatan_alamat" class="form-error"></span>
                            </div>

                            <div class="form-group">
                                <label for="desa_alamat" class="form-label">
                                    Desa/Kelurahan
                                    <span id="spinner-desa-alamat" class="location-spinner" style="display: none;">
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                        <span class="spinner-dot"></span>
                                    </span>
                                </label>
                                <select id="desa_alamat" 
                                        name="desa_alamat" 
                                        class="form-control location-selector" 
                                        data-level="desa_alamat"
                                        disabled>
                                    <option value="">— Pilih Desa —</option>
                                </select>
                                <span id="error-desa_alamat" class="form-error"></span>
                            </div>
                        </div>

                        <!-- Row 3: Alamat Textarea -->
                        <div class="form-row">
                            <div class="form-group">
                                <label for="alamat" class="form-label">Alamat</label>
                                <textarea id="alamat" 
                                          name="alamat" 
                                          class="form-control" 
                                          rows="3"><?= htmlspecialchars($guru['alamat'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                                <span id="error-alamat" class="form-error"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden fields untuk store alamat levels -->
                    <input type="hidden" 
                           id="provinsi_alamat_code" 
                           name="provinsi_alamat_code" 
                           value="<?= htmlspecialchars($guru['provinsi_alamat_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" 
                           id="kabupaten_alamat_code" 
                           name="kabupaten_alamat_code" 
                           value="<?= htmlspecialchars($guru['kabupaten_alamat_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" 
                           id="kecamatan_alamat_code" 
                           name="kecamatan_alamat_code" 
                           value="<?= htmlspecialchars($guru['kecamatan_alamat_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" 
                           id="desa_alamat_code" 
                           name="desa_alamat_code" 
                           value="<?= htmlspecialchars($guru['desa_alamat_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    
                    <!-- Legacy field for backward compatibility -->
                    <input type="hidden" 
                           id="alamat_location_code" 
                           name="alamat_location_code" 
                           value="<?= htmlspecialchars($guru['alamat_location_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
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
                                           value="<?= (int) $m['id']; ?>"
                                           <?= in_array($m['id'], $mapelDiampuIds) ? 'checked' : ''; ?>>
                                    <span><?= htmlspecialchars($m['nama'], ENT_QUOTES, 'UTF-8'); ?></span>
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
                            <img src="<?= htmlspecialchars(fotoUrl((string) $guru['foto'], 'guru'), ENT_QUOTES, 'UTF-8'); ?>" 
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
            <button type="button" class="btn btn-outline" onclick="window.location.href='/guru'">>
                Batal
            </button>
            <button type="submit" id="btn-submit" class="btn btn-primary">
                Perbarui Data Guru
            </button>
        </div>
    </form>
</div>

<style>
    /* Location Section Styling */
    .form-section {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 24px;
    }

    .form-section-title {
        margin-top: 0;
        margin-bottom: 16px;
        font-size: 16px;
        font-weight: 600;
        color: #333;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #007bff;
        padding-bottom: 12px;
    }

    /* Location Spinner Animation */
    .location-spinner {
        display: inline-block;
        margin-left: 8px;
        vertical-align: middle;
    }

    .spinner-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: linear-gradient(135deg, #007bff, #0056b3);
        margin: 0 3px;
        animation: spinner-bounce 1.4s infinite ease-in-out both;
    }

    .spinner-dot:nth-child(1) {
        animation-delay: -0.32s;
    }

    .spinner-dot:nth-child(2) {
        animation-delay: -0.16s;
    }

    @keyframes spinner-bounce {
        0%, 80%, 100% {
            transform: scale(0);
            opacity: 0.5;
        }
        40% {
            transform: scale(1);
            opacity: 1;
        }
    }
</style>
