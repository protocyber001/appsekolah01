-- ═══════════════════════════════════════════════════════════════════════════
-- Migration: Fix Soft Delete for Jadwal Pelajaran Table
-- ═══════════════════════════════════════════════════════════════════════════
-- Tanggal: 2026-02-23
-- Deskripsi: Menambahkan kolom soft delete ke tabel jadwal_pelajaran
--            Karena migration 001 salah menggunakan nama tabel 'jadwal'
-- ═══════════════════════════════════════════════════════════════════════════

USE sekolah_db;

-- Cek apakah kolom deleted_at sudah ada di jadwal_pelajaran
SELECT 
    'Checking jadwal_pelajaran table structure...' AS status;

-- Tambahkan kolom soft delete jika belum ada
SET @sql_check = (
    SELECT CONCAT('ALTER TABLE jadwal_pelajaran 
        ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
        ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
        ADD INDEX idx_deleted_at (deleted_at);')
    WHERE NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = 'sekolah_db' 
        AND TABLE_NAME = 'jadwal_pelajaran' 
        AND COLUMN_NAME = 'deleted_at'
    )
);

-- Jalankan ALTER jika diperlukan
SET @sql_to_run = COALESCE(@sql_check, 'SELECT "Kolom deleted_at sudah ada" AS info;');

PREPARE stmt FROM @sql_to_run;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verifikasi hasil
SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'sekolah_db'
AND TABLE_NAME = 'jadwal_pelajaran'
AND COLUMN_NAME IN ('deleted_at', 'deleted_by');