<?php
echo "=== TempEmail API Diagnostic ===" . PHP_EOL . PHP_EOL;

$apiUrl = 'https://192.168.0.100:8901/api';
$endpoints = ['/inbox', '/send', ''];

echo "Testing connectivity to TempEmail API..." . PHP_EOL;
echo "Base URL: $apiUrl" . PHP_EOL . PHP_EOL;

foreach ($endpoints as $endpoint) {
    $fullUrl = $apiUrl . $endpoint;
    echo "Testing: $fullUrl" . PHP_EOL;
    
    // Test 1: No SSL verification
    $context1 = stream_context_create(['http' => ['timeout' => 5]]);
    $context2 = stream_context_create([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
        ],
        'http' => ['timeout' => 5]
    ]);
    
    // Try HTTP first
    $httpUrl = str_replace('https://', 'http://', $fullUrl);
    echo "  → HTTP version: $httpUrl ... ";
    $response = @file_get_contents($httpUrl, false, $context1);
    if ($response !== false) {
        echo "✓ REACHABLE (HTTP)" . PHP_EOL;
        echo "    Response: " . substr($response, 0, 100) . PHP_EOL;
    } else {
        echo "✗ Not reachable" . PHP_EOL;
    }
    
    // Try HTTPS without verification
    echo "  → HTTPS (no SSL verify): $fullUrl ... ";
    $response = @file_get_contents($fullUrl, false, $context2);
    if ($response !== false) {
        echo "✓ REACHABLE (HTTPS)" . PHP_EOL;
        echo "    Response: " . substr($response, 0, 100) . PHP_EOL;
    } else {
        echo "✗ Not reachable" . PHP_EOL;
    }
    
    // Try with port explicit
    echo "  → Direct connection test..." . PHP_EOL;
    $host = '192.168.0.100';
    $port = 8901;
    $socket = @fsockopen($host, $port, $errno, $errstr, 3);
    if ($socket) {
        echo "    ✓ Port $port open" . PHP_EOL;
        fclose($socket);
    } else {
        echo "    ✗ Port $port closed or unreachable (err: $errno)" . PHP_EOL;
    }
    
    echo PHP_EOL;
}

echo "=== Checking Current .env Configuration ===" . PHP_EOL;
$envFile = 'd:/workspace/app-manajemen-sekolah/public/.env';
if (file_exists($envFile)) {
    $lines = file($envFile);
    foreach ($lines as $line) {
        if (stripos($line, 'TEMPEMAIL') !== false || stripos($line, 'EMAIL_PROVIDER') !== false) {
            echo trim($line) . PHP_EOL;
        }
    }
} else {
    echo ".env file not found" . PHP_EOL;
}

echo PHP_EOL . "=== Checking if TempEmail Service is Running ===" . PHP_EOL;
$psOutput = shell_exec('Get-Process | Select-Object Name, Id -ExpandProperty ProcessName 2>$null | Select-String -Pattern "node|tempemail|npm" 2>$null');
if ($psOutput) {
    echo "Processes containing 'node', 'tempemail', or 'npm':" . PHP_EOL;
    echo $psOutput;
} else {
    echo "No TempEmail process found running" . PHP_EOL;
}
?>
