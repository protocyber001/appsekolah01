<?php

/**
 * Migration 008 — Forum Diskusi Tables
 * Creates forum_diskusi, forum_komentar, forum_attach, forum_user_reading tables
 * 
 * Jalankan: php database/migrations/008_create_forum_diskusi.php up
 */

// ── Load .env file constants ────────────────────────────────────────────────────
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$key, $val] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($val, " \t\n\r\0\x0B\"'");
    }
}

// ── Database Connection ─────────────────────────────────────────────────────────
$host = $_ENV['DB_HOST'] ?? 'localhost';
$port = $_ENV['DB_PORT'] ?? '3306';
$name = $_ENV['DB_NAME'] ?? 'sekolah_db';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("❌ Koneksi database gagal: " . $e->getMessage() . PHP_EOL);
}

class CreateForumDiskusi
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function up()
    {
        try {
            // 1. Tabel forum_diskusi (topik forum)
            $sql1 = "
            CREATE TABLE IF NOT EXISTS forum_diskusi (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                kelas_id INT UNSIGNED NOT NULL,
                guru_id INT UNSIGNED NOT NULL,
                judul VARCHAR(255) NOT NULL,
                deskripsi LONGTEXT,
                status ENUM('open', 'closed') DEFAULT 'open',
                is_pinned BOOLEAN DEFAULT FALSE,
                created_by INT UNSIGNED NOT NULL,
                updated_by INT UNSIGNED,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                deleted_by INT UNSIGNED NULL,
                FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
                FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE CASCADE,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_kelas_id (kelas_id),
                INDEX idx_guru_id (guru_id),
                INDEX idx_status (status),
                INDEX idx_pinned (is_pinned),
                INDEX idx_deleted_at (deleted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // 2. Tabel forum_komentar (balasan/komentar di forum)
            $sql2 = "
            CREATE TABLE IF NOT EXISTS forum_komentar (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                forum_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                konten LONGTEXT NOT NULL,
                is_approved BOOLEAN DEFAULT TRUE,
                created_by INT UNSIGNED NOT NULL,
                updated_by INT UNSIGNED,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                deleted_by INT UNSIGNED NULL,
                FOREIGN KEY (forum_id) REFERENCES forum_diskusi(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
                FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_forum_id (forum_id),
                INDEX idx_user_id (user_id),
                INDEX idx_is_approved (is_approved),
                INDEX idx_deleted_at (deleted_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // 3. Tabel forum_attach (attachment di forum/komentar)
            $sql3 = "
            CREATE TABLE IF NOT EXISTS forum_attach (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                forum_id INT UNSIGNED,
                komentar_id INT UNSIGNED,
                nama_file VARCHAR(255) NOT NULL,
                path_file VARCHAR(255) NOT NULL,
                tipe_file VARCHAR(50),
                ukuran_file INT,
                uploaded_by INT UNSIGNED NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (forum_id) REFERENCES forum_diskusi(id) ON DELETE CASCADE,
                FOREIGN KEY (komentar_id) REFERENCES forum_komentar(id) ON DELETE CASCADE,
                FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_forum_id (forum_id),
                INDEX idx_komentar_id (komentar_id),
                CONSTRAINT chk_attachment CHECK (forum_id IS NOT NULL OR komentar_id IS NOT NULL)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // 4. Tabel forum_user_reading (tracking siapa yang sudah baca)
            $sql4 = "
            CREATE TABLE IF NOT EXISTS forum_user_reading (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                forum_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                last_read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (forum_id) REFERENCES forum_diskusi(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY uq_forum_user (forum_id, user_id),
                INDEX idx_forum_id (forum_id),
                INDEX idx_user_id (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            $this->pdo->exec($sql1);
            echo "✓ Tabel 'forum_diskusi' berhasil dibuat." . PHP_EOL;

            $this->pdo->exec($sql2);
            echo "✓ Tabel 'forum_komentar' berhasil dibuat." . PHP_EOL;

            $this->pdo->exec($sql3);
            echo "✓ Tabel 'forum_attach' berhasil dibuat." . PHP_EOL;

            $this->pdo->exec($sql4);
            echo "✓ Tabel 'forum_user_reading' berhasil dibuat." . PHP_EOL;

            echo PHP_EOL . "✅ Migration 008_create_forum_diskusi completed successfully!" . PHP_EOL;
        } catch (PDOException $e) {
            die("❌ Gagal membuat tabel forum: " . $e->getMessage() . PHP_EOL);
        }
    }

    public function down()
    {
        try {
            $this->pdo->exec("DROP TABLE IF EXISTS forum_user_reading;");
            echo "✓ Tabel 'forum_user_reading' berhasil dihapus." . PHP_EOL;

            $this->pdo->exec("DROP TABLE IF EXISTS forum_attach;");
            echo "✓ Tabel 'forum_attach' berhasil dihapus." . PHP_EOL;

            $this->pdo->exec("DROP TABLE IF EXISTS forum_komentar;");
            echo "✓ Tabel 'forum_komentar' berhasil dihapus." . PHP_EOL;

            $this->pdo->exec("DROP TABLE IF EXISTS forum_diskusi;");
            echo "✓ Tabel 'forum_diskusi' berhasil dihapus." . PHP_EOL;

            echo PHP_EOL . "✅ Rollback 008_create_forum_diskusi completed successfully!" . PHP_EOL;
        } catch (PDOException $e) {
            die("❌ Gagal menghapus tabel forum: " . $e->getMessage() . PHP_EOL);
        }
    }
}

// Untuk menjalankan migrasi ini dari CLI:
// php database/migrations/008_create_forum_diskusi.php up
// php database/migrations/008_create_forum_diskusi.php down

if (php_sapi_name() === 'cli' && isset($argv[1])) {
    $migration = new CreateForumDiskusi($pdo);
    if ($argv[1] === 'up') {
        $migration->up();
    } elseif ($argv[1] === 'down') {
        $migration->down();
    } else {
        echo "Usage: php 008_create_forum_diskusi.php [up|down]" . PHP_EOL;
    }
}
