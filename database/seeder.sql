-- ════════════════════════════════════════════════════════════════════════════════
-- DATABASE SEEDER — Initial Data
-- ════════════════════════════════════════════════════════════════════════════════
-- ATURAN:
-- - User admin dengan password terenkripsi
-- - Tahun ajaran aktif
-- - Sample data untuk testing
-- ════════════════════════════════════════════════════════════════════════════════

-- ────────────────────────────────────────────────────────────────────────────────
-- 1. USER ADMIN
-- ────────────────────────────────────────────────────────────────────────────────
-- Email: admin@sekolah.sch.id
-- Password: Admin1234!
-- Hash: $2y$12$... (generated via password_hash('Admin1234!', PASSWORD_BCRYPT, ['cost' => 12]))
INSERT INTO users (email, password, nama_lengkap, role, is_active) VALUES
('admin@sekolah.sch.id', '$2y$12$LQv3c1yYqz3r8xFYZVQJKOa8TmZ5XwKz5GZ7QbhN8Hx1Y/wYKz3r8', 'Administrator Sistem', 'admin', 1);

-- ────────────────────────────────────────────────────────────────────────────────
-- 2. TAHUN AJARAN AKTIF
-- ────────────────────────────────────────────────────────────────────────────────
INSERT INTO tahun_ajaran (tahun, semester, tanggal_mulai, tanggal_selesai, is_active) VALUES
('2024/2025', '1', '2024-07-15', '2024-12-20', 1),
('2024/2025', '2', '2025-01-06', '2025-06-30', 0);

-- ────────────────────────────────────────────────────────────────────────────────
-- 3. KELAS
-- ────────────────────────────────────────────────────────────────────────────────
INSERT INTO kelas (nama_kelas, tingkat, jurusan, kapasitas) VALUES
('X-A', '10', NULL, 36),
('X-B', '10', NULL, 36),
('X-C', '10', NULL, 36),
('XI-IPA-1', '11', 'IPA', 34),
('XI-IPA-2', '11', 'IPA', 34),
('XI-IPS-1', '11', 'IPS', 36),
('XI-IPS-2', '11', 'IPS', 36),
('XII-IPA-1', '12', 'IPA', 32),
('XII-IPA-2', '12', 'IPA', 32),
('XII-IPS-1', '12', 'IPS', 34),
('XII-IPS-2', '12', 'IPS', 34);

-- ────────────────────────────────────────────────────────────────────────────────
-- 4. MATA PELAJARAN
-- ────────────────────────────────────────────────────────────────────────────────
INSERT INTO mata_pelajaran (kode_mapel, nama_mapel, kelompok) VALUES
-- Kelompok A (Umum Wajib)
('MTK', 'Matematika', 'A'),
('BIND', 'Bahasa Indonesia', 'A'),
('BING', 'Bahasa Inggris', 'A'),
('PKN', 'Pendidikan Kewarganegaraan', 'A'),
('SEJARAH', 'Sejarah Indonesia', 'A'),
('PJOK', 'Pendidikan Jasmani', 'A'),
('SENBUD', 'Seni Budaya', 'A'),

-- Kelompok B (Peminatan IPA)
('FISIKA', 'Fisika', 'B'),
('KIMIA', 'Kimia', 'B'),
('BIOLOGI', 'Biologi', 'B'),

-- Kelompok B (Peminatan IPS)
('GEOGRAFI', 'Geografi', 'B'),
('EKONOMI', 'Ekonomi', 'B'),
('SOSIOLOGI', 'Sosiologi', 'B'),

-- Kelompok C (Lintas Minat)
('BMAND', 'Bahasa Mandarin', 'C'),
('BJEPANG', 'Bahasa Jepang', 'C'),
('TIK', 'Teknologi Informasi', 'C');

-- ────────────────────────────────────────────────────────────────────────────────
-- 5. SAMPLE GURU
-- ────────────────────────────────────────────────────────────────────────────────
-- Password untuk semua guru: Guru1234!
INSERT INTO users (email, password, nama_lengkap, role, is_active) VALUES
('guru1@sekolah.sch.id', '$2y$12$LQv3c1yYqz3r8xFYZVQJKOa8TmZ5XwKz5GZ7QbhN8Hx1Y/wYKz3r8', 'Drs. Ahmad Hidayat', 'guru', 1),
('guru2@sekolah.sch.id', '$2y$12$LQv3c1yYqz3r8xFYZVQJKOa8TmZ5XwKz5GZ7QbhN8Hx1Y/wYKz3r8', 'Siti Nurjanah, S.Pd', 'guru', 1),
('guru3@sekolah.sch.id', '$2y$12$LQv3c1yYqz3r8xFYZVQJKOa8TmZ5XwKz5GZ7QbhN8Hx1Y/wYKz3r8', 'Budi Santoso, M.Pd', 'guru', 1);

INSERT INTO guru (user_id, nip, gelar_depan, gelar_belakang, jenis_kelamin, tempat_lahir, tanggal_lahir, no_hp) VALUES
(2, '197501012000121001', 'Drs.', NULL, 'L', 'Jakarta', '1975-01-01', '081234567801'),
(3, '198003032005012002', NULL, 'S.Pd', 'P', 'Bandung', '1980-03-03', '081234567802'),
(4, '198505052010011003', NULL, 'M.Pd', 'L', 'Surabaya', '1985-05-05', '081234567803');

