-- ═══════════════════════════════════════════════════════════════════════════
-- Migration: Create pengumuman table with soft delete support
-- ═══════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS pengumuman (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    judul VARCHAR(255) NOT NULL,
    konten LONGTEXT NOT NULL,
    target ENUM('semua','siswa','guru','ortu','kelas') NOT NULL DEFAULT 'semua',
    kelas_id INT UNSIGNED NULL,
    tanggal_publish DATETIME NOT NULL DEFAULT NOW(),
    tanggal_expired DATETIME NULL,
    lampiran VARCHAR(255) NULL,
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    created_by INT UNSIGNED NOT NULL,
    updated_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT NOW(),
    updated_at DATETIME NOT NULL DEFAULT NOW() ON UPDATE NOW(),
    
    KEY idx_created_by (created_by),
    KEY idx_kelas_id (kelas_id),
    KEY idx_target (target),
    KEY idx_tanggal_publish (tanggal_publish),
    KEY idx_is_pinned (is_pinned),
    KEY idx_deleted_at (deleted_at),
    
    CONSTRAINT fk_pengumuman_created_by FOREIGN KEY (created_by) 
        REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pengumuman_kelas_id FOREIGN KEY (kelas_id) 
        REFERENCES kelas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────────────────────────────────────
-- Table pengumuman_read — Track siapa sudah baca pengumuman
-- ─────────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS pengumuman_read (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    pengumuman_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    read_at DATETIME NOT NULL DEFAULT NOW(),
    
    UNIQUE KEY uk_pengumuman_user (pengumuman_id, user_id),
    KEY idx_user_id (user_id),
    
    CONSTRAINT fk_pengumuman_read_pengumuman_id FOREIGN KEY (pengumuman_id) 
        REFERENCES pengumuman(id) ON DELETE CASCADE,
    CONSTRAINT fk_pengumuman_read_user_id FOREIGN KEY (user_id) 
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
