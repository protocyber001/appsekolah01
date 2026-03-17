-- ═══════════════════════════════════════════════════════════════════════════
-- Soft Delete Audit & Fix Script
-- Cek & tambah kolom deleted_at dan deleted_by ke semua tabel penting
-- ═══════════════════════════════════════════════════════════════════════════

-- ─────────────────────────────────────────────────────────────────────────────
-- QUERY 1: Cek kolom deleted_at dan deleted_by di semua tabel penting
-- Jalankan ini PERTAMA untuk melihat status masing-masing tabel
-- ─────────────────────────────────────────────────────────────────────────────

SELECT
    t.TABLE_NAME,
    MAX(CASE WHEN c.COLUMN_NAME = 'deleted_at' THEN '✅ Ada' ELSE '❌ Belum' END) AS deleted_at,
    MAX(CASE WHEN c.COLUMN_NAME = 'deleted_by' THEN '✅ Ada' ELSE '❌ Belum' END) AS deleted_by
FROM INFORMATION_SCHEMA.TABLES t
LEFT JOIN INFORMATION_SCHEMA.COLUMNS c
    ON  c.TABLE_SCHEMA = t.TABLE_SCHEMA
    AND c.TABLE_NAME   = t.TABLE_NAME
    AND c.COLUMN_NAME  IN ('deleted_at','deleted_by')
WHERE t.TABLE_SCHEMA = DATABASE()
  AND t.TABLE_NAME   IN (
      'users','siswa','guru','kelas','mapel',
      'jadwal','nilai','absensi','spp','pengumuman'
  )
GROUP BY t.TABLE_NAME
ORDER BY t.TABLE_NAME;

-- ─────────────────────────────────────────────────────────────────────────────
-- QUERY 2: Tambah kolom deleted_at & deleted_by ke tabel yang belum ada
-- JALANKAN HANYA untuk tabel yang menampilkan ❌ pada query di atas
-- ─────────────────────────────────────────────────────────────────────────────

-- Contoh: Jika tabel 'siswa' belum ada kolom deleted_at/deleted_by
-- JALANKAN query berikut:

-- ALTER TABLE siswa
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- ─────────────────────────────────────────────────────────────────────────────
-- TEMPLATE untuk copy-paste sesuai hasil QUERY 1
-- ─────────────────────────────────────────────────────────────────────────────

-- Jika TABLE_NAME = 'users', uncomment & jalankan:
-- ALTER TABLE users
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Jika TABLE_NAME = 'siswa', uncomment & jalankan:
-- ALTER TABLE siswa
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Jika TABLE_NAME = 'guru', uncomment & jalankan:
-- ALTER TABLE guru
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Jika TABLE_NAME = 'kelas', uncomment & jalankan:
-- ALTER TABLE kelas
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Jika TABLE_NAME = 'mapel', uncomment & jalankan:
-- ALTER TABLE mapel
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Jika TABLE_NAME = 'jadwal', uncomment & jalankan:
-- ALTER TABLE jadwal
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Jika TABLE_NAME = 'nilai', uncomment & jalankan:
-- ALTER TABLE nilai
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Jika TABLE_NAME = 'absensi', uncomment & jalankan:
-- ALTER TABLE absensi
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Jika TABLE_NAME = 'spp', uncomment & jalankan:
-- ALTER TABLE spp
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- Jika TABLE_NAME = 'pengumuman', uncomment & jalankan:
-- ALTER TABLE pengumuman
--     ADD COLUMN deleted_at DATETIME     NULL DEFAULT NULL,
--     ADD COLUMN deleted_by INT UNSIGNED NULL DEFAULT NULL;

-- ─────────────────────────────────────────────────────────────────────────────
-- VERIFIKASI: Jalankan Query 1 lagi untuk memastikan semua sudah OK
-- ─────────────────────────────────────────────────────────────────────────────

-- SELECT
--     t.TABLE_NAME,
--     MAX(CASE WHEN c.COLUMN_NAME = 'deleted_at' THEN '✅ Ada' ELSE '❌ Belum' END) AS deleted_at,
--     MAX(CASE WHEN c.COLUMN_NAME = 'deleted_by' THEN '✅ Ada' ELSE '❌ Belum' END) AS deleted_by
-- FROM INFORMATION_SCHEMA.TABLES t
-- LEFT JOIN INFORMATION_SCHEMA.COLUMNS c
--     ON  c.TABLE_SCHEMA = t.TABLE_SCHEMA
--     AND c.TABLE_NAME   = t.TABLE_NAME
--     AND c.COLUMN_NAME  IN ('deleted_at','deleted_by')
-- WHERE t.TABLE_SCHEMA = DATABASE()
--   AND t.TABLE_NAME   IN (
--       'users','siswa','guru','kelas','mapel',
--       'jadwal','nilai','absensi','spp','pengumuman'
--   )
-- GROUP BY t.TABLE_NAME
-- ORDER BY t.TABLE_NAME;
