<?php

/**
 * MIGRATION: Create broadcast_audit_log table
 * 
 * Run: php database/migrations/003_create_broadcast_audit_log.php
 */

try {
    $pdo = new PDO(
        'mysql:host=localhost;port=3306;charset=utf8mb4',
        'root',
        'Dvqfgjv9aWnkxxt'
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS sekolah_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Select database
    $pdo->exec("USE sekolah_db");

    echo "═══════════════════════════════════════════════════════════════\n";
    echo "MIGRATION: Create broadcast_audit_log Table\n";
    echo "═══════════════════════════════════════════════════════════════\n\n";

    // Check if table already exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'broadcast_audit_log'");
    if ($stmt->rowCount() > 0) {
        echo "⚠️  Table already exists. Skipping creation.\n";
        exit(0);
    }

    // Create broadcast_audit_log table
    $pdo->exec("
        CREATE TABLE broadcast_audit_log (
            id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
            
            -- Who did this
            user_id INT UNSIGNED,
            
            -- What type of broadcast
            broadcast_type ENUM('pengumuman', 'group_message', 'email', 'sms') NOT NULL,
            
            -- What was broadcast
            broadcast_id INT UNSIGNED COMMENT 'ID dari pengumuman atau conversation',
            message_id INT UNSIGNED COMMENT 'ID dari message (untuk group chat)',
            queue_id INT UNSIGNED COMMENT 'ID dari email/sms_queue',
            
            -- What action
            action ENUM('create', 'publish', 'send', 'send_email', 'send_sms', 'edit', 'delete', 'delivery') NOT NULL,
            
            -- How it was sent
            channel VARCHAR(50) COMMENT 'multi, chat, email, sms',
            
            -- Delivery info
            delivery_status ENUM('queued', 'sent', 'failed', 'bounced', 'delivered') DEFAULT NULL,
            delivery_recipient VARCHAR(255) COMMENT 'Email atau nomor HP penerima',
            delivery_error TEXT COMMENT 'Error message jika gagal',
            
            -- Recipients
            recipient_ids LONGTEXT COMMENT 'JSON array of user IDs',
            recipient_count INT UNSIGNED DEFAULT 0,
            
            -- Additional info
            details LONGTEXT COMMENT 'JSON string dengan detail tambahan',
            
            -- Timestamps
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- Indexes
            KEY idx_user_id (user_id),
            KEY idx_broadcast_type (broadcast_type),
            KEY idx_action (action),
            KEY idx_broadcast_id (broadcast_id),
            KEY idx_created_at (created_at),
            KEY idx_search (broadcast_type, action, created_at),
            
            CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    echo "✅ Table created successfully!\n\n";

    // Verify table
    $stmt = $pdo->query("DESCRIBE broadcast_audit_log");
    echo "Table Structure:\n";
    echo str_repeat("-", 60) . "\n";
    foreach ($stmt as $col) {
        echo sprintf(
            "%-20s | %-20s | %s\n",
            $col['Field'],
            $col['Type'],
            $col['Null'] === 'YES' ? 'NULL' : 'NOT NULL'
        );
    }
    echo "\n";

    // Check indexes
    $stmt = $pdo->query("SHOW INDEXES FROM broadcast_audit_log");
    echo "Indexes:\n";
    echo str_repeat("-", 60) . "\n";
    $indexes = [];
    foreach ($stmt as $idx) {
        $key = $idx['Key_name'];
        if (!isset($indexes[$key])) {
            $indexes[$key] = [];
        }
        $indexes[$key][] = $idx['Column_name'];
    }
    foreach ($indexes as $name => $cols) {
        echo "- " . $name . ": " . implode(", ", $cols) . "\n";
    }
    echo "\n";

    echo "═══════════════════════════════════════════════════════════════\n";
    echo "✅ Migration completed successfully!\n";
    echo "═══════════════════════════════════════════════════════════════\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
