<?php
$pdo = new PDO('mysql:host=localhost:3306;dbname=sekolah_db', 'root', 'Dvqfgjv9aWnkxxt');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== VERIFIKASI DATABASE QR SYSTEM ===\n\n";

$tables = ['scan_devices', 'jadwal_piket'];
foreach ($tables as $t) {
    $r = $pdo->query("SHOW TABLES LIKE '$t'");
    echo "$t: " . ($r->rowCount() > 0 ? '✓ ADA' : '✗ TIDAK ADA') . "\n";
}

echo "\n";
$cols = ['qr_token', 'qr_token_generated_at'];
foreach ($cols as $c) {
    $r = $pdo->query("SHOW COLUMNS FROM siswa LIKE '$c'");
    echo "siswa.$c: " . ($r->rowCount() > 0 ? '✓ ADA' : '✗ TIDAK ADA') . "\n";
}

echo "\n";
$qrSettings = ['qr_token_length', 'qr_token_prefix', 'qr_card_expiry', 'qr_scan_mode'];
$r = $pdo->query("SELECT nama_pengaturan, nilai_pengaturan FROM pengaturan WHERE nama_pengaturan IN ('qr_token_length','qr_token_prefix','qr_card_expiry','qr_scan_mode')");
$rows = $r->fetchAll(PDO::FETCH_KEY_PAIR);
echo "=== PENGATURAN QR ===\n";
foreach ($qrSettings as $k) {
    echo "$k = " . ($rows[$k] ?? '(tidak ada)') . "\n";
}

echo "\n=== SELESAI ===\n";
