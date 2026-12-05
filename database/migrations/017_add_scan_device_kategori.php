<?php

/**
 * ═══════════════════════════════════════════════════════════════════════
 * Migration 017 — Add Kategori Column to scan_devices
 * ═══════════════════════════════════════════════════════════════════════
 * Menambahkan kolom kategori pada tabel scan_devices:
 *
 * - 'piket' (default) : perangkat petugas piket di gerbang. Window scan
 *   dari jam mulai piket sampai jam pelajaran pertama + toleransi.
 * - 'bk'              : perangkat ruang BK (HP guru BK). Window scan dari
 *   jam pelajaran pertama + toleransi (saat piket tutup) sampai jam
 *   selesai pelajaran terakhir + toleransi — untuk mencatat siswa
 *   yang terlambat.
 *
 * Script ini idempotent — aman dijalankan berulang kali.
 *
 * Jalankan (dari root project):
 *   php database/migrations/017_add_scan_device_kategori.php up
 *   php database/migrations/017_add_scan_device_kategori.php down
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

class AddScanDeviceKategori
{
    private PDO $pdo;

    private string $table = 'scan_devices';

    /**
     * Kolom yang ditambahkan beserta definisi SQL-nya
     *
     * @var array<string, string>
     */
    private array $columns = [
        'kategori' => "VARCHAR(20) NOT NULL DEFAULT 'piket' "
            . "COMMENT 'piket = perangkat gerbang; bk = perangkat ruang BK'",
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

        echo PHP_EOL . '✅ Migration selesai. Kategori perangkat scan siap dipakai.' . PHP_EOL;
        echo '   - Semua perangkat lama otomatis kategori piket.' . PHP_EOL;
        echo '   - Ubah kategori via halaman detail perangkat (admin).' . PHP_EOL;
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
$migration = new AddScanDeviceKategori($pdo);

$action = $argv[1] ?? 'up';
if ($action === 'up') {
    $migration->up();
} elseif ($action === 'down') {
    $migration->down();
} else {
    echo "Usage: php database/migrations/017_add_scan_device_kategori.php [up|down]" . PHP_EOL;
}
