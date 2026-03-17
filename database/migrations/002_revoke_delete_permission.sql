-- ═══════════════════════════════════════════════════════════════════════════
-- Migration: Revoke DELETE Permission dari User Database Aplikasi
-- ═══════════════════════════════════════════════════════════════════════════
-- Tanggal: 2026-02-21
-- Deskripsi: Menghapus hak DELETE dari user sekolah_user sesuai Section 8
--            User hanya punya hak SELECT, INSERT, UPDATE — tanpa DELETE
--            DELETE hanya boleh dilakukan oleh user terpisah (sekolah_purge)
--            untuk script purge otomatis
-- ═══════════════════════════════════════════════════════════════════════════

-- ── 1. REVOKE DELETE dari sekolah_user ──────────────────────────────────────
-- Hapus semua privilege lama dan grant ulang hanya CRU (tanpa D)

-- Drop existing grants (jika ada)
REVOKE ALL PRIVILEGES ON db_sekolah.* FROM 'sekolah_user'@'localhost';

-- Grant hanya SELECT, INSERT, UPDATE (tanpa DELETE)
GRANT SELECT, INSERT, UPDATE ON db_sekolah.* TO 'sekolah_user'@'localhost';

-- ── 2. BUAT USER KHUSUS UNTUK PURGE (opsional) ──────────────────────────────
-- User ini HANYA digunakan oleh script purge otomatis
-- JANGAN digunakan oleh aplikasi web

-- Drop user lama jika ada
DROP USER IF EXISTS 'sekolah_purge'@'localhost';

-- Buat user baru
CREATE USER 'sekolah_purge'@'localhost' IDENTIFIED BY 'PurgePass_2024!';

-- Grant hanya SELECT dan DELETE (untuk script purge)
GRANT SELECT, DELETE ON db_sekolah.* TO 'sekolah_purge'@'localhost';

-- ── 3. FLUSH PRIVILEGES ──────────────────────────────────────────────────────
FLUSH PRIVILEGES;

-- ═══════════════════════════════════════════════════════════════════════════
-- Selesai
-- ═══════════════════════════════════════════════════════════════════════════
-- CARA JALANKAN:
--   mysql -u root -p < database/migrations/002_revoke_delete_permission.sql
-- 
-- ATAU via phpMyAdmin (harus login sebagai root):
--   1. Buka phpMyAdmin
--   2. Tab SQL (tanpa memilih database)
--   3. Copy-paste isi file ini
--   4. Klik Go
-- 
-- VERIFIKASI:
--   SHOW GRANTS FOR 'sekolah_user'@'localhost';
--   -- Harus tampil: GRANT SELECT, INSERT, UPDATE ON `db_sekolah`.*
--   -- TIDAK ada DELETE
-- 
--   SHOW GRANTS FOR 'sekolah_purge'@'localhost';
--   -- Harus tampil: GRANT SELECT, DELETE ON `db_sekolah`.*
-- ═══════════════════════════════════════════════════════════════════════════

-- ═══════════════════════════════════════════════════════════════════════════
-- CATATAN PENTING:
-- ═══════════════════════════════════════════════════════════════════════════
-- 1. Setelah migration ini, semua query DELETE akan GAGAL jika dijalankan
--    oleh aplikasi menggunakan user sekolah_user
-- 
-- 2. Aplikasi WAJIB menggunakan Soft Delete (UPDATE deleted_at = NOW())
--    untuk menandai data sebagai terhapus
-- 
-- 3. Hard DELETE hanya boleh dilakukan oleh:
--    - Script purge otomatis (menggunakan user sekolah_purge)
--    - Manual oleh DBA via root user
-- 
-- 4. User sekolah_purge JANGAN PERNAH digunakan di app/Config/database.php
--    Hanya untuk cron job/scheduled task purge otomatis
-- ═══════════════════════════════════════════════════════════════════════════
