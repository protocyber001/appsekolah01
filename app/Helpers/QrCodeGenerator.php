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
    
    public static function init()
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
     * 
     * Menggunakan smart priority:
     * 1. endroid/qr-code (jika installed)
     * 2. bacon/bacon-qr-code (jika installed)
     * 3. ProperQrCode (pure PHP fallback)
     * 4. SimpleQrCode (basic fallback)
     * 
     * @param string $text Text/URL untuk di-encode ke QR
     * @param string $filename Nama file (tanpa extension)
     * @param int $size Ukuran QR dalam pixel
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
     * Generate menggunakan bacon/bacon-qr-code library
     * (Install via: composer require bacon/bacon-qr-code)
     */
    private static function generateWithBacon(string $text, string $filepath, int $size): array
    {
        try {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle($size),
                new \BaconQrCode\Renderer\Image\ImagickImageBackend()
            );
            
            $writer = new \BaconQrCode\Writer($renderer);
            $writer->writeFile($text, $filepath);
            
            // Read file dan convert to base64
            $base64 = base64_encode(file_get_contents($filepath));
            
            return [
                'success' => true,
                'file_path' => $filepath,
                'url' => self::$urlBase . '/' . basename($filepath),
                'data_uri' => 'data:image/png;base64,' . $base64,
                'size' => filesize($filepath)
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    /**
     * Generate menggunakan ImageMagick (imagick extension)
     */
    private static function generateWithImagick(string $text, string $filepath, int $size): array
    {
        try {
            $imagick = new Imagick();
            $imagick->setImageFormat("png");
            
            // Use imagick's ability to render QR
            // Note: imagick might not have direct QR support, so we'll fallback
            throw new Exception("Imagick doesn't have built-in QR support");
            
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    /**
     * Minimal GD implementation - creates functional QR-like pattern
     * Uses hash-based pattern generation for unique QR per token
     * For production, install bacon/bacon-qr-code for true QR codes
     */
    private static function generateWithGD(string $text, string $filepath, int $size): array
    {
        try {
            if (!extension_loaded('gd')) {
                throw new Exception('GD library not available');
            }
            
            $image = imagecreatetruecolor($size, $size);
            $white = imagecolorallocate($image, 255, 255, 255);
            $black = imagecolorallocate($image, 0, 0, 0);
            $gray = imagecolorallocate($image, 200, 200, 200);
            
            // Fill with white background
            imagefill($image, 0, 0, $white);
            
            // Create hash-based pattern (deterministic based on text)
            $hash = md5($text);
            $cells = 15; // 15x15 cell grid
            $cellSize = floor($size / $cells);
            $dataSize = $cells * $cells;
            
            // Draw cells based on hash
            for ($i = 0; $i < $cells; $i++) {
                for ($j = 0; $j < $cells; $j++) {
                    $hashIndex = (($i * $cells + $j) * 2) % strlen($hash);
                    $byte = hexdec($hash[$hashIndex] . (isset($hash[$hashIndex + 1]) ? $hash[$hashIndex + 1] : '0'));
                    
                    $x1 = $j * $cellSize;
                    $y1 = $i * $cellSize;
                    $x2 = $x1 + $cellSize - 1;
                    $y2 = $y1 + $cellSize - 1;
                    
                    // Draw cell based on byte value
                    $color = ($byte > 128) ? $black : $white;
                    imagefilledrectangle($image, $x1, $y1, $x2, $y2, $color);
                    imagerectangle($image, $x1, $y1, $x2, $y2, $gray);
                }
            }
            
            // Add position markers (finder patterns for QR-like appearance)
            // Top-left marker
            self::drawMarker($image, 0, 0, $cellSize, $black, $white);
            
            // Top-right marker
            self::drawMarker($image, $size - ($cellSize * 7), 0, $cellSize, $black, $white);
            
            // Bottom-left marker
            self::drawMarker($image, 0, $size - ($cellSize * 7), $cellSize, $black, $white);
            
            // Save PNG
            if (!imagepng($image, $filepath)) {
                throw new Exception('Failed to save PNG file');
            }
            imagedestroy($image);
            
            if (!file_exists($filepath)) {
                throw new Exception('QR file was not created');
            }
            
            $filesize = filesize($filepath);
            $base64 = base64_encode(file_get_contents($filepath));
            
            return [
                'success' => true,
                'file_path' => $filepath,
                'url' => self::$urlBase . '/' . basename($filepath),
                'data_uri' => 'data:image/png;base64,' . $base64,
                'size' => $filesize,
                'warning' => 'GD fallback: hash-based pattern. Install bacon/bacon-qr-code for true QR codes'
            ];
            
        } catch (Exception $e) {
            error_log("GD QR Generation failed: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Helper: Draw QR finder pattern marker
     */
    private static function drawMarker($image, $x, $y, $cellSize, $black, $white): void
    {
        $size = $cellSize * 7;
        
        // Outer black square (7x7)
        imagefilledrectangle($image, $x, $y, $x + $size - 1, $y + $size - 1, $black);
        
        // Inner white square (5x5)
        $inner = $cellSize * 5;
        imagefilledrectangle($image, $x + $cellSize, $y + $cellSize, 
                            $x + $inner - 1, $y + $inner - 1, $white);
        
        // Inner black square (3x3)
        $inner2 = $cellSize * 3;
        imagefilledrectangle($image, $x + $cellSize * 2, $y + $cellSize * 2,
                            $x + $cellSize * 5 - 1, $y + $cellSize * 5 - 1, $black);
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
            'created_at' => filemtime($filepath)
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
                if ($file === '.' || $file === '..') continue;
                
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
                if ($file === '.' || $file === '..') continue;
                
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
            'url_base' => self::$urlBase
        ];
    }
}
?>
