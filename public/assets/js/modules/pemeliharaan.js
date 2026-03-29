/**
 * PemeliharaanModule — JavaScript untuk halaman Pemeliharaan
 *
 * Handles:
 * - Load data via AJAX
 * - Render table + pagination
 * - Modals untuk status update & delete
 * - Event listeners
 */

const PemeliharaanModule = {
    currentPage: 1,
    currentSearch: '',
    currentStatus: '',
    currentTipe: '',
    perPage: 15,
    totalData: 0,

    // ══════════════════════════════════════════════════════════════
    // INIT
    // ══════════════════════════════════════════════════════════════

    init() {
        this.setupEventListeners();
        this.loadData();
    },

    // ══════════════════════════════════════════════════════════════
    // EVENT LISTENERS
    // ══════════════════════════════════════════════════════════════

    setupEventListeners() {
        // Search (debounced)
        const searchInput = document.getElementById('search');
        if (searchInput) {
            let debounceTimer;
            searchInput.addEventListener('input', (e) => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    this.currentSearch = e.target.value;
                    this.currentPage = 1;
                    this.loadData();
                }, 400);
            });
        }

        // Status filter
        const statusSelect = document.getElementById('status');
        if (statusSelect) {
            statusSelect.addEventListener('change', (e) => {
                this.currentStatus = e.target.value;
                this.currentPage = 1;
                this.loadData();
            });
        }

        // Tipe filter
        const tipeSelect = document.getElementById('tipe');
        if (tipeSelect) {
            tipeSelect.addEventListener('change', (e) => {
                this.currentTipe = e.target.value;
                this.currentPage = 1;
                this.loadData();
            });
        }

        // Reset button
        const resetBtn = document.getElementById('btn-reset');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                document.getElementById('search').value = '';
                document.getElementById('status').value = '';
                document.getElementById('tipe').value = '';
                this.currentPage = 1;
                this.currentSearch = '';
                this.currentStatus = '';
                this.currentTipe = '';
                this.loadData();
            });
        }

        // Tambah button
        const btnTambah = document.getElementById('btn-tambah');
        if (btnTambah) {
            btnTambah.addEventListener('click', () => {
                window.location.href = App.BASE_URL + '/pemeliharaan/tambah';
            });
        }

        // Event delegation untuk tombol di table
        const tableContainer = document.getElementById('table-container');
        if (tableContainer) {
            tableContainer.addEventListener('click', (e) => {
                const target = e.target.closest('button, a');
                if (!target) return;

                if (target.classList.contains('btn-edit')) {
                    const id = target.dataset.id;
                    window.location.href = App.BASE_URL + '/pemeliharaan/' + id + '/edit';
                } else if (target.classList.contains('btn-show')) {
                    const id = target.dataset.id;
                    window.location.href = App.BASE_URL + '/pemeliharaan/' + id + '/show';
                } else if (target.classList.contains('btn-status')) {
                    const id = target.dataset.id;
                    this.openStatusModal(id);
                } else if (target.classList.contains('btn-hapus')) {
                    const id = target.dataset.id;
                    const nama = target.dataset.nama;
                    this.openDeleteModal(id, nama);
                }
            });
        }

        // Modal status submit
        const btnSubmitStatus = document.getElementById('btn-submit-status');
        if (btnSubmitStatus) {
            btnSubmitStatus.addEventListener('click', () => {
                this.submitStatus();
            });
        }

        // Modal hapus submit
        const btnSubmitHapus = document.getElementById('btn-submit-hapus');
        if (btnSubmitHapus) {
            btnSubmitHapus.addEventListener('click', () => {
                this.submitHapus();
            });
        }
    },

    // ══════════════════════════════════════════════════════════════
    // LOAD DATA
    // ══════════════════════════════════════════════════════════════

    async loadData() {
        const loading = document.getElementById('loading');
        loading?.classList.remove('d-none');

        try {
            const params = new URLSearchParams({
                search: this.currentSearch,
                status: this.currentStatus,
                tipe: this.currentTipe,
                page: this.currentPage,
                per_page: this.perPage,
            });

            const response = await Api.get(App.BASE_URL + '/api/pemeliharaan?' + params);

            if (response.success) {
                this.totalData = response.total;
                this.renderTable(response.data);
                this.renderPagination(response.total);
            } else {
                UI.toast('Gagal memuat data', 'danger');
            }
        } catch (error) {
            UI.toast('Error: ' + error.message, 'danger');
        } finally {
            loading?.classList.add('d-none');
        }
    },

    // ══════════════════════════════════════════════════════════════
    // RENDER TABLE
    // ══════════════════════════════════════════════════════════════

    renderTable(items) {
        const tbody = document.querySelector('#data-table tbody');
        const emptyState = document.getElementById('empty-state');

        if (!items || items.length === 0) {
            tbody.innerHTML = '';
            emptyState.classList.remove('d-none');
            return;
        }

        emptyState.classList.add('d-none');

        tbody.innerHTML = items.map(item => {
            const statusColors = {
                'terjadwal': 'warning',
                'sedang_dikerjakan': 'info',
                'selesai': 'success',
                'batal': 'danger',
            };
            const statusColor = statusColors[item.status] || 'secondary';

            return `
                <tr>
                    <td>
                        <strong>${this.escapeHtml(item.nama_barang)}</strong><br>
                        <small class="text-muted">${this.escapeHtml(item.kode_barang)}</small>
                    </td>
                    <td>${this.escapeHtml(item.tipe_pemeliharaan)}</td>
                    <td>${new Date(item.tanggal_mulai).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })}</td>
                    <td>${this.escapeHtml(item.teknisi || '-')}</td>
                    <td>Rp ${(item.biaya || 0).toLocaleString('id-ID')}</td>
                    <td>
                        <span class="badge bg-${statusColor}">
                            ${this.escapeHtml(item.status)}
                        </span>
                    </td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <button class="btn btn-outline-primary btn-show" data-id="${item.id}" title="Lihat">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn btn-outline-info btn-edit" data-id="${item.id}" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-outline-warning btn-status" data-id="${item.id}" title="Ubah Status">
                                <i class="fas fa-refresh"></i>
                            </button>
                            <button class="btn btn-outline-danger btn-hapus" data-id="${item.id}" data-nama="${this.escapeHtml(item.nama_barang)}" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    },

    // ══════════════════════════════════════════════════════════════
    // PAGINATION
    // ══════════════════════════════════════════════════════════════

    renderPagination(total) {
        const container = document.getElementById('pagination-container');
        const totalPages = Math.ceil(total / this.perPage);

        if (totalPages <= 1) {
            container.innerHTML = '';
            return;
        }

        const maxButtons = 7;
        let startPage = Math.max(1, this.currentPage - Math.floor(maxButtons / 2));
        let endPage = Math.min(totalPages, startPage + maxButtons - 1);

        if (endPage - startPage + 1 < maxButtons) {
            startPage = Math.max(1, endPage - maxButtons + 1);
        }

        let html = '<nav><ul class="pagination justify-content-center">';

        // Previous
        if (this.currentPage > 1) {
            html += `
                <li class="page-item">
                    <button class="page-link" onclick="PemeliharaanModule.goToPage(${this.currentPage - 1})">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                </li>
            `;
        }

        // First page indicator
        if (startPage > 1) {
            html += `<li class="page-item"><button class="page-link" onclick="PemeliharaanModule.goToPage(1)">1</button></li>`;
            if (startPage > 2) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }

        // Page numbers
        for (let i = startPage; i <= endPage; i++) {
            html += `
                <li class="page-item ${i === this.currentPage ? 'active' : ''}">
                    <button class="page-link" onclick="PemeliharaanModule.goToPage(${i})">${i}</button>
                </li>
            `;
        }

        // Last page indicator
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            html += `<li class="page-item"><button class="page-link" onclick="PemeliharaanModule.goToPage(${totalPages})">${totalPages}</button></li>`;
        }

        // Next
        if (this.currentPage < totalPages) {
            html += `
                <li class="page-item">
                    <button class="page-link" onclick="PemeliharaanModule.goToPage(${this.currentPage + 1})">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </li>
            `;
        }

        html += '</ul></nav>';
        container.innerHTML = html;
    },

    goToPage(page) {
        this.currentPage = page;
        this.loadData();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    // ══════════════════════════════════════════════════════════════
    // MODALS
    // ══════════════════════════════════════════════════════════════

    openStatusModal(id) {
        document.getElementById('status-pemeliharaan-id').value = id;
        document.getElementById('status-baru').value = '';
        document.getElementById('status-keterangan').value = '';

        const modal = bootstrap.Modal.getInstance(document.getElementById('modal-status')) ||
                      new bootstrap.Modal(document.getElementById('modal-status'));
        modal.show();
    },

    openDeleteModal(id, nama) {
        document.getElementById('hapus-pemeliharaan-id').value = id;
        const modal = bootstrap.Modal.getInstance(document.getElementById('modal-hapus')) ||
                      new bootstrap.Modal(document.getElementById('modal-hapus'));
        modal.show();
    },

    async submitStatus() {
        const id = document.getElementById('status-pemeliharaan-id').value;
        const status = document.getElementById('status-baru').value;
        const keterangan = document.getElementById('status-keterangan').value;

        if (!status) {
            UI.toast('Pilih status baru', 'warning');
            return;
        }

        const btn = document.getElementById('btn-submit-status');
        btn.disabled = true;

        try {
            const response = await Api.post(App.BASE_URL + '/api/pemeliharaan/' + id + '/status', {
                status: status,
                keterangan: keterangan || null,
            });

            if (response.success) {
                UI.toast('Status berhasil diperbarui', 'success');
                bootstrap.Modal.getInstance(document.getElementById('modal-status')).hide();
                this.loadData();
            } else {
                UI.toast(response.message || 'Gagal memperbarui status', 'danger');
            }
        } catch (error) {
            UI.toast('Error: ' + error.message, 'danger');
        } finally {
            btn.disabled = false;
        }
    },

    async submitHapus() {
        const id = document.getElementById('hapus-pemeliharaan-id').value;

        const btn = document.getElementById('btn-submit-hapus');
        btn.disabled = true;

        try {
            const response = await Api.post(App.BASE_URL + '/pemeliharaan/' + id + '/hapus', {});

            if (response.success) {
                UI.toast('Pemeliharaan berhasil dihapus', 'success');
                bootstrap.Modal.getInstance(document.getElementById('modal-hapus')).hide();
                this.loadData();
            } else {
                UI.toast(response.message || 'Gagal menghapus', 'danger');
            }
        } catch (error) {
            UI.toast('Error: ' + error.message, 'danger');
        } finally {
            btn.disabled = false;
        }
    },

    // ══════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════

    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },
};
