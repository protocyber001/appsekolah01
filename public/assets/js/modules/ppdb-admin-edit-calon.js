/**
 * Module: Admin Edit Calon Siswa
 * Path: public/assets/js/modules/ppdb-admin-edit-calon.js
 *
 * Loaded via $scripts so it runs AFTER app.js/api.js — App.BASE_URL is ready.
 */

const AdminEditCalonModule = {

    init() {
        const saveBtn = document.getElementById('saveBtn');
        if (!saveBtn) return;

        this.calonId = parseInt(saveBtn.dataset.id, 10);

        saveBtn.addEventListener('click', (e) => {
            e.preventDefault();
            this.submitForm();
        });

        document.getElementById('editForm')?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && e.ctrlKey) this.submitForm();
        });

        this.initDomisiliSelectors();
    },

    /* -------- Domisili cascading selectors -------- */

    initDomisiliSelectors: async function () {
        const dd = document.getElementById('domisiliData');
        if (!dd) return;

        const curProvinsi  = dd.dataset.provinsi;
        const curKota      = dd.dataset.kota;
        const curKecamatan = dd.dataset.kecamatan;
        const curDesa      = dd.dataset.desa;

        await this._loadProvinsi(curProvinsi, curKota, curKecamatan, curDesa);

        document.getElementById('provinsi_domisili')?.addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('kota_domisili',      '-- Pilih Kabupaten/Kota --');
            this._clearSelect('kecamatan_domisili', '-- Pilih Kecamatan --');
            this._clearSelect('desa_domisili',      '-- Pilih Desa/Kelurahan --');
            this._clearCoords();
            if (code) await this._loadKabupaten(code);
        });

        document.getElementById('kota_domisili')?.addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('kecamatan_domisili', '-- Pilih Kecamatan --');
            this._clearSelect('desa_domisili',      '-- Pilih Desa/Kelurahan --');
            this._clearCoords();
            if (code) await this._loadKecamatan(code);
        });

        document.getElementById('kecamatan_domisili')?.addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('desa_domisili', '-- Pilih Desa/Kelurahan --');
            this._clearCoords();
            if (code) await this._loadDesa(code);
        });

        document.getElementById('desa_domisili')?.addEventListener('change', () => {
            this._geocodeDesa();
        });
    },

    _selectByName(select, name) {
        if (!name) return null;
        const lower = name.toLowerCase();
        const opt = [...select.options].find(o => o.value.toLowerCase() === lower);
        if (opt) { opt.selected = true; return opt; }
        return null;
    },

    _clearSelect(id, placeholder) {
        const sel = document.getElementById(id);
        if (sel) sel.innerHTML = `<option value="">${placeholder}</option>`;
    },

    async _loadProvinsi(preSelectName, curKota, curKecamatan, curDesa) {
        const sel = document.getElementById('provinsi_domisili');
        if (!sel) return;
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
        } catch (e) { console.error('loadProvinsi:', e); }
    },

    async _loadKabupaten(provCode, preSelectName, curKecamatan, curDesa) {
        const sel = document.getElementById('kota_domisili');
        if (!sel) return;
        try {
            const res = await Api.get(`/api/locations/kabupaten/${provCode}`);
            if (res.success && res.data) {
                let html = '<option value="">-- Pilih Kabupaten/Kota --</option>';
                res.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                sel.innerHTML = html;
                const opt = this._selectByName(sel, preSelectName);
                if (opt && opt.dataset.code && curKecamatan) {
                    await this._loadKecamatan(opt.dataset.code, curKecamatan, curDesa);
                }
            }
        } catch (e) { console.error('loadKabupaten:', e); }
    },

    async _loadKecamatan(regCode, preSelectName, curDesa) {
        const sel = document.getElementById('kecamatan_domisili');
        if (!sel) return;
        try {
            const res = await Api.get(`/api/locations/kecamatan/${regCode}`);
            if (res.success && res.data) {
                let html = '<option value="">-- Pilih Kecamatan --</option>';
                res.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                sel.innerHTML = html;
                const opt = this._selectByName(sel, preSelectName);
                if (opt && opt.dataset.code && curDesa) {
                    await this._loadDesa(opt.dataset.code, curDesa);
                }
            }
        } catch (e) { console.error('loadKecamatan:', e); }
    },

    async _loadDesa(kecCode, preSelectName) {
        const sel = document.getElementById('desa_domisili');
        if (!sel) return;
        try {
            const res = await Api.get(`/api/locations/desa/${kecCode}`);
            if (res.success && res.data) {
                let html = '<option value="">-- Pilih Desa/Kelurahan --</option>';
                res.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                sel.innerHTML = html;
                const matched = this._selectByName(sel, preSelectName);
                // Jika pre-select berhasil, cek apakah sudah ada koordinat di hidden input;
                // kalau tidak ada, geocode sekarang
                if (matched) {
                    const lat = document.getElementById('lat_domisili')?.value;
                    if (!lat) this._geocodeDesa();
                }
            }
        } catch (e) { console.error('loadDesa:', e); }
    },

    /* -------- Nominatim geocoding -------- */

    _clearCoords() {
        const latEl = document.getElementById('lat_domisili');
        const lonEl = document.getElementById('lon_domisili');
        if (latEl) latEl.value = '';
        if (lonEl) lonEl.value = '';
        this._setGeocodeStatus('');
    },

    _setGeocodeStatus(html) {
        const el = document.getElementById('geocode-status');
        if (!el) return;
        el.innerHTML = html;
        el.style.display = html ? 'block' : 'none';
    },

    async _geocodeDesa() {
        const desa      = document.getElementById('desa_domisili')?.value;
        const kecamatan = document.getElementById('kecamatan_domisili')?.value;
        const kota      = document.getElementById('kota_domisili')?.value;
        const provinsi  = document.getElementById('provinsi_domisili')?.value;

        if (!desa) { this._clearCoords(); return; }

        this._setGeocodeStatus('<i class="fas fa-spinner fa-spin text-muted"></i> Mencari koordinat peta...');

        const q = [desa, kecamatan, kota, provinsi, 'Indonesia'].filter(Boolean).join(', ');
        const url = 'https://nominatim.openstreetmap.org/search?'
                  + new URLSearchParams({ q, format: 'json', limit: '1', countrycodes: 'id' });

        try {
            const res  = await fetch(url, {
                headers: { 'Accept': 'application/json', 'Accept-Language': 'id' }
            });
            const data = await res.json();

            if (data.length > 0) {
                const lat = parseFloat(data[0].lat).toFixed(7);
                const lon = parseFloat(data[0].lon).toFixed(7);
                document.getElementById('lat_domisili').value = lat;
                document.getElementById('lon_domisili').value = lon;
                // Move map marker to geocoded position
                if (typeof window._domisiliMapPlaceMarker === 'function') {
                    window._domisiliMapPlaceMarker(L.latLng(parseFloat(lat), parseFloat(lon)));
                }
                this._setGeocodeStatus(
                    `<i class="fas fa-map-marker-alt text-success"></i> ` +
                    `Koordinat: <strong>${lat}, ${lon}</strong> ` +
                    `<span class="text-muted">(${data[0].display_name.split(',').slice(0,3).join(',')})</span>`
                );
            } else {
                document.getElementById('lat_domisili').value = '';
                document.getElementById('lon_domisili').value = '';
                this._setGeocodeStatus(
                    '<i class="fas fa-exclamation-triangle text-warning"></i> ' +
                    'Koordinat tidak ditemukan — akan disimpan tanpa koordinat'
                );
            }
        } catch (err) {
            console.error('geocodeDesa:', err);
            this._setGeocodeStatus(
                '<i class="fas fa-exclamation-triangle text-warning"></i> ' +
                'Gagal mengambil koordinat (cek koneksi)'
            );
        }
    },

    /* -------- Form submission -------- */

    async submitForm() {
        const form    = document.getElementById('editForm');
        const saveBtn = document.getElementById('saveBtn');
        if (!form || !saveBtn) return;

        const formData = new FormData(form);

        document.querySelectorAll('.invalid-feedback').forEach(el => {
            el.style.display = 'none';
            el.textContent   = '';
        });

        const originalHtml = saveBtn.innerHTML;
        saveBtn.disabled   = true;
        saveBtn.innerHTML  = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

        try {
            const dataObj = {
                nama_lengkap:       formData.get('nama_lengkap'),
                status:             formData.get('status'),
                status_pembayaran:  formData.get('status_pembayaran')  || undefined,
                no_hp:              formData.get('no_hp')              || undefined,
                provinsi_domisili:  formData.get('provinsi_domisili')  || undefined,
                kota_domisili:      formData.get('kota_domisili')      || undefined,
                kecamatan_domisili: formData.get('kecamatan_domisili') || undefined,
                desa_domisili:      formData.get('desa_domisili')      || undefined,
                lat_domisili:       formData.get('lat_domisili')       || undefined,
                lon_domisili:       formData.get('lon_domisili')       || undefined,
            };

            Object.keys(dataObj).forEach(k => { if (dataObj[k] === undefined) delete dataObj[k]; });

            const result = await Api.put(`/admin/ppdb/calon-siswa/${this.calonId}`, dataObj);

            if (result.success) {
                UI.toast('✓ Data calon siswa berhasil diperbarui', 'success');
                setTimeout(() => { window.location.href = '/admin/ppdb/calon-siswa'; }, 1500);
            } else {
                saveBtn.disabled  = false;
                saveBtn.innerHTML = originalHtml;
                if (result.errors) {
                    Object.entries(result.errors).forEach(([field, msg]) => {
                        const el = document.getElementById('error-' + field);
                        if (el) { el.textContent = msg; el.style.display = 'block'; }
                    });
                    UI.toast(`❌ ${Object.values(result.errors)[0]}`, 'error');
                } else {
                    UI.toast(`❌ ${result.message || 'Terjadi kesalahan'}`, 'error');
                }
            }
        } catch (err) {
            console.error('submitForm:', err);
            saveBtn.disabled  = false;
            saveBtn.innerHTML = originalHtml;
            UI.toast('❌ Terjadi kesalahan saat menyimpan data', 'error');
        }
    }
};

document.addEventListener('DOMContentLoaded', () => AdminEditCalonModule.init());
