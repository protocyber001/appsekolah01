-- ═══════════════════════════════════════════════════════════════════════════
-- Tabel: kalender_akademik — Kalender kegiatan akademik sekolah
-- ═══════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS kalender_akademik (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    judul VARCHAR(255) NOT NULL COMMENT 'Ujian Tengah Semester, Libur Akhir Tahun, dll',
    deskripsi TEXT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    tipe ENUM('semester', 'ujian', 'libur', 'kegiatan', 'pengumuman') NOT NULL DEFAULT 'kegiatan',
    warna VARCHAR(7) DEFAULT '#007bff' COMMENT 'Kode warna hex untuk calendar UI',
    created_by INT UNSIGNED NOT NULL,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
    KEY idx_tahun_ajaran (tahun_ajaran_id),
    KEY idx_tipe (tipe),
    KEY idx_tanggal (tanggal_mulai, tanggal_selesai),
    KEY idx_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ═══════════════════════════════════════════════════════════════════════════
-- Tabel: hari_libur — Daftar hari libur nasional & lokal per tahun ajaran
-- ═══════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS hari_libur (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    nama VARCHAR(255) NOT NULL COMMENT 'Hari Raya Idul Fitri, Hari Kemerdekaan, dll',
    tanggal DATE NOT NULL,
    jenis ENUM('nasional', 'lokal', 'sekolah', 'cuti') NOT NULL DEFAULT 'nasional' COMMENT 'nasional=libur nasional, lokal=libur daerah, sekolah=cuti sekolah',
    keterangan TEXT NULL,
    created_by INT UNSIGNED NOT NULL,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    deleted_flag INT UNSIGNED GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED NULL COMMENT 'Used for soft-delete aware UNIQUE constraint',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_tanggal_ta_active (tahun_ajaran_id, tanggal, deleted_flag),
    KEY idx_tahun_ajaran (tahun_ajaran_id),
    KEY idx_jenis (jenis),
    KEY idx_tanggal (tanggal),
    KEY idx_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ═══════════════════════════════════════════════════════════════════════════
-- Tabel: pengecualian_jadwal — Jadwal khusus (libur/tambahan) untuk kelas tertentu
-- ═══════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS pengecualian_jadwal (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jadwal_id INT UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    tipe ENUM('libur', 'tambahan', 'pindah') NOT NULL DEFAULT 'libur',
    keterangan VARCHAR(255) NULL,
    alasan_pembatalan VARCHAR(255) NULL,
    created_by INT UNSIGNED NOT NULL,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    deleted_flag INT UNSIGNED GENERATED ALWAYS AS (CASE WHEN deleted_at IS NULL THEN 1 ELSE NULL END) STORED NULL COMMENT 'Used for soft-delete aware UNIQUE constraint',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (jadwal_id) REFERENCES jadwal(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_jadwal_tanggal_active (jadwal_id, tanggal, deleted_flag),
    KEY idx_jadwal (jadwal_id),
    KEY idx_tanggal (tanggal),
    KEY idx_tipe (tipe),
    KEY idx_deleted (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verify tables created
SELECT 'Kalender Akademik tables created successfully' as status;
SHOW TABLES LIKE '%akademik%';
SHOW TABLES LIKE '%libur%';
SHOW TABLES LIKE '%pengecualian%';
