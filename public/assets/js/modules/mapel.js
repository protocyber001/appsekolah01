/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MapelModule — JavaScript untuk Halaman Mata Pelajaran
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani:
 * 1. Load dan render data mapel
 * 2. Search realtime (debounce)
 * 3. Toggle aktif/nonaktif
 * 4. Hapus (soft delete ke gudang)
 * 5. Form submit (create & edit)
 * 6. Auto uppercase untuk kode mapel
 * 
 * ATURAN:
 * ✓ Semua AJAX via Api.get() / Api.post() dari global/api.js
 * ✗ DILARANG fetch() langsung di module ini
 * ✓ Semua UI feedback via UI.toast() dari global/ui.js
 * ═══════════════════════════════════════════════════════════════════════════
 */

const MapelModule = {
    
    // ── STATE ────────────────────────────────────────────────────────────────
    currentData: [],
    searchTimeout: null,
    userRole: '',
    csrfToken: '',
    
    // ── INITIALIZATION ───────────────────────────────────────────────────────
    init() {
        console.log('🚀 MapelModule: Initializing...');
        
        // Baca dataset dari DOM
        const app = document.getElementById('mapel-app');
        if (app) {
            this.userRole = app.dataset.role || '';
            this.csrfToken = app.dataset.csrf || '';
        }
        
        // Load data awal
        this.loadMapel();
        
        // Pasang event listeners
        this.attachEventListeners();
        
        // Auto uppercase untuk form kode
        this.setupAutoUppercase();
        
        // Setup form submit handler
        this.setupFormSubmit();
        
        console.log('✅ MapelModule: Ready', { userRole: this.userRole });
    },
    
    // ── EVENT LISTENERS ──────────────────────────────────────────────────────
    attachEventListeners() {
        console.log('🔧 MapelModule: Attaching event listeners...');
        
        // Search input dengan debounce
        const searchInput = document.getElementById('search-mapel');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(() => {
                    this.loadMapel(e.target.value);
                }, 400);
            });
        }
        
        // Event delegation untuk tombol aksi di tabel
        document.addEventListener('click', (e) => {
            // Toggle aktif/nonaktif
            if (e.target.closest('.btn-toggle-aktif')) {
                e.preventDefault();
                const btn = e.target.closest('.btn-toggle-aktif');
                const id = parseInt(btn.dataset.id);
                const currentStatus = parseInt(btn.dataset.status);
                this.toggleAktif(id, currentStatus);
            }
            
            // Hapus (pindah ke gudang)
            if (e.target.closest('.btn-hapus')) {
                console.log('🗑️ MapelModule: Delete button clicked');
                e.preventDefault();
                const btn = e.target.closest('.btn-hapus');
                const id = parseInt(btn.dataset.id);
                const nama = btn.dataset.nama;
                console.log('🗑️ MapelModule: Calling confirmGudang with:', { id, nama });
                this.confirmGudang(id, nama);
            }
            
            // Modal close
            if (e.target.closest('[data-action="close"]')) {
                this.closeModal();
            }
        });
    },
    
    // ── DATA LOADING ─────────────────────────────────────────────────────────
    async loadMapel(keyword = '') {
        try {
            const params = {};
            if (keyword) {
                params.search = keyword;
            }
            
            const response = await Api.get('/api/mapel', params);
            
            if (response.success) {
                this.currentData = response.data.mapel || [];
                this.renderTabel();
            } else {
                UI.toast('error', response.message || 'Gagal memuat data');
            }
        } catch (error) {
            console.error('MapelModule: Load error', error);
            UI.toast('error', 'Terjadi kesalahan saat memuat data');
        }
    },
    
    // ── RENDER TABEL ─────────────────────────────────────────────────────────
    renderTabel() {
        const tbody = document.getElementById('mapel-tbody');
        if (!tbody) return;
        
        if (this.currentData.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        <div class="py-3">
                            <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                            <div class="mt-2">Belum ada mata pelajaran</div>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }
        
        const rows = this.currentData.map((mapel, index) => {
            const statusBadge = mapel.is_active 
                ? '<span class="badge bg-success">Aktif</span>'
                : '<span class="badge bg-secondary">Nonaktif</span>';
            
            const statusText = mapel.is_active ? 'Nonaktif' : 'Aktif';
            const statusIcon = mapel.is_active ? '⏸️' : '▶️';
            
            const deskripsi = mapel.deskripsi 
                ? `<small class="text-muted">${this.truncate(mapel.deskripsi, 80)}</small>`
                : '<small class="text-muted fst-italic">—</small>';
            
            // Render kolom pengampu
            const pengampu = this.renderPengampu(mapel.pengampu);
            
            return `
                <tr>
                    <td class="text-center">${index + 1}</td>
                    <td><strong>${this.escapeHtml(mapel.kode)}</strong></td>
                    <td>${this.escapeHtml(mapel.nama)}</td>
                    <td>${pengampu}</td>
                    <td>${deskripsi}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            ${statusBadge}
                            <button class="btn btn-sm btn-outline-secondary btn-toggle-aktif"
                                    data-id="${mapel.id}"
                                    data-status="${mapel.is_active}"
                                    title="Ubah menjadi ${statusText}">
                                ${statusIcon}
                            </button>
                        </div>
                    </td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <a href="/mapel/${mapel.id}/edit" 
                               class="btn btn-outline-primary"
                               title="Edit">
                                ✏️
                            </a>
                            <button class="btn btn-outline-danger btn-hapus"
                                    data-id="${mapel.id}"
                                    data-nama="${this.escapeHtml(mapel.nama)}"
                                    title="Pindah ke Gudang">
                                🗑️
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
        
        tbody.innerHTML = rows;
    },
    
    // ── TOGGLE AKTIF ─────────────────────────────────────────────────────────
    async toggleAktif(id, currentStatus) {
        const newStatus = currentStatus === 1 ? 'Nonaktif' : 'Aktif';
        
        try {
            const formData = new URLSearchParams({
                csrf_token: this.csrfToken
            });
            
            const response = await fetch(`/mapel/${id}/toggle`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                UI.toast('success', `Status berhasil diubah menjadi ${newStatus}`);
                this.loadMapel();
            } else {
                UI.toast('error', result.message || 'Gagal mengubah status');
            }
        } catch (error) {
            console.error('MapelModule: Toggle error', error);
            UI.toast('error', 'Terjadi kesalahan saat mengubah status');
        }
    },
    
    // ── CONFIRM HAPUS ────────────────────────────────────────────────────────
    confirmGudang(id, nama) {
        console.log('🚀 MapelModule: confirmGudang called with:', { id, nama });
        
        const modal = document.getElementById('modal-hapus');
        const namaEl = document.getElementById('delete-mapel-nama');
        const confirmBtn = document.getElementById('confirm-delete-btn');
        
        console.log('🔍 MapelModule: Modal elements:', {
            modal: !!modal,
            namaEl: !!namaEl,
            confirmBtn: !!confirmBtn
        });
        
        if (!modal || !namaEl || !confirmBtn) {
            console.error('❌ MapelModule: Modal elements not found!');
            return;
        }
        
        namaEl.textContent = nama;
        modal.classList.add('active');
        console.log('✅ MapelModule: Modal should be visible now');
        
        // Hapus event listener lama
        const newBtn = confirmBtn.cloneNode(true);
        confirmBtn.parentNode.replaceChild(newBtn, confirmBtn);
        
        // Pasang event listener baru
        newBtn.addEventListener('click', () => {
            this.pindahKeGudang(id);
        });
    },
    
    // ── PINDAH KE GUDANG ─────────────────────────────────────────────────────
    async pindahKeGudang(id) {
        try {
            const formData = new URLSearchParams({
                csrf_token: this.csrfToken
            });
            
            const response = await fetch(`/mapel/${id}/hapus`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: formData
            });
            
            const result = await response.json();
            
            this.closeModal();
            
            if (result.success) {
                UI.toast('success', 'Mata pelajaran berhasil dipindahkan ke Gudang');
                this.loadMapel();
            } else {
                UI.toast('error', result.message || 'Gagal memindahkan ke Gudang');
            }
        } catch (error) {
            console.error('MapelModule: Delete error', error);
            UI.toast('error', 'Terjadi kesalahan saat menghapus data');
        }
    },
    
    // ── MODAL CONTROL ────────────────────────────────────────────────────────
    closeModal() {
        const modal = document.getElementById('modal-hapus');
        if (modal) {
            modal.classList.remove('active');
        }
    },
    
    // ── FORM SUBMIT ──────────────────────────────────────────────────────────
    setupFormSubmit() {
        const form = document.getElementById('form-mapel');
        if (!form) return;
        
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            await this.submitForm(form);
        });
    },
    
    async submitForm(formEl) {
        const action = formEl.dataset.action;
        const formData = new FormData(formEl);
        
        // Konversi checkbox is_active manually (FormData akan skip unchecked checkbox)
        if (!formData.has('is_active')) {
            formData.set('is_active', '0');
        }
        
        // Konversi FormData ke URLSearchParams untuk POST form-encoded
        const data = new URLSearchParams(formData);
        
        try {
            const response = await fetch(action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: data
            });
            
            const result = await response.json();
            
            if (result.success) {
                UI.toast('success', result.message || 'Data berhasil disimpan');
                
                // Redirect ke index jika ada URL redirect
                if (result.data?.redirect) {
                    setTimeout(() => {
                        window.location.href = result.data.redirect;
                    }, 1000);
                }
            } else {
                UI.toast('error', result.message || 'Gagal menyimpan data');
                
                // Tampilkan error per field
                if (result.errors) {
                    this.showFieldErrors(formEl, result.errors);
                }
            }
        } catch (error) {
            console.error('MapelModule: Submit error', error);
            UI.toast('error', 'Terjadi kesalahan saat menyimpan data');
        }
    },
    
    // ── AUTO UPPERCASE ───────────────────────────────────────────────────────
    setupAutoUppercase() {
        const kodeInput = document.getElementById('kode');
        if (kodeInput) {
            kodeInput.addEventListener('input', function() {
                this.value = this.value.toUpperCase();
            });
        }
    },
    
    // ── VALIDATION ERROR DISPLAY ─────────────────────────────────────────────
    showFieldErrors(formEl, errors) {
        // Clear previous errors
        formEl.querySelectorAll('.is-invalid').forEach(el => {
            el.classList.remove('is-invalid');
        });
        
        // Show new errors
        Object.keys(errors).forEach(field => {
            const input = formEl.querySelector(`[name="${field}"]`);
            if (input) {
                input.classList.add('is-invalid');
                const feedback = input.nextElementSibling;
                if (feedback && feedback.classList.contains('invalid-feedback')) {
                    feedback.textContent = errors[field];
                }
            }
        });
    },
    
    // ── RENDER PENGAMPU ──────────────────────────────────────────────────────
    renderPengampu(pengampuString) {
        // pengampuString format: "Nama Guru 1, Nama Guru 2, Nama Guru 3"
        // Jika null/empty → tampilkan "Belum ada pengampu"
        // Jika ada → tampilkan dalam badge, max 2 pertama + "+N lainnya"
        
        if (!pengampuString || pengampuString.trim() === '') {
            return '<small class="text-muted fst-italic">Belum ada pengampu</small>';
        }
        
        // Split nama guru (dipisah koma dari GROUP_CONCAT)
        // Trim extra spaces dari CONCAT gelar
        const guruList = pengampuString.split(',').map(nama => nama.trim().replace(/\s+/g, ' '));
        
        if (guruList.length === 0) {
            return '<small class="text-muted fst-italic">Belum ada pengampu</small>';
        }
        
        // Tampilkan maksimal 2 guru pertama
        const maxShow = 2;
        const displayGuru = guruList.slice(0, maxShow);
        const remaining = guruList.length - maxShow;
        
        let html = '<div class="d-flex flex-wrap gap-1">';
        
        // Render badge untuk setiap guru yang ditampilkan
        displayGuru.forEach(nama => {
            html += `<span class="badge bg-info text-dark" style="font-size: 0.75rem; font-weight: normal;">${this.escapeHtml(nama)}</span>`;
        });
        
        // Jika ada guru lainnya, tampilkan "+N lainnya"
        if (remaining > 0) {
            html += `<span class="badge bg-secondary" style="font-size: 0.75rem; font-weight: normal;" title="${this.escapeHtml(guruList.slice(maxShow).join(', '))}">+${remaining} lainnya</span>`;
        }
        
        html += '</div>';
        return html;
    },
    
    // ── UTILITY FUNCTIONS ────────────────────────────────────────────────────
    escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    },
    
    truncate(text, maxLength) {
        if (!text || text.length <= maxLength) return this.escapeHtml(text);
        return this.escapeHtml(text.substring(0, maxLength)) + '...';
    }
};

// ── AUTO INIT ────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('mapel-app') || document.getElementById('form-mapel')) {
        MapelModule.init();
    }
});

// Export ke window untuk debugging (opsional)
window.MapelModule = MapelModule;