-- ────────────────────────────────────────────────────────────────────────────────
-- 6. SAMPLE SISWA
-- ────────────────────────────────────────────────────────────────────────────────
-- Password untuk semua siswa: Siswa1234!
INSERT INTO users (email, password, nama_lengkap, role, is_active) VALUES
('siswa1@sekolah.sch.id', '$2y$12$LQv3c1yYqz3r8xFYZVQJKOa8TmZ5XwKz5GZ7QbhN8Hx1Y/wYKz3r8', 'Andi Wijaya', 'siswa', 1),
('siswa2@sekolah.sch.id', '$2y$12$LQv3c1yYqz3r8xFYZVQJKOa8TmZ5XwKz5GZ7QbhN8Hx1Y/wYKz3r8', 'Dewi Lestari', 'siswa', 1),
('siswa3@sekolah.sch.id', '$2y$12$LQv3c1yYqz3r8xFYZVQJKOa8TmZ5XwKz5GZ7QbhN8Hx1Y/wYKz3r8', 'Rizky Pratama', 'siswa', 1);

INSERT INTO siswa (user_id, nisn, nis, jenis_kelamin, tempat_lahir, tanggal_lahir, agama, no_hp, nama_ayah, nama_ibu, tanggal_masuk, status) VALUES
(5, '0098765432', '2024001', 'L', 'Jakarta', '2008-05-10', 'Islam', '081298765001', 'Budi Wijaya', 'Siti Aminah', '2024-07-15', 'aktif'),
(6, '0098765433', '2024002', 'P', 'Bandung', '2008-08-15', 'Islam', '081298765002', 'Hendra Lestari', 'Fatimah', '2024-07-15', 'aktif'),
(7, '0098765434', '2024003', 'L', 'Surabaya', '2008-12-20', 'Kristen', '081298765003', 'Agus Pratama', 'Maria', '2024-07-15', 'aktif');

-- ────────────────────────────────────────────────────────────────────────────────
-- 7. RELASI SISWA - KELAS (Tahun Ajaran Aktif)
-- ────────────────────────────────────────────────────────────────────────────────
INSERT INTO siswa_kelas (siswa_id, kelas_id, tahun_ajaran_id) VALUES
(1, 1, 1),  -- Andi Wijaya → X-A
(2, 1, 1),  -- Dewi Lestari → X-A
(3, 2, 1);  -- Rizky Pratama → X-B

-- ────────────────────────────────────────────────────────────────────────────────
-- 8. RELASI GURU - MATA PELAJARAN
-- ────────────────────────────────────────────────────────────────────────────────
INSERT INTO guru_mapel (guru_id, mapel_id) VALUES
(1, 1),  -- Ahmad Hidayat → Matematika
(2, 2),  -- Siti Nurjanah → Bahasa Indonesia
(3, 8);  -- Budi Santoso → Fisika

-- ────────────────────────────────────────────────────────────────────────────────
-- 9. SAMPLE JADWAL PELAJARAN (X-A, Semester 1 2024/2025)
-- ────────────────────────────────────────────────────────────────────────────────
INSERT INTO jadwal_pelajaran (kelas_id, mapel_id, guru_id, tahun_ajaran_id, hari, jam_mulai, jam_selesai, ruang) VALUES
(1, 1, 1, 1, 'Senin', '07:30:00', '09:00:00', 'R.101'),      -- X-A, Matematika, Senin jam 1-2
(1, 2, 2, 1, 'Senin', '09:15:00', '10:45:00', 'R.101'),      -- X-A, Bahasa Indonesia, Senin jam 3-4
(1, 3, 3, 1, 'Selasa', '07:30:00', '09:00:00', 'R.101');     -- X-A, Bahasa Inggris, Selasa jam 1-2

-- ────────────────────────────────────────────────────────────────────────────────
-- 10. SAMPLE PENGUMUMAN
-- ────────────────────────────────────────────────────────────────────────────────
INSERT INTO pengumuman (judul, konten, target_role, tanggal_publish, tanggal_expired, is_active, created_by) VALUES
(
    'Selamat Datang Tahun Ajaran 2024/2025',
    'Selamat datang di tahun ajaran baru 2024/2025. Semoga tahun ini menjadi tahun yang penuh prestasi dan keberkahan.',
    NULL,
    '2024-07-01 08:00:00',
    '2024-07-31 23:59:59',
    1,
    1
),
(
    'Pengumpulan Tugas Matematika',
    'Tugas Matematika Bab 1 dikumpulkan paling lambat tanggal 25 Juli 2024.',
    '["siswa"]',
    '2024-07-15 10:00:00',
    '2024-07-25 23:59:59',
    1,
    1
);

-- ────────────────────────────────────────────────────────────────────────────────
-- 11. SAMPLE BUKU PERPUSTAKAAN
-- ────────────────────────────────────────────────────────────────────────────────
INSERT INTO buku (kode_buku, judul, pengarang, penerbit, tahun_terbit, isbn, kategori, stok, tersedia) VALUES
('BK001', 'Matematika SMA Kelas X', 'Tim Penulis', 'Erlangga', 2023, '9786024341234', 'Pelajaran', 15, 15),
('BK002', 'Fisika untuk SMA', 'Dr. Ahmad', 'Gramedia', 2023, '9786020388456', 'Pelajaran', 12, 12),
('BK003', 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, '9789793062792', 'Fiksi', 5, 5);

-- ════════════════════════════════════════════════════════════════════════════════
-- CATATAN PASSWORD:
-- ════════════════════════════════════════════════════════════════════════════════
-- Semua password di atas adalah SAMPLE HASH untuk development.
-- Di production, gunakan password_hash() PHP untuk generate hash yang sebenarnya.
--
-- Contoh generate hash yang benar di PHP:
-- $hash = password_hash('Admin1234!', PASSWORD_BCRYPT, ['cost' => 12]);
--
-- Default credentials:
-- - Admin: admin@sekolah.sch.id / Admin1234!
-- - Guru: guru1@sekolah.sch.id / Guru1234!
-- - Siswa: siswa1@sekolah.sch.id / Siswa1234!
-- ════════════════════════════════════════════════════════════════════════════════
