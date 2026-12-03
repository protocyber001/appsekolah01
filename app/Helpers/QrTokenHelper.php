<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QrTokenHelper — Generate & Validate Token QR Absensi Siswa
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Token QR bersifat PERMANEN per siswa (bukan per-hari).
 * Format token dikontrol oleh pengaturan admin di tabel `pengaturan`:
 *
 *   qr_token_prefix  : 2–5 huruf kapital, contoh "SKL"
 *   qr_token_length  : total panjang token (16–128), contoh 32
 *
 * Format hasil:
 *   {PREFIX}{SISWA_ID_PADDED_6}{RANDOM_HEX}
 *   Contoh (prefix=SKL, length=32):
 *     SKL000042A8F3C2D1E9B7F4A2E5D
 *     ^^^ ^^^^^^ ^^^^^^^^^^^^^^^^^^^
 *     PRX  ID    random hex
 *
 * Keamanan:
 *   - Token dihasilkan via random_bytes() (cryptographically secure)
 *   - Validasi di server dengan lookup ke tabel siswa.qr_token
 *   - Token tidak mengandung tanggal — expiry dikontrol server
 * ═══════════════════════════════════════════════════════════════════════════
 */
class QrTokenHelper
{
    /**
     * Panjang minimum dan maksimum yang diizinkan admin
     */
    private const MIN_LENGTH = 16;
    private const MAX_LENGTH = 128;

    /**
     * Panjang bagian siswa_id (selalu 6 digit, di-pad kiri dengan 0)
     */
    private const ID_PAD_LENGTH = 6;
    /**
     * Generate token QR baru untuk satu siswa.
     *
     * @param int    $siswaId  ID dari tabel siswa
     * @param string $prefix   Prefix dari setting (default 'SKL')
     * @param int    $length   Total panjang token dari setting (default 32)
     *
     * @return string Token siap disimpan ke siswa.qr_token
     */
    public static function generate(int $siswaId, string $prefix = 'SKL', int $length = 32): string
    {
        // Sanitasi & clamp nilai setting
        $prefix = strtoupper(preg_replace('/[^A-Z]/', '', $prefix));
        $prefix = substr($prefix ?: 'SKL', 0, 5);
        $length = max(self::MIN_LENGTH, min(self::MAX_LENGTH, $length));
        // Bagian ID — selalu 6 karakter
        $idPart = str_pad((string) $siswaId, self::ID_PAD_LENGTH, '0', STR_PAD_LEFT);
        // Hitung panjang bagian random
        $fixedLength = strlen($prefix) + self::ID_PAD_LENGTH;
        $randomLength = max(4, $length - $fixedLength);
        // minimal 4 karakter random

        // Generate random hex (2 hex char = 1 byte)
        $randomBytes = (int) ceil($randomLength / 2);
        $randomPart = strtoupper(substr(bin2hex(random_bytes($randomBytes)), 0, $randomLength));
        return $prefix . $idPart . $randomPart;
    }

    /**
     * Baca pengaturan QR dari PengaturanModel (cached) dan generate token.
     *
     * @param int $siswaId
     *
     * @return string
     */
    public static function generateFromSettings(int $siswaId): string
    {
        $settings = self::getQrSettings();
        return self::generate($siswaId, $settings['qr_token_prefix'], $settings['qr_token_length']);
    }

    /**
     * Validasi format token (bukan validasi ke database).
     * Gunakan SiswaModel::findByQrToken() untuk validasi ke DB.
     *
     * @param string $token
     *
     * @return bool
     */
    public static function isValidFormat(string $token): bool
    {
        if (empty($token)) {
            return false;
        }

        $len = strlen($token);
        if ($len < self::MIN_LENGTH || $len > self::MAX_LENGTH) {
            return false;
        }

        // Token hanya boleh berisi huruf kapital dan angka
        return (bool) preg_match('/^[A-Z0-9]+$/', $token);
    }

    /**
     * Ekstrak siswa_id dari token (berdasarkan panjang prefix dan ID_PAD_LENGTH).
     * Hanya digunakan sebagai hint — validasi tetap harus via DB lookup.
     *
     * @param string $token
     * @param string $prefix Prefix yang dikonfigurasi
     *
     * @return int|null siswa_id atau null jika tidak bisa diekstrak
     */
    public static function extractSiswaId(string $token, string $prefix = 'SKL'): ?int
    {
        $prefix = strtoupper(preg_replace('/[^A-Z]/', '', $prefix));
        if (!str_starts_with($token, $prefix)) {
            return null;
        }

        $idPart = substr($token, strlen($prefix), self::ID_PAD_LENGTH);
        if (!ctype_digit($idPart)) {
            return null;
        }

        return (int) $idPart ?: null;
    }

    /**
     * Generate device token untuk scan_devices (SHA-256 hex, 64 karakter).
     * Berbeda dari QR token siswa — ini untuk otorisasi HP petugas.
     *
     * @return string 64-karakter hex string
     */
    public static function generateDeviceToken(): string
    {
        return hash('sha256', random_bytes(32) . microtime(true) . uniqid('dev_', true));
    }

    /**
     * Generate pairing token sementara untuk proses pendaftaran HP baru.
     * Berlaku 10 menit, 64-karakter hex.
     *
     * @return string 64-karakter hex string
     */
    public static function generatePairingToken(): string
    {
        return hash('sha256', random_bytes(32) . microtime(true) . uniqid('pair_', true));
    }

    /**
     * Ambil pengaturan QR dari PengaturanModel (dengan cache).
     *
     * @return array ['qr_token_prefix' => 'SKL', 'qr_token_length' => 32, ...]
     */
    public static function getQrSettings(): array
    {
        // PengaturanModel::getCached() sudah ada dan di-cache per request
        $all = PengaturanModel::getCached();
        $prefix = strtoupper(trim($all['qr_token_prefix'] ?? 'SKL'));
        $prefix = substr(preg_replace('/[^A-Z]/', '', $prefix) ?: 'SKL', 0, 5);
        $length = (int) ($all['qr_token_length'] ?? 32);
        $length = max(self::MIN_LENGTH, min(self::MAX_LENGTH, $length));
        $expiry = (int) ($all['qr_card_expiry'] ?? 0);
        // 0 = tidak pernah expired

        $mode = $all['qr_scan_mode'] ?? 'petugas';
        // petugas | mandiri | keduanya

        return [
            'qr_token_prefix' => $prefix,
            'qr_token_length' => $length,
            'qr_card_expiry' => $expiry,
            'qr_scan_mode' => $mode,
        ];
    }

    /**
     * Cek apakah QR token masih berlaku berdasarkan setting qr_card_expiry.
     *
     * @param string|null $generatedAt Nilai dari siswa.qr_token_generated_at (format datetime)
     * @param int         $expiryDays  Dari setting qr_card_expiry (0 = tidak expired)
     *
     * @return bool true = masih berlaku
     */
    public static function isTokenValid(?string $generatedAt, int $expiryDays = 0): bool
    {
        if ($expiryDays === 0) {
            return true;
        } // tidak pernah expired
        if (empty($generatedAt)) {
            return false;
        }

        $generatedTs = strtotime($generatedAt);
        if ($generatedTs === false) {
            return false;
        }

        $expiryTs = $generatedTs + ($expiryDays * 86400);
        return time() <= $expiryTs;
    }
}
