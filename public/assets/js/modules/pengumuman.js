/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Module: Pengumuman — Handle CRUD & List Operations
 * ═══════════════════════════════════════════════════════════════════════════
 * ATURAN WAJIB:
 * - Semua kode di dalam: const PengumumanModule = { ... };
 * - TIDAK ada variabel/fungsi bebas di window scope
 * - SEMUA fetch WAJIB: Api.get() atau Api.post()
 * - Data dari DOM: data-* attributes
 * - CSRF token: App.CSRF_TOKEN (dari meta di header.php)
 * - Notifikasi: UI.toast() — DILARANG alert()
 * - ES6+: const, let, arrow function, template literal, async/await
 * ═══════════════════════════════════════════════════════════════════════════
 */

const PengumumanModule = {
    // Config dari DOM
    app: null,
    role: null,
    currentUserId: null,
    actionStore: null,
    actionStatus: null,
    actionDelete: null,
    
    // Private: Modal state
    _pendingDeleteId: null,
    _pendingDeleteNama: null,

    /**
     * Inisialisasi module
     * Dipanggil saat DOMContentLoaded
     */
    init() {
        // Baca config dari DOM
        this.app = document.getElementById('pengumuman-app');
        
        if (this.app) {
            this.role = this.app.dataset.role;
            this.currentUserId = parseInt(this.app.dataset.userId, 10);
            this.actionStore = this.app.dataset.actionStore;
            this.actionStatus = this.app.dataset.actionStatus;
            this.actionDelete = this.app.dataset.actionDelete;
        }

        // Deteksi konteks: form atau list
        const form = document.getElementById('form-pengumuman');
        if (form) {
            this.initForm();
        } else if (this.app) {
            this.initList();
        }
    },

    /**
     * Inisialisasi untuk halaman list pengumuman
     * Setup event delegation untuk buttons & dropdowns
     */
    initList() {
        // Event delegasi untuk .btn-hapus (klik tombol hapus)
        document.addEventListener('click', (e) => {
            const hapusBtn = e.target.closest('.btn-hapus');
            if (hapusBtn) {
                const id = parseInt(hapusBtn.dataset.id, 10);
                const nama = hapusBtn.dataset.nama;
                this.handleHapus(id, nama);
            }
        });

        // Event delegasi untuk #btn-confirm-hapus (klik tombol confirm di modal)
        document.addEventListener('click', (e) => {
            if (e.target.matches('#btn-confirm-hapus')) {
                const id = parseInt(e.target.dataset.confirmId, 10);
                this.confirmHapus(id);
            }
        });

        // Event delegasi untuk #btn-batal-hapus dan #btn-cancel-hapus (tutup modal)
        document.addEventListener('click', (e) => {
            if (e.target.matches('#btn-batal-hapus') || e.target.matches('#btn-cancel-hapus')) {
                this.closeDeleteModal();
            }
        });

        // Event delegasi untuk .select-status (dropdown ubah status)
        document.addEventListener('change', (e) => {
            if (e.target.matches('.select-status')) {
                const id = parseInt(e.target.dataset.id, 10);
                const status = e.target.value;
                
                // Simpan prev value sebelum kirim request
                if (!e.target.dataset.prevValue) {
                    e.target.dataset.prevValue = e.target.defaultValue;
                }
                
                this.handleChangeStatus(id, status, e.target);
            }
        });

        // Close modal jika klik overlay
        document.addEventListener('click', (e) => {
            if (e.target.matches('.modal-overlay')) {
                this.closeDeleteModal();
            }
        });
    },

    /**
     * Inisialisasi untuk halaman form (create/edit)
     * Setup form submit & target_role change
     */
    initForm() {
        const form = document.getElementById('form-pengumuman');
        if (!form) return;

        // Submit event
        form.addEventListener('submit', (e) => this.handleSubmitForm(e));

        // Target role change event
        const targetRoleSelect = form.querySelector('select[name="target_role"]');
        if (targetRoleSelect) {
            targetRoleSelect.addEventListener('change', (e) => {
                this.toggleTargetKelas(e.target.value);
            });

            // Panggil toggle saat halaman load (sesuai nilai awal)
            this.toggleTargetKelas(targetRoleSelect.value);
        }
    },

    /**
     * Toggle visibility field target kelas berdasarkan target_role
     * @param {string} value - Nilai target_role (semua|siswa|guru|ortu)
     */
    toggleTargetKelas(value) {
        // Cari container target kelas field
        const container = document.querySelector('[data-field="target-kelas"]') 
                       || document.getElementById('target-kelas-group')
                       || document.querySelector('#input-target-kelas')?.closest('.form-group');

        if (!container) return;

        if (value === 'semua') {
            // Sembunyikan
            container.style.display = 'none';
            
            // Reset nilai
            const select = document.getElementById('input-target-kelas');
            if (select) {
                select.value = '';
            }
        } else {
            // Tampilkan
            container.style.display = '';
        }
    },

    /**
     * Handle form submission (create/edit pengumuman)
     * @param {Event} event - Form submit event
     */
    async handleSubmitForm(event) {
        event.preventDefault();

        const form = event.currentTarget;
        const url = form.dataset.action;
        const mode = form.dataset.mode;

        if (!url) {
            UI.toast('URL form tidak valid', 'error');
            return;
        }

        // Buat FormData untuk support file upload
        const formData = new FormData(form);

        // Set tombol submit ke loading state
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn?.textContent || 'Simpan';
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = '⏳ Menyimpan...';
        }

        try {
            // Kirim ke API
            const res = await Api.postForm(url, formData);

            if (res.success) {
                UI.toast(res.message || 'Pengumuman berhasil disimpan', 'success');
                
                // Redirect ke list setelah 1 detik
                setTimeout(() => {
                    window.location.href = `${App.BASE_URL}/pengumuman`;
                }, 1000);
            } else {
                UI.toast(res.message || 'Gagal menyimpan pengumuman', 'error');

                // Tampilkan error per field jika ada
                if (res.errors && typeof res.errors === 'object') {
                    this.displayFormErrors(form, res.errors);
                }

                // Kembalikan tombol ke normal
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            }
        } catch (error) {
            console.error('Form submission error:', error);
            UI.toast('Terjadi kesalahan saat menyimpan', 'error');

            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        }
    },

    /**
     * Tampilkan error message di bawah field form
     * @param {HTMLFormElement} form - Form element
     * @param {Object} errors - Object dengan key=fieldName, value=errorMessage
     */
    displayFormErrors(form, errors) {
        // Hapus error lama
        document.querySelectorAll('.form-error-message').forEach(el => el.remove());

        // Tampilkan error baru
        Object.entries(errors).forEach(([fieldName, message]) => {
            const fieldInput = form.querySelector(`[name="${fieldName}"]`);
            if (!fieldInput) return;

            const errorDiv = document.createElement('div');
            errorDiv.className = 'form-error-message';
            errorDiv.style.cssText = 'color: #dc3545; font-size: 0.875rem; margin-top: 0.25rem;';
            errorDiv.textContent = Array.isArray(message) ? message.join(', ') : message;

            fieldInput.parentNode.appendChild(errorDiv);

            // Highlight field
            fieldInput.style.borderColor = '#dc3545';
            fieldInput.addEventListener('focus', () => {
                fieldInput.style.borderColor = '';
                errorDiv.remove();
            }, { once: true });
        });
    },

    /**
     * Handle tombol hapus (tampilkan modal konfirmasi)
     * @param {number} id - ID pengumuman
     * @param {string} nama - Nama/judul pengumuman
     */
    handleHapus(id, nama) {
        this._pendingDeleteId = id;
        this._pendingDeleteNama = nama;

        // Isi nama di modal
        const namaEl = document.getElementById('modal-nama-pengumuman');
        if (namaEl) {
            namaEl.textContent = nama;
        }

        // Set data-confirm-id di tombol confirm
        const confirmBtn = document.getElementById('btn-confirm-hapus');
        if (confirmBtn) {
            confirmBtn.dataset.confirmId = id;
        }

        // Tampilkan modal
        this.openDeleteModal();
    },

    /**
     * Konfirmasi & proses hapus (soft delete)
     * @param {number} id - ID pengumuman
     */
    async confirmHapus(id) {
        // Tutup modal
        this.closeDeleteModal();

        // Validasi
        if (!this.actionDelete || !id) {
            UI.toast('Informasi hapus tidak lengkap', 'error');
            return;
        }

        // Set loading state
        UI.showLoading();

        try {
            // API call: POST /api/pengumuman/{id}/hapus
            const res = await Api.post(`${this.actionDelete}/${id}/hapus`, {
                csrf_token: App.CSRF_TOKEN
            });

            UI.hideLoading();

            if (res.success) {
                UI.toast('Pengumuman dipindahkan ke Gudang', 'success');

                // Cari dan hapus baris dari tabel (jika ada di list page)
                const table = document.querySelector('table tbody');
                if (table) {
                    // Cari row dengan tombol yang memiliki data-id == id
                    const rows = table.querySelectorAll('tr');
                    rows.forEach(row => {
                        const btn = row.querySelector(`.btn-hapus[data-id="${id}"]`);
                        if (btn) {
                            // Animasi fade-out
                            row.style.transition = 'opacity 300ms ease-in-out';
                            row.style.opacity = '0';
                            
                            // Hapus dari DOM setelah animasi
                            setTimeout(() => {
                                row.remove();
                            }, 300);
                        }
                    });
                } else {
                    // Jika di halaman detail, redirect ke list
                    setTimeout(() => {
                        window.location.href = `${App.BASE_URL}/pengumuman`;
                    }, 1000);
                }
            } else {
                UI.toast(res.message || 'Gagal menghapus pengumuman', 'error');
            }
        } catch (error) {
            console.error('Delete error:', error);
            UI.hideLoading();
            UI.toast('Terjadi kesalahan saat menghapus', 'error');
        }
    },

    /**
     * Handle perubahan status pengumuman
     * @param {number} id - ID pengumuman
     * @param {string} status - Status baru (draft|publish|archive)
     * @param {HTMLSelectElement} selectEl - Select element
     */
    async handleChangeStatus(id, status, selectEl) {
        if (!this.actionStatus || !id || !status) {
            UI.toast('Data status tidak lengkap', 'error');
            return;
        }

        // Simpan prev value untuk rollback jika perlu
        const prevValue = selectEl.dataset.prevValue || selectEl.value;

        try {
            // API call: POST /api/pengumuman/{id}/status
            const res = await Api.post(`${this.actionStatus}/${id}/status`, {
                status,
                csrf_token: App.CSRF_TOKEN
            });

            if (res.success) {
                UI.toast(`Status diubah menjadi ${status}`, 'success');

                // Update prev value
                selectEl.dataset.prevValue = status;

                // Update badge status di row tabel (jika ada)
                const row = selectEl.closest('tr');
                if (row) {
                    this.updateStatusBadge(row, status);
                }
            } else {
                UI.toast(res.message || 'Gagal mengubah status', 'error');

                // Rollback ke nilai sebelumnya
                selectEl.value = prevValue;
            }
        } catch (error) {
            console.error('Status change error:', error);
            UI.toast('Terjadi kesalahan saat mengubah status', 'error');

            // Rollback
            selectEl.value = prevValue;
        }
    },

    /**
     * Update badge status di row tabel
     * @param {HTMLTableRowElement} row - Row tabel
     * @param {string} status - Status baru
     */
    updateStatusBadge(row, status) {
        // Cari badge status di row
        const badges = row.querySelectorAll('.badge');
        if (!badges.length) return;

        // Cari badge yang berisi text status
        badges.forEach(badge => {
            if (badge.textContent.includes('Draft') || 
                badge.textContent.includes('Publish') || 
                badge.textContent.includes('Arsip')) {
                
                // Tentukan class & text baru
                const statusMap = {
                    'draft': { badge: 'badge-secondary', text: 'Draft' },
                    'publish': { badge: 'badge-success', text: 'Publish' },
                    'archive': { badge: 'badge-warning', text: 'Arsip' }
                };

                const newStatus = statusMap[status] || statusMap['draft'];

                // Update class
                badge.className = `badge ${newStatus.badge}`;

                // Preserve icon if present, update text
                const textContent = badge.textContent;
                const hasIcon = /^[🏷️📋✓❌]/.test(textContent);
                badge.textContent = (hasIcon ? '🏷️ ' : '🏷️ ') + newStatus.text;
            }
        });
    },

    /**
     * Buka modal konfirmasi hapus
     */
    openDeleteModal() {
        const modal = document.getElementById('modal-hapus');
        if (modal) {
            modal.style.display = 'flex';
        }
    },

    /**
     * Tutup modal konfirmasi hapus
     */
    closeDeleteModal() {
        const modal = document.getElementById('modal-hapus');
        if (modal) {
            modal.style.display = 'none';
        }
        
        this._pendingDeleteId = null;
        this._pendingDeleteNama = null;
    }
};

/**
 * Inisialisasi otomatis saat DOM siap
 */
document.addEventListener('DOMContentLoaded', () => {
    PengumumanModule.init();
});
