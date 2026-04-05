<?php
/**
 * Migration: Add soft delete columns to PPDB tables
 */

try {
    $pdo = new PDO(
        'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
        'root',
        'Dvqfgjv9aWnkxxt'
    );

    echo "=== Adding Soft Delete Columns to PPDB Tables ===\n\n";

    // Check if columns already exist
    $tables = ['seleksi_ppdb', 'calon_siswa', 'hasil_seleksi', 'pembayaran_pendaftaran', 'registrasi_ulang'];

    foreach ($tables as $table) {
        echo "Processing table: $table\n";

        // Check if deleted_at column exists
        $result = $pdo->query("SHOW COLUMNS FROM $table LIKE 'deleted_at'");
        if ($result->rowCount() > 0) {
            echo "  ✓ Column deleted_at already exists\n";
        } else {
            echo "  Adding deleted_at and deleted_by columns...\n";
            $pdo->exec("ALTER TABLE $table 
                ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
                ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL");
            echo "  ✓ Columns added successfully\n";
        }

        echo "\n";
    }

    echo "=== Migration Complete ===\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
?>
