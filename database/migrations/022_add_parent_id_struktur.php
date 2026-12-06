<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Migration 022 — Kolom parent_id untuk hierarki Struktur Organisasi
 * ═══════════════════════════════════════════════════════════════════════════
 * Menambah kolom `parent_id` pada tabel `struktur_organisasi`:
 *   - parent_id = 0  → jabatan puncak (tidak punya atasan, contoh: Kepala
 *     Sekolah)
 *   - parent_id = N  → jabatan ini berada di bawah jabatan ID N (contoh:
 *     Wakil Kepala Sekolah parent = ID Kepala Sekolah)
 *
 * Jabatan dengan parent yang sama tampil sejajar di bagan, terhubung
 * garis koordinasi solid dari jabatan induknya.
 *
 * Script ini idempotent — aman dijalankan berulang kali.
 *
 * Jalankan (dari root project):
 *   php database/migrations/022_add_parent_id_struktur.php up
 *   php database/migrations/022_add_parent_id_struktur.php down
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

class AddParentIdStruktur
{
    private PDO $pdo;

    private string $table = 'struktur_organisasi';

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    private function columnExists(string $column): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = :table AND COLUMN_NAME = :column'
        );
        $stmt->execute([':table' => $this->table, ':column' => $column]);

        return (int) $stmt->fetch()['c'] > 0;
    }

    private function indexExists(string $index): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = :table AND INDEX_NAME = :index'
        );
        $stmt->execute([':table' => $this->table, ':index' => $index]);

        return (int) $stmt->fetch()['c'] > 0;
    }

    public function up(): void
    {
        if (!$this->columnExists('parent_id')) {
            $this->pdo->exec(
                'ALTER TABLE struktur_organisasi
                 ADD COLUMN parent_id BIGINT UNSIGNED NOT NULL DEFAULT 0
                 COMMENT "0 = puncak (tanpa atasan), selain itu = ID jabatan induk"
                 AFTER tingkat'
            );
            echo "✅ Kolom `parent_id` ditambahkan ke `struktur_organisasi`." . PHP_EOL;
        } else {
            echo "ℹ️  Kolom `parent_id` sudah ada — lewati." . PHP_EOL;
        }

        if (!$this->indexExists('idx_so_parent')) {
            $this->pdo->exec(
                'ALTER TABLE struktur_organisasi ADD INDEX idx_so_parent (parent_id)'
            );
            echo "✅ Index `idx_so_parent` siap." . PHP_EOL;
        } else {
            echo "ℹ️  Index `idx_so_parent` sudah ada — lewati." . PHP_EOL;
        }
    }

    public function down(): void
    {
        if ($this->columnExists('parent_id')) {
            $this->pdo->exec('ALTER TABLE struktur_organisasi DROP COLUMN parent_id');
            echo "🗑️  Kolom `parent_id` dihapus." . PHP_EOL;
        } else {
            echo "ℹ️  Kolom `parent_id` tidak ada — lewati." . PHP_EOL;
        }
    }
}

// ── Runner CLI ──────────────────────────────────────────────────────────────
$command = $argv[1] ?? 'up';
$migration = new AddParentIdStruktur($pdo);

if ($command === 'up') {
    $migration->up();
    echo "🎉 Migration 022 selesai (up)." . PHP_EOL;
} elseif ($command === 'down') {
    $migration->down();
    echo "🎉 Migration 022 selesai (down)." . PHP_EOL;
} else {
    echo "Perintah tidak dikenal: $command" . PHP_EOL;
    echo "Penggunaan: php database/migrations/022_add_parent_id_struktur.php [up|down]" . PHP_EOL;
    exit(1);
}
