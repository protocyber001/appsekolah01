<?php
/**
 * View: Admin Edit Calon Siswa
 * Path: app/Views/ppdb/admin-edit-calon.php
 *
 * Form untuk edit data calon siswa
 */
?>

<div class="container-fluid mt-4">
    <?php include APP_PATH . '/Views/partials/ppdb_admin_nav.php'; ?>

    <!-- Breadcrumbs -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="/dashboard">Dashboard</a></li>
            <?php foreach ($breadcrumbs ?? [] as $i => $crumb): ?>
                <?php if ($crumb['url']): ?>
                    <li class="breadcrumb-item"><a href="<?= htmlspecialchars($crumb['url']); ?>"><?= htmlspecialchars($crumb['label']); ?></a></li>
                <?php else: ?>
                    <li class="breadcrumb-item active"><?= htmlspecialchars($crumb['label']); ?></li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ol>
    </nav>

    <!-- Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="page-title mb-0">
                <i class="fas fa-edit"></i> Edit Data Calon Siswa
            </h2>
            <p class="text-muted mt-2">ID: #<?= (int) $calon['id']; ?></p>
        </div>
    </div>

    <!-- Main Card -->
    <div class="card">
        <div class="card-header bg-light border-bottom">
            <h5 class="mb-0">
                <i class="fas fa-user"></i> 
                <?= htmlspecialchars($calon['nama_lengkap'] ?? 'N/A'); ?>
            </h5>
            <small class="text-muted d-block mt-1">
                Email: <?= htmlspecialchars($calon['email'] ?? 'N/A'); ?>
            </small>
        </div>

        <div class="card-body">
            <form id="editForm" method="POST" action="#" data-id="<?= (int) $calon['id']; ?>">
                <!-- Nama Lengkap -->
                <div class="mb-3">
                    <label for="nama_lengkap" class="form-label">
                        <strong>Nama Lengkap</strong>
                        <span class="text-danger">*</span>
                    </label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="nama_lengkap" 
                        name="nama_lengkap"
                        value="<?= htmlspecialchars($calon['nama_lengkap'] ?? ''); ?>"
                        required
                    >
                    <div class="invalid-feedback" id="error-nama_lengkap"></div>
                </div>

                <!-- Email (Read-only) -->
                <div class="mb-3">
                    <label for="email" class="form-label">
                        <strong>Email</strong>
                    </label>
                    <input 
                        type="email" 
                        class="form-control" 
                        id="email" 
                        value="<?= htmlspecialchars($calon['email'] ?? ''); ?>"
                        disabled
                    >
                    <small class="text-muted">Email tidak bisa diubah</small>
                </div>

                <!-- No HP -->
                <div class="mb-3">
                    <label for="no_hp" class="form-label">
                        <strong>No. HP</strong>
                    </label>
                    <input 
                        type="tel" 
                        class="form-control" 
                        id="no_hp" 
                        name="no_hp"
                        value="<?= htmlspecialchars($calon['no_hp'] ?? ''); ?>"
                    >
                    <div class="invalid-feedback" id="error-no_hp"></div>
                </div>

                <!-- Tempat Lahir -->
                <hr class="my-3">
                <h6 class="text-muted mb-3"><i class="fas fa-map-pin"></i> Tempat Lahir</h6>

                <!-- Data PHP untuk pre-fill JS lahir -->
                <div id="lahirData"
                     data-provinsi="<?= htmlspecialchars($calon['provinsi_lahir'] ?? '', ENT_QUOTES); ?>"
                     data-kota="<?= htmlspecialchars($calon['kota_lahir'] ?? '', ENT_QUOTES); ?>"
                     data-kecamatan="<?= htmlspecialchars($calon['kecamatan_lahir'] ?? '', ENT_QUOTES); ?>"
                     data-desa="<?= htmlspecialchars($calon['desa_lahir'] ?? '', ENT_QUOTES); ?>"
                     style="display:none"></div>

                <div class="mb-3">
                    <label for="provinsi_lahir" class="form-label">
                        <strong>Provinsi Lahir</strong>
                    </label>
                    <select class="form-select" id="provinsi_lahir" name="provinsi_lahir">
                        <option value="">-- Pilih Provinsi --</option>
                    </select>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="kota_lahir" class="form-label">
                            <strong>Kabupaten/Kota Lahir</strong>
                        </label>
                        <select class="form-select" id="kota_lahir" name="kota_lahir">
                            <option value="">-- Pilih Kabupaten/Kota --</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="kecamatan_lahir" class="form-label">
                            <strong>Kecamatan Lahir</strong>
                        </label>
                        <select class="form-select" id="kecamatan_lahir" name="kecamatan_lahir">
                            <option value="">-- Pilih Kecamatan --</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="desa_lahir" class="form-label">
                        <strong>Desa/Kelurahan Lahir</strong>
                    </label>
                    <select class="form-select" id="desa_lahir" name="desa_lahir">
                        <option value="">-- Pilih Desa/Kelurahan --</option>
                    </select>
                    <small class="text-muted">Saat disimpan, kolom <strong>Tempat Lahir</strong> akan diperbarui mengikuti nilai Desa/Kelurahan ini. Tersimpan saat ini: <strong><?= htmlspecialchars($calon['tempat_lahir'] ?? '-'); ?></strong></small>
                </div>

                <!-- Domisili -->
                <hr class="my-3">
                <h6 class="text-muted mb-3"><i class="fas fa-map-marker-alt"></i> Domisili</h6>

                <!-- Data PHP untuk pre-fill JS -->
                <div id="domisiliData"
                     data-provinsi="<?= htmlspecialchars($calon['provinsi_domisili'] ?? '', ENT_QUOTES); ?>"
                     data-kota="<?= htmlspecialchars($calon['kota_domisili'] ?? '', ENT_QUOTES); ?>"
                     data-kecamatan="<?= htmlspecialchars($calon['kecamatan_domisili'] ?? '', ENT_QUOTES); ?>"
                     data-desa="<?= htmlspecialchars($calon['desa_domisili'] ?? '', ENT_QUOTES); ?>"
                     style="display:none"></div>

                <div class="mb-3">
                    <label for="provinsi_domisili" class="form-label">
                        <strong>Provinsi Domisili</strong>
                    </label>
                    <select class="form-select" id="provinsi_domisili" name="provinsi_domisili">
                        <option value="">-- Pilih Provinsi --</option>
                    </select>
                    <div class="invalid-feedback" id="error-provinsi_domisili"></div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="kota_domisili" class="form-label">
                            <strong>Kabupaten/Kota Domisili</strong>
                        </label>
                        <select class="form-select" id="kota_domisili" name="kota_domisili">
                            <option value="">-- Pilih Kabupaten/Kota --</option>
                        </select>
                        <div class="invalid-feedback" id="error-kota_domisili"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="kecamatan_domisili" class="form-label">
                            <strong>Kecamatan Domisili</strong>
                        </label>
                        <select class="form-select" id="kecamatan_domisili" name="kecamatan_domisili">
                            <option value="">-- Pilih Kecamatan --</option>
                        </select>
                        <div class="invalid-feedback" id="error-kecamatan_domisili"></div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="desa_domisili" class="form-label">
                        <strong>Desa/Kelurahan Domisili</strong>
                    </label>
                    <select class="form-select" id="desa_domisili" name="desa_domisili">
                        <option value="">-- Pilih Desa/Kelurahan --</option>
                    </select>
                    <div class="invalid-feedback" id="error-desa_domisili"></div>
                    <div id="geocode-status" class="form-text mt-1" style="display:none"></div>
                </div>

                <!-- Hidden koordinat domisili (diisi otomatis saat desa dipilih / marker digeser) -->
                <input type="hidden" id="lat_domisili" name="lat_domisili"
                       value="<?= htmlspecialchars($calon['lat_domisili'] ?? '', ENT_QUOTES); ?>">
                <input type="hidden" id="lon_domisili" name="lon_domisili"
                       value="<?= htmlspecialchars($calon['lon_domisili'] ?? '', ENT_QUOTES); ?>">

                <!-- Peta Interaktif Domisili -->
                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
                <div class="mb-3 mt-2">
                    <label class="form-label"><strong>Lokasi Domisili di Peta</strong></label>
                    <div class="input-group mb-2">
                        <input type="text" id="domisili-map-search" class="form-control form-control-sm"
                               placeholder="Cari alamat / nama tempat…" autocomplete="off">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="domisili-map-search-btn">
                            <i class="fas fa-search"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-info" id="domisili-map-gps-btn" title="Gunakan lokasi GPS">
                            <i class="fas fa-crosshairs"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="domisili-map-route-btn" title="Tampilkan rute menuju sekolah">
                            <i class="fas fa-route"></i> Rute
                        </button>
                    </div>
                    <div id="domisili-map-dropdown" class="list-group"
                         style="display:none;position:absolute;z-index:9999;max-width:500px;"></div>
                    <div id="domisili-map" style="height:300px;border-radius:8px;border:1px solid #dee2e6;"></div>
                    <div class="mt-1 d-flex align-items-center gap-2 flex-wrap">
                        <span class="text-muted small">
                            <i class="fas fa-map-pin"></i>
                            Koordinat: <strong id="domisili-coords-display">
                                <?php if (!empty($calon['lat_domisili']) && !empty($calon['lon_domisili'])): ?>
                                    <?= htmlspecialchars($calon['lat_domisili']); ?>, <?= htmlspecialchars($calon['lon_domisili']); ?>
                                <?php else: ?>
                                    Belum diatur
                                <?php endif; ?>
                            </strong>
                        </span>
                        <div id="geocode-status" class="form-text" style="display:none"></div>
                    </div>
                    <div id="domisili-route-info"
                         style="display:none;margin-top:6px;padding:6px 10px;background:#eaf4fd;border:1px solid #b8d9f0;border-radius:6px;font-size:13px;">
                    </div>
                    <div class="form-text">Klik peta atau geser marker untuk mengubah koordinat.</div>
                </div>

                <!-- Alamat Domisili -->
                <div class="mb-3">
                    <label for="alamat" class="form-label">
                        <strong>Alamat</strong>
                    </label>
                    <textarea
                        class="form-control"
                        id="alamat"
                        name="alamat"
                        rows="3"
                        placeholder="Nama jalan, nomor rumah, dll."
                    ><?= htmlspecialchars($calon['alamat'] ?? ''); ?></textarea>
                    <div class="form-text text-muted"><i class="fas fa-info-circle me-1"></i>RT RW DUSUN &mdash; sesuai KTP</div>
                    <div class="invalid-feedback" id="error-alamat"></div>
                </div>

                <hr class="my-3">

                <!-- Status Pendaftaran -->
                <div class="mb-3">
                    <label for="status" class="form-label">
                        <strong>Status Pendaftaran</strong>
                        <span class="text-danger">*</span>
                    </label>
                    <select 
                        class="form-select" 
                        id="status" 
                        name="status"
                        required
                    >
                        <option value="">-- Pilih Status --</option>
                        <?php foreach ($statusOptions ?? [] as $key => $label): ?>
                            <option 
                                value="<?= htmlspecialchars($key); ?>"
                                <?= (string) $calon['status'] === $key ? 'selected' : ''; ?>
                            >
                                <?= htmlspecialchars($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback" id="error-status"></div>
                </div>

                <!-- Status Pembayaran -->
                <div class="mb-3">
                    <label for="status_pembayaran" class="form-label">
                        <strong>Status Pembayaran</strong>
                    </label>
                    <select 
                        class="form-select" 
                        id="status_pembayaran" 
                        name="status_pembayaran"
                    >
                        <option value="">-- Pilih Status --</option>
                        <option value="belum" <?= ($calon['status_pembayaran'] ?? '') === 'belum' ? 'selected' : ''; ?>>Belum Bayar</option>
                        <option value="lunas" <?= ($calon['status_pembayaran'] ?? '') === 'lunas' ? 'selected' : ''; ?>>Lunas</option>
                        <option value="gratis" <?= ($calon['status_pembayaran'] ?? '') === 'gratis' ? 'selected' : ''; ?>>Gratis</option>
                    </select>
                </div>

                <!-- Tahun Ajaran (Read-only) -->
                <div class="mb-3">
                    <label for="tahun_ajaran" class="form-label">
                        <strong>Tahun Ajaran</strong>
                    </label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="tahun_ajaran" 
                        value="<?= htmlspecialchars($calon['tahun'] ?? ''); ?> - <?= htmlspecialchars($calon['semester'] ?? ''); ?>"
                        disabled
                    >
                </div>

                <!-- Email Verified Status -->
                <div class="mb-3">
                    <label class="form-label">
                        <strong>Status Verifikasi Email</strong>
                    </label>
                    <div class="alert alert-info mb-0">
                        <?php if ($calon['email_verified_at']): ?>
                            <i class="fas fa-check-circle text-success"></i>
                            <strong>Terverifikasi</strong> pada <?= date('d/m/Y H:i', strtotime($calon['email_verified_at'])); ?>
                        <?php else: ?>
                            <i class="fas fa-clock text-warning"></i>
                            <strong>Belum Terverifikasi</strong>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Metadata -->
                <div class="row mt-4 pt-3 border-top">
                    <div class="col-md-6">
                        <small class="text-muted d-block">
                            <strong>Dibuat:</strong> <?= date('d/m/Y H:i', strtotime($calon['created_at'] ?? '')); ?>
                        </small>
                        <small class="text-muted d-block">
                            <strong>Diubah:</strong> <?= date('d/m/Y H:i', strtotime($calon['updated_at'] ?? '')); ?>
                        </small>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="mt-4 d-flex gap-2">
                    <button 
                        type="button" 
                        class="btn btn-primary" 
                        id="saveBtn"
                        data-id="<?= (int) $calon['id']; ?>"
                    >
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                    <a 
                        href="/admin/ppdb/calon-siswa" 
                        class="btn btn-secondary"
                    >
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Module: ppdb-admin-edit-calon.js loaded via footer.php (scripts key) -->
<script>
// Inline definition removed — loaded as module file after app.js
const _AdminEditCalonInlineOld = {

    init: function() {
        document.getElementById('saveBtn').addEventListener('click', (e) => {
            e.preventDefault();
            this.submitForm();
        });

        document.getElementById('editForm').addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && e.ctrlKey) this.submitForm();
        });

        this.initDomisiliSelectors();
    },

    /* -------- Domisili cascading selectors -------- */
    initDomisiliSelectors: async function() {
        const dd = document.getElementById('domisiliData');
        if (!dd) return;
        const curProvinsi   = dd.dataset.provinsi;
        const curKota       = dd.dataset.kota;
        const curKecamatan  = dd.dataset.kecamatan;
        const curDesa       = dd.dataset.desa;

        // Load province list and pre-select
        await this._loadProvinsi(curProvinsi, curKota, curKecamatan, curDesa);

        // Cascade: provinsi → kota
        document.getElementById('provinsi_domisili').addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('kota_domisili',      '-- Pilih Kabupaten/Kota --');
            this._clearSelect('kecamatan_domisili', '-- Pilih Kecamatan --');
            this._clearSelect('desa_domisili',      '-- Pilih Desa/Kelurahan --');
            if (code) await this._loadKabupaten(code);
        });

        // Cascade: kota → kecamatan
        document.getElementById('kota_domisili').addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('kecamatan_domisili', '-- Pilih Kecamatan --');
            this._clearSelect('desa_domisili',      '-- Pilih Desa/Kelurahan --');
            if (code) await this._loadKecamatan(code);
        });

        // Cascade: kecamatan → desa
        document.getElementById('kecamatan_domisili').addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('desa_domisili', '-- Pilih Desa/Kelurahan --');
            if (code) await this._loadDesa(code);
        });
    },

    _selectByName: function(select, name) {
        if (!name) return null;
        const lower = name.toLowerCase();
        const opt = [...select.options].find(o => o.value.toLowerCase() === lower);
        if (opt) { opt.selected = true; return opt; }
        return null;
    },

    _clearSelect: function(id, placeholder) {
        const sel = document.getElementById(id);
        if (sel) sel.innerHTML = `<option value="">${placeholder}</option>`;
    },

    _loadProvinsi: async function(preSelectName, curKota, curKecamatan, curDesa) {
        const sel = document.getElementById('provinsi_domisili');
        try {
            const res = await Api.get('/api/locations/provinsi');
            if (res.success && res.data) {
                let html = '<option value="">-- Pilih Provinsi --</option>';
                res.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                sel.innerHTML = html;
                const opt = this._selectByName(sel, preSelectName);
                if (opt && opt.dataset.code && curKota) {
                    await this._loadKabupaten(opt.dataset.code, curKota, curKecamatan, curDesa);
                }
            }
        } catch(e) { console.error('loadProvinsi:', e); }
    },

    _loadKabupaten: async function(provCode, preSelectName, curKecamatan, curDesa) {
        const sel = document.getElementById('kota_domisili');
        try {
            const res = await Api.get(`/api/locations/kabupaten/${provCode}`);
            if (res.success && res.data) {
                let html = '<option value="">-- Pilih Kabupaten/Kota --</option>';
                res.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                sel.innerHTML = html;
                const opt = this._selectByName(sel, preSelectName);
                if (opt && opt.dataset.code) {
                    await this._loadKecamatan(opt.dataset.code, curKecamatan, curDesa);
                }
            }
        } catch(e) { console.error('loadKabupaten:', e); }
    },

    _loadKecamatan: async function(regCode, preSelectName, curDesa) {
        const sel = document.getElementById('kecamatan_domisili');
        try {
            const res = await Api.get(`/api/locations/kecamatan/${regCode}`);
            if (res.success && res.data) {
                let html = '<option value="">-- Pilih Kecamatan --</option>';
                res.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                sel.innerHTML = html;
                const opt = this._selectByName(sel, preSelectName);
                if (opt && opt.dataset.code) {
                    await this._loadDesa(opt.dataset.code, curDesa);
                }
            }
        } catch(e) { console.error('loadKecamatan:', e); }
    },

    _loadDesa: async function(kecCode, preSelectName) {
        const sel = document.getElementById('desa_domisili');
        try {
            const res = await Api.get(`/api/locations/desa/${kecCode}`);
            if (res.success && res.data) {
                let html = '<option value="">-- Pilih Desa/Kelurahan --</option>';
                res.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                sel.innerHTML = html;
                this._selectByName(sel, preSelectName);
            }
        } catch(e) { console.error('loadDesa:', e); }
    },

    /* -------- Form submission -------- */
    submitForm: async function() {
        const form = document.getElementById('editForm');
        const formData = new FormData(form);

        document.querySelectorAll('.invalid-feedback').forEach(el => {
            el.style.display = 'none';
            el.textContent = '';
        });

        const saveBtn = document.getElementById('saveBtn');
        const originalHtml = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

        try {
            const dataObj = {
                nama_lengkap:       formData.get('nama_lengkap'),
                status:             formData.get('status'),
                status_pembayaran:  formData.get('status_pembayaran') || undefined,
                no_hp:              formData.get('no_hp') || undefined,
                provinsi_domisili:  formData.get('provinsi_domisili') || undefined,
                kota_domisili:      formData.get('kota_domisili') || undefined,
                kecamatan_domisili: formData.get('kecamatan_domisili') || undefined,
                desa_domisili:      formData.get('desa_domisili') || undefined,
            };

            Object.keys(dataObj).forEach(key => {
                if (dataObj[key] === undefined) delete dataObj[key];
            });

            const result = await Api.put(`/admin/ppdb/calon-siswa/${this.calonId}`, dataObj);

            if (result.success) {
                UI.toast('✓ Data calon siswa berhasil diperbarui', 'success');
                setTimeout(() => { window.location.href = `/admin/ppdb/calon-siswa/${this.calonId}`; }, 1500);
            } else {
                saveBtn.disabled = false;
                saveBtn.innerHTML = originalHtml;
                if (result.errors) {
                    Object.entries(result.errors).forEach(([fieldName, errorMsg]) => {
                        const errorEl = document.getElementById('error-' + fieldName);
                        if (errorEl) { errorEl.textContent = errorMsg; errorEl.style.display = 'block'; }
                    });
                    UI.toast(`❌ ${Object.values(result.errors)[0]}`, 'error');
                } else {
                    UI.toast(`❌ ${result.message || 'Terjadi kesalahan'}`, 'error');
                }
            }
        } catch (error) {
            console.error('Error:', error);
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalHtml;
            UI.toast('❌ Terjadi kesalahan saat menyimpan data', 'error');
        }
    }
};

