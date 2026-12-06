<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Migration 020 — Tabel Catatan Mengajar & Jam Kerja
 * ═══════════════════════════════════════════════════════════════════════════
 * Membuat 3 tabel:
 *
 * 1. mengajar_sesi        — satu pertemuan mengajar yang dilaksanakan
 *                           (rutin ATAU menggantikan guru lain), termasuk
 *                           catatan materi (bab, sub bab, topik, ringkasan)
 *                           dan foto ruangan kelas.
 * 2. mengajar_sesi_siswa  — catatan siswa yang mengikuti / tidak mengikuti
 *                           pada suatu sesi mengajar.
 * 3. mengajar_izin        — jadwal yang TIDAK dilaksanakan guru karena
 *                           sakit / izin resmi / izin pribadi.
 *
 * Script ini idempotent — aman dijalankan berulang kali.
 *
 * Jalankan (dari root project):
 *   php database/migrations/020_create_mengajar_tables.php up
 *   php database/migrations/020_create_mengajar_tables.php down
 */

// ── Load .env file ─────────────────────────────────────────────────────────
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

// ── Database Connection ────────────────────────────────────────────────────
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

class CreateMengajarTables
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function up(): void
    {
        // 1. mengajar_sesi
        $sql1 = "
            CREATE TABLE IF NOT EXISTS mengajar_sesi (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                jadwal_id BIGINT UNSIGNED NULL,
                guru_id BIGINT UNSIGNED NOT NULL,
                guru_asli_id BIGINT UNSIGNED NULL COMMENT 'Guru pemilik jadwal bila sesi ini penggantian',
                kelas_id BIGINT UNSIGNED NOT NULL,
                mapel_id BIGINT UNSIGNED NOT NULL,
                tahun_ajaran_id BIGINT UNSIGNED NOT NULL,
                tanggal DATE NOT NULL,
                jam_mulai TIME NOT NULL,
                jam_selesai TIME NOT NULL,
                durasi_menit INT NOT NULL DEFAULT 0,
                sumber VARCHAR(20) NOT NULL DEFAULT 'rutin' COMMENT 'rutin | pengganti',
                bab VARCHAR(255) NULL,
                sub_bab VARCHAR(255) NULL,
                topik VARCHAR(255) NULL,
                ringkasan TEXT NULL,
                foto_path VARCHAR(255) NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP NULL DEFAULT NULL,
                INDEX idx_sesi_guru_tanggal (guru_id, tanggal),
                INDEX idx_sesi_jadwal (jadwal_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $this->pdo->exec($sql1);
        echo "✅ Tabel `mengajar_sesi` siap." . PHP_EOL;

        // 2. mengajar_sesi_siswa
        $sql2 = "
            CREATE TABLE IF NOT EXISTS mengajar_sesi_siswa (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                sesi_id BIGINT UNSIGNED NOT NULL,
                siswa_id BIGINT UNSIGNED NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'mengikuti' COMMENT 'mengikuti | tidak_mengikuti',
                keterangan VARCHAR(255) NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_sesi_siswa (sesi_id, siswa_id),
                CONSTRAINT fk_sesi_siswa_sesi FOREIGN KEY (sesi_id)
                    REFERENCES mengajar_sesi (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $this->pdo->exec($sql2);
        echo "✅ Tabel `mengajar_sesi_siswa` siap." . PHP_EOL;

        // 3. mengajar_izin
        $sql3 = "
            CREATE TABLE IF NOT EXISTS mengajar_izin (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                guru_id BIGINT UNSIGNED NOT NULL,
                jadwal_id BIGINT UNSIGNED NULL,
                tanggal DATE NOT NULL,
                tipe VARCHAR(20) NOT NULL COMMENT 'sakit | izin_resmi | izin_pribadi',
                durasi_menit INT NOT NULL DEFAULT 0,
                keterangan VARCHAR(255) NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at TIMESTAMP NULL DEFAULT NULL,
                INDEX idx_izin_guru_tanggal (guru_id, tanggal)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        $this->pdo->exec($sql3);
        echo "✅ Tabel `mengajar_izin` siap." . PHP_EOL;
    }

    public function down(): void
    {
        foreach (['mengajar_izin', 'mengajar_sesi_siswa', 'mengajar_sesi'] as $table) {
            $this->pdo->exec("DROP TABLE IF EXISTS {$table}");
            echo "🗑️ Tabel `{$table}` dihapus." . PHP_EOL;
        }
    }
}

// ── Runner CLI ─────────────────────────────────────────────────────────────
$command = $argv[1] ?? 'up';
$migration = new CreateMengajarTables($pdo);

if ($command === 'up') {
    $migration->up();
    echo "🎉 Migration 020 selesai." . PHP_EOL;
} elseif ($command === 'down') {
    $migration->down();
    echo "🎉 Rollback migration 020 selesai." . PHP_EOL;
} else {
    echo "Perintah tidak dikenal. Gunakan: php 020_create_mengajar_tables.php [up|down]" . PHP_EOL;
    exit(1);
}
