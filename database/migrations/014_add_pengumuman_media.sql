-- ═══════════════════════════════════════════════════════════════════════════════
-- Migration: Add media (audio/video) columns to pengumuman
-- ─────────────────────────────────────────────────────────────────────────────
-- Menambahkan kolom untuk file audio & video pengumuman.
-- File media TIDAK disimpan di public/ — hanya nama file di DB; file fisik di
-- storage/pengumuman/media/ dan hanya bisa diakses via streaming endpoint
-- terautentikasi (GET /pengumuman/media/{id}/{type}) agar tidak bisa diunduh.
-- Idempotent: aman dijalankan berulang kali.
-- ═══════════════════════════════════════════════════════════════════════════════

SET @dbname = DATABASE();
SET @tablename = "pengumuman";

-- Tambah kolom file_audio
SET @columnname = "file_audio";
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE (table_name = @tablename)
   AND (table_schema = @dbname)
   AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  concat("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " VARCHAR(255) NULL")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Tambah kolom file_video
SET @columnname = "file_video";
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE (table_name = @tablename)
   AND (table_schema = @dbname)
   AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  concat("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " VARCHAR(255) NULL")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;
