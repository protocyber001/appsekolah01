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

        // Re-authorize (get fresh token with updated scopes)
        document.getElementById('btn-re-auth')?.addEventListener('click',
            () => this.reAuthorize()
        );

        // Logs tab click
        document.querySelector('a[data-bs-target="#logs-tab"]')?.addEventListener('click', 
            () => this.loadSyncLogs()
        );

        // Create Google Classroom course
        document.getElementById('btn-create-gc-course')?.addEventListener('click',
            () => this.openCreateCourseModal()
        );
        document.getElementById('btn-create-gc-course-submit')?.addEventListener('click',
            () => this.handleCreateCourse()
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

    /**
     * Handle mapping form submission
     */
    handleMappingSubmit(e) {
        e.preventDefault();

        const kelasId = document.getElementById('select_kelas').value.trim();
        const googleClassroomId = document.getElementById('select_gc_course').value.trim();

        if (!kelasId || !googleClassroomId) {
            UI.toast('Kelas lokal dan Google Classroom harus dipilih', 'warning');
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
                UI.toast('Kelas berhasil dipetakan ke Google Classroom', 'success');
                
                // Reset form
                document.getElementById('mapping-form').reset();
                
                // Refresh mappings list or redirect
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            }
        }).catch(error => {
            UI.hideLoading();
            UI.toast(error.message || 'Gagal memetakan kelas', 'danger');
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
                <h6 class="mb-1">${this.escapeHtml(kelas.nama_kelas || kelas.nama || kelas.name || 'Unnamed Class')}</h6>
                <small class="text-muted">
                    ${kelas.tingkat || ''} ${kelas.jurusan ? '- ' + kelas.jurusan : ''} (${kelas.jumlah_siswa || 0} siswa)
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
                ${this.escapeHtml(kelas.nama_kelas || kelas.nama || kelas.name || 'Unnamed Class')} (${kelas.tingkat}${kelas.jurusan ? ' ' + kelas.jurusan : ''})
            </option>
        `).join('');

        select.innerHTML = '<option value="">-- Pilih Kelas --</option>' + options;
    },

    // ═══════════════════════════════════════════════════════════════════════
    // MAPPING
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Open the "create new Google Classroom course" modal
     * Pre-fills the modal's local-class dropdown from state.classes
     */
    openCreateCourseModal() {
        // Populate modal's kelas dropdown from already-loaded state
        const select = document.getElementById('gc_course_kelas_id');
        if (select && this.state.classes.length) {
            const options = this.state.classes.map(k =>
                `<option value="${k.id}">${this.escapeHtml(k.nama_kelas || k.nama || 'Kelas')} (${k.tingkat || ''}${k.jurusan ? ' ' + k.jurusan : ''})</option>`
            ).join('');
            select.innerHTML = '<option value="">-- Pilih kelas lokal untuk dipetakan --</option>' + options;
        }

        const modal = new bootstrap.Modal(document.getElementById('modal-create-gc-course'));
        modal.show();
    },

    /**
     * Submit the create-course form to the backend
     */
    handleCreateCourse() {
        const courseName = document.getElementById('gc_course_name').value.trim();
        if (!courseName) {
            UI.toast('Nama kelas harus diisi', 'warning');
            document.getElementById('gc_course_name').focus();
            return;
        }

        const payload = {
            course_name:  courseName,
            section:      document.getElementById('gc_course_section').value.trim(),
            room:         document.getElementById('gc_course_room').value.trim(),
            description:  document.getElementById('gc_course_desc').value.trim(),
            kelas_id:     document.getElementById('gc_course_kelas_id').value || '',
            csrf_token:   document.querySelector('[name="csrf_token"]').value,
        };

        const submitBtn = document.getElementById('btn-create-gc-course-submit');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membuat...';

        Api.post('/api/admin/google-classroom/create-course', payload).then(response => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-plus"></i> Buat Kelas';

            if (response.success) {
                // Hide modal
                bootstrap.Modal.getInstance(document.getElementById('modal-create-gc-course'))?.hide();

                const msg = response.message || 'Kelas berhasil dibuat';
                UI.toast(msg, 'success');

                const data = response.data;
                // Add the new course to the courses list and dropdowns
                if (data?.google_classroom_id) {
                    const newCourse = {
                        id:   data.google_classroom_id,
                        name: data.google_classroom_name || payload.course_name,
                    };
                    this.state.courses.push(newCourse);
                    this.renderGoogleCourses();
                    this.updateGoogleCoursesSelect();

                    // Auto-select the new course in the mapping dropdown
                    const sel = document.getElementById('select_gc_course');
                    if (sel) sel.value = data.google_classroom_id;
                }

                // Reload page after short delay if mapping was also created
                if (data?.mapping_id) {
                    setTimeout(() => window.location.reload(), 1500);
                }
            }
        }).catch(error => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-plus"></i> Buat Kelas';
            UI.toast(error.message || 'Gagal membuat kelas di Google Classroom', 'danger');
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

    /**
     * Load and display sync logs
     */
    loadSyncLogs() {
        const tbody = document.getElementById('sync-logs-tbody');
        if (!tbody) return;

        tbody.innerHTML = '<tr><td colspan="6" class="text-muted text-center py-3"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>';

        Api.get('/api/admin/google-classroom/sync-logs?limit=50').then(response => {
            if (response.success && response.data) {
                if (response.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-muted text-center py-3">Belum ada log sinkronisasi</td></tr>';
                    return;
                }

                tbody.innerHTML = response.data.map(log => `
                    <tr>
                        <td>
                            <small>${new Date(log.created_at).toLocaleString('id-ID')}</small>
                        </td>
                        <td>
                            <small>${log.nama_kelas || 'Global'}</small>
                        </td>
                        <td>
                            <small>${log.action || '-'}</small>
                        </td>
                        <td>
                            <span class="badge bg-${log.status === 'success' ? 'success' : (log.status === 'failed' ? 'danger' : 'warning')}">
                                ${log.status}
                            </span>
                        </td>
                        <td>
                            <small>${log.message || '-'}</small>
                        </td>
                        <td>
                            <small>${log.records_processed || 0}/${log.records_failed || 0}</small>
                        </td>
                    </tr>
                `).join('');
            }
        }).catch(error => {
            tbody.innerHTML = '<tr><td colspan="6" class="text-danger text-center py-3">Gagal memuat log: ' + error.message + '</td></tr>';
        });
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

    /**
     * Redirect user to Google to re-authorize with updated scopes
     */
    reAuthorize() {
        UI.showLoading();

        Api.get('/api/admin/google-classroom/auth-url').then(response => {
            UI.hideLoading();
            if (response.success && response.auth_url) {
                UI.toast('Mengarahkan ke Google untuk otorisasi ulang...', 'info');
                setTimeout(() => {
                    window.location.href = response.auth_url;
                }, 800);
            }
        }).catch(error => {
            UI.hideLoading();
            UI.toast(error.message || 'Gagal mendapatkan URL otorisasi', 'danger');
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
