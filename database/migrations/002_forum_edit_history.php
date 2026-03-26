<?php
/**
 * Migration: Add edit history tracking to forum_komentar
 * Path: database/migrations/002_forum_edit_history.php
 */

$pdo = new PDO(
    'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
    'root',
    'Dvqfgjv9aWnkxxt'
);

try {
    echo "[Migration 002] Adding edit history tracking to forum_komentar...\n";
    
    // 1. Add edit_history column (JSON) - stores array of {konten, edited_at, edited_by}
    echo "✓ Adding edit_history column...\n";
    $pdo->exec("
        ALTER TABLE forum_komentar
        ADD COLUMN edit_history JSON NULL COMMENT 'Array of {konten, edited_at, edited_by} - tracks all edits'
        AFTER konten
    ");
    
    // 2. Add index for checking if comment has replies (for delete permission) - skip if exists
    echo "✓ Checking parent_id index...\n";
    try {
        $pdo->exec("
            ALTER TABLE forum_komentar
            ADD INDEX idx_parent_id (parent_id)
        ");
        echo "  - Index created\n";
    } catch (Exception $indexErr) {
        echo "  - Index already exists (skipped)\n";
    }
    
    // 3. Populate initial null edit_history with empty array
    echo "✓ Initializing edit_history to empty array...\n";
    $pdo->exec("
        UPDATE forum_komentar
        SET edit_history = JSON_ARRAY()
        WHERE edit_history IS NULL
    ");
    
    echo "\n✅ Migration 002 completed successfully!\n";
    echo "Summary:\n";
    echo "  - Added: edit_history (JSON) column\n";
    echo "  - Added: idx_parent_id index\n";
    echo "  - Initialized: All edit_history to []\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
