-- ═══════════════════════════════════════════════════════════════════════════
-- Migration: Sinkronisasi Struktur Tabel Mapel
-- ═══════════════════════════════════════════════════════════════════════════
-- TUJUAN:
--   Menyesuaikan struktur database yang mungkin menggunakan tabel 'mapel'
--   menjadi 'mata_pelajaran' sesuai schema resmi
-- 
-- CATATAN:
--   Script ini AMAN dijalankan berulang kali (idempoten)
-- ═══════════════════════════════════════════════════════════════════════════

USE sekolah_db;

-- ──────────────────────────────────────────────────────────────────────────
-- LANGKAH 1: Cek apakah tabel 'mapel' ada (bukan 'mata_pelajaran')
-- ──────────────────────────────────────────────────────────────────────────

-- Jika tabel 'mapel' ada dan 'mata_pelajaran' tidak ada, rename tabel
-- (MySQL tidak punya IF EXISTS untuk RENAME, jadi kita gunakan stored procedure sementara)

DELIMITER $$

DROP PROCEDURE IF EXISTS sync_mapel_table$$
CREATE PROCEDURE sync_mapel_table()
BEGIN
    DECLARE table_exists INT DEFAULT 0;
    DECLARE target_exists INT DEFAULT 0;
    
    -- Cek apakah tabel 'mapel' ada
    SELECT COUNT(*) INTO table_exists
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'mapel';
    
    -- Cek apakah tabel 'mata_pelajaran' sudah ada
    SELECT COUNT(*) INTO target_exists
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'mata_pelajaran';
    
    -- Jika 'mapel' ada dan 'mata_pelajaran' belum ada, rename
    IF table_exists = 1 AND target_exists = 0 THEN
        RENAME TABLE mapel TO mata_pelajaran;
        SELECT 'Tabel mapel berhasil direname menjadi mata_pelajaran' AS status;
    ELSEIF target_exists = 1 THEN
        SELECT 'Tabel mata_pelajaran sudah ada, skip rename' AS status;
    ELSE
        SELECT 'Tidak ada tabel mapel maupun mata_pelajaran, silakan jalankan schema.sql dulu' AS status;
    END IF;
END$$

DELIMITER ;

-- Jalankan procedure
CALL sync_mapel_table();

-- Hapus procedure (cleanup)
DROP PROCEDURE IF EXISTS sync_mapel_table;

-- ──────────────────────────────────────────────────────────────────────────
-- LANGKAH 2: Rename kolom 'nama' menjadi 'nama_mapel' (jika ada)
-- ──────────────────────────────────────────────────────────────────────────

DELIMITER $$

DROP PROCEDURE IF EXISTS sync_mapel_column$$
CREATE PROCEDURE sync_mapel_column()
BEGIN
    DECLARE col_exists INT DEFAULT 0;
    DECLARE target_col_exists INT DEFAULT 0;
    
    -- Cek apakah kolom 'nama' ada di tabel mata_pelajaran
    SELECT COUNT(*) INTO col_exists
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'mata_pelajaran'
    AND COLUMN_NAME = 'nama';
    
    -- Cek apakah kolom 'nama_mapel' sudah ada
    SELECT COUNT(*) INTO target_col_exists
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'mata_pelajaran'
    AND COLUMN_NAME = 'nama_mapel';
    
    -- Jika kolom 'nama' ada dan 'nama_mapel' belum ada, rename
    IF col_exists = 1 AND target_col_exists = 0 THEN
        ALTER TABLE mata_pelajaran CHANGE COLUMN nama nama_mapel VARCHAR(100) NOT NULL;
        SELECT 'Kolom nama berhasil direname menjadi nama_mapel' AS status;
    ELSEIF target_col_exists = 1 THEN
        SELECT 'Kolom nama_mapel sudah ada, skip rename' AS status;
    ELSE
        SELECT 'Struktur sudah benar atau tabel tidak ada' AS status;
    END IF;
END$$

DELIMITER ;

-- Jalankan procedure
CALL sync_mapel_column();

-- Hapus procedure (cleanup)
DROP PROCEDURE IF EXISTS sync_mapel_column;

-- ──────────────────────────────────────────────────────────────────────────
-- LANGKAH 3: Hapus kolom 'is_active' jika ada (tidak ada di schema resmi)
-- ──────────────────────────────────────────────────────────────────────────

DELIMITER $$

DROP PROCEDURE IF EXISTS remove_mapel_is_active$$
CREATE PROCEDURE remove_mapel_is_active()
BEGIN
    DECLARE col_exists INT DEFAULT 0;
    
    -- Cek apakah kolom 'is_active' ada
    SELECT COUNT(*) INTO col_exists
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'mata_pelajaran'
    AND COLUMN_NAME = 'is_active';
    
    -- Jika ada, hapus
    IF col_exists = 1 THEN
        ALTER TABLE mata_pelajaran DROP COLUMN is_active;
        SELECT 'Kolom is_active berhasil dihapus' AS status;
    ELSE
        SELECT 'Kolom is_active tidak ada, skip' AS status;
    END IF;
END$$

DELIMITER ;

-- Jalankan procedure
CALL remove_mapel_is_active();

-- Hapus procedure (cleanup)
DROP PROCEDURE IF EXISTS remove_mapel_is_active;

-- ──────────────────────────────────────────────────────────────────────────
-- SELESAI
-- ──────────────────────────────────────────────────────────────────────────

SELECT '✓ Migration 003 selesai - Struktur tabel mata_pelajaran sudah sesuai schema' AS result;
