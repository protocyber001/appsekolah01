<?php
// Migration: add tipe_pengumpulan to materi + fix submissions.file_path
$pdo = new PDO('mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4', 'root', 'Dvqfgjv9aWnkxxt');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// 1. Check if tipe_pengumpulan column already exists
$col = $pdo->query("SHOW COLUMNS FROM materi LIKE 'tipe_pengumpulan'")->fetch();
if (!$col) {
    $pdo->exec("ALTER TABLE materi ADD COLUMN tipe_pengumpulan ENUM('file','text','link') NULL DEFAULT 'file' AFTER tipe");
    echo "Added tipe_pengumpulan column to materi." . PHP_EOL;
} else {
    echo "tipe_pengumpulan already exists." . PHP_EOL;
}

// 2. Fix submissions.file_path to allow NULL
$pdo->exec("ALTER TABLE submissions MODIFY COLUMN file_path VARCHAR(255) NULL DEFAULT NULL");
echo "Fixed submissions.file_path to NULL." . PHP_EOL;

echo "Migration complete." . PHP_EOL;
