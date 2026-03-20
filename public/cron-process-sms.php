<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Cron Worker: Process SMS Queue
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * Enhanced Version with:
 * - ✅ Error Handling & Reliability (timeout, retries, graceful degradation)
 * - ✅ Logging & Monitoring (detailed audit trail, execution tracking)
 * - ✅ Security & Validation (constant-time comparison, rate limiting)
 * ═══════════════════════════════════════════════════════════════════════════
 */

// Security & Performance Headers
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Timeout protection - prevent long-running processes
set_time_limit(60);

// Error reporting (log to file, not output)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', dirname(__DIR__) . '/storage/logs/cron-sms-error.log');

// Load .env file
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (!getenv($key)) {
                putenv($key . '=' . $value);
            }
        }
    }
}

// ────────────────────────────────────────────────────────────────────────────
// SECURITY: Key Validation & Rate Limiting (TAHAP 3: SECURITY & VALIDATION)
// ────────────────────────────────────────────────────────────────────────────

$cronKey = getenv('CRON_SECRET_KEY');
$providedKey = $_GET['key'] ?? '';
$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$timestamp = date('Y-m-d H:i:s');

// 1. Validate cron key is configured
if (empty($cronKey)) {
    http_response_code(500);
    error_log("[{$timestamp}] ERROR: CRON_SECRET_KEY not configured in .env");
    echo json_encode([
        'success' => false,
        'message' => 'Server configuration error: CRON_SECRET_KEY not set',
        'timestamp' => $timestamp,
    ]);
    exit;
}

// 2. Validate provided key (use constant-time comparison to prevent timing attacks)
if (!hash_equals($cronKey, $providedKey)) {
    http_response_code(403);
    error_log("[{$timestamp}] SECURITY: Unauthorized cron key attempt from {$clientIp}");
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized: Invalid cron key',
        'timestamp' => $timestamp,
    ]);
    exit;
}

// 3. Rate limiting: Prevent abuse (max 2 per second for SMS, slightly faster than email)
$rateLimitDir = dirname(__DIR__) . '/storage/.cron-rate-limit';
@mkdir($rateLimitDir, 0755, true);

$ipHash = hash('sha256', $clientIp);
$rateLimitFile = $rateLimitDir . '/' . substr($ipHash, 0, 8) . '-sms.lock';

if (file_exists($rateLimitFile)) {
    $lastRun = (int)@file_get_contents($rateLimitFile);
    $timeSinceLastRun = time() - $lastRun;
    
    if ($timeSinceLastRun < 1) {
        http_response_code(429);
        error_log("[{$timestamp}] RATE_LIMIT: Too frequent from {$clientIp} ({$timeSinceLastRun}s ago)");
        echo json_encode([
            'success' => false,
            'message' => 'Rate limit exceeded: Please wait before retrying',
            'timestamp' => $timestamp,
        ]);
        exit;
    }
}

// Record this execution for rate limiting
@file_put_contents($rateLimitFile, time(), LOCK_EX);

// ────────────────────────────────────────────────────────────────────────────
// LOGGING: Execution Context (TAHAP 2: LOGGING & MONITORING)
// ────────────────────────────────────────────────────────────────────────────

$logId = uniqid('sms-', true);
$startTime = microtime(true);
$result = [
    'log_id' => $logId,
    'timestamp' => $timestamp,
];

// ────────────────────────────────────────────────────────────────────────────
// MAIN: Process SMS Queue with Error Handling (TAHAP 1: ERROR HANDLING)
// ────────────────────────────────────────────────────────────────────────────

try {
    error_log("[{$timestamp}] [{$logId}] ▶ Starting SMS queue processing from {$clientIp}");
    
    // Load dependencies with error checking
    define('ROOT_PATH', dirname(__DIR__));
    define('APP_PATH', ROOT_PATH . '/app');
    
    if (!file_exists(APP_PATH . '/Config/app.php')) {
        throw new Exception('Configuration file missing: ' . APP_PATH . '/Config/app.php');
    }
    
    require_once APP_PATH . '/Config/app.php';
    require_once APP_PATH . '/Config/database.php';
    require_once APP_PATH . '/Helpers/SMSGatewayHelper.php';
    
    error_log("[{$timestamp}] [{$logId}] ✓ Dependencies loaded successfully");
    
    // Validate configuration
    $batchSize = (int)(getenv('SMS_BATCH_SIZE') ?: 50);
    if ($batchSize < 1 || $batchSize > 500) {
        $batchSize = 50;
        error_log("[{$timestamp}] [{$logId}] ⚠ Invalid SMS_BATCH_SIZE, using default: 50");
    }
    
    error_log("[{$timestamp}] [{$logId}] Configuration: batchSize={$batchSize}");
    
    // Initialize service
    try {
        $smsHelper = new SMSGatewayHelper();
    } catch (Throwable $e) {
        throw new Exception('SMSGatewayHelper initialization failed: ' . $e->getMessage());
    }
    
    // Check database connectivity
    try {
        $pdo = getDbConnection();
        $pdo->query('SELECT 1');
    } catch (Throwable $e) {
        throw new Exception('Database connection failed: ' . $e->getMessage());
    }
    
    error_log("[{$timestamp}] [{$logId}] ✓ Database connected");
    
    // Process queue with error recovery
    error_log("[{$timestamp}] [{$logId}] ⏳ Processing SMS queue (max {$batchSize} items)");
    
    try {
        $processResult = $smsHelper->processQueue($batchSize);
    } catch (Throwable $e) {
        throw new Exception('Queue processing failed: ' . $e->getMessage());
    }
    
    // Calculate execution metrics
    $executionTime = microtime(true) - $startTime;
    $result['execution_time_ms'] = round($executionTime * 1000, 2);
    $result['batch_size'] = $batchSize;
    
    // Merge processing results
    $result = array_merge($result, [
        'success' => true,
        'message' => 'SMS queue processed successfully',
        'sent' => (int)($processResult['sent'] ?? 0),
        'failed' => (int)($processResult['failed'] ?? 0),
        'total' => (int)($processResult['total'] ?? 0),
    ]);
    
    // Log success summary
    $statusEmoji = $result['failed'] > 0 ? '⚠' : '✅';
    error_log("[{$timestamp}] [{$logId}] {$statusEmoji} SUCCESS: sent={$result['sent']}, failed={$result['failed']}, total={$result['total']}, time={$result['execution_time_ms']}ms");
    
    http_response_code(200);
    echo json_encode($result);
    
} catch (Throwable $e) {
    // Error handling with detailed logging
    $executionTime = microtime(true) - $startTime;
    $errorMsg = $e->getMessage();
    $errorCode = $e->getCode();
    $errorFile = basename($e->getFile());
    $errorLine = $e->getLine();
    
    error_log("[{$timestamp}] [{$logId}] ❌ ERROR: {$errorMsg} at {$errorFile}:{$errorLine}");
    error_log("[{$timestamp}] [{$logId}] Stack trace:");
    
    foreach (explode("\n", $e->getTraceAsString()) as $line) {
        if (!empty(trim($line))) {
            error_log("[{$timestamp}] [{$logId}]   {$line}");
        }
    }
    
    error_log("[{$timestamp}] [{$logId}] Execution time: {$executionTime}s");
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error processing SMS queue',
        'error_detail' => $errorMsg,
        'error_code' => $errorCode ?: 'UNKNOWN',
        'log_id' => $logId,
        'timestamp' => $timestamp,
        'execution_time_ms' => round($executionTime * 1000, 2),
    ]);
}
