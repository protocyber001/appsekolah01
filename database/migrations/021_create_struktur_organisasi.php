<?php

/**
 * ════════════════════════════════════════════════════════════════════════════
 * Migration 021 — Tabel Struktur Organisasi Sekolah
 * ════════════════════════════════════════════════════════════════════════════
 * Membuat 1 tabel:
 *
 * 1. struktur_organisasi — jabatan dalam organisasi sekolah
 *    (Kepala Sekolah, Wakil Kurikulum, Ka. TU, dst.) beserta pegawai
 *    pemegangnya. Pegawai dapat ditautkan ke akun user (guru/admin)
 *    ATAU diisi manual (nama + foto) untuk staf tanpa akun.
 *
 * Script ini idempotent — aman dijalankan berulang kali.
 *
 * Jalankan (dari root project):
 *   php database/migrations/021_create_struktur_organisasi.php up
 *   php database/migrations/021_create_struktur_organisasi.php down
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

class CreateStrukturOrganisasi
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function up(): void
    {
        $sql = "
            CREATE TABLE IF NOT EXISTS struktur_organisasi (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nama_jabatan VARCHAR(150) NOT NULL,
                tingkat TINYINT UNSIGNED NOT NULL DEFAULT 1
                    COMMENT '1=Puncak, 2=Wakil/Bidang, 3=Koordinator, 4=Anggota/Staf',
                urutan INT NOT NULL DEFAULT 0,
                deskripsi VARCHAR(255) NULL,
                user_id BIGINT UNSIGNED NULL COMMENT 'Akun user pegawai (opsional)',
                nama_pegawai VARCHAR(150) NULL COMMENT 'Nama manual bila tanpa akun user',
                foto_pegawai VARCHAR(255) NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP NULL DEFAULT NULL,
                INDEX idx_so_tingkat (tingkat, urutan)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $this->pdo->exec($sql);
        echo "✅ Tabel `struktur_organisasi` siap." . PHP_EOL;
    }

    public function down(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS struktur_organisasi');
        echo "🗑️ Tabel `struktur_organisasi` dihapus." . PHP_EOL;
    }
}

// ── Runner CLI ──────────────────────────────────────────────────────────────
$command = $argv[1] ?? 'up';
$migration = new CreateStrukturOrganisasi($pdo);

if ($command === 'up') {
    $migration->up();
    echo "🎉 Migration 021 selesai." . PHP_EOL;
} elseif ($command === 'down') {
    $migration->down();
    echo "🎉 Rollback migration 021 selesai." . PHP_EOL;
} else {
    echo "Perintah tidak dikenal. Gunakan: php 021_create_struktur_organisasi.php [up|down]" . PHP_EOL;
    exit(1);
}
