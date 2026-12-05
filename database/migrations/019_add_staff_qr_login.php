<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Migration 019 — Staff QR Login (qr_token + qr_pin_hash di users)
 * ═══════════════════════════════════════════════════════════════════════════
 * Menambahkan dua kolom pada tabel users untuk login via scan kartu QR
 * oleh staff (guru/admin):
 *
 * - qr_token    : token permanen yang tercetak di kartu QR staff.
 *   Kosong = kartu QR belum diaktifkan.
 * - qr_pin_hash : hash PIN faktor kedua (password_hash). Wajib ada —
 *   staff yang scan kartu QR selalu diminta memasukkan PIN sebelum
 *   sesi login dibuat.
 *
 * Script ini idempotent — aman dijalankan berulang kali.
 *
 * Jalankan (dari root project):
 *   php database/migrations/019_add_staff_qr_login.php up
 *   php database/migrations/019_add_staff_qr_login.php down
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

class AddStaffQrLogin
{
    private PDO $pdo;

    private string $table = 'users';

    /**
     * Kolom yang ditambahkan beserta definisi SQL-nya
     *
     * @var array<string, string>
     */
    private array $columns = [
        'qr_token' => 'VARCHAR(64) NULL UNIQUE '
            . "COMMENT 'Token kartu QR login staff (kosong = belum aktif)'",
        'qr_pin_hash' => 'VARCHAR(255) NULL '
            . "COMMENT 'Hash PIN faktor kedua login QR staff'",
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function up(): void
    {
        if (!$this->tableExists()) {
            echo "❌ Tabel '{$this->table}' tidak ditemukan. Jalankan migration 001 lebih dulu." . PHP_EOL;
            exit(1);
        }

        foreach ($this->columns as $column => $definition) {
            if ($this->columnExists($column)) {
                echo "ℹ️  Kolom '{$column}' sudah ada di tabel '{$this->table}' — dilewati." . PHP_EOL;
                continue;
            }

            try {
                $sql = "ALTER TABLE {$this->table} ADD COLUMN {$column} {$definition}";
                $this->pdo->exec($sql);
                echo "✓ Kolom '{$column}' berhasil ditambahkan ke tabel '{$this->table}'." . PHP_EOL;
            } catch (Exception $e) {
                echo "❌ Gagal menambahkan kolom '{$column}': " . $e->getMessage() . PHP_EOL;
                exit(1);
            }
        }

        echo PHP_EOL . '✅ Migration selesai. Staff bisa mengaktifkan kartu QR'
            . ' dari halaman Profil (Generate + PIN).' . PHP_EOL;
    }

    public function down(): void
    {
        if (!$this->tableExists()) {
            echo "ℹ️  Tabel '{$this->table}' tidak ada — tidak ada yang perlu di-rollback." . PHP_EOL;
            return;
        }

        foreach (array_keys($this->columns) as $column) {
            if (!$this->columnExists($column)) {
                echo "ℹ️  Kolom '{$column}' tidak ada — dilewati." . PHP_EOL;
                continue;
            }

            try {
                $this->pdo->exec("ALTER TABLE {$this->table} DROP COLUMN {$column}");
                echo "✓ Kolom '{$column}' berhasil dihapus dari tabel '{$this->table}'." . PHP_EOL;
            } catch (Exception $e) {
                echo "❌ Gagal menghapus kolom '{$column}': " . $e->getMessage() . PHP_EOL;
                exit(1);
            }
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

    private function columnExists(string $column): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column'
        );
        $stmt->execute([':table' => $this->table, ':column' => $column]);

        return (bool) $stmt->fetch();
    }
}

// ── Jalankan Migration ──────────────────────────────────────────────────────
$migration = new AddStaffQrLogin($pdo);

$action = $argv[1] ?? 'up';
if ($action === 'up') {
    $migration->up();
} elseif ($action === 'down') {
    $migration->down();
} else {
    echo "Usage: php database/migrations/019_add_staff_qr_login.php [up|down]" . PHP_EOL;
}
