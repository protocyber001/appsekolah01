/**
 * Module: Inventaris
 * Halaman: /inventaris (index, create, edit, show)
 * Dependencies: Api, UI, Utils (global)
 */

const InventarisModule = {
    // ── State ──────────────────────────────────────────────────
    currentPage: 1,
    perPage: 15,
    currentSearch: '',
    currentKategori: '',
    currentKondisi: '',
    currentStatus: '',

    // ── Init ───────────────────────────────────────────────────
    init() {
        const isIndex  = document.getElementById('tabel-inventaris') !== null;
        const isCreate = document.getElementById('form-inventaris') !== null
                         && document.getElementById('btn-gen-kode') !== null;
        const isEdit   = document.getElementById('form-inventaris') !== null
                         && document.getElementById('inventaris-form-app')?.dataset?.id
                         && !document.getElementById('btn-gen-kode');
        const isShow   = document.getElementById('btn-hapus-detail') !== null;

        if (isIndex) {
            this.initIndex();
        }
        if (isCreate) {
            this.initCreate();
        }
        if (document.getElementById('form-inventaris') !== null) {
            this.initForm();
        }
        if (isShow) {
            this.initShow();
        }
    },

    // ── INDEX ──────────────────────────────────────────────────
    initIndex() {
        this.loadData();
        this.bindIndexEvents();
    },

    bindIndexEvents() {
        const searchEl   = document.getElementById('search-inventaris');
        const kategoriEl = document.getElementById('filter-kategori');
        const kondisiEl  = document.getElementById('filter-kondisi');
        const statusEl   = document.getElementById('filter-status');
        const resetEl    = document.getElementById('btn-reset-filter');

        if (searchEl) {
            searchEl.addEventListener('input', Utils.debounce((e) => {
                this.currentSearch = e.target.value;
                this.currentPage = 1;
                this.loadData();
            }, 400));
        }
        if (kategoriEl) {
            kategoriEl.addEventListener('change', (e) => {
                this.currentKategori = e.target.value;
                this.currentPage = 1;
                this.loadData();
            });
        }
        if (kondisiEl) {
            kondisiEl.addEventListener('change', (e) => {
                this.currentKondisi = e.target.value;
                this.currentPage = 1;
                this.loadData();
            });
        }
        if (statusEl) {
            statusEl.addEventListener('change', (e) => {
                this.currentStatus = e.target.value;
                this.currentPage = 1;
                this.loadData();
            });
        }
        if (resetEl) {
            resetEl.addEventListener('click', () => {
                if (searchEl)   searchEl.value   = '';
                if (kategoriEl) kategoriEl.value = '';
                if (kondisiEl)  kondisiEl.value  = '';
                if (statusEl)   statusEl.value   = '';
                this.currentSearch   = '';
                this.currentKategori = '';
                this.currentKondisi  = '';
                this.currentStatus   = '';
                this.currentPage     = 1;
                this.loadData();
            });
        }

        // Modal kondisi
        document.addEventListener('click', (e) => {
            // Tombol update kondisi
            const btnKondisi = e.target.closest('.btn-update-kondisi');
            if (btnKondisi) {
                const id    = btnKondisi.dataset.id;
                const nama  = btnKondisi.dataset.nama;
                const kondisi = btnKondisi.dataset.kondisi;
                const status  = btnKondisi.dataset.status;
                this.openKondisiModal(id, nama, kondisi, status);
                return;
            }
            // Tombol hapus
            const btnHapus = e.target.closest('.btn-hapus-inventaris');
            if (btnHapus) {
                this.openHapusModal(btnHapus.dataset.id, btnHapus.dataset.nama);
            }
        });

        // Simpan kondisi
        const btnSimpanKondisi = document.getElementById('btn-simpan-kondisi');
        if (btnSimpanKondisi) {
            btnSimpanKondisi.addEventListener('click', () => this.submitKondisi());
        }

        // Konfirmasi hapus
        const btnKonfirmasiHapus = document.getElementById('btn-konfirmasi-hapus');
        if (btnKonfirmasiHapus) {
            btnKonfirmasiHapus.addEventListener('click', () => this.submitHapus());
        }
    },

    async loadData() {
        const tbody = document.getElementById('tbody-inventaris');
        if (!tbody) return;

        tbody.innerHTML = `<tr><td colspan="9" class="text-center"><div class="spinner"></div><p>Memuat...</p></td></tr>`;

        try {
            const res = await Api.get('/api/inventaris', {
                search:   this.currentSearch,
                kategori: this.currentKategori,
                kondisi:  this.currentKondisi,
                status:   this.currentStatus,
                page:     this.currentPage,
                per_page: this.perPage,
            });

            if (!res.success) throw new Error(res.message || 'Gagal memuat data');

            this.renderTable(res.data, res.total);
            this.renderPagination(res.total, res.total_pages);
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-center text-danger">${Utils.escapeHtml(err.message)}</td></tr>`;
        }
    },

    renderTable(items, total) {
        const tbody = document.getElementById('tbody-inventaris');
        if (!items || items.length === 0) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-center text-muted">Tidak ada data ditemukan.</td></tr>`;
            return;
        }

        const kondisiBadge = {
            'baik':         'badge bg-success',
            'rusak_ringan': 'badge bg-warning text-dark',
            'rusak_berat':  'badge bg-danger',
        };
        const statusBadge = {
            'tersedia':   'badge bg-success',
            'dipinjam':   'badge bg-info text-dark',
            'perbaikan':  'badge bg-warning text-dark',
            'dihapuskan': 'badge bg-secondary',
        };

        const app = document.getElementById('inventaris-app');
        const kategoriMap = JSON.parse(app?.dataset?.kategori || '{}');
        const kondisiMap  = JSON.parse(app?.dataset?.kondisi  || '{}');
        const statusMap   = JSON.parse(app?.dataset?.status   || '{}');

        const offset = (this.currentPage - 1) * this.perPage;
        let html = '';
        items.forEach((item, idx) => {
            const namaEsc     = Utils.escapeHtml(item.nama_barang);
            const kodeEsc     = Utils.escapeHtml(item.kode_barang);
            const kategoriEsc = Utils.escapeHtml(kategoriMap[item.kategori] || item.kategori);
            const lokasiEsc   = Utils.escapeHtml(item.lokasi || '—');
            const kondisiLabel = kondisiMap[item.kondisi] || item.kondisi;
            const statusLabel  = statusMap[item.status]  || item.status;

            html += `
            <tr>
                <td>${offset + idx + 1}</td>
                <td><code>${kodeEsc}</code></td>
                <td>
                    <a href="/inventaris/${item.id}">${namaEsc}</a>
                    ${item.merk ? `<br><small class="text-muted">${Utils.escapeHtml(item.merk)}</small>` : ''}
                </td>
                <td>${kategoriEsc}</td>
                <td><span class="${kondisiBadge[item.kondisi] || 'badge bg-secondary'}">${Utils.escapeHtml(kondisiLabel)}</span></td>
                <td><span class="${statusBadge[item.status] || 'badge bg-secondary'}">${Utils.escapeHtml(statusLabel)}</span></td>
                <td>${item.jumlah} ${Utils.escapeHtml(item.satuan)}</td>
                <td>${lokasiEsc}</td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        <a href="/inventaris/${item.id}/edit" class="btn btn-sm btn-outline-primary" title="Edit">
                            <i class="fas fa-edit"></i>
                        </a>
                        <button type="button"
                                class="btn btn-sm btn-outline-warning btn-update-kondisi"
                                data-id="${item.id}"
                                data-nama="${namaEsc}"
                                data-kondisi="${item.kondisi}"
                                data-status="${item.status}"
                                title="Update Kondisi">
                            <i class="fas fa-heartbeat"></i>
                        </button>
                        <button type="button"
                                class="btn btn-sm btn-outline-danger btn-hapus-inventaris"
                                data-id="${item.id}"
                                data-nama="${namaEsc}"
                                title="Pindah ke Gudang">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </td>
            </tr>`;
        });
        tbody.innerHTML = html;
    },

    renderPagination(total, totalPages) {
        const el = document.getElementById('pagination-inventaris');
        if (!el) return;

        if (totalPages <= 1) {
            el.innerHTML = '';
            return;
        }

        let html = `<nav><ul class="pagination pagination-sm">`;
        html += `<li class="page-item ${this.currentPage === 1 ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${this.currentPage - 1}">‹</a>
                 </li>`;

        for (let p = 1; p <= totalPages; p++) {
            if (totalPages > 7 && (p > 3 && p < totalPages - 2 && Math.abs(p - this.currentPage) > 1)) {
                if (p === 4) html += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
                continue;
            }
            html += `<li class="page-item ${p === this.currentPage ? 'active' : ''}">
                        <a class="page-link" href="#" data-page="${p}">${p}</a>
                     </li>`;
        }

        html += `<li class="page-item ${this.currentPage === totalPages ? 'disabled' : ''}">
                    <a class="page-link" href="#" data-page="${this.currentPage + 1}">›</a>
                 </li></ul></nav>`;
        html += `<small class="text-muted">${total} data ditemukan</small>`;

        el.innerHTML = html;
        el.querySelectorAll('a.page-link[data-page]').forEach(a => {
            a.addEventListener('click', (e) => {
                e.preventDefault();
                const p = parseInt(a.dataset.page);
                if (p < 1 || p > totalPages) return;
                this.currentPage = p;
                this.loadData();
            });
        });
    },

    openKondisiModal(id, nama, kondisi, status) {
        document.getElementById('kondisi-item-id').value  = id;
        document.getElementById('kondisi-item-nama').value = nama;
        const selKondisi = document.getElementById('kondisi-kondisi');
        const selStatus  = document.getElementById('kondisi-status');
        if (selKondisi) selKondisi.value = kondisi;
        if (selStatus)  selStatus.value  = status;
        document.getElementById('kondisi-keterangan').value = '';
        const modal = new bootstrap.Modal(document.getElementById('modal-kondisi'));
        modal.show();
    },

    async submitKondisi() {
        const id          = document.getElementById('kondisi-item-id').value;
        const kondisi     = document.getElementById('kondisi-kondisi').value;
        const status      = document.getElementById('kondisi-status').value;
        const keterangan  = document.getElementById('kondisi-keterangan').value;

        const btn = document.getElementById('btn-simpan-kondisi');
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        try {
            const res = await Api.post(`/api/inventaris/${id}/kondisi`, {
                kondisi, status, keterangan,
            });
            if (res.success) {
                UI.toast('Kondisi berhasil diperbarui.', 'success');
                bootstrap.Modal.getInstance(document.getElementById('modal-kondisi'))?.hide();
                this.loadData();
            } else {
                UI.toast(res.message || 'Gagal menyimpan.', 'error');
            }
        } catch (err) {
            UI.toast('Gagal: ' + err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Simpan';
        }
    },

    openHapusModal(id, nama) {
        document.getElementById('hapus-item-id').value     = id;
        document.getElementById('hapus-nama-barang').textContent = nama;
        const modal = new bootstrap.Modal(document.getElementById('modal-hapus'));
        modal.show();
    },

    async submitHapus() {
        const id  = document.getElementById('hapus-item-id').value;
        const btn = document.getElementById('btn-konfirmasi-hapus');
        btn.disabled = true;
        btn.textContent = 'Memproses...';

        try {
            const res = await Api.post(`/inventaris/${id}/hapus`, {});
            if (res.success) {
                UI.toast('Barang dipindahkan ke gudang.', 'success');
                bootstrap.Modal.getInstance(document.getElementById('modal-hapus'))?.hide();
                this.loadData();
            } else {
                UI.toast(res.message || 'Gagal menghapus.', 'error');
            }
        } catch (err) {
            UI.toast('Gagal: ' + err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = '🗑️ Pindah ke Gudang';
        }
    },

    // ── CREATE ─────────────────────────────────────────────────
    initCreate() {
        const btnGen = document.getElementById('btn-gen-kode');
        if (btnGen) {
            btnGen.addEventListener('click', async () => {
                btnGen.disabled = true;
                try {
                    const res = await Api.get('/api/inventaris/generate-kode');
                    if (res.success && res.data?.kode) {
                        document.getElementById('kode_barang').value = res.data.kode;
                    }
                } catch (e) {
                    UI.toast('Gagal generate kode.', 'error');
                } finally {
                    btnGen.disabled = false;
                }
            });
        }
    },

    // ── FORM (create & edit) ───────────────────────────────────
    initForm() {
        const form = document.getElementById('form-inventaris');
        if (!form) return;

        // Format harga perolehan saat ketik
        const hargaInput = document.getElementById('harga_perolehan');
        if (hargaInput) {
            hargaInput.addEventListener('blur', () => {
                const raw = hargaInput.value.replace(/\./g, '').replace(',', '.');
                const num = parseFloat(raw);
                if (!isNaN(num)) {
                    hargaInput.value = Utils.formatNumber ? Utils.formatNumber(num) : num.toLocaleString('id-ID');
                }
            });
        }

        // Submit form
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            this.clearErrors();

            const app  = document.getElementById('inventaris-form-app');
            const id   = app?.dataset?.id;
            const url  = id ? `/inventaris/${id}/edit` : '/inventaris/tambah';

            const btnSimpan = document.getElementById('btn-simpan');
            btnSimpan.disabled = true;
            btnSimpan.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menyimpan...';

            try {
                const formData = new FormData(form);
                // Normalize harga: strip titik ribuan
                const hargaRaw = formData.get('harga_perolehan') || '0';
                formData.set('harga_perolehan', hargaRaw.replace(/\./g, '').replace(',', '.'));

                const res = await Api.postForm(url, formData);

                if (res.success) {
                    UI.toast(res.message || 'Berhasil disimpan.', 'success');
                    setTimeout(() => {
                        const newId = res.data?.id || id;
                        window.location.href = newId ? `/inventaris/${newId}` : '/inventaris';
                    }, 800);
                } else {
                    if (res.errors) this.showErrors(res.errors);
                    UI.toast(res.message || 'Validasi gagal.', 'error');
                }
            } catch (err) {
                UI.toast('Gagal menyimpan: ' + err.message, 'error');
            } finally {
                btnSimpan.disabled = false;
                btnSimpan.innerHTML = '<i class="fas fa-save"></i> ' + (id ? 'Simpan Perubahan' : 'Simpan');
            }
        });
    },

    clearErrors() {
        document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    },

    showErrors(errors) {
        Object.entries(errors).forEach(([field, msg]) => {
            const input = document.querySelector(`[name="${field}"]`);
            const errEl = document.getElementById(`err-${field}`);
            if (input) input.classList.add('is-invalid');
            if (errEl) errEl.textContent = msg;
        });
    },

    // ── SHOW ───────────────────────────────────────────────────
    initShow() {
        const btnHapus = document.getElementById('btn-hapus-detail');
        if (btnHapus) {
            btnHapus.addEventListener('click', () => {
                const modal = new bootstrap.Modal(document.getElementById('modal-hapus'));
                modal.show();
            });
        }

        const btnKonfirmasi = document.getElementById('btn-konfirmasi-hapus');
        if (btnKonfirmasi) {
            btnKonfirmasi.addEventListener('click', async () => {
                const id  = btnKonfirmasi.dataset.id;
                btnKonfirmasi.disabled = true;
                btnKonfirmasi.textContent = 'Memproses...';
                try {
                    const res = await Api.post(`/inventaris/${id}/hapus`, {});
                    if (res.success) {
                        UI.toast('Barang dipindahkan ke gudang.', 'success');
                        setTimeout(() => { window.location.href = '/inventaris'; }, 800);
                    } else {
                        UI.toast(res.message || 'Gagal.', 'error');
                        btnKonfirmasi.disabled = false;
                        btnKonfirmasi.textContent = '🗑️ Pindah ke Gudang';
                    }
                } catch (err) {
                    UI.toast('Error: ' + err.message, 'error');
                    btnKonfirmasi.disabled = false;
                    btnKonfirmasi.textContent = '🗑️ Pindah ke Gudang';
                }
            });
        }

        // Duplicate button handler
        const btnDuplikat = document.getElementById('btn-duplikat-detail');
        if (btnDuplikat) {
            btnDuplikat.addEventListener('click', () => {
                const modal = new bootstrap.Modal(document.getElementById('modal-duplikat'));
                modal.show();
            });
        }

        const btnKonfirmasiDuplikat = document.getElementById('btn-konfirmasi-duplikat');
        if (btnKonfirmasiDuplikat) {
            btnKonfirmasiDuplikat.addEventListener('click', async () => {
                const id = btnKonfirmasiDuplikat.dataset.id;
                btnKonfirmasiDuplikat.disabled = true;
                btnKonfirmasiDuplikat.textContent = 'Memproses...';
                try {
                    const res = await Api.post(`/inventaris/${id}/duplikat`, {});
                    if (res.success) {
                        UI.toast(res.message || 'Barang berhasil diduplikat.', 'success');
                        setTimeout(() => { 
                            window.location.href = `/inventaris/${res.data.id}`; 
                        }, 800);
                    } else {
                        UI.toast(res.message || 'Gagal.', 'error');
                        btnKonfirmasiDuplikat.disabled = false;
                        btnKonfirmasiDuplikat.textContent = '📋 Duplikat';
                    }
                } catch (err) {
                    UI.toast('Error: ' + err.message, 'error');
                    btnKonfirmasiDuplikat.disabled = false;
                    btnKonfirmasiDuplikat.textContent = '📋 Duplikat';
                }
            });
        }
    },
};
