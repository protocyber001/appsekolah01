# ERD — Relasi Antar Tabel yang Berhubungan dengan `siswa`

Dokumentasi ini dipetakan dari query nyata di `app/Models/` dan migration
`database/migrations/` — bukan asumsi skema.

## Diagram Relasi

```mermaid
erDiagram
    users                 ||--o|  siswa           : "user_id (akun login)"
    siswa                 ||--o{  siswa_kelas     : "siswa_id"
    kelas                 ||--o{  siswa_kelas     : "kelas_id"
    tahun_ajaran          ||--o{  siswa_kelas     : "tahun_ajaran_id"

    siswa                 ||--o{  absensi_siswa   : "siswa_id"
    kelas                 ||--o{  absensi_siswa   : "kelas_id"
    tahun_ajaran          ||--o{  absensi_siswa   : "tahun_ajaran_id"
    scan_devices          ||--o{  absensi_siswa   : "scan_device_id"

    siswa                 ||--o{  spp_payments    : "siswa_id"
    tahun_ajaran          ||--o{  spp_payments    : "tahun_ajaran_id"

    siswa                 ||--o{  nilai_siswa     : "siswa_id"
    mapel                 ||--o{  nilai_siswa     : "mapel_id"
    tahun_ajaran          ||--o{  nilai_siswa     : "tahun_ajaran_id"

    siswa                 ||--o{  siswa_ortu      : "siswa_id"
    users                 ||--o{  siswa_ortu      : "user_id (akun ortu)"

    siswa                 ||--o{  submissions     : "siswa_id"
    materi                ||--o{  submissions     : "materi_id"
    submissions           ||--o{  quiz_answers    : "submission_id"
    quiz_questions        ||--o{  quiz_answers    : "question_id"

    calon_siswa           ||--o|  registrasi_ulang : "calon_id (PPDB)"
    siswa                 ||--o|  registrasi_ulang : "siswa_id (diisi saat konversi)"

    siswa                 ||--o{  peminjaman      : "peminjam_id (polimorfik)"
    inventaris            ||--o{  peminjaman_detail : "inventaris_id"
    peminjaman            ||--o{  peminjaman_detail : "peminjaman_id"

    guru                  ||--o{  wali_kelas      : "guru_id"
    kelas                 ||--o{  wali_kelas      : "kelas_id"
```

Keterangan notasi: `||--o{` = satu ke banyak, `||--o|` = satu ke nol-atau-satu.

## Penjelasan Per Kelompok

### 1. Langsung ber-FK `siswa_id` (relasi utama)

| Tabel | Fungsi | FK lain |
|---|---|---|
| `siswa_kelas` | Penempatan siswa di kelas per tahun ajaran | `kelas_id`, `tahun_ajaran_id` |
| `absensi_siswa` | Absensi harian & QR check-in | `kelas_id`, `tahun_ajaran_id`, `scan_device_id` |
| `spp_payments` | Tagihan & pembayaran SPP per bulan/tahun | `tahun_ajaran_id`; status: `belum`/`lunas`/`terlambat` |
| `nilai_siswa` | Nilai UH/UTS/UAS/Tugas/Praktik | `mapel_id`, `tahun_ajaran_id` |
| `siswa_ortu` | Penghubung siswa ↔ akun ortu (notifikasi absensi) | `user_id` (users role ortu) |
| `submissions` | Pengumpulan tugas e-learning | `materi_id` → `materi` |
| `quiz_answers` | Jawaban kuis | `submission_id` → `submissions` |
| `registrasi_ulang` | Jalur PPDB: `calon_id` → diisi `siswa_id` setelah konversi jadi siswa | `calon_id` → `calon_siswa` |
| `peminjaman` | Peminjaman inventaris — **polimorfik** (`peminjam_type` = `siswa`/`guru`) | `peminjaman_detail` → `inventaris` |

### 2. Relasi via akun (`users`)

`siswa.user_id` → `users.id`. Tabel `messages`, `conversations` /
`conversation_members`, `forum_komentar`, `notifications`, dan
`activity_log` tidak ber-FK ke `siswa` langsung, tetapi ke `users.id` —
sehingga terjangkau lewat akun siswa.

### 3. Tabel induk/pendukung

- `users` — akun login (siswa & ortu).
- `kelas` + `tahun_ajaran` — dipakai hampir semua tabel di atas.
- `scan_devices` — perangkat QR absensi.
- `mapel` — nilai & materi.
- `guru` → `wali_kelas` — wali kelas dari kelas siswa.
- `calon_siswa` — asal konversi PPDB menjadi siswa.

## Catatan Penting

- Tabel `siswa`: `id, user_id, nisn, nis, foto, qr_token, status ('aktif'/...),
  tanggal_lahir, tempat_lahir, jenis_kelamin, agama, alamat, nama_ayah, nama_ibu,
  pekerjaan_ayah, pekerjaan_ibu, no_hp, no_hp_ortu, tanggal_masuk, ...`
  + soft delete (`deleted_at`).
- Tabel `siswa_kelas` **tidak punya kolom `deleted_at`** — baris kelas terakhir
  per siswa diambil dengan pola `MAX(id)`:

  ```sql
  LEFT JOIN siswa_kelas sk ON s.id = sk.siswa_id
      AND sk.id = (
          SELECT MAX(sk2.id) FROM siswa_kelas sk2
          WHERE sk2.siswa_id = s.id
      )
  ```

- `peminjaman` satu-satunya tabel polimorfik terhadap siswa — join harus
  dengan kondisi `peminjam_type = 'siswa'`.
- Konvensi status `spp_payments`: `belum` = belum bayar; `lunas` = dibayar
  s.d. tanggal 10; `terlambat` = dibayar lewat tanggal 10 (tetap sudah bayar).
