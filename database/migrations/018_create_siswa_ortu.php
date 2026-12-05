<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Migration 018 — Create siswa_ortu Table
 * ═══════════════════════════════════════════════════════════════════════════
 * Membuat tabel penghubung siswa ↔ akun ortu (users.role = 'ortu'):
 *
 * - Dipakai notifikasi absensi: setiap siswa check-in (scan QR, absen
 *   manual portal, atau absensi kelas oleh guru), akun ortu yang
 *   terhubung mendapat notifikasi in-app.
 * - Relasi many-to-many: satu siswa bisa punya beberapa ortu, satu ortu
 *   bisa punya beberapa anak.
 *
 * Script ini idempotent — aman dijalankan berulang kali.
 *
 * Jalankan (dari root project):
 *   php database/migrations/018_create_siswa_ortu.php up
 *   php database/migrations/018_create_siswa_ortu.php down
 */

// ── Load .env file ──────────────────────────────────────────────────────────
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($val, " \t\n\r\0\x0B\"");
    }
}

// ── Database Connection ─────────────────────────────────────────────────────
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

class CreateSiswaOrtu
{
    private PDO $pdo;

    private string $table = 'siswa_ortu';

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function up(): void
    {
        if ($this->tableExists()) {
            echo "ℹ️  Tabel '{$this->table}' sudah ada — dilewati." . PHP_EOL;
            return;
        }

        $sql = "
            CREATE TABLE {$this->table} (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                siswa_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                hubungan VARCHAR(30) NOT NULL DEFAULT 'ortu'
                    COMMENT 'ayah / ibu / wali',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                UNIQUE KEY uniq_siswa_user (siswa_id, user_id),
                KEY idx_user (user_id),
                CONSTRAINT fk_so_siswa FOREIGN KEY (siswa_id)
                    REFERENCES siswa (id) ON DELETE CASCADE,
                CONSTRAINT fk_so_user FOREIGN KEY (user_id)
                    REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";

        try {
            $this->pdo->exec($sql);
            echo "✓ Tabel '{$this->table}' berhasil dibuat." . PHP_EOL;
        } catch (Exception $e) {
            echo "❌ Gagal membuat tabel '{$this->table}': " . $e->getMessage() . PHP_EOL;
            exit(1);
        }

        echo PHP_EOL . '✅ Migration selesai. Hubungkan ortu ke siswa via '
            . 'halaman detail siswa (admin).' . PHP_EOL;
    }

    public function down(): void
    {
        if (!$this->tableExists()) {
            echo "ℹ️  Tabel '{$this->table}' tidak ada — tidak ada yang perlu di-rollback." . PHP_EOL;
            return;
        }

        try {
            $this->pdo->exec("DROP TABLE {$this->table}");
            echo "✓ Tabel '{$this->table}' berhasil dihapus." . PHP_EOL;
        } catch (Exception $e) {
            echo "❌ Gagal menghapus tabel: " . $e->getMessage() . PHP_EOL;
            exit(1);
        }

        echo PHP_EOL . '✅ Rollback selesai.' . PHP_EOL;
    }

    private function tableExists(): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table'
        );
        $stmt->execute([':table' => $this->table]);

        return (bool) $stmt->fetch();
    }
}

// ── Jalankan Migration ──────────────────────────────────────────────────────
$migration = new CreateSiswaOrtu($pdo);

$action = $argv[1] ?? 'up';
if ($action === 'up') {
    $migration->up();
} elseif ($action === 'down') {
    $migration->down();
} else {
    echo "Usage: php database/migrations/018_create_siswa_ortu.php [up|down]" . PHP_EOL;
}
