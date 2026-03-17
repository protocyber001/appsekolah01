-- ═══════════════════════════════════════════════════════════════════════════
-- QUERY 1: Cek Tabel Mana Yang Belum Punya Kolom Soft Delete
-- ═══════════════════════════════════════════════════════════════════════════
-- Jalankan query ini di phpMyAdmin untuk melihat status deleted_at dan deleted_by
-- di semua tabel yang wajib soft delete.
-- ═══════════════════════════════════════════════════════════════════════════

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
