# Konfigurasi WampServer — VirtualHost HTTPS (Port 8903)

> Dokumen ini menjelaskan konfigurasi Apache VirtualHost untuk menjalankan
> aplikasi secara lokal di WampServer dengan HTTPS pada port 8903.
> Simpan salinan konfigurasi vhost di sini agar mudah dipulihkan bila
> konfigurasi Wamp hilang (pernah terjadi).

## Ringkasan

| Item | Nilai |
|---|---|
| Server | WampServer (Apache 2.4.65, OpenSSL 3.5.1, PHP 8.3.28, mod_fcgid) |
| Path instalasi Apache | `D:\_titip_pa_kaji\wamp64-2\bin\apache\apache2.4.65` |
| Port HTTPS | `8903` |
| ServerName | `192.168.0.100` (LAN) — juga bisa diakses via `localhost` |
| DocumentRoot | `D:/workspace/app-manajemen-sekolah/public` |
| Sertifikat | `D:/workspace/app-manajemen-sekolah/cert.pem` + `key.pem` |
| Log | `D:/workspace/app-manajemen-sekolah/storage/logs/apache-*.log` |
| URL aplikasi | `https://localhost:8903` / `https://192.168.0.100:8903` |

## Isi VirtualHost (salinan)

Letakkan blok berikut di file konfigurasi vhost Apache Wamp
(`wamp64-2/bin/apache/apache2.4.65/conf/extra/httpd-vhosts.conf`,
atau file `vhosts` yang di-include oleh `httpd.conf`):

```apache
# HTTPS Virtual Host untuk Sistem Manajemen Sekolah
<VirtualHost *:8903>
    ServerName 192.168.0.100
    DocumentRoot "D:/workspace/app-manajemen-sekolah/public"

    SSLEngine on
    SSLCertificateFile     "d:/workspace/app-manajemen-sekolah/cert.pem"
    SSLCertificateKeyFile  "d:/workspace/app-manajemen-sekolah/key.pem"

    <Directory "D:/workspace/app-manajemen-sekolah/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog "D:/workspace/app-manajemen-sekolah/storage/logs/apache-error.log"
    CustomLog "D:/workspace/app-manajemen-sekolah/storage/logs/apache-access.log" combined
</VirtualHost>
```

### Checklist prasyarat agar vhost ini berjalan

1. **Listen port** — pastikan `httpd.conf` berisi:
   ```apache
   Listen 8903
   Listen 0.0.0.0:8903   # bila ingin diakses dari LAN (192.168.0.100)
   ```
2. **Aktifkan modul SSL** — hapus komentar `#` pada baris berikut di `httpd.conf`:
   ```apache
   LoadModule ssl_module modules/mod_ssl.so
   Include conf/extra/httpd-ssl.conf   # opsional; vhost di atas sudah self-contained
   ```
3. **Sertifikat tersedia** — `cert.pem` dan `key.pem` ada di root repo lokal
   (`D:/workspace/app-manajemen-sekolah/`). File ini **tidak pernah** masuk git
   (sudah diabaikan di `.gitignore`: `*.pem`, `*.key`, `cert.pem`, `key.pem`).
4. **Direktori log ada** — `storage/logs/` harus ada sebelum Apache start,
   kalau tidak Apache gagal startup dengan pesan di Apache error log Windows.
5. **Restart Wamp** — restart semua service dari tray icon Wamp setelah
   mengubah vhost.

## Membuat ulang sertifikat (bila hilang)

Sertifikat ini self-signed untuk pengembangan lokal/LAN. Contoh dengan
OpenSSL (mis. binary OpenSSL bawaan Wamp atau instalasi Git for Windows):

```powershell
openssl req -x509 -newkey rsa:2048 -sha256 -days 825 -nodes `
  -keyout D:\workspace\app-manajemen-sekolah\key.pem `
  -out    D:\workspace\app-manajemen-sekolah\cert.pem `
  -subj "/CN=192.168.0.100" `
  -addext "subjectAltName=DNS:localhost,IP:192.168.0.100,IP:127.0.0.1"
```

Alternatif mudah: gunakan [mkcert](https://github.com/FiloSottile/mkcert)
untuk sertifikat lokal yang dipercaya browser otomatis.

> Peringatan: `key.pem` adalah private key. Jangan pernah di-commit atau
> dibagikan. File sudah dijamin `.gitignore` (lihat PR #2).

## Gejala bila vhost hilang / rusak (pemecahan masalah)

Insiden yang pernah terjadi: tray Wamp tampak "hijau / all running", tetapi
seluruh request HTTPS gagal dengan **503** di browser dan curl error:

```
schannel: SEC_E_INVALID_TOKEN (0x80090308) — curl: (35)
```

Artinya: TCP tersambung ke port 8903, tetapi yang menjawab **bukan TLS**
(berhasil dijawab hanya bila request dikirim sebagai plain HTTP).

Langkah diagnosis cepat (PowerShell):

```powershell
# 1. Siapa yang listen di port aplikasi?
netstat -ano | findstr :8903
Get-Process -Id <PID> | Select-Object Id, ProcessName, Path

# 2. Coba plain HTTP — kalau HTTP menjawab (404/200), vhost HTTPS hilang
curl.exe -v "http://localhost:8903/ppdb/api/csrf-token"

# 3. Coba HTTPS — kalau gagal TLS handshake, SSL module/cert bermasalah
curl.exe -k -v "https://localhost:8903/ppdb/api/csrf-token"
```

Interpretasi hasil:

- **HTTP jalan, HTTPS gagal** → vhost `<VirtualHost *:8903>` dengan
  `SSLEngine on` hilang/ter-comment. Pulihkan blok di atas.
- **Tidak ada yang listen** → Apache tidak jalan; cek tray Wamp dan
  Windows Event Viewer.
- **PID bukan `httpd.exe`** → port dipakai proses lain; pindahkan aplikasi
  ke port lain atau matikan proses tersebut.
- Halaman login/app masih tampil padahal server mati → itu cache
  **service worker** (offline page), bukan bukti server hidup.
