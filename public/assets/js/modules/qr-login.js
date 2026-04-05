const QrLoginModule = {
    // Store selected host for QR generation
    selectedHost: 'localhost',

    /**
     * Initialize QR login section
     * Setup toggle, generate QR, start polling
     */
    init() {
        const toggleBtn = document.getElementById('qr-login-toggle');
        const manualForm = document.getElementById('manual-login-form');
        const qrSection = document.getElementById('qr-login-section');
        const generateBtn = document.getElementById('qr-generate-btn');

        if (!toggleBtn || !qrSection) return;

        // DEBUG: Log initial browser host info
        console.log('[QR-Login LAPTOP] Init');
        console.log('[QR-Login LAPTOP] window.location.hostname:', window.location.hostname);
        console.log('[QR-Login LAPTOP] window.location.host:', window.location.host);
        console.log('[QR-Login LAPTOP] window.location.href:', window.location.href);
        console.log('[QR-Login LAPTOP] App.BASE_URL:', App.BASE_URL);

        // Setup host selection buttons
        this.setupHostSelection();

        // Toggle antara manual login dan QR login
        toggleBtn.addEventListener('click', () => {
            qrSection.classList.toggle('active');
            toggleBtn.classList.toggle('active');
            
            if (qrSection.classList.contains('active')) {
                // Switch ke QR login
                manualForm?.classList?.add('hidden');
                
                // Generate QR code otomatis
                this.generateQr();
            } else {
                // Switch ke manual login
                manualForm?.classList?.remove('hidden');
                
                // Cancel polling jika ada
                this.stopPolling();
                this.clearStatusMessages();
            }
        });

        // Generate button
        if (generateBtn) {
            generateBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.generateQr();
            });
        }
    },

    /**
     * Setup host selection buttons
     */
    setupHostSelection() {
        const hostButtons = document.querySelectorAll('.qr-host-btn');
        const warningEl = document.getElementById('qr-host-warning');

        hostButtons.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const selectedHost = btn.getAttribute('data-host');
                
                // Update selected host
                this.selectedHost = selectedHost;
                
                // Update UI
                hostButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                // Show/hide warning untuk localhost
                if (warningEl) {
                    if (selectedHost === 'localhost') {
                        warningEl.style.display = 'block';
                    } else {
                        warningEl.style.display = 'none';
                    }
                }
                
                // Auto-generate QR code dengan host baru
                const qrContainer = document.getElementById('qr-code-display');
                if (qrContainer && !qrContainer.querySelector('.qr-code-image')) {
                    // Hanya auto-generate jika belum ada QR code
                    return;
                }
                
                // Jika sudah ada QR code, generate ulang
                this.generateQr();
            });
        });
    },

    /**
     * Generate QR code baru
     */
    generateQr() {
        const qrContainer = document.getElementById('qr-code-display');
        const generateBtn = document.getElementById('qr-generate-btn');

        if (!qrContainer) return;

        // CSRF validation sebelum generate
        if (!App.CSRF_TOKEN) {
            console.warn('[QR-Login] CSRF token tidak ditemukan. Refreshing page untuk re-initialize...');
            this.showError('CSRF token tidak valid. Silakan refresh halaman.');
            // Refresh page untuk reload App.CSRF_TOKEN
            setTimeout(() => window.location.reload(), 2000);
            return;
        }

        // Show loading state
        this.showLoading('Membuat QR Code...');
        if (generateBtn) {
            generateBtn.disabled = true;
            generateBtn.innerHTML = '<span class="spinner"></span> Membuat...';
        }

        // Call API dengan host selection
        Api.post('/api/qr-login/generate', {
            host: this.selectedHost
        })
            .then(response => {
                if (!response.success) {
                    this.showError(response.message || 'Gagal membuat QR Code');
                    return;
                }

                // Display QR image dengan animasi
                // NEW: Use local QR URL or data URI (offline capability)
                // Option 1: Serve from local file (recommended)
                const qrHtml = `<img src="${response.qr_url || response.qr_data_uri}" alt="QR Code" class="qr-code-image" />`;
                qrContainer.innerHTML = qrHtml;
                qrContainer.classList.add('polling');
                
                // Show status dengan info host yang digunakan
                const hostInfo = this.selectedHost === 'lan' 
                    ? '(akses via IP Address)' 
                    : '(akses via localhost)';
                this.showStatus(`QR Code siap ${hostInfo}. Silakan scan dengan smartphone Anda.`, 'pending');

                // Store token untuk polling
                this.currentToken = response.token;
                this.expiresAt = new Date(Date.now() + response.expires_in * 1000);

                // Start timer
                this.startTimer();

                // Start polling untuk check status
                this.startPolling();
            })
            .catch(error => {
                console.error('QR generate error:', error);
                let errorMsg = 'Gagal membuat QR Code';
                
                // Parse error message
                if (error.response?.status === 429) {
                    errorMsg = 'Terlalu banyak permintaan. Silakan tunggu beberapa saat.';
                    this.showError(errorMsg);
                } else if (error.response?.status === 403) {
                    errorMsg = 'CSRF token tidak valid. Silakan refresh halaman.';
                    console.warn('[QR-Login] CSRF validation failed. Token:', App.CSRF_TOKEN ? 'EXISTS' : 'MISSING');
                    this.showError(errorMsg);
                    // Don't retry on CSRF errors - need manual page refresh
                    return;
                } else {
                    this.showError(errorMsg);
                }
            })
            .finally(() => {
                if (generateBtn) {
                    generateBtn.disabled = false;
                    generateBtn.innerHTML = '🔄 Buat QR Baru';
                }
            });
    },

    /**
     * Start polling untuk check token status
     * PC akan check setiap 1 detik apakah HP sudah confirm
     * Auto-refresh QR setelah 60 detik jika belum di-confirm
     */
    startPolling() {
        if (!this.currentToken) return;

        // Stop polling sebelumnya jika ada
        this.stopPolling();

        const token = this.currentToken;
        const pollingInterval = 1000; // Check status setiap 1 detik

        // Setup polling interval
        this.pollingId = setInterval(() => {
            this.checkStatus(token);
        }, pollingInterval);

        // Auto-refresh QR code setelah 90 detik jika belum di-confirm
        // User dapat scan lebih lama, tapi jika tidak, QR akan di-refresh otomatis
        this.refreshTimerId = setTimeout(() => {
            // Only auto-refresh jika masih di halaman QR login (token masih pending/belum confirmed)
            if (this.currentToken) {
                console.log('[QR-Login] QR Code belum di-scan dalam 90 detik. Auto-refresh...');
                // Stop polling token lama
                if (this.pollingId) {
                    clearInterval(this.pollingId);
                    this.pollingId = null;
                }
                // Generate QR baru
                this.generateQr();
            }
        }, 90000); // 90 detik (lebih panjang untuk memberi user waktu scan)
    },

    /**
     * Stop polling
     */
    stopPolling() {
        if (this.pollingId) {
            clearInterval(this.pollingId);
            this.pollingId = null;
        }
        if (this.timerId) {
            clearInterval(this.timerId);
            this.timerId = null;
        }
        if (this.refreshTimerId) {
            clearTimeout(this.refreshTimerId);
            this.refreshTimerId = null;
        }
    },

    /**
     * Check status token
     */
    checkStatus(token) {
        Api.get(`/api/qr-login/check/${token}`)
            .then(response => {
                if (!response.success) {
                    this.showError(response.message || 'Gagal check status');
                    return;
                }

                const status = response.status;

                if (status === 'pending') {
                    // Still waiting for HP confirmation
                    console.log('Waiting for HP confirmation...');
                } else if (status === 'confirmed') {
                    // HP sudah confirm! Process login di PC
                    this.stopPolling();
                    this.showStatus('Smartphone dikonfirmasi. Sedang memproses login...', 'success');
                    this.processQrLogin(token);
                } else if (status === 'expired' || status === 'cancelled') {
                    // Token tidak valid
                    this.stopPolling();
                    const msg = status === 'expired' 
                        ? 'QR Code sudah kadaluarsa. Silakan buat QR baru.' 
                        : 'Login dibatalkan. Silakan coba lagi.';
                    this.showError(msg);
                }
            })
            .catch(error => {
                // Handle 410 Gone - token expired
                if (error.response?.status === 410) {
                    console.log('[QR-Login] Token expired (410). Auto-refreshing QR...');
                    this.stopPolling();
                    this.generateQr();
                    return;
                }
                
                console.error('Check status error:', error);
                // Don't show error untuk setiap polling failed
                // Silently continue polling
            });
    },

    /**
     * Process QR login (setelah HP confirm)
     * POST ke /login/process-qr untuk create session di PC
     */
    processQrLogin(token) {
        const qrContainer = document.getElementById('qr-code-display');
        
        if (qrContainer) {
            qrContainer.innerHTML = `
                <div class="spinner-center">
                    <div class="spinner-lg"></div>
                    <div style="margin-top: 12px;">Memproses login...</div>
                </div>
            `;
        }

        // DEBUG: Log current location
        console.log('[QR-Login LAPTOP] processQrLogin');
        console.log('[QR-Login LAPTOP] Current host:', window.location.host);
        console.log('[QR-Login LAPTOP] Current protocol:', window.location.protocol);

        Api.post('/login/process-qr', {
            token: token,
            csrf_token: document.querySelector('meta[name="csrf-token"]')?.content
        })
            .then(response => {
                if (response.success) {
                    this.showStatus('✅ Login berhasil!', 'success');
                    
                    // Redirect ke dashboard
                    // Gunakan response.redirect jika ada, fallback ke App.BASE_URL + dashboard
                    const redirectUrl = response.redirect || (App.BASE_URL ? App.BASE_URL.replace(/\/$/, '') + '/dashboard' : '/dashboard');
                    console.log('[QR-Login LAPTOP] Redirect Response:', response.redirect);
                    console.log('[QR-Login LAPTOP] App.BASE_URL:', App.BASE_URL);
                    console.log('[QR-Login LAPTOP] Final redirectUrl:', redirectUrl);
                    console.log('[QR-Login LAPTOP] Current host:', window.location.host);
                    
                    setTimeout(() => {
                        console.log('[QR-Login LAPTOP] EXECUTING REDIRECT:', redirectUrl);
                        window.location.href = redirectUrl;
                    }, 800);
                } else {
                    this.showError(response.message || 'Gagal memproses login');
                }
            })
            .catch(error => {
                console.error('Process QR error:', error);
                let errorMsg = 'Gagal memproses login. Silakan coba lagi.';
                
                if (error.response?.status === 401) {
                    errorMsg = 'Session berakhir. Silakan buat QR baru.';
                } else if (error.response?.status === 410) {
                    errorMsg = 'QR Code sudah tidak valid. Silakan buat QR baru.';
                }
                
                this.showError(errorMsg);
            });
    },

    /**
     * Start countdown timer
     * Display berapa lama QR code masih valid
     */
    startTimer() {
        const timerEl = document.getElementById('qr-timer');
        if (!timerEl) return;

        // Clear previous timer
        if (this.timerId) clearInterval(this.timerId);

        this.timerId = setInterval(() => {
            const now = new Date();
            const diff = Math.max(0, Math.floor((this.expiresAt - now) / 1000));

            if (diff <= 0) {
                timerEl.textContent = 'QR Code Expired';
                timerEl.className = 'expired';
                clearInterval(this.timerId);
            } else {
                const minutes = Math.floor(diff / 60);
                const seconds = diff % 60;
                timerEl.textContent = `⏱️ ${minutes}:${String(seconds).padStart(2, '0')}`;
                timerEl.className = diff < 30 ? 'warning' : '';
            }
        }, 1000);
    },

    /**
     * Show loading state
     */
    showLoading(message = 'Loading...') {
        this.showStatus(message, 'pending');
    },

    /**
     * Show error message
     */
    showError(message) {
        const qrContainer = document.getElementById('qr-code-display');
        if (qrContainer) {
            qrContainer.innerHTML = `
                <div class="status-message status-error">
                    <span class="status-icon">❌</span>
                    <span>${this.escapeHtml(message)}</span>
                </div>
                <button id="qr-retry-btn" class="btn btn-primary" style="width: 100%; margin-top: 8px;">
                    🔄 Coba Lagi
                </button>
            `;
            
            // Attach retry handler
            const retryBtn = document.getElementById('qr-retry-btn');
            if (retryBtn) {
                retryBtn.addEventListener('click', () => this.generateQr());
            }
        }
        this.stopPolling();
    },

    /**
     * Show status message
     */
    showStatus(message, type = 'pending') {
        const statusContainer = document.getElementById('qr-status-message');
        if (!statusContainer) return;

        const icons = {
            pending: '⏳',
            success: '✅',
            error: '❌'
        };

        statusContainer.innerHTML = `
            <div class="status-message status-${type}">
                <span class="status-icon">${icons[type]}</span>
                <span>${this.escapeHtml(message)}</span>
            </div>
        `;
    },

    /**
     * Clear status messages
     */
    clearStatusMessages() {
        const statusContainer = document.getElementById('qr-status-message');
        if (statusContainer) {
            statusContainer.innerHTML = '';
        }
    },

    /**
     * Escape HTML to prevent XSS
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
    },

    /**
     * Handle error (legacy, redirects to showError)
     */
    handleError(message) {
        this.showError(message);
    },

    // State
    currentToken: null,
    expiresAt: null,
    pollingId: null,
    timerId: null
};

// Auto-init saat DOM ready
document.addEventListener('DOMContentLoaded', () => {
    // Ensure App is initialized before initing QrLogin
    if (!window.App || !App.BASE_URL) {
        console.warn('[QR-Login] App not initialized, waiting for App.init()...');
        // Wait a bit for App to initialize
        setTimeout(() => {
            if (!window.App) {
                console.error('[QR-Login] App object not found! CSRF will not work.');
            }
            QrLoginModule.init();
        }, 100);
    } else {
        QrLoginModule.init();
    }
});
