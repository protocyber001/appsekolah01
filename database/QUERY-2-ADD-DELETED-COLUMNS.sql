-- ═══════════════════════════════════════════════════════════════════════════
-- QUERY 2: Tambah Kolom deleted_at dan deleted_by ke Tabel-Tabel yang Belum Ada
-- ═══════════════════════════════════════════════════════════════════════════
-- Jalankan queries di bawah HANYA untuk tabel yang hasilnya ❌ dari QUERY 1
-- MySQL tidak punya syntax "ADD COLUMN IF NOT EXISTS", jadi jalankan satu per satu
-- dan skip tabel yang sudah punya kolom tersebut.
-- ═══════════════════════════════════════════════════════════════════════════

-- Cek apakah kolom sudah ada sebelum menambah (untuk keamanan):
-- Jika mendapat error "Duplicate column name", artinya kolom sudah ada, abaikan.

-- Tabel: users
ALTER TABLE users
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Tabel: siswa
ALTER TABLE siswa
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Tabel: guru
ALTER TABLE guru
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Tabel: kelas
ALTER TABLE kelas
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Tabel: mapel (Mata Pelajaran)
ALTER TABLE mapel
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Tabel: jadwal
ALTER TABLE jadwal
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Tabel: nilai
ALTER TABLE nilai
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Tabel: absensi
ALTER TABLE absensi
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Tabel: spp
ALTER TABLE spp
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Tabel: pengumuman
ALTER TABLE pengumuman
    ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- ═══════════════════════════════════════════════════════════════════════════
-- Setelah query di atas selesai, jalankan QUERY 1 lagi untuk verifikasi
-- ═══════════════════════════════════════════════════════════════════════════
