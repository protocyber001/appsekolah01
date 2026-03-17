<?php
// Test QrTokenHelper (tanpa koneksi DB — hanya logika generate)
define('APP_PATH', __DIR__ . '/../../app');
require_once __DIR__ . '/../../app/Helpers/QrTokenHelper.php';
ob_start();

// Mock PengaturanModel::getCached() agar tidak perlu DB
class PengaturanModel {
    public static function getCached(): array {
        return ['qr_token_prefix' => 'SKL', 'qr_token_length' => '32', 'qr_card_expiry' => '0', 'qr_scan_mode' => 'petugas'];
    }
}

echo "════════════════════════════════════════\n";
echo " Test QrTokenHelper\n";
echo "════════════════════════════════════════\n\n";

// Test generate dengan berbagai siswa_id
foreach ([1, 42, 999, 10000] as $id) {
    $token = QrTokenHelper::generate($id, 'SKL', 32);
    $valid = QrTokenHelper::isValidFormat($token);
    $extracted = QrTokenHelper::extractSiswaId($token, 'SKL');
    echo "siswa_id=$id → token='$token' (len=" . strlen($token) . ", valid=" . ($valid?'✓':'✗') . ", extracted=$extracted)\n";
}

echo "\n--- Test panjang berbeda ---\n";
foreach ([16, 32, 64, 128] as $len) {
    $token = QrTokenHelper::generate(42, 'SKL', $len);
    echo "length=$len → actual=" . strlen($token) . " | '$token'\n";
}

echo "\n--- Test prefix berbeda ---\n";
foreach (['A', 'AB', 'ABCDE', 'SMKN1'] as $prefix) {
    $token = QrTokenHelper::generate(42, $prefix, 32);
    echo "prefix='$prefix' → '$token' (len=" . strlen($token) . ")\n";
}

echo "\n--- Test generateFromSettings ---\n";
$token = QrTokenHelper::generateFromSettings(99);
echo "fromSettings(99) → '$token'\n";

echo "\n--- Test device & pairing token ---\n";
$dt = QrTokenHelper::generateDeviceToken();
$pt = QrTokenHelper::generatePairingToken();
echo "device_token  (len=" . strlen($dt) . "): $dt\n";
echo "pairing_token (len=" . strlen($pt) . "): $pt\n";

echo "\n--- Test isTokenValid ---\n";
echo "expiry=0   (tidak expired): " . (QrTokenHelper::isTokenValid('2020-01-01', 0)  ? '✓ valid' : '✗ expired') . "\n";
echo "expiry=365 (baru):          " . (QrTokenHelper::isTokenValid(date('Y-m-d H:i:s'), 365) ? '✓ valid' : '✗ expired') . "\n";
echo "expiry=1   (kemarin):       " . (QrTokenHelper::isTokenValid(date('Y-m-d H:i:s', strtotime('-2 days')), 1) ? '✓ valid' : '✗ expired') . "\n";

echo "\n════════════════════════════════════════\n";
echo " Selesai.\n";
$out = ob_get_clean();
echo $out;
file_put_contents(__DIR__ . '/test_output.txt', $out);
