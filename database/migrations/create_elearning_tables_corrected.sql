/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Migration: Create E-Learning Module Tables (CORRECTED)
 * ═══════════════════════════════════════════════════════════════════════════
 * Tabel: materi (learning materials), submissions, gradebook
 * Uses correct table names: mapel (not mata_pelajaran)
 * ═══════════════════════════════════════════════════════════════════════════
 */

-- Create materi (Learning Materials) table
CREATE TABLE IF NOT EXISTS materi (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guru_id INT UNSIGNED NOT NULL,
    mapel_id INT UNSIGNED NOT NULL,
    kelas_id INT UNSIGNED NOT NULL,
    judul VARCHAR(255) NOT NULL,
    deskripsi TEXT,
    tipe ENUM('dokumen', 'video', 'kuis', 'tugas') NOT NULL COMMENT 'dokumen, video link, kuis interaktif, tugas',
    konten LONGTEXT NOT NULL COMMENT 'HTML content atau JSON untuk kuis/tugas',
    file_path VARCHAR(255) NULL COMMENT 'Path untuk file attachment',
    video_url VARCHAR(255) NULL COMMENT 'YouTube atau external video URL',
    durasi_menit INT NULL COMMENT 'Estimated duration',
    deadline DATETIME NULL COMMENT 'For assignments/quizzes',
    is_published TINYINT(1) DEFAULT 0,
    created_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE RESTRICT,
    FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE RESTRICT,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_guru (guru_id),
    INDEX idx_mapel (mapel_id),
    INDEX idx_kelas (kelas_id),
    INDEX idx_tipe (tipe),
    INDEX idx_is_published (is_published),
    INDEX idx_deadline (deadline),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create submissions table
CREATE TABLE IF NOT EXISTS submissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    materi_id INT UNSIGNED NOT NULL,
    siswa_id INT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NOT NULL COMMENT 'Path to submitted file',
    jawaban_text TEXT NULL COMMENT 'Text answer or essay',
    skor INT NULL COMMENT '0-100',
    feedback TEXT NULL COMMENT 'Teacher feedback',
    status ENUM('draft', 'submitted', 'graded', 'revise_requested') DEFAULT 'draft',
    submitted_at DATETIME NULL,
    graded_at DATETIME NULL,
    graded_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE CASCADE,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY unique_submission (materi_id, siswa_id),
    INDEX idx_status (status),
    INDEX idx_skor (skor),
    INDEX idx_submitted_at (submitted_at),
    INDEX idx_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create quiz_responses table (for quiz type materials)
CREATE TABLE IF NOT EXISTS quiz_responses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    materi_id INT UNSIGNED NOT NULL,
    siswa_id INT UNSIGNED NOT NULL,
    responses JSON NOT NULL COMMENT '{"q1": "answer", "q2": 2}',
    skor INT NULL,
    waktu_mulai DATETIME NOT NULL,
    waktu_selesai DATETIME NULL,
    waktu_tempuh_detik INT NULL,
    status ENUM('in_progress', 'submitted', 'graded') DEFAULT 'in_progress',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE CASCADE,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    UNIQUE KEY unique_quiz_response (materi_id, siswa_id),
    INDEX idx_status (status),
    INDEX idx_skor (skor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create gradebook table
CREATE TABLE IF NOT EXISTS gradebook (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mapel_id INT UNSIGNED NOT NULL,
    siswa_id INT UNSIGNED NOT NULL,
    kelas_id INT UNSIGNED NOT NULL,
    rata_rata_tugas DECIMAL(5,2) NULL,
    rata_rata_kuis DECIMAL(5,2) NULL,
    rata_rata_video DECIMAL(5,2) NULL,
    nilai_akhir DECIMAL(5,2) NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (mapel_id) REFERENCES mapel(id) ON DELETE CASCADE,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    UNIQUE KEY unique_gradebook (mapel_id, siswa_id, kelas_id),
    INDEX idx_nilai_akhir (nilai_akhir)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add indexes for performance
ALTER TABLE materi ADD FULLTEXT INDEX idx_fulltext_materi (judul, deskripsi);
ALTER TABLE submissions ADD INDEX idx_materi_siswa (materi_id, siswa_id);

-- Success marker
SELECT 'Migration: create_elearning_tables.sql — COMPLETED' AS status;
