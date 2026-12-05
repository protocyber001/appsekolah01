<?php

/**
 * ═══════════════════════════════════════════════════════════════════════
 * Migration 016 — Add Throttle Column to scan_devices
 * ═══════════════════════════════════════════════════════════════════════
 * Menambahkan kolom last_scan_attempt_at pada tabel scan_devices untuk
 * membatasi maksimal 1 percobaan scan per detik per perangkat (berlaku
 * untuk scan QR maupun absen manual via portal scan).
 *
 * Catatan: pengaturan toleransi keterlambatan (scan_toleransi_menit)
 * tidak butuh migrasi — tersimpan di tabel pengaturan (upsert on demand).
 *
 * Script ini idempotent — aman dijalankan berulang kali.
 *
 * Jalankan (dari root project):
 *   php database/migrations/016_add_scan_device_throttle.php up
 *   php database/migrations/016_add_scan_device_throttle.php down
 */

// ── Load .env file ─────────────────────────────────────────────────────
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($val, " \t\n\r\0\x0B\"'");
    }
}

// ── Database Connection ────────────────────────────────────────────────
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

class AddScanDeviceThrottle
{
    private PDO $pdo;

    private string $table = 'scan_devices';

    /**
     * Kolom yang ditambahkan beserta definisi SQL-nya
     *
     * @var array<string, string>
     */
    private array $columns = [
        'last_scan_attempt_at' => "DATETIME NULL DEFAULT NULL "
            . "COMMENT 'Waktu percobaan scan terakhir (throttle maks 1x/detik)'",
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

        echo PHP_EOL . '✅ Migration selesai. Throttle scan 1x/detik per perangkat aktif.' . PHP_EOL;
        echo '   - Pengaturan toleransi keterlambatan (N menit) di halaman Manajemen Perangkat Scan.' . PHP_EOL;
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

// ── Jalankan Migration ─────────────────────────────────────────────────
$migration = new AddScanDeviceThrottle($pdo);

$action = $argv[1] ?? 'up';
if ($action === 'up') {
    $migration->up();
} elseif ($action === 'down') {
    $migration->down();
} else {
    echo "Usage: php database/migrations/016_add_scan_device_throttle.php [up|down]" . PHP_EOL;
}
