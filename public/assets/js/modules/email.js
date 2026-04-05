/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Email Module — Frontend JavaScript untuk Email System
 * ═══════════════════════════════════════════════════════════════════════════
 */

const EmailModule = {
    /**
     * Initialize email module
     */
    init() {
        this.cacheElements();
        this.bindEvents();
        this.updateUnreadCount();
    },

    /**
     * Cache DOM elements
     */
    cacheElements() {
        this.$btnCompose = document.getElementById('btnComposeEmail');
        this.$composeForm = document.getElementById('composeForm');
        this.$composeModal = document.getElementById('composeModal');
        this.$starButtons = document.querySelectorAll('.btn-star');
        this.$deleteButtons = document.querySelectorAll('.btn-delete');
        this.$emailRows = document.querySelectorAll('.email-row');
        this.$recipientField = document.getElementById('recipientField');
        this.$recipientUserId = document.getElementById('recipientUserId');
        this.$replyForm = document.getElementById('replyForm');
    },

    /**
     * Bind event listeners
     */
    bindEvents() {
        // Compose button
        this.$btnCompose?.addEventListener('click', () => this.showComposeModal());

        // Compose form submit
        this.$composeForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.sendEmail();
        });

        // Star buttons
        this.$starButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const emailId = btn.dataset.emailId;
                this.toggleStar(emailId);
            });
        });

        // Delete buttons
        this.$deleteButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const emailId = btn.dataset.emailId;
                this.deleteEmail(emailId);
            });
        });

        // Reply form submit
        this.$replyForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            this.sendEmail();
        });

        // Recipient field autocomplete
        this.$recipientField?.addEventListener('input', (e) => {
            this.searchRecipients(e.target.value);
        });
    },

    /**
     * Show compose modal
     */
    showComposeModal() {
        // Clear form
        if (this.$composeForm) {
            this.$composeForm.reset();
            this.$recipientUserId.value = '';
        }

        // Show modal
        if (this.$composeModal) {
            const modal = bootstrap.Modal.getOrCreateInstance(this.$composeModal);
            modal.show();
        }
    },

    /**
     * Send email via API
     */
    async sendEmail() {
        const form = this.$composeForm || this.$replyForm;
        if (!form) return;

        const toUserId = form.querySelector('[name="to_user_id"]').value;
        const subject = form.querySelector('[name="subject"]').value;
        const body = form.querySelector('[name="body"]').value;

        if (!toUserId || !subject || !body) {
            UI.toast('Semua field harus diisi', 'warning');
            return;
        }

        try {
            const response = await Api.post('/api/email/send', {
                to_user_id: toUserId,
                subject: subject,
                body: body,
                _csrf: document.querySelector('input[name="_csrf"]')?.value
            });

            if (response.success) {
                UI.toast('Email berhasil dikirim', 'success');
                
                // Close modal
                if (this.$composeModal) {
                    const modal = bootstrap.Modal.getInstance(this.$composeModal);
                    modal?.hide();
                }

                // Redirect to sent
                setTimeout(() => {
                    window.location.href = App.BASE_URL + '/email/sent';
                }, 1500);
            }
        } catch (error) {
            UI.toast('Gagal mengirim email: ' + error.message, 'danger');
        }
    },

    /**
     * Toggle star on email
     */
    async toggleStar(emailId) {
        try {
            const response = await Api.post(`/api/email/${emailId}/star`, {
                _csrf: document.querySelector('input[name="_csrf"]')?.value
            });

            if (response.success) {
                const btn = document.querySelector(`[data-email-id="${emailId}"]`);
                const icon = btn.querySelector('i');
                
                // Toggle class
                if (icon.classList.contains('fas')) {
                    icon.classList.remove('fas', 'text-warning');
                    icon.classList.add('far');
                } else {
                    icon.classList.remove('far');
                    icon.classList.add('fas', 'text-warning');
                }
                
                UI.toast('Status star diperbarui', 'success');
            }
        } catch (error) {
            UI.toast('Gagal memperbarui star: ' + error.message, 'danger');
        }
    },

    /**
     * Delete email (soft delete)
     */
    async deleteEmail(emailId) {
        if (!confirm('Hapus email ini? Email dapat dikembalikan dari gudang.')) {
            return;
        }

        try {
            const response = await Api.post(`/api/email/${emailId}/delete`, {
                _csrf: document.querySelector('input[name="_csrf"]')?.value
            });

            if (response.success) {
                UI.toast('Email berhasil dihapus', 'success');

                // Remove from UI
                const row = document.querySelector(`[data-email-id="${emailId}"]`);
                if (row) {
                    row.style.opacity = '0.5';
                    setTimeout(() => {
                        row.remove();
                    }, 300);
                }

                // Redirect after delay
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        } catch (error) {
            UI.toast('Gagal menghapus email: ' + error.message, 'danger');
        }
    },

    /**
     * Search recipients
     */
    async searchRecipients(searchTerm) {
        if (!searchTerm || searchTerm.length < 2) {
            this.$recipientField.parentElement.querySelector('#recipientList').innerHTML = '';
            return;
        }

        try {
            const response = await Api.get(`/api/users/search?q=${encodeURIComponent(searchTerm)}`);

            if (response.success && response.data.length > 0) {
                let html = '<div class="list-group mt-2" style="max-height: 200px; overflow-y: auto;">';
                
                response.data.forEach(user => {
                    html += `
                        <button type="button" class="list-group-item list-group-item-action recipient-option" 
                                data-user-id="${user.id}" data-user-name="${user.nama_lengkap}">
                            <strong>${user.nama_lengkap}</strong>
                            <small class="text-muted d-block">${user.email}</small>
                        </button>
                    `;
                });
                
                html += '</div>';
                this.$recipientField.parentElement.querySelector('#recipientList').innerHTML = html;

                // Bind click events to options
                document.querySelectorAll('.recipient-option').forEach(option => {
                    option.addEventListener('click', (e) => {
                        e.preventDefault();
                        const userId = option.dataset.userId;
                        const userName = option.dataset.userName;
                        this.$recipientField.value = userName;
                        this.$recipientUserId.value = userId;
                        this.$recipientField.parentElement.querySelector('#recipientList').innerHTML = '';
                    });
                });
            } else {
                this.$recipientField.parentElement.querySelector('#recipientList').innerHTML = 
                    '<small class="text-danger">Tidak ada pengguna ditemukan</small>';
            }
        } catch (error) {
            console.error('Error searching recipients:', error);
        }
    },

    /**
     * Update unread count
     */
    async updateUnreadCount() {
        try {
            const response = await Api.get('/api/email/unread-count');
            
            if (response.success) {
                const count = response.data.unread_count;
                const badge = document.querySelector('.email-unread-badge');
                
                if (badge) {
                    if (count > 0) {
                        badge.textContent = count;
                        badge.style.display = 'inline-block';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            }
        } catch (error) {
            console.error('Error updating unread count:', error);
        }
    },

    /**
     * Mark email as read
     */
    async markAsRead(emailId) {
        try {
            await Api.post(`/api/email/${emailId}/read`, {
                _csrf: document.querySelector('input[name="_csrf"]')?.value
            });
        } catch (error) {
            console.error('Error marking email as read:', error);
        }
    },

    /**
     * Archive email
     */
    async archiveEmail(emailId) {
        try {
            const response = await Api.post(`/api/email/${emailId}/archive`, {
                _csrf: document.querySelector('input[name="_csrf"]')?.value
            });

            if (response.success) {
                UI.toast('Email berhasil diarsipkan', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        } catch (error) {
            UI.toast('Gagal mengarsipkan email: ' + error.message, 'danger');
        }
    }
};

// Initialize on DOM ready
document.readyState === 'loading' ? 
    document.addEventListener('DOMContentLoaded', () => EmailModule.init()) : 
    EmailModule.init();
