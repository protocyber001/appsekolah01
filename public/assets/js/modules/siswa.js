/**
 * Module: Siswa
 * Fungsi: Manajemen Data Siswa (Index, Create, Edit, Delete)
 * Dependency: Api, UI, Utils dari global/
 */

const SiswaModule = {
    // State
    currentPage: 1,
    currentSearch: '',
    currentKelasId: '',
    currentTahunAjaranId: '',
    perPage: 10,
    kelasList: [],
    tahunAjaranList: [],
    tahunAjaranAktif: null,
    selectedSiswaIds: [],

    /**
     * Inisialisasi module
     */
    init() {
        // Ambil data kelas dari data-attribute jika di halaman index
        const app = document.getElementById('siswa-app');
        if (app && app.dataset.kelas) {
            try {
                this.kelasList = JSON.parse(app.dataset.kelas);
            } catch (e) {
                console.error('Error parsing kelas data:', e);
            }
        }

        // Ambil data tahun ajaran dari data-attribute
        if (app && app.dataset.tahunAjaran) {
            try {
                this.tahunAjaranList = JSON.parse(app.dataset.tahunAjaran);
            } catch (e) {
                console.error('Error parsing tahun ajaran data:', e);
            }
        }

        // Ambil tahun ajaran aktif dari data-attribute
        if (app && app.dataset.tahunAjaranAktif) {
            this.tahunAjaranAktif = parseInt(app.dataset.tahunAjaranAktif);
            // Don't auto-set currentTahunAjaranId - let it be empty until user selects filter
        }

        // Deteksi halaman
        const isIndexPage = document.getElementById('tabel-siswa') !== null;
        const isFormPage = document.getElementById('form-siswa') !== null;

        if (isIndexPage) {
            this.bindIndexEvents();
            
            // Load saved filters dari session jika ada
            const savedSearch = (app?.dataset.savedSearch || '').trim();
            const savedKelasId = parseInt(app?.dataset.savedKelasId || 0);
            const savedTahunAjaranId = parseInt(app?.dataset.savedTahunAjaranId || 0);
            
            // Check if ada saved filters
            const hasSavedFilters = savedSearch || savedKelasId > 0 || savedTahunAjaranId > 0;
            
            if (hasSavedFilters) {
                // Apply saved filters to form
                const searchInput = document.getElementById('search-siswa');
                const filterKelas = document.getElementById('filter-kelas');
                const filterTahunAjaran = document.getElementById('filter-tahun-ajaran');
                
                if (searchInput && savedSearch) searchInput.value = savedSearch;
                if (filterKelas && savedKelasId > 0) filterKelas.value = savedKelasId;
                if (filterTahunAjaran && savedTahunAjaranId > 0) filterTahunAjaran.value = savedTahunAjaranId;
                
                // Set module state
                this.currentSearch = savedSearch;
                this.currentKelasId = savedKelasId;
                this.currentTahunAjaranId = savedTahunAjaranId;
                
                // Load data dengan saved filters
                this.loadSiswa(1);
            } else {
                // No saved filters - show empty state
                this.showEmptyState();
            }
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
        const searchInput = document.getElementById('search-siswa');
        if (searchInput) {
            searchInput.addEventListener('input', Utils.debounce((e) => {
                this.currentSearch = e.target.value;
                this.currentPage = 1;
                this.loadSiswa(1);
            }, 400));
        }

        // Filter kelas
        const filterKelas = document.getElementById('filter-kelas');
        if (filterKelas) {
            filterKelas.addEventListener('change', (e) => {
                this.currentKelasId = e.target.value;
                this.currentPage = 1;
                this.loadSiswa(1);
            });
        }

        // Filter tahun ajaran
        const filterTahunAjaran = document.getElementById('filter-tahun-ajaran');
        if (filterTahunAjaran) {
            filterTahunAjaran.addEventListener('change', (e) => {
                this.currentTahunAjaranId = e.target.value;
                this.currentPage = 1;
                this.updateBulkActionUI(); // Update button visibility when filter changes
                this.loadSiswa(1);
            });
        }

        // Button: Update Semua ke Tahun Ajaran Aktif
        const btnUpdateAllToAktif = document.getElementById('btn-update-all-to-aktif');
        if (btnUpdateAllToAktif) {
            btnUpdateAllToAktif.addEventListener('click', () => {
                this.confirmUpdateTahunAjaran(null, 'semua siswa yang ditampilkan');
            });
        }

        // Reset button
        const btnReset = document.getElementById('btn-reset');
        if (btnReset) {
            btnReset.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                if (filterKelas) filterKelas.value = '';
                if (filterTahunAjaran) filterTahunAjaran.value = '';
                
                this.currentSearch = '';
                this.currentKelasId = '';
                this.currentTahunAjaranId = '';
                this.currentPage = 1;
                this.loadSiswa(1);
            });
        }

        // Modal hapus events
        this.bindModalHapusEvents();
        this.bindLoginAsEvents();
    },

    /**
     * Event binding untuk tombol "Login Sebagai"
     */
    bindLoginAsEvents() {
        document.addEventListener('click', async (e) => {
            const btn = e.target.closest('.btn-login-as');
            if (btn) {
                e.preventDefault();
                e.stopPropagation();
                
                const userId = btn.dataset.userId;
                const userName = btn.dataset.userName;

                const confirmed = await UI.confirm(`Anda yakin ingin login sebagai <strong>${userName}</strong>?`, {
                    title: 'Konfirmasi Login Sebagai',
                    confirmText: 'Ya, Login',
                    cancelText: 'Batal'
                });

                if (confirmed) {
                    UI.showLoading('Mempersiapkan sesi...');
                    try {
                        const response = await Api.post('/api/admin/login-as', { user_id: userId });
                        if (response.success) {
                            UI.showSuccess(response.message);
                            setTimeout(() => {
                                window.location.href = response.redirectUrl;
                            }, 1000);
                        } else {
                            UI.showError(response.message || 'Terjadi kesalahan.');
                        }
                    } catch (error) {
                        UI.showError('Gagal terhubung ke server.');
                        console.error(error);
                    }
                }
            }
        });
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

        // Pindah ke Gudang via tombol action
        document.addEventListener('click', (e) => {
            // Gunakan closest() untuk handle klik pada child elements (text, emoji)
            const btn = e.target.closest('.btn-gudang');
            if (btn) {
                e.preventDefault();
                e.stopPropagation();
                
                const id = btn.dataset.id;
                const nama = btn.dataset.nama;
                
                console.log('Pindah ke Gudang clicked:', { id, nama });
                this.confirmGudang(id, nama);
            }
        });
    },

    /**
     * Event binding untuk modal update tahun ajaran
     */
    bindModalUpdateTahunAjaranEvents() {
        // Update tahun ajaran via tombol action
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.btn-update-tahun-ajaran');
            if (btn) {
                e.preventDefault();
                e.stopPropagation();
                
                const id = parseInt(btn.dataset.id);
                const nama = btn.dataset.nama;
                
                console.log('Update Tahun Ajaran clicked:', { id, nama });
                this.openModalUpdateTahunAjaran([id], nama);
            }
        });

        // Bulk update button (selected siswa only)
        const btnBulkUpdate = document.getElementById('btn-bulk-update-tahun-ajaran');
        if (btnBulkUpdate) {
            btnBulkUpdate.addEventListener('click', () => {
                if (this.selectedSiswaIds.length === 0) {
                    UI.toast('Pilih minimal 1 siswa untuk diupdate', 'warning');
                    return;
                }
                this.openModalUpdateTahunAjaran(this.selectedSiswaIds);
            });
        }

        // Bulk update button untuk ALL siswa yang belum di tahun ajaran tertentu
        const btnBulkUpdateAll = document.getElementById('btn-bulk-update-tahun-ajaran-to-all');
        if (btnBulkUpdateAll) {
            btnBulkUpdateAll.addEventListener('click', () => {
                UI.toast('Mengambil data semua siswa...', 'info');
                this.openModalUpdateTahunAjaranToAll();
            });
        }

        // Close button untuk modal update tahun ajaran
        const modal = document.getElementById('modal-update-tahun-ajaran');
        if (modal) {
            const closeButtons = modal.querySelectorAll('[data-action="close"]');
            closeButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    modal.classList.remove('active');
                });
            });
        }

        // Submit button untuk modal update tahun ajaran
        const btnUpdateConfirm = document.getElementById('btn-update-tahun-ajaran-confirm');
        if (btnUpdateConfirm) {
            btnUpdateConfirm.addEventListener('click', async () => {
                const selectTahun = document.getElementById('modal-tahun-ajaran-select');
                if (!selectTahun || !selectTahun.value) {
                    UI.toast('Pilih tahun ajaran terlebih dahulu', 'warning');
                    return;
                }

                // Prioritaskan ID yang tersimpan saat modal dibuka
                // (akurat untuk mode per-baris, terpilih, dan "semua")
                let ids = this.selectedSiswaIds;
                try {
                    const stored = JSON.parse(modal?.dataset.siswaIds || 'null');
                    if (Array.isArray(stored) && stored.length > 0) {
                        ids = stored;
                    }
                } catch (err) {
                    // fallback ke selectedSiswaIds
                }

                const tahunAjaranId = parseInt(selectTahun.value);
                const naikKelas = !!(document.getElementById('modal-naik-kelas')?.checked);
                await this.updateTahunAjaran(ids, tahunAjaranId, naikKelas);
            });
        }
    },

    /**
     * Buka modal update tahun ajaran
     */
    openModalUpdateTahunAjaran(siswaIds, siswaName = null) {
        const modal = document.getElementById('modal-update-tahun-ajaran');
        if (!modal) {
            console.error('Modal update tahun ajaran tidak ditemukan');
            return;
        }

        const selectTahun = document.getElementById('modal-tahun-ajaran-select');
        const namaLabel = document.getElementById('modal-update-tahun-ajaran-nama');
        const chkNaik = document.getElementById('modal-naik-kelas');

        if (selectTahun) {
            selectTahun.value = '';
        }
        if (chkNaik) {
            chkNaik.checked = false;
        }

        if (namaLabel && siswaName) {
            namaLabel.textContent = siswaName;
        } else if (namaLabel) {
            namaLabel.textContent = `${siswaIds.length} siswa dipilih`;
        }

        // Store the siswa IDs temporarily
        modal.dataset.siswaIds = JSON.stringify(siswaIds);
        modal.dataset.updateMode = 'selected'; // Mark as selected mode

        modal.classList.add('active');
    },

    /**
     * Buka modal untuk update semua siswa ke tahun ajaran tertentu
     */
    async openModalUpdateTahunAjaranToAll() {
        const modal = document.getElementById('modal-update-tahun-ajaran');
        if (!modal) {
            console.error('Modal update tahun ajaran tidak ditemukan');
            return;
        }

        const selectTahun = document.getElementById('modal-tahun-ajaran-select');
        const namaLabel = document.getElementById('modal-update-tahun-ajaran-nama');
        const chkNaik = document.getElementById('modal-naik-kelas');

        if (selectTahun) {
            selectTahun.value = '';
        }
        if (chkNaik) {
            chkNaik.checked = false;
        }

        if (namaLabel) {
            namaLabel.textContent = 'Mengambil data siswa...';
        }

        // Get ALL siswa from current filtered view, EXCLUDING those already in this tahun_ajaran
        UI.loading(true);
        try {
            const params = {
                page: 1,
                per_page: 9999 // Get all records
            };

            if (this.currentSearch) params.search = this.currentSearch;
            if (this.currentKelasId) params.kelas_id = this.currentKelasId;
            // Exclude siswa yang sudah di tahun_ajaran yang dipilih di filter
            if (this.currentTahunAjaranId) {
                params.exclude_tahun_ajaran_id = this.currentTahunAjaranId;
            }

            const response = await Api.get('/api/siswa', params);

            if (response.success && response.data) {
                const allSiswaIds = response.data.map(s => s.id);
                modal.dataset.siswaIds = JSON.stringify(allSiswaIds);
                modal.dataset.updateMode = 'all'; // Mark as all mode
                
                if (namaLabel) {
                    namaLabel.textContent = `Semua ${allSiswaIds.length} siswa yang belum memiliki tahun ajaran ini`;
                }

                modal.classList.add('active');
            } else {
                UI.toast('Gagal mengambil data siswa', 'error');
            }
        } catch (error) {
            console.error('Error loading all siswa:', error);
            UI.toast('Terjadi kesalahan saat mengambil data siswa', 'error');
        } finally {
            UI.loading(false);
        }
    },

    /**
     * Buka modal untuk update SEMUA siswa ke tahun ajaran aktif
     */
    async openModalUpdateAllToAktif() {
        console.log('🔵 [openModalUpdateAllToAktif] START - tahunAjaranAktif:', this.tahunAjaranAktif);
        
        if (!this.tahunAjaranAktif) {
            console.log('🔴 [openModalUpdateAllToAktif] ERROR: tahunAjaranAktif tidak ada');
            UI.toast('Tahun ajaran aktif tidak ditemukan', 'error');
            return;
        }

        console.log('🔵 [openModalUpdateAllToAktif] Loading ON');
        UI.loading(true);

        try {
            // Get ALL siswa who are NOT in active tahun_ajaran
            const params = {
                page: 1,
                per_page: 9999,
                exclude_tahun_ajaran_id: this.tahunAjaranAktif
            };
            
            console.log('🔵 [openModalUpdateAllToAktif] API call START with params:', params);
            const response = await Api.get('/api/siswa', params);
            console.log('🔵 [openModalUpdateAllToAktif] API call DONE, response:', response);

            if (response.success && response.data && response.data.length > 0) {
                const allSiswaIds = response.data.map(s => s.id);
                console.log('🔵 [openModalUpdateAllToAktif] Found', allSiswaIds.length, 'siswa to update');
                
                // Show confirmation with count
                const tahunAktif = this.tahunAjaranList.find(ta => ta.id === this.tahunAjaranAktif);
                const tahunName = tahunAktif ? `${tahunAktif.tahun} - Semester ${tahunAktif.semester}` : 'Tahun Ajaran Aktif';
                
                console.log('🔵 [openModalUpdateAllToAktif] Loading OFF');
                UI.loading(false);

                console.log('🔵 [openModalUpdateAllToAktif] Creating modal with message');
                UI.modal({
                    title: 'Masukkan Siswa ke Tahun Ajaran Aktif?',
                    message: `<strong>${allSiswaIds.length} siswa</strong> yang belum terdaftar akan ditambahkan ke<br><strong>"${tahunName}"</strong>`,
                    confirmText: 'Ya, Masukkan',
                    cancelText: 'Batal',
                    onConfirm: () => {
                        console.log('🟢 [openModalUpdateAllToAktif] Modal confirmed by user');
                        this.updateTahunAjaran(allSiswaIds, this.tahunAjaranAktif);
                    },
                    onCancel: () => {
                        console.log('🟡 [openModalUpdateAllToAktif] Modal cancelled by user');
                    }
                });
            } else if (response.success && (response.data.length === 0 || !response.data)) {
                console.log('🔵 [openModalUpdateAllToAktif] All siswa already registered');
                UI.loading(false);
                UI.toast('Semua siswa sudah terdaftar di tahun ajaran aktif', 'info');
            } else {
                console.log('🔴 [openModalUpdateAllToAktif] API returned error:', response.message);
                UI.loading(false);
                UI.toast(response.message || 'Gagal mengambil data siswa', 'error');
            }
        } catch (error) {
            console.log('🔴 [openModalUpdateAllToAktif] EXCEPTION caught:', error);
            UI.loading(false);
            console.error('Error loading siswa for aktif update:', error);
            UI.toast('Terjadi kesalahan', 'error');
        }
    },

    /**
     * Update tahun ajaran untuk siswa
     *
     * @param array|int[]  siswaIds      ID siswa
     * @param int          tahunAjaranId TA tujuan
     * @param boolean      naikKelas     true = kelas ikut naik 1 tingkat
     */
    async updateTahunAjaran(siswaIds, tahunAjaranId, naikKelas = false) {
        if (!siswaIds || siswaIds.length === 0) {
            UI.toast('Tidak ada siswa yang dipilih', 'warning');
            return;
        }

        UI.loading(true);

        try {
            const response = await Api.post('/api/siswa/tahun-ajaran', {
                siswa_id: siswaIds,
                tahun_ajaran_id: tahunAjaranId,
                naik_kelas: naikKelas ? 1 : 0
            });

            if (response.success) {
                UI.toast(response.message || `${response.updated} siswa berhasil diupdate`, 'success');

                const dilewati = (response.data && response.data.dilewati) || [];
                if (dilewati.length > 0) {
                    const rincian = dilewati.slice(0, 8).join('<br>');
                    const sisa = dilewati.length > 8
                        ? `<br>... dan ${dilewati.length - 8} lainnya`
                        : '';
                    UI.modal({
                        title: 'Sebagian siswa dilewati',
                        message: `${dilewati.length} siswa dilewati:<br><br>${rincian}${sisa}`,
                        confirmText: 'Mengerti',
                        cancelText: 'Tutup'
                    });
                }
                
                const modal = document.getElementById('modal-update-tahun-ajaran');
                if (modal) {
                    modal.classList.remove('active');
                }

                // Reload data
                this.loadSiswa(this.currentPage);
            } else {
                UI.toast(response.message || 'Gagal mengupdate tahun ajaran', 'error');
            }
        } catch (error) {
            console.error('Error updating tahun ajaran:', error);
            UI.toast('Terjadi kesalahan saat mengupdate tahun ajaran', 'error');
        } finally {
            UI.loading(false);
        }
    },

    /**
     * Update UI untuk bulk action buttons
     */
    updateBulkActionUI() {
        const bulkSection = document.getElementById('bulk-action-section');
        const bulkCount = document.getElementById('bulk-selected-count');
        const btnBulkUpdate = document.getElementById('btn-bulk-update-tahun-ajaran');
        const btnBulkUpdateAll = document.getElementById('btn-bulk-update-tahun-ajaran-to-all');

        if (!bulkSection) return;

        if (this.selectedSiswaIds.length > 0) {
            bulkSection.style.display = 'block';
            if (bulkCount) {
                bulkCount.textContent = this.selectedSiswaIds.length;
            }

            // Show "Update to All" button only if:
            // 1. A tahun ajaran filter is selected
            // 2. AND it's NOT the active tahun ajaran
            if (btnBulkUpdateAll) {
                const filterTahunAjaran = document.getElementById('filter-tahun-ajaran');
                const isFilteredTahunAjaran = filterTahunAjaran && filterTahunAjaran.value;
                const isNotAktif = isFilteredTahunAjaran && parseInt(filterTahunAjaran.value) !== this.tahunAjaranAktif;

                if (isNotAktif) {
                    btnBulkUpdateAll.style.display = 'inline-block';
                } else {
                    btnBulkUpdateAll.style.display = 'none';
                }
            }
        } else {
            bulkSection.style.display = 'none';
        }
    },

    /**
     * Load data siswa dari API
     */
    async loadSiswa(page = 1) {
        const tbody = document.querySelector('#tabel-siswa tbody');
        if (!tbody) return;

        // Check if any filter is applied
        const hasFilter = this.currentSearch || this.currentKelasId || this.currentTahunAjaranId;
        if (!hasFilter) {
            this.showEmptyState();
            return;
        }

        // Show loading
        tbody.innerHTML = '<tr><td colspan="10" class="text-center">Memuat data...</td></tr>';

        try {
            const params = {
                page: page,
                per_page: this.perPage
            };

            if (this.currentSearch) params.search = this.currentSearch;
            if (this.currentKelasId) params.kelas_id = this.currentKelasId;
            if (this.currentTahunAjaranId) params.tahun_ajaran_id = this.currentTahunAjaranId;

            const response = await Api.get('/api/siswa', params);

            if (response.success && response.data) {
                this.currentPage = page;
                this.renderTabel(response.data, response.pagination);
                this.renderPagination(response.pagination);
                this.selectedSiswaIds = [];
                this.updateBulkActionUI();
            } else {
                tbody.innerHTML = '<tr><td colspan="10" class="text-center">Gagal memuat data</td></tr>';
            }
        } catch (error) {
            console.error('Error loading siswa:', error);
            tbody.innerHTML = '<tr><td colspan="10" class="text-center">Terjadi kesalahan saat memuat data</td></tr>';
        }
    },

    /**
     * Tampilkan empty state ketika belum ada filter
     */
    showEmptyState() {
        const tbody = document.querySelector('#tabel-siswa tbody');
        if (!tbody) return;

        tbody.innerHTML = `
            <tr>
                <td colspan="10" class="text-center" style="padding: 40px 20px;">
                    <p style="font-size: 16px; color: #666; margin: 0;">
                        📋 Silakan pilih filter untuk menampilkan data siswa
                    </p>
                    <p style="font-size: 14px; color: #999; margin: 5px 0 0 0;">
                        Gunakan filter Kelas, Tahun Ajaran, atau Pencarian Nama/NISN di atas
                    </p>
                </td>
            </tr>
        `;
    },

    /**
     * Render tabel siswa
     */
    renderTabel(data, pagination) {
        const tbody = document.querySelector('#tabel-siswa tbody');
        if (!tbody) return;

        if (!data || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center">Tidak ada data siswa</td></tr>';
            return;
        }

        const startNo = ((pagination.current_page - 1) * pagination.per_page) + 1;

        const html = data.map((siswa, index) => {
            const kelasNama = siswa.nama_kelas || '<span class="text-muted">—</span>';
            const tahunAjaran = siswa.tahun_ajaran ? `${siswa.tahun_ajaran} (${siswa.semester})` : '<span class="text-muted">—</span>';
            const statusBadge = this.getStatusBadge(siswa.status);

            return `
                <tr>
                    <td><input type="checkbox" class="form-check-input checkbox-select-siswa" data-id="${siswa.id}"></td>
                    <td>${startNo + index}</td>
                    <td>${Utils.escapeHtml(siswa.nisn)}</td>
                    <td>${Utils.escapeHtml(siswa.nama)}</td>
                    <td>${kelasNama}</td>
                    <td>${siswa.jenis_kelamin === 'L' ? 'L' : 'P'}</td>
                    <td>${tahunAjaran}</td>
                    <td>${statusBadge}</td>
                    <td>
                        <div class="action-buttons">
                            <a href="${App.BASE_URL}/siswa/${siswa.id}/edit" class="btn btn-sm btn-edit" title="Edit">
                                <i class="fas fa-pencil-alt"></i>
                            </a>
                            <button class="btn btn-sm btn-gudang" 
                                    data-id="${siswa.id}" 
                                    data-nama="${Utils.escapeHtml(siswa.nama)}" 
                                    title="Pindah ke Gudang">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                            ${(App.USER && App.USER.role === 'admin' && !App.IS_IMPERSONATING) ? `
                            <button class="btn btn-sm btn-login-as" 
                                    data-user-id="${siswa.user_id}" 
                                    data-user-name="${Utils.escapeHtml(siswa.nama)}"
                                    title="Login Sebagai ${Utils.escapeHtml(siswa.nama)}">
                                <i class="fas fa-user-secret"></i>
                            </button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        tbody.innerHTML = html;
    },

    /**
     * Helper: Generate status badge
     */
    getStatusBadge(status) {
        const badgeMap = {
            'aktif': 'success',
            'alumni': 'secondary',
            'pindah': 'warning',
            'keluar': 'danger'
        };
        const badgeType = badgeMap[status] || 'secondary';
        return `<span class="badge badge-${badgeType}">${Utils.capitalize(status)}</span>`;
    },

    /**
     * Render pagination
     */
    renderPagination(pagination) {
        const container = document.getElementById('pagination-siswa');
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

        html += `<span class="page-info">Total: ${total} siswa</span>`;
        html += '</div>';

        container.innerHTML = html;

        // Bind pagination click events
        container.querySelectorAll('.page-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const page = parseInt(btn.dataset.page);
                this.loadSiswa(page);
            });
        });
    },

    /**
     * Konfirmasi pindah ke Gudang
     */
    confirmGudang(id, nama) {
        const modal = document.getElementById('modal-hapus');
        const namaPlaceholder = document.getElementById('modal-nama-siswa');
        const btnConfirm = document.getElementById('btn-confirm-hapus');

        if (!modal) {
            console.error('Modal hapus tidak ditemukan');
            return;
        }
        
        if (!namaPlaceholder || !btnConfirm) {
            console.error('Element modal tidak lengkap');
            return;
        }

        // Update nama siswa
        namaPlaceholder.textContent = nama;
        
        // Update title dan message modal
        const modalTitle = modal.querySelector('.modal-title');
        const modalMessage = modal.querySelector('.modal-message');
        
        if (modalTitle) {
            modalTitle.textContent = 'Pindah ke Gudang?';
        }
        
        if (modalMessage) {
            modalMessage.innerHTML = `Siswa <strong>${Utils.escapeHtml(nama)}</strong> akan dipindahkan ke Gudang.<br>
                Data tidak hilang dan dapat dikembalikan kapan saja oleh Admin.`;
        }
        
        // Update text tombol konfirmasi
        btnConfirm.textContent = 'Pindah ke Gudang';
        btnConfirm.className = 'btn btn-warning'; // Ubah warna dari danger ke warning
        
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
     * Pindah siswa ke Gudang (soft delete)
     */
    async pindahKeGudang(id) {
        UI.loading(true);

        try {
            const formData = new FormData();
            formData.append('csrf_token', App.CSRF_TOKEN);

            const response = await Api.postForm(`/siswa/${id}/hapus`, formData);

            if (response.success) {
                UI.toast(response.message || 'Siswa dipindahkan ke Gudang', 'success');
                this.loadSiswa(this.currentPage);
            } else {
                UI.toast(response.message || 'Gagal memindahkan siswa ke Gudang', 'error');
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
        // Initialize location selectors
        this.initLocationSelectors();

        // Tab switching
        const tabButtons = document.querySelectorAll('.tab-btn');
        if (tabButtons.length > 0) {
            tabButtons.forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    const tabName = btn.dataset.tab;
                    this.switchTab(tabName);
                });
            });
        }

        const form = document.getElementById('form-siswa');
        if (!form) return;

        // Preview foto
        const fotoInput = document.getElementById('foto');
        if (fotoInput) {
            fotoInput.addEventListener('change', (e) => {
                this.previewFoto(e.target);
            });
        }

        // Setup password suggestion button
        this.setupPasswordSuggestion();

        // Submit form
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            await this.submitForm(form);
        });
    },

    /**
     * Switch active tab
     */
    switchTab(tabName) {
        // Remove active class from all buttons and panes
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelectorAll('.tab-pane').forEach(pane => {
            pane.classList.remove('active');
        });

        // Add active class to selected tab button and pane
        document.querySelector(`[data-tab="${tabName}"].tab-btn`)?.classList.add('active');
        document.querySelector(`[data-tab="${tabName}"].tab-pane`)?.classList.add('active');
    },

    /**
     * Preview foto sebelum upload
     */
    previewFoto(input) {
        const preview = document.getElementById('foto-preview');
        const errorSpan = document.getElementById('error-foto');

        if (!preview) return;

        // Clear previous
        preview.innerHTML = '';
        if (errorSpan) errorSpan.textContent = '';

        if (input.files && input.files[0]) {
            const file = input.files[0];

            // Validate MIME type
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                if (errorSpan) errorSpan.textContent = 'Format file harus JPG, PNG, atau WebP';
                input.value = '';
                return;
            }

            // Validate size (2MB)
            if (file.size > 2 * 1024 * 1024) {
                if (errorSpan) errorSpan.textContent = 'Ukuran file maksimal 2MB';
                input.value = '';
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = (e) => {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.className = 'foto-preview-img';
                preview.appendChild(img);
            };
            reader.readAsDataURL(file);
        }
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

        // Validasi: pastikan action bukan URL API
        if (action.includes('/api/')) {
            console.warn('WARNING: Action URL menggunakan /api/ endpoint:', action);
        }

        const originalText = btnSubmit.textContent;
        btnSubmit.disabled = true;
        btnSubmit.textContent = 'Menyimpan...';

        try {
            const formData = new FormData(form);
            
            console.log('Submitting form to:', action);
            console.log('Method: POST (via Api.postForm)');

            const response = await Api.postForm(action, formData);

            console.log('Form response:', response);
            console.log('Type of response:', typeof response);
            console.log('response.success:', response?.success);
            console.log('response.errors:', response?.errors);

            // Check explicitly for success === true
            if (response && response.success === true) {
                UI.toast(response.message || 'Data berhasil disimpan', 'success');
                
                // Redirect ke detail setelah 1.5 detik
                setTimeout(() => {
                    const fallbackRedirect = action.replace(/\/edit\/?$/, '');
                    window.location.href = response.data?.redirect || fallbackRedirect;
                }, 1500);
            } else {
                // Handle validation errors atau error lainnya
                console.log('Handling error response...');
                
                if (response && response.errors && typeof response.errors === 'object') {
                    console.log('Found validation errors:', Object.keys(response.errors));
                    
                    let firstErrorField = null;
                    let firstErrorTab = null;
                    const fieldTabMap = {
                        'nama_lengkap': 'akun',
                        'email': 'akun',
                        'password': 'akun',
                        'password_confirmation': 'akun',
                        'nisn': 'data-siswa',
                        'nis': 'data-siswa',
                        'jenis_kelamin': 'data-siswa',
                        'kelas_id': 'data-siswa',
                        'tempat_lahir': 'data-siswa',
                        'tanggal_lahir': 'data-siswa',
                        'agama': 'data-siswa',
                        'no_hp': 'data-siswa',
                        'alamat': 'data-siswa',
                        'nama_ayah': 'orang-tua',
                        'nama_ibu': 'orang-tua',
                        'pekerjaan_ayah': 'orang-tua',
                        'pekerjaan_ibu': 'orang-tua',
                        'no_hp_ortu': 'orang-tua',
                        'foto': 'foto',
                        'tanggal_masuk': 'tambahan',
                        'status': 'tambahan'
                    };
                    
                    Object.keys(response.errors).forEach(field => {
                        console.log(`Processing error for field: ${field}`);
                        
                        const errorSpan = document.getElementById(`error-${field}`);
                        const input = document.getElementById(field);

                        console.log(`  - Error span found: ${!!errorSpan}`);
                        console.log(`  - Input element found: ${!!input}`);

                        if (errorSpan) {
                            errorSpan.textContent = response.errors[field];
                        }
                        if (input) {
                            input.classList.add('error');
                            if (!firstErrorField) {
                                firstErrorField = input;
                                firstErrorTab = fieldTabMap[field];
                            }
                        }
                    });

                    // Switch to tab dengan error pertama
                    if (firstErrorTab) {
                        this.switchTab(firstErrorTab);
                    }

                    // Scroll ke field pertama yang error
                    if (firstErrorField) {
                        firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        setTimeout(() => firstErrorField.focus(), 300);
                    }

                    const errorCount = Object.keys(response.errors).length;
                    UI.toast(`Validasi gagal. ${errorCount} kesalahan ditemukan.`, 'error');
                } else {
                    // Error tanpa detail errors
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
    },

    /**
     * Generate readable random password
     * Format: word-word-word-3digits
     * Example: harimau-makan-kecap-553
     */
    generateReadablePassword() {
        // Daftar kata bangunan (konsonan-vokal berpasangan)
        const words = [
            // Kata dengan 2-3 suku kata
            'harimau', 'makan', 'kecap', 'rotan', 'bayar', 'gajian', 'pajak',
            'modal', 'nakal', 'pohon', 'rambut', 'motor', 'mobil', 'tanjak',
            'rumah', 'pintu', 'jendela', 'kursi', 'meja', 'lemari', 'kasur',
            'bantal', 'sepatu', 'baju', 'celana', 'jaket', 'topi', 'sabuk',
            'kantong', 'tas', 'kotak', 'papan', 'pensil', 'pulpen', 'kertas',
            'buku', 'album', 'kaset', 'radio', 'televisi', 'telepon', 'lampu',
            'kompor', 'piring', 'gelas', 'cangkir', 'sendok', 'garpu', 'pisau',
            'gunting', 'jarum', 'benang', 'kereta', 'kapal', 'pesawat', 'balon',
            'boneka', 'mainan', 'patung', 'lukisan', 'cermin', 'lilin', 'bunga',
            'pohon', 'rumput', 'daun', 'akar', 'biji', 'batu', 'pasir', 'tanah',
            'air', 'api', 'angin', 'awan', 'hujan', 'petir', 'bintang', 'bulan',
            'matahari', 'terang', 'gelap', 'panas', 'dingin', 'basah', 'kering',
            'keras', 'lembut', 'halus', 'kasar', 'bau', 'rasa', 'rasA', 'suara',
            'nyaring', 'sunyi', 'merdu', 'indah', 'cantik', 'tampan', 'jelek',
            'sibuk', 'malas', 'rajin', 'pintar', 'bodoh', 'kaya', 'miskin', 'kuat'
        ];

        // Ambil 3 kata acak
        const word1 = words[Math.floor(Math.random() * words.length)];
        const word2 = words[Math.floor(Math.random() * words.length)];
        const word3 = words[Math.floor(Math.random() * words.length)];

        // Generate 3 digit acak
        const digits = Math.floor(Math.random() * 900) + 100; // 100-999

        return `${word1}-${word2}-${word3}-${digits}`;
    },

    /**
     * Initialize location selectors for Tempat Lahir and Alamat
     */
    initLocationSelectors() {
        // Load provinsi options
        Promise.all([
            this.loadProvinsiLahir(),
            this.loadProvinsiAlamat()
        ]).then(() => {
            this.restoreLocationLahirFromCodes();
            this.restoreLocationAlamatFromCodes();
        }).catch(error => {
            console.error('Error initializing locations:', error);
        });

        // Tempat Lahir change handlers
        const provLahir = document.getElementById('provinsi_lahir');
        const kabLahir = document.getElementById('kabupaten_lahir');
        const kecLahir = document.getElementById('kecamatan_lahir');
        const desLahir = document.getElementById('desa_lahir');

        if (provLahir) {
            provLahir.addEventListener('change', async (e) => {
                document.getElementById('provinsi_lahir_code').value = e.target.value;
                if (e.target.value) {
                    await this.loadKabupatenLahir(e.target.value);
                    // Clear lower levels
                    document.getElementById('kabupaten_lahir_code').value = '';
                    document.getElementById('kecamatan_lahir_code').value = '';
                    document.getElementById('desa_lahir_code').value = '';
                }
            });
        }

        if (kabLahir) {
            kabLahir.addEventListener('change', async (e) => {
                document.getElementById('kabupaten_lahir_code').value = e.target.value;
                if (e.target.value) {
                    await this.loadKecamatanLahir(e.target.value);
                    document.getElementById('kecamatan_lahir_code').value = '';
                    document.getElementById('desa_lahir_code').value = '';
                }
            });
        }

        if (kecLahir) {
            kecLahir.addEventListener('change', async (e) => {
                document.getElementById('kecamatan_lahir_code').value = e.target.value;
                if (e.target.value) {
                    await this.loadDesaLahir(e.target.value);
                    document.getElementById('desa_lahir_code').value = '';
                }
            });
        }

        if (desLahir) {
            desLahir.addEventListener('change', (e) => {
                document.getElementById('desa_lahir_code').value = e.target.value;
            });
        }

        // Alamat change handlers
        const provAlamat = document.getElementById('provinsi_alamat_siswa');
        const kabAlamat = document.getElementById('kabupaten_alamat_siswa');
        const kecAlamat = document.getElementById('kecamatan_alamat_siswa');
        const desAlamat = document.getElementById('desa_alamat_siswa');

        if (provAlamat) {
            provAlamat.addEventListener('change', async (e) => {
                document.getElementById('provinsi_alamat_code').value = e.target.value;
                if (e.target.value) {
                    await this.loadKabupatenAlamat(e.target.value);
                    document.getElementById('kabupaten_alamat_code').value = '';
                    document.getElementById('kecamatan_alamat_code').value = '';
                    document.getElementById('desa_alamat_code').value = '';
                }
            });
        }

        if (kabAlamat) {
            kabAlamat.addEventListener('change', async (e) => {
                document.getElementById('kabupaten_alamat_code').value = e.target.value;
                if (e.target.value) {
                    await this.loadKecamatanAlamat(e.target.value);
                    document.getElementById('kecamatan_alamat_code').value = '';
                    document.getElementById('desa_alamat_code').value = '';
                }
            });
        }

        if (kecAlamat) {
            kecAlamat.addEventListener('change', async (e) => {
                document.getElementById('kecamatan_alamat_code').value = e.target.value;
                if (e.target.value) {
                    await this.loadDesaAlamat(e.target.value);
                    document.getElementById('desa_alamat_code').value = '';
                }
            });
        }

        if (desAlamat) {
            desAlamat.addEventListener('change', (e) => {
                document.getElementById('desa_alamat_code').value = e.target.value;
            });
        }
    },

    async loadProvinsiLahir() {
        const select = document.getElementById('provinsi_lahir');
        if (!select) return;
        try {
            const response = await Api.get('/api/locations/provinsi');
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Provinsi —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading provinsi lahir:', error);
        }
    },

    async loadKabupatenLahir(code) {
        const select = document.getElementById('kabupaten_lahir');
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/kabupaten/${code}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Kabupaten —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading kabupaten:', error);
        }
    },

    async loadKecamatanLahir(code) {
        const select = document.getElementById('kecamatan_lahir');
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/kecamatan/${code}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Kecamatan —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading kecamatan:', error);
        }
    },

    async loadDesaLahir(code) {
        const select = document.getElementById('desa_lahir');
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/desa/${code}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Desa —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading desa:', error);
        }
    },

    async loadProvinsiAlamat() {
        const select = document.getElementById('provinsi_alamat_siswa');
        if (!select) return;
        try {
            const response = await Api.get('/api/locations/provinsi');
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Provinsi —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading provinsi alamat:', error);
        }
    },

    async loadKabupatenAlamat(code) {
        const select = document.getElementById('kabupaten_alamat_siswa');
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/kabupaten/${code}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Kabupaten —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading kabupaten alamat:', error);
        }
    },

    async loadKecamatanAlamat(code) {
        const select = document.getElementById('kecamatan_alamat_siswa');
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/kecamatan/${code}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Kecamatan —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading kecamatan alamat:', error);
        }
    },

    async loadDesaAlamat(code) {
        const select = document.getElementById('desa_alamat_siswa');
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/desa/${code}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Desa —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading desa alamat:', error);
        }
    },

    async restoreLocationLahirFromCodes() {
        const provCode = document.getElementById('provinsi_lahir_code')?.value;
        if (!provCode) return;

        try {
            const provSelect = document.getElementById('provinsi_lahir');
            if (provSelect && provSelect.querySelector(`option[value="${provCode}"]`)) {
                provSelect.value = provCode;

                const kabCode = document.getElementById('kabupaten_lahir_code')?.value;
                if (kabCode) {
                    await this.loadKabupatenLahir(provCode);
                    const kabSelect = document.getElementById('kabupaten_lahir');
                    if (kabSelect && kabSelect.querySelector(`option[value="${kabCode}"]`)) {
                        kabSelect.value = kabCode;

                        const kecCode = document.getElementById('kecamatan_lahir_code')?.value;
                        if (kecCode) {
                            await this.loadKecamatanLahir(kabCode);
                            const kecSelect = document.getElementById('kecamatan_lahir');
                            if (kecSelect && kecSelect.querySelector(`option[value="${kecCode}"]`)) {
                                kecSelect.value = kecCode;

                                const desCode = document.getElementById('desa_lahir_code')?.value;
                                if (desCode) {
                                    await this.loadDesaLahir(kecCode);
                                    const desSelect = document.getElementById('desa_lahir');
                                    if (desSelect && desSelect.querySelector(`option[value="${desCode}"]`)) {
                                        desSelect.value = desCode;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        } catch (error) {
            console.error('Error restoring tempat lahir:', error);
        }
    },

    async restoreLocationAlamatFromCodes() {
        const provCode = document.getElementById('provinsi_alamat_code')?.value;
        if (!provCode) return;

        try {
            const provSelect = document.getElementById('provinsi_alamat_siswa');
            if (provSelect && provSelect.querySelector(`option[value="${provCode}"]`)) {
                provSelect.value = provCode;

                const kabCode = document.getElementById('kabupaten_alamat_code')?.value;
                if (kabCode) {
                    await this.loadKabupatenAlamat(provCode);
                    const kabSelect = document.getElementById('kabupaten_alamat_siswa');
                    if (kabSelect && kabSelect.querySelector(`option[value="${kabCode}"]`)) {
                        kabSelect.value = kabCode;

                        const kecCode = document.getElementById('kecamatan_alamat_code')?.value;
                        if (kecCode) {
                            await this.loadKecamatanAlamat(kabCode);
                            const kecSelect = document.getElementById('kecamatan_alamat_siswa');
                            if (kecSelect && kecSelect.querySelector(`option[value="${kecCode}"]`)) {
                                kecSelect.value = kecCode;

                                const desCode = document.getElementById('desa_alamat_code')?.value;
                                if (desCode) {
                                    await this.loadDesaAlamat(kecCode);
                                    const desSelect = document.getElementById('desa_alamat_siswa');
                                    if (desSelect && desSelect.querySelector(`option[value="${desCode}"]`)) {
                                        desSelect.value = desCode;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        } catch (error) {
            console.error('Error restoring alamat:', error);
        }
    },

    /**
     * Event handler untuk tombol "Saran Password"
     */
    setupPasswordSuggestion() {
        const suggestBtn = document.getElementById('suggest-password-btn');
        const passwordInput = document.getElementById('password');
        const confirmInput = document.getElementById('password_confirmation');

        if (!suggestBtn || !passwordInput) return;

        suggestBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const newPassword = this.generateReadablePassword();
            passwordInput.value = newPassword;
            if (confirmInput) confirmInput.value = newPassword;
            
            // Show notification
            UI.toast(`Password disarankan: <strong>${newPassword}</strong>`, 'info');
        });
    }
};

// Auto-init when DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => SiswaModule.init());
} else {
    SiswaModule.init();
}

// Export to window
window.SiswaModule = SiswaModule;
