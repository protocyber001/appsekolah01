<?php

require_once __DIR__ . '/../../app/Core/Database.php';

class CreatePengaturanTable
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function up()
    {
        $sql = "
        CREATE TABLE IF NOT EXISTS pengaturan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama_pengaturan VARCHAR(255) NOT NULL UNIQUE,
            nilai_pengaturan TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;
        ";

        try {
            $this->db->exec($sql);
            echo "Tabel 'pengaturan' berhasil dibuat." . PHP_EOL;
            $this->seed();
        } catch (PDOException $e) {
            die("Gagal membuat tabel 'pengaturan': " . $e->getMessage());
        }
    }

    public function seed()
    {
        $sql = "
        INSERT INTO pengaturan (nama_pengaturan, nilai_pengaturan) VALUES
        ('nama_sekolah', 'Nama Sekolah Default'),
        ('alamat_sekolah', 'Alamat Sekolah Default'),
        ('telepon_sekolah', ''),
        ('email_sekolah', ''),
        ('logo_sekolah', '/assets/images/logo_default.png'),
        ('banner_web', '/assets/images/banner_default.jpg'),
        ('peta_lokasi', '');
        ";

        try {
            $this->db->exec($sql);
            echo "Seeder untuk tabel 'pengaturan' berhasil dijalankan." . PHP_EOL;
        } catch (PDOException $e) {
            die("Gagal menjalankan seeder 'pengaturan': " . $e->getMessage());
        }
    }

    public function down()
    {
        $sql = "DROP TABLE IF EXISTS pengaturan;";
        try {
            $this->db->exec($sql);
            echo "Tabel 'pengaturan' berhasil dihapus." . PHP_EOL;
        } catch (PDOException $e) {
            die("Gagal menghapus tabel 'pengaturan': " . $e->getMessage());
        }
    }
}

// Untuk menjalankan migrasi ini dari CLI:
// php database/migrations/20260311000000_create_pengaturan_table.php up
// php database/migrations/20260311000000_create_pengaturan_table.php down

if (isset($argv[1])) {
    $migration = new CreatePengaturanTable();
    if ($argv[1] === 'up') {
        $migration->up();
    } elseif ($argv[1] === 'down') {
        $migration->down();
    }
}
