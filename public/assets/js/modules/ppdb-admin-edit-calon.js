/**
 * Module: Admin Edit Calon Siswa
 * Path: public/assets/js/modules/ppdb-admin-edit-calon.js
 *
 * Loaded via $scripts so it runs AFTER app.js/api.js — App.BASE_URL is ready.
 */

const AdminEditCalonModule = {
    _geocodeTimer: null,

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
        this.initLahirSelectors();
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
            this._scheduleGeocodeDomisili();
        });

        document.getElementById('kota_domisili')?.addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('kecamatan_domisili', '-- Pilih Kecamatan --');
            this._clearSelect('desa_domisili',      '-- Pilih Desa/Kelurahan --');
            this._clearCoords();
            if (code) await this._loadKecamatan(code);
            this._scheduleGeocodeDomisili();
        });

        document.getElementById('kecamatan_domisili')?.addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('desa_domisili', '-- Pilih Desa/Kelurahan --');
            this._clearCoords();
            if (code) await this._loadDesa(code);
            this._scheduleGeocodeDomisili();
        });

        document.getElementById('desa_domisili')?.addEventListener('change', () => {
            this._scheduleGeocodeDomisili();
        });
    },

    _scheduleGeocodeDomisili() {
        if (this._geocodeTimer) {
            clearTimeout(this._geocodeTimer);
        }
        this._geocodeTimer = setTimeout(() => {
            this._geocodeDomisili();
        }, 300);
    },

    _levenshtein(a, b) {
        const m = a.length, n = b.length;
        const d = [];
        for (let i = 0; i <= m; i++) d[i] = [i];
        for (let j = 0; j <= n; j++) d[0][j] = j;
        for (let i = 1; i <= m; i++)
            for (let j = 1; j <= n; j++)
                d[i][j] = a[i-1] === b[j-1] ? d[i-1][j-1] : 1 + Math.min(d[i-1][j], d[i][j-1], d[i-1][j-1]);
        return d[m][n];
    },

    _selectByName(select, name) {
        if (!name) return null;
        const lower = name.trim().toLowerCase();
        const strip = s => s.replace(/^(kabupaten|kota|kecamatan|kelurahan|desa)\s+/i, '').trim();
        const opts  = [...select.options].filter(o => o.value);

        // 1) Exact lowercase match
        let opt = opts.find(o => o.value.toLowerCase() === lower);
        // 2) Strip prefix from option value, match stored name
        if (!opt) opt = opts.find(o => strip(o.value.toLowerCase()) === lower);
        // 3) Strip prefix from stored name, match option value
        if (!opt) { const ls = strip(lower); opt = opts.find(o => o.value.toLowerCase() === ls); }
        // 4) Both stripped
        if (!opt) { const ls = strip(lower); opt = opts.find(o => strip(o.value.toLowerCase()) === ls); }
        // 5) Substring fallback
        if (!opt) opt = opts.find(o => o.value.toLowerCase().includes(lower) || lower.includes(strip(o.value.toLowerCase())));
        // 6) Fuzzy: Levenshtein ≤ max(1, 20% of length) — catches spelling variants like Hulusobo/Hulosobo
        if (!opt) {
            const ls = strip(lower);
            let best = null, bestDist = Infinity;
            for (const o of opts) {
                const vs = strip(o.value.toLowerCase());
                const maxAllowed = Math.max(1, Math.floor(Math.max(ls.length, vs.length) * 0.2));
                const dist = this._levenshtein(ls, vs);
                if (dist <= maxAllowed && dist < bestDist) { bestDist = dist; best = o; }
            }
            opt = best;
        }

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
                if (opt && opt.dataset.code) {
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
                if (opt && opt.dataset.code) {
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
                if (opt && opt.dataset.code) {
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
                    if (!lat) this._scheduleGeocodeDomisili();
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

    async _geocodeDomisili() {
        const desa      = document.getElementById('desa_domisili')?.value;
        const kecamatan = document.getElementById('kecamatan_domisili')?.value;
        const kota      = document.getElementById('kota_domisili')?.value;
        const provinsi  = document.getElementById('provinsi_domisili')?.value;

        if (!provinsi && !kota && !kecamatan && !desa) { this._clearCoords(); return; }

        this._setGeocodeStatus('<i class="fas fa-spinner fa-spin text-muted"></i> Mencari koordinat peta...');

        const q = [desa, kecamatan, kota, provinsi, 'Indonesia'].filter(Boolean).join(', ');
        try {
            const res = await Api.get('/api/locations/geocode', { q });

            if (res.success && res.data?.lat && res.data?.lon) {
                const lat = parseFloat(res.data.lat).toFixed(7);
                const lon = parseFloat(res.data.lon).toFixed(7);
                document.getElementById('lat_domisili').value = lat;
                document.getElementById('lon_domisili').value = lon;
                // Move map marker to geocoded position
                if (typeof window._domisiliMapPlaceMarker === 'function') {
                    window._domisiliMapPlaceMarker(
                        L.latLng(parseFloat(lat), parseFloat(lon)),
                        { skipGeocode: true }
                    );
                }
                const displayName = String(res.data.display_name || '').split(',').slice(0, 3).join(',');
                this._setGeocodeStatus(
                    `<i class="fas fa-map-marker-alt text-success"></i> ` +
                    `Koordinat: <strong>${lat}, ${lon}</strong> ` +
                    `<span class="text-muted">(${displayName})</span>`
                );
            } else {
                this._setGeocodeStatus(
                    '<i class="fas fa-exclamation-triangle text-warning"></i> ' +
                    (res.message || 'Koordinat tidak ditemukan. Koordinat sebelumnya dipertahankan.')
                );
            }
        } catch (err) {
            console.error('geocodeDomisili:', err);
            this._setGeocodeStatus(
                '<i class="fas fa-exclamation-triangle text-warning"></i> ' +
                'Gagal mengambil koordinat (cek koneksi)'
            );
        }
    },

    async _geocodeDesa() {
        return this._geocodeDomisili();
    },

    /* -------- Tempat Lahir cascading selectors -------- */

    initLahirSelectors: async function () {
        const dd = document.getElementById('lahirData');
        if (!dd) return;

        const curProvinsi  = dd.dataset.provinsi;
        const curKota      = dd.dataset.kota;
        const curKecamatan = dd.dataset.kecamatan;
        const curDesa      = dd.dataset.desa;

        await this._loadLahirProvinsi(curProvinsi, curKota, curKecamatan, curDesa);

        document.getElementById('provinsi_lahir')?.addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('kota_lahir',      '-- Pilih Kabupaten/Kota --');
            this._clearSelect('kecamatan_lahir', '-- Pilih Kecamatan --');
            this._clearSelect('desa_lahir',      '-- Pilih Desa/Kelurahan --');
            if (code) await this._loadLahirKabupaten(code);
        });

        document.getElementById('kota_lahir')?.addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('kecamatan_lahir', '-- Pilih Kecamatan --');
            this._clearSelect('desa_lahir',      '-- Pilih Desa/Kelurahan --');
            if (code) await this._loadLahirKecamatan(code);
        });

        document.getElementById('kecamatan_lahir')?.addEventListener('change', async (e) => {
            const code = e.target.selectedOptions[0]?.dataset.code || '';
            this._clearSelect('desa_lahir', '-- Pilih Desa/Kelurahan --');
            if (code) await this._loadLahirDesa(code);
        });
    },

    async _loadLahirProvinsi(preSelectName, curKota, curKecamatan, curDesa) {
        const sel = document.getElementById('provinsi_lahir');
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
                if (opt && opt.dataset.code) {
                    await this._loadLahirKabupaten(opt.dataset.code, curKota, curKecamatan, curDesa);
                }
            }
        } catch (e) { console.error('loadLahirProvinsi:', e); }
    },

    async _loadLahirKabupaten(provCode, preSelectName, curKecamatan, curDesa) {
        const sel = document.getElementById('kota_lahir');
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
                if (opt && opt.dataset.code) {
                    await this._loadLahirKecamatan(opt.dataset.code, curKecamatan, curDesa);
                }
            }
        } catch (e) { console.error('loadLahirKabupaten:', e); }
    },

    async _loadLahirKecamatan(regCode, preSelectName, curDesa) {
        const sel = document.getElementById('kecamatan_lahir');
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
                if (opt && opt.dataset.code) {
                    await this._loadLahirDesa(opt.dataset.code, curDesa);
                }
            }
        } catch (e) { console.error('loadLahirKecamatan:', e); }
    },

    async _loadLahirDesa(kecCode, preSelectName) {
        const sel = document.getElementById('desa_lahir');
        if (!sel) return;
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
        } catch (e) { console.error('loadLahirDesa:', e); }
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
                alamat:             formData.get('alamat')             || undefined,
                provinsi_domisili:  formData.get('provinsi_domisili')  || undefined,
                kota_domisili:      formData.get('kota_domisili')      || undefined,
                kecamatan_domisili: formData.get('kecamatan_domisili') || undefined,
                desa_domisili:      formData.get('desa_domisili')      || undefined,
                lat_domisili:       formData.get('lat_domisili')       || undefined,
                lon_domisili:       formData.get('lon_domisili')       || undefined,
                provinsi_lahir:     formData.get('provinsi_lahir')     || undefined,
                kota_lahir:         formData.get('kota_lahir')         || undefined,
                kecamatan_lahir:    formData.get('kecamatan_lahir')    || undefined,
                desa_lahir:         formData.get('desa_lahir')         || undefined,
                tempat_lahir:       formData.get('desa_lahir')         || undefined,
            };

            Object.keys(dataObj).forEach(k => { if (dataObj[k] === undefined) delete dataObj[k]; });

            const result = await Api.put(`/admin/ppdb/calon-siswa/${this.calonId}`, dataObj);

            if (result.success) {
                UI.toast('✓ Data calon siswa berhasil diperbarui', 'success');
                setTimeout(() => { window.location.href = `/admin/ppdb/calon-siswa/${this.calonId}`; }, 1500);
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
