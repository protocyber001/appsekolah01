-- ═══════════════════════════════════════════════════════════════════════════
-- Migration: Fix Foreign Key guru_mapel → mapel
-- ═══════════════════════════════════════════════════════════════════════════
-- TUJUAN:
--   Memperbaiki foreign key di tabel guru_mapel agar menunjuk ke tabel 'mapel'
--   (bukan 'mata_pelajaran'), sesuai dengan implementasi MapelModel
-- 
-- MASALAH:
--   - Code menggunakan tabel 'mapel' dengan kolom: kode, nama, deskripsi, is_active
--   - Schema lama menggunakan 'mata_pelajaran' dengan kolom: kode_mapel, nama_mapel
--   - guru_mapel FK masih menunjuk ke mata_pelajaran → error saat insert
-- 
-- SOLUSI:
--   1. Drop FK lama di guru_mapel
--   2. Rename/migrate mata_pelajaran → mapel (bila ada)
--   3. Sesuaikan struktur kolom
--   4. Buat FK baru yang menunjuk ke mapel
-- ═══════════════════════════════════════════════════════════════════════════

USE sekolah_db;

-- ──────────────────────────────────────────────────────────────────────────
-- STEP 1: Drop foreign key constraint lama di guru_mapel
-- ──────────────────────────────────────────────────────────────────────────

-- Cek nama constraint
SELECT CONSTRAINT_NAME, TABLE_NAME, REFERENCED_TABLE_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'sekolah_db'
AND TABLE_NAME = 'guru_mapel'
AND REFERENCED_TABLE_NAME IS NOT NULL;

-- Drop FK yang menunjuk ke mata_pelajaran (jika ada)
SET @drop_fk = (
    SELECT CONCAT('ALTER TABLE guru_mapel DROP FOREIGN KEY ', CONSTRAINT_NAME, ';')
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'guru_mapel'
    AND REFERENCED_TABLE_NAME = 'mata_pelajaran'
    LIMIT 1
);

SET @drop_fk = IFNULL(@drop_fk, 'SELECT "No FK to mata_pelajaran found" AS status;');
PREPARE stmt FROM @drop_fk;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ──────────────────────────────────────────────────────────────────────────
-- STEP 2: Cek apakah tabel 'mapel' sudah ada dengan struktur yang benar
-- ──────────────────────────────────────────────────────────────────────────

-- Jika tabel mapel belum ada, buat dari mata_pelajaran (migrate data)
CREATE TABLE IF NOT EXISTS mapel (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(10) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    deskripsi VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL,
    deleted_by INT UNSIGNED NULL DEFAULT NULL,
    INDEX idx_deleted_at (deleted_at),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ──────────────────────────────────────────────────────────────────────────
-- STEP 3: Migrate data dari mata_pelajaran ke mapel (jika ada)
-- ──────────────────────────────────────────────────────────────────────────

INSERT IGNORE INTO mapel (id, kode, nama, created_at, updated_at)
SELECT 
    id,
    IFNULL(kode_mapel, SUBSTRING(nama_mapel, 1, 10)) as kode,
    nama_mapel as nama,
    created_at,
    updated_at
FROM mata_pelajaran
WHERE EXISTS (
    SELECT 1 FROM information_schema.TABLES 
    WHERE TABLE_SCHEMA = 'sekolah_db' 
    AND TABLE_NAME = 'mata_pelajaran'
);

-- ──────────────────────────────────────────────────────────────────────────
-- STEP 4: Buat foreign key baru di guru_mapel → mapel
-- ──────────────────────────────────────────────────────────────────────────

-- Drop semua FK lama (ignore error jika tidak ada)
SET FOREIGN_KEY_CHECKS = 0;

-- Drop FK via query dinamis
SET @drop_fk1 = (
    SELECT CONCAT('ALTER TABLE guru_mapel DROP FOREIGN KEY ', CONSTRAINT_NAME, ';')
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'guru_mapel'
    AND COLUMN_NAME = 'mapel_id'
    AND REFERENCED_TABLE_NAME IS NOT NULL
    LIMIT 1
);

-- Jalankan jika ada
SET @drop_fk1 = IFNULL(@drop_fk1, 'SELECT "No existing FK on guru_mapel.mapel_id" AS info;');
PREPARE stmt FROM @drop_fk1;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET FOREIGN_KEY_CHECKS = 1;

-- Buat FK baru
ALTER TABLE guru_mapel 
ADD CONSTRAINT fk_guru_mapel_mapel 
FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE CASCADE;

-- ──────────────────────────────────────────────────────────────────────────
-- STEP 5: Update foreign key di jadwal_pelajaran juga (jika ada)
-- ──────────────────────────────────────────────────────────────────────────

SET FOREIGN_KEY_CHECKS = 0;

-- Drop FK lama di jadwal_pelajaran
SET @drop_fk_jadwal = (
    SELECT CONCAT('ALTER TABLE jadwal_pelajaran DROP FOREIGN KEY ', CONSTRAINT_NAME, ';')
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = 'sekolah_db'
    AND TABLE_NAME = 'jadwal_pelajaran'
    AND COLUMN_NAME = 'mapel_id'
    AND REFERENCED_TABLE_NAME IS NOT NULL
    LIMIT 1
);

SET @drop_fk_jadwal = IFNULL(@drop_fk_jadwal, 'SELECT "No FK jadwal to mata_pelajaran" AS status;');
PREPARE stmt2 FROM @drop_fk_jadwal;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

SET FOREIGN_KEY_CHECKS = 1;

-- Buat FK baru di jadwal_pelajaran
ALTER TABLE jadwal_pelajaran 
ADD CONSTRAINT fk_jadwal_mapel 
FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE RESTRICT;

-- ──────────────────────────────────────────────────────────────────────────
-- STEP 6: Verif ikasi hasil
-- ──────────────────────────────────────────────────────────────────────────

SELECT 
    'Migration completed!' AS status,
    (SELECT COUNT(*) FROM mapel) AS total_mapel,
    (SELECT COUNT(*) FROM guru_mapel) AS total_guru_mapel;

-- Tampilkan FK yang baru
SELECT 
    TABLE_NAME,
    COLUMN_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'sekolah_db'
AND (TABLE_NAME = 'guru_mapel' OR TABLE_NAME = 'jadwal_pelajaran')
AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME, COLUMN_NAME;
