<?php

/**
 * ============================================================
 * Script CLI — Bayar SPP dari "Daftar SPP belum diterima"
 * ============================================================
 * Menandai tagihan SPP berstatus `belum` sebagai dibayar
 * (status otomatis `lunas` bila tanggal bayar <= tanggal 10,
 * selain itu `terlambat` — konsisten dengan dialog bayar di /spp).
 *
 * Pencocokan nama bersifat WILDCARD (nama mengandung kata tsb,
 * tidak peka huruf besar/kecil).
 *
 * Jalankan (dari root project):
 *   php database/scripts/exe_spp.php nama=zahra bulan=12/2025
 *
 * Aturan parameter bulan (WAJIB, salah satu format):
 *   bulan=12/2025   -> hanya bulan 12 tahun 2025
 *   bulan=2025      -> semua bulan di tahun 2025
 *   bulan=12        -> DITOLAK (harus dengan tahun, atau tahun saja)
 *
 * Opsi tambahan:
 *   tanggal=YYYY-MM-DD   tanggal bayar (default: hari ini)
 *   metode=tunai         tunai|transfer (default: tunai)
 *   ya                   eksekusi sungguhan; tanpa `ya` hanya PREVIEW
 *
 * Contoh:
 *   php database/scripts/exe_spp.php nama=zahra bulan=12/2025
 *   php database/scripts/exe_spp.php nama=zahra bulan=2025
 *   php database/scripts/exe_spp.php nama=zahra bulan=12/2025 ya
 *   php database/scripts/exe_spp.php nama=zahra bulan=2025 \
 *       tanggal=2026-01-05 metode=transfer ya
 */

// ── Load .env ─────────────────────────────────────────────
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

// ── Database Connection ───────────────────────────────────
$host = $_ENV['DB_HOST'] ?? 'localhost';
$port = $_ENV['DB_PORT'] ?? '3306';
$name = $_ENV['DB_NAME'] ?? 'sekolah_db';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? '';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('❌ Koneksi database gagal: ' . $e->getMessage() . PHP_EOL);
}

// ── Parse argumen (format: kunci=nilai, juga menerima --kunci=nilai) ──
$opts = [
    'nama'    => null,
    'bulan'   => null,
    'tanggal' => date('Y-m-d'),
    'metode'  => 'tunai',
    'ya'      => false,
];
foreach (array_slice($argv, 1) as $arg) {
    $arg = ltrim($arg, '-');
    if ($arg === 'ya') {
        $opts['ya'] = true;
        continue;
    }
    if (!str_contains($arg, '=')) {
        continue;
    }
    [$k, $v] = array_pad(explode('=', $arg, 2), 2, '');
    $k = strtolower(trim($k));
    $v = trim($v, " \t\n\r\0\x0B\"");
    if (array_key_exists($k, $opts) && $k !== 'ya') {
        $opts[$k] = $v;
    }
}

$nama = (string) $opts['nama'];
$bulanArg = (string) $opts['bulan'];

if ($nama === '') {
    die("❌ Parameter nama wajib. Contoh: php database/scripts/exe_spp.php nama=zahra bulan=12/2025\n");
}
if ($bulanArg === '') {
    die("❌ Parameter bulan wajib. Format: bulan=MM/YYYY (bulan spesifik) atau bulan=YYYY (semua bulan di tahun itu)\n");
}

// ── Validasi & resolusi filter bulan ──────────────────────
$filterTahun = null;
$filterBulan = null;
if (preg_match('/^(\d{1,2})\/(\d{4})$/', $bulanArg, $m)) {
    $filterBulan = (int) $m[1];
    $filterTahun = (int) $m[2];
    if ($filterBulan < 1 || $filterBulan > 12) {
        die("❌ Bulan harus 1..12, diterima: {$m[1]}\n");
    }
} elseif (preg_match('/^(\d{4})$/', $bulanArg, $m)) {
    $filterTahun = (int) $m[1];
} else {
    die(
        "❌ Parameter bulan harus dengan tahun (bulan=MM/YYYY), " .
        "atau tahun saja untuk semua bulan di tahun dimaksud (bulan=YYYY). " .
        "Diterima: bulan={$bulanArg}\n"
    );
}

$tanggalBayar = (string) $opts['tanggal'];
if (strtotime($tanggalBayar) === false) {
    die("❌ Tanggal tidak valid: {$tanggalBayar} (format YYYY-MM-DD)\n");
}
$metode = (string) $opts['metode'];
if (!in_array($metode, ['tunai', 'transfer'], true)) {
    die("❌ metode harus tunai atau transfer, diterima: {$metode}\n");
}

