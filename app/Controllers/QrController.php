<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QrController — Serve QR Codes from Local Storage
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * Routes:
 * GET /qr-codes/{filename} — Serve QR code image (PNG)
 * GET /api/qr/generate — Generate QR code
 * GET /api/qr/storage-info — Get storage statistics
 * 
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../Helpers/QrCodeGenerator.php';

class QrController extends Controller
{
    /**
     * Serve QR code image dari local storage (OFFLINE MODE)
     * Route: GET /qr-codes/{filename}
     * 
     * @param string $filename Filename tanpa path (from router)
     */
    public function serveQr(string $filename = ''): void
    {
        if (!$filename) {
            http_response_code(400);
            echo "Filename not provided";
            exit;
        }
        
        // Sanitize filename - prevent directory traversal
        $filename = basename($filename);
        // Remove extension (.png) if present and sanitize
        $filename = preg_replace('/\.png$/i', '', $filename);
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '', $filename);
        
        if (empty($filename)) {
            http_response_code(400);
            echo "Invalid filename";
            exit;
        }
        
        // Get QR code dari storage
        $qr = QrCodeGenerator::get($filename);
        
        if (!$qr) {
            http_response_code(404);
            echo "QR code not found";
            exit;
        }
        
        // Serve file
        header('Content-Type: image/png');
        header('Content-Length: ' . $qr['size']);
        header('Cache-Control: public, max-age=86400'); // Cache untuk 24 jam
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 86400) . ' GMT');
        
        readfile($qr['file_path']);
        exit;
    }
    
    /**
     * Generate QR code untuk login session
     * Route: POST /api/qr/generate
     * 
     * Body:
     * {
     *   "text": "https://localhost:8902/qr-scan?token=...",
     *   "filename": "qr_session_123" (optional)
     * }
     */
    public function generateQr(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST required'], 400);
            return;
        }
        
        // Parse JSON body
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['text'])) {
            $this->json(['success' => false, 'message' => 'Text parameter required'], 400);
            return;
        }
        
        $text = $input['text'];
        $filename = $input['filename'] ?? 'qr_' . uniqid();
        $size = (int)($input['size'] ?? 250);
        
        try {
            $result = QrCodeGenerator::generate($text, $filename, $size);
            
            if (isset($result['error'])) {
                $this->json(['success' => false, 'message' => $result['error']], 500);
                return;
            }
            
            $this->json([
                'success' => true,
                'message' => 'QR code generated',
                'data' => [
                    'filename' => $filename,
                    'url' => $result['url'],
                    'data_uri' => $result['data_uri'],
                    'size' => $result['size']
                ]
            ]);
            
        } catch (Exception $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    /**
     * Get QR code storage info
     * Route: GET /api/qr/storage-info
     */
    public function getStorageInfo(): void
    {
        try {
            $info = QrCodeGenerator::getStorageInfo();
            
            $this->json([
                'success' => true,
                'data' => $info
            ]);
            
        } catch (Exception $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    
    /**
     * Clean old QR codes
     * Route: POST /api/qr/clean-old
     * 
     * Body:
     * { "days_old": 1 }
     */
    public function cleanOld(): void
    {
        // Only allow from admin/authenticated users
        if (!$this->authUser() || $this->authUser()['role'] !== 'admin') {
            $this->json(['success' => false, 'message' => 'Unauthorized'], 403);
            return;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        $daysOld = (int)($input['days_old'] ?? 1);
        
        try {
            $deleted = QrCodeGenerator::cleanOld($daysOld);
            
            ActivityLogger::log('qr_cleanup', 'system', null, null, null, 
                "Cleaned {$deleted} old QR codes (older than {$daysOld} days)");
            
            $this->json([
                'success' => true,
                'message' => "Deleted {$deleted} old QR codes",
                'deleted_count' => $deleted
            ]);
            
        } catch (Exception $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
?>
