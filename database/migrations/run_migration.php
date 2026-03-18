<?php
/**
 * Runner Migration 001 — QR Piket System
 * Idempotent: aman dijalankan berulang kali.
 *
 * Jalankan: php database/migrations/run_migration.php
 */

// ── Load .env ────────────────────────────────────────────────────────────────
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$key, $val] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($val, " \t\n\r\0\x0B\"'");
    }
}

$host = $_ENV['DB_HOST'] ?? 'localhost';
$port = $_ENV['DB_PORT'] ?? '3306';
$name = $_ENV['DB_NAME'] ?? 'sekolah_db';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? '';

// ── Koneksi ──────────────────────────────────────────────────────────────────
try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    echo "✗ KONEKSI GAGAL: " . $e->getMessage() . "\n";
    exit(1);
}

$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

$ok   = 0;
$skip = 0;
$fail = 0;

function columnExists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c");
    $stmt->execute([':t' => $table, ':c' => $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function indexExists(PDO $pdo, string $table, string $indexName): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND INDEX_NAME = :i");
    $stmt->execute([':t' => $table, ':i' => $indexName]);
    return (int)$stmt->fetchColumn() > 0;
}

function tableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t");
    $stmt->execute([':t' => $table]);
    return (int)$stmt->fetchColumn() > 0;
}

function fkExists(PDO $pdo, string $table, string $fkName): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t
        AND CONSTRAINT_NAME = :f AND CONSTRAINT_TYPE = 'FOREIGN KEY'");
    $stmt->execute([':t' => $table, ':f' => $fkName]);
    return (int)$stmt->fetchColumn() > 0;
}

function run(PDO $pdo, string $label, string $sql, int &$ok, int &$fail): void
{
    try {
        $pdo->exec($sql);
        echo "  ✓ $label\n";
        $ok++;
    } catch (PDOException $e) {
        echo "  ✗ $label\n    ERROR: " . $e->getMessage() . "\n";
        $fail++;
    }
}

function skip(string $label, int &$skip): void
{
    echo "  ⟳ SKIP $label (sudah ada)\n";
    $skip++;
}

echo "\n════════════════════════════════════════════════════════\n";
echo " Migration 001 — Sistem Absensi QR Petugas\n";
echo "════════════════════════════════════════════════════════\n\n";

// ── STEP 1: Kolom baru di tabel siswa ────────────────────────────────────────
echo "[STEP 1] ALTER TABLE siswa\n";

