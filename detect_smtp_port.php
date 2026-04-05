<?php
/**
 * Detect TempEmail SMTP port
 */
echo "=== Detecting TempEmail SMTP Port ===" . PHP_EOL;

$host = '192.168.0.100';
$commonPorts = [25, 587, 465, 1025, 2525, 8025, 1080, 8901];

foreach ($commonPorts as $port) {
    $socket = @fsockopen($host, $port, $errno, $errstr, 2);
    if ($socket) {
        $banner = @fgets($socket, 512);
        echo "Port $port: OPEN — $banner";
        fclose($socket);
    } else {
        echo "Port $port: closed" . PHP_EOL;
    }
}
