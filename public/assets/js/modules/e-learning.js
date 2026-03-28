/**
 * E-Learning Module
 * File: public/assets/js/modules/e-learning.js
 * Handles e-learning interactions (AJAX submissions, grading, etc.)
 */

const ELearningModule = {
    init() {
        this.setupEventListeners();
        this.setupFileValidation();
        this.setupResetSubmissionButton();
        this.setupDuplicateMateriButton();
        this.setupDeleteButton();
        this.setupSubmitForm();
        this.setupQuizRenderer();
    },

    setupEventListeners() {
        // Form submission handling (exclude submit-form which has its own handler)
        const forms = document.querySelectorAll('form[id*="form"], form[id*="submit"]');
        forms.forEach(form => {
            if (form.id === 'submit-form') return; // handled by setupSubmitForm
            form.addEventListener('submit', (e) => {
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    submitBtn.dataset.originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
                }
            });
        });

        // Grade score display
        const skorInput = document.getElementById('skor');
        if (skorInput) {
            skorInput.addEventListener('change', this.updateGradeDisplay.bind(this));
            skorInput.addEventListener('input', this.updateGradeDisplay.bind(this));
        }
    },

    setupFileValidation() {
        const fileInputs = document.querySelectorAll('input[type="file"]');
        fileInputs.forEach(input => {
            if (input.name === 'file') {
                input.addEventListener('change', (e) => {
                    const file = e.target.files[0];
                    if (file) {
                        // Check file size (50MB)
                        const maxSize = 50 * 1024 * 1024;
                        if (file.size > maxSize) {
                            alert('File terlalu besar. Maksimal 50MB');
                            e.target.value = '';
                            return;
                        }

                        // Check file type
                        const allowedTypes = [
                            'application/pdf',
                            'application/msword',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/vnd.ms-powerpoint',
                            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                        ];
                        if (!allowedTypes.includes(file.type)) {
                            alert('Format file tidak diizinkan. Hanya PDF, Word, dan PowerPoint yang diperbolehkan');
                            e.target.value = '';
                            return;
                        }
                    }
                });
            }
        });
    },

    updateGradeDisplay() {
        const skor = parseInt(document.getElementById('skor')?.value) || 0;
        const numericDisplay = document.getElementById('score-numeric');
        const letterDisplay = document.getElementById('score-letter');
        const statusDisplay = document.getElementById('score-status');

        if (!numericDisplay) return;

        numericDisplay.textContent = skor + '/100';

        let letter = 'N/A';
        let status = 'Belum Dinilai';
        let statusClass = 'text-secondary';

        if (skor >= 85) {
            letter = 'A';
            status = 'Sangat Baik';
            statusClass = 'text-success';
        } else if (skor >= 70) {
            letter = 'B';
            status = 'Baik';
            statusClass = 'text-info';
        } else if (skor >= 60) {
            letter = 'C';
            status = 'Cukup';
            statusClass = 'text-warning';
        } else if (skor >= 45) {
            letter = 'D';
            status = 'Kurang';
            statusClass = 'text-danger';
        } else if (skor > 0) {
            letter = 'E';
            status = 'Sangat Kurang';
            statusClass = 'text-danger';
        }

        letterDisplay.textContent = letter;
        letterDisplay.className = 'text-primary';
        statusDisplay.textContent = status;
        statusDisplay.className = statusClass;
    },

    /**
     * Submit material via AJAX
     */
    async submitMaterial(formId, redirectUrl) {
        const form = document.getElementById(formId);
        if (!form) return;

        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;

        try {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                UI.toast({
                    title: 'Sukses!',
                    message: data.message,
                    type: 'success'
                });
                
                if (data.redirect) {
                    setTimeout(() => window.location.href = data.redirect, 1500);
                }
            } else {
                UI.toast({
                    title: 'Error',
                    message: data.message || 'Terjadi kesalahan',
                    type: 'error'
                });
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        } catch (error) {
            UI.toast({
                title: 'Error',
                message: 'Gagal terhubung ke server: ' + error.message,
                type: 'error'
            });
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    },

    /**
     * Load submissions via AJAX
     */
    async loadSubmissions(materiId) {
        const url = `${App.BASE_URL}/api/e-learning/${materiId}/submissions`;
        
        try {
            const response = await fetch(url, {
                headers: {
                    'Authorization': `Bearer ${App.CSRF_TOKEN}`
                }
            });

            const data = await response.json();
            
            if (data.success) {
                return data.data;
            }
            return [];
        } catch (error) {
            console.error('Error loading submissions:', error);
            return [];
        }
    },

    /**
     * Request revision with confirmation
     */
    async requestRevision(submissionId) {
        const feedback = document.getElementById('feedback')?.value;

        if (!feedback?.trim()) {
            alert('Catatan revisi tidak boleh kosong');
            return;
        }

        if (!confirm('Minta siswa untuk merevisi pengumpulan ini?')) {
            return;
        }

        const form = new FormData();
        form.append('csrf_token', App.CSRF_TOKEN);
        form.append('feedback', feedback);

        try {
            const response = await fetch(
                `${App.BASE_URL}/submission/${submissionId}/revise-request`,
                {
                    method: 'POST',
                    body: form
                }
            );

            const data = await response.json();

            if (data.success) {
                UI.toast('success', data.message || 'Permintaan revisi berhasil dikirim');
                setTimeout(() => window.location.href = data.redirect, 1500);
            } else {
                UI.toast('error', data.message || 'Gagal mengirim permintaan revisi');
            }
        } catch (error) {
            UI.toast('error', 'Gagal mengirim permintaan revisi: ' + (error.message || 'Unknown error'));
        }
    },

    /**
     * Setup reset submission button handler
     */
    setupResetSubmissionButton() {
        // Handle button di submission-detail (#btn-reset-submission)
        const btnReset = document.getElementById('btn-reset-submission');
        if (btnReset) {
            btnReset.addEventListener('click', () => this.confirmResetSubmission(btnReset));
        }
        
        // Handle buttons di submissions-list (.btn-reset-submission)
        const resetButtons = document.querySelectorAll('.btn-reset-submission');
        resetButtons.forEach(btn => {
            btn.addEventListener('click', () => this.confirmResetSubmission(btn));
        });
    },

    /**
     * Show confirmation modal for reset submission
     */
    confirmResetSubmission(btn) {
        const submissionId = btn.dataset.submissionId;
        const siswaName = btn.dataset.submissionSiswa;
        const materiName = btn.dataset.submissionMateri;

        // Create modal HTML dengan z-index tinggi untuk override impersonation banner
        const modalHTML = `
            <div class="modal fade" id="resetModal" tabindex="-1" aria-hidden="true" style="z-index: 2000;">
                <div class="modal-dialog" style="z-index: 2001;">
                    <div class="modal-content">
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title">
                                <i class="fas fa-redo"></i> Reset Pengumpulan
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning mb-3">
                                <strong><i class="fas fa-exclamation-triangle"></i> Perhatian!</strong><br>
                                Tindakan ini akan menghapus semua jawaban dan file pengumpulan siswa.
                            </div>
                            <p>
                                <strong>Siswa:</strong> ${siswaName}<br>
                                <strong>Materi:</strong> ${materiName}
                            </p>
                            <p class="text-muted small mb-0">
                                Siswa akan diminta untuk mengumpulkan ulang tugas/kuis ini.
                                Perubahan ini tidak bisa dibatalkan.
                            </p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                Batal
                            </button>
                            <button type="button" class="btn btn-danger" id="confirmReset">
                                <i class="fas fa-redo"></i> Lanjutkan Reset
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Remove existing modal if any
        const existingModal = document.getElementById('resetModal');
        if (existingModal) {
            existingModal.remove();
        }

        // Add modal to body
        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('resetModal'));
        
        // Fix backdrop z-index untuk kasus impersonation banner
        const modalElement = document.getElementById('resetModal');
        modal.show();
        
        // Set z-index untuk backdrop setelah modal ditampilkan
        setTimeout(() => {
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.style.zIndex = '1999';
            }
        }, 100);

        // Handle confirm button
        const confirmBtn = document.getElementById('confirmReset');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', async () => {
                modal.hide();
                await this.resetSubmission(submissionId);
            });
        }
    },

    /**
     * Reset submission via API
     */
    async resetSubmission(submissionId) {
        const csrfToken = document.querySelector('[data-csrf-token]')?.dataset.csrfToken || App.CSRF_TOKEN;

        if (!csrfToken) {
            console.warn('CSRF token not found');
            UI.toast('error', 'CSRF token tidak ditemukan. Silakan refresh halaman.');
            return;
        }

        const form = new FormData();
        form.append('csrf_token', csrfToken);

        try {
            UI.showLoading(true);

            console.log('Sending reset request to:', `${App.BASE_URL}/submission/${submissionId}/reset`);
            console.log('CSRF Token:', csrfToken.substring(0, 20) + '...');

            const response = await fetch(
                `${App.BASE_URL}/submission/${submissionId}/reset`,
                {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': csrfToken
                    },
                    body: form
                }
            );

            console.log('Response status:', response.status);

            // Check if response is JSON
            const contentType = response.headers.get('content-type');
            console.log('Response content-type:', contentType);

            if (!contentType || !contentType.includes('application/json')) {
                UI.showLoading(false);
                console.error('Invalid response content-type:', contentType);
                console.error('Response status:', response.status);
                
                const text = await response.text();
                console.error('Response body:', text);
                
                UI.toast('error', 'Server mengembalikan response yang tidak valid (' + response.status + ')');
                return;
            }

            const data = await response.json();
            console.log('Response data:', data);

            UI.showLoading(false);

            if (data.success) {
                UI.toast('success', data.message || 'Pengumpulan berhasil direset');
                // Redirect after 1.5 seconds
                setTimeout(() => window.location.href = data.redirect, 1500);
            } else {
                UI.toast('error', data.message || 'Gagal mereset pengumpulan');
            }
        } catch (error) {
            UI.showLoading(false);
            console.error('Reset submission error:', error);
            console.error('Error stack:', error.stack);
            UI.toast('error', 'Gagal mereset pengumpulan: ' + (error.message || 'Unknown error'));
        }
    },

    /**
     * Setup duplicate material button
     * Handles both detail page (#btn-duplikasi-materi) and list page (.btn-duplikat)
     */
    setupDuplicateMateriButton() {
        // Detail page: single duplicate button
        const btn = document.getElementById('btn-duplikasi-materi');
        if (btn) {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.showDuplicateModal();
            });
        }

        // List page: delegate click on .btn-duplikat (multiple cards)
        let selectedMateriId = null;
        document.addEventListener('click', (e) => {
            const dupBtn = e.target.closest('.btn-duplikat');
            if (!dupBtn) return;
            selectedMateriId = dupBtn.dataset.materiId;
            const modal = document.getElementById('modalDuplikatMateri');
            if (modal) {
                new bootstrap.Modal(modal).show();
            }
        });

        // List page: confirm duplicate
        const confirmBtn = document.getElementById('btn-duplikat-confirm');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', async () => {
                const kelasId = document.getElementById('duplikat-kelas-id')?.value;
                const includeDeadline = document.getElementById('duplikat-include-deadline')?.checked;

                if (!kelasId) {
                    UI.toast('warning', 'Pilih kelas tujuan terlebih dahulu');
                    return;
                }
                if (!selectedMateriId) {
                    UI.toast('error', 'Materi tidak ditemukan');
                    return;
                }

                const originalHtml = confirmBtn.innerHTML;
                confirmBtn.disabled = true;
                confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menduplikasi...';

                try {
                    const data = await Api.post(
                        `/api/e-learning/${selectedMateriId}/duplicate`,
                        {
                            target_kelas_id: parseInt(kelasId),
                            include_deadline: includeDeadline ? 1 : 0
                        }
                    );
                    if (data.success) {
                        UI.toast('success', data.message || 'Materi berhasil diduplikasi!');
                        bootstrap.Modal.getInstance(document.getElementById('modalDuplikatMateri'))?.hide();
                        setTimeout(() => window.location.reload(), 1200);
                    } else {
                        UI.toast('error', data.message || 'Gagal menduplikasi materi');
                    }
                } catch (error) {
                    console.error('Duplicate error:', error);
                    UI.toast('error', 'Terjadi kesalahan saat menduplikasi materi');
                } finally {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = originalHtml;
                }
            });
        }
    },

    /**
     * Show duplicate material modal
     */
    showDuplicateModal() {
        const appDiv = document.getElementById('app');
        if (!appDiv) {
            UI.toast('error', 'Data materi tidak ditemukan');
            return;
        }

        const materiId = appDiv.dataset.materiId;
        let kelasList = [];
        
        try {
            kelasList = JSON.parse(appDiv.dataset.kelasSederajat || '[]');
        } catch (e) {
            console.error('Error parsing kelas list:', e);
        }

        if (!kelasList || kelasList.length === 0) {
            UI.toast('warning', 'Tidak ada kelas sederajat untuk diduplikasi');
            return;
        }

        // Show modal immediately with all classes (non-blocking)
        this.displayDuplicateModal(materiId, kelasList, []);
        
        // Then fetch conflict info in background (non-blocking)
        this.checkConflictsInBackground(materiId);
    },

    /**
     * Check for conflicts in background and update modal
     */
    checkConflictsInBackground(materiId) {
        fetch(App.BASE_URL + '/api/e-learning/' + materiId + '/check-duplicate', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            console.log('Conflict check complete:', data);
            if (data.success && data.conflicting_classes) {
                // Update select options with conflicts
                ELearningModule.updateModalWithConflicts(data.conflicting_classes);
            }
        })
        .catch(err => {
            console.error('Conflict check error (non-blocking):', err);
        });
    },

    /**
     * Update modal select with conflict info
     */
    updateModalWithConflicts(conflictingClasses) {
        const selectEl = document.getElementById('select-kelas-target');
        if (!selectEl) return;

        const options = selectEl.querySelectorAll('option');
        options.forEach(option => {
            if (option.value === '') return; // Skip placeholder
            
            const kelasId = parseInt(option.value);
            if (conflictingClasses.includes(kelasId)) {
                option.disabled = true;
                option.text = option.text.replace(' ⚠️ Sudah ada', '') + ' ⚠️ Sudah ada';
            }
        });
    },

    /**
     * Display duplicate material modal with conflict highlighting
     */
    displayDuplicateModal(materiId, kelasList, conflictingClasses) {
        // Build kelas options with conflict indicators
        let kelasOptions = '<option value="">-- Pilih Kelas --</option>';
        kelasList.forEach(k => {
            const isConflict = conflictingClasses.includes(k.id);
            const disabled = isConflict ? 'disabled' : '';
            const label = k.nama_kelas + ' (' + (k.jurusan || 'Umum') + ')';
            const displayLabel = isConflict ? label + ' ⚠️ Sudah ada' : label;
            
            kelasOptions += `<option value="${k.id}" ${disabled}>${displayLabel}</option>`;
        });

        const conflictWarning = conflictingClasses.length > 0 ? `
            <div class="alert alert-warning py-2 px-3 mb-3">
                <small>
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Perhatian:</strong> Beberapa kelas sudah memiliki materi dengan judul yang sama. 
                    Opsi tersebut dinonaktifkan untuk mencegah duplikat.
                </small>
            </div>
        ` : '';

        const modalHtml = `
            <div class="modal fade" id="modal-duplikasi" tabindex="-1" role="dialog" style="z-index: 2000;">
                <div class="modal-dialog" role="document" style="z-index: 2001;">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title">Duplikasi Materi ke Kelas Sederajat</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            ${conflictWarning}
                            <div class="form-group mb-3">
                                <label for="select-kelas-target"><strong>Pilih Kelas Tujuan:</strong></label>
                                <select id="select-kelas-target" class="form-control">
                                    ${kelasOptions}
                                </select>
                                <small class="text-muted d-block mt-2">
                                    <i class="fas fa-info-circle"></i>
                                    Materi akan disalin ke kelas yang dipilih dengan semua konten yang sama.
                                </small>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="check-include-deadline">
                                <label class="form-check-label" for="check-include-deadline">
                                    Sertakan tanggal deadline jika ada
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary" id="btn-confirm-duplikasi">
                                <i class="fas fa-check"></i> Duplikasi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Remove existing modal if any
        const existingModal = document.getElementById('modal-duplikasi');
        if (existingModal) {
            existingModal.remove();
        }

        // Add modal to page
        document.body.insertAdjacentHTML('beforeend', modalHtml);

        // Setup backdrop z-index
        const newModal = document.getElementById('modal-duplikasi');
        const modalInstance = new bootstrap.Modal(newModal);

        setTimeout(() => {
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.style.zIndex = '1999';
            }
        }, 50);

        // Confirm button handler
        const confirmBtn = newModal.querySelector('#btn-confirm-duplikasi');
        confirmBtn.addEventListener('click', () => {
            const targetKelasId = document.getElementById('select-kelas-target').value;
            if (!targetKelasId) {
                UI.toast('warning', 'Pilih kelas tujuan terlebih dahulu');
                return;
            }

            const includeDeadline = document.getElementById('check-include-deadline').checked ? 1 : 0;
            this.duplicateMateri(materiId, targetKelasId, includeDeadline, modalInstance);
        });

        modalInstance.show();
    },

    /**
     * Send duplicate request via AJAX
     */
    async duplicateMateri(materiId, targetKelasId, includeDeadline, modalInstance) {
        try {
            UI.showLoading(true);

            const appDiv = document.getElementById('app');
            const csrfToken = appDiv?.dataset.csrfToken || App.CSRF_TOKEN;

            const url = App.BASE_URL + '/api/e-learning/' + materiId + '/duplicate';
            console.log('Duplicate URL:', url);

            const response = await fetch(
                url,
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({
                        target_kelas_id: parseInt(targetKelasId),
                        include_deadline: includeDeadline
                    })
                }
            );

            UI.showLoading(false);

            if (!response.ok) {
                const text = await response.text();
                console.error('Response status:', response.status);
                console.error('Response text:', text);
                throw new Error('HTTP ' + response.status);
            }

            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('Invalid response type: ' + contentType);
            }

            const data = await response.json();
            console.log('Duplicate response:', data);

            if (data.success) {
                modalInstance.hide();
                UI.toast('success', 'Materi berhasil diduplikasi');
                
                // Refresh page after 1.5 seconds
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                UI.toast('error', data.message || 'Gagal menduplikasi materi');
            }
        } catch (error) {
            UI.showLoading(false);
            console.error('Duplicate materi error:', error);
            console.error('Error stack:', error.stack);
            UI.toast('error', 'Gagal menduplikasi materi: ' + (error.message || 'Unknown error'));
        }
    },

    // =============================
    // Utility: HTML Escaping
    // =============================
    escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    },

    // =============================
    // Utility: Map Quiz Types
    // =============================
    mapQuizType(type) {
        // Normalize quiz type from both old and new formats
        const typeMap = {
            'multiple_choice': 'pilihan_ganda',
            'pilihan_ganda': 'pilihan_ganda',
            'true_false': 'benar_salah',
            'essay': 'essay',
            'short_answer': 'jawaban_singkat'
        };
        return typeMap[type] || type;
    },

    // =============================
    // Delete Material
    // =============================
    setupDeleteButton() {
        // Detail page: single delete button reads from #app data
        const btn = document.getElementById('btn-delete-materi');
        if (btn) {
            btn.addEventListener('click', () => {
                this.deleteMaterial();
            });
        }

        // List page: delegate click on .btn-hapus-materi (multiple cards)
        document.addEventListener('click', (e) => {
            const delBtn = e.target.closest('.btn-hapus-materi');
            if (!delBtn) return;
            this.deleteMaterial(delBtn.dataset.materiId, delBtn.dataset.materiNama);
        });
    },

    deleteMaterial(materiId, materiNama) {
        const appEl = document.getElementById('app');
        const id = materiId || appEl?.dataset.materiId;
        const nama = materiNama || appEl?.dataset.materiJudul || 'materi ini';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
                       || appEl?.dataset.csrfToken || '';

        if (!id) return;

        if (!confirm(`Yakin ingin menghapus "${nama}"?\nData akan dipindah ke Gudang dan bisa dikembalikan oleh Admin.`)) {
            return;
        }

        const baseUrl = (typeof App !== 'undefined' && App.BASE_URL) ? App.BASE_URL : '';

        fetch(`${baseUrl}/e-learning/${id}/delete`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: `csrf_token=${encodeURIComponent(csrfToken)}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (typeof UI !== 'undefined' && UI.toast) {
                    UI.toast('success', data.message || 'Materi berhasil dihapus');
                }
                setTimeout(() => {
                    window.location.href = `${baseUrl}/e-learning`;
                }, 1000);
            } else {
                alert(data.message || 'Gagal menghapus materi');
            }
        })
        .catch(err => {
            console.error('Delete error:', err);
            alert('Terjadi kesalahan: ' + err.message);
        });
    },

    // =============================
    // Submit Form (Quiz / File / Video)
    // =============================
    setupSubmitForm() {
        const form = document.getElementById('submit-form');
        if (!form) return;

        form.addEventListener('submit', (e) => {
            e.preventDefault();

            const appEl = document.getElementById('app');
            const materiTipe = appEl?.dataset.materiTipe || '';
            const baseUrl = (typeof App !== 'undefined' && App.BASE_URL) ? App.BASE_URL : '';
            const formData = new FormData(form);

            // Collect quiz answers if kuis type
            if (materiTipe === 'kuis') {
                const quizContainer = document.getElementById('quiz-container');
                const quizData = quizContainer?.dataset.quizQuestions;

                if (!quizData) {
                    alert('Data soal kuis tidak ditemukan');
                    return;
                }

                try {
                    const questions = JSON.parse(quizData);
                    const answers = {};
                    let allMcqAnswered = true;
                    let correctCount = 0;
                    let mcqCount = 0;
                    let hasEssay = false;

                    questions.forEach((q, index) => {
                        const normalizedType = ELearningModule.mapQuizType(q.tipe || q.type || 'pilihan_ganda');
                        const isEssay = normalizedType === 'essay' || normalizedType === 'jawaban_singkat';

                        if (isEssay) {
                            hasEssay = true;
                            // Collect textarea value for essay
                            const textarea = document.querySelector(`textarea[name="quiz_q${index}"]`);
                            const essayText = textarea ? textarea.value.trim() : '';
                            answers[`q${index}`] = {
                                question: q.pertanyaan || q.text || '',
                                answer: essayText,
                                type: normalizedType,
                                is_correct: null  // manual grading
                            };
                        } else {
                            mcqCount++;
                            const selected = document.querySelector(`input[name="quiz_q${index}"]:checked`);
                            if (!selected) {
                                allMcqAnswered = false;
                            } else {
                                const selectedValue = parseInt(selected.value);
                                const jawaban = q.jawaban_benar !== undefined ? q.jawaban_benar : (q.correct ?? -1);
                                const isCorrect = selectedValue === jawaban;
                                if (isCorrect) correctCount++;
                                answers[`q${index}`] = {
                                    question: q.pertanyaan || q.text || '',
                                    answer: selectedValue,
                                    jawaban_benar: jawaban,
                                    is_correct: isCorrect
                                };
                            }
                        }
                    });

                    if (!allMcqAnswered) {
                        alert('Silakan jawab semua soal pilihan ganda sebelum mengumpulkan');
                        return;
                    }

                    // Score based on MCQ only; essays are 0 until manually graded
                    const totalQuestions = questions.length;
                    const score = mcqCount > 0
                        ? Math.round((correctCount / mcqCount) * (mcqCount / totalQuestions) * 100)
                        : 0;

                    // Add quiz answers and score to form
                    formData.append('answers', JSON.stringify(answers));
                    formData.append('quiz_score', score);
                    formData.append('correct_count', correctCount);
                    formData.append('total_questions', totalQuestions);
                    formData.append('has_essay', hasEssay ? '1' : '0');

                } catch (err) {
                    console.error('Error processing answers:', err);
                    alert('Terjadi kesalahan saat memproses jawaban Anda');
                    return;
                }
            }

            const btn = form.querySelector('button[type="submit"]');
            const originalText = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
            }

            fetch(form.action, {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect || `${baseUrl}/e-learning`;
                } else {
                    alert(data.message || 'Terjadi kesalahan');
                    if (btn) {
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    }
                }
            })
            .catch(err => {
                alert('Terjadi kesalahan: ' + err.message);
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            });
        });
    },

    // =============================
    // Quiz Renderer
    // =============================
    setupQuizRenderer() {
        const quizContainer = document.getElementById('quiz-container');
        if (!quizContainer) return;

        const quizData = quizContainer.dataset.quiz;
        const showAnswers = quizContainer.dataset.showAnswers === 'true';

        if (!quizData || quizData.trim() === '') {
            quizContainer.innerHTML = `
                <div class="alert alert-danger">
                    <strong>⚠️ Soal kuis tidak ditemukan</strong>
                    <p class="mb-0 mt-2">Guru belum membuat soal kuis untuk materi ini. Hubungi guru Anda untuk membuat soal kuis terlebih dahulu.</p>
                </div>
            `;
            return;
        }

        try {
            let parsed = JSON.parse(quizData);
            
            // Normalize format: support both direct array and wrapped { "questions": [...] }
            let questions = Array.isArray(parsed) ? parsed : (parsed.questions || []);

            if (!Array.isArray(questions) || questions.length === 0) {
                quizContainer.innerHTML = '<div class="alert alert-warning">Soal kuis belum tersedia</div>';
                return;
            }

            // Normalize field names: support both old and new format
            questions = questions.map(q => ({
                // Map old field names to new ones
                pertanyaan: q.pertanyaan || q.text || '',
                tipe: this.mapQuizType(q.tipe || q.type || 'pilihan_ganda'),
                pilihan: q.pilihan || q.options || [],
                jawaban_benar: q.jawaban_benar !== undefined ? q.jawaban_benar : (q.correct ?? -1),
                points: q.points || 10,
                explanation: q.explanation || null
            }));

            // Render quiz questions
            let html = '';
            questions.forEach((q, index) => {
                const qNum = index + 1;
                html += `
                    <div class="card mb-3 quiz-question">
                        <div class="card-body">
                            <h6 class="card-title">Soal ${qNum}: ${this.escapeHtml(q.pertanyaan || '')}</h6>
                            <p class="text-muted small">Tipe: ${this.escapeHtml(q.tipe || 'pilihan_ganda')}</p>

                            <div class="quiz-options mt-3" data-question-index="${index}" data-jawaban-benar="${q.jawaban_benar ?? -1}">`;

                if (q.tipe === 'pilihan_ganda' && Array.isArray(q.pilihan)) {
                    q.pilihan.forEach((pilihan, pIdx) => {
                        const optionId = `q${index}_o${pIdx}`;
                        const isCorrect = showAnswers && q.jawaban_benar === pIdx;
                        const correctBadge = isCorrect ? '<span class="badge bg-success ms-2"><i class="fas fa-check"></i> BENAR</span>' : '';
                        const disabledAttr = showAnswers ? 'disabled' : '';

                        html += `
                            <div class="form-check mb-2">
                                <input class="form-check-input quiz-option"
                                       type="radio"
                                       name="quiz_q${index}"
                                       id="${optionId}"
                                       value="${pIdx}"
                                       data-question-index="${index}"
                                       ${disabledAttr}>
                                <label class="form-check-label" for="${optionId}">
                                    ${this.escapeHtml(pilihan)}
                                    ${correctBadge}
                                </label>
                            </div>
                        `;
                    });
                } else if (q.tipe === 'benar_salah') {
                    // True/False type - show "Benar" and "Salah" buttons
                    const trueId = `q${index}_benar`;
                    const falseId = `q${index}_salah`;
                    const trueCorrect = showAnswers && q.jawaban_benar === 1;
                    const falseCorrect = showAnswers && q.jawaban_benar === 0;
                    const disabledAttr = showAnswers ? 'disabled' : '';

                    html += `
                        <div class="form-check mb-2">
                            <input class="form-check-input quiz-option" type="radio" 
                                   name="quiz_q${index}" id="${trueId}" 
                                   value="1" data-question-index="${index}" ${disabledAttr}>
                            <label class="form-check-label" for="${trueId}">
                                ✓ Benar
                                ${trueCorrect ? '<span class="badge bg-success ms-2"><i class="fas fa-check"></i> BENAR</span>' : ''}
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input quiz-option" type="radio" 
                                   name="quiz_q${index}" id="${falseId}" 
                                   value="0" data-question-index="${index}" ${disabledAttr}>
                            <label class="form-check-label" for="${falseId}">
                                ✗ Salah
                                ${falseCorrect ? '<span class="badge bg-success ms-2"><i class="fas fa-check"></i> BENAR</span>' : ''}
                            </label>
                        </div>
                    `;
                } else if (q.tipe === 'essay' || q.tipe === 'jawaban_singkat') {
                    // Essay/Short Answer type - show textarea
                    const inputType = q.tipe === 'essay' ? 'long' : 'short';
                    const rows = inputType === 'long' ? '6' : '3';
                    const placeholder = inputType === 'long' 
                        ? 'Tulis jawaban Anda di sini (essay)...'
                        : 'Tulis jawaban singkat Anda...';
                    const disabledAttr = showAnswers ? 'disabled' : '';

                    html += `
                        <textarea class="form-control quiz-essay-answer" 
                                  name="quiz_q${index}" 
                                  data-question-index="${index}"
                                  rows="${rows}"
                                  placeholder="${placeholder}"
                                  ${disabledAttr}></textarea>
                        <small class="text-muted d-block mt-2">
                            💡 Tipe: ${q.tipe === 'essay' ? 'Essay (Jawaban Panjang)' : 'Jawaban Singkat'}
                            ${showAnswers && q.explanation ? `<br>Penjelasan: ${this.escapeHtml(q.explanation)}` : ''}
                        </small>
                    `;
                } else {
                    html += '<div class="alert alert-warning small">Format soal tidak didukung: <strong>' + this.escapeHtml(q.tipe) + '</strong></div>';
                }

                html += `
                            </div>
                        </div>
                    </div>
                `;
            });

            quizContainer.innerHTML = html;

            // Store quiz data for form submission
            quizContainer.dataset.quizQuestions = quizData;

        } catch (err) {
            console.error('Error parsing quiz data:', err);
            quizContainer.innerHTML = `
                <div class="alert alert-danger">
                    <strong>⚠️ Error Parsing Soal Kuis</strong>
                    <p class="mb-0 mt-2">Terjadi kesalahan saat memproses data soal: ${this.escapeHtml(err.message)}</p>
                    <small class="text-muted mt-2 d-block">Error Details: ${this.escapeHtml(err.toString())}</small>
                </div>
            `;
        }
    }
};

// Initialize on document ready
document.addEventListener('DOMContentLoaded', () => {
    ELearningModule.init();
});