if (!columnExists($pdo, 'siswa', 'qr_token')) {
    run($pdo, 'ADD COLUMN siswa.qr_token', "
        ALTER TABLE siswa ADD COLUMN qr_token VARCHAR(128) NULL DEFAULT NULL
        COMMENT 'Token QR permanen unik per siswa' AFTER foto
    ", $ok, $fail);
} else { skip('siswa.qr_token', $skip); }

if (!columnExists($pdo, 'siswa', 'qr_token_generated_at')) {
    run($pdo, 'ADD COLUMN siswa.qr_token_generated_at', "
        ALTER TABLE siswa ADD COLUMN qr_token_generated_at DATETIME NULL DEFAULT NULL
        COMMENT 'Kapan token terakhir di-generate' AFTER qr_token
    ", $ok, $fail);
} else { skip('siswa.qr_token_generated_at', $skip); }

if (!indexExists($pdo, 'siswa', 'idx_qr_token')) {
    run($pdo, 'ADD UNIQUE INDEX siswa.idx_qr_token', "
        ALTER TABLE siswa ADD UNIQUE INDEX idx_qr_token (qr_token)
    ", $ok, $fail);
} else { skip('index siswa.idx_qr_token', $skip); }

// ── STEP 2: Kolom baru di tabel absensi_siswa ────────────────────────────────
echo "\n[STEP 2] ALTER TABLE absensi_siswa\n";

if (!columnExists($pdo, 'absensi_siswa', 'waktu_check_in')) {
    run($pdo, 'ADD COLUMN absensi_siswa.waktu_check_in', "
        ALTER TABLE absensi_siswa ADD COLUMN waktu_check_in TIME NULL DEFAULT NULL
        COMMENT 'Waktu scan QR, NULL jika input manual' AFTER status
    ", $ok, $fail);
} else { skip('absensi_siswa.waktu_check_in', $skip); }

if (!columnExists($pdo, 'absensi_siswa', 'scan_device_id')) {
    run($pdo, 'ADD COLUMN absensi_siswa.scan_device_id', "
        ALTER TABLE absensi_siswa ADD COLUMN scan_device_id INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'HP petugas yang melakukan scan' AFTER waktu_check_in
    ", $ok, $fail);
} else { skip('absensi_siswa.scan_device_id', $skip); }

if (!columnExists($pdo, 'absensi_siswa', 'piket_guru_id')) {
    run($pdo, 'ADD COLUMN absensi_siswa.piket_guru_id', "
        ALTER TABLE absensi_siswa ADD COLUMN piket_guru_id INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'Guru piket yang bertugas saat scan' AFTER scan_device_id
    ", $ok, $fail);
} else { skip('absensi_siswa.piket_guru_id', $skip); }

// ── STEP 3: CREATE TABLE scan_devices ────────────────────────────────────────
echo "\n[STEP 3] CREATE TABLE scan_devices\n";

if (!tableExists($pdo, 'scan_devices')) {
    run($pdo, 'CREATE TABLE scan_devices', "
        CREATE TABLE scan_devices (
            id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nama_perangkat     VARCHAR(100) NOT NULL
                COMMENT 'Nama deskriptif, misal: HP Piket Depan',
            device_token       CHAR(64) NOT NULL
                COMMENT 'SHA-256 hex token, disimpan di localStorage HP petugas',
            pairing_token      CHAR(64) NULL DEFAULT NULL
                COMMENT 'Token sementara (10 menit) untuk proses pairing HP baru',
            pairing_expires_at DATETIME NULL DEFAULT NULL
                COMMENT 'Batas waktu pairing token berlaku',
            registered_by      INT UNSIGNED NOT NULL
                COMMENT 'Admin yang mendaftarkan perangkat ini',
            last_used_at       DATETIME NULL DEFAULT NULL,
            last_used_ip       VARCHAR(45) NULL DEFAULT NULL,
            is_active          TINYINT(1) NOT NULL DEFAULT 1,
            catatan            TEXT NULL,
            created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at         DATETIME NULL DEFAULT NULL,
            deleted_by         INT UNSIGNED NULL DEFAULT NULL,
            CONSTRAINT fk_scan_devices_registered_by FOREIGN KEY (registered_by) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_scan_devices_deleted_by    FOREIGN KEY (deleted_by)    REFERENCES users(id) ON DELETE SET NULL,
            UNIQUE KEY uq_device_token (device_token),
            INDEX idx_is_active  (is_active),
            INDEX idx_deleted_at (deleted_at),
            INDEX idx_last_used  (last_used_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        COMMENT='Daftar HP/tablet petugas yang diotorisasi admin'
    ", $ok, $fail);
} else { skip('tabel scan_devices', $skip); }

// ── STEP 4: FK absensi_siswa → scan_devices & guru ───────────────────────────
echo "\n[STEP 4] FK di absensi_siswa\n";

if (!fkExists($pdo, 'absensi_siswa', 'fk_absensi_scan_device')) {
    run($pdo, 'FK absensi_siswa → scan_devices', "
        ALTER TABLE absensi_siswa
        ADD CONSTRAINT fk_absensi_scan_device
            FOREIGN KEY (scan_device_id) REFERENCES scan_devices(id) ON DELETE SET NULL
    ", $ok, $fail);
} else { skip('FK fk_absensi_scan_device', $skip); }

if (!fkExists($pdo, 'absensi_siswa', 'fk_absensi_piket_guru')) {
    run($pdo, 'FK absensi_siswa → guru (piket_guru_id)', "
        ALTER TABLE absensi_siswa
        ADD CONSTRAINT fk_absensi_piket_guru
            FOREIGN KEY (piket_guru_id) REFERENCES guru(id) ON DELETE SET NULL
    ", $ok, $fail);
} else { skip('FK fk_absensi_piket_guru', $skip); }

// ── STEP 5: CREATE TABLE jadwal_piket ────────────────────────────────────────
echo "\n[STEP 5] CREATE TABLE jadwal_piket\n";

if (!tableExists($pdo, 'jadwal_piket')) {
    run($pdo, 'CREATE TABLE jadwal_piket', "
        CREATE TABLE jadwal_piket (
            id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            guru_id         INT UNSIGNED NOT NULL,
            tahun_ajaran_id INT UNSIGNED NOT NULL,
            hari            ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
            sesi            ENUM('pagi','siang','penuh') NOT NULL DEFAULT 'penuh',
            jam_mulai       TIME NOT NULL DEFAULT '06:30:00',
            jam_selesai     TIME NOT NULL DEFAULT '08:00:00',
            is_active       TINYINT(1) NOT NULL DEFAULT 1,
            catatan         VARCHAR(255) NULL DEFAULT NULL,
            created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at      DATETIME NULL DEFAULT NULL,
            deleted_by      INT UNSIGNED NULL DEFAULT NULL,
            CONSTRAINT fk_jadwal_piket_guru   FOREIGN KEY (guru_id)         REFERENCES guru(id)         ON DELETE CASCADE,
            CONSTRAINT fk_jadwal_piket_ta     FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
            CONSTRAINT fk_jadwal_piket_del_by FOREIGN KEY (deleted_by)      REFERENCES users(id)        ON DELETE SET NULL,
            INDEX idx_hari         (hari),
            INDEX idx_tahun_ajaran (tahun_ajaran_id),
            INDEX idx_is_active    (is_active),
            INDEX idx_deleted_at   (deleted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        COMMENT='Jadwal guru piket per hari — petugas portal scan QR'
    ", $ok, $fail);
} else { skip('tabel jadwal_piket', $skip); }

// ── STEP 6: INSERT default QR settings ke pengaturan ─────────────────────────
echo "\n[STEP 6] INSERT QR settings ke tabel pengaturan\n";

$qrSettings = [
    'qr_token_length' => '32',
    'qr_token_prefix' => 'SKL',
    'qr_card_expiry'  => '0',
    'qr_scan_mode'    => 'petugas',
];

foreach ($qrSettings as $nama => $nilai) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pengaturan WHERE nama_pengaturan = :n");
    $stmt->execute([':n' => $nama]);
    if ((int)$stmt->fetchColumn() === 0) {
        $ins = $pdo->prepare("INSERT INTO pengaturan (nama_pengaturan, nilai_pengaturan) VALUES (:n, :v)");
        $ins->execute([':n' => $nama, ':v' => $nilai]);
        echo "  ✓ INSERT pengaturan.$nama = '$nilai'\n";
        $ok++;
    } else {
        echo "  ⟳ SKIP pengaturan.$nama (sudah ada)\n";
        $skip++;
    }
}

$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

echo "\n════════════════════════════════════════════════════════\n";
echo " Hasil: $ok berhasil, $skip dilewati, $fail error.\n";
echo "════════════════════════════════════════════════════════\n";

if ($fail > 0) {
    echo " ✗ Ada $fail error — cek output di atas.\n\n";
    exit(1);
}
echo " ✓ Migration 001 berhasil diterapkan!\n\n";

