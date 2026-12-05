/**
 * ═══════════════════════════════════════════════════════════════════════════
 * notifications.js — Floating Persistent Notification System
 * ═══════════════════════════════════════════════════════════════════════════
 * Polls for unread notifications and displays persistent toasts
 * AUTO-START: Polling begins immediately on page load (if authenticated)
 * ═══════════════════════════════════════════════════════════════════════════
 */

const NotificationSystem = {
    // Configuration
    pollIntervalMs: 5000,  // Poll every 5 seconds
    maxToasts: 5,          // Max 5 notifications on screen
    
    // State
    isPolling: false,
    lastNotificationIds: [],  // Track which we've already shown
    toastContainer: null,
    
    /**
     * Initialize notification system
     * Called automatically on DOMContentLoaded if user is authenticated
     */
    init() {
        // Only run if authenticated (check from App.USER)
        if (!window.App?.isAuthenticated?.()) {
            console.log('[Notifications] Not authenticated, skipping');
            return;
        }
        
        console.log('[Notifications] Initializing');
        this.createToastContainer();
        this.startPolling();
    },
    
    /**
     * Create container for toasts (if not exists)
     */
    createToastContainer() {
        if (document.getElementById('notification-toast-container')) {
            this.toastContainer = document.getElementById('notification-toast-container');
            return;
        }
        
        const container = document.createElement('div');
        container.id = 'notification-toast-container';
        container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
            pointer-events: auto;
        `;
        document.body.appendChild(container);
        this.toastContainer = container;
    },
    
    /**
     * Start polling for notifications
     */
    startPolling() {
        if (this.isPolling) return;
        
        this.isPolling = true;
        this.poll();  // Run immediately
        this.pollInterval = setInterval(() => this.poll(), this.pollIntervalMs);
    },
    
    /**
     * Stop polling
     */
    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
        this.isPolling = false;
    },
    
    /**
     * Fetch unread notifications  
     */
    async poll() {
        try {
            const response = await fetch(`${window.App.BASE_URL}/api/notifications/unread`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'include'
            });
            
            // ⚠️ Handle 401 Unauthorized (session expired)
            if (response.status === 401) {
                console.warn('[Notifications] Session expired (401)');
                this.stopPolling();
                this.showSessionExpiredModal();
                return;
            }
            
            if (!response.ok) {
                console.warn('[Notifications] Poll failed:', response.status);
                return;
            }
            
            const data = await response.json();
            if (!data.success || !data.data) return;
            
            // Show new notifications (ones we haven't shown yet)
            data.data.forEach(notif => {
                if (!this.lastNotificationIds.includes(notif.id)) {
                    this.lastNotificationIds.push(notif.id);
                    this.showToast(notif);
                }
            });
            
        } catch (error) {
            console.error('[Notifications] Poll error:', error);
        }
    },
    
    /**
     * Display a toast notification (persistent, no auto-dismiss)
     */
    showToast(notification) {
        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        toast.style.cssText = `
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            padding: 1rem;
            margin-bottom: 0.75rem;
            pointer-events: auto;
            animation: slideInRight 0.3s ease-out;
            position: relative;
            transition: all 0.3s ease-out;
        `;
        
        // Get icon & color based on type
        let icon = '🔔';
        let bgColor = '#e7f3ff';
        if (notification.type === 'new_forum') {
            icon = '📢';
            bgColor = '#e7f3ff';
        } else if (notification.type === 'edit_forum') {
            icon = '✏️';
            bgColor = '#e2e3e5';
        } else if (notification.type === 'new_comment') {
            icon = '💬';
            bgColor = '#fff3cd';
        } else if (notification.type === 'reply_comment') {
            icon = '↩️';
            bgColor = '#d1ecf1';
        } else if (notification.type === 'edit_comment') {
            icon = '📝';
            bgColor = '#f8d7da';
        }
        
        toast.innerHTML = `
            <div style="display: flex; gap: 0.75rem; align-items: flex-start;">
                <span style="font-size: 1.25rem;">${icon}</span>
                <div style="flex: 1;">
                    <strong style="display: block; margin-bottom: 0.25rem;">${notification.title}</strong>
                    <small style="color: #6c757d; display: block; margin-bottom: 0.5rem;">${notification.message}</small>
                    <small style="color: #999; display: block;">
                        ${new Date(notification.created_at).toLocaleTimeString('id-ID')}
                    </small>
                </div>
                <button class="notif-close-btn" style="
                    background: none;
                    border: none;
                    cursor: pointer;
                    padding: 0;
                    color: #999;
                    font-size: 1.25rem;
                    line-height: 1;
                " title="Tutup">&times;</button>
            </div>
        `;
        
        // Close button
        toast.querySelector('.notif-close-btn').addEventListener('click', () => {
            toast.style.animation = 'slideOutRight 0.2s ease-in forwards';
            setTimeout(() => toast.remove(), 200);
            this.markAsRead(notification.id);
        });
        
        // Click to navigate & mark as read
        toast.addEventListener('click', (e) => {
            if (e.target.closest('.notif-close-btn')) return;
            
            // Navigate to forum if forum_id exists
            if (notification.forum_id) {
                let targetUrl = `${window.App.BASE_URL}/forum/${notification.forum_id}`;
                
                // If comment_id exists, add anchor to scroll to that comment
                if (notification.comment_id) {
                    targetUrl += `#comment-${notification.comment_id}`;
                }
                
                // Mark as read immediately
                this.markAsRead(notification.id);
                
                // Start slide-out animation
                toast.style.animation = 'slideOutRight 1s ease-in-out forwards';
                
                // Navigate after 1 second (letting animation complete)
                setTimeout(() => {
                    window.location.href = targetUrl;
                }, 1000);
            }
        });
        
        // Add to container
        this.toastContainer.insertBefore(toast, this.toastContainer.firstChild);
        
        // Limit max toasts
        while (this.toastContainer.children.length > this.maxToasts) {
            this.toastContainer.lastChild.remove();
        }
        
        // Add animation style if not exists
        if (!document.getElementById('notification-animations')) {
            const style = document.createElement('style');
            style.id = 'notification-animations';
            style.innerHTML = `
                @keyframes slideInRight {
                    from {
                        transform: translateX(400px);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
                @keyframes slideOutRight {
                    from {
                        transform: translateX(0);
                        opacity: 1;
                    }
                    to {
                        transform: translateX(400px);
                        opacity: 0;
                    }
                }
            `;
            document.head.appendChild(style);
        }
    },
    
    /**
     * Mark notification as read (API call)
     */
    async markAsRead(notificationId) {
        try {
            await fetch(`${window.App.BASE_URL}/api/notifications/${notificationId}/read`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `csrf_token=${encodeURIComponent(window.App.CSRF_TOKEN)}`,
                credentials: 'include'
            });
        } catch (error) {
            console.error('[Notifications] Mark as read failed:', error);
        }
    },

    /**
     * Show modal session expired di tengah layar
     * Tampil ketika API return 401 (session habis)
     */
    showSessionExpiredModal() {
        // Cek apakah modal sudah ada
        let modal = document.getElementById('session-expired-modal');
        if (modal) return; // Jangan show dua kali

        // Simpan URL halaman saat ini agar user kembali ke halaman yang sama
        // setelah login ulang (dikirim via hidden input redirect_to di form login).
        try {
            const currentUrl = window.location.pathname + window.location.search;
            if (currentUrl && currentUrl !== '/' && !currentUrl.startsWith('/login')) {
                sessionStorage.setItem('redirect_after_login', currentUrl);
            }
        } catch (e) { /* sessionStorage tidak tersedia */ }
        
        // Create modal HTML
        modal = document.createElement('div');
        modal.id = 'session-expired-modal';
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            animation: fadeIn 0.3s ease-out;
        `;
        
        modal.innerHTML = `
            <div style="
                background: white;
                border-radius: 0.5rem;
                padding: 2rem;
                max-width: 500px;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
                text-align: center;
                animation: slideUp 0.3s ease-out;
            ">
                <div style="font-size: 3rem; margin-bottom: 1rem;">⏱️</div>
                <h2 style="margin-bottom: 1rem; color: #dc3545;">Sesi Anda Telah Habis</h2>
                <p style="color: #6c757d; margin-bottom: 1.5rem; line-height: 1.6;">
                    Koneksi Anda telah terputus karena sesi berakhir. 
                    Silakan login kembali untuk melanjutkan.
                </p>
                <button id="session-login-btn" style="
                    background: #0d6efd;
                    color: white;
                    border: none;
                    padding: 0.75rem 2rem;
                    border-radius: 0.375rem;
                    font-size: 1rem;
                    cursor: pointer;
                    transition: background 0.2s;
                " onmouseover="this.style.background='#0b5ed7'" 
                   onmouseout="this.style.background='#0d6efd'">
                    Login Ulang
                </button>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Add animations if not exists
        if (!document.getElementById('modal-animations')) {
            const style = document.createElement('style');
            style.id = 'modal-animations';
            style.innerHTML = `
                @keyframes fadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }
                @keyframes slideUp {
                    from {
                        opacity: 0;
                        transform: translateY(30px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }
            `;
            document.head.appendChild(style);
        }
        
        // Attach event listener untuk tombol login
        document.getElementById('session-login-btn').addEventListener('click', () => {
            // Redirect ke halaman yang sesuai (ppdb/logout untuk calon_siswa, /login untuk yang lain)
            const expiredPath = document.querySelector('meta[name="session-expired-url"]')?.content || '/login';
            window.location.href = `${window.App.BASE_URL}${expiredPath}`;
        });
    }
};

// Auto-initialize when DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => NotificationSystem.init());
} else {
    NotificationSystem.init();
}

// Export to window
window.NotificationSystem = NotificationSystem;
