<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QrCodeHelper — Generate QR Code Image
 * ═══════════════════════════════════════════════════════════════════════════
 * Helper untuk generate QR code image dari text/URL.
 *
 * Menggunakan library: https://davidshimjs.github.io/qrcodejs/
 * Library ini lightweight dan tidak memerlukan dependency eksternal.
 * ═══════════════════════════════════════════════════════════════════════════
 */
class QrCodeHelper
{
    /**
     * Generate QR code image dari data
     * Return sebagai data URL (untuk embed langsung di HTML)
     * Menggunakan QR server API (fallback, atau local QR generation)
     *
     * @param string $data Data untuk di-encode ke QR (biasanya URL)
     * @param int $size Size QR code dalam pixel (default 250)
     *
     * @return string Data URL PNG atau HTML
     */
    public static function generateQrImage(string $data, int $size = 250): string
    {
        // Sanitize data
        $data = trim($data);
        if (empty($data)) {
            return '';
        }

        // Opsi 1: Generate via external API (cepat, tanpa library)
        // Menggunakan qr-server.com (free & public)
        $encodedData = urlencode($data);
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size
            . '&data=' . $encodedData;
        // Return HTML yang bisa langsung embed
        return '<img src="' . htmlspecialchars($qrUrl) . '" alt="QR Code" class="qr-code-image" />';
        // Opsi 2: Generate HTML dengan JavaScript (client-side)
        // Ini memerlukan library QRCode.js di frontend
        // Contoh di view: <div id="qrcode"></div>
        // JS: new QRCode("qrcode", { text: "...url...", width: 250, height: 250 });
    }

    /**
     * Generate QR code HTML dengan JavaScript (client-side rendering)
     * Lebih flexible untuk dynamic update
     *
     * @param string $data Data untuk di-encode
     * @param string $containerId ID HTML element untuk render QR
     * @param int $size Size dalam pixel
     *
     * @return string JavaScript code untuk render QR
     */
    public static function generateQrImageJs(
        string $data,
        string $containerId = 'qrcode',
        int $size = 250,
    ): string {
        $data = htmlspecialchars(json_encode($data), ENT_QUOTES, 'UTF-8');
        return <<<JS
            (function() {
                // Clear container dulu
                const container = document.getElementById('{$containerId}');
                if (!container) return;
                container.innerHTML = '';
                
                // Generate QR code
                if (typeof QRCode !== 'undefined') {
                    new QRCode(container, {
                        text: {$data},
                        width: {$size},
                        height: {$size},
                        colorDark: '#000000',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.H
                    });
                }
            })();
        JS;
    }

    /**
     * Get URL untuk QR code library (CDN)
     * Gunakan di <script src="..."></script>
     *
     * @return string CDN URL
     */
    public static function getQrCodeLibraryUrl(): string
    {
        return 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
    }
}
