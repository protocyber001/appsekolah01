<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Route Configuration — Definisi Routing Aplikasi
 * ═══════════════════════════════════════════════════════════════════════════
 * Format: Router::add('METHOD', '/path', 'Controller', 'method', [middlewares])
 *
 * Middleware yang tersedia:
 * - 'auth'       → AuthMiddleware::handle() — cek user sudah login
 * - 'guest'      → Redirect ke dashboard jika sudah login
 * - 'role:admin' → RoleMiddleware::handle('admin') — cek role admin
 * - 'role:guru'  → RoleMiddleware::handle('guru')
 * - 'role:siswa' → RoleMiddleware::handle('siswa')
 * ═══════════════════════════════════════════════════════════════════════════
 */

// ── AUTHENTICATION ROUTES ────────────────────────────────────────────────────
Router::add('GET', '/', 'AuthController', 'loginPage', ['guest']);
Router::add('GET', '/login', 'AuthController', 'loginPage', ['guest']);
Router::add('POST', '/login', 'AuthController', 'login', ['guest']);
Router::add('GET', '/logout', 'AuthController', 'logout', ['auth']);
Router::add('GET', '/api/csrf-token', 'AuthController', 'getCsrfToken', []);

// ── QR CODE LOGIN ROUTES ─────────────────────────────────────────────────────
Router::add('POST', '/api/qr-login/generate', 'QrLoginController', 'generate', ['guest']);
Router::add('GET', '/api/qr-login/check/{token}', 'QrLoginController', 'check', ['guest']);
Router::add('GET', '/qr-scan', 'QrLoginController', 'showScanConfirm', ['auth']);
Router::add('POST', '/api/qr-login/confirm', 'QrLoginController', 'confirmLogin', ['auth']);
Router::add('POST', '/api/qr-login/cancel/{token}', 'QrLoginController', 'cancelLogin', ['guest']);
Router::add('POST', '/login/process-qr', 'AuthController', 'processQr', ['guest']);
// Login langsung via scan QR kartu siswa dengan kamera di halaman login
Router::add('POST', '/api/auth/qr-scan-login', 'AuthController', 'loginScanQr', ['guest']);
Router::add(
    'POST',
    '/api/auth/qr-scan-verify-pin',
    'AuthController',
    'verifyQrPin',
    ['guest'],
);
// ── QR CODE GENERATION & SERVING (Offline) ───────────────────────────────────
Router::add('GET', '/qr-codes/{filename}', 'QrController', 'serveQr', []);
Router::add('POST', '/api/qr/generate', 'QrController', 'generateQr', ['auth']);
Router::add(
    'GET',
    '/api/qr/storage-info',
    'QrController',
    'getStorageInfo',
    ['auth', 'role:admin'],
);
Router::add('POST', '/api/qr/clean-old', 'QrController', 'cleanOld', ['auth', 'role:admin']);
// ── PORTAL SCAN QR ABSENSI (Tanpa auth session — pakai device_token) ─────────
Router::add('GET', '/scan-portal', 'ScanPortalController', 'index', []);
Router::add('GET', '/scan-portal/pairing/{token}', 'ScanPortalController', 'pairing', []);
Router::add('GET', '/api/scan-portal/status', 'ScanPortalController', 'apiStatus', []);
Router::add('POST', '/api/scan-portal/check-in', 'ScanPortalController', 'apiCheckIn', []);
Router::add(
    'POST',
    '/api/scan-portal/check-in-manual',
    'ScanPortalController',
    'apiCheckInManual',
    [],
);
Router::add(
    'POST',
    '/api/scan-portal/verify-pin',
    'ScanPortalController',
    'apiVerifyPin',
    [],
);
Router::add(
    'POST',
    '/api/scan-portal/pairing-manual',
    'ScanPortalController',
    'apiPairingManual',
    [],
);
// ── MANAJEMEN PERANGKAT SCAN (Admin Only) ─────────────────────────────────────
Router::add(
    'GET',
    '/absensi/perangkat-scan',
    'ScanDeviceController',
    'index',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/absensi/perangkat-scan/tambah',
    'ScanDeviceController',
    'store',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/absensi/perangkat-scan/{id}',
    'ScanDeviceController',
    'show',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/absensi/perangkat-scan/{id}/hapus',
    'ScanDeviceController',
    'destroy',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/absensi/perangkat-scan/{id}/toggle',
    'ScanDeviceController',
    'toggleActive',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/absensi/perangkat-scan/{id}/refresh',
    'ScanDeviceController',
    'regeneratePairing',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/absensi/perangkat-scan/{id}/pemegang',
    'ScanDeviceController',
    'setPemegang',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/absensi/perangkat-scan/{id}/pin',
    'ScanDeviceController',
    'setPin',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/absensi/perangkat-scan/{id}/kategori',
    'ScanDeviceController',
    'setKategori',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/absensi/perangkat-scan/pengaturan',
    'ScanDeviceController',
    'simpanPengaturan',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/api/perangkat-scan',
    'ScanDeviceController',
    'apiIndex',
    ['auth', 'role:admin'],
);
// ── JADWAL PIKET GURU (Admin Only) ───────────────────────────────────────────
Router::add(
    'GET',
    '/absensi/jadwal-piket',
    'JadwalPiketController',
    'index',
    ['auth', 'role:admin'],
);
Router::add('POST', '/api/jadwal-piket', 'JadwalPiketController', 'store', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/api/jadwal-piket/{id}',
    'JadwalPiketController',
    'update',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/jadwal-piket/{id}/hapus',
    'JadwalPiketController',
    'destroy',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/api/jadwal-piket',
    'JadwalPiketController',
    'apiIndex',
    ['auth', 'role:admin'],
);
// ── STRUKTUR ORGANISASI ──
Router::add('GET', '/struktur-organisasi', 'StrukturOrganisasiController', 'tampil', ['auth']);
Router::add(
    'GET',
    '/struktur-organisasi/kelola',
    'StrukturOrganisasiController',
    'kelola',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/struktur-organisasi/kelola/simpan',
    'StrukturOrganisasiController',
    'simpan',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/struktur-organisasi/kelola/hapus',
    'StrukturOrganisasiController',
    'hapus',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/struktur-organisasi/kelola/upload-foto',
    'StrukturOrganisasiController',
    'uploadFoto',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/struktur-organisasi/kelola/duplikat',
    'StrukturOrganisasiController',
    'duplikat',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/struktur-organisasi/posisi',
    'StrukturOrganisasiController',
    'simpanPosisi',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/struktur-organisasi/posisi/reset',
    'StrukturOrganisasiController',
    'resetPosisi',
    ['auth', 'role:admin'],
);
// ── DASHBOARD ────────────────────────────────────────────────────────────────
Router::add('GET', '/dashboard', 'DashboardController', 'index', ['auth']);
// ── MANAJEMEN USER (Admin Only) ───────────────────────────────────────────────
Router::add('GET', '/manajemen-user', 'UserController', 'index', ['auth', 'role:admin']);
Router::add('GET', '/manajemen-user/tambah', 'UserController', 'create', ['auth', 'role:admin']);
Router::add('POST', '/manajemen-user/tambah', 'UserController', 'store', ['auth', 'role:admin']);
Router::add('GET', '/manajemen-user/{id}', 'UserController', 'show', ['auth', 'role:admin']);
Router::add('GET', '/manajemen-user/{id}/edit', 'UserController', 'edit', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/manajemen-user/{id}/edit',
    'UserController',
    'update',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/manajemen-user/{id}/hapus',
    'UserController',
    'destroy',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/manajemen-user/{id}/toggle-status',
    'UserController',
    'toggleStatus',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/manajemen-user/{id}/reset-password',
    'UserController',
    'resetPassword',
    ['auth', 'role:admin'],
);
// ── ADMIN SPECIAL ACTIONS ────────────────────────────────────────────────────
Router::add('GET', '/admin', 'DashboardController', 'index', ['auth', 'role:admin']);
Router::add('POST', '/api/admin/login-as', 'AdminController', 'loginAs', ['auth', 'role:admin']);
Router::add('GET', '/admin/return', 'AdminController', 'returnToAdmin', ['auth']);
// ── PROFIL — All authenticated users ──────────────────────────────────────────
Router::add('GET', '/profil', 'ProfilController', 'index', ['auth']);
Router::add('GET', '/profil/edit', 'ProfilController', 'edit', ['auth']);
Router::add('POST', '/profil/update', 'ProfilController', 'update', ['auth']);
Router::add('POST', '/profil/upload-foto', 'ProfilController', 'uploadFoto', ['auth']);
Router::add('POST', '/profil/qr-kartu', 'ProfilController', 'kartuQrGenerate', ['auth']);
Router::add('POST', '/profil/qr-pin', 'ProfilController', 'kartuQrPin', ['auth']);
Router::add(
    'GET',
    '/profil/ubah-email',
    'ProfilController',
    'ubahEmailForm',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'POST',
    '/profil/ubah-email',
    'ProfilController',
    'ubahEmail',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/profil/ubah-password',
    'ProfilController',
    'ubahPasswordForm',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'POST',
    '/profil/ubah-password',
    'ProfilController',
    'ubahPassword',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
// ── SISWA (CRUD) — Admin & TU Only ───────────────────────────────────────────
Router::add('GET', '/siswa', 'SiswaController', 'index', ['auth', 'role:admin']);
Router::add('GET', '/siswa/tambah', 'SiswaController', 'create', ['auth', 'role:admin']);
Router::add('POST', '/siswa/tambah', 'SiswaController', 'store', ['auth', 'role:admin']);
Router::add('GET', '/siswa/{id}', 'SiswaController', 'show', ['auth', 'role:admin']);
Router::add('GET', '/siswa/{id}/edit', 'SiswaController', 'edit', ['auth', 'role:admin']);
Router::add('POST', '/siswa/{id}/edit', 'SiswaController', 'update', ['auth', 'role:admin']);
Router::add('POST', '/siswa/{id}/hapus', 'SiswaController', 'destroy', ['auth', 'role:admin']);
Router::add('POST', '/siswa/{id}/ortu', 'SiswaController', 'tambahOrtu', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/siswa/{id}/ortu/hapus',
    'SiswaController',
    'hapusOrtu',
    ['auth', 'role:admin'],
);
Router::add('POST', '/siswa/{id}/restore', 'SiswaController', 'restore', ['auth', 'role:admin']);
// ── GURU (CRUD) — Admin & TU Only ────────────────────────────────────────────
Router::add('GET', '/guru', 'GuruController', 'index', ['auth', 'role:admin']);
Router::add('GET', '/guru/tambah', 'GuruController', 'create', ['auth', 'role:admin']);
Router::add('POST', '/guru/tambah', 'GuruController', 'store', ['auth', 'role:admin']);
Router::add('GET', '/guru/{id}', 'GuruController', 'show', ['auth', 'role:admin']);
Router::add('GET', '/guru/{id}/edit', 'GuruController', 'edit', ['auth', 'role:admin']);
Router::add('POST', '/guru/{id}/edit', 'GuruController', 'update', ['auth', 'role:admin']);
Router::add('POST', '/guru/{id}/hapus', 'GuruController', 'destroy', ['auth', 'role:admin']);
Router::add('POST', '/guru/{id}/restore', 'GuruController', 'restore', ['auth', 'role:admin']);
// ── KELAS (CRUD) — Admin & TU Only ───────────────────────────────────────────
Router::add('GET', '/kelas', 'KelasController', 'index', ['auth', 'role:admin']);
Router::add('GET', '/kelas/tambah', 'KelasController', 'create', ['auth', 'role:admin']);
Router::add('POST', '/kelas/tambah', 'KelasController', 'store', ['auth', 'role:admin']);
Router::add('GET', '/kelas/{id}', 'KelasController', 'show', ['auth', 'role:admin']);
Router::add('GET', '/kelas/{id}/edit', 'KelasController', 'edit', ['auth', 'role:admin']);
Router::add('POST', '/kelas/{id}/edit', 'KelasController', 'update', ['auth', 'role:admin']);
Router::add('POST', '/kelas/{id}/hapus', 'KelasController', 'destroy', ['auth', 'role:admin']);
Router::add('POST', '/kelas/{id}/restore', 'KelasController', 'restore', ['auth', 'role:admin']);
// ── WALI KELAS (Admin Management) — Admin & TU Only ──────────────────────────
Router::add(
    'GET',
    '/manajemen/wali-kelas',
    'ManajemenWaliKelasController',
    'index',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/manajemen/wali-kelas/tambah',
    'ManajemenWaliKelasController',
    'create',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/manajemen/wali-kelas',
    'ManajemenWaliKelasController',
    'store',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/manajemen/wali-kelas/{id}/edit',
    'ManajemenWaliKelasController',
    'edit',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/manajemen/wali-kelas/{id}/update',
    'ManajemenWaliKelasController',
    'update',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/manajemen/wali-kelas/{id}/delete',
    'ManajemenWaliKelasController',
    'delete',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/manajemen/wali-kelas/{id}/restore',
    'ManajemenWaliKelasController',
    'restore',
    ['auth', 'role:admin'],
);
// ── WALI KELAS (Guru Dashboard) — Guru Only ──────────────────────────────────
Router::add(
    'GET',
    '/wali-kelas/dashboard',
    'WaliKelasController',
    'dashboard',
    ['auth', 'role:guru'],
);
Router::add('GET', '/wali-kelas/siswa', 'WaliKelasController', 'siswa', ['auth', 'role:guru']);
Router::add(
    'GET',
    '/wali-kelas/siswa/{id}',
    'WaliKelasController',
    'siswaDetail',
    ['auth', 'role:guru'],
);
Router::add('GET', '/wali-kelas/absensi', 'WaliKelasController', 'absensi', ['auth', 'role:guru']);
Router::add('GET', '/wali-kelas/nilai', 'WaliKelasController', 'nilai', ['auth', 'role:guru']);
Router::add(
    'GET',
    '/wali-kelas/kenaikan',
    'WaliKelasController',
    'kenaikan',
    ['auth', 'role:guru'],
);
Router::add(
    'POST',
    '/wali-kelas/kenaikan/eksekusi',
    'WaliKelasController',
    'eksekusiKenaikan',
    ['auth', 'role:guru'],
);
Router::add(
    'GET',
    '/wali-kelas/kenaikan/export',
    'WaliKelasController',
    'exportKenaikan',
    ['auth', 'role:guru'],
);
// ── MAPEL (CRUD) — Admin & TU Only ───────────────────────────────────────────
Router::add('GET', '/mapel', 'MapelController', 'index', ['auth', 'role:admin']);
Router::add('GET', '/mapel/tambah', 'MapelController', 'create', ['auth', 'role:admin']);
Router::add('POST', '/mapel/tambah', 'MapelController', 'store', ['auth', 'role:admin']);
Router::add('GET', '/mapel/{id}', 'MapelController', 'show', ['auth', 'role:admin']);
Router::add('GET', '/mapel/{id}/edit', 'MapelController', 'edit', ['auth', 'role:admin']);
Router::add('POST', '/mapel/{id}/edit', 'MapelController', 'update', ['auth', 'role:admin']);
Router::add('POST', '/mapel/{id}/hapus', 'MapelController', 'destroy', ['auth', 'role:admin']);
Router::add('POST', '/mapel/{id}/restore', 'MapelController', 'restore', ['auth', 'role:admin']);
Router::add('POST', '/mapel/{id}/toggle', 'MapelController', 'toggleAktif', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/mapel/{id}/guru',
    'MapelController',
    'saveGuruPengampu',
    ['auth', 'role:admin'],
);
// ── JADWAL — Admin & Guru ────────────────────────────────────────────────────
Router::add('GET', '/jadwal', 'JadwalController', 'index', ['auth']);
Router::add('GET', '/jadwal/tambah', 'JadwalController', 'create', ['auth', 'role:admin']);
Router::add('POST', '/jadwal/tambah', 'JadwalController', 'store', ['auth', 'role:admin']);
Router::add('GET', '/jadwal/{id}/edit', 'JadwalController', 'edit', ['auth', 'role:admin']);
Router::add('POST', '/jadwal/{id}/edit', 'JadwalController', 'update', ['auth', 'role:admin']);
Router::add('POST', '/jadwal/{id}/hapus', 'JadwalController', 'destroy', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/jadwal/{id}/pindah',
    'JadwalController',
    'moveToSlot',
    ['auth', 'role:admin'],
);
Router::add('POST', '/jadwal/{id}/restore', 'JadwalController', 'restore', ['auth', 'role:admin']);
Router::add('POST', '/jadwal/duplikat', 'JadwalController', 'duplikat', ['auth', 'role:admin']);
// ── ABSENSI — Admin, Guru, Siswa/Ortu ───────────────────────────────────────
Router::add('GET', '/absensi', 'AbsensiController', 'index', ['auth']);
Router::add(
    'GET',
    '/absensi/kelas/{id}',
    'AbsensiController',
    'input',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/absensi/kelas/{id}/simpan',
    'AbsensiController',
    'store',
    ['auth', 'role:admin,guru'],
);
Router::add('GET', '/absensi/rekap', 'AbsensiController', 'rekap', ['auth']);
Router::add('GET', '/absensi/saya', 'AbsensiController', 'saya', ['auth', 'role:siswa,ortu']);
// ── ABSENSI QR CHECK-IN ────────────────────────────────────────────────────────
Router::add('GET', '/absensi/qr-scanner', 'AbsensiQrController', 'scanner', ['auth']);
Router::add('POST', '/api/absensi/qr-check-in', 'AbsensiQrController', 'apiCheckIn', ['auth']);
Router::add(
    'GET',
    '/api/absensi/qr-generate/{siswa_id}',
    'AbsensiQrController',
    'apiGenerateQr',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/api/absensi/qr-generate-bulk',
    'AbsensiQrController',
    'apiGenerateQrBulk',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/absensi/qr-print/{kelas_id}',
    'AbsensiQrController',
    'printQrCodes',
    ['auth', 'role:admin,guru'],
);
// ── NILAI — Admin, Guru, Siswa ──────────────────────────────────────────────
Router::add('GET', '/nilai', 'NilaiController', 'index', ['auth', 'role:admin,guru']);
Router::add(
    'GET',
    '/nilai/kelas/{kelas}/mapel/{mapel}/siswa/{siswa}',
    'NilaiController',
    'input',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/nilai/kelas/{kelas}/mapel/{mapel}',
    'NilaiController',
    'input',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/nilai/kelas/{kelas}/mapel/{mapel}/simpan',
    'NilaiController',
    'store',
    ['auth', 'role:admin,guru'],
);
Router::add('GET', '/nilai/rekap', 'NilaiController', 'rekap', ['auth']);
Router::add('GET', '/nilai/saya', 'NilaiController', 'saya', ['auth', 'role:siswa,ortu']);
Router::add('GET', '/nilai/raport/{siswa_id}', 'NilaiController', 'downloadRaport', ['auth']);
Router::add('GET', '/api/nilai', 'NilaiController', 'apiNilai', ['auth']);
Router::add(
    'GET',
    '/api/nilai/bobot',
    'NilaiController',
    'apiPengaturanBobot',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/api/nilai/bobot',
    'NilaiController',
    'apiPengaturanBobot',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/api/nilai/kkm',
    'NilaiController',
    'apiPengaturanKkm',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/api/nilai/kkm',
    'NilaiController',
    'apiPengaturanKkm',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/nilai/kkm-duplikat',
    'NilaiController',
    'apiDuplikatKkm',
    ['auth', 'role:admin'],
);
// ── SPP (Pembayaran) — Admin/Guru (full), Siswa/Ortu (personal) ──────────────
Router::add('GET', '/spp', 'SppController', 'index', ['auth', 'role:admin,siswa,ortu']);
Router::add('GET', '/spp/tagihan', 'SppController', 'tagihan', ['auth', 'role:admin']);
Router::add('POST', '/spp/generate', 'SppController', 'generateTagihan', ['auth', 'role:admin']);
Router::add('GET', '/spp/rekap', 'SppController', 'rekap', ['auth', 'role:admin']);
Router::add('GET', '/spp/saya', 'SppController', 'saya', ['auth', 'role:siswa,ortu']);
Router::add('GET', '/spp/{id}/bayar', 'SppController', 'bayar', ['auth', 'role:admin']);
Router::add('POST', '/spp/{id}/bayar', 'SppController', 'prosesBayar', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/spp/{id}/bayar-online',
    'SppController',
    'bayarOnline',
    ['auth', 'role:admin,siswa,ortu'],
);
Router::add('GET', '/spp/{id}/bukti', 'SppController', 'bukti', ['auth', 'role:admin,siswa,ortu']);
Router::add(
    'GET',
    '/spp/{id}/kwitansi',
    'SppController',
    'downloadKwitansi',
    ['auth', 'role:admin,siswa,ortu'],
);
Router::add('POST', '/spp/webhook/midtrans', 'SppController', 'webhook', []);
// No auth for webhook
Router::add('GET', '/spp/payment-success', 'SppController', 'paymentSuccess', ['auth']);
Router::add('GET', '/spp/payment-error', 'SppController', 'paymentError', ['auth']);
Router::add('GET', '/spp/payment-pending', 'SppController', 'paymentPending', ['auth']);
Router::add('GET', '/api/spp', 'SppController', 'apiIndex', ['auth', 'role:admin']);
Router::add('GET', '/api/spp/statistik', 'SppController', 'apiStatistik', ['auth', 'role:admin']);
Router::add('GET', '/api/spp/riwayat', 'SppController', 'apiRiwayatSpp', ['auth', 'role:admin']);
Router::add('GET', '/api/spp/tunggakan', 'SppController', 'apiTunggakan', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/api/spp/daftar-generate',
    'SppController',
    'apiDaftarGenerate',
    ['auth', 'role:admin']
);
Router::add(
    'POST',
    '/spp/bayar-tunggakan',
    'SppController',
    'apiBayarTunggakan',
    ['auth', 'role:admin']
);
// ── KALENDER AKADEMIK — Admin Only ──────────────────────────────────────────
Router::add(
    'GET',
    '/kalender-akademik',
    'KalendarAkademikController',
    'index',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/kalender-akademik/tambah',
    'KalendarAkademikController',
    'tambah',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/kalender-akademik/simpan',
    'KalendarAkademikController',
    'simpan',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/kalender-akademik/{id}/edit',
    'KalendarAkademikController',
    'edit',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/kalender-akademik/{id}/edit',
    'KalendarAkademikController',
    'update',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/kalender-akademik/{id}/hapus',
    'KalendarAkademikController',
    'hapus',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/kalender-akademik/libur',
    'KalendarAkademikController',
    'daftarLibur',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/kalender-akademik/libur/tambah',
    'KalendarAkademikController',
    'tambahLibur',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/kalender-akademik/libur/{id}/edit',
    'KalendarAkademikController',
    'updateLibur',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/kalender-akademik/libur/{id}/hapus',
    'KalendarAkademikController',
    'hapusLibur',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/api/kalender-akademik/events',
    'KalendarAkademikController',
    'apiEvents',
    ['auth'],
);
// ── TAHUN AJARAN (CRUD) — Admin & TU Only ───────────────────────────────────
Router::add('GET', '/tahun-ajaran', 'TahunAjaranController', 'index', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/tahun-ajaran/tambah',
    'TahunAjaranController',
    'create',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/tahun-ajaran/tambah',
    'TahunAjaranController',
    'store',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/tahun-ajaran/{id}/edit',
    'TahunAjaranController',
    'edit',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/tahun-ajaran/{id}/edit',
    'TahunAjaranController',
    'update',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/tahun-ajaran/{id}/hapus',
    'TahunAjaranController',
    'destroy',
    ['auth', 'role:admin'],
);
// ── LAPORAN — Admin & Guru ──────────────────────────────────────────────────────
Router::add(
    'GET',
    '/api/dashboard/stats',
    'DashboardController',
    'apiStats',
    ['auth', 'role:admin'],
);
Router::add('GET', '/laporan', 'LaporanController', 'index', ['auth', 'role:admin,guru']);
Router::add('GET', '/laporan/siswa', 'LaporanController', 'siswa', ['auth', 'role:admin,guru']);
Router::add('GET', '/laporan/absensi', 'LaporanController', 'absensi', ['auth', 'role:admin,guru']);
Router::add('GET', '/laporan/nilai', 'LaporanController', 'nilai', ['auth', 'role:admin,guru']);
Router::add('GET', '/laporan/spp', 'LaporanController', 'spp', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/laporan/siswa/print',
    'LaporanController',
    'printSiswa',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/laporan/absensi/print',
    'LaporanController',
    'printAbsensi',
    ['auth', 'role:admin,guru'],
);
// Specific paths before generic {param} patterns
Router::add(
    'GET',
    '/laporan/nilai/print',
    'LaporanController',
    'printNilai',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/laporan/nilai/detail-siswa/{siswa_id}',
    'LaporanController',
    'nilaiDetailSiswa',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/laporan/nilai/raport/{siswa_id}',
    'LaporanController',
    'nilaiRaport',
    ['auth', 'role:admin,guru'],
);
Router::add('GET', '/laporan/spp/print', 'LaporanController', 'printSpp', ['auth', 'role:admin']);
// ── LAPORAN DINAS PENDIDIKAN — Admin Only ──────────────────────────────────────
Router::add('GET', '/laporan/dinas', 'LaporanDinasController', 'index', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/laporan/dinas/rekap-siswa',
    'LaporanDinasController',
    'rekapSiswa',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/laporan/dinas/rekap-akademik',
    'LaporanDinasController',
    'rekapAkademik',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/laporan/dinas/rekap-kehadiran',
    'LaporanDinasController',
    'rekapKehadiran',
    ['auth', 'role:admin'],
);
// ── PENGUMUMAN — Admin & Guru ────────────────────────────────────────────────
Router::add(
    'GET',
    '/pengumuman',
    'PengumumanController',
    'index',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/pengumuman/tambah',
    'PengumumanController',
    'create',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/pengumuman/detail/{id}',
    'PengumumanController',
    'show',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/pengumuman/edit/{id}',
    'PengumumanController',
    'edit',
    ['auth', 'role:admin,guru'],
);
// Streaming media pengumuman (audio/video) — terautentikasi, tanpa unduhan
Router::add(
    'GET',
    '/pengumuman/media/{id}/{any}',
    'PengumumanController',
    'streamMedia',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
// ── PENGATURAN WEBSITE (Admin Only) ──────────────────────────────────────────
Router::add('GET', '/pengaturan', 'PengaturanController', 'index', ['auth', 'role:admin']);
Router::add('POST', '/pengaturan/update', 'PengaturanController', 'update', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/pengaturan/update-qr',
    'PengaturanController',
    'updateQr',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/pengaturan/update-session-timeout',
    'PengaturanController',
    'updateSessionTimeout',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/pengaturan/regenerate-tokens',
    'PengaturanController',
    'regenerateTokens',
    ['auth', 'role:admin'],
);
// ── KARTU QR SISWA (Admin Only) ────────────────────────────────────────────────
Router::add('GET', '/absensi/kartu-qr', 'KartuQrController', 'index', ['auth', 'role:admin']);
// ══════════════════════════════════════════════════════════════════════════════
// API ENDPOINTS — JSON Response Only
// ══════════════════════════════════════════════════════════════════════════════

// ── API: Siswa ───────────────────────────────────────────────────────────────
Router::add('GET', '/api/siswa', 'SiswaController', 'apiIndex', ['auth']);
Router::add('POST', '/api/siswa', 'SiswaController', 'store', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/api/siswa/tahun-ajaran',
    'SiswaController',
    'apiUpdateTahunAjaran',
    ['auth', 'role:admin'],
);
// ── API: Guru ────────────────────────────────────────────────────────────────
Router::add('GET', '/api/guru', 'GuruController', 'apiIndex', ['auth']);
// ── API: Kelas ───────────────────────────────────────────────────────────────
Router::add('GET', '/api/kelas', 'KelasController', 'apiIndex', ['auth']);
Router::add('GET', '/api/kelas/{id}', 'KelasController', 'show', ['auth']);
// ── API: Mapel ───────────────────────────────────────────────────────────────
Router::add('GET', '/api/mapel', 'MapelController', 'apiIndex', ['auth']);
Router::add('GET', '/api/mapel/{id}/guru', 'MapelController', 'apiGuruByMapel', ['auth']);
// ── API: Locations (Provinces, Districts, Subdistricts, Villages) ─────────────
Router::add('GET', '/api/locations/provinsi', 'LocationController', 'provinsi', []);
Router::add(
    'GET',
    '/api/locations/kabupaten/{provinsiCode}',
    'LocationController',
    'kabupaten',
    [],
);
Router::add(
    'GET',
    '/api/locations/kecamatan/{kabupatenCode}',
    'LocationController',
    'kecamatan',
    [],
);
Router::add('GET', '/api/locations/desa/{kecamatanCode}', 'LocationController', 'desa', []);
Router::add('GET', '/api/locations/search', 'LocationController', 'search', []);
Router::add('GET', '/api/locations/geocode', 'LocationController', 'geocode', []);
Router::add('GET', '/api/locations/hierarchy/{code}', 'LocationController', 'hierarchy', []);
Router::add('GET', '/api/locations/verify/{code}', 'LocationController', 'verify', []);
// ── API: Absensi ─────────────────────────────────────────────────────────────
Router::add('GET', '/api/absensi/kelas', 'AbsensiController', 'apiByKelas', ['auth']);
Router::add('GET', '/api/absensi/rekap', 'AbsensiController', 'apiRekap', ['auth']);
// ── API: Nilai ───────────────────────────────────────────────────────────────
Router::add('GET', '/api/nilai', 'ApiNilaiController', 'index', ['auth']);
Router::add('POST', '/api/nilai', 'ApiNilaiController', 'store', ['auth', 'role:guru']);
// ── API: SPP ─────────────────────────────────────────────────────────────────
Router::add('GET', '/api/spp', 'ApiSppController', 'index', ['auth']);
Router::add('GET', '/api/spp/{id}', 'ApiSppController', 'show', ['auth']);
// ── API: Laporan ─────────────────────────────────────────────────────────────
Router::add('GET', '/api/laporan/siswa-by-kelas', 'LaporanController', 'apiSiswaByKelas', ['auth']);
// ── API: Pengumuman ──────────────────────────────────────────────────────────
Router::add(
    'GET',
    '/api/pengumuman',
    'PengumumanController',
    'apiIndex',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'POST',
    '/api/pengumuman',
    'PengumumanController',
    'store',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/api/pengumuman/{id}',
    'PengumumanController',
    'update',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/api/pengumuman/{id}/hapus',
    'PengumumanController',
    'destroy',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/api/pengumuman/{id}/status',
    'PengumumanController',
    'changeStatus',
    ['auth', 'role:admin'],
);
// ── API: Jadwal ──────────────────────────────────────────────────────────────
Router::add('GET', '/api/jadwal', 'JadwalController', 'apiIndex', ['auth']);
Router::add('GET', '/api/jadwal/{id}', 'JadwalController', 'apiShow', ['auth']);
Router::add('POST', '/api/jadwal/check-benturan', 'JadwalController', 'apiBenturan', ['auth']);
// ── API: Catat Mengajar & Jam Kerja ──
Router::add('GET', '/api/mengajar/jadwal-sesi', 'JadwalController', 'apiJadwalSesi', ['auth']);
Router::add('GET', '/api/mengajar/siswa-kelas', 'JadwalController', 'apiSiswaKelas', ['auth']);
Router::add('POST', '/api/mengajar/sesi', 'JadwalController', 'simpanSesi', ['auth']);
Router::add('POST', '/api/mengajar/izin', 'JadwalController', 'simpanIzin', ['auth']);

// ── Riwayat Sesi Mengajar (admin, kepala sekolah, guru bersangkutan) ──
Router::add('GET', '/mengajar', 'MengajarController', 'index', ['auth']);
Router::add('GET', '/mengajar/export', 'MengajarController', 'export', ['auth']);
Router::add('GET', '/mengajar/{id}', 'MengajarController', 'show', ['auth']);
Router::add(
    'POST',
    '/pengaturan/kepala-sekolah',
    'PengaturanController',
    'simpanKepalaSekolah',
    ['auth', 'role:admin'],
);
// ── ACTIVITY LOG — Admin & TU Only ───────────────────────────────────────────
Router::add('GET', '/activity-log', 'ActivityLogController', 'index', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/activity-log/stats',
    'ActivityLogController',
    'stats',
    ['auth', 'role:admin'],
);
Router::add('GET', '/activity-log/{id}', 'ActivityLogController', 'show', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/activity-log/user/{userId}',
    'ActivityLogController',
    'byUser',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/activity-log/modul/{modul}',
    'ActivityLogController',
    'byModul',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/activity-log/export',
    'ActivityLogController',
    'export',
    ['auth', 'role:admin'],
);
// ── E-LEARNING (Materi & Submission) — Guru & Siswa & Admin ─────────────────────────
Router::add('GET', '/e-learning', 'MateriController', 'index', ['auth', 'role:admin,guru,siswa']);
Router::add(
    'GET',
    '/e-learning/{id}',
    'MateriController',
    'showMateri',
    ['auth', 'role:admin,guru,siswa'],
);
Router::add('GET', '/e-learning/create', 'MateriController', 'create', ['auth', 'role:admin,guru']);
Router::add('POST', '/e-learning/create', 'MateriController', 'store', ['auth', 'role:admin,guru']);
Router::add(
    'GET',
    '/e-learning/{id}/edit',
    'MateriController',
    'edit',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/e-learning/{id}/update',
    'MateriController',
    'update',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/e-learning/{id}/delete',
    'MateriController',
    'delete',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/api/e-learning/{id}/check-duplicate',
    'MateriController',
    'checkDuplicate',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/api/e-learning/{id}/duplicate',
    'MateriController',
    'duplicate',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/e-learning/{id}/submissions',
    'SubmissionController',
    'indexByMateri',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/e-learning/{id}/submit',
    'SubmissionController',
    'submitWork',
    ['auth', 'role:admin,siswa'],
);
Router::add('GET', '/submission/{id}', 'SubmissionController', 'viewSubmission', ['auth']);
Router::add(
    'GET',
    '/submission/{id}/edit',
    'SubmissionController',
    'editSubmission',
    ['auth', 'role:admin,siswa'],
);
Router::add(
    'POST',
    '/submission/{id}/resubmit',
    'SubmissionController',
    'resubmitWork',
    ['auth', 'role:admin,siswa'],
);
Router::add(
    'GET',
    '/submission/{id}/grade',
    'SubmissionController',
    'gradeForm',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/submission/{id}/grade',
    'SubmissionController',
    'gradeSubmission',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/submission/{id}/revise-request',
    'SubmissionController',
    'requestRevision',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/submission/{id}/reset',
    'SubmissionController',
    'resetSubmission',
    ['auth', 'role:admin,guru'],
);
Router::add('GET', '/submission/{id}/download', 'SubmissionController', 'downloadFile', ['auth']);
Router::add(
    'GET',
    '/e-learning/grades',
    'SubmissionController',
    'viewStudentGrades',
    ['auth', 'role:admin,siswa'],
);
Router::add('GET', '/api/e-learning', 'MateriController', 'apiIndex', ['auth']);
Router::add(
    'GET',
    '/api/e-learning/{id}/submissions',
    'MateriController',
    'apiSubmissions',
    ['auth', 'role:admin,guru'],
);
// ── FORUM DISKUSI (Per Kelas) — Guru & Siswa & Admin ──────────────────────────
Router::add('GET', '/forum', 'ForumDiskusiController', 'index', ['auth']);
Router::add('GET', '/forum/new', 'ForumDiskusiController', 'create', ['auth', 'role:guru']);
Router::add('GET', '/forum/{id}/edit', 'ForumDiskusiController', 'editForm', ['auth', 'role:guru']);
Router::add('GET', '/forum/{id}', 'ForumDiskusiController', 'show', ['auth']);
Router::add('POST', '/forum', 'ForumDiskusiController', 'store', ['auth', 'role:guru']);
Router::add('POST', '/forum/{id}/edit', 'ForumDiskusiController', 'update', ['auth', 'role:guru']);
Router::add('POST', '/forum/{id}/delete', 'ForumDiskusiController', 'delete', ['auth']);
Router::add('POST', '/forum/{id}/komentar', 'ForumDiskusiController', 'addKomentar', ['auth']);
Router::add(
    'POST',
    '/forum/komentar/{id}/edit',
    'ForumDiskusiController',
    'updateKomentar',
    ['auth'],
);
Router::add(
    'POST',
    '/forum/komentar/{id}/delete',
    'ForumDiskusiController',
    'deleteKomentar',
    ['auth'],
);
Router::add('GET', '/forum/search', 'ForumDiskusiController', 'search', ['auth']);
Router::add(
    'GET',
    '/forum/attachment/{id}',
    'ForumDiskusiController',
    'downloadAttachment',
    ['auth'],
);
// ── API: Notifications (polling for unread notifications) ─────────────────────
Router::add('GET', '/api/notifications/unread', 'NotificationController', 'apiGetUnread', ['auth']);
Router::add('GET', '/api/notifications', 'NotificationController', 'apiGetAll', ['auth']);
Router::add(
    'POST',
    '/api/notifications/{id}/read',
    'NotificationController',
    'apiMarkAsRead',
    ['auth'],
);
Router::add(
    'POST',
    '/api/notifications/read-all',
    'NotificationController',
    'apiMarkAllAsRead',
    ['auth'],
);
// ── CHAT & MESSAGING (All authenticated users) ───────────────────────────────
Router::add(
    'GET',
    '/pesan',
    'ChatController',
    'showChatPage',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/api/users/search',
    'ChatController',
    'searchUsers',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/api/conversations',
    'ChatController',
    'getConversations',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'POST',
    '/api/conversations',
    'ChatController',
    'createConversation',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/api/conversations/{id}/messages',
    'ChatController',
    'getMessages',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/api/conversations/{id}/messages/older',
    'ChatController',
    'getOlderMessages',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/api/conversations/{id}/messages/available-dates',
    'ChatController',
    'getAvailableDates',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'POST',
    '/api/conversations/{id}/messages',
    'ChatController',
    'sendMessage',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'DELETE',
    '/api/messages/{id}',
    'ChatController',
    'deleteMessage',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'POST',
    '/api/messages/{id}/read',
    'ChatController',
    'markAsRead',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/api/messages/unread-count',
    'ChatController',
    'getUnreadCount',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/api/conversations/{id}/members',
    'ChatController',
    'getGroupMembers',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'POST',
    '/api/conversations/{id}/members/add',
    'ChatController',
    'addGroupMembers',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'DELETE',
    '/api/conversations/{id}/members/{memberId}',
    'ChatController',
    'removeGroupMember',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'GET',
    '/api/chat/special-groups',
    'ChatController',
    'getSpecialGroups',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
// -- GUDANG (Recycle Bin) � Admin Only ---------------------------------------
Router::add('GET', '/gudang', 'GudangController', 'index', ['auth', 'role:admin']);
Router::add('GET', '/gudang/{tabel}', 'GudangController', 'byTabel', ['auth', 'role:admin']);
Router::add('GET', '/gudang/{tabel}/{id}', 'GudangController', 'show', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/gudang/{tabel}/{id}/restore',
    'GudangController',
    'restore',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/gudang/{tabel}/{id}/purge',
    'GudangController',
    'purge',
    ['auth', 'role:admin'],
);
// ── NOTIFICATION PREFERENCES — All authenticated users ───────────────────────
Router::add(
    'GET',
    '/pengaturan-notifikasi',
    'NotificationPreferencesController',
    'index',
    ['auth', 'role:admin,guru,siswa,ortu'],
);
Router::add(
    'POST',
    '/api/pengaturan-notifikasi',
    'NotificationPreferencesController',
    'store',
    ['auth', 'role:admin,guru,siswa,ortu'],
);

// ── COMMUNICATION SETTINGS — Admin Only ──────────────────────────────────────
Router::add(
    'GET',
    '/admin/pengaturan-komunikasi',
    'CommunicationSettingsController',
    'index',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/pengaturan-komunikasi',
    'CommunicationSettingsController',
    'store',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/test-sms',
    'CommunicationSettingsController',
    'testSms',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/test-email',
    'CommunicationSettingsController',
    'testEmail',
    ['auth', 'role:admin'],
);

// ── GOOGLE CLASSROOM INTEGRATION — Admin Only ────────────────────────────────
Router::add(
    'GET',
    '/admin/google-classroom',
    'GoogleClassroomController',
    'settings',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/setup',
    'GoogleClassroomController',
    'setup',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/admin/google-classroom/callback',
    'GoogleClassroomController',
    'callback',
    ['auth'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/disable',
    'GoogleClassroomController',
    'disable',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/api/admin/google-classroom/auth-url',
    'GoogleClassroomController',
    'getAuthUrl',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/api/admin/google-classroom/courses',
    'GoogleClassroomController',
    'listCourses',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/map',
    'GoogleClassroomController',
    'map',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/create-course',
    'GoogleClassroomController',
    'createCourse',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/sync-roster/{id}',
    'GoogleClassroomController',
    'syncRoster',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/push-roster/{id}',
    'GoogleClassroomController',
    'pushRoster',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/sync-all-rosters',
    'GoogleClassroomController',
    'syncAllRosters',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/push-all-rosters',
    'GoogleClassroomController',
    'pushAllRosters',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/sync-grades/{id}',
    'GoogleClassroomController',
    'syncGrades',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/sync-all-grades',
    'GoogleClassroomController',
    'syncAllGrades',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/sync-materials/{id}',
    'GoogleClassroomController',
    'syncMaterials',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/sync-all-materials',
    'GoogleClassroomController',
    'syncAllMaterials',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/admin/google-classroom/mapping/{id}/delete',
    'GoogleClassroomController',
    'deleteMapping',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/api/admin/google-classroom/enrollment-codes',
    'GoogleClassroomController',
    'getEnrollmentCodes',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/api/admin/google-classroom/sync-logs',
    'GoogleClassroomController',
    'getSyncLogs',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/api/kelas/list',
    'GoogleClassroomController',
    'apiListKelas',
    ['auth', 'role:admin'],
);
// ── INVENTARIS — Admin Only ───────────────────────────────────────────────────
Router::add('GET', '/inventaris', 'InventarisController', 'index', ['auth', 'role:admin']);
Router::add('GET', '/inventaris/tambah', 'InventarisController', 'create', ['auth', 'role:admin']);
Router::add('POST', '/inventaris/tambah', 'InventarisController', 'store', ['auth', 'role:admin']);
Router::add('GET', '/inventaris/{id}', 'InventarisController', 'show', ['auth', 'role:admin']);
Router::add('GET', '/inventaris/{id}/edit', 'InventarisController', 'edit', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/inventaris/{id}/edit',
    'InventarisController',
    'update',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/inventaris/{id}/hapus',
    'InventarisController',
    'destroy',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/inventaris/{id}/duplikat',
    'InventarisController',
    'duplicate',
    ['auth', 'role:admin'],
);
// ── API: Inventaris ───────────────────────────────────────────────────────────
Router::add('GET', '/api/inventaris', 'InventarisController', 'apiIndex', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/api/inventaris/generate-kode',
    'InventarisController',
    'apiGenKode',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/inventaris/{id}/kondisi',
    'InventarisController',
    'updateKondisi',
    ['auth',
    'role:admin'],
); // ── PEMELIHARAAN & PERBAIKAN — Admin Only ────────────────────────────────────
Router::add('GET', '/pemeliharaan', 'PemeliharaanController', 'index', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/pemeliharaan/tambah',
    'PemeliharaanController',
    'create',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/pemeliharaan/tambah',
    'PemeliharaanController',
    'store',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/pemeliharaan/{id}/show',
    'PemeliharaanController',
    'show',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/pemeliharaan/{id}/edit',
    'PemeliharaanController',
    'edit',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/pemeliharaan/{id}/edit',
    'PemeliharaanController',
    'update',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/pemeliharaan/{id}/hapus',
    'PemeliharaanController',
    'destroy',
    ['auth', 'role:admin'],
);
// ── API: Pemeliharaan ─────────────────────────────────────────────────────────
Router::add(
    'GET',
    '/api/pemeliharaan',
    'PemeliharaanController',
    'apiIndex',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/api/pemeliharaan/{id}/status',
    'PemeliharaanController',
    'updateStatus',
    ['auth', 'role:admin'],
);

// ── PEMINJAMAN ASET — Admin & Guru (detail view), only Admin/Operator for Edit/Delete/Return
// ──────
Router::add('GET', '/peminjaman', 'PeminjamanController', 'index', ['auth', 'role:admin,guru']);
Router::add(
    'GET',
    '/peminjaman/tambah',
    'PeminjamanController',
    'create',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'POST',
    '/peminjaman/tambah',
    'PeminjamanController',
    'store',
    ['auth', 'role:admin,guru'],
);
Router::add(
    'GET',
    '/peminjaman/{id}/show',
    'PeminjamanController',
    'show',
    ['auth', 'role:admin,guru,siswa'],
);
Router::add(
    'GET',
    '/peminjaman/{id}/edit',
    'PeminjamanController',
    'edit',
    ['auth', 'role:admin,operator'],
);
Router::add(
    'POST',
    '/peminjaman/{id}/update',
    'PeminjamanController',
    'update',
    ['auth', 'role:admin,operator'],
);
Router::add(
    'POST',
    '/peminjaman/{id}/kembali',
    'PeminjamanController',
    'returnItem',
    ['auth', 'role:admin,operator'],
);
Router::add(
    'POST',
    '/peminjaman/{id}/hapus',
    'PeminjamanController',
    'destroy',
    ['auth', 'role:admin,operator'],
);
// ── API: Peminjaman ──────────────────────────────────────────────────────────
Router::add(
    'GET',
    '/api/peminjaman',
    'PeminjamanController',
    'apiIndex',
    ['auth', 'role:admin,guru'],
);
// ═══════════════════════════════════════════════════════════════════════════════
// ── PPDB (Penerimaan Siswa Baru) — Public & Calon Siswa ──────────────────────
// ═══════════════════════════════════════════════════════════════════════════════

// ── PPDB: Public Pendaftaran Calon Siswa ──────────────────────────────────────
Router::add('GET', '/ppdb', 'PpdbController', 'showPublicHome', []);
Router::add('GET', '/ppdb/daftar', 'PpdbController', 'showRegisterForm', []);
Router::add('POST', '/ppdb/register', 'PpdbController', 'register', []);
Router::add('GET', '/ppdb/login', 'PpdbController', 'showLoginForm', []);
Router::add('POST', '/ppdb/auth', 'PpdbController', 'login', []);
Router::add('GET', '/ppdb/verify/{token}', 'PpdbController', 'verify', []);
Router::add('GET', '/ppdb/offer/{token}', 'PpdbController', 'acceptSelectionOffer', []);
Router::add('GET', '/ppdb/logout', 'PpdbController', 'logout', []);
Router::add('GET', '/ppdb/api/csrf-token', 'PpdbController', 'getCsrfToken', []);

// ── PPDB: Dashboard & Berkas (Calon Siswa Login) ────────────────────────────────
Router::add('GET', '/ppdb/dashboard', 'PpdbController', 'dashboard', ['auth']);
Router::add('GET', '/ppdb/dokumen', 'PpdbController', 'dokumen', ['auth']);
Router::add('GET', '/ppdb/email-temp', 'PpdbController', 'tempEmailInbox', ['auth']);
Router::add('GET', '/ppdb/email-view', 'PpdbController', 'tempEmailView', ['auth']);
Router::add(
    'POST',
    '/ppdb/dashboard/personal-data',
    'PpdbController',
    'completePersonalData',
    ['auth'],
);
Router::add('POST', '/ppdb/berkas/upload', 'PpdbController', 'uploadBerkas', ['auth']);
Router::add('GET', '/ppdb/berkas/{id}', 'PpdbController', 'viewBerkas', ['auth']);

// ── PPDB: Pengumuman (Public) ──────────────────────────────────────────────────
Router::add('GET', '/ppdb/pengumuman', 'PpdbController', 'showPengumuman', []);

// ── PPDB ADMIN: Dashboard Analytics (Admin + Guru + Panitia PPDB) ───────────────
Router::add(
    'GET',
    '/admin/ppdb',
    'PpdbController',
    'dashboardAnalytics',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'GET',
    '/admin/ppdb/dashboard',
    'PpdbController',
    'dashboardAnalytics',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);

// ── PPDB ADMIN: Panitia PPDB (Admin only) ───────────────────────────────────────
Router::add('GET', '/admin/ppdb/panitia', 'PanitiaController', 'index', ['auth', 'role:admin']);
Router::add('POST', '/admin/ppdb/panitia', 'PanitiaController', 'store', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/admin/ppdb/panitia/{id}/hapus',
    'PanitiaController',
    'destroy',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/admin/ppdb/berkas/{id}/verify',
    'PpdbController',
    'verifyBerkas',
    ['auth', 'role:admin,panitia_ppdb'],
);
Router::add(
    'POST',
    '/admin/ppdb/berkas/{id}/reject',
    'PpdbController',
    'rejectBerkas',
    ['auth', 'role:admin,panitia_ppdb'],
);

// ── PPDB ADMIN: Backup Data PPDB (Admin only) ─────────────────────────────────────────
Router::add('GET', '/admin/ppdb/backup', 'PpdbBackupController', 'index', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/admin/ppdb/backup/database',
    'PpdbBackupController',
    'exportDatabase',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/admin/ppdb/backup/dokumen',
    'PpdbBackupController',
    'exportDokumen',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/admin/ppdb/backup/download/{file}',
    'PpdbBackupController',
    'download',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/admin/ppdb/backup/{file}/hapus',
    'PpdbBackupController',
    'delete',
    ['auth', 'role:admin'],
);

// ─── SISTEM: Backup Data Aplikasi (Master, Absensi/QR, E-Learning, SPP, User) ───
Router::add('GET', '/backup', 'BackupController', 'index', ['auth', 'role:admin']);
Router::add(
    'POST',
    '/backup/database',
    'BackupController',
    'exportDatabase',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/backup/files',
    'BackupController',
    'exportFiles',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/backup/download/{file}',
    'BackupController',
    'download',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/backup/{file}/hapus',
    'BackupController',
    'delete',
    ['auth', 'role:admin'],
);

// ─── SISTEM: Informasi Konfigurasi Server & Struktur Web (Admin only) ──────────
Router::add('GET', '/sistem/info', 'SistemInfoController', 'index', ['auth', 'role:admin']);

// ── PPDB ADMIN: Daftar Calon Siswa (Admin + Panitia PPDB) ────────────────────────
Router::add(
    'GET',
    '/admin/ppdb/calon-siswa',
    'PpdbController',
    'adminListCalon',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'GET',
    '/admin/ppdb/calon-siswa/{id}',
    'PpdbController',
    'detailCalon',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'GET',
    '/admin/ppdb/calon-siswa/{id}/edit',
    'PpdbController',
    'editCalon',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'PUT',
    '/admin/ppdb/calon-siswa/{id}',
    'PpdbController',
    'updateCalon',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'POST',
    '/admin/ppdb/calon-siswa/{id}/login-as',
    'PpdbController',
    'loginAsCalon',
    ['auth', 'role:admin'],
);
Router::add('POST', '/admin/ppdb/exit-impersonate', 'PpdbController', 'exitImpersonate', []);

// ── PPDB ADMIN: Input Nilai Komponen (Admin + Panitia PPDB + Guru Panitia) ──
Router::add(
    'GET',
    '/admin/ppdb/nilai',
    'PpdbController',
    'adminNilaiCalon',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'GET',
    '/admin/ppdb/nilai/export',
    'PpdbController',
    'exportNilaiCalonCsv',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'GET',
    '/api/ppdb/nilai-calon/{id}/history',
    'PpdbController',
    'getNilaiCalonHistory',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'PUT',
    '/api/ppdb/nilai-calon/{id}',
    'PpdbController',
    'updateNilaiCalon',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'POST',
    '/api/ppdb/nilai-calon/generate',
    'PpdbController',
    'generateNilaiCalon',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'GET',
    '/admin/ppdb/prestasi',
    'PpdbController',
    'adminPrestasiPanel',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);
Router::add(
    'POST',
    '/admin/ppdb/prestasi/nilai',
    'PpdbController',
    'saveNilaiPrestasiKhusus',
    ['auth', 'role:admin,panitia_ppdb,guru'],
);

// ── PPDB ADMIN: Manajemen Periode Seleksi (Admin + Panitia PPDB) ───────────────
Router::add(
    'GET',
    '/admin/ppdb/seleksi',
    'SeleksiController',
    'index',
    ['auth', 'role:admin,panitia_ppdb'],
);
Router::add(
    'GET',
    '/admin/ppdb/seleksi/create',
    'SeleksiController',
    'create',
    ['auth', 'role:admin'],
);
Router::add('POST', '/admin/ppdb/seleksi', 'SeleksiController', 'store', ['auth', 'role:admin']);
Router::add(
    'GET',
    '/admin/ppdb/seleksi/{id}',
    'SeleksiController',
    'show',
    ['auth', 'role:admin,panitia_ppdb'],
);
Router::add(
    'GET',
    '/admin/ppdb/seleksi/{id}/edit',
    'SeleksiController',
    'edit',
    ['auth', 'role:admin'],
);
Router::add(
    'PUT',
    '/admin/ppdb/seleksi/{id}',
    'SeleksiController',
    'update',
    ['auth', 'role:admin'],
);
Router::add(
    'GET',
    '/admin/ppdb/seleksi/{id}/calon',
    'SeleksiController',
    'showCalon',
    ['auth', 'role:admin,panitia_ppdb'],
);
Router::add(
    'GET',
    '/admin/ppdb/seleksi/{id}/proses',
    'SeleksiController',
    'showProcessForm',
    ['auth', 'role:admin,panitia_ppdb'],
);
Router::add(
    'POST',
    '/admin/ppdb/seleksi/{id}/proses',
    'SeleksiController',
    'processSeleksi',
    ['auth', 'role:admin,panitia_ppdb'],
);
Router::add(
    'GET',
    '/admin/ppdb/seleksi/{id}/hasil',
    'SeleksiController',
    'showHasil',
    ['auth', 'role:admin,panitia_ppdb'],
);
Router::add(
    'POST',
    '/admin/ppdb/seleksi/{id}/set-top-diterima',
    'SeleksiController',
    'setTopDiterima',
    ['auth', 'role:admin,panitia_ppdb'],
);
Router::add(
    'POST',
    '/admin/ppdb/seleksi/{id}/offer-cadangan',
    'SeleksiController',
    'offerCadangan',
    ['auth', 'role:admin,panitia_ppdb'],
);
Router::add(
    'POST',
    '/admin/ppdb/seleksi/{id}/announce',
    'SeleksiController',
    'announce',
    ['auth', 'role:admin'],
);
Router::add(
    'POST',
    '/admin/ppdb/seleksi/{id}/preferensi',
    'SeleksiController',
    'savePreference',
    ['auth', 'role:admin'],
);

// ── PPDB: Pembayaran (Calon Siswa Login) ───────────────────────────────────────
Router::add('GET', '/ppdb/pembayaran', 'PpdbController', 'showPembayaran', ['auth']);
Router::add('POST', '/ppdb/pembayaran/process', 'PpdbController', 'processPembayaran', ['auth']);

// ── PPDB: Registrasi Ulang (Calon Siswa Login) ─────────────────────────────────
Router::add('GET', '/ppdb/registrasi-ulang', 'PpdbController', 'showRegistrasiUlang', ['auth']);
Router::add(
    'POST',
    '/ppdb/registrasi-ulang/finalize',
    'PpdbController',
    'finalizeRegistrasi',
    ['auth'],
);

// ── PPDB API: Calon & Hasil Seleksi ────────────────────────────────────────────
Router::add('GET', '/api/ppdb/calon/{id}', 'ApiPpdbController', 'getCalonDetail', ['auth']);
Router::add('GET', '/api/ppdb/hasil/{id}', 'ApiPpdbController', 'getHasilDetail', ['auth']);
Router::add(
    'PUT',
    '/api/ppdb/hasil/{id}',
    'ApiPpdbController',
    'updateHasil',
    ['auth', 'role:admin'],
);

// ── PPDB API: Generate NISN & NIS ──────────────────────────────────────────────
Router::add('POST', '/api/ppdb/generate-nisn', 'ApiPpdbController', 'generateNisn', ['auth']);
Router::add('POST', '/api/ppdb/generate-nis', 'ApiPpdbController', 'generateNis', ['auth']);

// ── PPDB: Payment Gateway Callback ─────────────────────────────────────────────
Router::add('POST', '/callback/pembayaran', 'ApiPpdbController', 'paymentCallback', []);

// ═══════════════════════════════════════════════════════════════════════════════
// ── EMAIL AGENT SYSTEM (Internal Email, File-based, Pengganti Gmail) ──────────
// ═══════════════════════════════════════════════════════════════════════════════

// ── EMAIL: Inbox & Sent Pages ──────────────────────────────────────────────────
Router::add('GET', '/email/inbox', 'EmailController', 'inbox', ['auth']);
Router::add('GET', '/email/sent', 'EmailController', 'sent', ['auth']);
Router::add('GET', '/email/view/{id}', 'EmailController', 'viewEmail', ['auth']);

// ── EMAIL API: Send, Delete, Archive, Star ─────────────────────────────────────
Router::add('POST', '/api/email/send', 'EmailController', 'apiSend', ['auth']);
Router::add('POST', '/api/email/{id}/read', 'EmailController', 'apiMarkRead', ['auth']);
Router::add('POST', '/api/email/{id}/unread', 'EmailController', 'apiMarkUnread', ['auth']);
Router::add('POST', '/api/email/{id}/star', 'EmailController', 'apiToggleStar', ['auth']);
Router::add('POST', '/api/email/{id}/archive', 'EmailController', 'apiArchive', ['auth']);
Router::add('POST', '/api/email/{id}/delete', 'EmailController', 'apiDelete', ['auth']);
Router::add('GET', '/api/email/unread-count', 'EmailController', 'apiUnreadCount', ['auth']);

// ── EMAIL VERIFICATION ──────────────────────────────────────────────────────────
Router::add('POST', '/api/email/verify-email', 'EmailController', 'apiVerifyEmail', ['auth']);
