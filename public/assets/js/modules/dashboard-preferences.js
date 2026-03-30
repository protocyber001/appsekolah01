/**
 * Dashboard Analytics Preferences Handler
 * ═══════════════════════════════════════════════════════════════════════════
 * Mengelola preferensi admin tentang analytics mana yang ditampilkan di dashboard
 */

const DashboardPreferencesModule = {
    /**
     * Initialize preferences module
     */
    init() {
        this.setupEventListeners();
    },

    /**
     * Setup event listeners
     */
    setupEventListeners() {
        const preferencesBtn = document.getElementById('analyticsPreferencesBtn');
        if (preferencesBtn) {
            preferencesBtn.addEventListener('click', () => this.openPreferencesModal());
        }
    },

    /**
     * Open preferences modal
     */
    openPreferencesModal() {
        const modal = this.createPreferencesModal();
        document.body.appendChild(modal);
        modal.style.display = 'flex';
        
        // Close on background click
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
    },

    /**
     * Create preferences modal HTML
     */
    createPreferencesModal() {
        const modal = document.createElement('div');
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
        `;

        modal.innerHTML = `
            <div style="background: white; border-radius: 8px; padding: 2rem; max-width: 500px; width: 90%; max-height: 80vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
                <h2 style="margin: 0 0 1.5rem 0; font-size: 1.5rem; color: #333;">⚙️ Pengaturan Analitik Dashboard</h2>
                <p style="margin: 0 0 1.5rem 0; color: #666; font-size: 0.95rem;">Pilih analitik mana yang ingin ditampilkan di dashboard Anda</p>

                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <!-- Asset Analytics Toggle -->
                    <label style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #f9f9f9; border-radius: 6px; cursor: pointer;">
                        <input type="checkbox" id="show_asset_analytics" style="width: 18px; height: 18px; cursor: pointer;">
                        <div style="flex: 1;">
                            <strong style="display: block; margin-bottom: 0.25rem;">📦 Analitik Sarana & Aset</strong>
                            <small style="color: #666;">Tampilkan statistik inventaris, peminjaman, dan pemeliharaan</small>
                        </div>
                    </label>

                    <!-- E-Learning Analytics Toggle -->
                    <label style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #f9f9f9; border-radius: 6px; cursor: pointer;">
                        <input type="checkbox" id="show_elearning_analytics" style="width: 18px; height: 18px; cursor: pointer;">
                        <div style="flex: 1;">
                            <strong style="display: block; margin-bottom: 0.25rem;">📚 Analitik E-Learning</strong>
                            <small style="color: #666;">Tampilkan statistik materi, submission, dan deadline</small>
                        </div>
                    </label>

                    <!-- Forum Analytics Toggle -->
                    <label style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #f9f9f9; border-radius: 6px; cursor: pointer;">
                        <input type="checkbox" id="show_forum_analytics" style="width: 18px; height: 18px; cursor: pointer;">
                        <div style="flex: 1;">
                            <strong style="display: block; margin-bottom: 0.25rem;">💬 Analitik Forum</strong>
                            <small style="color: #666;">Tampilkan statistik diskusi, komentar, dan kontributor</small>
                        </div>
                    </label>

                    <!-- Google Classroom Analytics Toggle -->
                    <label style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #f9f9f9; border-radius: 6px; cursor: pointer;">
                        <input type="checkbox" id="show_gc_analytics" style="width: 18px; height: 18px; cursor: pointer;">
                        <div style="flex: 1;">
                            <strong style="display: block; margin-bottom: 0.25rem;">🎓 Analitik Google Classroom</strong>
                            <small style="color: #666;">Tampilkan status sinkronisasi dan statistik GC</small>
                        </div>
                    </label>

                    <!-- Account Activity Analytics Toggle -->
                    <label style="display: flex; align-items: center; gap: 1rem; padding: 1rem; background: #f9f9f9; border-radius: 6px; cursor: pointer;">
                        <input type="checkbox" id="show_activity_analytics" style="width: 18px; height: 18px; cursor: pointer;">
                        <div style="flex: 1;">
                            <strong style="display: block; margin-bottom: 0.25rem;">👤 Analitik Aktivitas Akun</strong>
                            <small style="color: #666;">Tampilkan login, logout, dan user activity logs</small>
                        </div>
                    </label>
                </div>

                <div style="display: flex; gap: 1rem; margin-top: 2rem; justify-content: flex-end;">
                    <button onclick="this.closest('div[style*=\'position: fixed\']').remove();" 
                            style="padding: 0.6rem 1.5rem; background: #e0e0e0; color: #333; border: none; border-radius: 5px; cursor: pointer; font-weight: 500;">
                        Batal
                    </button>
                    <button id="savePreferencesBtn" 
                            style="padding: 0.6rem 1.5rem; background: #0066cc; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 500;">
                        💾 Simpan Pengaturan
                    </button>
                </div>

                <div id="preferencesMessage" style="margin-top: 1rem; padding: 0.75rem; border-radius: 5px; display: none; text-align: center; font-size: 0.9rem;"></div>
            </div>
        `;

        // Load current preferences
        this.loadPreferencesIntoForm(modal);

        // Setup save button
        const saveBtn = modal.querySelector('#savePreferencesBtn');
        saveBtn.addEventListener('click', () => this.savePreferences(modal));

        return modal;
    },

    /**
     * Load current preferences into form
     */
    loadPreferencesIntoForm(modal) {
        Api.get('/api/dashboard/preferences')
            .then(response => {
                if (response.success && response.data) {
                    const prefs = response.data;
                    document.getElementById('show_asset_analytics').checked = prefs.show_asset_analytics ?? 1;
                    document.getElementById('show_elearning_analytics').checked = prefs.show_elearning_analytics ?? 1;
                    document.getElementById('show_forum_analytics').checked = prefs.show_forum_analytics ?? 1;
                    document.getElementById('show_gc_analytics').checked = prefs.show_gc_analytics ?? 1;
                    document.getElementById('show_activity_analytics').checked = prefs.show_activity_analytics ?? 1;
                }
            })
            .catch(error => {
                console.error('Error loading preferences:', error);
                UI.toast('Gagal memuat preferensi', 'error');
            });
    },

    /**
     * Save preferences
     */
    savePreferences(modal) {
        const data = {
            show_asset_analytics: document.getElementById('show_asset_analytics').checked ? 1 : 0,
            show_elearning_analytics: document.getElementById('show_elearning_analytics').checked ? 1 : 0,
            show_forum_analytics: document.getElementById('show_forum_analytics').checked ? 1 : 0,
            show_gc_analytics: document.getElementById('show_gc_analytics').checked ? 1 : 0,
            show_activity_analytics: document.getElementById('show_activity_analytics').checked ? 1 : 0,
        };

        const saveBtn = modal.querySelector('#savePreferencesBtn');
        const messageDiv = modal.querySelector('#preferencesMessage');
        
        saveBtn.disabled = true;
        saveBtn.textContent = '⏳ Menyimpan...';

        Api.post('/api/dashboard/preferences', data)
            .then(response => {
                if (response.success) {
                    messageDiv.style.display = 'block';
                    messageDiv.style.background = '#d4edda';
                    messageDiv.style.color = '#155724';
                    messageDiv.textContent = '✓ Preferensi berhasil disimpan. Halaman akan dimuat ulang...';
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    throw new Error(response.message || 'Gagal menyimpan preferensi');
                }
            })
            .catch(error => {
                console.error('Error saving preferences:', error);
                messageDiv.style.display = 'block';
                messageDiv.style.background = '#f8d7da';
                messageDiv.style.color = '#721c24';
                messageDiv.textContent = 'Gagal menyimpan preferensi. Silakan coba lagi.';
                
                saveBtn.disabled = false;
                saveBtn.textContent = '💾 Simpan Pengaturan';
            });
    }
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('analyticsPreferencesBtn')) {
        DashboardPreferencesModule.init();
    }
});