// DOMContentLoaded handled by module file
</script>

<style>
.card-filter {
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
}

.page-title {
    color: #2c3e50;
    font-weight: 600;
    font-size: 28px;
}

.invalid-feedback {
    color: #dc3545;
    font-size: 12px;
    display: none;
    margin-top: 5px;
}

.form-control:invalid,
.form-control.is-invalid,
.form-select:invalid,
.form-select.is-invalid {
    border-color: #dc3545;
}
</style>

<!-- Leaflet JS — loaded after DOM so map can init -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    'use strict';

    var initLat  = <?= (isset($calon['lat_domisili']) && $calon['lat_domisili'] !== '' && $calon['lat_domisili'] !== null) ? (float) $calon['lat_domisili'] : 'null'; ?>;
    var initLng  = <?= (isset($calon['lon_domisili']) && $calon['lon_domisili'] !== '' && $calon['lon_domisili'] !== null) ? (float) $calon['lon_domisili'] : 'null'; ?>;
    var sekolahLat  = <?= (float) ($sekolahLat ?? 0); ?>;
    var sekolahLon  = <?= (float) ($sekolahLon ?? 0); ?>;
    var sekolahNama = <?= json_encode(htmlspecialchars($sekolahNama ?? 'Sekolah', ENT_QUOTES, 'UTF-8')); ?>;

    var latInput   = document.getElementById('lat_domisili');
    var lngInput   = document.getElementById('lon_domisili');
    var coordsEl   = document.getElementById('domisili-coords-display');
    var mapEl      = document.getElementById('domisili-map');

    if (!mapEl) return;

    var defaultLat  = initLat !== null ? initLat : -7.250445;
    var defaultLng  = initLng !== null ? initLng : 112.768845;
    var defaultZoom = initLat !== null ? 15 : 5;

    var map = L.map('domisili-map').setView([defaultLat, defaultLng], defaultZoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    // ── Marker Sekolah ───────────────────────────────────────────────────
    if (sekolahLat !== 0 && sekolahLon !== 0) {
        var sekolahIcon = L.divIcon({
            className: '',
            html: '<div style="width:26px;height:26px;background:#f39c12;border:3px solid #e67e22;border-radius:50% 50% 50% 0;transform:rotate(-45deg);box-shadow:0 2px 6px rgba(0,0,0,0.4);"><div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%) rotate(45deg);font-size:12px;line-height:1;">🏫</div></div>',
            iconSize: [26, 26],
            iconAnchor: [13, 26],
            popupAnchor: [0, -28]
        });
        L.marker([sekolahLat, sekolahLon], { icon: sekolahIcon, interactive: true, zIndexOffset: 1000 })
            .bindPopup('<div style="font-size:12px;min-width:160px;"><strong style="color:#e67e22;">🏫 Lokasi Sekolah</strong><br><strong>' + sekolahNama + '</strong><br><span style="color:#7f8c8d;font-size:10px;">lat: ' + sekolahLat + ', lon: ' + sekolahLon + '</span></div>')
            .bindTooltip('📍 ' + sekolahNama, { permanent: false, direction: 'top' })
            .addTo(map);
        L.circle([sekolahLat, sekolahLon], {
            radius: 10000,
            color: '#e67e22', weight: 2, opacity: 0.6,
            fill: true, fillColor: '#f39c12', fillOpacity: 0.06,
            dashArray: '6, 4', interactive: false
        }).bindTooltip('Radius 10 km dari Sekolah', { sticky: true }).addTo(map);
    }

    var marker = null;

    // ── Routing (OSRM) ───────────────────────────────────────────────────
    var routeLayer  = null;
    var routeInfoEl = document.getElementById('domisili-route-info');
    var routeBtn    = document.getElementById('domisili-map-route-btn');

    function clearRoute() {
        if (routeLayer) { map.removeLayer(routeLayer); routeLayer = null; }
        if (routeInfoEl) routeInfoEl.style.display = 'none';
    }

    function drawRoute(domLat, domLon) {
        if (!sekolahLat || !sekolahLon) return;
        if (routeBtn) {
            routeBtn.disabled = true;
            routeBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        }
        var url = 'https://router.project-osrm.org/route/v1/driving/'
                + domLon + ',' + domLat + ';'
                + sekolahLon + ',' + sekolahLat
                + '?overview=full&geometries=geojson';

        fetch(url)
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (routeBtn) {
                    routeBtn.disabled = false;
                    routeBtn.innerHTML = '<i class="fas fa-route"></i> Rute';
                }
                if (!data.routes || data.routes.length === 0) return;
                var route   = data.routes[0];
                var coords  = route.geometry.coordinates.map(function (c) { return [c[1], c[0]]; });
                var distKm  = (route.legs[0].distance / 1000).toFixed(1);
                var durMin  = Math.ceil(route.legs[0].duration / 60);

                clearRoute();
                routeLayer = L.polyline(coords, {
                    color: '#2980b9', weight: 4, opacity: 0.85
                }).addTo(map);
                map.fitBounds(routeLayer.getBounds(), { padding: [50, 50] });

                if (routeInfoEl) {
                    routeInfoEl.innerHTML = '<i class="fas fa-route text-primary me-1"></i>'
                        + '<strong>' + distKm + ' km</strong>'
                        + ' &nbsp;&middot;&nbsp; <i class="fas fa-clock text-muted me-1"></i>'
                        + '<span class="text-muted">~' + durMin + ' menit</span>'
                        + ' &nbsp;<span class="text-muted small">(perkiraan via jalan raya ke ' + sekolahNama + ')</span>';
                    routeInfoEl.style.display = '';
                }
            })
            .catch(function () {
                if (routeBtn) {
                    routeBtn.disabled = false;
                    routeBtn.innerHTML = '<i class="fas fa-route"></i> Rute';
                }
            });
    }

    if (routeBtn) {
        routeBtn.addEventListener('click', function () {
            if (!marker) { alert('Tentukan dulu lokasi domisili di peta.'); return; }
            var ll = marker.getLatLng();
            drawRoute(ll.lat, ll.lng);
        });
    }

    function updateCoords(lat, lng) {
        var rLat = parseFloat(lat.toFixed(7));
        var rLng = parseFloat(lng.toFixed(7));
        latInput.value = rLat;
        lngInput.value = rLng;
        if (coordsEl) coordsEl.textContent = rLat + ', ' + rLng;
    }

    // ── Reverse Geocode → Auto-fill Cascade Selects (Nominatim zoom=14) ────
    var geocodeStatusEl = document.getElementById('geocode-status');

    function _levenshtein(a, b) {
        var m = a.length, n = b.length, d = [], i, j;
        for (i = 0; i <= m; i++) { d[i] = [i]; }
        for (j = 0; j <= n; j++) { d[0][j] = j; }
        for (i = 1; i <= m; i++) {
            for (j = 1; j <= n; j++) {
                d[i][j] = a[i-1] === b[j-1]
                    ? d[i-1][j-1]
                    : 1 + Math.min(d[i-1][j], d[i][j-1], d[i-1][j-1]);
            }
        }
        return d[m][n];
    }

    function _selectBestOption(select, name) {
        if (!name) return null;
        var lower = name.toLowerCase().trim();
        var opts  = Array.prototype.slice.call(select.options).filter(function(o) { return o.value; });
        var stripPfx = function(s) { return s.replace(/^(kabupaten|kota|kecamatan|kec\.?|kelurahan|kel\.?|desa)\s+/i, '').trim(); };
        // 1 – exact lowercase match
        var opt = opts.find(function(o) { return o.value.toLowerCase() === lower; });
        if (opt) { opt.selected = true; return opt; }
        // 2 – strip common prefixes, exact
        var stripped = stripPfx(lower);
        opt = opts.find(function(o) { return stripPfx(o.value.toLowerCase()) === stripped; });
        if (opt) { opt.selected = true; return opt; }
        // 3 – substring match
        opt = opts.find(function(o) {
            var v = o.value.toLowerCase(), vs = stripPfx(v);
            return v.includes(lower) || lower.includes(vs) || vs.includes(stripped) || stripped.includes(vs);
        });
        if (opt) { opt.selected = true; return opt; }
        // 4 – fuzzy: Levenshtein distance ≤ max(1, floor(len*0.2)) — catches spelling variants like Hulusobo/Hulosobo
        var best = null, bestDist = Infinity;
        opts.forEach(function(o) {
            var vs = stripPfx(o.value.toLowerCase());
            var maxAllowed = Math.max(1, Math.floor(Math.max(stripped.length, vs.length) * 0.2));
            var dist = _levenshtein(stripped, vs);
            if (dist <= maxAllowed && dist < bestDist) { bestDist = dist; best = o; }
        });
        if (best) { best.selected = true; return best; }
        return null;
    }

    function reverseGeocodeToSelects(lat, lon) {
        if (geocodeStatusEl) {
            geocodeStatusEl.style.display = '';
            geocodeStatusEl.textContent = '⏳ Mendeteksi alamat dari koordinat...';
        }
        var url = 'https://nominatim.openstreetmap.org/reverse?lat=' + lat
                + '&lon=' + lon + '&format=json&addressdetails=1&zoom=14&accept-language=id';

        fetch(url, { headers: { 'Accept-Language': 'id,en' } })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var addr      = data.address || {};
                // state = provinsi (Nominatim selalu mengisi ini)
                var provinsi  = addr.state || '';
                // county/regency = kabupaten; town = fallback (mis. Purworejo tidak punya county/regency di OSM)
                var kabupaten = addr.county || addr.regency || addr.city || addr.town || '';
                // district = kecamatan rural; city_district = kecamatan urban
                var kecamatan = addr.district || addr.municipality || addr.city_district || addr.suburb || '';
                // suburb = desa/kelurahan; hamlet = dusun (terlalu granular → fallback terakhir)
                var desa      = addr.village || addr.suburb || addr.quarter || addr.neighbourhood || addr.hamlet || addr.residential || '';

                // Strip Indonesian geographic prefixes (same logic as PHP side)
                kecamatan = kecamatan.replace(/^(Kecamatan|Kec\.?)\s+/i, '').trim();
                desa      = desa.replace(/^(Kelurahan|Kel\.?|Desa)\s+/i, '').trim();

                if (geocodeStatusEl) {
                    geocodeStatusEl.textContent = '⏳ Memuat wilayah: ' + (provinsi || '?') + ' › ' + (kabupaten || '?') + ' › ' + (kecamatan || '?') + ' › ' + (desa || '?') + '...';
                }

                // Step 1: Province — deteksi dari koordinat via addr.state
                var provSel = document.getElementById('provinsi_domisili');
                var provOpt = _selectBestOption(provSel, provinsi);
                if (!provOpt || !provOpt.dataset.code) {
                    if (geocodeStatusEl) geocodeStatusEl.textContent = '⚠️ Provinsi "' + (provinsi || '?') + '" tidak ditemukan dalam daftar.';
                    return;
                }
                var provCode = provOpt.dataset.code;

                // Step 2: Kabupaten/Kota
                return Api.get('/api/locations/kabupaten/' + provCode)
                    .then(function(kotaRes) {
                        var kotaSel  = document.getElementById('kota_domisili');
                        var kotaCode = null;
                        if (kotaRes.success && kotaRes.data) {
                            var h = '<option value="">-- Pilih Kabupaten/Kota --</option>';
                            kotaRes.data.forEach(function(item) {
                                h += '<option value="' + item.name + '" data-code="' + item.code + '">' + item.name + '</option>';
                            });
                            kotaSel.innerHTML = h;
                            document.getElementById('kecamatan_domisili').innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                            document.getElementById('desa_domisili').innerHTML = '<option value="">-- Pilih Desa/Kelurahan --</option>';
                            var kotaOpt = _selectBestOption(kotaSel, kabupaten);
                            if (kotaOpt) kotaCode = kotaOpt.dataset.code;
                        }
                        if (!kotaCode) {
                            if (geocodeStatusEl) geocodeStatusEl.textContent = '⚠️ Kabupaten "' + kabupaten + '" tidak ditemukan dalam daftar.';
                            return;
                        }

                        // Step 3: Kecamatan
                        return Api.get('/api/locations/kecamatan/' + kotaCode)
                            .then(function(kecRes) {
                                var kecSel  = document.getElementById('kecamatan_domisili');
                                var kecCode = null;
                                if (kecRes.success && kecRes.data) {
                                    var h = '<option value="">-- Pilih Kecamatan --</option>';
                                    kecRes.data.forEach(function(item) {
                                        h += '<option value="' + item.name + '" data-code="' + item.code + '">' + item.name + '</option>';
                                    });
                                    kecSel.innerHTML = h;
                                    document.getElementById('desa_domisili').innerHTML = '<option value="">-- Pilih Desa/Kelurahan --</option>';
                                    var kecOpt = _selectBestOption(kecSel, kecamatan);
                                    if (kecOpt) kecCode = kecOpt.dataset.code;
                                }
                                if (!kecCode) {
                                    if (geocodeStatusEl) {
                                        if (!kecamatan) {
                                            geocodeStatusEl.textContent = 'ℹ️ Kecamatan tidak terdeteksi dari koordinat. Silakan pilih kecamatan secara manual.';
                                        } else {
                                            geocodeStatusEl.textContent = '⚠️ Kecamatan "' + kecamatan + '" tidak ditemukan dalam daftar.';
                                        }
                                    }
                                    return;
                                }

                                // Step 4: Desa/Kelurahan
                                return Api.get('/api/locations/desa/' + kecCode)
                                    .then(function(desaRes) {
                                        var desaSel = document.getElementById('desa_domisili');
                                        if (desaRes.success && desaRes.data) {
                                            var h = '<option value="">-- Pilih Desa/Kelurahan --</option>';
                                            desaRes.data.forEach(function(item) {
                                                h += '<option value="' + item.name + '" data-code="' + item.code + '">' + item.name + '</option>';
                                            });
                                            desaSel.innerHTML = h;
                                            _selectBestOption(desaSel, desa);
                                        }
                                        if (geocodeStatusEl) {
                                            var vProv = document.getElementById('provinsi_domisili').value;
                                            var vKota = document.getElementById('kota_domisili').value;
                                            var vKec  = document.getElementById('kecamatan_domisili').value;
                                            var vDesa = document.getElementById('desa_domisili').value;
                                            geocodeStatusEl.innerHTML = '✅ Terdeteksi dari peta: '
                                                + '<strong>' + (vProv || provinsi  || '?') + '</strong> › '
                                                + '<strong>' + (vKota || kabupaten || '?') + '</strong> › '
                                                + '<strong>' + (vKec  || kecamatan || '?') + '</strong> › '
                                                + '<strong>' + (vDesa || desa      || '?') + '</strong>';
                                        }
                                    });
                            });
                    });
            })
            .catch(function(err) {
                console.error('reverseGeocodeToSelects:', err);
                if (geocodeStatusEl) geocodeStatusEl.textContent = '⚠️ Gagal mendeteksi alamat dari koordinat.';
            });
    }

    function placeMarker(latlng, skipGeocode) {
        if (marker) {
            marker.setLatLng(latlng);
        } else {
            marker = L.marker(latlng, { draggable: true }).addTo(map);
            marker.on('dragend', function (e) {
                var ll = e.target.getLatLng();
                updateCoords(ll.lat, ll.lng);
                if (sekolahLat && sekolahLon) drawRoute(ll.lat, ll.lng);
            });
        }
        map.setView(latlng, Math.max(map.getZoom(), 15));
        updateCoords(latlng.lat, latlng.lng);
        if (sekolahLat && sekolahLon) drawRoute(latlng.lat, latlng.lng);
    }

    if (initLat !== null) {
        placeMarker(L.latLng(initLat, initLng), true); // skip on page load — cascade init handles pre-fill
    }

    map.on('click', function (e) { placeMarker(e.latlng); });

    // ── Search (Nominatim) ───────────────────────────────────────────────
    var searchInput    = document.getElementById('domisili-map-search');
    var searchBtn      = document.getElementById('domisili-map-search-btn');
    var searchDropdown = document.getElementById('domisili-map-dropdown');
    var searchTimer    = null;

    function geocodeSearch(query) {
        if (!query || query.length < 3) return;
        var url = 'https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=id&q='
                + encodeURIComponent(query);
        fetch(url, { headers: { 'Accept-Language': 'id,en' } })
            .then(function (r) { return r.json(); })
            .then(showDropdown)
            .catch(function () {});
    }

    function showDropdown(results) {
        searchDropdown.innerHTML = '';
        if (!results || results.length === 0) { searchDropdown.style.display = 'none'; return; }
        results.forEach(function (item) {
            var a = document.createElement('a');
            a.href = '#';
            a.className = 'list-group-item list-group-item-action py-1 px-2 small';
            a.textContent = item.display_name;
            a.addEventListener('click', function (e) {
                e.preventDefault();
                searchDropdown.style.display = 'none';
                searchInput.value = item.display_name.split(',')[0];
                placeMarker(L.latLng(parseFloat(item.lat), parseFloat(item.lon)));
            });
            searchDropdown.appendChild(a);
        });
        searchDropdown.style.display = 'block';
    }

    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { geocodeSearch(searchInput.value); }, 500);
    });
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); clearTimeout(searchTimer); geocodeSearch(searchInput.value); }
        if (e.key === 'Escape') { searchDropdown.style.display = 'none'; }
    });
    searchBtn.addEventListener('click', function () { clearTimeout(searchTimer); geocodeSearch(searchInput.value); });
    document.addEventListener('click', function (e) {
        if (!searchDropdown.contains(e.target) && e.target !== searchInput && e.target !== searchBtn) {
            searchDropdown.style.display = 'none';
        }
    });

    // ── GPS ──────────────────────────────────────────────────────────────
    var gpsBtn = document.getElementById('domisili-map-gps-btn');
    if (gpsBtn) {
        gpsBtn.addEventListener('click', function () {
            if (!navigator.geolocation) { alert('Geolokasi tidak didukung browser ini.'); return; }
            gpsBtn.disabled = true;
            gpsBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    gpsBtn.disabled = false;
                    gpsBtn.innerHTML = '<i class="fas fa-crosshairs"></i>';
                    placeMarker(L.latLng(pos.coords.latitude, pos.coords.longitude));
                },
                function () {
                    gpsBtn.disabled = false;
                    gpsBtn.innerHTML = '<i class="fas fa-crosshairs"></i>';
                    alert('Tidak dapat mengambil lokasi. Pastikan izin lokasi diberikan.');
                }
            );
        });
    }

    // Expose placeMarker so the module file can call it after Nominatim geocoding
        window._domisiliMapPlaceMarker = function (latlng, options) {
            var skipGeocode = !!(options && options.skipGeocode);
            placeMarker(latlng, skipGeocode);
        };
})();
</script>
