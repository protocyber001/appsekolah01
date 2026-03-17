-- ═══════════════════════════════════════════════════════════════════════════
-- FIX: Conditional UNIQUE constraint for hari_libur soft delete
-- ═══════════════════════════════════════════════════════════════════════════
-- Problem: MySQL UNIQUE constraints apply to ALL rows, including soft-deleted
-- Solution: Create a generated column that is NULL for deleted records,
--           then create UNIQUE constraint on (tahun_ajaran_id, tanggal, deleted_flag)
-- ═══════════════════════════════════════════════════════════════════════════

-- Step 1: Drop the old UNIQUE constraint
ALTER TABLE hari_libur DROP INDEX unique_tanggal_ta;

-- Step 2: Add generated column for conditional uniqueness
-- This column will be NULL when deleted_at IS NOT NULL, allowing multiple deleted records
ALTER TABLE hari_libur 
ADD COLUMN deleted_flag INT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END
) STORED NULL COMMENT 'Used for soft-delete aware UNIQUE constraint';

-- Step 3: Create new UNIQUE constraint that only applies to non-deleted records
-- This constraint allows multiple deleted records but prevents duplicate active records
ALTER TABLE hari_libur 
ADD UNIQUE KEY unique_tanggal_ta_active (tahun_ajaran_id, tanggal, deleted_flag);

-- Step 4: Verify the constraint is working
-- These should succeed:
-- - Adding a holiday on a date with no active holiday (even if deleted records exist)
-- - Multiple deleted holidays on the same date

-- These should fail:
-- - Adding a holiday on a date with an already active holiday

SELECT 'hari_libur UNIQUE constraint fixed successfully' as status;
