<?php

/**
 * ============================================================
 * Script CLI — Buat Akun Ortu Massal + Hubungkan ke Siswa
 * ============================================================
 * Membuat akun user (role = 'ortu') untuk banyak siswa sekaligus,
 * lalu langsung menghubungkannya lewat tabel siswa_ortu sehingga
 * notifikasi absensi otomatis aktif begitu akun dipakai.
 *
 * Default (tanpa argumen): semua siswa AKTIF yang BELUM memiliki
 * akun ortu terhubung.
 *
 * Jalankan (dari root project):
 *   php database/scripts/buat_akun_ortu.php
 *
 * Opsi:
 *   --kelas="X-A"        filter nama kelas (LIKE, TA aktif)
 *   --nisn=0099991234    hanya siswa dengan NISN ini
 *   --nis=1234           hanya siswa dengan NIS ini
 *   --hubungan=ibu       ayah|ibu|wali|ortu (default: ortu)
 *   --password=xxxx      password seragam (default: acak 8 karakter)
 *   --dry-run            tampilkan rencana tanpa menulis database
 *
 * Contoh:
 *   php database/scripts/buat_akun_ortu.php --dry-run
 *   php database/scripts/buat_akun_ortu.php --kelas="7A" --hubungan=ayah
 */

// ── Load .env ──────────────────────────────────────────────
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

// ── Database Connection ────────────────────────────────────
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

// ── Parse argumen ──────────────────────────────────────────
$opts = [
    'kelas'    => null,
    'nisn'     => null,
    'nis'      => null,
    'hubungan' => 'ortu',
    'password' => null,
    'dry-run'  => false,
];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--dry-run') {
        $opts['dry-run'] = true;
    } elseif (str_starts_with($arg, '--')) {
        [$k, $v] = array_pad(explode('=', substr($arg, 2), 2), 2, null);
        if (array_key_exists($k, $opts)) {
            $opts[$k] = $v;
        }
    }
}

if (!in_array($opts['hubungan'], ['ayah', 'ibu', 'wali', 'ortu'], true)) {
    die("❌ --hubungan harus salah satu dari: ayah, ibu, wali, ortu" . PHP_EOL);
}

// ── Ambil daftar siswa aktif tanpa ortu terhubung ─────────
$sql = 'SELECT s.id, s.nisn, s.nis, u.nama_lengkap,
               k.nama_kelas
        FROM siswa s
        INNER JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL
        LEFT JOIN siswa_ortu so
               ON so.siswa_id = s.id AND so.deleted_at IS NULL
        LEFT JOIN siswa_kelas sk
               ON sk.siswa_id = s.id AND sk.deleted_at IS NULL
        LEFT JOIN kelas k ON k.id = sk.kelas_id
        LEFT JOIN tahun_ajaran ta ON ta.id = sk.tahun_ajaran_id AND ta.is_active = 1
        WHERE s.deleted_at IS NULL AND s.status = \'aktif\'
          AND so.id IS NULL';
$params = [];

if ($opts['kelas'] !== null) {
    $sql .= ' AND k.nama_kelas LIKE :kelas';
    $params[':kelas'] = '%' . $opts['kelas'] . '%';
}
if ($opts['nisn'] !== null) {
    $sql .= ' AND s.nisn = :nisn';
    $params[':nisn'] = $opts['nisn'];
}
if ($opts['nis'] !== null) {
    $sql .= ' AND s.nis = :nis';
    $params[':nis'] = $opts['nis'];
}
$sql .= ' GROUP BY s.id, s.nisn, s.nis, u.nama_lengkap, k.nama_kelas ORDER BY u.nama_lengkap';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$siswaList = $stmt->fetchAll();

if (!$siswaList) {
    echo "ℹ️  Tidak ada siswa aktif yang belum punya akun ortu terhubung.\n";
    exit(0);
}

echo "──────────────────────────────────────────────────────\n";
echo "📋 " . count($siswaList) . " siswa akan dibuatkan akun ortu"
    . ($opts['dry-run'] ? " (DRY-RUN — tidak ada perubahan)" : "") . "\n";
