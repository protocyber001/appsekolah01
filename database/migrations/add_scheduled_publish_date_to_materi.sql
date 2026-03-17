-- Migration: Add scheduled_publish_date to materi table
-- This allows materials to be scheduled for publication instead of being immediately available

ALTER TABLE materi ADD COLUMN IF NOT EXISTS scheduled_publish_date DATETIME NULL AFTER is_published
COMMENT 'Schedule when this material becomes visible to students';

-- Add index for scheduled materials lookups
ALTER TABLE materi ADD INDEX IF NOT EXISTS idx_scheduled_publish_date (scheduled_publish_date);

-- Update is_published logic: material is published if is_published=1 AND (scheduled_publish_date IS NULL OR scheduled_publish_date <= NOW())
