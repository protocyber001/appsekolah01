-- Migration 011: Tabel nilai komponen seleksi PPDB per calon
-- Tujuan: memisahkan nilai komponen dari hasil akhir seleksi

CREATE TABLE IF NOT EXISTS nilai_calon_ppdb (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    calon_id INT UNSIGNED NOT NULL,
    seleksi_id INT UNSIGNED NOT NULL,

    -- Komponen nilai utama
    nilai_ujian_internal DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Nilai rata-rata ujian internal sekolah',
    nilai_tka DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Nilai Tes Kompetensi Akademik',
    nilai_rapor_8_9 DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Rata-rata rapor kelas 8 dan 9',

    -- Komponen prestasi (panduan dari poin_prestasi_master)
    poin_prestasi_raw INT NOT NULL DEFAULT 0 COMMENT 'Total poin mentah dari prestasi calon',
    nilai_prestasi DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Nilai prestasi ter-normalisasi (0-100)',

    -- Bobot yang dipakai saat hitung komposit
    bobot_internal DECIMAL(5,2) NOT NULL DEFAULT 0.30,
    bobot_tka DECIMAL(5,2) NOT NULL DEFAULT 0.30,
    bobot_rapor DECIMAL(5,2) NOT NULL DEFAULT 0.30,
    bobot_prestasi DECIMAL(5,2) NOT NULL DEFAULT 0.10,

    -- Nilai akhir komposit
    nilai_akhir_komposit DECIMAL(5,2) NOT NULL DEFAULT 0.00,

    -- Audit input panitia
    input_by INT UNSIGNED NULL COMMENT 'User panitia/admin penginput nilai',
    input_at DATETIME NULL,
    verified_by INT UNSIGNED NULL,
    verified_at DATETIME NULL,
    catatan TEXT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,

    CONSTRAINT fk_nilai_calon_ppdb_calon
        FOREIGN KEY (calon_id) REFERENCES calon_siswa(id) ON DELETE CASCADE,
    CONSTRAINT fk_nilai_calon_ppdb_seleksi
        FOREIGN KEY (seleksi_id) REFERENCES seleksi_ppdb(id) ON DELETE CASCADE,
    CONSTRAINT fk_nilai_calon_ppdb_input_by
        FOREIGN KEY (input_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_nilai_calon_ppdb_verified_by
        FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_nilai_calon_ppdb_deleted_by
        FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,

    CONSTRAINT uk_nilai_calon_ppdb UNIQUE KEY (calon_id, seleksi_id),

    INDEX idx_nilai_calon_ppdb_seleksi_id (seleksi_id),
    INDEX idx_nilai_calon_ppdb_nilai_akhir (nilai_akhir_komposit),
    INDEX idx_nilai_calon_ppdb_input_by (input_by),
    INDEX idx_nilai_calon_ppdb_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Nilai komponen seleksi PPDB per calon siswa';
