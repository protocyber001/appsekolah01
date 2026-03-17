/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Module: KartuQrModule
 * Halaman: /absensi/kartu-qr  (admin only)
 * ═══════════════════════════════════════════════════════════════════════════
 * Tanggung jawab:
 * - Render QR code tiap kartu siswa menggunakan library QRCode.js
 * - QRCode.js di-load dari CDN via $extraScripts (footer.php)
 * ═══════════════════════════════════════════════════════════════════════════
 */
const KartuQrModule = (() => {
    const QR_SIZE = 120; // pixel — cukup jelas untuk scan

    function renderAllQr() {
        if (typeof QRCode === 'undefined') {
            console.warn('[KartuQrModule] QRCode.js belum tersedia, retry dalam 300ms...');
            setTimeout(renderAllQr, 300);
            return;
        }

        const items = document.querySelectorAll('[data-qr-token]');
        items.forEach(item => {
            const token     = item.dataset.qrToken;
            const container = item.querySelector('.qr-render-target');
            if (!token || !container || container.childElementCount > 0) return;

            try {
                new QRCode(container, {
                    text         : token,
                    width        : QR_SIZE,
                    height       : QR_SIZE,
                    colorDark    : '#000000',
                    colorLight   : '#ffffff',
                    correctLevel : QRCode.CorrectLevel.M,
                });
            } catch (e) {
                console.error('[KartuQrModule] Gagal render QR untuk token:', token, e);
            }
        });
    }

    function init() {
        const grid = document.getElementById('kartu-qr-grid');
        if (!grid) return; // Tidak ada siswa — tidak perlu render

        renderAllQr();
    }

    return { init };
})();

document.addEventListener('DOMContentLoaded', KartuQrModule.init);
