-- ═══════════════════════════════════════════════════════════════════════════
-- FIX: Conditional UNIQUE constraint for pengecualian_jadwal soft delete
-- ═══════════════════════════════════════════════════════════════════════════

ALTER TABLE pengecualian_jadwal DROP INDEX unique_jadwal_tanggal;

ALTER TABLE pengecualian_jadwal 
ADD COLUMN deleted_flag INT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END
) STORED NULL COMMENT 'Used for soft-delete aware UNIQUE constraint';

ALTER TABLE pengecualian_jadwal 
ADD UNIQUE KEY unique_jadwal_tanggal_active (jadwal_id, tanggal, deleted_flag);

SELECT 'pengecualian_jadwal UNIQUE constraint fixed successfully' as status;
