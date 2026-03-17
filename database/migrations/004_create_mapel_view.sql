-- ═══════════════════════════════════════════════════════════════════════════
-- Migration: Buat VIEW 'mapel' sebagai alias untuk 'mata_pelajaran'
-- ═══════════════════════════════════════════════════════════════════════════
-- TUJUAN:
--   Jika database masih menggunakan tabel 'mapel' dengan kolom 'nama',
--   script ini akan membuat VIEW agar code bisa mengakses 'mata_pelajaran'
--   dengan kolom 'nama_mapel'
-- 
-- SKENARIO:
--   A. Jika tabel 'mata_pelajaran' sudah ada dengan kolom 'nama_mapel' → SKIP
--   B. Jika tabel 'mapel' ada dengan kolom 'nama' → Buat VIEW atau RENAME
-- ═══════════════════════════════════════════════════════════════════════════

USE sekolah_db;

-- Cek struktur saat ini
SELECT 
    'Checking database structure...' AS status;

-- Tampilkan tabel yang ada
SELECT TABLE_NAME, TABLE_ROWS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'sekolah_db'
AND TABLE_NAME IN ('mapel', 'mata_pelajaran');

-- Tampilkan kolom dari tabel mapel/mata_pelajaran
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'sekolah_db'
AND TABLE_NAME IN ('mapel', 'mata_pelajaran')
AND COLUMN_NAME IN ('nama', 'nama_mapel', 'kode_mapel')
ORDER BY TABLE_NAME, ORDINAL_POSITION;
