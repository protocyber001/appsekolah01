<?php
echo "=== PRIORITY 1 NOTIFICATION SYSTEM TABLES ===\n";

$pdo = new PDO('mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4','root','Dvqfgjv9aWnkxxt');

$tables = ['notifications', 'email_queue', 'sms_queue', 'notification_preferences'];
$all_exist = true;

foreach ($tables as $table) {
    $r = $pdo->query("SHOW TABLES LIKE '$table'");
    $exists = $r->rowCount() > 0;
    $status = $exists ? '✓' : '✗';
    echo "$status $table\n";
    if (!$exists) $all_exist = false;
}

echo "\n=== RESULT ===\n";
echo $all_exist ? "✅ All Priority 1 tables created successfully\n" : "❌ Some tables missing\n";

// Show table counts
if ($all_exist) {
    echo "\n=== RECORD COUNTS ===\n";
    foreach ($tables as $table) {
        $r = $pdo->query("SELECT COUNT(*) as cnt FROM $table");
        $count = $r->fetch()['cnt'];
        echo "$table: $count records\n";
    }
}
