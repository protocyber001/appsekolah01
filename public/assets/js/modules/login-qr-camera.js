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

        if (typeof Html5Qrcode === 'undefined') {
            this.showStatus('Library scanner belum termuat. Periksa koneksi internet (CDN).');
            return;
        }

        Html5Qrcode.getCameras()
            .then((devices) => {
                if (!devices || devices.length === 0) {
                    this.showStatus('Kamera tidak ditemukan di perangkat ini.');
                    return;
                }

                this.scanner = new Html5Qrcode('qr-reader');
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
                this.showStatus(
                    'Tidak bisa membuka kamera. Pastikan izin kamera diberikan dan '
                    + 'halaman dibuka via HTTPS (https://192.168.0.100:8903).'
                );
            });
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
        const modal = document.getElementById('qr-camera-modal');
        if (modal) {
            modal.style.display = 'none';
        }
        this.hideStatus();
    },

    onScanSuccess(decodedText) {
        // Stop scan agar tidak mengirim berkali-kali untuk QR yang sama
        if (this.scanner && this.isRunning) {
            this.isRunning = false;
            this.scanner.stop().catch(() => {});
        }

        this.hideStatus();
        const csrfInput = document.querySelector('input[name="csrf_token"]');
        const csrfToken = csrfInput ? csrfInput.value : '';

        fetch('/api/auth/qr-scan-login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
            },
            body: JSON.stringify({ qr_data: decodedText, csrf_token: csrfToken }),
        })
            .then((response) => response.json().then((data) => ({ ok: response.ok, data })))
            .then(({ ok, data }) => {
                if (ok && data.success) {
                    const redirect = (data.data && data.data.redirect) || data.redirect || '/dashboard';
                    window.location.href = redirect;
                } else {
                    this.showStatus(data.message || 'QR tidak dikenali.');
                    // Buka lagi scanner setelah error agar bisa coba ulang
                    setTimeout(() => {
                        const modal = document.getElementById('qr-camera-modal');
                        if (modal && modal.style.display !== 'none') {
                            this.open();
                        }
                    }, 1500);
                }
            })
            .catch((err) => {
                console.error('[LoginQrCamera] request error:', err);
                this.showStatus('Gagal menghubungi server. Coba lagi.');
                setTimeout(() => this.open(), 1500);
            });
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
