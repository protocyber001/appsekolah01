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
        mappings: [],
        mappedKelasIds: [],
        mappedGcIds: [],
    },

    // ═══════════════════════════════════════════════════════════════════════
    // INITIALIZATION
    // ═══════════════════════════════════════════════════════════════════════

    /**
     * Initialize module
     */
    init() {
        this.state.isEnabled = document.getElementById('gc-app')?.dataset.isEnabled === '1';
        // Pre-load already-mapped IDs so dropdowns can grey them out
        const appEl = document.getElementById('gc-app');
        try {
            this.state.mappedKelasIds   = JSON.parse(appEl?.dataset.mappedKelasIds   || '[]').map(String);
            this.state.mappedGcIds      = JSON.parse(appEl?.dataset.mappedGcIds      || '[]').map(String);
        } catch(e) {
            this.state.mappedKelasIds = [];
            this.state.mappedGcIds    = [];
        }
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
        document.getElementById('btn-push-all-rosters')?.addEventListener('click',
            () => this.pushAllRosters()
        );
        document.getElementById('btn-push-all-rosters-mapping')?.addEventListener('click',
            () => this.pushAllRosters()
        );
        document.getElementById('btn-sync-all-materials')?.addEventListener('click',
            () => this.syncAllMaterials()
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

        // Load enrollment codes button
        document.getElementById('btn-load-enrollment-codes')?.addEventListener('click',
            () => this.loadEnrollmentCodes()
        );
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

            if (!response.success) {
                UI.toast(response.message || 'Gagal memetakan kelas', 'danger');
                return;
            }

            UI.toast('Kelas berhasil dipetakan ke Google Classroom', 'success');
            document.getElementById('mapping-form').reset();
            setTimeout(() => { window.location.reload(); }, 1500);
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

        const options = this.state.courses.map(course => {
            const isMapped = this.state.mappedGcIds.includes(String(course.id));
            return `<option value="${this.escapeHtml(course.id)}"${isMapped ? ' disabled style="color:#aaa"' : ''}>
                ${this.escapeHtml(course.name || 'Unnamed Course')}${isMapped ? ' (sudah dipetakan)' : ''}
            </option>`;
        }).join('');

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

        const options = this.state.classes.map(kelas => {
            const isMapped = this.state.mappedKelasIds.includes(String(kelas.id));
            const label = `${this.escapeHtml(kelas.nama_kelas || kelas.nama || kelas.name || 'Unnamed Class')} (${kelas.tingkat}${kelas.jurusan ? ' ' + kelas.jurusan : ''})`;
            return `<option value="${kelas.id}"${isMapped ? ' disabled style="color:#aaa"' : ''}>
                ${label}${isMapped ? ' — sudah dipetakan' : ''}
            </option>`;
        }).join('');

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
            const options = this.state.classes.map(k => {
                const isMapped = this.state.mappedKelasIds.includes(String(k.id));
                const label = `${this.escapeHtml(k.nama_kelas || k.nama || 'Kelas')} (${k.tingkat || ''}${k.jurusan ? ' ' + k.jurusan : ''})`;
                return `<option value="${k.id}"${isMapped ? ' disabled style="color:#aaa"' : ''}>${label}${isMapped ? ' — sudah dipetakan' : ''}</option>`;
            }).join('');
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

            if (!response.success) {
                const msg = response.message || 'Gagal membuat kelas di Google Classroom';

                // Scope error — auto-redirect to Google re-auth without user needing to find the button
                if (response.needs_reauth && response.auth_url) {
                    UI.toast('Mengarahkan ke Google untuk otorisasi ulang izin...', 'warning');
                    bootstrap.Modal.getInstance(document.getElementById('modal-create-gc-course'))?.hide();
                    // Show the reauth banner so user understands what's happening
                    const banner = document.getElementById('reauth-banner');
                    if (banner) banner.style.display = '';
                    setTimeout(() => { window.location.href = response.auth_url; }, 1500);
                    return;
                }

                UI.toast(msg, 'danger');

                // Fallback hint inside modal (if needs_reauth flag not present)
                if (msg.includes('Otorisasi Ulang') || msg.includes('insufficient')) {
                    const existing = document.getElementById('create-course-reauth-alert');
                    if (!existing) {
                        const alertEl = document.createElement('div');
                        alertEl.id = 'create-course-reauth-alert';
                        alertEl.className = 'alert alert-warning mt-3';
                        alertEl.innerHTML =
                            '<strong><i class="fas fa-exclamation-triangle"></i> Perlu otorisasi ulang.</strong><br>' +
                            'Tutup modal ini, buka tab <strong>Setup</strong>, lalu klik ' +
                            '<strong>"Otorisasi Ulang (Update Izin)"</strong> untuk memberikan izin menulis ke Google Classroom.';
                        document.getElementById('create-gc-course-form')?.appendChild(alertEl);
                    }
                }
                return;
            }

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
        }).catch(error => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-plus"></i> Buat Kelas';
            UI.toast('Gagal terhubung ke server', 'danger');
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
     * Load enrollment codes from Google Classroom API for all mappings
     */
    loadEnrollmentCodes() {
        const container = document.getElementById('enrollment-codes-container');
        const btn = document.getElementById('btn-load-enrollment-codes');
        if (!container) return;

        const original = btn?.innerHTML;
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memuat...'; }
        container.innerHTML = '<p class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Mengambil kode dari Google Classroom...</p>';

        Api.get('/api/admin/google-classroom/enrollment-codes').then(response => {
            if (btn) { btn.disabled = false; btn.innerHTML = original; }

            if (!response.success || !response.data?.length) {
                container.innerHTML = '<p class="text-muted text-center">Tidak ada kode pendaftaran yang tersedia.</p>';
                return;
            }

            const rows = response.data.map(item => {
                const code = item.enrollment_code
                    ? `<span class="font-monospace font-weight-bold text-primary fs-5">${this.escapeHtml(item.enrollment_code)}</span>
                       <button class="btn btn-sm btn-outline-secondary ml-1 btn-copy-code" data-code="${this.escapeHtml(item.enrollment_code)}" title="Salin kode">
                           <i class="fas fa-copy"></i>
                       </button>`
                    : '<span class="text-muted small">-</span>';

                const link = item.alternate_link
                    ? `<a href="${this.escapeHtml(item.alternate_link)}" target="_blank" class="btn btn-sm btn-outline-info" title="Buka di Google Classroom">
                           <i class="fas fa-external-link-alt"></i> Buka
                       </a>`
                    : '';

                const count = item.student_count !== null
                    ? `<span class="badge badge-${item.student_count > 0 ? 'success' : 'secondary'}">${item.student_count} siswa</span>`
                    : '';

                return `<tr>
                    <td>${this.escapeHtml(item.kelas_name)}</td>
                    <td>${this.escapeHtml(item.gc_course_name)}</td>
                    <td>${code}</td>
                    <td>${count}</td>
                    <td>${link}</td>
                </tr>`;
            }).join('');

            container.innerHTML = `
                <p class="small text-muted mb-2">
                    <i class="fas fa-info-circle"></i>
                    Bagikan kode ini ke siswa. Mereka bisa join lewat <a href="https://classroom.google.com" target="_blank">classroom.google.com</a> → klik "+" → <em>Join class</em> → masukkan kode.
                </p>
                <table class="table table-bordered table-hover table-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>Kelas Lokal</th>
                            <th>Nama di Google Classroom</th>
                            <th>Kode Pendaftaran</th>
                            <th>Siswa Terdaftar</th>
                            <th>Link</th>
                        </tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            `;

            // Bind copy buttons
            container.querySelectorAll('.btn-copy-code').forEach(btn => {
                btn.addEventListener('click', () => {
                    const code = btn.dataset.code;
                    navigator.clipboard?.writeText(code).then(() => {
                        UI.toast(`Kode "${code}" berhasil disalin`, 'success');
                    }).catch(() => {
                        prompt('Salin kode berikut:', code);
                    });
                });
            });

        }).catch(error => {
            if (btn) { btn.disabled = false; btn.innerHTML = original; }
            container.innerHTML = `<div class="alert alert-danger small">${error.message || 'Gagal mengambil kode pendaftaran'}</div>`;
        });
    },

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

        const originalContent = btn.innerHTML;
        btn.disabled = true;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyinkronkan...';

        Api.post('/api/admin/google-classroom/sync-all-rosters', {
            csrf_token: document.querySelector('[name="csrf_token"]').value
        }).then(response => {
            btn.innerHTML = originalContent;
            btn.disabled = false;

            if (!response.success) {
                UI.toast(response.message || 'Sinkronisasi semua roster gagal', 'danger');
                return;
            }

            const studentsSynced = Number(response?.data?.students_synced || 0);
            const teachersSynced = Number(response?.data?.teachers_synced || 0);
            const errorCount = Array.isArray(response?.data?.errors) ? response.data.errors.length : 0;
            const tone = errorCount > 0 ? 'warning' : 'success';
            const fallbackMessage = errorCount > 0
                ? `Sinkronisasi semua roster selesai dengan ${errorCount} kendala (${studentsSynced} siswa, ${teachersSynced} guru)`
                : `Sinkronisasi semua roster selesai (${studentsSynced} siswa, ${teachersSynced} guru)`;

            UI.toast(response.message || fallbackMessage, tone);
            this.loadSyncLogs();
        }).catch(error => {
            btn.innerHTML = originalContent;
            btn.disabled = false;
            UI.toast(error.message || 'Sinkronisasi semua roster gagal', 'danger');
        });
    },

    /**
     * Push all local rosters to Google Classroom
     */
    pushAllRosters() {
        const btn = document.getElementById('btn-push-all-rosters');
        if (!btn) return;

        const originalContent = btn.innerHTML;
        btn.disabled = true;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mendorong...';

        Api.post('/api/admin/google-classroom/push-all-rosters', {
            csrf_token: document.querySelector('[name="csrf_token"]').value
        }).then(response => {
            btn.innerHTML = originalContent;
            btn.disabled = false;

            if (!response.success) {
                UI.toast(response.message || 'Push semua roster gagal', 'danger');
                return;
            }

            const studentsPushed = Number(response?.data?.students_pushed || 0);
            const teachersPushed = Number(response?.data?.teachers_pushed || 0);
            const errorCount = Array.isArray(response?.data?.errors) ? response.data.errors.length : 0;
            const tone = errorCount > 0 ? 'warning' : 'success';
            const fallbackMessage = errorCount > 0
                ? `Push semua roster selesai dengan ${errorCount} kendala (${studentsPushed} siswa, ${teachersPushed} guru)`
                : `Push semua roster selesai (${studentsPushed} siswa, ${teachersPushed} guru)`;

            UI.toast(response.message || fallbackMessage, tone);
            this.loadSyncLogs();
        }).catch(error => {
            btn.innerHTML = originalContent;
            btn.disabled = false;
            UI.toast(error.message || 'Push semua roster gagal', 'danger');
        });
    },

    /**
     * Sync all materials to Google Classroom
     */
    syncAllMaterials() {
        const btn = document.getElementById('btn-sync-all-materials');
        if (!btn) return;

        const originalContent = btn.innerHTML;
        btn.disabled = true;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyinkronkan...';

        Api.post('/api/admin/google-classroom/sync-all-materials', {
            csrf_token: document.querySelector('[name="csrf_token"]').value
        }).then(response => {
            btn.innerHTML = originalContent;
            btn.disabled = false;

            if (!response.success) {
                UI.toast(response.message || 'Sinkronisasi semua materi gagal', 'danger');
                return;
            }

            const totalPushed = Number(response?.data?.pushed || 0);
            const errorCount = Array.isArray(response?.data?.errors) ? response.data.errors.length : 0;
            const tone = errorCount > 0 ? 'warning' : 'success';
            const fallbackMessage = errorCount > 0
                ? `Sinkronisasi semua materi selesai dengan ${errorCount} kendala (${totalPushed} materi dipush)`
                : `Sinkronisasi semua materi selesai (${totalPushed} materi dipush)`;

            UI.toast(response.message || fallbackMessage, tone);
            this.loadSyncLogs();
        }).catch(error => {
            btn.innerHTML = originalContent;
            btn.disabled = false;
            UI.toast(error.message || 'Sinkronisasi semua materi gagal', 'danger');
        });
    },

    /**
     * Sync all grades
     */
    syncAllGrades() {
        const btn = document.getElementById('btn-sync-all-grades');
        if (!btn) return;

        const originalContent = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyinkronkan...';

        Api.post('/api/admin/google-classroom/sync-all-grades', {
            csrf_token: document.querySelector('[name="csrf_token"]').value
        }).then(response => {
            btn.innerHTML = originalContent;
            btn.disabled = false;

            if (!response.success) {
                UI.toast(response.message || 'Sinkronisasi semua nilai gagal', 'danger');
                return;
            }

            const gradesSynced = Number(response?.data?.grades_synced || 0);
            const gradesSkipped = Number(response?.data?.grades_skipped || 0);
            const errorCount = Array.isArray(response?.data?.errors) ? response.data.errors.length : 0;
            const tone = errorCount > 0 ? 'warning' : 'success';
            let fallbackMessage = `Sinkronisasi semua nilai selesai (${gradesSynced} nilai berhasil dipush)`;

            if (errorCount > 0 && gradesSkipped > 0) {
                fallbackMessage = `Sinkronisasi semua nilai selesai dengan ${errorCount} kendala (${gradesSynced} nilai berhasil dipush, ${gradesSkipped} submission dilewati)`;
            } else if (errorCount > 0) {
                fallbackMessage = `Sinkronisasi semua nilai selesai dengan ${errorCount} kendala (${gradesSynced} nilai berhasil dipush)`;
            } else if (gradesSkipped > 0) {
                fallbackMessage = `Sinkronisasi semua nilai selesai (${gradesSynced} nilai berhasil dipush, ${gradesSkipped} submission dilewati)`;
            }

            UI.toast(response.message || fallbackMessage, tone);
            this.loadSyncLogs();
        }).catch(error => {
            btn.innerHTML = originalContent;
            btn.disabled = false;
            UI.toast(error.message || 'Sinkronisasi semua nilai gagal', 'danger');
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

    parseSyncLogMessage(rawMessage) {
        if (!rawMessage || typeof rawMessage !== 'string') {
            return null;
        }

        try {
            return JSON.parse(rawMessage);
        } catch (error) {
            return null;
        }
    },

    formatSyncStatusLabel(status) {
        const normalized = String(status || '').toLowerCase();

        if (normalized === 'success') return 'Berhasil';
        if (normalized === 'partial') return 'Sebagian';
        if (normalized === 'failed') return 'Gagal';

        return status || '-';
    },

    formatSyncStatusBadgeClass(status) {
        const normalized = String(status || '').toLowerCase();

        if (normalized === 'success') return 'success';
        if (normalized === 'failed') return 'danger';
        return 'warning';
    },

    formatSyncLogMessage(log) {
        if (log.summary_message) {
            return this.escapeHtml(log.summary_message);
        }

        if (log.summary_errors) {
            return this.escapeHtml(log.summary_errors);
        }

        const parsed = this.parseSyncLogMessage(log.message);
        if (!parsed) {
            return this.escapeHtml(log.message || '-');
        }

        const segments = [];

        if (log.action === 'grades_sync') {
            if (typeof parsed.grades_synced === 'number') {
                segments.push(`${parsed.grades_synced} nilai dipush`);
            }
            if (typeof parsed.grades_skipped === 'number' && parsed.grades_skipped > 0) {
                segments.push(`${parsed.grades_skipped} dilewati`);
            }
        }

        if (log.action === 'roster_sync') {
            if (typeof parsed.students_synced === 'number') {
                segments.push(`${parsed.students_synced} siswa`);
            }
            if (typeof parsed.teachers_synced === 'number') {
                segments.push(`${parsed.teachers_synced} guru`);
            }
        }

        if (log.action === 'roster_push') {
            if (typeof parsed.students_pushed === 'number') {
                segments.push(`${parsed.students_pushed} siswa didorong`);
            }
            if (typeof parsed.teachers_pushed === 'number') {
                segments.push(`${parsed.teachers_pushed} guru didorong`);
            }
        }

        if (log.action === 'materials_sync' && typeof parsed.pushed === 'number') {
            segments.push(`${parsed.pushed} materi dipush`);
        }

        const errorCount = Array.isArray(parsed.errors)
            ? parsed.errors.length
            : Number(parsed.errors || 0);
        if (errorCount > 0) {
            segments.push(`${errorCount} error`);
        }

        if (!segments.length) {
            return this.escapeHtml(log.message || '-');
        }

        return this.escapeHtml(segments.join(' • '));
    },

    formatSyncLogRecords(log) {
        if (log.summary_records) {
            return this.escapeHtml(log.summary_records);
        }

        const parsed = this.parseSyncLogMessage(log.message);
        const processed = Number(log.records_processed || 0);
        const failed = Number(log.records_failed || 0);

        if (parsed && log.action === 'grades_sync') {
            const synced = Number(parsed.grades_synced || 0);
            const skipped = Number(parsed.grades_skipped || 0);
            return this.escapeHtml(`${processed} total • ${synced} push • ${skipped} skip • ${failed} fail`);
        }

        return this.escapeHtml(`${processed}/${failed}`);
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
                            <small>${this.escapeHtml(log.action_label || log.action || '-')}</small>
                        </td>
                        <td>
                            <span class="badge bg-${this.formatSyncStatusBadgeClass(log.status)}">
                                ${this.escapeHtml(log.status_label || this.formatSyncStatusLabel(log.status))}
                            </span>
                        </td>
                        <td>
                            <small>${this.formatSyncLogMessage(log)}</small>
                        </td>
                        <td>
                            <small>${this.formatSyncLogRecords(log)}</small>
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
