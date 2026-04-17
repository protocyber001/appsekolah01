/**
 * Module: Kelas
 * Fungsi: Manajemen Data Kelas (Index, Create, Edit, Delete)
 * Dependency: Api, UI, Utils dari global/
 */

const KelasModule = {
    // State
    currentPage: 1,
    currentSearch: '',
    currentTahunAjaran: '',
    perPage: 20,

    /**
     * Inisialisasi module
     */
    init() {
        const isIndexPage = document.getElementById('tabel-kelas') !== null;
        const isFormPage = document.getElementById('form-kelas') !== null;

        if (isIndexPage) {
            this.bindIndexEvents();
            this.loadKelas(1);
        }

        if (isFormPage) {
            this.bindFormEvents();
        }
    },

    /**
     * Event binding untuk halaman index
     */
    bindIndexEvents() {
        // Search input dengan debounce
        const searchInput = document.getElementById('search-kelas');
        if (searchInput) {
            searchInput.addEventListener('input', Utils.debounce((e) => {
                this.currentSearch = e.target.value;
                this.currentPage = 1;
                this.loadKelas(1);
            }, 400));
        }

        // Reset button
        const btnReset = document.getElementById('btn-reset');
        if (btnReset) {
            btnReset.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                this.currentSearch = '';
                this.currentPage = 1;
                this.loadKelas(1);
            });
        }

        // Modal hapus events
        this.bindModalHapusEvents();
    },

    /**
     * Event binding untuk modal hapus (Gudang)
     */
    bindModalHapusEvents() {
        const modal = document.getElementById('modal-hapus');
        if (!modal) return;

        // Close buttons
        const closeButtons = modal.querySelectorAll('[data-action="close"]');
        closeButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                modal.classList.remove('active');
            });
        });

        // Delegated click untuk tombol gudang di tabel
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-gudang');
            if (btn) {
                e.preventDefault();
                e.stopPropagation();

                const id = btn.dataset.id;
                const nama = btn.dataset.nama;
                this.confirmGudang(id, nama);
            }
        });
    },

    /**
     * Load data kelas dari API
     */
    async loadKelas(page = 1) {
        const tbody = document.querySelector('#tabel-kelas tbody');
        if (!tbody) return;

        // Show loading
        tbody.innerHTML = '<tr><td colspan="7" class="text-center">Memuat data...</td></tr>';

        try {
            const params = {
                page: page,
                per_page: this.perPage
            };

            if (this.currentSearch) params.search = this.currentSearch;

            const response = await Api.get('/api/kelas', params);

            if (response.success && response.data) {
                this.currentPage = page;
                this.renderTabel(response.data, response.pagination);
                this.renderPagination(response.pagination);
            } else {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center">Gagal memuat data</td></tr>';
            }
        } catch (error) {
            console.error('Error loading kelas:', error);
            tbody.innerHTML = '<tr><td colspan="7" class="text-center">Terjadi kesalahan saat memuat data</td></tr>';
        }
    },

    /**
     * Render tabel kelas
     */
    renderTabel(data, pagination) {
        const tbody = document.querySelector('#tabel-kelas tbody');
        if (!tbody) return;

        if (!data || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center">Tidak ada data kelas</td></tr>';
            return;
        }

        const startNo = ((pagination.current_page - 1) * pagination.per_page) + 1;

        const html = data.map((kelas, index) => {
            const jumlahSiswa = kelas.jumlah_siswa || 0;
            const kapasitas = kelas.kapasitas || 30;

            // Badge kapasitas
            let kapasitasBadge = '';
            if (jumlahSiswa >= kapasitas) {
                kapasitasBadge = '<span class="badge badge-danger">Penuh</span>';
            } else if (jumlahSiswa >= kapasitas * 0.8) {
                kapasitasBadge = '<span class="badge badge-warning">Hampir Penuh</span>';
            }

            return `
                <tr>
                    <td>${startNo + index}</td>
                    <td>
                        <a href="${App.BASE_URL}/kelas/${kelas.id}">
                            <strong>${Utils.escapeHtml(kelas.nama_kelas)}</strong>
                        </a>
                    </td>
                    <td>${Utils.escapeHtml(kelas.tingkat)}</td>
                    <td>${Utils.escapeHtml(kelas.jurusan || '—')}</td>
                    <td>${kapasitas}</td>
                    <td>${jumlahSiswa} ${kapasitasBadge}</td>
                    <td class="actions">
                        <a href="${App.BASE_URL}/kelas/${kelas.id}"
                           class="btn-icon btn-info"
                           title="Detail">
                            👁️
                        </a>
                        <a href="${App.BASE_URL}/kelas/${kelas.id}/edit"
                           class="btn-icon btn-primary"
                           title="Edit">
                            ✏️
                        </a>
                        <button type="button"
                                class="btn-icon btn-warning btn-gudang"
                                data-id="${kelas.id}"
                                data-nama="${Utils.escapeHtml(kelas.nama_kelas)}"
                                title="Pindah ke Gudang">
                            🗑️
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        tbody.innerHTML = html;
    },

    /**
     * Render pagination
     */
    renderPagination(pagination) {
        const container = document.getElementById('pagination-kelas');
        if (!container) return;

        if (!pagination || pagination.total_pages <= 1) {
            container.innerHTML = '';
            return;
        }

        const { current_page, total_pages, total } = pagination;

        let html = '<div class="pagination">';

        // Previous button
        if (current_page > 1) {
            html += `<button class="page-btn" data-page="${current_page - 1}">« Prev</button>`;
        }

        // Page numbers
        const startPage = Math.max(1, current_page - 2);
        const endPage = Math.min(total_pages, current_page + 2);

        if (startPage > 1) {
            html += `<button class="page-btn" data-page="1">1</button>`;
            if (startPage > 2) html += '<span class="page-ellipsis">...</span>';
        }

        for (let i = startPage; i <= endPage; i++) {
            const activeClass = i === current_page ? 'active' : '';
            html += `<button class="page-btn ${activeClass}" data-page="${i}">${i}</button>`;
        }

        if (endPage < total_pages) {
            if (endPage < total_pages - 1) html += '<span class="page-ellipsis">...</span>';
            html += `<button class="page-btn" data-page="${total_pages}">${total_pages}</button>`;
        }

        // Next button
        if (current_page < total_pages) {
            html += `<button class="page-btn" data-page="${current_page + 1}">Next »</button>`;
        }

        html += `<span class="page-info">Total: ${total} kelas</span>`;
        html += '</div>';

        container.innerHTML = html;

        // Bind pagination click events
        container.querySelectorAll('.page-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const page = parseInt(btn.dataset.page);
                this.loadKelas(page);
            });
        });
    },

    /**
     * Konfirmasi pindah ke Gudang
     */
    confirmGudang(id, nama) {
        const modal = document.getElementById('modal-hapus');
        const namaPlaceholder = document.getElementById('modal-nama-kelas');
        const btnConfirm = document.getElementById('btn-confirm-hapus');

        if (!modal || !namaPlaceholder || !btnConfirm) {
            console.error('Element modal tidak lengkap');
            return;
        }

        // Update nama kelas di modal
        namaPlaceholder.textContent = nama;

        // Tampilkan modal
        modal.classList.add('active');

        // Clone button to remove old event listeners
        const newBtn = btnConfirm.cloneNode(true);
        btnConfirm.parentNode.replaceChild(newBtn, btnConfirm);

        newBtn.addEventListener('click', () => {
            this.pindahKeGudang(id);
            modal.classList.remove('active');
        });
    },

    /**
     * Pindah kelas ke Gudang (soft delete)
     */
    async pindahKeGudang(id) {
        UI.loading(true);

        try {
            const formData = new FormData();
            formData.append('csrf_token', App.CSRF_TOKEN);

            const response = await Api.postForm(`/kelas/${id}/hapus`, formData);

            if (response.success) {
                UI.toast(response.message || 'Kelas dipindahkan ke Gudang', 'success');
                this.loadKelas(this.currentPage);
            } else {
                UI.toast(response.message || 'Gagal memindahkan kelas ke Gudang', 'error');
            }
        } catch (error) {
            console.error('Error pindah ke gudang:', error);
            UI.toast('Terjadi kesalahan saat memindahkan data ke Gudang', 'error');
        } finally {
            UI.loading(false);
        }
    },

    /**
     * Event binding untuk form (create/edit)
     */
    bindFormEvents() {
        const form = document.getElementById('form-kelas');
        if (!form) return;

        // Submit form
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            await this.submitForm(form);
        });
    },

    /**
     * Submit form via AJAX
     */
    async submitForm(form) {
        // Clear previous errors
        form.querySelectorAll('.form-error').forEach(el => el.textContent = '');
        form.querySelectorAll('.form-control').forEach(el => el.classList.remove('error'));

        const btnSubmit = form.querySelector('#btn-submit');
        if (!btnSubmit) {
            console.error('Submit button not found');
            return;
        }

        // WAJIB: baca action dari data-action attribute
        let action = form.dataset.action;

        if (!action) {
            console.error('Form tidak memiliki data-action attribute!');
            UI.toast('Error: Form tidak dikonfigurasi dengan benar', 'error');
            return;
        }

        const originalText = btnSubmit.textContent;
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Menyimpan...';

        try {
            const formData = new FormData(form);

            const response = await Api.postForm(action, formData);

            if (response && response.success === true) {
                UI.toast(response.message || 'Data berhasil disimpan', 'success');

                // Redirect ke detail setelah 1.5 detik
                setTimeout(() => {
                    const fallbackRedirect = action.replace(/\/edit\/?$/, '');
                    window.location.href = response.data?.redirect || fallbackRedirect;
                }, 1500);
            } else {
                // Handle validation errors
                if (response && response.errors && typeof response.errors === 'object') {
                    let firstErrorField = null;

                    Object.keys(response.errors).forEach(field => {
                        const errorSpan = document.getElementById(`error-${field}`);
                        const input = document.getElementById(field);

                        if (errorSpan) {
                            errorSpan.textContent = response.errors[field];
                        }
                        if (input) {
                            input.classList.add('error');
                            if (!firstErrorField) {
                                firstErrorField = input;
                            }
                        }
                    });

                    // Scroll ke field pertama yang error
                    if (firstErrorField) {
                        firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        setTimeout(() => firstErrorField.focus(), 300);
                    }

                    const errorCount = Object.keys(response.errors).length;
                    UI.toast(`Validasi gagal. ${errorCount} kesalahan ditemukan.`, 'error');
                } else {
                    const message = (response && response.message)
                        ? response.message
                        : 'Terjadi kesalahan saat menyimpan data';
                    UI.toast(message, 'error');
                }

                // Re-enable button
                btnSubmit.disabled = false;
                btnSubmit.textContent = originalText;
            }
        } catch (error) {
            console.error('Exception in submitForm:', error);
            UI.toast('Terjadi kesalahan. Periksa koneksi internet Anda.', 'error');

            // Re-enable button
            btnSubmit.disabled = false;
            btnSubmit.textContent = originalText;
        }
    }
};

// Auto-init when DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => KelasModule.init());
} else {
    KelasModule.init();
}

// Export to window
window.KelasModule = KelasModule;
