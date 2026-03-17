/**
 * ═══════════════════════════════════════════════════════════════════════════
 * App.js — Global Application Object
 * ═══════════════════════════════════════════════════════════════════════════
 * Menyimpan konstanta global dan initialize aplikasi
 * Di-load pertama kali sebelum JS lain
 * ═══════════════════════════════════════════════════════════════════════════
 */

const App = {
    // Base URL aplikasi (baca dari meta tag)
    BASE_URL: '',
    
    // CSRF Token untuk form submission
    CSRF_TOKEN: '',
    
    // User yang sedang login (null jika belum login)
    USER: null,
    
    // Status impersonasi
    IS_IMPERSONATING: false,

    /**
     * Initialize aplikasi
     */
    init() {
        // Baca meta tags
        this.BASE_URL = document.querySelector('meta[name="base-url"]')?.content;
        
        // Fallback: gunakan window.location.origin jika meta tag kosong
        // Ini penting untuk LAN IP access (192.168.0.x) yang berbeda dari APP_URL di .env
        if (!this.BASE_URL) {
            this.BASE_URL = window.location.origin;
        }
        
        this.CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';
        
        const userMeta = document.querySelector('meta[name="user"]')?.content;
        try {
            this.USER = userMeta ? JSON.parse(userMeta) : null;
        } catch (e) {
            this.USER = null;
        }

        // Cek status impersonasi dari keberadaan banner
        this.IS_IMPERSONATING = document.querySelector('.impersonation-banner') !== null;
        
        // Register Service Worker untuk PWA
        this.registerServiceWorker();
        
        // Initialize sidebar toggle (jika ada)
        this.initSidebarToggle();
        
        console.log('App initialized', {
            baseUrl: this.BASE_URL,
            user: this.USER?.nama || 'Guest'
        });
    },
    
    /**
     * Register Service Worker untuk PWA
     * Handle SSL certificate errors gracefully untuk self-signed certs
     */
    registerServiceWorker() {
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                // Delay registration untuk menghindari SSL verification timing issues
                setTimeout(() => {
                    navigator.serviceWorker.register('/service-worker.js', { scope: '/' })
                        .then(registration => {
                            console.log('✓ Service Worker registered:', registration.scope);
                        })
                        .catch(error => {
                            // SSL certificate errors lebih sering terjadi di development
                            // Log tapi jangan block aplikasi
                            if (error.message.includes('SSL') || error.message.includes('certificate')) {
                                console.warn('⚠️ Service Worker SSL Error (development):', error.message);
                                console.info('💡 Gunakan mkcert untuk self-signed certificates yang dipercaya.');
                            } else {
                                console.error('❌ Service Worker registration failed:', error);
                            }
                        });
                }, 500);
            });
        }
    },
    
    /**
     * Initialize sidebar toggle untuk mobile (< 992px)
     */
    initSidebarToggle() {
        const toggleBtn = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const content = document.getElementById('content');
        
        if (!toggleBtn || !sidebar) return;
        
        // Toggle sidebar saat tombol diklik
        toggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('active');
            
            // Add/remove dim effect di content
            if (window.innerWidth < 992) {
                content?.classList.toggle('sidebar-open');
            }
        });
        
        // Close sidebar saat klik link di sidebar (mobile)
        sidebar.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    sidebar.classList.remove('active');
                    content?.classList.remove('sidebar-open');
                }
            });
        });
        
        // Close sidebar saat klik di luar (backdrop click)
        document.addEventListener('click', (e) => {
            if (window.innerWidth < 992) {
                // Cek jika klik di luar sidebar dan toggle button
                const isClickInSidebar = sidebar.contains(e.target);
                const isClickToggle = toggleBtn.contains(e.target);
                
                if (!isClickInSidebar && !isClickToggle && sidebar.classList.contains('active')) {
                    sidebar.classList.remove('active');
                    content?.classList.remove('sidebar-open');
                }
            }
        });
        
        // Handle screen resize (saat switch dari mobile ke desktop)
        window.addEventListener('resize', () => {
            if (window.innerWidth >= 992) {
                // Desktop: tunjukkan sidebar, remove active class
                sidebar.classList.remove('active');
                content?.classList.remove('sidebar-open');
            }
        });
        
        // Close on ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && window.innerWidth < 992 && sidebar.classList.contains('active')) {
                sidebar.classList.remove('active');
                content?.classList.remove('sidebar-open');
            }
        });
    },
    
    /**
     * Check apakah user sudah login
     */
    isAuthenticated() {
        return this.USER !== null;
    },
    
    /**
     * Check apakah user punya role tertentu
     */
    hasRole(role) {
        return this.USER?.role === role;
    }
};

// Initialize saat DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => App.init());
} else {
    App.init();
}

// Export ke window agar bisa diakses global
window.App = App;
