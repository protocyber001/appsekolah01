<?php
$pdo = new PDO('mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4', 'root', 'Dvqfgjv9aWnkxxt', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

echo "════════════════════════════════════════\n";
echo " Verifikasi Migration 001\n";
echo "════════════════════════════════════════\n\n";

// Kolom siswa
echo "[siswa] Kolom qr_*:\n";
foreach ($pdo->query("SHOW COLUMNS FROM siswa LIKE 'qr%'") as $r) {
    echo "  + {$r['Field']} ({$r['Type']}) NULL={$r['Null']}\n";
}

// Kolom absensi_siswa
echo "\n[absensi_siswa] Kolom baru:\n";
foreach ($pdo->query("SHOW COLUMNS FROM absensi_siswa") as $r) {
    if (in_array($r['Field'], ['waktu_check_in','scan_device_id','piket_guru_id'])) {
        echo "  + {$r['Field']} ({$r['Type']}) NULL={$r['Null']}\n";
    }
}

// Tabel baru
echo "\n[Tabel] Baru:\n";
foreach (['scan_devices', 'jadwal_piket'] as $tbl) {
    $r = $pdo->query("SHOW TABLES LIKE '$tbl'")->fetch();
    echo "  " . ($r ? "✓" : "✗") . " $tbl\n";
}

// Setting QR
echo "\n[pengaturan] QR settings:\n";
$stmt = $pdo->query("SELECT nama_pengaturan, nilai_pengaturan FROM pengaturan WHERE nama_pengaturan LIKE 'qr_%'");
foreach ($stmt as $r) {
    echo "  {$r['nama_pengaturan']} = '{$r['nilai_pengaturan']}'\n";
}

echo "\n════════════════════════════════════════\n";
echo " Selesai.\n";
