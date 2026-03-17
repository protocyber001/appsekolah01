/**
 * ═══════════════════════════════════════════════════════════════════════════
 * AbsensiModule — JavaScript untuk Halaman Absensi Siswa
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani:
 * 1. Form input absensi batch
 * 2. Tandai semua hadir / reset
 * 3. Submit absensi via AJAX
 * 4. Load dan render rekap absensi
 * 
 * ATURAN:
 * ✓ Semua AJAX via Api.get() / Api.postForm() dari global/api.js
 * ✗ DILARANG fetch() langsung di module ini
 * ✓ Semua UI feedback via UI.toast() dari global/ui.js
 * ═══════════════════════════════════════════════════════════════════════════
 */

const AbsensiModule = {
    
    // ── STATE ────────────────────────────────────────────────────────────────
    userRole: '',
    today: '',

    // ── INITIALIZATION ───────────────────────────────────────────────────────
    init() {
        console.log('🚀 AbsensiModule: Initializing...');
        
        // Baca dataset dari DOM
        const app = document.getElementById('absensi-app');
        if (app) {
            this.userRole = app.dataset.role || '';
            this.today = app.dataset.today || '';
        }

        // Pasang event listeners
        this.attachEventListeners();
        
        console.log('✅ AbsensiModule: Ready', { 
            userRole: this.userRole, 
            today: this.today 
        });
    },

    // ── EVENT LISTENERS ──────────────────────────────────────────────────────
    attachEventListeners() {
        // Tombol tandai semua hadir
        const btnTandaiHadir = document.getElementById('btn-tandai-hadir');
        if (btnTandaiHadir) {
            btnTandaiHadir.addEventListener('click', () => this.tandaiSemuaHadir());
        }

        // Tombol reset
        const btnReset = document.getElementById('btn-reset');
        if (btnReset) {
            btnReset.addEventListener('click', () => this.resetAbsensi());
        }

        // Form submit
        const formAbsensi = document.getElementById('form-absensi');
        if (formAbsensi) {
            formAbsensi.addEventListener('submit', (e) => {
                e.preventDefault();
                this.submitAbsensi(formAbsensi);
            });
        }

        // Radio button change - update summary bar realtime
        const radioButtons = document.querySelectorAll('input[type="radio"][name^="status"]');
        if (radioButtons.length > 0) {
            radioButtons.forEach(radio => {
                radio.addEventListener('change', () => this.updateSummaryBar());
            });
            
            // Initial update
            this.updateSummaryBar();
        }
    },

    // ── FORM ACTIONS ─────────────────────────────────────────────────────────
    
    /**
     * Tandai semua siswa sebagai Hadir
     */
    tandaiSemuaHadir() {
        const radioHadir = document.querySelectorAll('input[type="radio"][value="Hadir"]');
        radioHadir.forEach(radio => {
            radio.checked = true;
        });
        this.updateSummaryBar();
        UI.toast('success', '✅ Semua siswa ditandai Hadir');
    },

    /**
     * Reset semua radio ke default (Hadir)
     */
    resetAbsensi() {
        const form = document.getElementById('form-absensi');
        if (form) {
            form.reset();
            // Set semua radio Hadir (karena form.reset() akan uncheck semua)
            this.tandaiSemuaHadir();
            UI.toast('info', '🔄 Form direset');
        }
    },

    /**
     * Update summary bar counter secara realtime
     */
    updateSummaryBar() {
        const summaryBar = document.querySelector('.absensi-summary-bar');
        if (!summaryBar) return;

        // Hitung jumlah setiap status dari radio yang checked
        let hadir = 0, sakit = 0, izin = 0, alpa = 0;

        // Ambil semua radio button yang checked
        const checkedRadios = document.querySelectorAll('input[type="radio"][name^="status"]:checked');
        
        checkedRadios.forEach(radio => {
            const status = radio.value;
            switch(status) {
                case 'Hadir':
                    hadir++;
                    break;
                case 'Sakit':
                    sakit++;
                    break;
                case 'Izin':
                    izin++;
                    break;
                case 'Alpa':
                    alpa++;
                    break;
            }
        });

        // Update angka di summary bar
        const hadirCount = summaryBar.querySelector('.summary-item.hadir .count');
        const sakitCount = summaryBar.querySelector('.summary-item.sakit .count');
        const izinCount = summaryBar.querySelector('.summary-item.izin .count');
        const alpaCount = summaryBar.querySelector('.summary-item.alpa .count');

        if (hadirCount) hadirCount.textContent = hadir;
        if (sakitCount) sakitCount.textContent = sakit;
        if (izinCount) izinCount.textContent = izin;
        if (alpaCount) alpaCount.textContent = alpa;
    },

    /**
     * Submit form absensi via AJAX
     */
    submitAbsensi(formEl) {
        const submitBtn = document.getElementById('btn-submit');
        
        if (!submitBtn) return;

        // Disable submit button
        submitBtn.disabled = true;
        const originalText = submitBtn.textContent;
        submitBtn.textContent = 'Menyimpan...';

        // Get form data
        const formData = new FormData(formEl);
        const action = formEl.dataset.action;

        Api.postForm(action, formData)
            .then(response => {
                if (response.success) {
                    UI.toast('success', response.message || 'Absensi berhasil disimpan');
                    
                    // Redirect ke halaman absensi
                    setTimeout(() => {
                        window.location.href = App.BASE_URL + '/absensi';
                    }, 1200);

                } else {
                    UI.toast('error', response.message || 'Gagal menyimpan absensi');
                }
            })
            .catch(error => {
                console.error('❌ AbsensiModule: Submit error:', error);
                UI.toast('error', 'Gagal menyimpan absensi. Silakan coba lagi.');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
    },

    // ── DATA LOADING ─────────────────────────────────────────────────────────
    
    /**
     * Load data absensi kelas via API
     */
    loadAbsensi(kelasId, tanggal, tahunAjaranId) {
        const params = new URLSearchParams({
            kelas_id: kelasId,
            tanggal: tanggal,
            tahun_ajaran_id: tahunAjaranId
        });

        const url = `/api/absensi/kelas?${params.toString()}`;
        
        Api.get(url)
            .then(response => {
                if (response.success) {
                    console.log('📊 Absensi data loaded:', response.data);
                    return response.data;
                } else {
                    UI.toast('error', response.message || 'Gagal memuat data absensi');
                    return [];
                }
            })
            .catch(error => {
                console.error('❌ AbsensiModule: Load error:', error);
                UI.toast('error', 'Gagal memuat data absensi');
                return [];
            });
    },

    /**
     * Load rekap absensi via API
     */
    loadRekap(filter) {
        const params = new URLSearchParams(filter);
        const url = `/api/absensi/rekap?${params.toString()}`;
        
        Api.get(url)
            .then(response => {
                if (response.success) {
                    console.log('📊 Rekap data loaded:', response.data);
                    this.renderRekap(response.data, filter.tipe);
                    return response.data;
                } else {
                    UI.toast('error', response.message || 'Gagal memuat rekap absensi');
                    return [];
                }
            })
            .catch(error => {
                console.error('❌ AbsensiModule: Load rekap error:', error);
                UI.toast('error', 'Gagal memuat rekap absensi');
                return [];
            });
    },

    // ── RENDERING ────────────────────────────────────────────────────────────
    
    /**
     * Render tabel rekap absensi
     */
    renderRekap(data, tipe) {
        console.log('📝 Rendering rekap...', { tipe, records: data.length });
        
        // TODO: Implementasi rendering dinamis jika diperlukan
        // Untuk sementara, rendering dilakukan di server (PHP)
    },

    /**
     * Highlight status absensi dengan warna
     */
    highlightStatus() {
        const statusBadges = document.querySelectorAll('.status-badge');
        
        statusBadges.forEach(badge => {
            const status = badge.textContent.trim();
            
            badge.classList.remove('bg-success', 'bg-warning', 'bg-info', 'bg-danger');
            
            switch (status) {
                case 'Hadir':
                    badge.classList.add('bg-success');
                    break;
                case 'Sakit':
                    badge.classList.add('bg-warning');
                    break;
                case 'Izin':
                    badge.classList.add('bg-info');
                    break;
                case 'Alpa':
                    badge.classList.add('bg-danger');
                    break;
            }
        });
    }
};

// ── AUTO-INIT & EXPORT ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('absensi-app') || 
        document.getElementById('form-absensi') ||
        document.getElementById('rekap-app')) {
        AbsensiModule.init();
    }
});

// Export ke window untuk akses global
window.AbsensiModule = AbsensiModule;
