<?php
// This file will be served as JavaScript
// app/Views/google-classroom/google-classroom.js (served via view)
?>

/**
 * Google Classroom Integration Module
 * public/assets/js/modules/google-classroom.js
 */

const GoogleClassroomModule = {
    // ═══════════════════════════════════════════════════════════════════════
    // STATE & CONFIG
    // ═══════════════════════════════════════════════════════════════════════

    state: {
        isEnabled: false,
        courses: [],
        classes: [],
        mappings: []
    },

    // ═══════════════════════════════════════════════════════════════════════
    // INITIALIZATION
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Initialize module
     */
    init() {
        this.state.isEnabled = document.getElementById('gc-app')?.dataset.isEnabled === '1';
        this.attachEventListeners();

        if (this.state.isEnabled) {
            this.loadGoogleCourses();
            this.loadLocalClasses();
        }
    },

    /**
     * Attach event listeners to all interactive elements
     */
    attachEventListeners() {
        // Setup form
        document.getElementById('setup-form')?.addEventListener('submit', 
            (e) => this.handleSetupSubmit(e)
        );

        // Mapping form
        document.getElementById('mapping-form')?.addEventListener('submit',
            (e) => this.handleMappingSubmit(e)
        );

        // Sync buttons
        document.getElementById('btn-sync-all-rosters')?.addEventListener('click',
            () => this.syncAllRosters()
        );
        document.getElementById('btn-sync-all-grades')?.addEventListener('click',
            () => this.syncAllGrades()
        );

        // Disable button
        document.getElementById('btn-disable-gc')?.addEventListener('click',
            () => this.showDisableConfirm()
        );
        document.getElementById('confirm-disable-btn')?.addEventListener('click',
            () => this.disableIntegration()
        );

        // Dynamic roster sync buttons
        document.addEventListener('click', (e) => {
            if (e.target?.classList.contains('btn-sync-roster')) {
                const mappingId = e.target.dataset.id;
                this.syncRosterForMapping(mappingId);
            }
        });

        // Dynamic delete mapping buttons
        document.addEventListener('click', (e) => {
            if (e.target?.classList.contains('btn-delete-mapping')) {
                const mappingId = e.target.dataset.id;
                this.deleteMapping(mappingId);
            }
        });
    },

    // ═══════════════════════════════════════════════════════════════════════
    // SETUP & OAuth
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Handle setup form submission
     */
    handleSetupSubmit(e) {
        e.preventDefault();

        const clientId = document.getElementById('client_id').value.trim();
        const clientSecret = document.getElementById('client_secret').value.trim();

        if (!clientId || !clientSecret) {
            UI.toast('Client ID dan Client Secret harus diisi', 'warning');
            return;
        }

        UI.showLoading();

        Api.post('/api/admin/google-classroom/setup', {
            client_id: clientId,
            client_secret: clientSecret,
            csrf_token: document.querySelector('[name="csrf_token"]').value
        }).then(response => {
            UI.hideLoading();

            if (response.success) {
                UI.toast('Kredensial berhasil disimpan. Arahkan ke halaman login Google...', 'success');

                // Redirect ke authorization URL
                setTimeout(() => {
                    window.location.href = response.auth_url;
                }, 1500);
            }
        }).catch(error => {
            UI.hideLoading();
            UI.toast(error.message || 'Gagal menyimpan kredensial', 'danger');
        });
    },

    // ═══════════════════════════════════════════════════════════════════════
    // LOAD DATA
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Load Google Classroom courses
     */
    loadGoogleCourses() {
        const container = document.getElementById('gc-courses-list');
        if (!container) return;

        Api.get('/api/admin/google-classroom/courses').then(response => {
            if (response.success && response.data) {
                this.state.courses = response.data;
                this.renderGoogleCourses();
                this.updateGoogleCoursesSelect();
            }
        }).catch(error => {
            container.innerHTML = `
                <div class="alert alert-danger small">
                    Gagal memuat Google Classroom: ${error.message}
                </div>
            `;
        });
    },

    /**
     * Render Google Classroom courses list
     */
    renderGoogleCourses() {
        const container = document.getElementById('gc-courses-list');
        if (!container || !this.state.courses.length) return;

        container.innerHTML = this.state.courses.map(course => `
            <div class="list-group-item">
                <h6 class="mb-1">${this.escapeHtml(course.name || 'Unnamed Course')}</h6>
                <small class="text-muted">
                    ${course.id}
                </small>
            </div>
        `).join('');
    },

    /**
     * Update Google Classroom selection dropdown
     */
    updateGoogleCoursesSelect() {
        const select = document.getElementById('select_gc_course');
        if (!select) return;

        const options = this.state.courses.map(course => `
            <option value="${this.escapeHtml(course.id)}">
                ${this.escapeHtml(course.name || 'Unnamed Course')}
            </option>
        `).join('');

        select.innerHTML = '<option value="">-- Pilih Google Classroom --</option>' + options;
    },

    /**
     * Load local classes
     */
    loadLocalClasses() {
        const container = document.getElementById('local-classes-list');
        if (!container) return;

        // Fetch from API or assume data is already in DOM
        Api.get('/api/kelas/list').then(response => {
            if (response.success && response.data) {
                this.state.classes = response.data;
                this.renderLocalClasses();
                this.updateLocalClassesSelect();
            }
        }).catch(error => {
            // Fallback: show empty state
            container.innerHTML = `
                <div class="alert alert-danger small">
                    Gagal memuat kelas lokal: ${error.message}
                </div>
            `;
        });
    },

    /**
     * Render local classes list
     */
    renderLocalClasses() {
        const container = document.getElementById('local-classes-list');
        if (!container || !this.state.classes.length) return;

        container.innerHTML = this.state.classes.map(kelas => `
            <div class="list-group-item">
                <h6 class="mb-1">${this.escapeHtml(kelas.nama || kelas.name || 'Unnamed Class')}</h6>
                <small class="text-muted">
                    ${kelas.tingkat || ''} - ${kelas.jurusan || ''}
                </small>
            </div>
        `).join('');
    },

    /**
     * Update local classes selection dropdown
     */
    updateLocalClassesSelect() {
        const select = document.getElementById('select_kelas');
        if (!select) return;

        const options = this.state.classes.map(kelas => `
            <option value="${kelas.id}">
                ${this.escapeHtml(kelas.nama || kelas.name || 'Unnamed Class')}
            </option>
        `).join('');

        select.innerHTML = '<option value="">-- Pilih Kelas --</option>' + options;
    },

    // ═══════════════════════════════════════════════════════════════════════
    // MAPPING
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Handle mapping form submission
     */
    handleMappingSubmit(e) {
        e.preventDefault();

        const kelasId = document.getElementById('select_kelas').value;
        const googleClassroomId = document.getElementById('select_gc_course').value;

        if (!kelasId || !googleClassroomId) {
            UI.toast('Kelas dan Google Classroom harus dipilih', 'warning');
            return;
        }

        UI.showLoading();

        Api.post('/api/admin/google-classroom/map', {
            kelas_id: kelasId,
            google_classroom_id: googleClassroomId,
            csrf_token: document.querySelector('[name="csrf_token"]').value
        }).then(response => {
            UI.hideLoading();

            if (response.success) {
                UI.toast('Kelas berhasil dipetakan', 'success');
                document.getElementById('mapping-form').reset();
                // TODO: Reload mappings table
            }
        }).catch(error => {
            UI.hideLoading();
            UI.toast(error.message || 'Gagal memetakan kelas', 'danger');
        });
    },

    /**
     * Delete a mapping
     */
    deleteMapping(mappingId) {
        if (!confirm('Hapus pemetaan ini?')) return;

        UI.showLoading();

        Api.post(`/api/admin/google-classroom/mapping/${mappingId}/delete`, {
            csrf_token: document.querySelector('[name="csrf_token"]').value
        }).then(response => {
            UI.hideLoading();

            if (response.success) {
                UI.toast('Pemetaan berhasil dihapus', 'success');
                document.querySelector(`[data-mapping-id="${mappingId}"]`)?.remove();
            }
        }).catch(error => {
            UI.hideLoading();
            UI.toast(error.message || 'Gagal menghapus pemetaan', 'danger');
        });
    },

    // ═══════════════════════════════════════════════════════════════════════
    // SYNCHRONIZATION
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Sync roster for a specific mapping
     */
    syncRosterForMapping(mappingId) {
        const btn = document.querySelector(`[data-id="${mappingId}"].btn-sync-roster`);
        if (!btn) return;

        const originalContent = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sinkronisasi...';

        Api.post(`/api/admin/google-classroom/sync-roster/${mappingId}`, {
            csrf_token: document.querySelector('[name="csrf_token"]').value
        }).then(response => {
            btn.innerHTML = originalContent;
            btn.disabled = false;

            if (response.success) {
                UI.toast(
                    `Roster berhasil disinkronisasi: ${response.data.students_synced} siswa, ${response.data.teachers_synced} guru`,
                    'success'
                );
                this.updateMappingStatus(mappingId, 'synced');
            }
        }).catch(error => {
            btn.innerHTML = originalContent;
            btn.disabled = false;
            UI.toast(error.message || 'Gagal sinkronisasi roster', 'danger');
        });
    },

    /**
     * Sync all rosters
     */
    syncAllRosters() {
        const btn = document.getElementById('btn-sync-all-rosters');
        if (!btn) return;

        const mappingIds = Array.from(document.querySelectorAll('[data-mapping-id]'))
            .map(el => el.dataset.mappingId);

        if (!mappingIds.length) {
            UI.toast('Tidak ada pemetaan untuk disinkronisasi', 'warning');
            return;
        }

        const originalContent = btn.innerHTML;
        btn.disabled = true;

        let completed = 0;

        mappingIds.forEach(mappingId => {
            Api.post(`/api/admin/google-classroom/sync-roster/${mappingId}`, {
                csrf_token: document.querySelector('[name="csrf_token"]').value
            }).then(response => {
                completed++;
                btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${completed}/${mappingIds.length}`;

                if (completed === mappingIds.length) {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                    UI.toast('Semua roster berhasil disinkronisasi', 'success');
                }
            }).catch(error => {
                completed++;
                if (completed === mappingIds.length) {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                }
            });
        });
    },

    /**
     * Sync all grades
     */
    syncAllGrades() {
        const btn = document.getElementById('btn-sync-all-grades');
        if (!btn) return;

        const mappingIds = Array.from(document.querySelectorAll('[data-mapping-id]'))
            .map(el => el.dataset.mappingId);

        if (!mappingIds.length) {
            UI.toast('Tidak ada pemetaan untuk disinkronisasi', 'warning');
            return;
        }

        const originalContent = btn.innerHTML;
        btn.disabled = true;

        let completed = 0;

        mappingIds.forEach(mappingId => {
            Api.post(`/api/admin/google-classroom/sync-grades/${mappingId}`, {
                csrf_token: document.querySelector('[name="csrf_token"]').value
            }).then(response => {
                completed++;
                btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> ${completed}/${mappingIds.length}`;

                if (completed === mappingIds.length) {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                    UI.toast('Semua nilai berhasil disinkronisasi', 'success');
                }
            }).catch(error => {
                completed++;
                if (completed === mappingIds.length) {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                }
            });
        });
    },

    /**
     * Update mapping status in table
     */
    updateMappingStatus(mappingId, status) {
        const row = document.querySelector(`[data-mapping-id="${mappingId}"]`);
        if (!row) return;

        const statusBadge = row.querySelector('.badge');
        if (statusBadge) {
            statusBadge.className = `badge badge-${status === 'synced' ? 'success' : 'warning'}`;
            statusBadge.textContent = status;
        }
    },

    // ═══════════════════════════════════════════════════════════════════════
    // DISABLE/DISCONNECT
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Show disable confirmation modal
     */
    showDisableConfirm() {
        const modal = new bootstrap.Modal(document.getElementById('confirm-disable'));
        modal.show();
    },

    /**
     * Disable integration
     */
    disableIntegration() {
        UI.showLoading();

        Api.post('/api/admin/google-classroom/disable', {
            csrf_token: document.querySelector('[name="csrf_token"]').value
        }).then(response => {
            UI.hideLoading();

            if (response.success) {
                UI.toast('Google Classroom berhasil diputus', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        }).catch(error => {
            UI.hideLoading();
            UI.toast(error.message || 'Gagal memutus Google Classroom', 'danger');
        });
    },

    // ═══════════════════════════════════════════════════════════════════════
    // UTILITY
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Escape HTML special characters
     */
    escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
};

// Auto-initialize when DOM ready
document.addEventListener('DOMContentLoaded', () => {
    GoogleClassroomModule.init();
});
