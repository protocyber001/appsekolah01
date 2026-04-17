/**
 * PPDB Module — Dashboard Calon Siswa
 * Path: public/assets/js/modules/ppdb.js
 *
 * Handles:
 * - Upload berkas (dokumen persyaratan)
 * - View file berkas
 *
 * Reads config from data attributes on #ppdb-app:
 *   data-upload-url  → POST endpoint untuk upload berkas
 */

const PpdbModule = {
    init() {
        const app = document.getElementById('ppdb-app');
        if (!app) return;

        const uploadUrl = app.dataset.uploadUrl || '/ppdb/berkas/upload';

        PpdbModule.initUploadForm('formUploadBerkas', uploadUrl);
        PpdbModule.initUploadForm('formUploadBerkasPrestasi', uploadUrl);
        PpdbModule.initViewFile();
        PpdbModule.initLahirSelectors();
        PpdbModule.initDomisiliSelectors();
    },

    _escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/\"/g, '&quot;')
            .replace(/'/g, '&#039;');
    },

    _labelJenisBerkas(jenis) {
        const labels = {
            ijazah: 'Ijazah',
            akta_kelahiran: 'Akta Kelahiran',
            rapor: 'Rapor',
            kk: 'Kartu Keluarga',
            ktp_ortu: 'KTP Orang Tua',
            pas_foto: 'Pas Foto',
            prestasi_olimpiade: 'Mengikuti Olimpiade',
            prestasi_lomba_kabupaten: 'Lomba Tingkat Kabupaten',
            prestasi_lomba_provinsi: 'Lomba Tingkat Provinsi',
            prestasi_lomba_nasional: 'Lomba Tingkat Nasional',
            prestasi_pelatihan: 'Sertifikat Pelatihan',
            prestasi_kursus_bahasa: 'Sertifikat Kursus Bahasa',
        };

        return labels[jenis] || String(jenis || '').replace(/_/g, ' ');
    },

    _formatDateTime(dateTimeValue) {
        const date = new Date(dateTimeValue);
        if (Number.isNaN(date.getTime())) {
            return '-';
        }

        const dd = String(date.getDate()).padStart(2, '0');
        const mm = String(date.getMonth() + 1).padStart(2, '0');
        const yyyy = String(date.getFullYear());
        const hh = String(date.getHours()).padStart(2, '0');
        const ii = String(date.getMinutes()).padStart(2, '0');

        return `${dd}-${mm}-${yyyy} ${hh}:${ii}`;
    },

    _statusBadgeClass(status) {
        if (status === 'verified') return 'bg-success';
        if (status === 'rejected') return 'bg-danger';
        return 'bg-warning';
    },

    _buildRowRegular(payload) {
        const status = String(payload.status || 'pending');
        const label = PpdbModule._escapeHtml(PpdbModule._labelJenisBerkas(payload.jenis_berkas));
        const uploadAt = PpdbModule._escapeHtml(PpdbModule._formatDateTime(payload.uploaded_at || new Date().toISOString()));
        const badgeClass = PpdbModule._statusBadgeClass(status);
        const statusLabel = PpdbModule._escapeHtml(status.charAt(0).toUpperCase() + status.slice(1));
        const viewUrl = PpdbModule._escapeHtml(payload.view_url || '');
        const mimeType = PpdbModule._escapeHtml(payload.mime_type || '');

        return `
            <td>${label}</td>
            <td><span class="badge ${badgeClass}">${statusLabel}</span></td>
            <td>${uploadAt}</td>
            <td><span class="text-muted">-</span></td>
            <td>
                <button type="button"
                        class="btn btn-sm btn-outline-primary btn-lihat-berkas"
                        data-url="${viewUrl}"
                        data-nama="${label}"
                        data-mime="${mimeType}">
                    <i class="fas fa-eye"></i> Lihat
                </button>
            </td>
        `;
    },

    _buildRowPrestasi(payload) {
        const status = String(payload.status || 'pending');
        const label = PpdbModule._escapeHtml(PpdbModule._labelJenisBerkas(payload.jenis_berkas));
        const uploadAt = PpdbModule._escapeHtml(PpdbModule._formatDateTime(payload.uploaded_at || new Date().toISOString()));
        const badgeClass = PpdbModule._statusBadgeClass(status);
        const statusLabel = PpdbModule._escapeHtml(status.charAt(0).toUpperCase() + status.slice(1));
        const viewUrl = PpdbModule._escapeHtml(payload.view_url || '');
        const mimeType = PpdbModule._escapeHtml(payload.mime_type || '');

        return `
            <td>${label}</td>
            <td><span class="badge ${badgeClass}">${statusLabel}</span></td>
            <td>${uploadAt}</td>
            <td>
                <button type="button"
                        class="btn btn-sm btn-outline-primary btn-lihat-berkas"
                        data-url="${viewUrl}"
                        data-nama="${label}"
                        data-mime="${mimeType}">
                    <i class="fas fa-eye"></i> Lihat
                </button>
            </td>
        `;
    },

    _bindModalViewButton(button) {
        if (!button) return;

        button.addEventListener('click', () => {
            const modalEl = document.getElementById('modalLihatBerkas');
            if (!modalEl || typeof window.bootstrap === 'undefined') {
                const directUrl = button.dataset.url;
                if (directUrl) {
                    window.open(directUrl, '_blank', 'noopener');
                }
                return;
            }

            const url = button.dataset.url;
            const nama = button.dataset.nama || 'Berkas';
            const mime = button.dataset.mime || '';
            const isPdf = mime === 'application/pdf' || String(url || '').toLowerCase().endsWith('.pdf');

            const judulEl = document.getElementById('judulBerkas');
            const embedEl = document.getElementById('embedBerkas');
            const imgWrapEl = document.getElementById('imgWrapBerkas');
            const imgEl = document.getElementById('imgBerkas');

            if (!judulEl || !embedEl || !imgWrapEl || !imgEl) {
                return;
            }

            judulEl.textContent = nama;
            embedEl.removeAttribute('src');
            embedEl.style.display = 'none';
            imgWrapEl.style.display = 'none';
            imgEl.src = '';

            if (isPdf) {
                embedEl.src = url;
                embedEl.style.display = 'block';
            } else {
                imgEl.src = url;
                imgWrapEl.style.display = 'block';
            }

            new bootstrap.Modal(modalEl).show();
        });
    },

    _ensureTableForForm(formId) {
        const form = document.getElementById(formId);
        if (!form) return null;

        const cardBody = form.closest('.card-body');
        if (!cardBody) return null;

        let table = cardBody.querySelector('table');
        if (table) return table;

        const wrapper = document.createElement('div');
        wrapper.className = 'table-responsive mb-3';

        table = document.createElement('table');
        table.className = 'table table-sm table-hover';

        if (formId === 'formUploadBerkas') {
            table.innerHTML = `
                <thead>
                    <tr>
                        <th>Jenis Berkas</th>
                        <th>Status</th>
                        <th>Tanggal Upload</th>
                        <th>Tanggal Disahkan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            `;
        } else {
            table.innerHTML = `
                <thead>
                    <tr>
                        <th>Jenis Bukti</th>
                        <th>Status</th>
                        <th>Tanggal Upload</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody></tbody>
            `;
        }

        wrapper.appendChild(table);

        const emptyHint = cardBody.querySelector('p.text-muted.mb-3');
        if (emptyHint && /Belum ada/i.test(emptyHint.textContent || '')) {
            emptyHint.remove();
        }

        const insertBeforeEl = formId === 'formUploadBerkas'
            ? cardBody.querySelector('.alert.alert-info') || form
            : form;
        cardBody.insertBefore(wrapper, insertBeforeEl);

        return table;
    },

    _applyUploadResult(formId, uploadData) {
        const table = PpdbModule._ensureTableForForm(formId);
        if (!table) return;

        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        const jenis = String(uploadData.jenis_berkas || '').trim();
        if (!jenis) return;

        let row = tbody.querySelector(`tr[data-jenis-berkas="${CSS.escape(jenis)}"]`);
        if (!row) {
            row = document.createElement('tr');
            row.setAttribute('data-jenis-berkas', jenis);
            tbody.prepend(row);
        }

        row.innerHTML = formId === 'formUploadBerkas'
            ? PpdbModule._buildRowRegular(uploadData)
            : PpdbModule._buildRowPrestasi(uploadData);

        const viewBtn = row.querySelector('.btn-lihat-berkas');
        if (viewBtn) {
            PpdbModule._bindModalViewButton(viewBtn);
        }
    },

    _selectByName(select, name) {
        if (!select || !name) return null;

        const normalized = String(name).trim().toLowerCase();
        const stripPrefix = (value) => String(value)
            .toLowerCase()
            .replace(/^(kabupaten|kota|kecamatan|kelurahan|desa)\s+/i, '')
            .trim();

        const options = [...select.options].filter((o) => o.value);
        let match = options.find((o) => o.value.toLowerCase() === normalized);

        if (!match) {
            const stripped = stripPrefix(normalized);
            match = options.find((o) => stripPrefix(o.value) === stripped);
        }

        if (match) {
            match.selected = true;
            return match;
        }

        return null;
    },

    _clearSelect(id, placeholder) {
        const select = document.getElementById(id);
        if (!select) return;
        select.innerHTML = `<option value="">${placeholder}</option>`;
    },

    async _loadProvinsiLahir(preselected, currentKota, currentKecamatan, currentDesa) {
        const select = document.getElementById('provinsi_lahir');
        if (!select) return;

        const response = await Api.get('/api/locations/provinsi');
        if (!response.success || !Array.isArray(response.data)) return;

        let html = '<option value="">-- Pilih Provinsi --</option>';
        response.data.forEach((item) => {
            html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
        });
        select.innerHTML = html;

        const selected = PpdbModule._selectByName(select, preselected);
        if (selected && selected.dataset.code) {
            await PpdbModule._loadKotaLahir(selected.dataset.code, currentKota, currentKecamatan, currentDesa);
        }
    },

    async _loadKotaLahir(provCode, preselected, currentKecamatan, currentDesa) {
        const select = document.getElementById('kota_lahir');
        if (!select || !provCode) return;

        const response = await Api.get(`/api/locations/kabupaten/${provCode}`);
        if (!response.success || !Array.isArray(response.data)) return;

        let html = '<option value="">-- Pilih Kabupaten/Kota --</option>';
        response.data.forEach((item) => {
            html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
        });
        select.innerHTML = html;

        const selected = PpdbModule._selectByName(select, preselected);
        if (selected && selected.dataset.code) {
            await PpdbModule._loadKecamatanLahir(selected.dataset.code, currentKecamatan, currentDesa);
        }
    },

    async _loadKecamatanLahir(kotaCode, preselected, currentDesa) {
        const select = document.getElementById('kecamatan_lahir');
        if (!select || !kotaCode) return;

        const response = await Api.get(`/api/locations/kecamatan/${kotaCode}`);
        if (!response.success || !Array.isArray(response.data)) return;

        let html = '<option value="">-- Pilih Kecamatan --</option>';
        response.data.forEach((item) => {
            html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
        });
        select.innerHTML = html;

        const selected = PpdbModule._selectByName(select, preselected);
        if (selected && selected.dataset.code) {
            await PpdbModule._loadDesaLahir(selected.dataset.code, currentDesa);
        }
    },

    async _loadDesaLahir(kecamatanCode, preselected) {
        const select = document.getElementById('desa_lahir');
        if (!select || !kecamatanCode) return;

        const response = await Api.get(`/api/locations/desa/${kecamatanCode}`);
        if (!response.success || !Array.isArray(response.data)) return;

        let html = '<option value="">-- Pilih Desa/Kelurahan --</option>';
        response.data.forEach((item) => {
            html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
        });
        select.innerHTML = html;

        PpdbModule._selectByName(select, preselected);
        PpdbModule.syncTempatLahir();
    },

    syncTempatLahir() {
        const desa = document.getElementById('desa_lahir');
        const tempatLahir = document.getElementById('tempat_lahir');
        if (!desa || !tempatLahir) return;
        tempatLahir.value = (desa.value || '').trim();
    },

    async _loadProvinsiDomisili(preselected, currentKota, currentKecamatan, currentDesa) {
        const select = document.getElementById('provinsi_domisili');
        if (!select) return;

        const response = await Api.get('/api/locations/provinsi');
        if (!response.success || !Array.isArray(response.data)) return;

        let html = '<option value="">-- Pilih Provinsi --</option>';
        response.data.forEach((item) => {
            html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
        });
        select.innerHTML = html;

        const selected = PpdbModule._selectByName(select, preselected);
        if (selected && selected.dataset.code) {
            await PpdbModule._loadKotaDomisili(selected.dataset.code, currentKota, currentKecamatan, currentDesa);
        }
    },

    async _loadKotaDomisili(provCode, preselected, currentKecamatan, currentDesa) {
        const select = document.getElementById('kota_domisili');
        if (!select || !provCode) return;

        const response = await Api.get(`/api/locations/kabupaten/${provCode}`);
        if (!response.success || !Array.isArray(response.data)) return;

        let html = '<option value="">-- Pilih Kabupaten/Kota --</option>';
        response.data.forEach((item) => {
            html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
        });
        select.innerHTML = html;

        const selected = PpdbModule._selectByName(select, preselected);
        if (selected && selected.dataset.code) {
            await PpdbModule._loadKecamatanDomisili(selected.dataset.code, currentKecamatan, currentDesa);
        }
    },

    async _loadKecamatanDomisili(kotaCode, preselected, currentDesa) {
        const select = document.getElementById('kecamatan_domisili');
        if (!select || !kotaCode) return;

        const response = await Api.get(`/api/locations/kecamatan/${kotaCode}`);
        if (!response.success || !Array.isArray(response.data)) return;

        let html = '<option value="">-- Pilih Kecamatan --</option>';
        response.data.forEach((item) => {
            html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
        });
        select.innerHTML = html;

        const selected = PpdbModule._selectByName(select, preselected);
        if (selected && selected.dataset.code) {
            await PpdbModule._loadDesaDomisili(selected.dataset.code, currentDesa);
        }
    },

    async _loadDesaDomisili(kecamatanCode, preselected) {
        const select = document.getElementById('desa_domisili');
        if (!select || !kecamatanCode) return;

        const response = await Api.get(`/api/locations/desa/${kecamatanCode}`);
        if (!response.success || !Array.isArray(response.data)) return;

        let html = '<option value="">-- Pilih Desa/Kelurahan --</option>';
        response.data.forEach((item) => {
            html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
        });
        select.innerHTML = html;

        PpdbModule._selectByName(select, preselected);
    },

    initDomisiliSelectors() {
        const form = document.getElementById('formCompletePersonalData');
        const domisiliData = document.getElementById('domisiliDataDashboard');
        if (!form || !domisiliData) return;

        const currentProvinsi  = domisiliData.dataset.provinsi  || '';
        const currentKota      = domisiliData.dataset.kota      || '';
        const currentKecamatan = domisiliData.dataset.kecamatan || '';
        const currentDesa      = domisiliData.dataset.desa      || '';

        PpdbModule._loadProvinsiDomisili(currentProvinsi, currentKota, currentKecamatan, currentDesa)
            .catch((err) => console.error('Failed to initialize domisili selectors:', err));

        document.getElementById('provinsi_domisili')?.addEventListener('change', async (event) => {
            const code = event.target.selectedOptions[0]?.dataset.code || '';
            PpdbModule._clearSelect('kota_domisili',      '-- Pilih Kabupaten/Kota --');
            PpdbModule._clearSelect('kecamatan_domisili', '-- Pilih Kecamatan --');
            PpdbModule._clearSelect('desa_domisili',      '-- Pilih Desa/Kelurahan --');
            if (code) await PpdbModule._loadKotaDomisili(code, '', '', '');
        });

        document.getElementById('kota_domisili')?.addEventListener('change', async (event) => {
            const code = event.target.selectedOptions[0]?.dataset.code || '';
            PpdbModule._clearSelect('kecamatan_domisili', '-- Pilih Kecamatan --');
            PpdbModule._clearSelect('desa_domisili',      '-- Pilih Desa/Kelurahan --');
            if (code) await PpdbModule._loadKecamatanDomisili(code, '', '');
        });

        document.getElementById('kecamatan_domisili')?.addEventListener('change', async (event) => {
            const code = event.target.selectedOptions[0]?.dataset.code || '';
            PpdbModule._clearSelect('desa_domisili', '-- Pilih Desa/Kelurahan --');
            if (code) await PpdbModule._loadDesaDomisili(code, '');
        });
    },

    initLahirSelectors() {
        const form = document.getElementById('formCompletePersonalData');
        const lahirData = document.getElementById('lahirDataDashboard');
        if (!form || !lahirData) return;

        const currentProvinsi = lahirData.dataset.provinsi || '';
        const currentKota = lahirData.dataset.kota || '';
        const currentKecamatan = lahirData.dataset.kecamatan || '';
        const currentDesa = lahirData.dataset.desa || '';

        PpdbModule._loadProvinsiLahir(currentProvinsi, currentKota, currentKecamatan, currentDesa)
            .catch((error) => console.error('Failed to initialize tempat lahir selectors:', error));

        document.getElementById('provinsi_lahir')?.addEventListener('change', async (event) => {
            const code = event.target.selectedOptions[0]?.dataset.code || '';
            PpdbModule._clearSelect('kota_lahir', '-- Pilih Kabupaten/Kota --');
            PpdbModule._clearSelect('kecamatan_lahir', '-- Pilih Kecamatan --');
            PpdbModule._clearSelect('desa_lahir', '-- Pilih Desa/Kelurahan --');
            document.getElementById('tempat_lahir').value = '';
            if (code) {
                await PpdbModule._loadKotaLahir(code, '', '', '');
            }
        });

        document.getElementById('kota_lahir')?.addEventListener('change', async (event) => {
            const code = event.target.selectedOptions[0]?.dataset.code || '';
            PpdbModule._clearSelect('kecamatan_lahir', '-- Pilih Kecamatan --');
            PpdbModule._clearSelect('desa_lahir', '-- Pilih Desa/Kelurahan --');
            document.getElementById('tempat_lahir').value = '';
            if (code) {
                await PpdbModule._loadKecamatanLahir(code, '', '');
            }
        });

        document.getElementById('kecamatan_lahir')?.addEventListener('change', async (event) => {
            const code = event.target.selectedOptions[0]?.dataset.code || '';
            PpdbModule._clearSelect('desa_lahir', '-- Pilih Desa/Kelurahan --');
            document.getElementById('tempat_lahir').value = '';
            if (code) {
                await PpdbModule._loadDesaLahir(code, '');
            }
        });

        document.getElementById('desa_lahir')?.addEventListener('change', () => {
            PpdbModule.syncTempatLahir();
        });

        form.addEventListener('submit', () => {
            PpdbModule.syncTempatLahir();
        });
    },

    initUploadForm(formId, uploadUrl) {
        const form = document.getElementById(formId);
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const submitBtn = form.querySelector('button[type="submit"]');
            const originalHTML = submitBtn.innerHTML;

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading...';

            try {
                const formData = new FormData(form);

                const response = await Api.postForm(uploadUrl, formData);

                if (response.success) {
                    UI.toast(response.message || 'Berkas berhasil diupload', 'success');

                    const payload = {
                        ...(response.data || {}),
                        jenis_berkas: (response.data && response.data.jenis_berkas) || formData.get('jenis_berkas') || '',
                        mime_type: (response.data && response.data.mime_type) || formData.get('file')?.type || '',
                        uploaded_at: (response.data && response.data.uploaded_at) || new Date().toISOString(),
                        status: (response.data && response.data.status) || 'pending',
                        view_url: (response.data && response.data.view_url)
                            || (response.data && response.data.berkas_id ? `${App.BASE_URL}/ppdb/berkas/${response.data.berkas_id}` : ''),
                    };

                    PpdbModule._applyUploadResult(formId, payload);
                    form.reset();
                } else {
                    UI.toast(response.message || 'Gagal upload berkas', 'error');
                }
            } catch (error) {
                console.error('Upload error:', error);
                UI.toast('Terjadi kesalahan saat upload: ' + (error.message || 'Unknown error'), 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHTML;
            }
        });
    },

    initViewFile() {
        document.querySelectorAll('.btn-lihat-berkas, .btn-view-file').forEach((btn) => {
            btn.addEventListener('click', () => {
                // Pada dashboard PPDB, tombol .btn-lihat-berkas sudah ditangani modal.
                // Hindari membuka tab baru agar aksi hanya tampil di dialog.
                if (
                    btn.classList.contains('btn-lihat-berkas')
                    && document.getElementById('modalLihatBerkas')
                ) {
                    return;
                }

                const directUrl = btn.dataset.url;
                if (directUrl) {
                    window.open(directUrl, '_blank', 'noopener');
                    return;
                }

                const id = btn.dataset.id;
                if (id) {
                    window.open(App.BASE_URL + '/ppdb/berkas/' + id, '_blank', 'noopener');
                }
            });
        });
    },
};

document.addEventListener('DOMContentLoaded', () => PpdbModule.init());
