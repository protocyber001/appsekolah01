<?php

// Direct database connection test
try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=sekolah_db;charset=utf8mb4',
        'root',
        'Dvqfgjv9aWnkxxt',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    echo "✓ Database connected\n";

    // Run CREATE TABLE statements
    echo "\n[1/4] Creating notifications table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notifications (
            id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            message LONGTEXT NOT NULL,
            icon VARCHAR(255) NULL,
            source_type ENUM('chat', 'pengumuman', 'absensi', 'nilai', 'spp', 'system') DEFAULT 'system',
            source_id INT UNSIGNED NULL,
            action_url VARCHAR(255) NULL,
            is_read BOOLEAN DEFAULT FALSE,
            read_at DATETIME NULL,
            priority ENUM('low', 'normal', 'high') DEFAULT 'normal',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL,
            deleted_by INT UNSIGNED NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_read (user_id, is_read),
            INDEX idx_created (created_at DESC),
            INDEX idx_source (source_type, source_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ notifications table created\n";

    echo "[2/4] Creating email_queue table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS email_queue (
            id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
            to_email VARCHAR(255) NOT NULL,
            to_name VARCHAR(255) NULL,
            user_id INT UNSIGNED NULL,
            subject VARCHAR(255) NOT NULL,
            body LONGTEXT NOT NULL,
            is_html BOOLEAN DEFAULT TRUE,
            source_type ENUM('pengumuman', 'password_reset', 'manual', 'system') DEFAULT 'system',
            source_id INT UNSIGNED NULL,
            status ENUM('pending', 'sent', 'failed', 'bounced') DEFAULT 'pending',
            attempt_count INT DEFAULT 0,
            last_error VARCHAR(255) NULL,
            sent_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_email_source (to_email, source_type, source_id),
            INDEX idx_status (status),
            INDEX idx_created (created_at),
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ email_queue table created\n";

    echo "[3/4] Creating sms_queue table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sms_queue (
            id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
            phone_number VARCHAR(20) NOT NULL,
            user_id INT UNSIGNED NULL,
            message LONGTEXT NOT NULL,
            message_type ENUM('otp', 'notification', 'reminder', 'alert') DEFAULT 'notification',
            gateway ENUM('twilio', 'whatsapp_business', 'manual') DEFAULT 'twilio',
            status ENUM('pending', 'sent', 'failed', 'bounced') DEFAULT 'pending',
            external_id VARCHAR(255) NULL,
            attempt_count INT DEFAULT 0,
            last_error VARCHAR(255) NULL,
            sent_at DATETIME NULL,
            source_type ENUM('chat', 'pengumuman', 'password_reset', 'attendance', 'system') DEFAULT 'system',
            source_id INT UNSIGNED NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uk_phone_source (phone_number, source_type, source_id),
            INDEX idx_status (status),
            INDEX idx_gateway (gateway),
            INDEX idx_created (created_at),
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ sms_queue table created\n";

    echo "[4/4] Creating notification_preferences table...\n";
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notification_preferences (
            id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL UNIQUE,
            notify_chat BOOLEAN DEFAULT TRUE,
            notify_pengumuman BOOLEAN DEFAULT TRUE,
            notify_nilai BOOLEAN DEFAULT TRUE,
            notify_absensi BOOLEAN DEFAULT TRUE,
            notify_spp BOOLEAN DEFAULT TRUE,
            email_chat BOOLEAN DEFAULT FALSE,
            email_pengumuman BOOLEAN DEFAULT TRUE,
            email_nilai BOOLEAN DEFAULT TRUE,
            email_absensi BOOLEAN DEFAULT FALSE,
            email_spp BOOLEAN DEFAULT TRUE,
            sms_chat BOOLEAN DEFAULT FALSE,
            sms_pengumuman BOOLEAN DEFAULT FALSE,
            sms_nilai BOOLEAN DEFAULT FALSE,
            sms_absensi BOOLEAN DEFAULT TRUE,
            sms_spp BOOLEAN DEFAULT TRUE,
            batch_email BOOLEAN DEFAULT TRUE,
            email_frequency ENUM('immediate', 'daily', 'weekly') DEFAULT 'daily',
            quiet_hours_enabled BOOLEAN DEFAULT FALSE,
            quiet_hours_start TIME NULL,
            quiet_hours_end TIME NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ notification_preferences table created\n";

    echo "\n✅ Migration 003 completed successfully!\n";
    echo "\nTables created:\n";
    echo "  - notifications (for in-app push notifications)\n";
    echo "  - email_queue (for email blast queue)\n";
    echo "  - sms_queue (for SMS/WhatsApp queue)\n";
    echo "  - notification_preferences (for user preferences)\n";

} catch (Exception $e) {
    echo "❌ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
