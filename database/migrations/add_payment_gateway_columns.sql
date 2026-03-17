-- ═══════════════════════════════════════════════════════════════════════════
-- Migration: Add Payment Gateway columns to spp_payments
-- ═══════════════════════════════════════════════════════════════════════════

-- Check if columns exist before adding (for idempotency)
SET @dbname = DATABASE();
SET @tablename = "spp_payments";
SET @columnname = "order_id";
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
   WHERE (table_name = @tablename) 
   AND (table_schema = @dbname)
   AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  concat("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " VARCHAR(100) NULL UNIQUE")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Add snap_token column
SET @columnname = "snap_token";
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
   WHERE (table_name = @tablename) 
   AND (table_schema = @dbname)
   AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  concat("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " TEXT NULL")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Verify migration
SELECT 'Migration completed' as status;
SELECT COUNT(*) as total_columns FROM INFORMATION_SCHEMA.COLUMNS 
WHERE table_name = 'spp_payments' AND table_schema = DATABASE();
