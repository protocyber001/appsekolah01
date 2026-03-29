-- ============================================================
-- Migration 003: Manajemen Inventaris & Aset Sekolah
-- ============================================================

-- Tabel: inventaris
CREATE TABLE IF NOT EXISTS `inventaris` (
    `id`              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `kode_barang`     VARCHAR(50)     NOT NULL UNIQUE,
    `nama_barang`     VARCHAR(200)    NOT NULL,
    `kategori`        ENUM('mebel','elektronik','olahraga','perpustakaan','laboratorium','kebersihan','alat_tulis','kendaraan','bangunan','lainnya') NOT NULL DEFAULT 'lainnya',
    `merk`            VARCHAR(100)    NULL,
    `model`           VARCHAR(100)    NULL,
    `spesifikasi`     TEXT            NULL,
    `tahun_pengadaan` YEAR            NULL,
    `sumber_dana`     ENUM('apbn','apbd','bos','komite','hibah','lainnya') NULL DEFAULT 'lainnya',
    `harga_perolehan` DECIMAL(15,2)   NULL DEFAULT 0,
    `jumlah`          INT UNSIGNED    NOT NULL DEFAULT 1,
    `satuan`          VARCHAR(30)     NOT NULL DEFAULT 'unit',
    `kondisi`         ENUM('baik','rusak_ringan','rusak_berat') NOT NULL DEFAULT 'baik',
    `status`          ENUM('tersedia','dipinjam','perbaikan','dihapuskan') NOT NULL DEFAULT 'tersedia',
    `lokasi`          VARCHAR(200)    NULL COMMENT 'Ruang/tempat penyimpanan',
    `keterangan`      TEXT            NULL,
    `foto`            VARCHAR(255)    NULL,
    `created_by`      INT UNSIGNED    NULL,
    `updated_by`      INT UNSIGNED    NULL,
    `deleted_at`      DATETIME        NULL DEFAULT NULL,
    `deleted_by`      INT UNSIGNED    NULL DEFAULT NULL,
    `created_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_inventaris_kategori`   (`kategori`),
    INDEX `idx_inventaris_kondisi`    (`kondisi`),
    INDEX `idx_inventaris_status`     (`status`),
    INDEX `idx_inventaris_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel: inventaris_kondisi_log (riwayat perubahan kondisi)
CREATE TABLE IF NOT EXISTS `inventaris_kondisi_log` (
    `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `inventaris_id` INT UNSIGNED    NOT NULL,
    `kondisi_lama`  ENUM('baik','rusak_ringan','rusak_berat') NULL,
    `kondisi_baru`  ENUM('baik','rusak_ringan','rusak_berat') NOT NULL,
    `status_lama`   ENUM('tersedia','dipinjam','perbaikan','dihapuskan') NULL,
    `status_baru`   ENUM('tersedia','dipinjam','perbaikan','dihapuskan') NOT NULL,
    `keterangan`    TEXT            NULL,
    `user_id`       INT UNSIGNED    NULL,
    `created_at`    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_log_inventaris_id` (`inventaris_id`),
    CONSTRAINT `fk_kondisi_log_inventaris` FOREIGN KEY (`inventaris_id`) REFERENCES `inventaris` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
