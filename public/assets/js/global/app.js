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

/* ── Sidebar Search ─────────────────────────────────────────────────────── */
(function initSidebarSearch() {
    function setup() {
        const input = document.getElementById('sidebar-search-input');
        const resultsList = document.getElementById('sidebar-search-results');
        if (!input || !resultsList) return;

        // Kumpulkan semua menu item dari sidebar-nav
        // Setiap item: { text, href, icon, section }
        function collectMenuItems() {
            const items = [];
            const nav = document.querySelector('.sidebar-nav .nav-list');
            if (!nav) return items;

            let currentSection = '';
            nav.querySelectorAll('li').forEach(li => {
                if (li.classList.contains('nav-divider')) {
                    currentSection = li.textContent.trim();
                    return;
                }
                const a = li.querySelector('a');
                if (!a) return;
                const spanText = a.querySelector('span:last-child')?.textContent?.trim() || a.textContent.trim();
                const href = a.getAttribute('href');
                const iconEl = a.querySelector('i') || a.querySelector('.nav-icon');
                const iconHtml = iconEl ? iconEl.outerHTML : '<i class="fas fa-circle"></i>';
                if (spanText && href) {
                    items.push({ text: spanText, href, iconHtml, section: currentSection });
                }
            });
            return items;
        }

        const menuItems = collectMenuItems();

        function escapeHtml(str) {
            return str.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        }

        function highlight(text, query) {
            const escaped = escapeHtml(text);
            const escapedQuery = escapeHtml(query).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            return escaped.replace(new RegExp(escapedQuery, 'gi'), m => `<mark>${m}</mark>`);
        }

        let activeIndex = -1;

        function showResults(query) {
            const q = query.trim().toLowerCase();
            if (q.length < 3) {
                hideResults();
                return;
            }

            const matches = menuItems.filter(item => item.text.toLowerCase().includes(q));
            resultsList.innerHTML = '';
            activeIndex = -1;

            if (matches.length === 0) {
                resultsList.innerHTML = '<li class="no-results">Tidak ada hasil untuk "<strong>' + escapeHtml(query.trim()) + '</strong>"</li>';
            } else {
                matches.forEach(item => {
                    const li = document.createElement('li');
                    li.setAttribute('role', 'option');
                    li.innerHTML = `<a href="${escapeHtml(item.href)}">
                        ${item.iconHtml}
                        <span>${highlight(item.text, query.trim())}</span>
                        ${item.section ? `<span class="search-result-section">${escapeHtml(item.section)}</span>` : ''}
                    </a>`;
                    resultsList.appendChild(li);
                });
            }

            resultsList.style.display = 'block';
        }

        function hideResults() {
            resultsList.style.display = 'none';
            resultsList.innerHTML = '';
            activeIndex = -1;
        }

        function setActive(index) {
            const items = resultsList.querySelectorAll('li[role="option"]');
            items.forEach(li => li.classList.remove('active'));
            if (index >= 0 && index < items.length) {
                items[index].classList.add('active');
                items[index].scrollIntoView({ block: 'nearest' });
            }
        }

        input.addEventListener('input', () => showResults(input.value));

        input.addEventListener('keydown', e => {
            const items = resultsList.querySelectorAll('li[role="option"]');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = Math.min(activeIndex + 1, items.length - 1);
                setActive(activeIndex);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
                setActive(activeIndex);
            } else if (e.key === 'Enter') {
                if (activeIndex >= 0 && items[activeIndex]) {
                    const link = items[activeIndex].querySelector('a');
                    if (link) { link.click(); }
                }
            } else if (e.key === 'Escape') {
                hideResults();
                input.blur();
            }
        });

        // Hide saat klik di luar
        document.addEventListener('click', e => {
            if (!input.closest('.sidebar-search-wrapper').contains(e.target)) {
                hideResults();
            }
        });

        // Juga hide dan navigasi jika klik result
        resultsList.addEventListener('click', () => {
            hideResults();
            input.value = '';
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setup);
    } else {
        setup();
    }
})();

