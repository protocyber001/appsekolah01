<?php
/**
 * Migration: Create ppdb_panitia table
 * Tabel untuk menyimpan daftar guru yang bertugas sebagai Panitia PPDB
 */

$pdo = new PDO(
    'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
    'root',
    'Dvqfgjv9aWnkxxt',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$sql = "
CREATE TABLE IF NOT EXISTS ppdb_panitia (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL COMMENT 'FK ke users (role=guru)',
    created_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME     NULL DEFAULT NULL,
    deleted_by INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_ppdb_panitia_user (user_id, deleted_at),
    KEY fk_ppdb_panitia_user (user_id),
    CONSTRAINT fk_ppdb_panitia_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Daftar guru yang ditunjuk sebagai Panitia PPDB';
";

try {
    $pdo->exec($sql);
    echo "OK: Tabel ppdb_panitia berhasil dibuat.\n";
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
