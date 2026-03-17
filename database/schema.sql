-- ════════════════════════════════════════════════════════════════════════════════
-- DATABASE SCHEMA — Sistem Manajemen Sekolah
-- ════════════════════════════════════════════════════════════════════════════════
-- ATURAN:
-- - ENGINE=InnoDB untuk FK support
-- - charset=utf8mb4 untuk emoji support
-- - created_at, updated_at di semua tabel
-- - ON DELETE CASCADE / RESTRICT sesuai logika bisnis
-- ════════════════════════════════════════════════════════════════════════════════

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS peminjaman_buku;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS pengumuman;
DROP TABLE IF EXISTS spp_payments;
DROP TABLE IF EXISTS nilai_siswa;
DROP TABLE IF EXISTS absensi_siswa;
DROP TABLE IF EXISTS jadwal_pelajaran;
DROP TABLE IF EXISTS guru_mapel;
DROP TABLE IF EXISTS wali_kelas;
DROP TABLE IF EXISTS siswa_kelas;
DROP TABLE IF EXISTS siswa;
DROP TABLE IF EXISTS guru;
DROP TABLE IF EXISTS mata_pelajaran;
DROP TABLE IF EXISTS kelas;
DROP TABLE IF EXISTS tahun_ajaran;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: users — Multi-role (admin, guru, siswa, ortu)
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'bcrypt hash',
    nama_lengkap VARCHAR(255) NOT NULL,
    role ENUM('admin', 'guru', 'siswa', 'ortu') NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: tahun_ajaran — 2024/2025, 2025/2026, dst
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE tahun_ajaran (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tahun VARCHAR(10) NOT NULL COMMENT 'Format: 2024/2025',
    semester ENUM('1', '2') NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    is_active TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_tahun_semester (tahun, semester)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: kelas — X-A, XI-IPA-1, XII-IPS-2, dst
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE kelas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kelas VARCHAR(50) NOT NULL COMMENT 'X-A, XI-IPA-1, XII-IPS-2',
    tingkat ENUM('10', '11', '12') NOT NULL,
    jurusan VARCHAR(50) NULL COMMENT 'IPA, IPS, Bahasa (kosong untuk kelas 10)',
    kapasitas INT DEFAULT 36,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: mata_pelajaran — Matematika, Fisika, Bahasa Indonesia, dst
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE mata_pelajaran (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_mapel VARCHAR(20) NOT NULL UNIQUE,
    nama_mapel VARCHAR(100) NOT NULL,
    kelompok ENUM('A', 'B', 'C') NOT NULL COMMENT 'A=Umum, B=Peminatan, C=Lintas Minat',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: guru — Data guru (1:1 dengan users role=guru)
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE guru (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    nip VARCHAR(30) UNIQUE NULL,
    gelar_depan VARCHAR(20) NULL,
    gelar_belakang VARCHAR(50) NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    tempat_lahir VARCHAR(100),
    tanggal_lahir DATE,
    no_hp VARCHAR(20),
    alamat TEXT,
    foto VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_nip (nip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: siswa — Data siswa (1:1 dengan users role=siswa)
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE siswa (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    nisn VARCHAR(20) NOT NULL UNIQUE,
    nis VARCHAR(20) NOT NULL UNIQUE,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    tempat_lahir VARCHAR(100),
    tanggal_lahir DATE,
    agama VARCHAR(20),
    alamat TEXT,
    no_hp VARCHAR(20),
    email_ortu VARCHAR(255),
    nama_ayah VARCHAR(255),
    nama_ibu VARCHAR(255),
    pekerjaan_ayah VARCHAR(100),
    pekerjaan_ibu VARCHAR(100),
    no_hp_ortu VARCHAR(20),
    foto VARCHAR(255) NULL,
    tanggal_masuk DATE,
    status ENUM('aktif', 'alumni', 'pindah', 'keluar') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_nisn (nisn),
    INDEX idx_nis (nis),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: siswa_kelas — Relasi many-to-many siswa & kelas per tahun ajaran
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE siswa_kelas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT UNSIGNED NOT NULL,
    kelas_id INT UNSIGNED NOT NULL,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
    UNIQUE KEY unique_siswa_tahun (siswa_id, tahun_ajaran_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: wali_kelas — Relasi Wali Kelas (1 guru = 1 wali per tahun ajaran)
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE wali_kelas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guru_id INT UNSIGNED NOT NULL,
    kelas_id INT UNSIGNED NOT NULL,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    mulai_tgl DATE NOT NULL DEFAULT (CURDATE()) COMMENT '1 Juli tahun ajaran dimulai',
    akhir_tgl DATE NULL COMMENT 'Kosong = masih berjalan',
    deleted_at DATETIME NULL DEFAULT NULL,
    deleted_by INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
    FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
    
    UNIQUE KEY unique_wali_tahun (guru_id, kelas_id, tahun_ajaran_id),
    UNIQUE KEY unique_guru_tahun (guru_id, tahun_ajaran_id, deleted_at),
    INDEX idx_guru_id (guru_id),
    INDEX idx_kelas_id (kelas_id),
    INDEX idx_tahun_ajaran_id (tahun_ajaran_id),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Relasi Wali Kelas - 1 guru supervised 1 kelas per tahun ajaran';

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: guru_mapel — Relasi many-to-many guru & mata pelajaran
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE guru_mapel (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guru_id INT UNSIGNED NOT NULL,
    mapel_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mata_pelajaran(id) ON DELETE CASCADE,
    UNIQUE KEY unique_guru_mapel (guru_id, mapel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: jadwal_pelajaran — Jadwal per kelas per hari
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE jadwal_pelajaran (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kelas_id INT UNSIGNED NOT NULL,
    mapel_id INT UNSIGNED NOT NULL,
    guru_id INT UNSIGNED NOT NULL,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    hari ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu') NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    ruang VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mata_pelajaran(id) ON DELETE CASCADE,
    FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE CASCADE,
    FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
    INDEX idx_kelas_hari (kelas_id, hari),
    INDEX idx_guru_hari (guru_id, hari)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: absensi_siswa — Hadir, Sakit, Izin, Alpa
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE absensi_siswa (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipe_absensi ENUM('harian', 'per_jadwal') DEFAULT 'harian',
    siswa_id INT UNSIGNED NOT NULL,
    kelas_id INT UNSIGNED NOT NULL,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    jadwal_id INT UNSIGNED NULL,
    tanggal DATE NOT NULL,
    status ENUM('Hadir', 'Sakit', 'Izin', 'Alpa') NOT NULL,
    keterangan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL,
    deleted_by INT UNSIGNED NULL DEFAULT NULL,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
    FOREIGN KEY (jadwal_id) REFERENCES jadwal_pelajaran(id) ON DELETE CASCADE,
    UNIQUE KEY unique_siswa_tanggal_ta (siswa_id, tanggal, tahun_ajaran_id),
    INDEX idx_tanggal (tanggal),
    INDEX idx_siswa_ta (siswa_id, tahun_ajaran_id),
    INDEX idx_status (status),
    INDEX idx_kelas_tanggal (kelas_id, tanggal),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: nilai_siswa — Nilai UH, UTS, UAS, Tugas, Praktik
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE nilai_siswa (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT UNSIGNED NOT NULL,
    mapel_id INT UNSIGNED NOT NULL,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    jenis_nilai ENUM('UH', 'UTS', 'UAS', 'Tugas', 'Praktik') NOT NULL,
    nilai DECIMAL(5,2) NOT NULL COMMENT 'Skala 0-100',
    bobot INT DEFAULT 100 COMMENT 'Persentase bobot untuk rata-rata',
    keterangan VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mata_pelajaran(id) ON DELETE CASCADE,
    FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
    INDEX idx_siswa_mapel (siswa_id, mapel_id),
    INDEX idx_jenis (jenis_nilai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: spp_payments — Pembayaran SPP bulanan
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE spp_payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    siswa_id INT UNSIGNED NOT NULL,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    bulan TINYINT NOT NULL COMMENT '1-12',
    tahun INT NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    tanggal_bayar DATE NULL,
    status ENUM('belum', 'lunas', 'terlambat') DEFAULT 'belum',
    metode_bayar ENUM('tunai', 'transfer', 'lainnya') NULL,
    bukti_bayar VARCHAR(255) NULL,
    keterangan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
    UNIQUE KEY unique_siswa_bulan_tahun (siswa_id, bulan, tahun),
    INDEX idx_status (status),
    INDEX idx_tanggal (tanggal_bayar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: pengumuman — Broadcast announcement
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE pengumuman (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    konten TEXT NOT NULL,
    target_role VARCHAR(100) NULL COMMENT 'JSON array: ["admin","guru","siswa","ortu"] atau null = semua',
    tanggal_publish DATETIME NOT NULL,
    tanggal_expired DATETIME NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_tanggal_publish (tanggal_publish),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: buku — Perpustakaan
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE buku (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_buku VARCHAR(50) NOT NULL UNIQUE,
    judul VARCHAR(255) NOT NULL,
    pengarang VARCHAR(255),
    penerbit VARCHAR(255),
    tahun_terbit YEAR NULL,
    isbn VARCHAR(20) UNIQUE NULL,
    kategori VARCHAR(100),
    stok INT DEFAULT 1,
    tersedia INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_kategori (kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ────────────────────────────────────────────────────────────────────────────────
-- TABEL: peminjaman_buku — Transaksi peminjaman
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE peminjaman_buku (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buku_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL COMMENT 'Peminjam (siswa/guru)',
    tanggal_pinjam DATE NOT NULL,
    tanggal_kembali_rencana DATE NOT NULL,
    tanggal_kembali_aktual DATE NULL,
    status ENUM('dipinjam', 'dikembalikan', 'terlambat') DEFAULT 'dipinjam',
    denda DECIMAL(10,2) DEFAULT 0,
    keterangan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buku_id) REFERENCES buku(id) ON DELETE RESTRICT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_tanggal_pinjam (tanggal_pinjam)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
