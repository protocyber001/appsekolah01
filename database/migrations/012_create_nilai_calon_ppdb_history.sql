-- Migration 012: Riwayat perubahan nilai komponen PPDB

CREATE TABLE IF NOT EXISTS nilai_calon_ppdb_history (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    nilai_calon_ppdb_id INT UNSIGNED NOT NULL,
    calon_id INT UNSIGNED NOT NULL,
    seleksi_id INT UNSIGNED NOT NULL,
    changed_by INT UNSIGNED NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    old_nilai_ujian_internal DECIMAL(5,2) NULL,
    old_nilai_tka DECIMAL(5,2) NULL,
    old_nilai_rapor_8_9 DECIMAL(5,2) NULL,
    old_poin_prestasi_raw INT NULL,
    old_nilai_prestasi DECIMAL(5,2) NULL,
    old_nilai_akhir_komposit DECIMAL(5,2) NULL,

    new_nilai_ujian_internal DECIMAL(5,2) NULL,
    new_nilai_tka DECIMAL(5,2) NULL,
    new_nilai_rapor_8_9 DECIMAL(5,2) NULL,
    new_poin_prestasi_raw INT NULL,
    new_nilai_prestasi DECIMAL(5,2) NULL,
    new_nilai_akhir_komposit DECIMAL(5,2) NULL,

    note VARCHAR(255) NULL,

    CONSTRAINT fk_nilai_calon_hist_nilai
        FOREIGN KEY (nilai_calon_ppdb_id) REFERENCES nilai_calon_ppdb(id) ON DELETE CASCADE,
    CONSTRAINT fk_nilai_calon_hist_calon
        FOREIGN KEY (calon_id) REFERENCES calon_siswa(id) ON DELETE CASCADE,
    CONSTRAINT fk_nilai_calon_hist_seleksi
        FOREIGN KEY (seleksi_id) REFERENCES seleksi_ppdb(id) ON DELETE CASCADE,
    CONSTRAINT fk_nilai_calon_hist_user
        FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL,

    INDEX idx_nilai_calon_hist_calon (calon_id),
    INDEX idx_nilai_calon_hist_seleksi (seleksi_id),
    INDEX idx_nilai_calon_hist_changed_at (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Riwayat perubahan nilai komponen PPDB';
