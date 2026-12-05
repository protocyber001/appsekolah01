/**
 * ============================================================
 * Module: LoginQrCamera — Login via scan kartu QR siswa
 * ============================================================
 * Halaman: /login (tombol "Login dengan Kamera")
 *
 * Alur:
 * 1. Klik tombol -> kamera dibuka (html5-qrcode)
 * 2. Scan kartu QR siswa (qr_token permanen atau siswa_{id}_{tanggal})
 * 3. POST /api/auth/qr-scan-login -> session dibuat -> redirect
 */

const LoginQrCamera = {
    scanner: null,
    isRunning: false,
    pinChallenge: '',

    init() {
        const openBtn = document.getElementById('qr-camera-login-toggle');
        const closeBtn = document.getElementById('qr-camera-close');
        if (!openBtn || !closeBtn) return;

        openBtn.addEventListener('click', () => this.open());
        closeBtn.addEventListener('click', () => this.close());
    },

    open() {
        const modal = document.getElementById('qr-camera-modal');
        if (!modal) return;

        modal.style.display = 'flex';

        if (!window.isSecureContext) {
            this.showStatus(
                'Halaman tidak dianggap aman (secure context). Buka via https:// '
                + 'dan pilih "Advanced > Proceed" pada peringatan sertifikat.'
            );
            return;
        }

        if (typeof Html5Qrcode === 'undefined') {
            this.showStatus('Library scanner belum termuat. Periksa koneksi internet (CDN).');
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.showStatus(
                'Browser tidak menyediakan akses kamera (navigator.mediaDevices). '
                + 'Gunakan Chrome/Safari versi terbaru.'
            );
            return;
        }

        // Probe getUserMedia langsung: error DOMException asli browser tertangkap
        // utuh (nama + pesan), tidak dibungkus ulang oleh html5-qrcode.
        navigator.mediaDevices.getUserMedia({ video: true })
            .then((stream) => {
                // Lepaskan probe; scanner yang menahan kamera berikutnya.
                stream.getTracks().forEach((track) => track.stop());
                return this.startScanner();
            })
            .catch((err) => {
                console.error('[LoginQrCamera] getUserMedia error:', err);
                this.showStatus(this.cameraErrorHint(err));
            });
    },

    startScanner() {
        return Html5Qrcode.getCameras()
            .then((devices) => {
                if (!devices || devices.length === 0) {
                    this.showStatus('Kamera tidak ditemukan di perangkat ini.');
                    return;
                }

                this.scanner = new Html5Qrcode('qr-reader-login');
                // Kamera belakang bila ada (HP); di laptop otomatis pakai webcam
                const cameraId = devices[devices.length - 1].id;

                return this.scanner.start(
                    cameraId,
                    { fps: 10, qrbox: { width: 250, height: 250 } },
                    (decodedText) => this.onScanSuccess(decodedText),
                    () => { /* frame tanpa QR - abaikan */ }
                ).then(() => {
                    this.isRunning = true;
                });
            })
            .catch((err) => {
                console.error('[LoginQrCamera] Kamera error:', err);
                this.showStatus(this.cameraErrorHint(err));
            });
    },

    /**
     * Terjemahkan error getUserMedia menjadi pesan yang bisa ditindaklanjuti.
     *
     * @param {object|null} err
     * @returns {string}
     */
    cameraErrorHint(err) {
        let name = err && err.name ? String(err.name) : '';
        let detail = err && err.message ? ' [' + String(err.message) + ']' : '';

        // Error non-DOMException (mis. dari html5-qrcode): tampilkan isinya mentah.
        if (!name && !detail) {
            try {
                const asText = typeof err === 'string' ? err : JSON.stringify(err);
                if (asText && asText !== '{}' && asText !== 'null') {
                    detail = ' [' + asText + ']';
                }
            } catch (e) {
                // abaikan
            }
        }

        if (!name) {
            name = 'UnknownError';
        }

        const hints = {
            NotAllowedError: 'Izin kamera DITOLAK. Klik ikon lock/kamera di address '
                + 'bar > izinkan Camera > muat ulang halaman (Ctrl+R).',
            PermissionDeniedError: 'Izin kamera DITOLAK. Reset izin di ikon lock address '
                + 'bar > muat ulang halaman.',
            NotFoundError: 'Kamera tidak ditemukan di perangkat ini.',
            OverconstrainedError: 'Kamera tidak mendukung resolusi yang diminta.',
            NotReadableError: 'Kamera sedang dipakai aplikasi lain (Zoom/Teams/dll). '
                + 'Tutup aplikasi itu lalu coba lagi.',
            SecurityError: 'Kamera diblokir kebijakan browser/perangkat.'
        };

        const hint = hints[name] || (
            window.isSecureContext
                ? 'Kamera gagal dibuka oleh browser.'
                : 'Halaman tidak dianggap aman (secure context). Buka via https://.'
        );

        return 'Kamera gagal dibuka (' + name + '). ' + hint + detail;
    },

    close() {
        if (this.scanner && this.isRunning) {
            this.scanner.stop()
                .then(() => {
                    this.scanner.clear();
                    this.isRunning = false;
                })
                .catch((err) => console.error('[LoginQrCamera] stop error:', err));
        }
        this.hidePinPrompt();
        this.pinChallenge = '';
        const modal = document.getElementById('qr-camera-modal');
        if (modal) {
            modal.style.display = 'none';
        }
        this.hideStatus();
    },

    // Bila user mengalami session expired lalu login via QR, prioritaskan
    // URL yang disimpan di sessionStorage (sama seperti login manual).
    resolveSavedRedirect(fallback) {
        try {
            const saved = sessionStorage.getItem('redirect_after_login');
            if (saved && saved.startsWith('/') && !saved.startsWith('//')) {
                sessionStorage.removeItem('redirect_after_login');
                return saved;
            }
        } catch (e) { /* sessionStorage tidak tersedia */ }
        return fallback;
    },

    async onScanSuccess(decodedText) {
        // Stop scan agar tidak mengirim berkali-kali untuk QR yang sama
        if (this.scanner && this.isRunning) {
            this.isRunning = false;
            this.scanner.stop().catch(() => {});
        }

        this.hideStatus();

        try {
            // Ambil token CSRF segar dari server (token di halaman bisa basi
            // bila halaman lama dibuka lama / session berubah).
            const csrfToken = await this.refreshCsrfToken();

            const response = await fetch('/api/auth/qr-scan-login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ qr_data: decodedText, csrf_token: csrfToken }),
            });

            const data = await response.json();

            if (response.ok && data.success) {
                let redirect = (data.data && data.data.redirect) || data.redirect || '/dashboard';
                redirect = this.resolveSavedRedirect(redirect);
                window.location.href = redirect;
                return;
            }

            // Kartu staff terdeteksi: minta PIN faktor kedua.
            if (data.code === 'PIN_REQUIRED') {
                this.showPinPrompt(data);
                return;
            }

            // Pesan gagal tampil di modal, tetap di halaman login.
            this.showStatus(data.message || 'QR tidak dikenali.');
            setTimeout(() => this.open(), 1500);
        } catch (err) {
            console.error('[LoginQrCamera] request error:', err);
            this.showStatus('Gagal menghubungi server. Coba lagi.');
            setTimeout(() => this.open(), 1500);
        }
    },

    showPinPrompt(data) {
        const modal = document.getElementById('qr-camera-modal');
        if (!modal) return;
        this.hidePinPrompt();

        const d = data.data || {};
        this.pinChallenge = d.challenge_token ? String(d.challenge_token) : '';

        const panel = document.createElement('div');
        panel.id = 'qr-pin-panel';
        panel.style.cssText = 'margin:12px auto;padding:14px;border:1px solid #d0d7de;'
            + 'border-radius:10px;max-width:340px;text-align:center;background:#fff;';

        const title = document.createElement('div');
        title.style.fontWeight = '600';
        title.style.marginBottom = '4px';
        title.textContent = '\ud83d\udd10 PIN Diperlukan';

        const sub = document.createElement('div');
        sub.style.cssText = 'font-size:13px;color:#57606a;margin-bottom:10px;';
        sub.textContent = 'Kartu staff: ' + (d.nama || 'Staff')
            + (d.role ? ' (' + d.role + ')' : '');

        const input = document.createElement('input');
        input.type = 'password';
        input.id = 'qr-pin-input';
        input.placeholder = 'PIN 4-8 digit';
        input.maxLength = 8;
        input.style.cssText = 'width:100%;padding:8px;border:1px solid #ced4da;'
            + 'border-radius:6px;text-align:center;margin-bottom:10px;';

        const btnRow = document.createElement('div');

        const okBtn = document.createElement('button');
        okBtn.type = 'button';
        okBtn.textContent = 'Masuk';
        okBtn.style.cssText = 'padding:7px 18px;border:0;border-radius:6px;'
            + 'background:#198754;color:#fff;margin-right:8px;cursor:pointer;';

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.textContent = 'Batal';
        cancelBtn.style.cssText = 'padding:7px 18px;border:1px solid #ced4da;'
            + 'border-radius:6px;background:#f8f9fa;cursor:pointer;';

        const errEl = document.createElement('div');
        errEl.id = 'qr-pin-error';
        errEl.style.cssText = 'color:#b02a37;font-size:13px;margin-top:8px;display:none;';

        okBtn.addEventListener('click', () => this.submitPin());
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') this.submitPin();
        });
        cancelBtn.addEventListener('click', () => {
            this.hidePinPrompt();
            this.pinChallenge = '';
            this.open();
        });

        btnRow.appendChild(okBtn);
        btnRow.appendChild(cancelBtn);
        panel.appendChild(title);
        panel.appendChild(sub);
        panel.appendChild(input);
        panel.appendChild(btnRow);
        panel.appendChild(errEl);

        const status = document.getElementById('qr-camera-status');
        if (status && status.parentNode) {
            status.parentNode.insertBefore(panel, status.nextSibling);
        } else {
            modal.appendChild(panel);
        }
        this.hideStatus();
        input.focus();
    },

    async submitPin() {
        const input = document.getElementById('qr-pin-input');
        const errEl = document.getElementById('qr-pin-error');
        const pin = input ? input.value.trim() : '';

        const showErr = (text) => {
            if (errEl) {
                errEl.textContent = text;
                errEl.style.display = 'block';
            }
        };

        if (!this.pinChallenge || pin === '') {
            showErr('Masukkan PIN.');
            return;
        }
        if (errEl) errEl.style.display = 'none';

        try {
            const csrfToken = await this.refreshCsrfToken();
            const response = await fetch('/api/auth/qr-scan-verify-pin', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    challenge_token: this.pinChallenge,
                    pin: pin,
                    csrf_token: csrfToken,
                }),
            });
            const data = await response.json();

            if (response.ok && data.success) {
                let redirect = (data.data && data.data.redirect) || '/dashboard';
                redirect = this.resolveSavedRedirect(redirect);
                window.location.href = redirect;
                return;
            }

            // Challenge habis / kedaluwarsa -> tutup panel, minta scan ulang.
            const msg = String((data && data.message) || '');
            if (response.status === 429 || msg.indexOf('Scan ulang') !== -1) {
                this.hidePinPrompt();
                this.pinChallenge = '';
                this.showStatus(msg || 'Verifikasi PIN gagal. Scan ulang kartu.');
                setTimeout(() => this.open(), 1500);
                return;
            }

            showErr(msg || 'PIN salah.');
        } catch (err) {
            console.error('[LoginQrCamera] pin verify error:', err);
            showErr('Gagal menghubungi server. Coba lagi.');
        }
    },

    hidePinPrompt() {
        const panel = document.getElementById('qr-pin-panel');
        if (panel && panel.parentNode) panel.parentNode.removeChild(panel);
    },

    /**
     * Ambil CSRF token terkini dari server dan sinkronkan input tersembunyi.
     *
     * @returns {Promise<string>}
     */
    async refreshCsrfToken() {
        try {
            const response = await fetch('/api/csrf-token', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json();
            const token = data && data.token ? String(data.token) : '';
            const csrfInput = document.querySelector('input[name="csrf_token"]');

            if (token) {
                if (csrfInput) {
                    csrfInput.value = token;
                }
                return token;
            }
        } catch (e) {
            console.error('[LoginQrCamera] refresh csrf token error:', e);
        }

        const csrfInput = document.querySelector('input[name="csrf_token"]');
        return csrfInput ? csrfInput.value : '';
    },

    showStatus(message) {
        const el = document.getElementById('qr-camera-status');
        if (el) {
            el.textContent = message;
            el.style.display = 'block';
        }
    },

    hideStatus() {
        const el = document.getElementById('qr-camera-status');
        if (el) {
            el.style.display = 'none';
        }
    },
};

document.addEventListener('DOMContentLoaded', () => LoginQrCamera.init());
