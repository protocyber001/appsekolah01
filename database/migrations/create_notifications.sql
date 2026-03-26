-- Create notifications table directly
-- Run: mysql -h localhost -u root -pDvqfgjv9aWnkxxt sekolah_db < create_notifications.sql

CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    message LONGTEXT,
    icon VARCHAR(255) NULL,
    source_type ENUM('chat', 'pengumuman', 'absensi', 'nilai', 'spp', 'forum', 'system') DEFAULT 'system',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verify table was created
SHOW TABLES LIKE 'notifications';
SHOW COLUMNS FROM notifications;

-- Show count
SELECT COUNT(*) as notification_count FROM notifications;
