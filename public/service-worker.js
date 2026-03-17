/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Service Worker — PWA Offline Support
 * ═══════════════════════════════════════════════════════════════════════════
 * Strategi caching:
 * - Static assets: Cache-first
 * - API requests: Network-first
 * - Navigation: Network-first dengan offline fallback
 * ═══════════════════════════════════════════════════════════════════════════
 */

const CACHE_NAME = 'sekolah-v3';
const OFFLINE_URL = '/offline.html';

// Daftar asset yang di-cache saat install
const STATIC_ASSETS = [
    '/',
    '/assets/css/app.css',
    '/assets/css/components.css',
    '/assets/js/global/app.js',
    '/assets/js/global/api.js',
    '/assets/js/global/ui.js',
    '/assets/js/global/utils.js',
    '/offline.html'
];

// Install Event — Cache static assets
self.addEventListener('install', (event) => {
    console.log('[Service Worker] Installing...');
    
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => {
                console.log('[Service Worker] Caching static assets');
                // Cache assets one by one, skip failures
                return Promise.allSettled(
                    STATIC_ASSETS.map((url) => cache.add(url))
                ).then((results) => {
                    results.forEach((result, index) => {
                        if (result.status === 'rejected') {
                            console.warn(`[Service Worker] Failed to cache ${STATIC_ASSETS[index]}:`, result.reason);
                        }
                    });
                });
            })
            .then(() => self.skipWaiting())
            .catch((error) => {
                console.error('[Service Worker] Install error:', error);
            })
    );
});

// Activate Event — Cleanup old caches
self.addEventListener('activate', (event) => {
    console.log('[Service Worker] Activating...');
    
    event.waitUntil(
        caches.keys()
            .then((cacheNames) => {
                return Promise.all(
                    cacheNames
                        .filter((name) => name !== CACHE_NAME)
                        .map((name) => {
                            console.log('[Service Worker] Deleting old cache:', name);
                            return caches.delete(name);
                        })
                );
            })
            .then(() => self.clients.claim())
    );
});

// Fetch Event — Handle requests dengan strategi yang berbeda
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);
    
    // Skip jika bukan same-origin
    if (url.origin !== location.origin) {
        return;
    }
    
    // API Request: Network-first (always try fresh data)
    if (url.pathname.startsWith('/api/')) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    // Cache hanya GET requests (POST/PUT/DELETE tidak bisa di-cache)
                    if (request.method === 'GET') {
                        const responseClone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, responseClone);
                        });
                    }
                    return response;
                })
                .catch(() => {
                    // Fallback ke cache jika network gagal
                    return caches.match(request)
                        .then((cachedResponse) => {
                            if (cachedResponse) {
                                return cachedResponse;
                            }
                            // Return minimal JSON error
                            return new Response(
                                JSON.stringify({
                                    success: false,
                                    message: 'Tidak ada koneksi internet'
                                }),
                                {
                                    status: 503,
                                    headers: { 'Content-Type': 'application/json' }
                                }
                            );
                        });
                })
        );
        return;
    }
    
    // Static Assets (CSS, JS, Images): Stale-while-revalidate
    // Serve cached version immediately, but fetch fresh copy in background
    if (
        url.pathname.startsWith('/assets/') ||
        url.pathname.match(/\.(css|js|png|jpg|jpeg|gif|svg|webp|ico)$/)
    ) {
        event.respondWith(
            caches.match(request)
                .then((cachedResponse) => {
                    // Fetch fresh copy in background regardless
                    const fetchPromise = fetch(request)
                        .then((response) => {
                            // HANYA cache response yang berhasil (200 OK)
                            if (response.ok) {
                                const responseClone = response.clone();
                                caches.open(CACHE_NAME).then((cache) => {
                                    cache.put(request, responseClone);
                                });
                            }
                            return response;
                        })
                        .catch(() => cachedResponse); // fallback ke cache jika offline

                    // Return cached version jika ada DAN valid, otherwise wait for network
                    if (cachedResponse) {
                        // Validasi: jangan return cached error response
                        if (cachedResponse.ok) {
                            return cachedResponse;
                        }
                        // Cached response bukan 200 (misal 404), fetch ulang
                        return fetchPromise;
                    }
                    return fetchPromise;
                })
        );
        return;
    }
    
    // Navigation (HTML pages): Network-first dengan offline fallback
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    // Cache successful navigation requests (GET only, POST/DELETE tidak bisa di-cache)
                    if (response && response.ok && request.method === 'GET') {
                        const responseClone = response.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, responseClone);
                        });
                    }
                    return response;
                })
                .catch(() => {
                    // Jika network gagal, coba cache
                    return caches.match(request)
                        .then((cachedResponse) => {
                            if (cachedResponse) {
                                return cachedResponse;
                            }
                            // Fallback ke offline page
                            return caches.match(OFFLINE_URL);
                        })
                        .catch(() => {
                            // Last resort: return generic offline page
                            return new Response(
                                '<html><body><h1>Offline</h1><p>Halaman tidak tersedia dalam mode offline</p></body></html>',
                                {
                                    status: 503,
                                    statusText: 'Service Unavailable',
                                    headers: { 'Content-Type': 'text/html; charset=utf-8' }
                                }
                            );
                        });
                })
        );
        return;
    }
    
    // Default: Network-first dengan fallback
    event.respondWith(
        fetch(request)
            .then((response) => {
                if (response && response.ok && request.method === 'GET') {
                    const responseClone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(request, responseClone);
                    });
                }
                return response;
            })
            .catch(() => {
                return caches.match(request)
                    .then((cachedResponse) => {
                        if (cachedResponse) {
                            return cachedResponse;
                        }
                        // Return error response instead of undefined
                        return new Response(
                            JSON.stringify({
                                success: false,
                                message: 'Tidak dapat memproses request. Periksa koneksi internet Anda.'
                            }),
                            {
                                status: 503,
                                headers: { 'Content-Type': 'application/json' }
                            }
                        );
                    });
            })
    );
});
