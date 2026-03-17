-- ═══════════════════════════════════════════════════════════════════════════
-- ACTIVITY LOG VIEW — Untuk Easy Querying dengan Username
-- ═══════════════════════════════════════════════════════════════════════════
-- View ini JOIN activity_log dengan users table agar mudah melihat:
-- - Siapa yang melakukan aksi (email, nama)
-- - Informasi lengkap tentang user
-- 
-- Usage:
--   SELECT * FROM v_activity_log WHERE aksi='login' ORDER BY created_at DESC;
--   SELECT * FROM v_activity_log WHERE modul='siswa' AND aksi='created';
-- ═══════════════════════════════════════════════════════════════════════════

DROP VIEW IF EXISTS v_activity_log;

CREATE VIEW v_activity_log AS
SELECT
    al.id,
    al.user_id,
    u.email as user_email,
    u.nama_lengkap as user_name,
    u.role as user_role,
    al.aksi,
    al.modul,
    al.record_id,
    al.data_lama,
    al.data_baru,
    al.keterangan,
    al.ip_address,
    al.user_agent,
    al.created_at
FROM activity_log al
LEFT JOIN users u ON al.user_id = u.id
ORDER BY al.created_at DESC;

-- ═══════════════════════════════════════════════════════════════════════════
-- CONTOH QUERY PENGGUNAAN
-- ═══════════════════════════════════════════════════════════════════════════

-- 1. Lihat semua login dengan info user
-- SELECT user_email, user_name, keterangan, created_at 
-- FROM v_activity_log 
-- WHERE aksi='login' 
-- ORDER BY created_at DESC LIMIT 20;

-- 2. Lihat siapa yang create/update data siswa
-- SELECT user_email, user_name, aksi, record_id, created_at
-- FROM v_activity_log
-- WHERE modul='siswa' AND aksi IN ('created', 'updated')
-- ORDER BY created_at DESC LIMIT 20;

-- 3. Lihat aktivitas per user
-- SELECT user_email, aksi, modul, COUNT(*) as total
-- FROM v_activity_log
-- GROUP BY user_email, aksi, modul
-- ORDER BY total DESC;

-- 4. Lihat failed login attempts (cari keterangan yang ada error pattern)
-- SELECT user_email, created_at, ip_address, keterangan
-- FROM v_activity_log
-- WHERE aksi='login_failed' OR keterangan LIKE '%failed%' OR keterangan LIKE '%gagal%'
-- ORDER BY created_at DESC;
