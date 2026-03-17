-- ═══════════════════════════════════════════════════════════════════════════════
-- Tabel: pengumuman
-- Deskripsi: Kelola pengumuman/berita sekolah dengan target role dan kelas tertentu
-- Features: Soft delete, status draft/publish/archive, prioritas, lampiran file
-- ═══════════════════════════════════════════════════════════════════════════════

-- Drop table jika sudah ada (untuk development environment saja)
DROP TABLE IF EXISTS `pengumuman`;

-- ─────────────────────────────────────────────────────────────────────────────
-- Buat tabel pengumuman
-- ─────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `pengumuman` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY COMMENT 'ID pengumuman',
  
  -- Konten pengumuman
  `judul` VARCHAR(255) NOT NULL COMMENT 'Judul pengumuman',
  `isi` TEXT NOT NULL COMMENT 'Isi/konten pengumuman (bisa HTML)',
  `ringkasan` VARCHAR(500) NULL DEFAULT NULL COMMENT 'Ringkasan singkat untuk preview',
  
  -- Target dan status
  `target_role` ENUM('semua','siswa','guru','ortu') NOT NULL DEFAULT 'semua' 
               COMMENT 'Target penerima: semua/siswa/guru/ortu',
  `target_kelas_id` INT UNSIGNED NULL DEFAULT NULL 
                   COMMENT 'Target kelas tertentu (NULL = semua kelas)',
  
  -- Status publikasi
  `status` ENUM('draft','publish','archive') NOT NULL DEFAULT 'draft' 
          COMMENT 'Status: draft/publish/archive',
  `prioritas` ENUM('normal','penting','urgent') NOT NULL DEFAULT 'normal' 
             COMMENT 'Prioritas tampilan: normal/penting/urgent',
  
  -- Tanggal publikasi
  `tanggal_publish` DATE NULL DEFAULT NULL 
                  COMMENT 'Tanggal mulai publikasi (jika NULL = langsung publish)',
  `tanggal_kadaluarsa` DATE NULL DEFAULT NULL 
                      COMMENT 'Tanggal berakhir publikasi (jika NULL = tidak ada batas)',
  
  -- File lampiran
  `file_lampiran` VARCHAR(255) NULL DEFAULT NULL 
                 COMMENT 'Path file lampiran (relatif dari storage/uploads/pengumuman/)',
  
  -- Metadata
  `dibuat_oleh` INT UNSIGNED NOT NULL COMMENT 'User ID yang membuat (FK users.id)',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu dibuat',
  `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP COMMENT 'Waktu diupdate terakhir',
  
  -- Soft delete
  `deleted_at` DATETIME NULL DEFAULT NULL COMMENT 'Waktu dihapus (soft delete)',
  `deleted_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'User ID yang menghapus (FK users.id)',
  
  -- Index untuk query yang sering digunakan
  INDEX `idx_status` (`status`),
  INDEX `idx_target_role` (`target_role`),
  INDEX `idx_deleted` (`deleted_at`),
  INDEX `idx_tanggal_publish` (`tanggal_publish`),
  INDEX `idx_prioritas` (`prioritas`),
  
  -- Foreign Key: dibuat_oleh → users.id
  CONSTRAINT `fk_pengumuman_dibuat_oleh` 
    FOREIGN KEY (`dibuat_oleh`) 
    REFERENCES `users`(`id`) 
    ON DELETE RESTRICT,
  
  -- Foreign Key: target_kelas_id → kelas.id (optional, NULL = semua kelas)
  CONSTRAINT `fk_pengumuman_target_kelas_id` 
    FOREIGN KEY (`target_kelas_id`) 
    REFERENCES `kelas`(`id`) 
    ON DELETE SET NULL,
  
  -- Foreign Key: deleted_by → users.id (optional, untuk audit trail)
  CONSTRAINT `fk_pengumuman_deleted_by` 
    FOREIGN KEY (`deleted_by`) 
    REFERENCES `users`(`id`) 
    ON DELETE SET NULL
    
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ═══════════════════════════════════════════════════════════════════════════════
-- DATA DUMMY — 5 baris pengumuman untuk testing
-- ═══════════════════════════════════════════════════════════════════════════════

