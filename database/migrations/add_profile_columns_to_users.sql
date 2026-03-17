/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Migration: Add Profile Fields to Users Table
 * ═══════════════════════════════════════════════════════════════════════════
 * Adds: foto, alamat_lengkap, nomor_telp to centralize user profile data
 * ═══════════════════════════════════════════════════════════════════════════
 */

-- Add columns to users table
ALTER TABLE users ADD COLUMN foto VARCHAR(255) NULL DEFAULT NULL COMMENT 'Path to profile photo' AFTER is_active;
ALTER TABLE users ADD COLUMN alamat_lengkap TEXT NULL DEFAULT NULL COMMENT 'Full address for profile' AFTER foto;
ALTER TABLE users ADD COLUMN nomor_telp VARCHAR(20) NULL DEFAULT NULL COMMENT 'Phone number' AFTER alamat_lengkap;

-- Add indexes for faster queries
ALTER TABLE users ADD INDEX idx_foto (foto);

-- Success marker
SELECT 'Migration: add_profile_columns_to_users.sql — COMPLETED' AS status;
