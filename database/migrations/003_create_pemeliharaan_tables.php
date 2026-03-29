<?php

/**
 * Migration 003 — Pemeliharaan & Perbaikan Aset
 *
 * Membuat table untuk tracking pemeliharaan dan perbaikan inventaris
 */

define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');

require_once APP_PATH . '/Config/app.php';
require_once APP_PATH . '/Config/database.php';

$pdo = getDbConnection();

// ══════════════════════════════════════════════════════════════
// CREATE TABLE pemeliharaan
// ══════════════════════════════════════════════════════════════

$sql = "
CREATE TABLE IF NOT EXISTS pemeliharaan (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    inventaris_id INT UNSIGNED NOT NULL,
    tipe_pemeliharaan ENUM('perawatan', 'perbaikan', 'servis') NOT NULL DEFAULT 'perawatan',
    deskripsi TEXT NOT NULL,
    biaya DECIMAL(15, 2) DEFAULT 0,
    tanggal_mulai DATETIME NOT NULL,
    tanggal_selesai DATETIME,
    status ENUM('terjadwal', 'sedang_dikerjakan', 'selesai', 'batal') NOT NULL DEFAULT 'terjadwal',
    teknisi VARCHAR(100),
    suku_cadang_digunakan TEXT,
    catatan LONGTEXT,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED,
    deleted_at DATETIME,
    deleted_by INT UNSIGNED,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (inventaris_id) REFERENCES inventaris(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,

    INDEX idx_inventaris (inventaris_id),
    INDEX idx_status (status),
    INDEX idx_tipe (tipe_pemeliharaan),
    INDEX idx_deleted_at (deleted_at),
    INDEX idx_tanggal_mulai (tanggal_mulai),
    UNIQUE KEY uq_inventaris_tanggal (inventaris_id, tanggal_mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

try {
    $pdo->exec($sql);
    echo "✅ Table pemeliharaan created successfully\n";
} catch (Exception $e) {
    echo "❌ Error creating pemeliharaan table: " . $e->getMessage() . "\n";
    exit(1);
}

// ══════════════════════════════════════════════════════════════
// CREATE TABLE pemeliharaan_riwayat
// ══════════════════════════════════════════════════════════════

$sql = "
CREATE TABLE IF NOT EXISTS pemeliharaan_riwayat (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    pemeliharaan_id INT UNSIGNED NOT NULL,
    status_lama ENUM('terjadwal', 'sedang_dikerjakan', 'selesai', 'batal'),
    status_baru ENUM('terjadwal', 'sedang_dikerjakan', 'selesai', 'batal') NOT NULL,
    keterangan TEXT,
    user_id INT UNSIGNED NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (pemeliharaan_id) REFERENCES pemeliharaan(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,

    INDEX idx_pemeliharaan (pemeliharaan_id),
    INDEX idx_status_baru (status_baru)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

try {
    $pdo->exec($sql);
    echo "✅ Table pemeliharaan_riwayat created successfully\n";
} catch (Exception $e) {
    echo "❌ Error creating pemeliharaan_riwayat table: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n✅ Migration 003 selesai!\n";
