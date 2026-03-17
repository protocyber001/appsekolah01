-- ═══════════════════════════════════════════════════════════════════════════
-- ACTIVITY LOG TABLE — Mencatat Semua Aktivitas User
-- ═══════════════════════════════════════════════════════════════════════════
-- Tabel ini menyimpan audit trail untuk setiap aksi penting di sistem:
-- - Login/Logout
-- - Create/Update data
-- - Soft Delete / Restore
-- - Export data
-- - Purge data (hapus permanen)
-- 
-- PENTING:
-- - Tabel ini TIDAK punya kolom deleted_at (log tidak boleh dihapus biasa)
-- - Hanya sekolah_purge user yang boleh DELETE data dari tabel ini
-- - Kolom data_lama dan data_baru menyimpan snapshot JSON untuk audit trail
-- ═══════════════════════════════════════════════════════════════════════════

CREATE TABLE IF NOT EXISTS activity_log (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    aksi        ENUM('login','logout','create','update',
                     'soft_delete','restore','export','purge') NOT NULL,
    modul       VARCHAR(50)  NOT NULL,
    record_id   INT UNSIGNED NULL,
    data_lama   JSON         NULL COMMENT 'Snapshot data sebelum perubahan (untuk update/delete)',
    data_baru   JSON         NULL COMMENT 'Snapshot data setelah perubahan (untuk create/update)',
    keterangan  VARCHAR(255) NULL COMMENT 'Catatan tambahan dari user atau sistem',
    ip_address  VARCHAR(45)  NULL COMMENT 'IP address perangkat user saat aksi',
    user_agent  VARCHAR(255) NULL COMMENT 'User-Agent browser user',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- Index untuk query cepat
    INDEX idx_user   (user_id),
    INDEX idx_aksi   (aksi),
    INDEX idx_modul  (modul),
    INDEX idx_waktu  (created_at),
    INDEX idx_composite (user_id, aksi, created_at),

    -- Foreign key ke tabel users
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Audit trail untuk semua aktivitas user di sistem';

-- ═══════════════════════════════════════════════════════════════════════════
-- GRANT HAKI AKSES
-- ═══════════════════════════════════════════════════════════════════════════
-- Jalankan query di bawah ini untuk memberikan hak akses ke user sekolah_user

-- User sekolah_user hanya boleh INSERT dan SELECT (tidak boleh UPDATE/DELETE)
GRANT INSERT, SELECT ON sekolah_db.activity_log TO 'sekolah_user'@'localhost';

-- User sekolah_purge boleh DELETE (untuk purge log yang sudah lama)
-- Ini dijalankan di konfigurasi terpisah saat setup

-- ═══════════════════════════════════════════════════════════════════════════
-- CONTOH QUERY PENGGUNAAN
-- ═══════════════════════════════════════════════════════════════════════════

-- 1. Lihat semua aktivitas user tertentu
-- SELECT * FROM activity_log
-- WHERE user_id = 1
-- ORDER BY created_at DESC LIMIT 50;

-- 2. Lihat semua soft_delete dalam 30 hari terakhir
-- SELECT * FROM activity_log
-- WHERE aksi = 'soft_delete'
--   AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
-- ORDER BY created_at DESC;

-- 3. Lihat aktivitas per modul
-- SELECT aksi, COUNT(*) as total
-- FROM activity_log
-- WHERE modul = 'siswa'
-- GROUP BY aksi
-- ORDER BY total DESC;

-- 4. Lihat siapa yang melakukan update terakhir pada record tertentu
-- SELECT user_id, aksi, data_lama, data_baru, created_at
-- FROM activity_log
-- WHERE modul = 'siswa' AND record_id = 5 AND aksi = 'update'
-- ORDER BY created_at DESC
-- LIMIT 1;

-- ═══════════════════════════════════════════════════════════════════════════