/* ── Sidebar Recent Menus ───────────────────────────────────────────────── */
(function initSidebarRecent() {
    const STORAGE_KEY = 'sidebar_recent_menus';
    const MAX_ITEMS = 5;

    function getRecent() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
        } catch (e) {
            return [];
        }
    }

    function saveRecent(items) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    }

    function recordVisit(href, text, iconHtml) {
        let recent = getRecent();
        // Hapus jika sudah ada (akan dipindah ke posisi pertama)
        recent = recent.filter(item => item.href !== href);
        // Tambah di depan
        recent.unshift({ href, text, iconHtml });
        // Batasi MAX_ITEMS
        recent = recent.slice(0, MAX_ITEMS);
        saveRecent(recent);
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, c => (
            { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
        ));
    }

    function renderRecent() {
        const wrapper = document.getElementById('sidebar-recent-wrapper');
        const list = document.getElementById('sidebar-recent-list');
        if (!wrapper || !list) return;

        // Panel floating selalu tertutup saat halaman dimuat
        const panel = document.getElementById('sidebar-recent-panel');
        const toggleBtn = document.getElementById('sidebar-recent-toggle');
        if (panel && toggleBtn) {
            panel.hidden = true;
            toggleBtn.setAttribute('aria-expanded', 'false');
        }

        const recent = getRecent();
        if (recent.length === 0) {
            wrapper.style.display = 'none';
            return;
        }

        list.innerHTML = '';
        recent.forEach(item => {
            const li = document.createElement('li');
            li.innerHTML = `<a href="${escapeHtml(item.href)}" title="${escapeHtml(item.text)}">
                ${item.iconHtml || '<i class="fas fa-circle"></i>'}
                <span>${escapeHtml(item.text)}</span>
            </a>`;
            list.appendChild(li);
        });

        wrapper.style.display = 'block';
    }

    function setup() {
        // Render recent dari localStorage saat page load
        renderRecent();

        // Toggle panel floating "Terakhir Dibuka"
        const wrapper = document.getElementById('sidebar-recent-wrapper');
        const toggleBtn = document.getElementById('sidebar-recent-toggle');
        const panel = document.getElementById('sidebar-recent-panel');
        if (wrapper && toggleBtn && panel) {
            toggleBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                const willOpen = panel.hidden;
                panel.hidden = !willOpen;
                toggleBtn.setAttribute('aria-expanded', String(willOpen));
            });

            // Tutup saat klik di luar wrapper
            document.addEventListener('click', function (e) {
                if (panel.hidden || wrapper.contains(e.target)) return;
                panel.hidden = true;
                toggleBtn.setAttribute('aria-expanded', 'false');
            });

            // Tutup dengan tombol Escape
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Escape' || panel.hidden) return;
                panel.hidden = true;
                toggleBtn.setAttribute('aria-expanded', 'false');
            });
        }

        // Catat halaman saat ini ke recent menus
        const currentPath = window.location.pathname;
        // Cari menu item yang match dengan current path di sidebar
        const navList = document.querySelector('.sidebar-nav .nav-list');
        if (!navList) return;

        let currentSection = '';
        navList.querySelectorAll('li').forEach(li => {
            if (li.classList.contains('nav-divider')) {
                currentSection = li.textContent.trim();
                return;
            }
            const a = li.querySelector('a');
            if (!a) return;
            const href = a.getAttribute('href');
            if (!href || href === '#') return;

            // Match jika path sama persis atau starts with (untuk sub-paths)
            if (currentPath === href || (href !== '/' && currentPath.startsWith(href))) {
                const spanText = a.querySelector('span:last-child')?.textContent?.trim() || a.textContent.trim();
                const iconEl = a.querySelector('i.fas, i.far, i.fab, .nav-icon');
                const iconHtml = iconEl ? iconEl.outerHTML : '<i class="fas fa-circle"></i>';
                if (spanText && spanText.length > 0) {
                    recordVisit(href, spanText, iconHtml);
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setup);
    } else {
        setup();
    }
})();

// ─── MODAL DRAGGABLE ─── Semua modal dialog bisa dipindah/geser via header ───
(function () {
    'use strict';

    function pasangDraggable() {
        document.addEventListener('pointerdown', function (e) {
            if (e.button !== 0) return;
            const header = e.target.closest('.modal-header');
            if (!header) return;
            // Jangan ganggu elemen interaktif di dalam header (tombol close, dll)
            if (e.target.closest('button, a, input, select, textarea')) return;

            const modal = header.closest('.modal');
            const dialog = modal ? modal.querySelector('.modal-dialog') : null;
            if (!dialog || !modal.classList.contains('show')) return;

            e.preventDefault();

            // Kompensasi zoom global: getBoundingClientRect = px visual,
            // style.left/top = px layout — konversi pakai rasio nyata
            const rect = dialog.getBoundingClientRect();
            const zoom = dialog.offsetWidth > 0
                ? rect.width / dialog.offsetWidth : 1;
            const baseX = rect.left;
            const baseY = rect.top;
            const startX = e.clientX;
            const startY = e.clientY;

            dialog.style.margin = '0';
            dialog.style.position = 'fixed';
            dialog.style.transform = 'none';
            dialog.style.left = (baseX / zoom) + 'px';
            dialog.style.top = (baseY / zoom) + 'px';

            function geser(ev) {
                const kiri = (baseX + ev.clientX - startX) / zoom;
                const atas = (baseY + ev.clientY - startY) / zoom;
                dialog.style.left = kiri + 'px';
                dialog.style.top = Math.max(0, atas) + 'px';
            }

            function selesai() {
                document.removeEventListener('pointermove', geser);
                document.removeEventListener('pointerup', selesai);
                document.removeEventListener('pointercancel', selesai);
            }

            document.addEventListener('pointermove', geser);
            document.addEventListener('pointerup', selesai);
            document.addEventListener('pointercancel', selesai);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', pasangDraggable);
    } else {
        pasangDraggable();
    }
})();