echo "──────────────────────────────────────────────────────\n";

// ── Helper ────────────────────────────────────────────────
function emailUnik(PDO $pdo, string $base): string
{
    $email = $base;
    $i = 1;
    while (true) {
        $c = $pdo->prepare('SELECT id FROM users WHERE email = :e LIMIT 1');
        $c->execute([':e' => $email]);
        if (!$c->fetch()) {
            return $email;
        }
        $email = $base . (++$i);
    }
}

function passwordAcak(int $len = 8): string
{
    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    $out = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $len; $i++) {
        $out .= $chars[random_int(0, $max)];
    }
    return $out;
}

// ── Proses per siswa ──────────────────────────────────────
$sukses = 0;
$gagal = 0;
$hasil = [];

foreach ($siswaList as $s) {
    $namaSiswa = $s['nama_lengkap'] ?: ('Siswa #' . $s['id']);
    $identitas = $s['nis'] ?: ($s['nisn'] ?: (string) $s['id']);
    $email = emailUnik($pdo, 'ortu.' . preg_replace('/[^a-zA-Z0-9]/', '', $identitas) . '@ortu.sekolah.local');
    $plainPass = $opts['password'] ?? passwordAcak(8);

    try {
        if (!$opts['dry-run']) {
            $pdo->beginTransaction();

            $ins = $pdo->prepare(
                'INSERT INTO users (email, password, nama_lengkap, role, is_active,'
                . ' created_at, updated_at)'
                . ' VALUES (:email, :password, :nama, \'ortu\', 1, NOW(), NOW())'
            );
            $ins->execute([
                ':email'    => $email,
                ':password' => password_hash($plainPass, PASSWORD_DEFAULT),
                ':nama'     => 'Ortu/Wali — ' . $namaSiswa,
            ]);
            $userId = (int) $pdo->lastInsertId();

            // Hubungkan (idempotent: hidupkan ulang baris soft-delete bila ada)
            $cek = $pdo->prepare(
                'SELECT id, deleted_at FROM siswa_ortu'
                . ' WHERE siswa_id = :s AND user_id = :u LIMIT 1'
            );
            $cek->execute([':s' => $s['id'], ':u' => $userId]);
            $ada = $cek->fetch();
            if ($ada) {
                $upd = $pdo->prepare(
                    'UPDATE siswa_ortu SET deleted_at = NULL, hubungan = :h'
                    . ' WHERE id = :id'
                );
                $upd->execute([':h' => $opts['hubungan'], ':id' => $ada['id']]);
            } else {
                $link = $pdo->prepare(
                    'INSERT INTO siswa_ortu (siswa_id, user_id, hubungan,'
                    . ' created_at, updated_at)'
                    . ' VALUES (:s, :u, :h, NOW(), NOW())'
                );
                $link->execute([
                    ':s' => $s['id'],
                    ':u' => $userId,
                    ':h' => $opts['hubungan'],
                ]);
            }

            $pdo->commit();
        }

        $hasil[] = sprintf(
            "✅ %-28s | %-8s | %s | pass: %s",
            substr($namaSiswa, 0, 28),
            $s['nama_kelas'] ?? '-',
            $email,
            $plainPass
        );
        $sukses++;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $hasil[] = sprintf(
            "❌ %-28s | gagal: %s",
            substr($namaSiswa, 0, 28),
            $e->getMessage()
        );
        $gagal++;
    }
}

echo implode(PHP_EOL, $hasil), PHP_EOL;
echo "──────────────────────────────────────────────────────\n";
echo "📊 Selesai: {$sukses} dibuat, {$gagal} gagal.\n";

if (!$opts['dry-run'] && $sukses > 0) {
    echo "\n⚠️  SIMPAN daftar email & password di atas — hanya ditampilkan SEKALI.\n";
    echo "   Bagikan kredensial ke orang tua dan minta mereka ganti password\n";
    echo "   setelah login pertama (menu Profil → Ubah Password).\n";
}
