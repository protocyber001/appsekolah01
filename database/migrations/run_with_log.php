<?php
// Jalankan migration dan simpan hasilnya ke file log
ob_start();
require __DIR__ . '/run_migration.php';
$output = ob_get_clean();
file_put_contents(__DIR__ . '/migration_result.txt', $output);
echo $output;
