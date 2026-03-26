<?php
/**
 * Migration: Create notifications table
 * Path: database/migrations/003_notifications.php
 */

$pdo = new PDO(
    'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
    'root',
    'Dvqfgjv9aWnkxxt'
);

try {
    echo "[Migration 003] Creating notifications table...\n";
    
    // 1. Create notifications table
    echo "✓ Creating notifications table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            type ENUM('new_forum', 'new_comment', 'reply_comment') NOT NULL COMMENT 'Notification type',
            title VARCHAR(255) NOT NULL,
            message TEXT,
            forum_id INT UNSIGNED,
            comment_id INT UNSIGNED,
            created_by INT UNSIGNED NOT NULL,
            read_at DATETIME NULL DEFAULT NULL COMMENT 'When user viewed notification',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (forum_id) REFERENCES forum_diskusi(id) ON DELETE SET NULL,
            FOREIGN KEY (comment_id) REFERENCES forum_komentar(id) ON DELETE SET NULL,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
            
            INDEX idx_user_id (user_id),
            INDEX idx_read_at (read_at),
            INDEX idx_created_at (created_at),
            INDEX idx_type (type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    echo "\n✅ Migration 003 completed successfully!\n";
    echo "Summary:\n";
    echo "  - Created: notifications table\n";
    echo "  - Columns: id, user_id, type, title, message, forum_id, comment_id, created_by, read_at, created_at\n";
    echo "  - Types: new_forum, new_comment, reply_comment\n";
    
} catch (Exception $e) {
    // Ignore if table already exists
    if (strpos($e->getMessage(), 'already exists') !== false) {
        echo "✓ Notifications table already exists\n";
    } else {
        echo "❌ Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
