<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QrCodeGenerator — Generate QR Codes Offline (Pure PHP)
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Generate QR code locally (no external API needed)
 * Save to file system untuk offline capability
 *
 * Library: bacon/bacon-qr-code (pure PHP, no dependencies)
 * Install: composer require bacon/bacon-qr-code
 *
 * ═══════════════════════════════════════════════════════════════════════════
 */
class QrCodeGenerator
{
    private static $qrDir = null;
    private static $urlBase = '/qr-codes';
    public static function init(): void
    {
        // Define QR storage directory
        if (!defined('STORAGE_PATH')) {
            define('STORAGE_PATH', __DIR__ . '/../../storage');
        }

        self::$qrDir = STORAGE_PATH . '/qr-codes';
        // Create directory jika belum ada
        if (!is_dir(self::$qrDir)) {
            mkdir(self::$qrDir, 0755, true);
        }
    }

    /**
     * Generate QR Code dan save ke file
     * Return URL untuk serve image
     * Menggunakan smart priority:
     * 1. endroid/qr-code (jika installed)
     * 2. bacon/bacon-qr-code (jika installed)
     * 3. ProperQrCode (pure PHP fallback)
     * 4. SimpleQrCode (basic fallback)
     *
     * @param string $text Text/URL untuk di-encode ke QR
     * @param string $filename Nama file (tanpa extension)
     * @param int $size Ukuran QR dalam pixel
     *
     * @return array ['file_path' => '...', 'url' => '...', 'data_uri' => '...']
     */
    public static function generate(string $text, string $filename = null, int $size = 250): array
    {
        // Priority 1: endroid/qr-code
        if (EndroidQrGenerator::isAvailable()) {
            return EndroidQrGenerator::generate($text, $filename, $size);
        }

        // Priority 2: QrCodeFactory (checks bacon, ProperQrCode, etc)
        return QrCodeFactory::generate($text, $filename, $size);
    }

    /**
     * Get QR code dari file (sudah pernah dibuat)
     */
    public static function get(string $filename): ?array
    {
        self::init();
        $filepath = self::$qrDir . '/' . $filename . '.png';
        if (!file_exists($filepath)) {
            return null;
        }

        $base64 = base64_encode(file_get_contents($filepath));
        return [
            'file_path' => $filepath,
            'url' => self::$urlBase . '/' . basename($filepath),
            'data_uri' => 'data:image/png;base64,' . $base64,
            'size' => filesize($filepath),
            'created_at' => filemtime($filepath),
        ];
    }

    /**
     * Delete QR code file
     */
    public static function delete(string $filename): bool
    {
        self::init();
        $filepath = self::$qrDir . '/' . $filename . '.png';
        if (file_exists($filepath)) {
            return unlink($filepath);
        }

        return false;
    }

    /**
     * Clean old QR codes (older than X days)
     */
    public static function cleanOld(int $daysOld = 1): int
    {
        self::init();
        $deleted = 0;
        $cutoffTime = time() - ($daysOld * 86400);
        if (is_dir(self::$qrDir)) {
            $files = scandir(self::$qrDir);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }

                $filepath = self::$qrDir . '/' . $file;
                if (file_exists($filepath) && filemtime($filepath) < $cutoffTime) {
                    if (unlink($filepath)) {
                        $deleted++;
                    }
                }
            }
        }

        return $deleted;
    }

    /**
     * Get storage directory info
     */
    public static function getStorageInfo(): array
    {
        self::init();
        $size = 0;
        $count = 0;
        if (is_dir(self::$qrDir)) {
            $files = scandir(self::$qrDir);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }

                $filepath = self::$qrDir . '/' . $file;
                if (file_exists($filepath)) {
                    $size += filesize($filepath);
                    $count++;
                }
            }
        }

        return [
            'directory' => self::$qrDir,
            'file_count' => $count,
            'total_size' => $size,
            'size_mb' => round($size / (1024 * 1024), 2),
            'url_base' => self::$urlBase,
        ];
    }
}
