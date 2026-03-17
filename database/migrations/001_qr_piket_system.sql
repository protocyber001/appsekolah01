-- ════════════════════════════════════════════════════════════════════════════════
-- MIGRATION 001 — Sistem Absensi QR Petugas
-- ════════════════════════════════════════════════════════════════════════════════
-- Deskripsi:
--   Menambahkan fondasi database untuk sistem absensi QR via petugas piket:
--   1. Kolom qr_token permanen di tabel siswa
--   2. Kolom audit scan di tabel absensi_siswa (waktu_check_in, scan_device_id, piket_guru_id)
--   3. Tabel scan_devices — daftar HP/tablet petugas yang terotorisasi
--   4. Tabel jadwal_piket — jadwal guru piket per hari
--
-- Cara jalankan:
--   mysql -u root -p sekolah_db < database/migrations/001_qr_piket_system.sql
-- ════════════════════════════════════════════════════════════════════════════════

SET FOREIGN_KEY_CHECKS = 0;

-- ────────────────────────────────────────────────────────────────────────────────
-- 1. Tabel siswa — tambah kolom qr_token (token permanen unik per siswa)
-- ────────────────────────────────────────────────────────────────────────────────
ALTER TABLE siswa
    ADD COLUMN IF NOT EXISTS qr_token VARCHAR(128) NULL DEFAULT NULL
        COMMENT 'Token QR permanen unik, generate saat siswa didaftarkan atau direquest admin'
        AFTER foto,
    ADD COLUMN IF NOT EXISTS qr_token_generated_at DATETIME NULL DEFAULT NULL
        COMMENT 'Kapan token terakhir di-generate / di-regenerate'
        AFTER qr_token;

-- Index untuk lookup cepat saat scan
ALTER TABLE siswa
    ADD UNIQUE INDEX IF NOT EXISTS idx_qr_token (qr_token);

-- ────────────────────────────────────────────────────────────────────────────────
-- 2. Tabel absensi_siswa — tambah kolom audit scan QR
-- ────────────────────────────────────────────────────────────────────────────────
ALTER TABLE absensi_siswa
    ADD COLUMN IF NOT EXISTS waktu_check_in TIME NULL DEFAULT NULL
        COMMENT 'Waktu scan QR, NULL jika input manual'
        AFTER status,
    ADD COLUMN IF NOT EXISTS scan_device_id INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'FK ke scan_devices — HP petugas yang melakukan scan'
        AFTER waktu_check_in,
    ADD COLUMN IF NOT EXISTS piket_guru_id INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'FK ke guru — guru piket yang bertugas saat scan'
        AFTER scan_device_id;

-- Foreign key untuk scan_device_id (ditambah setelah tabel scan_devices dibuat)
-- FK piket_guru_id ke tabel guru

-- ────────────────────────────────────────────────────────────────────────────────
-- 3. Tabel scan_devices — HP/tablet petugas yang terotorisasi
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS scan_devices (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_perangkat  VARCHAR(100) NOT NULL
        COMMENT 'Nama deskriptif, contoh: HP Piket Depan, Tablet Lobby',
    device_token    CHAR(64) NOT NULL
        COMMENT 'SHA-256 hex token, disimpan di localStorage HP petugas',
    pairing_token   CHAR(64) NULL DEFAULT NULL
        COMMENT 'Token sementara (10 menit) untuk proses pairing HP baru',
    pairing_expires_at DATETIME NULL DEFAULT NULL
        COMMENT 'Batas waktu pairing token berlaku',
    registered_by   INT UNSIGNED NOT NULL
        COMMENT 'Admin yang mendaftarkan perangkat ini',
    last_used_at    DATETIME NULL DEFAULT NULL
        COMMENT 'Terakhir kali digunakan untuk scan',
    last_used_ip    VARCHAR(45) NULL DEFAULT NULL
        COMMENT 'IP terakhir (IPv4/IPv6)',
    is_active       TINYINT(1) NOT NULL DEFAULT 1
        COMMENT '1=aktif bisa scan, 0=dinonaktifkan admin',
    catatan         TEXT NULL
        COMMENT 'Catatan bebas admin tentang perangkat ini',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL DEFAULT NULL,
    deleted_by      INT UNSIGNED NULL DEFAULT NULL,

    CONSTRAINT fk_scan_devices_registered_by FOREIGN KEY (registered_by) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_scan_devices_deleted_by    FOREIGN KEY (deleted_by)    REFERENCES users(id) ON DELETE SET NULL,

    UNIQUE KEY uq_device_token (device_token),
    INDEX idx_is_active   (is_active),
    INDEX idx_deleted_at  (deleted_at),
    INDEX idx_last_used   (last_used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Daftar HP/tablet petugas yang diotorisasi admin untuk membuka portal scan';

-- ────────────────────────────────────────────────────────────────────────────────
-- 4. Sekarang tambah FK di absensi_siswa ke scan_devices & guru
-- ────────────────────────────────────────────────────────────────────────────────
ALTER TABLE absensi_siswa
    ADD CONSTRAINT fk_absensi_scan_device
        FOREIGN KEY (scan_device_id) REFERENCES scan_devices(id) ON DELETE SET NULL,
    ADD CONSTRAINT fk_absensi_piket_guru
        FOREIGN KEY (piket_guru_id) REFERENCES guru(id) ON DELETE SET NULL;

-- ────────────────────────────────────────────────────────────────────────────────
-- 5. Tabel jadwal_piket — jadwal guru piket per hari per tahun ajaran
-- ────────────────────────────────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS jadwal_piket (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guru_id         INT UNSIGNED NOT NULL,
    tahun_ajaran_id INT UNSIGNED NOT NULL,
    hari            ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
    sesi            ENUM('pagi','siang','penuh') NOT NULL DEFAULT 'penuh'
        COMMENT 'pagi=07:00-09:00, siang=09:00-12:00, penuh=07:00-12:00',
    jam_mulai       TIME NOT NULL DEFAULT '06:30:00',
    jam_selesai     TIME NOT NULL DEFAULT '08:00:00',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    catatan         VARCHAR(255) NULL DEFAULT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at      DATETIME NULL DEFAULT NULL,
    deleted_by      INT UNSIGNED NULL DEFAULT NULL,

    CONSTRAINT fk_jadwal_piket_guru    FOREIGN KEY (guru_id)         REFERENCES guru(id) ON DELETE CASCADE,
    CONSTRAINT fk_jadwal_piket_ta      FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id) ON DELETE CASCADE,
    CONSTRAINT fk_jadwal_piket_del_by  FOREIGN KEY (deleted_by)      REFERENCES users(id) ON DELETE SET NULL,

    -- Satu guru boleh piket beberapa hari, tapi per hari+sesi tidak boleh duplikat (selama tidak di-softdelete)
    -- MySQL tidak support partial unique dengan NULL, jadi pakai kolom deleted_at dalam unique
    UNIQUE KEY uq_piket_hari_sesi (guru_id, tahun_ajaran_id, hari, sesi, deleted_at),

    INDEX idx_hari           (hari),
    INDEX idx_tahun_ajaran   (tahun_ajaran_id),
    INDEX idx_is_active      (is_active),
    INDEX idx_deleted_at     (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Jadwal guru piket per hari — petugas yang mengoperasikan portal scan QR';

SET FOREIGN_KEY_CHECKS = 1;

-- ════════════════════════════════════════════════════════════════════════════════
-- Selesai — Migration 001
-- ════════════════════════════════════════════════════════════════════════════════
