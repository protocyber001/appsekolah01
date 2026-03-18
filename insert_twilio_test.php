<?php
$pdo = new PDO('mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4','root','Dvqfgjv9aWnkxxt');

// First check if twilio_phone exists
$check = $pdo->query("SELECT * FROM pengaturan WHERE nama_pengaturan = 'twilio_phone'")->fetch(PDO::FETCH_ASSOC);

if ($check) {
    echo "UPDATE: Twilio Phone exists, updating...\n";
    $stmt = $pdo->prepare("UPDATE pengaturan SET nilai_pengaturan = :nilai, updated_at = NOW() WHERE nama_pengaturan = :nama");
    $stmt->execute([':nama' => 'twilio_phone', ':nilai' => '+628123456789']);
} else {
    echo "INSERT: Twilio Phone doesn't exist, inserting...\n";
    $stmt = $pdo->prepare("INSERT INTO pengaturan (nama_pengaturan, nilai_pengaturan) VALUES (:nama, :nilai)");
    $stmt->execute([':nama' => 'twilio_phone', ':nilai' => '+628123456789']);
}

// Verify
$result = $pdo->query("SELECT * FROM pengaturan WHERE nama_pengaturan = 'twilio_phone'")->fetch(PDO::FETCH_ASSOC);
echo "Result: " . print_r($result, true);

// Insert other twilio settings too
$twilioSettings = [
    'twilio_account_sid' => 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
    'twilio_auth_token' => 'auth_token_here',
    'sms_enabled' => '1',
    'sms_gateway' => 'twilio'
];

foreach ($twilioSettings as $nama => $nilai) {
    $check = $pdo->query("SELECT * FROM pengaturan WHERE nama_pengaturan = '$nama'")->fetch(PDO::FETCH_ASSOC);
    
    if ($check) {
        $stmt = $pdo->prepare("UPDATE pengaturan SET nilai_pengaturan = :nilai, updated_at = NOW() WHERE nama_pengaturan = :nama");
    } else {
        $stmt = $pdo->prepare("INSERT INTO pengaturan (nama_pengaturan, nilai_pengaturan) VALUES (:nama, :nilai)");
    }
    $stmt->execute([':nama' => $nama, ':nilai' => $nilai]);
    echo "✓ $nama = $nilai\n";
}

// Verify all twilio settings
echo "\n=== All Twilio Settings in Database ===\n";
$result = $pdo->query("SELECT * FROM pengaturan WHERE nama_pengaturan LIKE 'twilio%' OR nama_pengaturan LIKE 'sms%'");
foreach ($result->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo $row['nama_pengaturan'] . ' = ' . $row['nilai_pengaturan'] . "\n";
}
