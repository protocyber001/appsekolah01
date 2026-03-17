/**
 * Tahun Ajaran Module
 * Mengelola form, konfirmasi, dan operasi CRUD tahun ajaran
 */

const TahunAjaranModule = {
    /**
     * Inisialisasi module
     */
    init() {
        console.log('🔵 TahunAjaranModule.init() dipanggil');
        
        const form = document.getElementById('form-tahun-ajaran');
        if (form) {
            console.log('✓ Form ditemukan');
            form.addEventListener('submit', (e) => this.submitForm(e));
        }

        // Event delegation untuk tombol aksi - attach ke table body saja, bukan document
        const tbody = document.getElementById('tbody-tahun-ajaran');
        if (tbody) {
            console.log('✓ Tbody ditemukan, attach click listener');
            tbody.addEventListener('click', (e) => {
                // Hapus button
                const btnHapus = e.target.closest('.btn-hapus');
                if (btnHapus) {
                    console.log('🟢 btn-hapus clicked');
                    
                    // Prevent double click on already disabled button
                    if (btnHapus.disabled) {
                        console.warn('⚠️ Button sudah disabled, abaikan click ini');
                        return;
                    }
                    
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    
                    // Disable button to prevent double-click
                    btnHapus.disabled = true;
                    btnHapus.style.opacity = '0.6';
                    
                    const { id, tahun, semester } = btnHapus.dataset;
                    
                    // Restore button after modal action
                    const restoreButton = () => {
                        btnHapus.disabled = false;
                        btnHapus.style.opacity = '1';
                    };
                    
                    // Pass restoreButton callback to confirmHapus
                    this.confirmHapus(id, tahun, semester, restoreButton);
                    return;
                }
            });
        } else {
            console.warn('⚠️ Tbody tidak ditemukan! (ID: tbody-tahun-ajaran)');
        }
    },

    /**
     * Submit form tambah/edit tahun ajaran
     */
    submitForm(event) {
        event.preventDefault();
        
        const form = event.target;
        const action = form.dataset.action;

        // Collect form data
        const formData = new FormData(form);

        // Post to server sebagai FormData (bukan JSON)
        Api.postForm(action, formData)
            .then(response => {
                if (response.success) {
                    UI.toast('✅ Berhasil disimpan', 'success');
                    setTimeout(() => {
                        window.location.href = App.BASE_URL + '/tahun-ajaran';
                    }, 800);
                } else {
                    UI.toast(response.message || 'Gagal menyimpan', 'error');
                    
                    // Show field errors if any
                    if (response.errors && typeof response.errors === 'object') {
                        for (const [field, message] of Object.entries(response.errors)) {
                            const errorEl = document.getElementById(field + '-error');
                            if (errorEl) {
                                errorEl.textContent = message;
                                const fieldEl = document.getElementById(field);
                                if (fieldEl) {
                                    fieldEl.classList.add('is-invalid');
                                }
                            }
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                UI.toast('❌ Terjadi kesalahan', 'error');
            });
    },

    /**
     * Konfirmasi sebelum menghapus tahun ajaran
     */
    confirmHapus(id, tahun, semester, onModalClose) {
        console.log('🔵 confirmHapus dipanggil:', { id, tahun, semester });
        
        try {
            UI.modal({
                title      : 'Hapus Tahun Ajaran?',
                message    : `Tahun Ajaran <strong>${tahun} Semester ${semester}</strong> akan dihapus permanen.`,
                confirmText: 'Hapus',
                cancelText : 'Batal',
                onConfirm  : () => {
                    console.log('🟢 [Delete] Modal confirm clicked - sending API request');
                    Api.post(`${App.BASE_URL}/tahun-ajaran/${id}/hapus`, {
                        csrf_token: App.CSRF_TOKEN
                    })
                        .then(response => {
                            console.log('🟢 [Delete] API success:', response);
                            if (response.success) {
                                UI.toast('success', response.message);
                                setTimeout(() => {
                                    window.location.reload();
                                }, 1000);
                            } else {
                                UI.toast('error', response.message || 'Gagal menghapus');
                                if (onModalClose) onModalClose(); // Restore button on error
                            }
                        })
                        .catch(error => {
                            console.error('🔴 [Delete] API error:', error);
                            UI.toast('error', error.message || 'Terjadi kesalahan');
                            if (onModalClose) onModalClose(); // Restore button on error
                        });
                },
                onCancel: () => {
                    console.log('🟡 [Delete] Modal cancelled');
                    if (onModalClose) onModalClose(); // Restore button on cancel
                }
            });
            console.log('🟢 Modal terbuka (DELETE)');
        } catch (err) {
            console.error('🔴 Error di confirmHapus:', err);
            if (onModalClose) onModalClose(); // Restore button on error
        }
    }
};

// Auto-init saat page load
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => TahunAjaranModule.init());
} else {
    TahunAjaranModule.init();
}
