/**
 * ═════════════════════════════════════════════════════════════════════════════
 * Forum Diskusi JavaScript Module
 * Path: public/assets/js/modules/forum.js
 * Handles client-side interactions for discussion forums
 * ═════════════════════════════════════════════════════════════════════════════
 */

const ForumModule = {
    // Configuration
    config: {
        baseUrl: App.BASE_URL || '/',
        csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
    },

    // Initialize module
    init() {
        this.attachEventListeners();
        this.setupTooltips();
        console.log('[ForumModule] Initialized');
    },

    /**
     * Attach event listeners for forum interactions
     */
    attachEventListeners() {
        // Comment submission (if on detail page)
        document.getElementById('add-comment-form')?.addEventListener('submit', 
            (e) => this.submitComment(e));

        // Delete button handlers
        document.querySelectorAll('[data-action="delete-forum"]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.deleteForum(btn.dataset.forumId);
            });
        });

        document.querySelectorAll('[data-action="delete-comment"]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.deleteComment(btn.dataset.commentId);
            });
        });

        // Edit button handlers
        document.querySelectorAll('[data-action="edit-forum"]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.editForum(btn.dataset.forumId);
            });
        });

        document.querySelectorAll('[data-action="edit-comment"]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                this.editComment(btn.dataset.commentId);
            });
        });
    },

    /**
     * Submit a new comment
     */
    submitComment(e) {
        e.preventDefault();

        const form = e.target;
        const forumId = form.dataset.forumId;
        const konten = document.getElementById('comment-input')?.value.trim();

        // Validation
        if (!konten) {
            UI.toast('Komentar tidak boleh kosong', 'warning');
            return;
        }

        if (konten.length > 5000) {
            UI.toast('Komentar terlalu panjang (max 5000 karakter)', 'warning');
            return;
        }

        // Submit
        const formData = new FormData(form);
        UI.showLoading('Mengirim komentar...');

        Api.post(`/forum/${forumId}/komentar`, formData)
            .then(res => {
                UI.hideLoading();
                if (res.success) {
                    UI.toast('Komentar berhasil ditambahkan', 'success');
                    document.getElementById('comment-input').value = '';
                    
                    // Reload comments or add to list
                    this.reloadComments(forumId);
                } else {
                    UI.toast('Error: ' + (res.message || 'Terjadi kesalahan'), 'danger');
                }
            })
            .catch(err => {
                UI.hideLoading();
                UI.toast('Connection error: ' + err.message, 'danger');
                console.error('[ForumModule] Error submitting comment:', err);
            });
    },

    /**
     * Delete a forum topic
     */
    deleteForum(forumId) {
        if (!confirm('Yakin ingin menghapus forum ini?')) {
            return;
        }

        if (!confirm('Data yang dihapus akan masuk ke Gudang dan dapat dikembalikan oleh Admin.')) {
            return;
        }

        UI.showLoading('Menghapus forum...');

        const formData = new FormData();
        formData.append('csrf_token', this.config.csrfToken);

        Api.post(`/forum/${forumId}/delete`, formData)
            .then(res => {
                UI.hideLoading();
                if (res.success) {
                    UI.toast('Forum berhasil dihapus (masuk Gudang)', 'success');
                    setTimeout(() => {
                        window.location.href = App.BASE_URL + '/forum';
                    }, 1000);
                } else {
                    UI.toast('Error: ' + (res.message || 'Terjadi kesalahan'), 'danger');
                }
            })
            .catch(err => {
                UI.hideLoading();
                UI.toast('Connection error: ' + err.message, 'danger');
                console.error('[ForumModule] Error deleting forum:', err);
            });
    },

    /**
     * Delete a comment
     */
    deleteComment(commentId) {
        if (!confirm('Yakin ingin menghapus komentar ini?')) {
            return;
        }

        UI.showLoading('Menghapus komentar...');

        const formData = new FormData();
        formData.append('csrf_token', this.config.csrfToken);

        Api.post(`/forum/komentar/${commentId}/delete`, formData)
            .then(res => {
                UI.hideLoading();
                if (res.success) {
                    UI.toast('Komentar berhasil dihapus', 'success');
                    
                    // Remove from DOM
                    const commentEl = document.querySelector(`[data-comment-id="${commentId}"]`);
                    if (commentEl) {
                        commentEl.style.opacity = '0.5';
                        setTimeout(() => commentEl.remove(), 500);
                    }
                } else {
                    UI.toast('Error: ' + (res.message || 'Terjadi kesalahan'), 'danger');
                }
            })
            .catch(err => {
                UI.hideLoading();
                UI.toast('Connection error: ' + err.message, 'danger');
                console.error('[ForumModule] Error deleting comment:', err);
            });
    },

    /**
     * Edit forum (open modal/redirect to edit form)
     */
    editForum(forumId) {
        // For now, redirect to edit page
        // TODO: Implement inline editing modal
        window.location.href = `${App.BASE_URL}/forum/${forumId}/edit`;
    },

    /**
     * Edit comment (open modal)
     */
    editComment(commentId) {
        // TODO: Implement inline editing modal for comments
        alert('Edit komentar akan segera tersedia');
    },

    /**
     * Reload comments list via AJAX
     */
    reloadComments(forumId) {
        // Optional: Implement real-time comment refresh
        // For now, reload the page
        setTimeout(() => {
            window.location.reload();
        }, 1500);
    },

    /**
     * Setup Bootstrap tooltips
     */
    setupTooltips() {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
            new bootstrap.Tooltip(el);
        });
    },

    /**
     * Format date for display
     */
    formatDate(dateStr) {
        return Utils.formatDate(dateStr);
    },

    /**
     * Escape HTML to prevent XSS
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },

    /**
     * Get forum data by ID (for editing)
     */
    getForumData(forumId) {
        return Api.get(`/api/forum/${forumId}`)
            .then(res => res.data)
            .catch(err => {
                console.error('[ForumModule] Error getting forum data:', err);
                return null;
            });
    },

    /**
     * Get comments for a forum
     */
    getForumComments(forumId, limit = 100) {
        return Api.get(`/api/forum/${forumId}/comments?limit=${limit}`)
            .then(res => res.data || [])
            .catch(err => {
                console.error('[ForumModule] Error getting comments:', err);
                return [];
            });
    },

    /**
     * Search forums
     */
    searchForums(keyword) {
        return Api.get(`/forum/search?q=${encodeURIComponent(keyword)}`)
            .then(res => res.data || [])
            .catch(err => {
                console.error('[ForumModule] Error searching forums:', err);
                return [];
            });
    },

    /**
     * Toggle forum status (open/closed)
     */
    toggleForumStatus(forumId, newStatus) {
        const formData = new FormData();
        formData.append('csrf_token', this.config.csrfToken);
        formData.append('status', newStatus);

        return Api.post(`/forum/${forumId}/edit`, formData)
            .then(res => {
                if (res.success) {
                    UI.toast(`Forum ${newStatus === 'closed' ? 'ditutup' : 'dibuka'} berhasil`, 'success');
                    return true;
                } else {
                    UI.toast('Error: ' + (res.message || 'Terjadi kesalahan'), 'danger');
                    return false;
                }
            })
            .catch(err => {
                UI.toast('Connection error: ' + err.message, 'danger');
                console.error('[ForumModule] Error toggling forum status:', err);
                return false;
            });
    },

    /**
     * Pin/unpin forum
     */
    togglePinForum(forumId, isPinned) {
        const formData = new FormData();
        formData.append('csrf_token', this.config.csrfToken);
        formData.append('is_pinned', isPinned ? 0 : 1);

        return Api.post(`/forum/${forumId}/edit`, formData)
            .then(res => {
                if (res.success) {
                    UI.toast(`Forum ${!isPinned ? 'disematkan' : 'tidak disematkan'} berhasil`, 'success');
                    return true;
                } else {
                    UI.toast('Error: ' + (res.message || 'Terjadi kesalahan'), 'danger');
                    return false;
                }
            })
            .catch(err => {
                UI.toast('Connection error: ' + err.message, 'danger');
                console.error('[ForumModule] Error pinning forum:', err);
                return false;
            });
    }
};

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    ForumModule.init();
});

// Export for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ForumModule;
}
