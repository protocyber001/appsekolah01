<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Migration 008 — Update UNIQUE constraint absensi_siswa
 * ═══════════════════════════════════════════════════════════════════════════
 * Deskripsi:
 * - Mengganti UNIQUE KEY unique_siswa_tanggal (siswa_id, tanggal)
 *   menjadi UNIQUE KEY unique_siswa_tanggal_ta (siswa_id, tanggal, tahun_ajaran_id)
 * - Alasan: Perlu support multiple tahun ajaran untuk siswa+tanggal yang sama
 * 
 * Eksekusi:
 * - php database/migrations/migration_008_update_absensi_unique_constraint.php
 * ═══════════════════════════════════════════════════════════════════════════
 */

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=sekolah_db;charset=utf8mb4',
        'root',
        'Dvqfgjv9aWnkxxt',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    echo "❌ Koneksi Database Gagal: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n╮━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━╭\n";
echo "│  MIGRATION 008 — Update UNIQUE Constraint absensi_siswa\n";
echo "╰━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━╯\n\n";

try {
    // Step 1: Hapus constraint lama
    echo "Step 1: Menghapus UNIQUE KEY lama (unique_siswa_tanggal)...\n";
    $pdo->exec("ALTER TABLE absensi_siswa DROP KEY unique_siswa_tanggal");
    echo "✓ UNIQUE KEY lama berhasil dihapus\n\n";
    
    // Step 2: Tambah constraint baru
    echo "Step 2: Menambahkan UNIQUE KEY baru (unique_siswa_tanggal_ta)...\n";
    $pdo->exec("
        ALTER TABLE absensi_siswa 
        ADD UNIQUE KEY unique_siswa_tanggal_ta (siswa_id, tanggal, tahun_ajaran_id)
    ");
    echo "✓ UNIQUE KEY baru berhasil ditambahkan\n\n";
    
    echo "╮─────────────────────────────────────────────────────────────╭\n";
    echo "│ ✓ MIGRATION 008 BERHASIL\n";
    echo "╰─────────────────────────────────────────────────────────────╯\n\n";
    
    echo "UNIQUE constraint absensi_siswa sekarang:\n";
    echo "  (siswa_id, tanggal, tahun_ajaran_id)\n";
    echo "\nSetiap kombinasi siswa + tanggal + tahun_ajaran sekarang unik.\n";
    echo "Data yang sama pada tahun ajaran berbeda dapat disimpan.\n\n";
    
} catch (PDOException $e) {
    echo "❌ MIGRATION 008 GAGAL\n";
    echo "Error: " . $e->getMessage() . "\n\n";
    exit(1);
}
