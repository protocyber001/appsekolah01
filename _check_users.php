<?php
$pdo = new PDO('mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4','root','Dvqfgjv9aWnkxxt');
echo "USERS COLUMNS:\n";
foreach($pdo->query('DESCRIBE users') as $r) {
    echo $r['Field'].' | '.$r['Type'].' | '.$r['Null']."\n";
}
echo "\nSAMPLE ROLES:\n";
foreach($pdo->query("SELECT DISTINCT role FROM users ORDER BY role") as $r) {
    echo $r['role']."\n";
}
echo "\nGURU WITH USER:\n";
$st = $pdo->query("SELECT g.id, u.id as user_id, u.nama_lengkap, u.role, u.email FROM guru g JOIN users u ON u.id=g.user_id WHERE g.deleted_at IS NULL LIMIT 5");
foreach($st as $r) {
    echo $r['id'].' | '.$r['user_id'].' | '.$r['nama_lengkap'].' | '.$r['role'].' | '.$r['email']."\n";
}
