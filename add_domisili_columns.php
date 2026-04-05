<?php
$pdo = new PDO('mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4', 'root', 'Dvqfgjv9aWnkxxt');

try {
    // Check if kecamatan_domisili exists
    $result = $pdo->query('SHOW COLUMNS FROM calon_siswa WHERE Field = "kecamatan_domisili"');
    if ($result->rowCount() === 0) {
        $pdo->exec('ALTER TABLE calon_siswa ADD COLUMN kecamatan_domisili VARCHAR(100) NULL DEFAULT NULL');
        echo 'Added: kecamatan_domisili' . PHP_EOL;
    } else {
        echo 'kecamatan_domisili already exists' . PHP_EOL;
    }
    
    // Check if desa_domisili exists
    $result = $pdo->query('SHOW COLUMNS FROM calon_siswa WHERE Field = "desa_domisili"');
    if ($result->rowCount() === 0) {
        $pdo->exec('ALTER TABLE calon_siswa ADD COLUMN desa_domisili VARCHAR(100) NULL DEFAULT NULL');
        echo 'Added: desa_domisili' . PHP_EOL;
    } else {
        echo 'desa_domisili already exists' . PHP_EOL;
    }
    
    echo 'Success!' . PHP_EOL;
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>
