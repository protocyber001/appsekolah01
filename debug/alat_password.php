<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ALAT PASSWORD — Standalone CLI Tool untuk Manage Password
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * TIDAK terintegrasi dengan sistem. Standalone, direct database connection.
 * 
 * PENGGUNAAN:
 * 
 * 1. Setup administrator (interactive):
 *    php debug/alat_password.php
 *    > Minta password admin, jika salah keluar ke DOS
 * 
 * 2. Tampil list user by kategori (guru / siswa):
 *    php debug/alat_password.php cat:guru
 *    php debug/alat_password.php cat:siswa
 * 
 * 3. Lihat password user (tampilkan SEMUA yang cocok):
 *    php debug/alat_password.php nama:agus -lihat
 *    php debug/alat_password.php id:5 -lihat
 * 
 * 4. HANYA LIST user (tidak eksekusi ganti):
 *    php debug/alat_password.php nama:agus -ganti
 *    php debug/alat_password.php id:5 -ganti
 * 
 * ═══════════════════════════════════════════════════════════════════════════
 */

// ═══════════════════════════════════════════════════════════════════════════
// CONFIG DATABASE — LOAD FROM .env
// ═══════════════════════════════════════════════════════════════════════════

$env_file = __DIR__ . '/../.env';
$env_vars = [];

if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            [$key, $value] = explode('=', $line, 2);
            $env_vars[trim($key)] = trim($value);
        }
    }
}

// Database credentials
$db_host = $env_vars['DB_HOST'] ?? 'localhost';
$db_user = $env_vars['DB_USER'] ?? 'root';
$db_pass = $env_vars['DB_PASS'] ?? 'Dvqfgjv9aWnkxxt';
$db_name = $env_vars['DB_NAME'] ?? 'sekolah_db';
$db_port = $env_vars['DB_PORT'] ?? 3306;

// ═══════════════════════════════════════════════════════════════════════════
// CONNECT DATABASE
// ═══════════════════════════════════════════════════════════════════════════

