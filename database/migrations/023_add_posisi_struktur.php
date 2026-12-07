<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Migration 023 — Posisi manual (mode mindmap) Struktur Organisasi
 * ═══════════════════════════════════════════════════════════════════════════
 * Menambah kolom `pos_x` dan `pos_y` pada tabel `struktur_organisasi`:
 *   - NULL            → posisi otomatis (bagan tree standar)
 *   - angka (px)      → posisi kartu manual hasil digeser di mode mindmap;
 *     garis koordinasi melengkung (bezier) mengikuti posisi tersebut.
 *
 * Script ini idempotent — aman dijalankan berulang kali.
 *
 * Jalankan (dari root project):
 *   php database/migrations/023_add_posisi_struktur.php up
 *   php database/migrations/023_add_posisi_struktur.php down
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

class AddPosisiStruktur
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

    public function up(): void
    {
        $kolomKet = [
            'pos_x' => 'posisi horizontal (px)',
            'pos_y' => 'posisi vertikal (px)',
        ];
        foreach ($kolomKet as $kolom => $ket) {
            if (!$this->columnExists($kolom)) {
                $this->pdo->exec(
                    "ALTER TABLE struktur_organisasi
                     ADD COLUMN $kolom INT NULL COMMENT \"$ket — NULL = otomatis\""
                );
                echo "✅ Kolom `$kolom` ditambahkan ke `struktur_organisasi`." . PHP_EOL;
            } else {
                echo "ℹ️  Kolom `$kolom` sudah ada — lewati." . PHP_EOL;
            }
        }
    }

    public function down(): void
    {
        foreach (['pos_x', 'pos_y'] as $kolom) {
            if ($this->columnExists($kolom)) {
                $this->pdo->exec("ALTER TABLE struktur_organisasi DROP COLUMN $kolom");
                echo "🗑️  Kolom `$kolom` dihapus." . PHP_EOL;
            } else {
                echo "ℹ️  Kolom `$kolom` tidak ada — lewati." . PHP_EOL;
            }
        }
    }
}

// ── Runner CLI ──────────────────────────────────────────────────────────────
$command = $argv[1] ?? 'up';
$migration = new AddPosisiStruktur($pdo);

if ($command === 'up') {
    $migration->up();
    echo "🎉 Migration 023 selesai (up)." . PHP_EOL;
} elseif ($command === 'down') {
    $migration->down();
    echo "🎉 Migration 023 selesai (down)." . PHP_EOL;
} else {
    echo "Perintah tidak dikenal: $command" . PHP_EOL;
    echo "Penggunaan: php database/migrations/023_add_posisi_struktur.php [up|down]" . PHP_EOL;
    exit(1);
}
