/**
 * PPDB Registration Module
 * Path: public/assets/js/modules/ppdb-register.js
 *
 * Handles:
 * - Form submission
 * - Validation error display (alerts + inline)
 * - Location cascading selectors
 */

const PpdbRegisterModule = {
    formSelector: '#formRegister',
    btnSubmitSelector: '#btnSubmit',
    
    init() {
        const form = document.getElementById('formRegister');
        if (!form) return;

        PpdbRegisterModule.initLocationSelectors();
        PpdbRegisterModule.initFormSubmit();
    },

    initFormSubmit() {
        const form = document.querySelector(this.formSelector);
        const btnSubmit = document.querySelector(this.btnSubmitSelector);

        if (!form || !btnSubmit) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            // Clear previous errors
            document.querySelectorAll('.invalid-feedback').forEach(el => {
                el.textContent = '';
                el.style.display = 'none';
            });

            const formData = new FormData(form);

            // Show loading state
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendaftar...';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                // Always expect JSON
                const result = await response.json();

                if (result.success) {
                    // Registration successful
                    UI.toast('✅ Pendaftaran berhasil! Silakan cek email untuk verifikasi.', 'success');
                    setTimeout(() => {
                        window.location.href = App.BASE_URL + '/ppdb/login';
                    }, 2000);
                } else if (result.errors && Object.keys(result.errors).length > 0) {
                    // Validation errors - show inline + alert
                    PpdbRegisterModule.displayValidationErrors(result.errors);
                    
                    // Show first error as ALERT
                    const firstErrorMsg = Object.values(result.errors)[0];
                    UI.toast(`❌ ${firstErrorMsg}`, 'error');
                } else {
                    // Generic error
                    UI.toast(result.message || '❌ Pendaftaran gagal', 'error');
                }
            } catch (error) {
                console.error('Form submission error:', error);
                UI.toast('❌ Terjadi kesalahan: ' + error.message, 'error');
            } finally {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = '<i class="fas fa-pencil-alt"></i> Daftar Sekarang';
            }
        });
    },

    displayValidationErrors(errors) {
        Object.entries(errors).forEach(([fieldName, errorMsg]) => {
            const errorEl = document.getElementById('error-' + fieldName);
            if (errorEl) {
                errorEl.textContent = errorMsg;
                errorEl.style.display = 'block';
                
                // Also add .is-invalid class to input for Bootstrap styling
                const inputEl = document.getElementById(fieldName);
                if (inputEl) {
                    inputEl.classList.add('is-invalid');
                }
            }
        });
    },

    initLocationSelectors() {
        // Get location selectors - TEMPAT LAHIR
        const provinsiLahir = document.getElementById('provinsi_lahir');
        const kabupatenLahir = document.getElementById('kabupaten_lahir');
        const kecamatanLahir = document.getElementById('kecamatan_lahir');
        const desaLahir = document.getElementById('desa_lahir');

        if (!provinsiLahir) return;

        // Load initial provinsi list
        PpdbRegisterModule.loadProvinsi();

        // Provinsi → Kabupaten
        provinsiLahir.addEventListener('change', async (e) => {
            const selectedIdx = e.target.selectedIndex;
            if (selectedIdx > 0) {
                const code = e.target.options[selectedIdx].dataset.code;
                await PpdbRegisterModule.loadKabupaten(code, 'lahir');
                PpdbRegisterModule.clearSelect(kecamatanLahir, '— Pilih Kecamatan —');
                PpdbRegisterModule.clearSelect(desaLahir, '— Pilih Desa —');
            }
        });

        // Kabupaten → Kecamatan
        if (kabupatenLahir) {
            kabupatenLahir.addEventListener('change', async (e) => {
                const selectedIdx = e.target.selectedIndex;
                if (selectedIdx > 0) {
                    const code = e.target.options[selectedIdx].dataset.code;
                    await PpdbRegisterModule.loadKecamatan(code, 'lahir');
                    PpdbRegisterModule.clearSelect(desaLahir, '— Pilih Desa —');
                }
            });
        }

        // Kecamatan → Desa
        if (kecamatanLahir) {
            kecamatanLahir.addEventListener('change', async (e) => {
                const selectedIdx = e.target.selectedIndex;
                if (selectedIdx > 0) {
                    const code = e.target.options[selectedIdx].dataset.code;
                    await PpdbRegisterModule.loadDesa(code, 'lahir');
                }
            });
        }

        // Desa
        if (desaLahir) {
            desaLahir.addEventListener('change', (e) => {
                // No further cascading for desa
            });
        }

        // ===== DOMISILI LOCATION SELECTORS =====
        const provinsiDomisiliCode = document.getElementById('provinsi_domisili_code');
        const kotaDomisiliCode = document.getElementById('kota_domisili_code');
        const kecamatanDomisiliCode = document.getElementById('kecamatan_domisili_code');
        const desaDomisiliCode = document.getElementById('desa_domisili_code');

        if (!provinsiDomisiliCode) return;

        // Load initial provinsi list for domisili
        PpdbRegisterModule.loadProvinsi('domisili');

        // Provinsi → Kabupaten (Domisili)
        provinsiDomisiliCode.addEventListener('change', async (e) => {
            const selectedIdx = e.target.selectedIndex;
            if (selectedIdx > 0) {
                const code = e.target.options[selectedIdx].dataset.code;
                await PpdbRegisterModule.loadKabupaten(code, 'domisili');
                PpdbRegisterModule.clearSelect(kecamatanDomisiliCode, '— Pilih Kecamatan —');
                PpdbRegisterModule.clearSelect(desaDomisiliCode, '— Pilih Desa —');
            }
        });

        // Kabupaten → Kecamatan (Domisili)
        if (kotaDomisiliCode) {
            kotaDomisiliCode.addEventListener('change', async (e) => {
                const selectedIdx = e.target.selectedIndex;
                if (selectedIdx > 0) {
                    const code = e.target.options[selectedIdx].dataset.code;
                    await PpdbRegisterModule.loadKecamatan(code, 'domisili');
                    PpdbRegisterModule.clearSelect(desaDomisiliCode, '— Pilih Desa —');
                }
            });
        }

        // Kecamatan → Desa (Domisili)
        if (kecamatanDomisiliCode) {
            kecamatanDomisiliCode.addEventListener('change', async (e) => {
                const selectedIdx = e.target.selectedIndex;
                if (selectedIdx > 0) {
                    const code = e.target.options[selectedIdx].dataset.code;
                    await PpdbRegisterModule.loadDesa(code, 'domisili');
                }
            });
        }

        // Desa (Domisili)
        if (desaDomisiliCode) {
            desaDomisiliCode.addEventListener('change', (e) => {
                // No further cascading for desa
            });
        }
    },

    async loadProvinsi(type = 'lahir') {
        const selectId = type === 'lahir' ? 'provinsi_lahir' : 'provinsi_domisili_code';
        const select = document.getElementById(selectId);
        if (!select) return;
        try {
            const response = await Api.get('/api/locations/provinsi');
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Provinsi —</option>';
                response.data.forEach(item => {
                    // Set value to NAME for form submission, data-code to CODE for API calls
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error(`Error loading provinsi (${type}):`, error);
        }
    },

    async loadKabupaten(provinceCode, type = 'lahir') {
        const selectId = type === 'lahir' ? 'kabupaten_lahir' : 'kota_domisili_code';
        const select = document.getElementById(selectId);
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/kabupaten/${provinceCode}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Kabupaten —</option>';
                response.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error(`Error loading kabupaten (${type}):`, error);
        }
    },

    async loadKecamatan(regencyCode, type = 'lahir') {
        const selectId = type === 'lahir' ? 'kecamatan_lahir' : 'kecamatan_domisili_code';
        const select = document.getElementById(selectId);
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/kecamatan/${regencyCode}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Kecamatan —</option>';
                response.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error(`Error loading kecamatan (${type}):`, error);
        }
    },

    async loadDesa(districtCode, type = 'lahir') {
        const selectId = type === 'lahir' ? 'desa_lahir' : 'desa_domisili_code';
        const select = document.getElementById(selectId);
        if (!select) return;
        try {
            const response = await Api.get(`/api/locations/desa/${districtCode}`);
            if (response.success && response.data) {
                let html = '<option value="">— Pilih Desa —</option>';
                response.data.forEach(item => {
                    html += `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`;
                });
                select.innerHTML = html;
            }
        } catch (error) {
            console.error(`Error loading desa (${type}):`, error);
        }
    },

    clearSelect(selectEl, placeholder) {
        if (selectEl) {
            selectEl.innerHTML = `<option value="">${placeholder}</option>`;
        }
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => PpdbRegisterModule.init());
