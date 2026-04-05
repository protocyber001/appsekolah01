-- Migration 010: Buat semua tabel PPDB (Penerimaan Siswa Baru)
-- Fitur: Pendaftaran online, upload berkas, seleksi, pengumaman, pembayaran, registrasi ulang

-- ==========================================
-- 1. TABEL: calon_siswa
-- ==========================================
CREATE TABLE IF NOT EXISTS calon_siswa (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL COMMENT 'Email pendaftar (unique)',
    password VARCHAR(255) NOT NULL COMMENT 'Password hashed dengan bcrypt',
    nama_lengkap VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    tanggal_lahir DATE NOT NULL,
    tempat_lahir VARCHAR(100),
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    agama VARCHAR(50),
    alamat TEXT,
    no_kk VARCHAR(20),
    kewarganegaraan VARCHAR(50) DEFAULT 'Indonesia',
    tahun_ajaran_id INT UNSIGNED NOT NULL COMMENT 'Tahun ajaran yang mendaftar',
    
    -- Status dokumen & seleksi
    status ENUM('draft', 'lengkap', 'seleksi', 'diterima', 'ditolak', 'aktif') DEFAULT 'draft' COMMENT 'Status pendaftaran',
    status_pembayaran ENUM('belum', 'lunas', 'gratis') DEFAULT 'belum' COMMENT 'Status pembayaran daftar',
    
    -- Audit trail
    email_verified_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    
    CONSTRAINT fk_calon_siswa_tahun_ajaran FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id),
    CONSTRAINT fk_calon_siswa_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id),
    
    INDEX idx_email (email),
    INDEX idx_status (status),
    INDEX idx_tahun_ajaran_id (tahun_ajaran_id),
    INDEX idx_created_at (created_at),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel calon siswa yang mendaftar PPDB';


-- ==========================================
-- 2. TABEL: berkas_calon
-- ==========================================
CREATE TABLE IF NOT EXISTS berkas_calon (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    calon_id INT UNSIGNED NOT NULL,
    jenis_berkas VARCHAR(50) NOT NULL COMMENT 'ijazah, akta_kelahiran, rapor, kk, ktp_ortu, akte_lahir, dll',
    file_path VARCHAR(255) NOT NULL COMMENT 'Path file relatif dari /storage/uploads/berkas/',
    nama_file_original VARCHAR(255),
    ukuran INT COMMENT 'Ukuran file dalam bytes',
    mime_type VARCHAR(50),
    
    -- Status verifikasi
    status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
    catatan TEXT COMMENT 'Catatan dari verifikator jika ditolak',
    
    -- Audit trail
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    verified_at DATETIME NULL,
    verified_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    
    CONSTRAINT fk_berkas_calon_calon_id FOREIGN KEY (calon_id) REFERENCES calon_siswa(id) ON DELETE CASCADE,
    CONSTRAINT fk_berkas_calon_verified_by FOREIGN KEY (verified_by) REFERENCES users(id),
    CONSTRAINT fk_berkas_calon_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id),
    
    INDEX idx_calon_id (calon_id),
    INDEX idx_jenis_berkas (jenis_berkas),
    INDEX idx_status (status),
    INDEX idx_uploaded_at (uploaded_at),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel dokumen/berkas calon siswa';


-- ==========================================
-- 3. TABEL: seleksi_ppdb
-- ==========================================
CREATE TABLE IF NOT EXISTS seleksi_ppdb (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    nama VARCHAR(255) NOT NULL COMMENT 'Nama periode seleksi, misal: Reguler, Jalur Khusus',
    tanggal_mulai DATE NOT NULL COMMENT 'Tanggal mulai penerimaan pendaftaran',
    tanggal_selesai DATE NOT NULL COMMENT 'Tanggal tutup penerimaan pendaftaran',
    tanggal_pengumuman DATE NOT NULL COMMENT 'Tanggal resmi pengumuman hasil seleksi',
    keterangan TEXT,
    
    -- Status
    status ENUM('draft', 'aktif', 'selesai') DEFAULT 'draft',
    
    -- Audit trail
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT UNSIGNED NOT NULL,
    
    CONSTRAINT fk_seleksi_ppdb_tahun_ajaran FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id),
    CONSTRAINT fk_seleksi_ppdb_created_by FOREIGN KEY (created_by) REFERENCES users(id),
    
    INDEX idx_tahun_ajaran_id (tahun_ajaran_id),
    INDEX idx_status (status),
    INDEX idx_tanggal_pengumuman (tanggal_pengumuman),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel periode/batch seleksi PPDB';