$hari = (int) date('d', strtotime($tanggalBayar));
$statusBaru = $hari <= 10 ? 'lunas' : 'terlambat';

$bulanIndo = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];

// ── Cari tagihan berstatus belum yang cocok ───────────────
$sql = "SELECT sp.id, sp.bulan, sp.tahun, sp.nominal, sp.tahun_ajaran_id,
               u.nama_lengkap, k.nama_kelas
        FROM spp_payments sp
        INNER JOIN siswa s ON s.id = sp.siswa_id AND s.deleted_at IS NULL
        INNER JOIN users u ON u.id = s.user_id AND u.deleted_at IS NULL
        LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
               AND sk.id = (
                   SELECT MAX(sk2.id) FROM siswa_kelas sk2
                   WHERE sk2.siswa_id = s.id
               )
        LEFT JOIN kelas k ON k.id = sk.kelas_id
        WHERE sp.status = 'belum'
          AND sp.deleted_at IS NULL
          AND u.nama_lengkap LIKE :nama
          AND sp.tahun = :tahun";
$params = [
    ':nama' => '%' . $nama . '%',
    ':tahun' => $filterTahun,
];
if ($filterBulan !== null) {
    $sql .= ' AND sp.bulan = :bulan';
    $params[':bulan'] = $filterBulan;
}
$sql .= ' ORDER BY u.nama_lengkap, sp.tahun, sp.bulan';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

if ($rows === []) {
    $rentang = $filterBulan !== null
        ? sprintf('%s %d', $bulanIndo[$filterBulan], $filterTahun)
        : sprintf('semua bulan tahun %d', $filterTahun);
    die("ℹ️  Tidak ada tagihan berstatus belum untuk nama mengandung \"{$nama}\" pada {$rentang}.\n");
}

// ── Tampilkan preview ─────────────────────────────────────
$rentang = $filterBulan !== null
    ? sprintf('%s %d', $bulanIndo[$filterBulan], $filterTahun)
    : sprintf('semua bulan tahun %d', $filterTahun);
$total = 0.0;
echo "=============================================\n";
echo " PREVIEW — Bayar SPP via CLI\n";
echo " Nama mengandung : {$nama}\n";
echo " Periode         : {$rentang}\n";
echo " Tanggal bayar   : {$tanggalBayar}\n";
echo " Metode          : {$metode}\n";
echo " Status diset    : {$statusBaru}\n";
echo "=============================================\n";
foreach ($rows as $i => $r) {
    $total += (float) $r['nominal'];
    printf(
        "%3d. %-28s %-8s %s %s  Rp %s\n",
        $i + 1,
        mb_substr((string) $r['nama_lengkap'], 0, 28),
        (string) ($r['nama_kelas'] ?? '-'),
        $bulanIndo[(int) $r['bulan']],
        $r['tahun'],
        number_format((float) $r['nominal'], 0, ',', '.')
    );
}
echo "---------------------------------------------\n";
printf("Total %d tagihan: Rp %s\n", count($rows), number_format($total, 0, ',', '.'));

if (!$opts['ya']) {
    echo "\n⚠️  Belum dieksekusi (mode preview). Tambahkan argumen `ya` untuk membayar:\n";
    echo '   php database/scripts/exe_spp.php nama=' . $nama . ' bulan=' . $bulanArg . " ya\n";
    exit(0);
}

// ── Eksekusi pembayaran (transaksional) ───────────────────
$update = $pdo->prepare('
    UPDATE spp_payments
    SET status = :status,
        tanggal_bayar = :tanggal_bayar,
        metode_bayar = :metode,
        keterangan = :keterangan,
        updated_at = NOW()
    WHERE id = :id
    AND status = :status_lama
    AND deleted_at IS NULL
');
$jumlah = 0;
$pdo->beginTransaction();
try {
    foreach ($rows as $r) {
        $keterangan = 'Bayar via CLI: ' . $bulanIndo[(int) $r['bulan']] . ' ' . $r['tahun'];
        $update->execute([
            ':status'       => $statusBaru,
            ':tanggal_bayar' => $tanggalBayar,
            ':metode'       => $metode,
            ':keterangan'   => $keterangan,
            ':id'           => (int) $r['id'],
            ':status_lama'  => 'belum',
        ]);
        $jumlah += $update->rowCount();
    }
    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die('❌ Gagal menyimpan pembayaran: ' . $e->getMessage() . PHP_EOL);
}

printf("\n✅ Selesai: %d tagihan dibayar (status %s, tanggal %s).\n", $jumlah, $statusBaru, $tanggalBayar);
echo "Statistik di halaman /spp akan ikut berubah saat halaman dimuat ulang.\n";
