<?php
/**
 * EndroidQrGenerator - Simple wrapper for endroid/qr-code
 * Guaranteed to work if library is installed
 */

class EndroidQrGenerator
{
    private static $qrDir = null;
    private static $urlBase = '/qr-codes';
    
    public static function init()
    {
        if (!defined('STORAGE_PATH')) {
            define('STORAGE_PATH', __DIR__ . '/../../storage');
        }
        
        self::$qrDir = STORAGE_PATH . '/qr-codes';
        
        if (!is_dir(self::$qrDir)) {
            @mkdir(self::$qrDir, 0755, true);
        }
    }
    
    /**
     * Check if endroid is installed
     */
    public static function isAvailable(): bool
    {
        return class_exists('Endroid\QrCode\QrCode');
    }
    
    /**
     * Generate QR code
     */
    public static function generate(string $text, string $filename = null, int $size = 250): array
    {
        self::init();
        
        if (!self::isAvailable()) {
            return [
                'success' => false,
                'error' => 'endroid/qr-code not installed'
            ];
        }
        
        if (!$filename) {
            $filename = 'qr_' . uniqid() . '_' . substr(md5($text), 0, 8);
        }
        
        $filepath = self::$qrDir . '/' . $filename . '.png';
        
        try {
            // Try modern API with Writer
            if (class_exists('\Endroid\QrCode\Writer\PngWriter')) {
                // endroid/qr-code v4.x
                $qrCode = new \Endroid\QrCode\QrCode($text);
                $writer = new \Endroid\QrCode\Writer\PngWriter();
                $result = $writer->write($qrCode);
                $result->saveToFile($filepath);
            } else {
                // endroid/qr-code v2.x/v3.x - use getData or getDataUri
                $qrCode = new \Endroid\QrCode\QrCode($text);
                
                // Try to get data and write to file
                if (method_exists($qrCode, 'getData')) {
                    // v3.x method
                    file_put_contents($filepath, $qrCode->getData());
                } else {
                    // Fallback: use GD to render
                    return self::fallbackToGd($text, $filepath);
                }
            }
            
            // Verify file was created
            if (!file_exists($filepath)) {
                return [
                    'success' => false,
                    'error' => 'Failed to write QR file'
                ];
            }
            
            // Get base64
            $base64 = base64_encode(file_get_contents($filepath));
            
            return [
                'success' => true,
                'file_path' => $filepath,
                'url' => self::$urlBase . '/' . basename($filepath),
                'data_uri' => 'data:image/png;base64,' . $base64,
                'size' => filesize($filepath),
                'method' => 'endroid/qr-code'
            ];
            
        } catch (Exception $e) {
            // Fallback to our custom implementation
            return self::fallbackToGd($text, $filepath);
        }
    }
    
    /**
     * Fallback: Use ProperQrCode if endroid fails
     */
    private static function fallbackToGd(string $text, string $filepath): array
    {
        if (class_exists('ProperQrCode')) {
            return ProperQrCode::generate($text, basename($filepath, '.png'));
        }
        
        return [
            'success' => false,
            'error' => 'Could not generate QR with endroid/qr-code'
        ];
    }
    
    /**
     * Get storage info
     */
    public static function getStorageInfo(): array
    {
        self::init();
        
        $files = @glob(self::$qrDir . '/*.png') ?: [];
        $totalSize = 0;
        
        foreach ($files as $file) {
            $totalSize += @filesize($file);
        }
        
        return [
            'qr_count' => count($files),
            'total_size_bytes' => $totalSize,
            'total_size_mb' => round($totalSize / 1024 / 1024, 2),
            'storage_path' => self::$qrDir
        ];
    }
}
