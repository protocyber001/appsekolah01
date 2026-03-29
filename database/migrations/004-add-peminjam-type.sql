-- ============================================================================
-- MIGRATION 004: Add peminjam_type to Peminjaman Table
-- ============================================================================
-- Add peminjam_type column to support both siswa and guru as borrowers
-- ============================================================================

ALTER TABLE peminjaman 
ADD COLUMN peminjam_type ENUM('siswa', 'guru') NOT NULL DEFAULT 'siswa' AFTER peminjam_id;
