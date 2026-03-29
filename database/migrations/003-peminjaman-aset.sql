-- ============================================================================
-- MIGRATION 003: Peminjaman Aset (Asset Borrowing System)
-- ============================================================================
-- Tabel peminjaman: Record setiap peminjaman inventaris
-- Tabel peminjaman_detail: Detail item yang dipinjam per peminjaman
-- ============================================================================

-- Drop existing tables if they exist (for development)
DROP TABLE IF EXISTS peminjaman_detail;
DROP TABLE IF EXISTS peminjaman;

-- ============================================================================
-- TABLE: peminjaman
-- ============================================================================
CREATE TABLE peminjaman (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Peminjam info
    peminjam_id INT UNSIGNED NOT NULL,
    peminjam_nama VARCHAR(255) NOT NULL,
    peminjam_keterangan VARCHAR(500),
    
    -- Tanggal
    tanggal_pinjam DATETIME NOT NULL,
    tanggal_kembali_direncanakan DATETIME,
    tanggal_kembali_aktual DATETIME,
    
    -- Status
    status ENUM('dipinjam', 'dikembalikan', 'hilang', 'ditahan') DEFAULT 'dipinjam',
    
    -- Keterangan
    keperluan VARCHAR(500),
    catatan_pengembalian TEXT,
    
    -- Audit
    created_by INT UNSIGNED,
    updated_by INT UNSIGNED,
    deleted_at DATETIME,
    deleted_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign Keys
    CONSTRAINT fk_peminjaman_peminjam FOREIGN KEY (peminjam_id) 
        REFERENCES siswa(id) ON DELETE RESTRICT,
    CONSTRAINT fk_peminjaman_created_by FOREIGN KEY (created_by) 
        REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_peminjaman_updated_by FOREIGN KEY (updated_by) 
        REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_peminjaman_deleted_by FOREIGN KEY (deleted_by) 
        REFERENCES users(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_peminjam_id (peminjam_id),
    INDEX idx_status (status),
    INDEX idx_tanggal_pinjam (tanggal_pinjam),
    INDEX idx_deleted_at (deleted_at),
    INDEX idx_created_by (created_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE: peminjaman_detail
-- ============================================================================
CREATE TABLE peminjaman_detail (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Link ke peminjaman
    peminjaman_id INT UNSIGNED NOT NULL,
    inventaris_id INT UNSIGNED NOT NULL,
    
    -- Kondisi waktu pinjam
    kondisi_saat_pinjam VARCHAR(50),
    
    -- Kondisi waktu kembali
    kondisi_saat_kembali VARCHAR(50),
    catatan_kondisi VARCHAR(500),
    
    -- Biaya penggantian jika hilang/rusak
    biaya_ganti DECIMAL(15, 2),
    
    -- Audit
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign Keys
    CONSTRAINT fk_detail_peminjaman FOREIGN KEY (peminjaman_id) 
        REFERENCES peminjaman(id) ON DELETE CASCADE,
    CONSTRAINT fk_detail_inventaris FOREIGN KEY (inventaris_id) 
        REFERENCES inventaris(id) ON DELETE RESTRICT,
    
    -- Indexes
    INDEX idx_peminjaman_id (peminjaman_id),
    INDEX idx_inventaris_id (inventaris_id),
    
    UNIQUE KEY uk_peminjaman_inventaris (peminjaman_id, inventaris_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SAMPLE DATA
-- ============================================================================
-- Insert sample peminjaman records
INSERT INTO peminjaman (
    peminjam_id, peminjam_nama, peminjam_keterangan,
    tanggal_pinjam, tanggal_kembali_direncanakan, tanggal_kembali_aktual,
    status, keperluan, catatan_pengembalian,
    created_by, created_at
) VALUES
-- Peminjaman 1: Dikembalikan
(1, 'Bambang Irawan', 'Siswa Kelas X-A',
 '2026-03-20 10:00:00', '2026-03-21 15:00:00', '2026-03-21 14:30:00',
 'dikembalikan', 'Project Fisika', 'Baik, semua lengkap',
 1, NOW()),

-- Peminjaman 2: Masih dipinjam
(2, 'Siti Nurhaliza', 'Siswa Kelas X-B',
 '2026-03-25 09:00:00', '2026-03-27 16:00:00', NULL,
 'dipinjam', 'Praktikum Biologi', NULL,
 1, NOW()),

-- Peminjaman 3: Dikembalikan dengan kondisi rusak
(3, 'Ahmad Rizki', 'Siswa Kelas X-C',
 '2026-03-15 13:00:00', '2026-03-16 15:00:00', '2026-03-17 10:00:00',
 'dikembalikan', 'Tugas Kelompok', 'Layar retak, sudah dikompensasi',
 1, NOW()),

-- Peminjaman 4: Hilang
(4, 'Linda Kusuma', 'Siswa Kelas X-A',
 '2026-03-10 11:00:00', '2026-03-12 14:00:00', NULL,
 'hilang', 'Pinjam pribadi', 'Tidak dikembalikan, sedang cari',
 1, NOW());

-- Insert sample peminjaman detail
INSERT INTO peminjaman_detail (
    peminjaman_id, inventaris_id,
    kondisi_saat_pinjam, kondisi_saat_kembali, catatan_kondisi,
    biaya_ganti, created_at
) VALUES
-- Detail peminjaman 1
(1, 5, 'baik', 'baik', 'Kondisi tetap baik', NULL, NOW()),
(1, 8, 'baik', 'baik', 'Lengkap semua', NULL, NOW()),

-- Detail peminjaman 2
(2, 12, 'baik', NULL, NULL, NULL, NOW()),

-- Detail peminjaman 3
(3, 15, 'baik', 'rusak', 'Layar retak karena jatuh', 1500000, NOW()),

-- Detail peminjaman 4
(4, 20, 'baik', NULL, 'Masih dicari whereabouts', NULL, NOW());

-- ============================================================================
-- END MIGRATION
-- ============================================================================