-- ==========================================
-- 4. TABEL: hasil_seleksi
-- ==========================================
CREATE TABLE IF NOT EXISTS hasil_seleksi (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    calon_id INT UNSIGNED NOT NULL,
    seleksi_id INT UNSIGNED NOT NULL,
    
    -- Hasil seleksi
    status_seleksi ENUM('diterima', 'ditolak', 'cadangan') DEFAULT 'ditolak',
    nilai_akhir DECIMAL(5, 2) COMMENT 'Nilai akhir hasil seleksi',
    urutan_rangking INT COMMENT 'Urutan ranking (1, 2, 3, ...)',
    
    -- Catatan
    catatan TEXT COMMENT 'Catatan dari admin',
    
    -- Audit trail
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    CONSTRAINT fk_hasil_seleksi_calon_id FOREIGN KEY (calon_id) REFERENCES calon_siswa(id) ON DELETE CASCADE,
    CONSTRAINT fk_hasil_seleksi_seleksi_id FOREIGN KEY (seleksi_id) REFERENCES seleksi_ppdb(id) ON DELETE CASCADE,
    CONSTRAINT uk_hasil_seleksi UNIQUE KEY (calon_id, seleksi_id),
    
    INDEX idx_seleksi_id (seleksi_id),
    INDEX idx_status_seleksi (status_seleksi),
    INDEX idx_urutan_rangking (urutan_rangking),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel hasil seleksi PPDB per calon siswa';


-- ==========================================
-- 5. TABEL: pembayaran_pendaftaran
-- ==========================================
CREATE TABLE IF NOT EXISTS pembayaran_pendaftaran (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    calon_id INT UNSIGNED NOT NULL,
    seleksi_id INT UNSIGNED NOT NULL,
    nominal DECIMAL(12, 2) NOT NULL COMMENT 'Nominal uang pendaftaran',
    
    -- Pembayaran gateway
    metode_pembayaran VARCHAR(50) COMMENT 'transfer, e-wallet, gateway, gratis',
    gateway_type VARCHAR(50) COMMENT 'Tipe gateway: midtrans, ipaymu, dll (jika ada)',
    no_referensi VARCHAR(100) COMMENT 'Transaction ID dari gateway',
    
    -- Status
    status ENUM('pending', 'verified', 'expired', 'refunded', 'gratis') DEFAULT 'pending',
    
    -- Bukti pembayaran manual
    bukti_transfer VARCHAR(255) COMMENT 'Path file bukti transfer (jika manual)',
    
    -- Audit trail
    tanggal_bayar DATETIME NULL COMMENT 'Waktu pembayaran confirmed',
    expired_at DATETIME NULL COMMENT 'Waktu pembayaran expired',
    verified_at DATETIME NULL COMMENT 'Waktu verifikasi oleh admin',
    verified_by INT UNSIGNED NULL COMMENT 'User yang verifikasi',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    
    CONSTRAINT fk_pembayaran_calon_id FOREIGN KEY (calon_id) REFERENCES calon_siswa(id) ON DELETE CASCADE,
    CONSTRAINT fk_pembayaran_seleksi_id FOREIGN KEY (seleksi_id) REFERENCES seleksi_ppdb(id),
    CONSTRAINT fk_pembayaran_verified_by FOREIGN KEY (verified_by) REFERENCES users(id),
    CONSTRAINT fk_pembayaran_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id),
    
    INDEX idx_calon_id (calon_id),
    INDEX idx_seleksi_id (seleksi_id),
    INDEX idx_status (status),
    INDEX idx_no_referensi (no_referensi),
    INDEX idx_tanggal_bayar (tanggal_bayar),
    INDEX idx_created_at (created_at),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel pembayaran uang pendaftaran';


-- ==========================================
-- 6. TABEL: registrasi_ulang
-- ==========================================
CREATE TABLE IF NOT EXISTS registrasi_ulang (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    calon_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL COMMENT 'User baru yang dibuat dari calon_siswa',
    siswa_id INT UNSIGNED NULL COMMENT 'ID siswa di tabel siswa (setelah finalisasi)',
    
    -- NISN & NIS
    nisn VARCHAR(20) UNIQUE COMMENT 'Nomor Induk Siswa Nasional (generate otomatis)',
    nis VARCHAR(20) UNIQUE COMMENT 'Nomor Induk Sekolah (generate otomatis)',
    
    -- Data registrasi
    kelas_id INT UNSIGNED NOT NULL COMMENT 'Kelas yang di-assign',
    tanggal_registrasi DATE NOT NULL COMMENT 'Tanggal registrasi ulang dilakukan',
    status ENUM('draft', 'selesai', 'dibatalkan') DEFAULT 'draft',
    catatan TEXT,
    
    -- Audit trail
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    
    CONSTRAINT fk_registrasi_ulang_calon_id FOREIGN KEY (calon_id) REFERENCES calon_siswa(id) ON DELETE RESTRICT,
    CONSTRAINT fk_registrasi_ulang_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_registrasi_ulang_siswa_id FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE SET NULL,
    CONSTRAINT fk_registrasi_ulang_kelas_id FOREIGN KEY (kelas_id) REFERENCES kelas(id),
    CONSTRAINT fk_registrasi_ulang_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id),
    
    INDEX idx_calon_id (calon_id),
    INDEX idx_user_id (user_id),
    INDEX idx_siswa_id (siswa_id),
    INDEX idx_kelas_id (kelas_id),
    INDEX idx_nisn (nisn),
    INDEX idx_status (status),
    INDEX idx_tanggal_registrasi (tanggal_registrasi),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tabel registrasi ulang siswa diterima (konversi calon -> siswa aktif)';
