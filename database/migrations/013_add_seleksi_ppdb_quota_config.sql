-- Migration 013: Tambah konfigurasi kuota seleksi PPDB per tahap
-- Field baru dipakai untuk:
-- 1) Persentase kebutuhan tahap (contoh: prestasi 35, mandiri 40, afirmasi 25)
-- 2) Kuota domisili minimum dalam radius tertentu (default 90% dalam 15 km)

ALTER TABLE seleksi_ppdb
    ADD COLUMN persentase_kebutuhan TINYINT UNSIGNED NOT NULL DEFAULT 100
        COMMENT 'Persentase kebutuhan tahap ini terhadap total target penerimaan' AFTER keterangan,
    ADD COLUMN persentase_domisili TINYINT UNSIGNED NOT NULL DEFAULT 90
        COMMENT 'Minimal persentase diterima yang berdomisili dalam radius' AFTER persentase_kebutuhan,
    ADD COLUMN radius_domisili_km DECIMAL(5,2) NOT NULL DEFAULT 15.00
        COMMENT 'Radius domisili (km) untuk kuota domisili' AFTER persentase_domisili;

-- Backfill aman (idempotent sekali jalan) untuk data lama
UPDATE seleksi_ppdb
SET persentase_kebutuhan = CASE
        WHEN LOWER(nama) LIKE '%prestasi%' THEN 35
        WHEN LOWER(nama) LIKE '%mandiri%' THEN 40
        WHEN LOWER(nama) LIKE '%afirmasi%' THEN 25
        ELSE persentase_kebutuhan
    END
WHERE persentase_kebutuhan = 100;
