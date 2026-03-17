<?php
/**
 * Migration 002 - Chat & Messaging System
 * Membuat tabel untuk fitur komunikasi internal (pesan, conversation, notifications)
 * 
 * Tables:
 * - conversations (container for messages)
 * - conversation_members (participants tracking)
 * - messages (actual messages)
 * - message_reads (read receipts untuk group chats)
 * - blocked_users (user blocking feature)
 */

class Migration002CreateChatMessaging
{
    private $pdo;
    private $migrations_table = 'migrations';

    public function __construct()
    {
        // Koneksi database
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
            echo "[Migration 002] Starting...\n";

            // ────────────────────────────────────────────────────────────────
            // 1. CREATE TABLE conversations
            // ────────────────────────────────────────────────────────────────
            echo "[1/5] Creating conversations table...\n";
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS conversations (
                    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
                    
                    -- Type & Info
                    conversation_type ENUM('individual', 'group', 'broadcast') DEFAULT 'individual',
                    title VARCHAR(255) NULL COMMENT 'Nama group (null untuk individual)',
                    description LONGTEXT NULL,
                    
                    -- Metadata
                    created_by INT UNSIGNED NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    
                    -- Soft delete
                    deleted_at DATETIME NULL,
                    deleted_by INT UNSIGNED NULL,
                    
                    -- FK & Index
                    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
                    INDEX idx_type_created (conversation_type, created_at),
                    INDEX idx_created_by (created_by),
                    INDEX idx_deleted_at (deleted_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            echo "✓ conversations table created\n";

            // ────────────────────────────────────────────────────────────────
            // 2. CREATE TABLE conversation_members
            // ────────────────────────────────────────────────────────────────
            echo "[2/5] Creating conversation_members table...\n";
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS conversation_members (
                    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
                    
                    -- References
                    conversation_id INT UNSIGNED NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    
                    -- Member metadata
                    role ENUM('owner', 'moderator', 'member') DEFAULT 'member',
                    is_muted BOOLEAN DEFAULT FALSE COMMENT 'User mute notif dari conversation ini',
                    last_read_message_id INT UNSIGNED NULL,
                    last_read_at TIMESTAMP NULL,
                    
                    -- Timestamps
                    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    left_at TIMESTAMP NULL COMMENT 'Kapan keluar grup (null = masih member)',
                    
                    -- Soft delete
                    deleted_at DATETIME NULL,
                    
                    -- Constraint & Index
                    UNIQUE KEY uk_conversation_user (conversation_id, user_id),
                    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (last_read_message_id) REFERENCES messages(id) ON DELETE SET NULL,
                    INDEX idx_user_id (user_id),
                    INDEX idx_last_read (user_id, last_read_at),
                    INDEX idx_left_at (left_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            echo "✓ conversation_members table created\n";

            // ────────────────────────────────────────────────────────────────
            // 3. CREATE TABLE messages
            // ────────────────────────────────────────────────────────────────
            echo "[3/5] Creating messages table...\n";
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS messages (
                    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
                    
                    -- References
                    conversation_id INT UNSIGNED NOT NULL,
                    sender_id INT UNSIGNED NOT NULL,
                    reply_to_message_id INT UNSIGNED NULL COMMENT 'Untuk reply/thread',
                    
                    -- Content
                    message_text LONGTEXT NOT NULL,
                    attachment_path VARCHAR(255) NULL,
                    attachment_mime_type VARCHAR(50) NULL,
                    attachment_size INT UNSIGNED NULL COMMENT 'Ukuran file dalam bytes',
                    
                    -- Metadata
                    is_read BOOLEAN DEFAULT FALSE,
                    read_by_count INT UNSIGNED DEFAULT 0,
                    
                    -- Timestamps
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    edited_at TIMESTAMP NULL,
                    
                    -- Soft delete
                    deleted_at DATETIME NULL,
                    deleted_by INT UNSIGNED NULL,
                    
                    -- Constraint & Index
                    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
                    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (reply_to_message_id) REFERENCES messages(id) ON DELETE SET NULL,
                    FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
                    INDEX idx_conversation_created (conversation_id, created_at),
                    INDEX idx_sender_id (sender_id),
                    INDEX idx_is_read (conversation_id, is_read),
                    INDEX idx_deleted_at (deleted_at),
                    FULLTEXT INDEX ft_message (message_text)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            echo "✓ messages table created\n";

            // ────────────────────────────────────────────────────────────────
            // 4. CREATE TABLE message_reads
            // ────────────────────────────────────────────────────────────────
            echo "[4/5] Creating message_reads table...\n";
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS message_reads (
                    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
                    
                    -- References
                    message_id INT UNSIGNED NOT NULL,
                    user_id INT UNSIGNED NOT NULL,
                    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    
                    -- Constraint & Index
                    UNIQUE KEY uk_msg_user (message_id, user_id),
                    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX idx_user_id (user_id),
                    INDEX idx_message_id (message_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            echo "✓ message_reads table created\n";

            // ────────────────────────────────────────────────────────────────
            // 5. CREATE TABLE blocked_users
            // ────────────────────────────────────────────────────────────────
            echo "[5/5] Creating blocked_users table...\n";
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS blocked_users (
                    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
                    
                    -- References
                    blocker_id INT UNSIGNED NOT NULL COMMENT 'User yang block',
                    blocked_id INT UNSIGNED NOT NULL COMMENT 'User yang di-block',
                    reason TEXT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    
                    -- Constraint & Index
                    UNIQUE KEY uk_blocker_blocked (blocker_id, blocked_id),
                    FOREIGN KEY (blocker_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (blocked_id) REFERENCES users(id) ON DELETE CASCADE,
                    INDEX idx_blocked_id (blocked_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
            echo "✓ blocked_users table created\n";

            // ────────────────────────────────────────────────────────────────
            // 6. Alter users table - tambah notification preferences
            // ────────────────────────────────────────────────────────────────
            echo "[ALTER] Updating users table...\n";
            
            // Add columns jika belum ada
            $columns = $this->pdo->query("SHOW COLUMNS FROM users")->fetchAll();
            $columnNames = array_column($columns, 'Field');
            
            if (!in_array('last_activity_at', $columnNames)) {
                $this->pdo->exec("ALTER TABLE users ADD COLUMN last_activity_at TIMESTAMP NULL");
                echo "✓ Added last_activity_at to users\n";
            }

            // ────────────────────────────────────────────────────────────────
            // 7. Record migration
            // ────────────────────────────────────────────────────────────────
            $this->recordMigration('002_create_chat_messaging');

            echo "\n✅ [Migration 002] Completed successfully!\n";
            return true;

        } catch (Exception $e) {
            echo "\n❌ [Migration 002] Failed: " . $e->getMessage() . "\n";
            return false;
        }
    }

    public function down()
    {
        try {
            echo "[Migration 002] Rolling back...\n";
            
            $this->pdo->exec("DROP TABLE IF EXISTS blocked_users");
            $this->pdo->exec("DROP TABLE IF EXISTS message_reads");
            $this->pdo->exec("DROP TABLE IF EXISTS messages");
            $this->pdo->exec("DROP TABLE IF EXISTS conversation_members");
            $this->pdo->exec("DROP TABLE IF EXISTS conversations");
            
            // Remove from migrations table
            $this->pdo->prepare("DELETE FROM migrations WHERE migration = ?")
                ->execute(['002_create_chat_messaging']);
            
            echo "✅ [Migration 002] Rollback completed\n";
            return true;
            
        } catch (Exception $e) {
            echo "❌ [Migration 002] Rollback failed: " . $e->getMessage() . "\n";
            return false;
        }
    }

    private function recordMigration($name)
    {
        try {
            $this->pdo->prepare(
                "INSERT IGNORE INTO migrations (migration, batch, executed_at) VALUES (?, ?, NOW())"
            )->execute([$name, 2]);
        } catch (Exception $e) {
            // Silently fail jika table belum ada
        }
    }
}

// ═════════════════════════════════════════════════════════════════════════════
// EXECUTE MIGRATION
// ═════════════════════════════════════════════════════════════════════════════

// Load .env
$envPath = dirname(__DIR__, 2) . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (!empty($line) && strpos($line, '=') !== false && !str_starts_with($line, '#')) {
            list($key, $value) = explode('=', $line, 2);
            putenv(trim($key) . '=' . trim($value, '\'"'));
        }
    }
}

$migration = new Migration002CreateChatMessaging();

// Check if running via CLI atau HTTP
if (php_sapi_name() === 'cli') {
    $action = $argv[1] ?? 'up';
    if ($action === 'down') {
        $migration->down();
    } else {
        $migration->up();
    }
} else {
    // HTTP request
    $action = $_GET['action'] ?? 'up';
    if ($action === 'down') {
        $migration->down();
    } else {
        $migration->up();
    }
}
?>
