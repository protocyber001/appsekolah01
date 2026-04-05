<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Migration 003 - Create Email Agent System
 * ═══════════════════════════════════════════════════════════════════════════
 * Membuat tabel untuk sistem email internal (pengganti Gmail)
 * ═══════════════════════════════════════════════════════════════════════════
 */

class Migration_003_CreateEmailSystem
{
    public function up(PDO $pdo): bool
    {
        try {
            // Tabel untuk menyimpan email yang dikirim dan diterima
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS emails (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    from_user_id INT UNSIGNED NOT NULL,
                    to_user_id INT UNSIGNED NOT NULL,
                    subject VARCHAR(255) NOT NULL,
                    body LONGTEXT NOT NULL,
                    is_read TINYINT(1) DEFAULT 0,
                    is_archived TINYINT(1) DEFAULT 0,
                    is_starred TINYINT(1) DEFAULT 0,
                    attachment_path VARCHAR(255) NULL,
                    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    read_at DATETIME NULL,
                    deleted_at DATETIME NULL,
                    deleted_by INT UNSIGNED NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    
                    INDEX idx_from_user (from_user_id),
                    INDEX idx_to_user (to_user_id),
                    INDEX idx_is_read (is_read),
                    INDEX idx_sent_at (sent_at),
                    INDEX idx_deleted_at (deleted_at),
                    
                    CONSTRAINT fk_emails_from_user FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE CASCADE,
                    CONSTRAINT fk_emails_to_user FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Tabel untuk menyimpan draft email
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS email_drafts (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id INT UNSIGNED NOT NULL,
                    to_user_id INT UNSIGNED NULL,
                    subject VARCHAR(255),
                    body LONGTEXT,
                    saved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    deleted_at DATETIME NULL,
                    deleted_by INT UNSIGNED NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    
                    INDEX idx_user_id (user_id),
                    INDEX idx_saved_at (saved_at),
                    
                    CONSTRAINT fk_email_drafts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    CONSTRAINT fk_email_drafts_to_user FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Tabel untuk menyimpan template email
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS email_templates (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL UNIQUE,
                    subject VARCHAR(255) NOT NULL,
                    body LONGTEXT NOT NULL,
                    category VARCHAR(100),
                    description TEXT,
                    is_active TINYINT(1) DEFAULT 1,
                    created_by INT UNSIGNED,
                    deleted_at DATETIME NULL,
                    deleted_by INT UNSIGNED NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    
                    INDEX idx_category (category),
                    INDEX idx_is_active (is_active),
                    
                    CONSTRAINT fk_email_templates_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Tabel untuk menyimpan email verification tokens
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS email_verifications (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    user_id INT UNSIGNED NOT NULL,
                    email VARCHAR(255) NOT NULL,
                    token VARCHAR(255) NOT NULL UNIQUE,
                    is_verified TINYINT(1) DEFAULT 0,
                    verified_at DATETIME NULL,
                    expires_at DATETIME NOT NULL,
                    deleted_at DATETIME NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    
                    INDEX idx_user_id (user_id),
                    INDEX idx_email (email),
                    INDEX idx_token (token),
                    INDEX idx_is_verified (is_verified),
                    INDEX idx_expires_at (expires_at),
                    
                    CONSTRAINT fk_email_verifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            // Tabel untuk menyimpan log pengiriman email (untuk tracking/debug)
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS email_logs (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    email_id INT UNSIGNED NULL,
                    from_user_id INT UNSIGNED NOT NULL,
                    to_email VARCHAR(255) NOT NULL,
                    subject VARCHAR(255),
                    status ENUM('pending', 'sent', 'failed', 'bounced') DEFAULT 'pending',
                    error_message TEXT NULL,
                    attempt_count INT DEFAULT 0,
                    last_attempt_at DATETIME NULL,
                    deleted_at DATETIME NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    
                    INDEX idx_status (status),
                    INDEX idx_from_user (from_user_id),
                    INDEX idx_created_at (created_at),
                    
                    CONSTRAINT fk_email_logs_email FOREIGN KEY (email_id) REFERENCES emails(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");

            echo "[✓] Migration 003 berhasil: Sistem Email Agent dibuat\n";
            return true;
        } catch (PDOException $e) {
            echo "[✗] Error Migration 003: " . $e->getMessage() . "\n";
            return false;
        }
    }

    public function down(PDO $pdo): bool
    {
        try {
            $pdo->exec("DROP TABLE IF EXISTS email_logs");
            $pdo->exec("DROP TABLE IF EXISTS email_verifications");
            $pdo->exec("DROP TABLE IF EXISTS email_templates");
            $pdo->exec("DROP TABLE IF EXISTS email_drafts");
            $pdo->exec("DROP TABLE IF EXISTS emails");

            echo "[✓] Migration 003 rollback berhasil\n";
            return true;
        } catch (PDOException $e) {
            echo "[✗] Error rollback Migration 003: " . $e->getMessage() . "\n";
            return false;
        }
    }
}

// Auto-run migration
if (php_sapi_name() === 'cli' || basename($_SERVER['PHP_SELF']) === 'run_migration.php') {
    // Create direct PDO connection (same pattern as other migrations)
    $pdo = new PDO(
        'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
        'root',
        'Dvqfgjv9aWnkxxt'
    );
    
    $migration = new Migration_003_CreateEmailSystem();
    
    if (isset($argv[1]) && $argv[1] === 'down') {
        $migration->down($pdo);
    } else {
        $migration->up($pdo);
    }
}
