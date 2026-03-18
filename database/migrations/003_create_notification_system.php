<?php

/**
 * Migration 003 - Notification System
 * Membuat tabel untuk push notifications, email queue, SMS queue, dan notification preferences
 *
 * Tables:
 * - notifications (in-app notifications)
 * - email_queue (untuk email blast)
 * - sms_queue (untuk SMS notifications)
 * - notification_preferences (user preferences)
 */

class Migration003CreateNotificationSystem
{
    private $pdo;
    private $migrations_table = 'migrations';

    public function __construct()
    {
        try {
            $this->pdo = new PDO(
                'mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4',
                getenv('DB_USER'),
                getenv('DB_PASS'),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    public function up()
    {
        try {
            echo "[Migration 003] Starting...\n";

            // ────────────────────────────────────────────────────────────────
            // 1. CREATE TABLE notifications (In-app notifications)
            // ────────────────────────────────────────────────────────────────
            echo "[1/4] Creating notifications table...\n";
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS notifications (
                    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,

                    -- Who receives this notification
                    user_id INT UNSIGNED NOT NULL,

                    -- Notification content
                    title VARCHAR(255) NOT NULL,
                    message LONGTEXT NOT NULL,
                    icon VARCHAR(255) NULL,

                    -- Source & Type
                    source_type ENUM('chat', 'pengumuman', 'absensi', 'nilai', 'spp', 'system') DEFAULT 'system',
                    source_id INT UNSIGNED NULL COMMENT 'ID of source (message_id, pengumuman_id, etc)',

                    -- Action
                    action_url VARCHAR(255) NULL COMMENT 'URL to navigate when clicked',

                    -- Status
                    is_read BOOLEAN DEFAULT FALSE,
                    read_at DATETIME NULL,

                    -- Metadata
                    priority ENUM('low', 'normal', 'high') DEFAULT 'normal',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

                    -- Soft delete
                    deleted_at DATETIME NULL,
                    deleted_by INT UNSIGNED NULL,

                    -- FK & Index
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX idx_user_read (user_id, is_read),
                    INDEX idx_created (created_at DESC),
                    INDEX idx_source (source_type, source_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // ────────────────────────────────────────────────────────────────
            // 2. CREATE TABLE email_queue (Email Blast Queue)
            // ────────────────────────────────────────────────────────────────
            echo "[2/4] Creating email_queue table...\n";
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS email_queue (
                    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,

                    -- Email details
                    to_email VARCHAR(255) NOT NULL,
                    to_name VARCHAR(255) NULL,
                    user_id INT UNSIGNED NULL COMMENT 'NULL for bulk email',

                    -- Content
                    subject VARCHAR(255) NOT NULL,
                    body LONGTEXT NOT NULL,
                    is_html BOOLEAN DEFAULT TRUE,

                    -- Source
                    source_type ENUM('pengumuman', 'password_reset', 'manual', 'system') DEFAULT 'system',
                    source_id INT UNSIGNED NULL,

                    -- Status tracking
                    status ENUM('pending', 'sent', 'failed', 'bounced') DEFAULT 'pending',
                    attempt_count INT DEFAULT 0 COMMENT 'Retry count',
                    last_error VARCHAR(255) NULL,
                    sent_at DATETIME NULL,

                    -- Timestamps
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                    -- Index
                    UNIQUE KEY uk_email_source (to_email, source_type, source_id),
                    INDEX idx_status (status),
                    INDEX idx_created (created_at),
                    INDEX idx_user (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // ────────────────────────────────────────────────────────────────
            // 3. CREATE TABLE sms_queue (SMS/WhatsApp Queue)
            // ────────────────────────────────────────────────────────────────
            echo "[3/4] Creating sms_queue table...\n";
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS sms_queue (
                    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,

                    -- Recipient
                    phone_number VARCHAR(20) NOT NULL,
                    user_id INT UNSIGNED NULL,

                    -- Message
                    message LONGTEXT NOT NULL,
                    message_type ENUM('otp', 'notification', 'reminder', 'alert') DEFAULT 'notification',

                    -- Gateway
                    gateway ENUM('twilio', 'whatsapp_business', 'manual') DEFAULT 'twilio',

                    -- Status
                    status ENUM('pending', 'sent', 'failed', 'bounced') DEFAULT 'pending',
                    external_id VARCHAR(255) NULL COMMENT 'ID from provider',
                    attempt_count INT DEFAULT 0,
                    last_error VARCHAR(255) NULL,
                    sent_at DATETIME NULL,

                    -- Metadata
                    source_type ENUM('chat', 'pengumuman', 'password_reset', 'attendance', 'system') DEFAULT 'system',
                    source_id INT UNSIGNED NULL,

                    -- Timestamps
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                    -- Index
                    UNIQUE KEY uk_phone_source (phone_number, source_type, source_id),
                    INDEX idx_status (status),
                    INDEX idx_gateway (gateway),
                    INDEX idx_created (created_at),
                    INDEX idx_user (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // ────────────────────────────────────────────────────────────────
            // 4. CREATE TABLE notification_preferences
            // ────────────────────────────────────────────────────────────────
            echo "[4/4] Creating notification_preferences table...\n";
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS notification_preferences (
                    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,

                    user_id INT UNSIGNED NOT NULL UNIQUE,

                    -- In-app notifications
                    notify_chat BOOLEAN DEFAULT TRUE,
                    notify_pengumuman BOOLEAN DEFAULT TRUE,
                    notify_nilai BOOLEAN DEFAULT TRUE,
                    notify_absensi BOOLEAN DEFAULT TRUE,
                    notify_spp BOOLEAN DEFAULT TRUE,

                    -- Email preferences
                    email_chat BOOLEAN DEFAULT FALSE,
                    email_pengumuman BOOLEAN DEFAULT TRUE,
                    email_nilai BOOLEAN DEFAULT TRUE,
                    email_absensi BOOLEAN DEFAULT FALSE,
                    email_spp BOOLEAN DEFAULT TRUE,

                    -- SMS/WhatsApp preferences
                    sms_chat BOOLEAN DEFAULT FALSE,
                    sms_pengumuman BOOLEAN DEFAULT FALSE,
                    sms_nilai BOOLEAN DEFAULT FALSE,
                    sms_absensi BOOLEAN DEFAULT TRUE,
                    sms_spp BOOLEAN DEFAULT TRUE,

                    -- Notification frequency
                    batch_email BOOLEAN DEFAULT TRUE COMMENT 'Group emails or send immediately',
                    email_frequency ENUM('immediate', 'daily', 'weekly') DEFAULT 'daily',

                    -- Quiet hours (no notifications during this time)
                    quiet_hours_enabled BOOLEAN DEFAULT FALSE,
                    quiet_hours_start TIME NULL COMMENT 'HH:MM format',
                    quiet_hours_end TIME NULL,

                    -- Metadata
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

                    -- FK & Index
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX idx_user (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Record migration
            $this->recordMigration();

            echo "\n✅ Migration 003 completed successfully!\n";
            return true;
        } catch (Exception $e) {
            echo "\n❌ Migration 003 failed: " . $e->getMessage() . "\n";
            return false;
        }
    }

    public function down()
    {
        try {
            echo "[Migration 003] Rolling back...\n";

            $tables = [
                'notification_preferences',
                'sms_queue',
                'email_queue',
                'notifications'
            ];

            foreach ($tables as $table) {
                echo "Dropping $table...\n";
                $this->pdo->exec("DROP TABLE IF EXISTS $table");
            }

            $this->pdo->prepare("
                DELETE FROM " . $this->migrations_table . "
                WHERE migration = '003_create_notification_system'
            ")->execute();

            echo "✅ Rollback completed!\n";
            return true;
        } catch (Exception $e) {
            echo "❌ Rollback failed: " . $e->getMessage() . "\n";
            return false;
        }
    }

    private function recordMigration()
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO " . $this->migrations_table . " (migration, batch)
            VALUES (:migration, :batch)
            ON DUPLICATE KEY UPDATE batch = :batch
        ");

        $batch = (int)$this->pdo->query(
            "SELECT MAX(batch) as max_batch FROM " . $this->migrations_table
        )->fetch()['max_batch'] + 1;

        $stmt->execute([
            ':migration' => '003_create_notification_system',
            ':batch' => $batch
        ]);
    }
}

// Run if executed directly
if (php_sapi_name() === 'cli') {
    $migration = new Migration003CreateNotificationSystem();
    $migration->up();
}
