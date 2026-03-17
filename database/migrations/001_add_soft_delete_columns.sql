-- ═══════════════════════════════════════════════════════════════════════════
-- Migration: Add Soft Delete Columns
-- ═══════════════════════════════════════════════════════════════════════════
-- Tanggal: 2026-02-21
-- Deskripsi: Menambahkan kolom deleted_at dan deleted_by untuk Soft Delete
--            di semua tabel yang memerlukan fitur Soft Delete
-- ═══════════════════════════════════════════════════════════════════════════

USE db_sekolah;

-- ── TABEL USERS ──────────────────────────────────────────────────────────────
ALTER TABLE users 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
ADD INDEX idx_deleted_at (deleted_at);

-- ── TABEL SISWA ──────────────────────────────────────────────────────────────
ALTER TABLE siswa 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
ADD INDEX idx_deleted_at (deleted_at);

-- ── TABEL GURU ────────────────────────────────────────────────────────────────
ALTER TABLE guru 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
ADD INDEX idx_deleted_at (deleted_at);

-- ── TABEL KELAS ──────────────────────────────────────────────────────────────
ALTER TABLE kelas 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
ADD INDEX idx_deleted_at (deleted_at);

-- ── TABEL JADWAL ─────────────────────────────────────────────────────────────
ALTER TABLE jadwal 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
ADD INDEX idx_deleted_at (deleted_at);

-- ── TABEL NILAI ──────────────────────────────────────────────────────────────
ALTER TABLE nilai 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
ADD INDEX idx_deleted_at (deleted_at);

-- ── TABEL ABSENSI ────────────────────────────────────────────────────────────
ALTER TABLE absensi 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
ADD INDEX idx_deleted_at (deleted_at);

-- ── TABEL SPP ────────────────────────────────────────────────────────────────
ALTER TABLE spp_payments 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
ADD INDEX idx_deleted_at (deleted_at);

-- ── TABEL PENGUMUMAN ─────────────────────────────────────────────────────────
ALTER TABLE pengumuman 
ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL AFTER updated_at,
ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL AFTER deleted_at,
ADD INDEX idx_deleted_at (deleted_at);

-- ═══════════════════════════════════════════════════════════════════════════
-- Selesai — Soft Delete Ready
-- ═══════════════════════════════════════════════════════════════════════════
-- Cara jalankan migration:
--   mysql -u root -p db_sekolah < database/migrations/001_add_soft_delete_columns.sql
-- 
-- Atau via phpMyAdmin:
--   1. Buka phpMyAdmin
--   2. Pilih database db_sekolah
--   3. Tab SQL
--   4. Copy-paste isi file ini
--   5. Klik Go
-- ═══════════════════════════════════════════════════════════════════════════
