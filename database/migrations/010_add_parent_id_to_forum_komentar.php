<?php

/**
 * Migration 010 — Add Reply Support to Forum Comments
 * Adds parent_id column to forum_komentar for nested comment replies
 * 
 * Jalankan: php database/migrations/010_add_parent_id_to_forum_komentar.php up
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

class AddParentIdToForumKomentar
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function up()
    {
        try {
            // Check if column already exists
            $stmt = $this->pdo->prepare("
                SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_NAME = 'forum_komentar' AND COLUMN_NAME = 'parent_id'
            ");
            $stmt->execute();
            if ($stmt->fetch()) {
                echo "ℹ️  Kolom 'parent_id' sudah ada di tabel 'forum_komentar'." . PHP_EOL;
                return;
            }

            // Add parent_id column for nested replies
            $sql = "
                ALTER TABLE forum_komentar 
                ADD COLUMN parent_id INT UNSIGNED NULL AFTER forum_id,
                ADD FOREIGN KEY (parent_id) REFERENCES forum_komentar(id) ON DELETE CASCADE,
                ADD INDEX idx_parent_id (parent_id)
            ";
            $this->pdo->exec($sql);
            echo "✓ Kolom 'parent_id' berhasil ditambahkan ke tabel 'forum_komentar'." . PHP_EOL;
        } catch (Exception $e) {
            echo "❌ Error: " . $e->getMessage() . PHP_EOL;
            exit(1);
        }
    }

    public function down()
    {
        try {
            $this->pdo->exec("
                ALTER TABLE forum_komentar 
                DROP FOREIGN KEY forum_komentar_ibfk_3,
                DROP COLUMN parent_id
            ");
            echo "✓ Kolom 'parent_id' berhasil dihapus dari tabel 'forum_komentar'." . PHP_EOL;
        } catch (Exception $e) {
            echo "ℹ️  Kolom 'parent_id' tidak bisa dihapus (mungkin tidak ada): " . $e->getMessage() . PHP_EOL;
        }
    }
}

// ── Jalankan Migration ──────────────────────────────────────────────────────────
$migration = new AddParentIdToForumKomentar($pdo);

$action = $argv[1] ?? 'up';
if ($action === 'up') {
    $migration->up();
} elseif ($action === 'down') {
    $migration->down();
} else {
    echo "Usage: php 010_add_parent_id_to_forum_komentar.php [up|down]\n";
}
?>
