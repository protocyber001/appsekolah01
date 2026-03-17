<?php
/**
 * QrCodeFactory — Smart QR Code Generation with Multiple Backends
 * 
 * Attempts QR generation with multiple libraries in order of preference:
 * 1. endroid/qr-code (simplest, lightweight)
 * 2. bacon/bacon-qr-code (pure PHP, comprehensive)
 * 3. SimpleQrCode (built-in fallback)
 */

class QrCodeFactory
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
     * Generate QR code using best available method
     */
    public static function generate(string $text, string $filename = null, int $size = 250): array
    {
        self::init();
        
        if (!$filename) {
            $filename = 'qr_' . uniqid() . '_' . substr(md5($text), 0, 8);
        }
        
        $filepath = self::$qrDir . '/' . $filename . '.png';
        
        try {
            // Try endroid/qr-code first (professional, lightweight)
            if (class_exists('Endroid\QrCode\QrCode')) {
                return self::generateWithEndroid($text, $filepath, $size);
            }
            
            // Try bacon/bacon-qr-code second
            if (class_exists('BaconQrCode\Writer')) {
                return self::generateWithBacon($text, $filepath, $size);
            }
            
            // Try ProperQrCode (pure PHP with error correction)
            if (class_exists('ProperQrCode')) {
                return ProperQrCode::generate($text, $filename, $size);
            }
            
            // Fall back to SimpleQrCode (basic GD implementation)
            return SimpleQrCode::generate($text, $filename, $size);
            
        } catch (Exception $e) {
            error_log("QrCodeFactory error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Generate using endroid/qr-code (preferred)
     * Install: composer require endroid/qr-code
     */
    private static function generateWithEndroid(string $text, string $filepath, int $size): array
    {
        try {
            $qrCode = new \Endroid\QrCode\QrCode($text);
            $qrCode->setSize($size);
            $qrCode->setMargin(2);
            
            // Save to file
            $qrCode->writeFile($filepath);
            
            // Convert to base64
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
            throw $e;
        }
    }
    
    /**
     * Generate using bacon/bacon-qr-code
     * Install: composer require bacon/bacon-qr-code
     */
    private static function generateWithBacon(string $text, string $filepath, int $size): array
    {
        try {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle($size),
                new \BaconQrCode\Renderer\Image\GdImageBackend()
            );
            
            $writer = new \BaconQrCode\Writer($renderer);
            $writer->writeFile($text, $filepath);
            
            // Convert to base64
            $base64 = base64_encode(file_get_contents($filepath));
            
            return [
                'success' => true,
                'file_path' => $filepath,
                'url' => self::$urlBase . '/' . basename($filepath),
                'data_uri' => 'data:image/png;base64,' . $base64,
                'size' => filesize($filepath),
                'method' => 'bacon/bacon-qr-code'
            ];
        } catch (Exception $e) {
            throw $e;
        }
    }
    
    /**
     * Get info about available QR libraries
     */
    public static function getAvailableMethods(): array
    {
        return [
            'endroid/qr-code' => class_exists('Endroid\QrCode\QrCode'),
            'bacon/bacon-qr-code' => class_exists('BaconQrCode\Writer'),
            'ProperQrCode' => class_exists('ProperQrCode'),
            'SimpleQrCode' => class_exists('SimpleQrCode'),
        ];
    }
    
    /**
     * Get the preferred/active method
     */
    public static function getActiveMethod(): string
    {
        if (class_exists('Endroid\QrCode\QrCode')) {
            return 'endroid/qr-code';
        }
        if (class_exists('BaconQrCode\Writer')) {
            return 'bacon/bacon-qr-code';
        }
        if (class_exists('ProperQrCode')) {
            return 'ProperQrCode (Pure PHP with Reed-Solomon)';
        }
        return 'SimpleQrCode (Basic GD)';
    }
}
