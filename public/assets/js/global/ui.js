/**
 * ═══════════════════════════════════════════════════════════════════════════
 * UI.js — User Interface Helpers
 * ═══════════════════════════════════════════════════════════════════════════
 * Menyediakan helper untuk toast, modal, loading, dll
 * ═══════════════════════════════════════════════════════════════════════════
 */

const UI = {
    /**
     * Inject modal keyframes into document (once)
     * @private
     */
    _injectModalStyles() {
        if (document.getElementById('ui-modal-styles')) return;
        const style = document.createElement('style');
        style.id = 'ui-modal-styles';
        style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; }
                to   { opacity: 1; }
            }
            @keyframes scaleIn {
                from { transform: scale(0.9); opacity: 0; }
                to   { transform: scale(1);   opacity: 1; }
            }
        `;
        document.head.appendChild(style);
    },
    
    /**
     * Tampilkan toast notification.
     * Kompatibel dengan 2 pola pemanggilan:
     * - toast(type, message)
     * - toast(message, type)
     *
     * @param {string} firstArg
     * @param {string} secondArg
     * @param {number} duration - Durasi dalam ms (default: 3000)
     */
    toast(firstArg, secondArg, duration = 3000) {
        const allowedTypes = ['success', 'error', 'warning', 'info'];
        let type = 'info';
        let message = '';

        if (allowedTypes.includes(String(firstArg))) {
            type = String(firstArg);
            message = String(secondArg ?? '');
        } else if (allowedTypes.includes(String(secondArg))) {
            type = String(secondArg);
            message = String(firstArg ?? '');
        } else {
            message = String(firstArg ?? secondArg ?? '');
        }

        if (message.trim() === '') {
            message = type === 'error' ? 'Terjadi kesalahan' : 'Informasi';
        }

        // Buat container jika belum ada
        let container = document.getElementById('toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toast-container';
            container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;';
            document.body.appendChild(container);
        }
        
        // Buat toast element
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.style.cssText = `
            background: ${this._getToastColor(type)};
            color: white;
            padding: 16px 24px;
            border-radius: 8px;
            margin-bottom: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            min-width: 300px;
            max-width: 400px;
            animation: slideInRight 0.3s ease-out;
            display: flex;
            align-items: center;
            gap: 10px;
        `;
        
        // Icon
        const icon = this._getToastIcon(type);
        toast.innerHTML = `<span style="font-size:20px">${icon}</span><span>${message}</span>`;
        
        container.appendChild(toast);
        
        // Auto remove
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease-in';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    },
    
    /**
     * Get toast background color
     * @private
     */
    _getToastColor(type) {
        const colors = {
            success: '#28a745',
            error: '#dc3545',
            warning: '#ffc107',
            info: '#17a2b8'
        };
        return colors[type] || colors.info;
    },
    
    /**
     * Get toast icon
     * @private
     */
    _getToastIcon(type) {
        const icons = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ'
        };
        return icons[type] || icons.info;
    },
    
    /**
     * Tampilkan modal konfirmasi
     * 
     * @param {object} options - Modal options
     * @returns {Promise<boolean>} Resolve true jika confirm, false jika cancel
     */
    modal({ title = 'Konfirmasi', message, onConfirm, onCancel, confirmText = 'Ya', cancelText = 'Batal' }) {
        // Inject modal styles (only once)
        this._injectModalStyles();
        console.log('📋 [UI.modal] START - Creating modal overlay');
        
        return new Promise((resolve) => {
            // Buat overlay
            const overlay = document.createElement('div');
            overlay.className = 'modal-overlay';
            overlay.style.cssText = `
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,0.5);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10000;
                animation: fadeIn 0.2s ease-out;
            `;
            console.log('📋 [UI.modal] Overlay created, adding to DOM');
            
            // Buat modal box
            const modal = document.createElement('div');
            modal.className = 'modal-box';
            modal.style.cssText = `
                background: white;
                border-radius: 12px;
                padding: 24px;
                max-width: 500px;
                width: 90%;
                box-shadow: 0 8px 32px rgba(0,0,0,0.3);
                animation: scaleIn 0.2s ease-out;
            `;
            
            modal.innerHTML = `
                <div class="modal-header" style="margin-bottom:16px">
                    <h3 style="margin:0;font-size:20px;color:#333">${title}</h3>
                </div>
                <div class="modal-body" style="margin-bottom:24px;color:#666;line-height:1.6">
                    ${message}
                </div>
                <div class="modal-footer" style="display:flex;gap:12px;justify-content:flex-end">
                    <button class="btn-cancel" style="padding:10px 20px;border:1px solid #ddd;background:white;border-radius:6px;cursor:pointer">${cancelText}</button>
                    <button class="btn-confirm" style="padding:10px 20px;border:none;background:#007bff;color:white;border-radius:6px;cursor:pointer">${confirmText}</button>
                </div>
            `;
            
            overlay.appendChild(modal);
            document.body.appendChild(overlay);
            
            // Add 'active' class to trigger CSS animations
            overlay.classList.add('active');
            
            console.log('📋 [UI.modal] Modal added to DOM, attaching event listeners');
            
            // Handle confirm
            const confirmBtn = modal.querySelector('.btn-confirm');
            confirmBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                console.log('🟢 [UI.modal] Confirm button clicked, removing overlay');
                overlay.remove();
                if (onConfirm) onConfirm();
                resolve(true);
            });
            
            // Handle cancel
            const cancelHandler = () => {
                console.log('🟡 [UI.modal] Cancel handler called, removing overlay');
                overlay.remove();
                if (onCancel) onCancel();
                resolve(false);
            };
            
            const cancelBtn = modal.querySelector('.btn-cancel');
            cancelBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                console.log('🟡 [UI.modal] Cancel button clicked');
                cancelHandler();
            });
            
            // Prevent modal click from triggering overlay close
            modal.addEventListener('click', (e) => {
                e.stopPropagation();
            });
            
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) {
                    console.log('🟡 [UI.modal] Overlay backdrop clicked');
                    cancelHandler();
                }
            });
            
            console.log('📋 [UI.modal] All listeners attached, modal should be visible');
        });
    },

    /**
     * Backward-compatible confirm helper.
     * Supports:
     * - UI.confirm('message', { ...options })
     * - UI.confirm({ title, message, ...options })
     *
     * @param {string|object} messageOrOptions
     * @param {object} [options]
     * @returns {Promise<boolean>}
     */
    confirm(messageOrOptions, options = {}) {
        if (typeof messageOrOptions === 'object' && messageOrOptions !== null) {
            return this.modal(messageOrOptions);
        }

        return this.modal({
            message: String(messageOrOptions ?? ''),
            ...options,
        });
    },
    
    /**
     * Toggle loading overlay
     * 
     * @param {boolean} show - True untuk tampilkan, false untuk sembunyikan
     */
    loading(show) {
        let overlay = document.getElementById('loading-overlay');
        
        if (show) {
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.id = 'loading-overlay';
                overlay.style.cssText = `
                    position: fixed;
                    inset: 0;
                    background: rgba(255,255,255,0.9);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 9998;
                `;
                overlay.innerHTML = `
                    <div class="spinner" style="
                        width: 50px;
                        height: 50px;
                        border: 4px solid #f3f3f3;
                        border-top: 4px solid #007bff;
                        border-radius: 50%;
                        animation: spin 1s linear infinite;
                    "></div>
                `;
                document.body.appendChild(overlay);
                
                // Add keyframe animation
                if (!document.getElementById('spinner-style')) {
                    const style = document.createElement('style');
                    style.id = 'spinner-style';
                    style.textContent = '@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }';
                    document.head.appendChild(style);
                }
            }
            overlay.style.display = 'flex';
        } else {
            if (overlay) {
                overlay.style.display = 'none';
            }
        }
    },

    /**
     * Tampilkan loading overlay (compat alias)
     * @param {string} message - tidak dipakai, disediakan untuk kompatibilitas API
     */
    showLoading(message = 'Loading...') {
        void message;
        this.loading(true);
    },

    /**
     * Sembunyikan loading overlay (compat alias)
     */
    hideLoading() {
        this.loading(false);
    },

    /**
     * Shortcut toast sukses
     * @param {string} message
     * @param {number} duration
     */
    showSuccess(message, duration = 3000) {
        this.toast('success', message, duration);
    },

    /**
     * Shortcut toast error
     * @param {string} message
     * @param {number} duration
     */
    showError(message, duration = 3000) {
        this.toast('error', message, duration);
    },

    /**
     * Shortcut toast warning
     * @param {string} message
     * @param {number} duration
     */
    showWarning(message, duration = 3000) {
        this.toast('warning', message, duration);
    },

    /**
     * Shortcut toast info
     * @param {string} message
     * @param {number} duration
     */
    showInfo(message, duration = 3000) {
        this.toast('info', message, duration);
    },
    
    /**
     * Render HTML ke element
     * 
     * @param {string} selector - CSS selector
     * @param {string} html - HTML content
     */
    render(selector, html) {
        const element = document.querySelector(selector);
        if (element) {
            element.innerHTML = html;
        }
    },
    
    /**
     * Kosongkan element
     * 
     * @param {string} selector - CSS selector
     */
    empty(selector) {
        this.render(selector, '');
    },
    
    /**
     * Tampilkan element (remove class 'hidden')
     * 
     * @param {string} selector - CSS selector
     */
    show(selector) {
        const element = document.querySelector(selector);
        if (element) {
            element.classList.remove('hidden');
        }
    },
    
    /**
     * Sembunyikan element (add class 'hidden')
     * 
     * @param {string} selector - CSS selector
     */
    hide(selector) {
        const element = document.querySelector(selector);
        if (element) {
            element.classList.add('hidden');
        }
    },
    
    /**
     * Sembunyikan semua toast notifications
     */
    hideToast() {
        const container = document.getElementById('toast-container');
        if (container) {
            const toasts = container.querySelectorAll('.toast');
            toasts.forEach(toast => {
                toast.style.animation = 'slideOutRight 0.3s ease-in';
                setTimeout(() => toast.remove(), 300);
            });
        }
    }
};

// Add CSS animations
if (!document.getElementById('ui-animations')) {
    const style = document.createElement('style');
    style.id = 'ui-animations';
    style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes scaleIn {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
}

// Export ke window
window.UI = UI;
