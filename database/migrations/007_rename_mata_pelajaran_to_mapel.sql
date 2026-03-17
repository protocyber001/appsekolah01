-- ═══════════════════════════════════════════════════════════════════════════
-- Migration: Rename tabel mata_pelajaran menjadi mapel
-- ═══════════════════════════════════════════════════════════════════════════
-- TUJUAN:
--   Sesuaikan dengan naming convention di COPILOT-RULES.md
--   Tabel 'mapel' adalah nama resmi, bukan 'mata_pelajaran'
-- ═══════════════════════════════════════════════════════════════════════════

USE sekolah_db;

DELIMITER $$

DROP PROCEDURE IF EXISTS rename_mata_pelajaran_to_mapel$$
CREATE PROCEDURE rename_mata_pelajaran_to_mapel()
BEGIN
    DECLARE table_exists INT DEFAULT 0;
    DECLARE mapel_exists INT DEFAULT 0;
    
    -- Cek apakah tabel 'mata_pelajaran' ada
    SELECT COUNT(*) INTO table_exists
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'mata_pelajaran';
    
    -- Cek apakah tabel 'mapel' sudah ada
    SELECT COUNT(*) INTO mapel_exists
    FROM information_schema.TABLES
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'mapel';
    
    -- Jika 'mata_pelajaran' ada tapi 'mapel' belum ada, rename
    IF table_exists = 1 AND mapel_exists = 0 THEN
        -- Drop semua FK yang menunjuk ke mata_pelajaran
        SET FOREIGN_KEY_CHECKS = 0;
        
        -- Rename tabel
        RENAME TABLE mata_pelajaran TO mapel;
        
        -- Restore FK checks
        SET FOREIGN_KEY_CHECKS = 1;
        
        SELECT 'Tabel mata_pelajaran berhasil direname menjadi mapel' AS status;
    ELSEIF mapel_exists = 1 THEN
        SELECT 'Tabel mapel sudah ada' AS status;
    ELSEIF table_exists = 0 AND mapel_exists = 0 THEN
        SELECT 'PERHATIAN: Tabel mapel/mata_pelajaran tidak ditemukan!' AS status;
    END IF;
END$$

DELIMITER ;

-- Jalankan procedure
CALL rename_mata_pelajaran_to_mapel();

-- Cleanup
DROP PROCEDURE IF EXISTS rename_mata_pelajaran_to_mapel;

-- Verifikasi
SELECT 'Struktur tabel mapel saat ini:' AS status;
DESCRIBE mapel;