INSERT INTO `pengumuman` (
  `judul`, `isi`, `ringkasan`, `target_role`, `target_kelas_id`, 
  `status`, `prioritas`, `tanggal_publish`, `tanggal_kadaluarsa`, 
  `file_lampiran`, `dibuat_oleh`
) VALUES 
  -- 1. Pengumuman Urgent Published untuk Semua
  (
    'Libur Hari Raya — Tanggal Keputusan',
    '<p>Dengan hormat, kami umumkan bahwa hari libur hari raya akan dilaksanakan sesuai dengan keputusan pemerintah.</p><p>Siswa dan guru diharapkan hadir tepat waktu setelah libur berakhir.</p>',
    'Informasi jadwal libur hari raya tahun 2026',
    'semua',
    NULL,
    'publish',
    'urgent',
    '2026-02-28',
    '2026-03-15',
    NULL,
    1
  ),
  
  -- 2. Pengumuman Published untuk Siswa Saja
  (
    'Pengumpulan Tugas Akhir Semester',
    '<p>Para siswa diminta mengumpulkan tugas akhir semester kepada wali kelas masing-masing.</p><p>Batas waktu pengumpulan: 7 Maret 2026 pukul 15:00 WIB</p><p>Tugas yang terlambat akan dikurangi nilai.</p>',
    'Deadline pengumpulan tugas akhir semester untuk semua siswa',
    'siswa',
    NULL,
    'publish',
    'penting',
    '2026-02-20',
    '2026-03-07',
    NULL,
    1
  ),
  
  -- 3. Pengumuman Draft untuk Guru
  (
    'Rapat Koordinasi Guru Baru — DRAFT',
    '<p>[DRAFT] Rapat koordinasi dengan semua guru akan dilaksanakan pada 15 Maret 2026 di ruang multimedia.</p><p>Topik: Implementasi kurikulum merdeka dan strategi pembelajaran digital.</p>',
    'Rapat koordinasi guru baru — masih dalam tahap draft',
    'guru',
    NULL,
    'draft',
    'normal',
    NULL,
    NULL,
    NULL,
    1
  ),
  
  -- 4. Pengumuman Archive (sudah lama)
  (
    'Pendaftaran Ulang Tahun Akademik 2025',
    '<p>[ARCHIVE] Pendaftaran ulang tahun akademik 2025 telah ditutup.</p><p>Terimakasih kepada semua siswa dan orang tua yang telah melakukan pendaftaran.</p>',
    'Informasi pendaftaran ulang tahun akademik 2025 — sudah selesai',
    'semua',
    NULL,
    'archive',
    'normal',
    '2025-06-01',
    '2025-08-31',
    NULL,
    1
  ),
  
  -- 5. Pengumuman Published dengan Target Kelas dan Lampiran
  (
    'Jadwal Ulangan Perbaikan Kelas 10',
    '<p>Siswa kelas 10 yang memiliki nilai di bawah KKM wajib mengikuti ulangan perbaikan.</p><p>Jadwal telah disiapkan dan bisa dilihat di lampiran file berikut.</p><p>Hubungi wali kelas jika ada pertanyaan.</p>',
    'Jadwal ulangan perbaikan untuk kelas 10 — lihat file lampiran',
    'siswa',
    NULL,
    'publish',
    'penting',
    '2026-02-25',
    '2026-03-31',
    'jadwal_ulangan_perbaikan_kelas10.pdf',
    1
  );

-- ═══════════════════════════════════════════════════════════════════════════════
-- VERIFIKASI — Tampilkan data yang baru dibuat
-- ═══════════════════════════════════════════════════════════════════════════════

-- SELECT * FROM `pengumuman` WHERE `deleted_at` IS NULL ORDER BY `prioritas` DESC, `tanggal_publish` DESC;
