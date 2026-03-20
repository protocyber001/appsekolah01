/**
 * Module: Guru
 * Fungsi: Manajemen Data Guru (Index, Create, Edit, Delete)
 * Dependency: Api, UI, Utils dari global/
 */

const GuruModule = {
    // State
    currentPage: 1,
    currentSearch: '',
    perPage: 10,

    /**
     * Inisialisasi module
     */
    init() {
        // Deteksi halaman
        const isIndexPage = document.getElementById('tabel-guru') !== null;
        const isFormPage = document.getElementById('form-guru') !== null;

        if (isIndexPage) {
            this.bindIndexEvents();
            this.loadGuru(1);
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
        const searchInput = document.getElementById('search-guru');
        if (searchInput) {
            searchInput.addEventListener('input', Utils.debounce((e) => {
                this.currentSearch = e.target.value;
                this.currentPage = 1;
                this.loadGuru(1);
            }, 400));
        }

        // Reset button
        const btnReset = document.getElementById('btn-reset');
        if (btnReset) {
            btnReset.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                this.currentSearch = '';
                this.currentPage = 1;
                this.loadGuru(1);
            });
        }

        // Modal hapus events
        this.bindModalHapusEvents();
        this.bindLoginAsEvents();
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
     * Load data guru dari API
     */
    async loadGuru(page = 1) {
        const tbody = document.querySelector('#tabel-guru tbody');
        if (!tbody) return;

        // Show loading
        tbody.innerHTML = '<tr><td colspan="9" class="text-center">Memuat data...</td></tr>';

        try {
            const params = {
                page: page,
                per_page: this.perPage
            };

            if (this.currentSearch) params.search = this.currentSearch;

            const response = await Api.get('/api/guru', params);

            if (response.success && response.data) {
                this.currentPage = page;
                this.renderTabel(response.data, response.pagination);
                this.renderPagination(response.pagination);
            } else {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center">Gagal memuat data</td></tr>';
            }
        } catch (error) {
            console.error('Error loading guru:', error);
            tbody.innerHTML = '<tr><td colspan="9" class="text-center">Terjadi kesalahan saat memuat data</td></tr>';
        }
    },

    /**
     * Render tabel guru
     */
    renderTabel(data, pagination) {
        const tbody = document.querySelector('#tabel-guru tbody');
        if (!tbody) return;

        if (!data || data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center">Tidak ada data guru</td></tr>';
            return;
        }

        const startNo = ((pagination.current_page - 1) * pagination.per_page) + 1;

        const html = data.map((guru, index) => {
            // Use foto_url from API response (properly constructed on backend)
            const fotoUrl = guru.foto_url || `${App.BASE_URL}/assets/img/avatar-placeholder.png`;

            const statusBadge = this.getStatusBadge(guru.status);
            const mapelDisplay = guru.mapel_diampu || '<span class="text-muted">—</span>';
            const waliDisplay = guru.wali_kelas_diampu || '<span class="text-muted">—</span>';

            return `
                <tr>
                    <td>${startNo + index}</td>
                    <td>
                        <img src="${fotoUrl}" 
                             alt="${Utils.escapeHtml(guru.nama)}" 
                             class="foto-thumb" 
                             onerror="this.onerror=null;this.src='${App.BASE_URL}/assets/img/avatar-placeholder.png'">
                    </td>
                    <td>${Utils.escapeHtml(guru.nip)}</td>
                    <td>${Utils.escapeHtml(guru.nama)}${guru.gelar_belakang ? ', ' + Utils.escapeHtml(guru.gelar_belakang) : ''}</td>
                    <td>${mapelDisplay}</td>
                    <td>${guru.jenis_kelamin === 'L' ? 'L' : 'P'}</td>
                    <td>${waliDisplay}</td>
                    <td>${statusBadge}</td>
                    <td>
                        <div class="action-buttons">
                            <a href="${App.BASE_URL}/guru/${guru.id}/edit" class="btn btn-sm btn-edit" title="Edit">
                                <i class="fas fa-pencil-alt"></i>
                            </a>
                            <button class="btn btn-sm btn-gudang" 
                                    data-id="${guru.id}" 
                                    data-nama="${Utils.escapeHtml(guru.nama)}" 
                                    title="Pindah ke Gudang">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                            
                            ${(App.USER && App.USER.role === 'admin' && !App.IS_IMPERSONATING) ? `
                            <button class="btn btn-sm btn-login-as" 
                                    data-user-id="${guru.user_id}" 
                                    data-user-name="${Utils.escapeHtml(guru.nama)}"
                                    title="Login Sebagai ${Utils.escapeHtml(guru.nama)}">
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
            'cuti': 'warning',
            'pensiun': 'secondary',
        };
        const badgeType = badgeMap[status] || 'secondary';
        return `<span class="badge badge-${badgeType}">${Utils.capitalize(status)}</span>`;
    },

    /**
     * Render pagination
     */
    renderPagination(pagination) {
        const container = document.getElementById('pagination-guru');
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

        html += `<span class="page-info">Total: ${total} guru</span>`;
        html += '</div>';

        container.innerHTML = html;

        // Bind pagination click events
        container.querySelectorAll('.page-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const page = parseInt(btn.dataset.page);
                this.loadGuru(page);
            });
        });
    },

    /**
     * Konfirmasi pindah ke Gudang
     */
    confirmGudang(id, nama) {
        const modal = document.getElementById('modal-hapus');
        const namaPlaceholder = document.getElementById('modal-nama-guru');
        const btnConfirm = document.getElementById('btn-confirm-hapus');

        if (!modal) {
            console.error('Modal hapus tidak ditemukan');
            return;
        }
        
        if (!namaPlaceholder || !btnConfirm) {
            console.error('Element modal tidak lengkap');
            return;
        }

        // Update nama guru
        namaPlaceholder.textContent = nama;
        
        // Update title dan message modal
        const modalTitle = modal.querySelector('.modal-title');
        const modalMessage = modal.querySelector('.modal-message');
        
        if (modalTitle) {
            modalTitle.textContent = 'Pindah ke Gudang?';
        }
        
        if (modalMessage) {
            modalMessage.innerHTML = `Guru <strong>${Utils.escapeHtml(nama)}</strong> akan dipindahkan ke Gudang.<br>
                Data tidak hilang dan dapat dikembalikan kapan saja oleh Admin.`;
        }
        
        // Update text tombol konfirmasi
        btnConfirm.textContent = 'Pindah ke Gudang';
        btnConfirm.className = 'btn btn-warning';
        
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
     * Pindah guru ke Gudang (soft delete)
     */
    async pindahKeGudang(id) {
        UI.loading(true);

        try {
            const formData = new FormData();
            formData.append('csrf_token', App.CSRF_TOKEN);

            const response = await Api.postForm(`/guru/${id}/hapus`, formData);

            if (response.success) {
                UI.toast(response.message || 'Guru dipindahkan ke Gudang', 'success');
                this.loadGuru(this.currentPage);
            } else {
                UI.toast(response.message || 'Gagal memindahkan guru ke Gudang', 'error');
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

        const form = document.getElementById('form-guru');
        if (!form) return;

        // Preview foto
        const fotoInput = document.getElementById('foto');
        if (fotoInput) {
            fotoInput.addEventListener('change', (e) => {
                this.previewFoto(e.target);
            });
        }

        // Suggest password button
        const suggestBtn = document.getElementById('suggest-password-btn');
        if (suggestBtn) {
            suggestBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.suggestPassword();
            });
        }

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
                if (errorSpan) errorSpan.textContent = 'Format foto harus JPG, PNG, atau WEBP.';
                input.value = '';
                return;
            }

            // Validate size (2MB)
            if (file.size > 2 * 1024 * 1024) {
                if (errorSpan) errorSpan.textContent = 'Ukuran foto maksimal 2 MB.';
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
     * Generate strong password dan fill form
     */
    suggestPassword() {
        const password = this.generateStrongPassword();
        const passwordField = document.getElementById('password');
        const confirmField = document.getElementById('password_confirmation');
        
        if (passwordField && confirmField) {
            passwordField.value = password;
            confirmField.value = password;
            
            // Clear any existing errors
            const errorSpan = document.getElementById('error-password');
            if (errorSpan) {
                errorSpan.textContent = '';
            }
            
            // Show tooltip
            UI.toast(`Password: ${password}`, 'info');
            
            // Switch to password tab
            this.switchTab('akun');
            
            // Focus password field
            passwordField.focus();
        }
    },

    /**
     * Generate strong password (12 karakter: uppercase, lowercase, number, special)
     */
    generateStrongPassword() {
        const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        const lowercase = 'abcdefghijklmnopqrstuvwxyz';
        const numbers = '0123456789';
        const special = '!@#$%^&*_-+=';
        
        const allChars = uppercase + lowercase + numbers + special;
        
        let password = '';
        
        // Pastikan ada minimal 1 dari setiap tipe
        password += uppercase[Math.floor(Math.random() * uppercase.length)];
        password += lowercase[Math.floor(Math.random() * lowercase.length)];
        password += numbers[Math.floor(Math.random() * numbers.length)];
        password += special[Math.floor(Math.random() * special.length)];
        
        // Isi sisa dengan random chars (total 12)
        for (let i = password.length; i < 12; i++) {
            password += allChars[Math.floor(Math.random() * allChars.length)];
        }
        
        // Shuffle password
        password = password.split('').sort(() => Math.random() - 0.5).join('');
        
        return password;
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
                
                // Redirect ke index setelah 1.5 detik
                setTimeout(() => {
                    window.location.href = `${App.BASE_URL}/guru`;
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
                        'nip': 'data-guru',
                        'jenis_kelamin': 'data-guru',
                        'tempat_lahir': 'data-guru',
                        'tanggal_lahir': 'data-guru',
                        'no_hp': 'data-guru',
                        'alamat': 'data-guru',
                        'gelar_belakang': 'data-guru',
                        'mapel_ids': 'mapel',
                        'foto': 'foto'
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
    }
};

// Auto-init when DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => GuruModule.init());
} else {
    GuruModule.init();
}

// Export to window
window.GuruModule = GuruModule;