try {
    $pdo = new PDO(
        "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    echo "❌ GAGAL KONEKSI DATABASE\n";
    echo "   Host: {$db_host}\n";
    echo "   User: {$db_user}\n";
    echo "   Error: " . $e->getMessage() . "\n";
    exit(1);
}

// ═══════════════════════════════════════════════════════════════════════════
// HELPER FUNCTIONS
// ═══════════════════════════════════════════════════════════════════════════

function readInputSecure($prompt = '') {
    echo $prompt;
    return trim(fgets(STDIN));
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function formatUser($user) {
    $role = strtoupper($user['role']);
    return sprintf("ID: %d | %-20s | Email: %-25s | Role: %s", 
        $user['id'], 
        substr($user['nama_lengkap'], 0, 20),
        substr($user['email'] ?? '-', 0, 25),
        $role
    );
}

function showDivider($title = '') {
    if ($title) {
        echo "\n╔" . str_repeat("═", 68) . "╗\n";
        echo "║  " . str_pad($title, 65, " ") . "║\n";
        echo "╚" . str_repeat("═", 68) . "╝\n\n";
    } else {
        echo "\n" . str_repeat("═", 70) . "\n\n";
    }
}

// ═══════════════════════════════════════════════════════════════════════════
// PARSE ARGUMENTS
// ═══════════════════════════════════════════════════════════════════════════

$search_by = null;     // 'nama', 'id', 'cat'
$search_value = null;
$mode = null;          // 'lihat', 'ganti'
$has_args = false;
$invalid_args = false;

for ($i = 1; $i < count($argv); $i++) {
    $arg = $argv[$i];
    $has_args = true;
    
    if (strpos($arg, 'nama:') === 0) {
        $search_by = 'nama';
        $search_value = substr($arg, 5);
    } elseif (strpos($arg, 'id:') === 0) {
        $search_by = 'id';
        $search_value = substr($arg, 3);
    } elseif (strpos($arg, 'cat:') === 0) {
        $search_by = 'cat';
        $search_value = substr($arg, 4);
    } elseif ($arg === '-lihat') {
        $mode = 'lihat';
    } elseif ($arg === '-ganti') {
        $mode = 'ganti';
    } else {
        $invalid_args = true;
    }
}

// ═══════════════════════════════════════════════════════════════════════════
// MODE 1: SETUP (Interactive administrator)
// ═══════════════════════════════════════════════════════════════════════════

if ((!$search_by && !$mode && !$has_args) || ($has_args && $invalid_args && !$search_by && !$mode)) {
    showDivider("SETUP ADMINISTRATOR");
    
    // Cek apakah admin sudah ada
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'admin' AND deleted_at IS NULL");
    $stmt->execute();
    $result = $stmt->fetch();
    
    if ($result['total'] > 0) {
        echo "⚠️  ADMINISTRATOR SUDAH TERDAFTAR DI SISTEM\n\n";
        echo "Gunakan:\n";
        echo "  php debug/alat_password.php nama:xxx -lihat\n";
        echo "  php debug/alat_password.php nama:xxx -ganti\n\n";
        exit(0);
    }
    
    echo "📝 BUAT PASSWORD ADMINISTRATOR (Setup awal)\n\n";
    
    $email = readInputSecure("Email Administrator     : ");
    if (empty($email)) {
        echo "❌ EMAIL TIDAK BOLEH KOSONG!\n\n";
        exit(1);
    }
    
    $nama = readInputSecure("Nama Lengkap            : ");
    if (empty($nama)) {
        echo "❌ NAMA TIDAK BOLEH KOSONG!\n\n";
        exit(1);
    }
    
    $password1 = readInputSecure("Password (minimal 8 kar): ");
    if (strlen($password1) < 8) {
        echo "❌ PASSWORD MINIMAL 8 KARAKTER!\n\n";
        exit(1);
    }
    
    $password2 = readInputSecure("Konfirmasi Password     : ");
    if ($password1 !== $password2) {
        echo "❌ PASSWORD TIDAK COCOK! KELUAR.\n\n";
        exit(1);
    }
    
    $hashed = hashPassword($password1);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (email, nama_lengkap, password, role, created_at, is_active)
            VALUES (:email, :nama, :password, 'admin', NOW(), 1)
        ");
        $stmt->execute([
            ':email' => $email,
            ':nama' => $nama,
            ':password' => $hashed,
        ]);
        
        $admin_id = $pdo->lastInsertId();
        
        echo "\n";
        echo "✅ ADMINISTRATOR BERHASIL DIBUAT!\n";
        echo "\n";
        echo "   ID       : $admin_id\n";
        echo "   Email    : $email\n";
        echo "   Nama     : $nama\n";
        echo "   Password : " . substr($hashed, 0, 35) . "...\n";
        echo "\n";
        
    } catch (PDOException $e) {
        echo "❌ ERROR: " . $e->getMessage() . "\n\n";
        exit(1);
    }
    
    exit(0);
}

// ═══════════════════════════════════════════════════════════════════════════
// MODE 2: LIST by KATEGORI (cat:guru / cat:siswa)
// ═══════════════════════════════════════════════════════════════════════════

if ($search_by === 'cat' && !$mode) {
    if ($search_value !== 'guru' && $search_value !== 'siswa') {
        echo "❌ KATEGORI HANYA 'guru' ATAU 'siswa'\n\n";
        exit(1);
    }
    
    showDivider("LIST USER — KATEGORI: " . strtoupper($search_value));
    
    $stmt = $pdo->prepare("
        SELECT id, email, nama_lengkap, role 
        FROM users 
        WHERE role = :role AND deleted_at IS NULL
        ORDER BY nama_lengkap ASC
    ");
    $stmt->execute([':role' => $search_value]);
    $users = $stmt->fetchAll();
    
    if (empty($users)) {
        echo "❌ Tidak ada user dengan role '{$search_value}'\n\n";
        exit(0);
    }
    
    echo "📋 Total: " . count($users) . " user\n\n";
    
    foreach ($users as $idx => $user) {
        echo ($idx + 1) . ". " . formatUser($user) . "\n";
    }
    echo "\n";
    
    exit(0);
}

// ═══════════════════════════════════════════════════════════════════════════
// MODE 3: LIHAT PASSWORD (show all matching users)
// ═══════════════════════════════════════════════════════════════════════════

if ($mode === 'lihat' && $search_by && $search_value) {
    showDivider("LIHAT PASSWORD");
    
    if ($search_by === 'id') {
        $stmt = $pdo->prepare("
            SELECT id, email, nama_lengkap, password, role 
            FROM users 
            WHERE id = :value AND deleted_at IS NULL
        ");
        $stmt->execute([':value' => $search_value]);
    } else {
        $stmt = $pdo->prepare("
            SELECT id, email, nama_lengkap, password, role 
            FROM users 
            WHERE nama_lengkap LIKE :value AND deleted_at IS NULL
            ORDER BY nama_lengkap ASC
        ");
        $stmt->execute([':value' => '%' . $search_value . '%']);
    }
    
    $users = $stmt->fetchAll();
    
    if (empty($users)) {
        echo "❌ User tidak ditemukan ({$search_by} = '{$search_value}')\n\n";
        exit(0);
    }
    
    echo "📋 Hasil search ({$search_by} = '{$search_value}')\n";
    echo "   Total: " . count($users) . " user\n\n";
    
    foreach ($users as $idx => $user) {
        echo ($idx + 1) . ". " . formatUser($user) . "\n";
        echo "    Password Hash: " . $user['password'] . "\n";
        echo "\n";
    }
    
    exit(0);
}

// ═══════════════════════════════════════════════════════════════════════════
// MODE 4: GANTI PASSWORD (HANYA LIST, TIDAK EKSEKUSI)
// ═══════════════════════════════════════════════════════════════════════════

if ($mode === 'ganti' && $search_by && $search_value) {
    showDivider("GANTI PASSWORD — LIST SAJA");
    
    if ($search_by === 'id') {
        $stmt = $pdo->prepare("
            SELECT id, email, nama_lengkap, role 
            FROM users 
            WHERE id = :value AND deleted_at IS NULL
        ");
        $stmt->execute([':value' => $search_value]);
    } else {
        $stmt = $pdo->prepare("
            SELECT id, email, nama_lengkap, role 
            FROM users 
            WHERE nama_lengkap LIKE :value AND deleted_at IS NULL
            ORDER BY nama_lengkap ASC
        ");
        $stmt->execute([':value' => '%' . $search_value . '%']);
    }
    
    $users = $stmt->fetchAll();
    
    if (empty($users)) {
        echo "❌ User tidak ditemukan ({$search_by} = '{$search_value}')\n\n";
        exit(0);
    }
    
    echo "📋 Daftar User yang cocok ({$search_by} = '{$search_value}')\n";
    echo "   Total: " . count($users) . " user\n\n";
    
    foreach ($users as $idx => $user) {
        echo ($idx + 1) . ". " . formatUser($user) . "\n";
    }
    
    echo "\n⚠️  UNTUK GANTI PASSWORD, GUNAKAN FORM DI APLIKASI\n";
    echo "   ATAU hubungi administrator\n\n";
    
    exit(0);
}

// ═══════════════════════════════════════════════════════════════════════════
// INVALID USAGE or HELP
// ═══════════════════════════════════════════════════════════════════════════

if ($has_args && $invalid_args) {
    echo "\n❌ ARGUMENT TIDAK VALID!\n\n";
}

showDivider("ALAT PASSWORD — CLI Tool");

echo "📖 PENGGUNAAN:\n\n";

echo "1️⃣  Setup Administrator (interactive):\n";
echo "   php debug/alat_password.php\n";
echo "   > Minta password admin, jika salah keluar\n\n";

echo "2️⃣  Tampil list user by kategori:\n";
echo "   php debug/alat_password.php cat:guru\n";
echo "   php debug/alat_password.php cat:siswa\n\n";

echo "3️⃣  Lihat password user (SEMUA yang cocok):\n";
echo "   php debug/alat_password.php nama:agus -lihat\n";
echo "   php debug/alat_password.php id:5 -lihat\n\n";

echo "4️⃣  HANYA LIST user (TIDAK eksekusi ganti):\n";
echo "   php debug/alat_password.php nama:agus -ganti\n";
echo "   php debug/alat_password.php id:5 -ganti\n\n";

echo "⚠️  CATATAN:\n";
echo "   - Standalone tool, TIDAK terintegrasi sistem\n";
echo "   - Direct database connection\n";
echo "   - Jangan expose file ini di production\n";
echo "   - Password ditampilkan dalam bentuk HASH\n\n";

exit(0);
