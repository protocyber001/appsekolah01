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

        // Location selector binding
        this.initLocationSelectors();
    },

    /**
     * Initialize location selectors untuk tempat lahir dan alamat
     */
    initLocationSelectors() {
        // Load provinsi untuk both location types on page load
        // IMPORTANT: Await these to complete before restoring values
        Promise.all([this.loadProvinsi(), this.loadProvinsiAlamat()])
            .then(() => {
                // Now that options are loaded, restore the saved values
                this.restoreLocationLevelsFromCodes();
                this.restoreAlamatLocationLevelsFromCodes();
            })
            .catch(error => {
                console.error('Error initializing locations:', error);
            });

        // ═══════════════════════════════════════════════════════════════════════
        // TEMPAT LAHIR (Birth Location) Selectors
        // ═══════════════════════════════════════════════════════════════════════
        const provinsiSelect = document.getElementById('provinsi');
        const kabupatenSelect = document.getElementById('kabupaten');
        const kecamatanSelect = document.getElementById('kecamatan');
        const desaSelect = document.getElementById('desa');

        if (provinsiSelect) {
            provinsiSelect.addEventListener('change', (e) => {
                const code = e.target.value;
                // Save provinsi code
                document.getElementById('provinsi_lahir_code').value = code;
                if (code) {
                    this.loadKabupaten(code);
                } else {
                    this.clearLocationLevel('kabupaten');
                    // Clear lower levels
                    document.getElementById('kabupaten_lahir_code').value = '';
                    document.getElementById('kecamatan_lahir_code').value = '';
                    document.getElementById('desa_lahir_code').value = '';
                }
            });
        }

        if (kabupatenSelect) {
            kabupatenSelect.addEventListener('change', (e) => {
                const code = e.target.value;
                // Save kabupaten code
                document.getElementById('kabupaten_lahir_code').value = code;
                if (code) {
                    this.loadKecamatan(code);
                } else {
                    this.clearLocationLevel('kecamatan');
                    // Clear lower levels
                    document.getElementById('kecamatan_lahir_code').value = '';
                    document.getElementById('desa_lahir_code').value = '';
                }
            });
        }

        if (kecamatanSelect) {
            kecamatanSelect.addEventListener('change', (e) => {
                const code = e.target.value;
                // Save kecamatan code
                document.getElementById('kecamatan_lahir_code').value = code;
                if (code) {
                    this.loadDesa(code);
                } else {
                    this.clearLocationLevel('desa');
                    // Clear lower levels
                    document.getElementById('desa_lahir_code').value = '';
                }
            });
        }

        if (desaSelect) {
            desaSelect.addEventListener('change', (e) => {
                const code = e.target.value;
                // Save desa code
                document.getElementById('desa_lahir_code').value = code;
                this.updateTempatLahir();
            });
        }

        // ═══════════════════════════════════════════════════════════════════════
        // ALAMAT DOMISILI (Address Location) Selectors
        // ═══════════════════════════════════════════════════════════════════════
        const provinsiAlamatSelect = document.getElementById('provinsi_alamat');
        const kabupatenAlamatSelect = document.getElementById('kabupaten_alamat');
        const kecamatanAlamatSelect = document.getElementById('kecamatan_alamat');
        const desaAlamatSelect = document.getElementById('desa_alamat');

        if (provinsiAlamatSelect) {
            provinsiAlamatSelect.addEventListener('change', (e) => {
                const code = e.target.value;
                // Save provinsi code
                document.getElementById('provinsi_alamat_code').value = code;
                if (code) {
                    this.loadKabupatenAlamat(code);
                } else {
                    this.clearLocationLevelAlamat('kabupaten_alamat');
                    // Clear lower levels
                    document.getElementById('kabupaten_alamat_code').value = '';
                    document.getElementById('kecamatan_alamat_code').value = '';
                    document.getElementById('desa_alamat_code').value = '';
                }
                this.updateAlamatLocationCode();
            });
        }

        if (kabupatenAlamatSelect) {
            kabupatenAlamatSelect.addEventListener('change', (e) => {
                const code = e.target.value;
                // Save kabupaten code
                document.getElementById('kabupaten_alamat_code').value = code;
                if (code) {
                    this.loadKecamatanAlamat(code);
                } else {
                    this.clearLocationLevelAlamat('kecamatan_alamat');
                    // Clear lower levels
                    document.getElementById('kecamatan_alamat_code').value = '';
                    document.getElementById('desa_alamat_code').value = '';
                }
                this.updateAlamatLocationCode();
            });
        }

        if (kecamatanAlamatSelect) {
            kecamatanAlamatSelect.addEventListener('change', (e) => {
                const code = e.target.value;
                // Save kecamatan code
                document.getElementById('kecamatan_alamat_code').value = code;
                if (code) {
                    this.loadDesaAlamat(code);
                } else {
                    this.clearLocationLevelAlamat('desa_alamat');
                    // Clear lower levels
                    document.getElementById('desa_alamat_code').value = '';
                }
                this.updateAlamatLocationCode();
            });
        }

        if (desaAlamatSelect) {
            desaAlamatSelect.addEventListener('change', (e) => {
                const code = e.target.value;
                // Save desa code
                document.getElementById('desa_alamat_code').value = code;
                this.updateAlamatLocationCode();
            });
        }

        // Initialize based on existing data
        this.restoreLocationLevelsFromCodes();
        this.restoreAlamatLocationLevelsFromCodes();
    },

    /**
     * Load provinsi dari API
     */
    async loadProvinsi() {
        const select = document.getElementById('provinsi');
        const spinner = document.getElementById('spinner-provinsi');
        
        try {
            // Show loading state
            if (spinner) spinner.style.display = 'inline-block';
            
            const response = await Api.get('/api/locations/provinsi');

            if (response.success && response.data) {
                if (!select) return;

                // Build options
                let html = '<option value="">— Pilih Provinsi —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });

                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading provinsi:', error);
        } finally {
            // Hide loading state
            if (spinner) spinner.style.display = 'none';
        }
    },

    /**
     * Load kabupaten berdasarkan provinsi code
     */
    async loadKabupaten(provinsiCode) {
        const select = document.getElementById('kabupaten');
        const spinner = document.getElementById('spinner-kabupaten');
        if (!select) return;

        try {
            // Show loading state
            if (spinner) spinner.style.display = 'inline-block';
            select.disabled = true;
            select.innerHTML = '<option value="">⏳ Memuat Kabupaten...</option>';

            const response = await Api.get(`/api/locations/kabupaten/${provinsiCode}`);

            if (response.success && response.data) {
                // Build options
                let html = '<option value="">— Pilih Kabupaten —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });

                select.innerHTML = html;
                select.disabled = false;

                // Clear kecamatan and desa
                this.clearLocationLevel('kecamatan');
                this.clearLocationLevel('desa');
            }
        } catch (error) {
            console.error('Error loading kabupaten:', error);
            select.innerHTML = '<option value="">❌ Error memuat data</option>';
            select.disabled = true;
        } finally {
            // Hide loading state
            if (spinner) spinner.style.display = 'none';
        }
    },

    /**
     * Load kecamatan berdasarkan kabupaten code
     */
    async loadKecamatan(kabupatenCode) {
        const select = document.getElementById('kecamatan');
        const spinner = document.getElementById('spinner-kecamatan');
        if (!select) return;

        try {
            // Show loading state
            if (spinner) spinner.style.display = 'inline-block';
            select.disabled = true;
            select.innerHTML = '<option value="">⏳ Memuat Kecamatan...</option>';

            const response = await Api.get(`/api/locations/kecamatan/${kabupatenCode}`);

            if (response.success && response.data) {
                // Build options
                let html = '<option value="">— Pilih Kecamatan —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });

                select.innerHTML = html;
                select.disabled = false;

                // Clear desa
                this.clearLocationLevel('desa');
            }
        } catch (error) {
            console.error('Error loading kecamatan:', error);
            select.innerHTML = '<option value="">❌ Error memuat data</option>';
            select.disabled = true;
        } finally {
            // Hide loading state
            if (spinner) spinner.style.display = 'none';
        }
    },

    /**
     * Load desa berdasarkan kecamatan code
     */
    async loadDesa(kecamatanCode) {
        const select = document.getElementById('desa');
        const spinner = document.getElementById('spinner-desa');
        if (!select) return;

        try {
            // Show loading state
            if (spinner) spinner.style.display = 'inline-block';
            select.disabled = true;
            select.innerHTML = '<option value="">⏳ Memuat Desa...</option>';

            const response = await Api.get(`/api/locations/desa/${kecamatanCode}`);

            if (response.success && response.data) {
                // Build options
                let html = '<option value="">— Pilih Desa —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });

                select.innerHTML = html;
                select.disabled = false;
            }
        } catch (error) {
            console.error('Error loading desa:', error);
            select.innerHTML = '<option value="">❌ Error memuat data</option>';
            select.disabled = true;
        } finally {
            // Hide loading state
            if (spinner) spinner.style.display = 'none';
        }
    },

    /**
     * Clear location level dan levels dibawahnya
     */
    clearLocationLevel(level) {
        const levelMap = {
            'kabupaten': { el: 'kabupaten', next: 'kecamatan' },
            'kecamatan': { el: 'kecamatan', next: 'desa' },
            'desa': { el: 'desa', next: null }
        };

        if (!levelMap[level]) return;

        const select = document.getElementById(levelMap[level].el);
        if (!select) return;

        // Reset to default
        select.innerHTML = `<option value="">— Pilih ${this.getLocationLabel(level)} —</option>`;
        select.value = '';
        select.disabled = true;

        // Clear next level
        if (levelMap[level].next) {
            this.clearLocationLevel(levelMap[level].next);
        }

        // Update tempat_lahir
        this.updateTempatLahir();
    },

    /**
     * Get label untuk location level
     */
    getLocationLabel(level) {
        const labels = {
            'provinsi': 'Provinsi',
            'kabupaten': 'Kabupaten',
            'kecamatan': 'Kecamatan',
            'desa': 'Desa'
        };
        return labels[level] || level;
    },

    /**
     * Update hidden input tempat_lahir dengan nilai terpilih
     */
    updateTempatLahir() {
        const desaSelect = document.getElementById('desa');
        const kecamatanSelect = document.getElementById('kecamatan');
        const kabupatenSelect = document.getElementById('kabupaten');
        const provinsiSelect = document.getElementById('provinsi');
        const tempatLahirInput = document.getElementById('tempat_lahir');

        if (!tempatLahirInput) return;

        // Prioritas: desa > kecamatan > kabupaten > provinsi
        let code = '';
        let name = '';

        if (desaSelect && desaSelect.value) {
            code = desaSelect.value;
            name = desaSelect.options[desaSelect.selectedIndex].text;
        } else if (kecamatanSelect && kecamatanSelect.value) {
            code = kecamatanSelect.value;
            name = kecamatanSelect.options[kecamatanSelect.selectedIndex].text;
        } else if (kabupatenSelect && kabupatenSelect.value) {
            code = kabupatenSelect.value;
            name = kabupatenSelect.options[kabupatenSelect.selectedIndex].text;
        } else if (provinsiSelect && provinsiSelect.value) {
            code = provinsiSelect.value;
            name = provinsiSelect.options[provinsiSelect.selectedIndex].text;
        }

        // Store code in hidden field
        tempatLahirInput.value = code;
        
        console.log('Updated tempat_lahir:', { code, name });
    },

    /**
     * Update hidden input alamat_location_code dengan nilai terpilih
     */
    updateAlamatLocationCode() {
        const desaAlamatSelect = document.getElementById('desa_alamat');
        const kecamatanAlamatSelect = document.getElementById('kecamatan_alamat');
        const kabupatenAlamatSelect = document.getElementById('kabupaten_alamat');
        const provinsiAlamatSelect = document.getElementById('provinsi_alamat');
        const alamatLocationInput = document.getElementById('alamat_location_code');

        if (!alamatLocationInput) return;

        // Prioritas: desa > kecamatan > kabupaten > provinsi
        let code = '';
        let name = '';

        if (desaAlamatSelect && desaAlamatSelect.value) {
            code = desaAlamatSelect.value;
            name = desaAlamatSelect.options[desaAlamatSelect.selectedIndex].text;
        } else if (kecamatanAlamatSelect && kecamatanAlamatSelect.value) {
            code = kecamatanAlamatSelect.value;
            name = kecamatanAlamatSelect.options[kecamatanAlamatSelect.selectedIndex].text;
        } else if (kabupatenAlamatSelect && kabupatenAlamatSelect.value) {
            code = kabupatenAlamatSelect.value;
            name = kabupatenAlamatSelect.options[kabupatenAlamatSelect.selectedIndex].text;
        } else if (provinsiAlamatSelect && provinsiAlamatSelect.value) {
            code = provinsiAlamatSelect.value;
            name = provinsiAlamatSelect.options[provinsiAlamatSelect.selectedIndex].text;
        }

        // Store code in hidden field
        alamatLocationInput.value = code;
        
        console.log('Updated alamat_location_code:', { code, name });
    },

    /**
     * Restore Tempat Lahir location levels directly from saved codes
     * Instead of cascading API calls, reads values directly from database
     */
    async restoreLocationLevelsFromCodes() {
        const provinsiCode = document.getElementById('provinsi_lahir_code')?.value;
        const kabupatenCode = document.getElementById('kabupaten_lahir_code')?.value;
        const kecamatanCode = document.getElementById('kecamatan_lahir_code')?.value;
        const desaCode = document.getElementById('desa_lahir_code')?.value;

        console.log('restoreLocationLevelsFromCodes:', { provinsiCode, kabupatenCode, kecamatanCode, desaCode });

        try {
            // Load and set each level sequentially
            if (provinsiCode) {
                const provinsiSelect = document.getElementById('provinsi');
                if (provinsiSelect) {
                    console.log('Setting provinsi to:', provinsiCode);
                    
                    // Check if option exists
                    const provinsiOption = provinsiSelect.querySelector(`option[value="${provinsiCode}"]`);
                    if (provinsiOption) {
                        provinsiSelect.value = provinsiCode;
                        console.log('✓ Provinsi set to:', provinsiSelect.value);
                    } else {
                        console.warn('⚠ Provinsi option not found for code:', provinsiCode);
                    }
                    
                    // Load kabupaten for this provinsi
                    if (kabupatenCode) {
                        await this.loadKabupaten(provinsiCode);
                        const kabupatenSelect = document.getElementById('kabupaten');
                        if (kabupatenSelect) {
                            // Wait for options to be available
                            let retries = 0;
                            while (!kabupatenSelect.querySelector(`option[value="${kabupatenCode}"]`) && retries < 10) {
                                await new Promise(r => setTimeout(r, 50));
                                retries++;
                            }
                            kabupatenSelect.value = kabupatenCode;
                            console.log('✓ Kabupaten set to:', kabupatenSelect.value);
                            
                            // Load kecamatan for this kabupaten
                            if (kecamatanCode) {
                                await this.loadKecamatan(kabupatenCode);
                                const kecamatanSelect = document.getElementById('kecamatan');
                                if (kecamatanSelect) {
                                    retries = 0;
                                    while (!kecamatanSelect.querySelector(`option[value="${kecamatanCode}"]`) && retries < 10) {
                                        await new Promise(r => setTimeout(r, 50));
                                        retries++;
                                    }
                                    kecamatanSelect.value = kecamatanCode;
                                    console.log('✓ Kecamatan set to:', kecamatanSelect.value);
                                    
                                    // Load desa for this kecamatan
                                    if (desaCode) {
                                        await this.loadDesa(kecamatanCode);
                                        const desaSelect = document.getElementById('desa');
                                        if (desaSelect) {
                                            retries = 0;
                                            while (!desaSelect.querySelector(`option[value="${desaCode}"]`) && retries < 10) {
                                                await new Promise(r => setTimeout(r, 50));
                                                retries++;
                                            }
                                            desaSelect.value = desaCode;
                                            console.log('✓ Desa set to:', desaSelect.value);
                                        }
                                    }
                                }
                            }
                        }
                    }
                } else {
                    console.warn('⚠ Provinsi select element not found');
                }
            } else {
                console.log('ℹ No provinsi_lahir_code to restore');
            }
        } catch (error) {
            console.error('Error restoring tempat lahir location levels:', error);
        }
    },

    /**
     * Restore Alamat Domisili location levels directly from saved codes
     */
    async restoreAlamatLocationLevelsFromCodes() {
        const provinsiCode = document.getElementById('provinsi_alamat_code')?.value;
        const kabupatenCode = document.getElementById('kabupaten_alamat_code')?.value;
        const kecamatanCode = document.getElementById('kecamatan_alamat_code')?.value;
        const desaCode = document.getElementById('desa_alamat_code')?.value;

        console.log('restoreAlamatLocationLevelsFromCodes:', { provinsiCode, kabupatenCode, kecamatanCode, desaCode });

        try {
            // Load and set each level sequentially
            if (provinsiCode) {
                const provinsiSelect = document.getElementById('provinsi_alamat');
                if (provinsiSelect) {
                    console.log('Setting provinsi_alamat to:', provinsiCode);
                    
                    // Check if option exists
                    const provinsiOption = provinsiSelect.querySelector(`option[value="${provinsiCode}"]`);
                    if (provinsiOption) {
                        provinsiSelect.value = provinsiCode;
                        console.log('✓ Provinsi Alamat set to:', provinsiSelect.value);
                    } else {
                        console.warn('⚠ Provinsi Alamat option not found for code:', provinsiCode);
                    }
                    
                    // Load kabupaten for this provinsi
                    if (kabupatenCode) {
                        await this.loadKabupatenAlamat(provinsiCode);
                        const kabupatenSelect = document.getElementById('kabupaten_alamat');
                        if (kabupatenSelect) {
                            // Wait for options to be available
                            let retries = 0;
                            while (!kabupatenSelect.querySelector(`option[value="${kabupatenCode}"]`) && retries < 10) {
                                await new Promise(r => setTimeout(r, 50));
                                retries++;
                            }
                            kabupatenSelect.value = kabupatenCode;
                            console.log('✓ Kabupaten Alamat set to:', kabupatenSelect.value);
                            
                            // Load kecamatan for this kabupaten
                            if (kecamatanCode) {
                                await this.loadKecamatanAlamat(kabupatenCode);
                                const kecamatanSelect = document.getElementById('kecamatan_alamat');
                                if (kecamatanSelect) {
                                    retries = 0;
                                    while (!kecamatanSelect.querySelector(`option[value="${kecamatanCode}"]`) && retries < 10) {
                                        await new Promise(r => setTimeout(r, 50));
                                        retries++;
                                    }
                                    kecamatanSelect.value = kecamatanCode;
                                    console.log('✓ Kecamatan Alamat set to:', kecamatanSelect.value);
                                    
                                    // Load desa for this kecamatan
                                    if (desaCode) {
                                        await this.loadDesaAlamat(kecamatanCode);
                                        const desaSelect = document.getElementById('desa_alamat');
                                        if (desaSelect) {
                                            retries = 0;
                                            while (!desaSelect.querySelector(`option[value="${desaCode}"]`) && retries < 10) {
                                                await new Promise(r => setTimeout(r, 50));
                                                retries++;
                                            }
                                            desaSelect.value = desaCode;
                                            console.log('✓ Desa Alamat set to:', desaSelect.value);
                                        }
                                    }
                                }
                            }
                        }
                    }
                } else {
                    console.warn('⚠ Provinsi Alamat select element not found');
                }
            } else {
                console.log('ℹ No provinsi_alamat_code to restore');
            }
        } catch (error) {
            console.error('Error restoring alamat domisili location levels:', error);
        }
    },

    /**
     * Restore location values dari existing data
     */
    async restoreLocationFromData() {
        const tempatLahirInput = document.getElementById('tempat_lahir');

        // Jika tidak ada data, tidak perlu restore
        if (!tempatLahirInput || !tempatLahirInput.value) {
            return;
        }

        const code = tempatLahirInput.value;

        // Get hierarchy untuk code ini
        try {
            const response = await Api.get(`/api/locations/hierarchy/${code}`);

            if (response.success && response.data && Array.isArray(response.data)) {
                const hierarchy = response.data;

                // Restore setiap level
                for (const item of hierarchy) {
                    if (item.parent_code === '0') {
                        // Ini provinsi
                        const provinsiSelect = document.getElementById('provinsi');
                        if (provinsiSelect) {
                            provinsiSelect.value = item.code;
                            // Wait untuk loadKabupaten selesai
                            await this.loadKabupaten(item.code);
                        }
                    } else if (item.code && item.code.length === 4) {
                        // Mungkin kabupaten
                        const kabupatenSelect = document.getElementById('kabupaten');
                        if (kabupatenSelect) {
                            // Check if option exists
                            const option = kabupatenSelect.querySelector(`option[value="${item.code}"]`);
                            if (option) {
                                kabupatenSelect.value = item.code;
                                await this.loadKecamatan(item.code);
                            }
                        }
                    } else if (item.code && item.code.length === 7) {
                        // Mungkin kecamatan
                        const kecamatanSelect = document.getElementById('kecamatan');
                        if (kecamatanSelect) {
                            const option = kecamatanSelect.querySelector(`option[value="${item.code}"]`);
                            if (option) {
                                kecamatanSelect.value = item.code;
                                await this.loadDesa(item.code);
                            }
                        }
                    } else if (item.code && item.code.length === 10) {
                        // Ini desa
                        const desaSelect = document.getElementById('desa');
                        if (desaSelect) {
                            const option = desaSelect.querySelector(`option[value="${item.code}"]`);
                            if (option) {
                                desaSelect.value = item.code;
                            }
                        }
                    }
                }
            }
        } catch (error) {
            console.error('Error restoring location:', error);
        }
    },

    /**
     * Restore Alamat Location selectors dari hidden field
     */
    async restoreAlamatLocationFromData() {
        const alamatCodeInput = document.getElementById('alamat_location_code');

        // Jika tidak ada data, tidak perlu restore
        if (!alamatCodeInput || !alamatCodeInput.value) {
            return;
        }

        const code = alamatCodeInput.value;

        // Get hierarchy untuk code ini
        try {
            const response = await Api.get(`/api/locations/hierarchy/${code}`);

            if (response.success && response.data && Array.isArray(response.data)) {
                const hierarchy = response.data;

                // Restore setiap level untuk alamat fields
                for (const item of hierarchy) {
                    if (item.parent_code === '0') {
                        // Ini provinsi
                        const provinsiSelect = document.getElementById('provinsi_alamat');
                        if (provinsiSelect) {
                            provinsiSelect.value = item.code;
                            // Wait untuk loadKabupatenAlamat selesai
                            await this.loadKabupatenAlamat(item.code);
                        }
                    } else if (item.code && item.code.length === 4) {
                        // Mungkin kabupaten
                        const kabupatenSelect = document.getElementById('kabupaten_alamat');
                        if (kabupatenSelect) {
                            // Check if option exists
                            const option = kabupatenSelect.querySelector(`option[value="${item.code}"]`);
                            if (option) {
                                kabupatenSelect.value = item.code;
                                await this.loadKecamatanAlamat(item.code);
                            }
                        }
                    } else if (item.code && item.code.length === 7) {
                        // Mungkin kecamatan
                        const kecamatanSelect = document.getElementById('kecamatan_alamat');
                        if (kecamatanSelect) {
                            const option = kecamatanSelect.querySelector(`option[value="${item.code}"]`);
                            if (option) {
                                kecamatanSelect.value = item.code;
                                await this.loadDesaAlamat(item.code);
                            }
                        }
                    } else if (item.code && item.code.length === 10) {
                        // Ini desa
                        const desaSelect = document.getElementById('desa_alamat');
                        if (desaSelect) {
                            const option = desaSelect.querySelector(`option[value="${item.code}"]`);
                            if (option) {
                                desaSelect.value = item.code;
                            }
                        }
                    }
                }
            }
        } catch (error) {
            console.error('Error restoring alamat location:', error);
        }
    },

    // ═══════════════════════════════════════════════════════════════════════════
    // ADDRESS LOCATION FUNCTIONS (Alamat Domisili)
    // ═══════════════════════════════════════════════════════════════════════════

    /**
     * Load provinsi untuk alamat dari API
     */
    async loadProvinsiAlamat() {
        const select = document.getElementById('provinsi_alamat');
        const spinner = document.getElementById('spinner-provinsi-alamat');
        
        try {
            // Show loading state
            if (spinner) spinner.style.display = 'inline-block';
            
            const response = await Api.get('/api/locations/provinsi');

            if (response.success && response.data) {
                if (!select) return;

                // Build options
                let html = '<option value="">— Pilih Provinsi —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });

                select.innerHTML = html;
            }
        } catch (error) {
            console.error('Error loading provinsi alamat:', error);
        } finally {
            // Hide loading state
            if (spinner) spinner.style.display = 'none';
        }
    },

    /**
     * Load kabupaten untuk alamat berdasarkan provinsi code
     */
    async loadKabupatenAlamat(provinsiCode) {
        const select = document.getElementById('kabupaten_alamat');
        const spinner = document.getElementById('spinner-kabupaten-alamat');
        if (!select) return;

        try {
            // Show loading state
            if (spinner) spinner.style.display = 'inline-block';
            select.disabled = true;
            select.innerHTML = '<option value="">⏳ Memuat Kabupaten...</option>';

            const response = await Api.get(`/api/locations/kabupaten/${provinsiCode}`);

            if (response.success && response.data) {
                // Build options
                let html = '<option value="">— Pilih Kabupaten —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });

                select.innerHTML = html;
                select.disabled = false;

                // Clear kecamatan and desa
                this.clearLocationLevelAlamat('kecamatan_alamat');
                this.clearLocationLevelAlamat('desa_alamat');
            }
        } catch (error) {
            console.error('Error loading kabupaten alamat:', error);
            select.innerHTML = '<option value="">❌ Error memuat data</option>';
            select.disabled = true;
        } finally {
            // Hide loading state
            if (spinner) spinner.style.display = 'none';
        }
    },

    /**
     * Load kecamatan untuk alamat berdasarkan kabupaten code
     */
    async loadKecamatanAlamat(kabupatenCode) {
        const select = document.getElementById('kecamatan_alamat');
        const spinner = document.getElementById('spinner-kecamatan-alamat');
        if (!select) return;

        try {
            // Show loading state
            if (spinner) spinner.style.display = 'inline-block';
            select.disabled = true;
            select.innerHTML = '<option value="">⏳ Memuat Kecamatan...</option>';

            const response = await Api.get(`/api/locations/kecamatan/${kabupatenCode}`);

            if (response.success && response.data) {
                // Build options
                let html = '<option value="">— Pilih Kecamatan —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });

                select.innerHTML = html;
                select.disabled = false;

                // Clear desa
                this.clearLocationLevelAlamat('desa_alamat');
            }
        } catch (error) {
            console.error('Error loading kecamatan alamat:', error);
            select.innerHTML = '<option value="">❌ Error memuat data</option>';
            select.disabled = true;
        } finally {
            // Hide loading state
            if (spinner) spinner.style.display = 'none';
        }
    },

    /**
     * Load desa untuk alamat berdasarkan kecamatan code
     */
    async loadDesaAlamat(kecamatanCode) {
        const select = document.getElementById('desa_alamat');
        const spinner = document.getElementById('spinner-desa-alamat');
        if (!select) return;

        try {
            // Show loading state
            if (spinner) spinner.style.display = 'inline-block';
            select.disabled = true;
            select.innerHTML = '<option value="">⏳ Memuat Desa...</option>';

            const response = await Api.get(`/api/locations/desa/${kecamatanCode}`);

            if (response.success && response.data) {
                // Build options
                let html = '<option value="">— Pilih Desa —</option>';
                response.data.forEach(item => {
                    html += `<option value="${Utils.escapeHtml(item.code)}">${Utils.escapeHtml(item.name)}</option>`;
                });

                select.innerHTML = html;
                select.disabled = false;
            }
        } catch (error) {
            console.error('Error loading desa alamat:', error);
            select.innerHTML = '<option value="">❌ Error memuat data</option>';
            select.disabled = true;
        } finally {
            // Hide loading state
            if (spinner) spinner.style.display = 'none';
        }
    },

    /**
     * Clear location level untuk alamat dan levels dibawahnya
     */
    clearLocationLevelAlamat(level) {
        const levelMap = {
            'kabupaten_alamat': { el: 'kabupaten_alamat', next: 'kecamatan_alamat' },
            'kecamatan_alamat': { el: 'kecamatan_alamat', next: 'desa_alamat' },
            'desa_alamat': { el: 'desa_alamat', next: null }
        };

        if (!levelMap[level]) return;

        const select = document.getElementById(levelMap[level].el);
        if (!select) return;

        // Reset to default
        const levelName = level.replace('_alamat', '');
        select.innerHTML = `<option value="">— Pilih ${this.getLocationLabel(levelName)} —</option>`;
        select.value = '';
        select.disabled = true;

        // Clear next level
        if (levelMap[level].next) {
            this.clearLocationLevelAlamat(levelMap[level].next);
        }
    },

    /**
     * Switch tab aktif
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
    /**
     * Validasi required fields di client-side
     * @param {HTMLFormElement} form - Form element
     * @returns {boolean} True jika valid, false jika ada error
     */
    validateForm(form) {
        // Clear previous errors
        form.querySelectorAll('.form-error').forEach(el => el.textContent = '');
        form.querySelectorAll('.form-control').forEach(el => el.classList.remove('error'));

        const errors = {};
        let firstErrorField = null;
        let firstErrorTab = null;

        // Mapping field ke tab
        const fieldTabMap = {
            'nama_lengkap': 'akun',
            'email': 'akun',
            'nip': 'data-guru',
            'jenis_kelamin': 'data-guru',
            'no_hp': 'data-guru',
            'mapel_ids[]': 'mapel',
        };

        // Helper function untuk get readable label
        const getLabelText = (field) => {
            // Cari label dengan atribut for=fieldId
            const fieldId = field.id;
            let label = null;
            
            if (fieldId) {
                label = form.querySelector(`label[for="${fieldId}"]`);
            }
            
            // Fallback: cari parent label
            if (!label && field.tagName !== 'TEXTAREA') {
                label = field.closest('label');
            }
            
            if (label) {
                let text = label.textContent.trim();
                // Buang asterisk (required marker)
                text = text.replace('*', '').replace(/\s+/g, ' ').trim();
                return text || field.name || field.id || 'Field ini';
            }
            
            return field.name || field.id || 'Field ini';
        };

        // Cek semua input dengan required attribute
        const requiredFields = form.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            const name = field.name || field.id;
            let value = field.value ? field.value.trim() : '';
            const labelText = getLabelText(field);

            // Khusus untuk select, value kosong adalah ''
            if (field.tagName === 'SELECT' && value === '') {
                errors[name] = `${labelText} wajib diisi`;
                field.classList.add('error');
                
                if (!firstErrorField) {
                    firstErrorField = field;
                    firstErrorTab = fieldTabMap[name] || 'akun';
                }
            }
            // Untuk input text, email, dll
            else if (field.tagName !== 'SELECT' && value === '') {
                errors[name] = `${labelText} wajib diisi`;
                field.classList.add('error');
                
                if (!firstErrorField) {
                    firstErrorField = field;
                    firstErrorTab = fieldTabMap[name] || 'akun';
                }
            }
        });

        // Cek mapel_ids - minimal 1 yang di-check
        const mapelCheckboxes = form.querySelectorAll('input[name="mapel_ids[]"]');
        if (mapelCheckboxes.length > 0) {
            const checkedMapels = Array.from(mapelCheckboxes).filter(cb => cb.checked);
            if (checkedMapels.length === 0) {
                errors['mapel_ids'] = 'Minimal pilih 1 mata pelajaran yang diampu';
                
                const mapelContainer = form.querySelector('[data-tab="mapel"]');
                if (mapelContainer) {
                    mapelContainer.classList.add('error');
                }
                
                if (!firstErrorField) {
                    firstErrorField = mapelCheckboxes[0];
                    firstErrorTab = 'mapel';
                }
            }
        }

        // Jika ada error, tampilkan alert dan scroll ke field pertama
        if (Object.keys(errors).length > 0) {
            console.warn('Client-side validation errors:', errors);
            
            // Tampilkan error spans
            Object.keys(errors).forEach(fieldName => {
                const errorSpan = document.getElementById(`error-${fieldName}`);
                if (errorSpan) {
                    errorSpan.textContent = errors[fieldName];
                }
            });

            // Switch ke tab dengan error pertama
            if (firstErrorTab) {
                this.switchTab(firstErrorTab);
            }

            // Scroll dan fokus ke field pertama
            if (firstErrorField) {
                firstErrorField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => {
                    if (firstErrorField.tagName === 'INPUT' || firstErrorField.tagName === 'SELECT' || firstErrorField.tagName === 'TEXTAREA') {
                        firstErrorField.focus();
                    }
                }, 300);
            }

            // Tampilkan alert yang prominent
            const errorList = Object.values(errors).map((msg, i) => `${i + 1}. ${msg}`).join('\n');
            const alertMessage = `⚠️ FORM TIDAK LENGKAP\n\nField yang wajib diisi:\n${errorList}`;
            
            UI.toast(alertMessage, 'error');
            alert(alertMessage);
            
            return false;
        }

        return true;
    },

    async submitForm(form) {
        // Clear previous errors
        form.querySelectorAll('.form-error').forEach(el => el.textContent = '');
        form.querySelectorAll('.form-control').forEach(el => el.classList.remove('error'));

        // VALIDASI CLIENT-SIDE dulu
        if (!this.validateForm(form)) {
            return; // Stop submission jika ada field kosong
        }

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
            
            // DEBUG: Log semua form data yang akan dikirim
            console.log('=== DEBUG: Form Data ===');
            console.log('Submitting form to:', action);
            console.log('Method: POST (via Api.postForm)');
            
            // Tampilkan checkbox state SEBELUM FormData
            const mapelCheckboxes = form.querySelectorAll('input[name="mapel_ids[]"]');
            console.log(`Total mapel checkboxes: ${mapelCheckboxes.length}`);
            const checkedMapels = Array.from(mapelCheckboxes).filter(cb => cb.checked);
            console.log(`Mapel yang di-check: ${checkedMapels.length}`);
            checkedMapels.forEach(cb => {
                console.log(`  ✓ Mapel ID ${cb.value}: ${cb.nextElementSibling?.textContent || 'unknown'}`);
            });
            
            // Tampilkan semua fields dalam FormData
            let mapelIdsInFormData = [];
            for (let [key, value] of formData.entries()) {
                if (key === 'mapel_ids[]') {
                    mapelIdsInFormData.push(value);
                }
                console.log(`  ${key}: ${value instanceof File ? `[File: ${value.name}]` : value}`);
            }
            console.log(`mapel_ids[] in FormData: ${mapelIdsInFormData.length} item(s): [${mapelIdsInFormData.join(', ')}]`);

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
                    
                    let errorDetails = [];
                    Object.keys(response.errors).forEach((field, idx) => {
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
                        
                        // Kumpulkan error untuk alert
                        errorDetails.push(`${idx + 1}. ${response.errors[field]}`);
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
                    
                    // Tampilkan alert yang prominent PLUS toast
                    const alertMessage = `❌ VALIDASI GAGAL\n\nAda ${errorCount} kesalahan:\n\n${errorDetails.join('\n')}`;
                    alert(alertMessage);
                    UI.toast(`Validasi gagal. ${errorCount} kesalahan ditemukan.`, 'error');
                } else {
                    // Error tanpa detail errors
                    const message = (response && response.message) 
                        ? response.message 
                        : 'Terjadi kesalahan saat menyimpan data';
                    
                    alert(`❌ ERROR\n\n${message}`);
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
