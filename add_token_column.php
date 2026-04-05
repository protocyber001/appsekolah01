<?php
$pdo = new PDO(
    "mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4",
    "root",
    "Dvqfgjv9aWnkxxt",
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

echo "[Migration] Adding email_verification_token to calon_siswa...\n";

try {
    $sql = "ALTER TABLE calon_siswa ADD COLUMN email_verification_token VARCHAR(255) NULL DEFAULT NULL UNIQUE AFTER email_verified_at";
    echo "Running: " . $sql . "\n";
    $pdo->exec($sql);
    echo "✅ Column added successfully!\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), '1060') !== false) {
        echo "✓ Column already exists, no action needed\n";
    } else {
        echo "❌ Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}

// Verify
echo "\nVerifying columns...\n";
$result = $pdo->query("DESCRIBE calon_siswa");
$columns = [];
while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
    if (in_array($row['Field'], ['email_verified_at', 'email_verification_token'])) {
        echo "✓ " . $row['Field'] . " (" . $row['Type'] . ")\n";
        $columns[] = $row['Field'];
    }
}

if (count($columns) === 2) {
    echo "\n✅ All email verification columns are present!\n";
} else {
    echo "\n⚠️ Missing columns: " . json_encode(array_diff(['email_verified_at', 'email_verification_token'], $columns)) . "\n";
}
?>
