<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Activity Logger — Static Helper Class untuk Audit Trail
 * ═══════════════════════════════════════════════════════════════════════════
 * Class ini mencatat semua aktivitas penting user ke tabel activity_log.
 *
 * FITUR:
 * - Static methods: login(), logout(), created(), updated(), deleted(), restored(), exported()
 * - Automatic data sanitization (hapus password, csrf_token)
 * - Smart diff untuk update (hanya simpan field yang berubah)
 * - Error handling: fail silently jika logging gagal (try-catch)
 * - Kompatibel dengan soft delete + audit trail
 *
 * CARA PAKAI:
 *   ActivityLogger::created('siswa', $siswaId, $siswaData);
 *   ActivityLogger::updated('siswa', $siswaId, $old, $new);
 *   ActivityLogger::deleted('siswa', $siswaId, $nama);
 *   ActivityLogger::login($userId);
 *   ActivityLogger::logout();
 *   ActivityLogger::exported('siswa', 'xlsx');
 *
 * ═══════════════════════════════════════════════════════════════════════════
 */
class ActivityLogger
{
    /**
     * Daftar field yang DILARANG disimpan di activity_log (sensitif)
     */
    private static array $sensitiveFields = [
        'password',
        'csrf_token',
        'pin',
        'api_key',
        'secret',
        'token',
    ];
    /**
     * ═══════════════════════════════════════════════════════════════════════════
     * PUBLIC STATIC METHODS
     * ═══════════════════════════════════════════════════════════════════════════
     */

    /**
     * Log aksi generic ke activity_log
     *
     * @param string $aksi       Aksi audit. Enum kanonik: login, logout, create, update,
     * soft_delete, restore, export, purge. Aksi lain TETAP dicatat setelah dinormalisasi
     * ke snake_case (tidak ada audit trail yang dibuang diam-diam).
     * @param string $modul      Nama modul: siswa, guru, nilai, absensi, spp, dsb
     * @param int|null $recordId ID dari record yang diakses (null untuk login/logout)
     * @param array|null $dataLama Data sebelum perubahan (untuk update/delete)
     * @param array|null $dataBaru Data setelah perubahan (untuk create/update)
     * @param string $keterangan  Catatan tambahan (optional)
     *
     * @return void (fail silently jika error)
     */
    public static function log(
        string $aksi,
        string $modul,
        ?int $recordId = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        string $keterangan = '',
    ): void {
        try {
            // Normalisasi & validasi aksi
            $aksi = strtolower(trim($aksi));
            if ($aksi === '') {
                return;
                // Fail silently untuk aksi kosong
            }

            // Enum kanonik (dipakai untuk filter laporan). Aksi di luar daftar ini
            // tetap dicatat setelah dinormalisasi ke snake_case.
            $validAksi = [
                'login',
                'logout',
                'create',
                'update',
                'soft_delete',
                'restore',
                'export',
                'purge',
            ];
            if (!in_array($aksi, $validAksi, true)) {
                $aksi = trim((string) preg_replace('/[^a-z0-9]+/', '_', $aksi), '_');
                if ($aksi === '') {
                    return;
                    // Fail silently jika hasil normalisasi kosong
                }
            }

            // Ambil koneksi PDO
            $pdo = self::getConnection();
            if (!$pdo) {
                return;
                // Database tidak siap
            }

            // Ambil user_id dari session atau gunakan 0 (system)
            $userId = $_SESSION['user']['id'] ?? 0;
            // Ambil IP address
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            // Ambil user agent dan truncate ke 255 karakter
            $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
            // Sanitasi data: hapus field sensitif
            if ($dataLama) {
                $dataLama = self::sanitizeData($dataLama);
            }
            if ($dataBaru) {
                $dataBaru = self::sanitizeData($dataBaru);
            }

            // Prepare query
            $query = '
                INSERT INTO activity_log
                    (user_id, aksi, modul, record_id, data_lama, data_baru,
                        keterangan, ip_address, user_agent, created_at)
                VALUES
                    (:user_id, :aksi, :modul, :record_id, :data_lama,
                        :data_baru, :keterangan, :ip_address, :user_agent, NOW())
            ';
            $stmt = $pdo->prepare($query);
            // Bind parameters
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':aksi', $aksi, PDO::PARAM_STR);
            $stmt->bindValue(':modul', $modul, PDO::PARAM_STR);
            $stmt->bindValue(
                ':record_id',
                $recordId,
                is_int($recordId) ? PDO::PARAM_INT : PDO::PARAM_NULL,
            );
            $stmt->bindValue(
                ':data_lama',
                $dataLama ? json_encode(
                    $dataLama,
                    JSON_UNESCAPED_UNICODE
                ) : null,
                PDO::PARAM_STR,
            );
            $stmt->bindValue(
                ':data_baru',
                $dataBaru ? json_encode(
                    $dataBaru,
                    JSON_UNESCAPED_UNICODE
                ) : null,
                PDO::PARAM_STR,
            );
            $stmt->bindValue(':keterangan', $keterangan, PDO::PARAM_STR);
            $stmt->bindValue(':ip_address', $ipAddress, PDO::PARAM_STR);
            $stmt->bindValue(':user_agent', $userAgent, PDO::PARAM_STR);
            // Execute
            $stmt->execute();
        } catch (Exception $e) {
            // Fail silently — logging gagal tidak boleh crash aplikasi
            error_log('ActivityLogger::log() Error: ' . $e->getMessage());
            return;
        }
    }

    /**
     * Log login user
     *
     * @param int $userId ID user yang login
     *
     * @return void
     */
    /**
     * Log user login dengan tipe login (manual atau QR)
     *
     * @param int $userId User ID yang login
     * @param string $loginType 'manual' (email/password) atau 'qr' (QR code)
     * @param string $userEmail Email/username user (untuk tracking siapa yang login)
     *
     * @return void
     */
    public static function login(
        int $userId,
        string $loginType = 'manual',
        string $userEmail = '',
    ): void {
        $keterangan = match ($loginType) {
            'qr' => 'Login via QR Code — ' . $userEmail,
            'manual' => 'Login Manual (Email & Password) — ' . $userEmail,
            default => 'Login — ' . $userEmail
        };
        self::log('login', 'auth', null, null, null, trim($keterangan));
    }

    /**
     * Log logout user
     *
     * @return void
     */
    public static function logout(): void
    {
        self::log('logout', 'auth', null, null, null, 'Logout');
    }

    /**
     * Log data yang baru dibuat
     *
     * @param string $modul Nama modul (siswa, guru, kelas, dsb)
     * @param int $id ID record yang dibuat
     * @param array $data Data yang disimpan (akan dihapus field sensitif)
     *
     * @return void
     */
    public static function created(string $modul, int $id, array $data = []): void
    {
        // Hapus field sensitif dari $data sebelum disimpan
        $data = self::sanitizeData($data);
        self::log('create', $modul, $id, null, $data);
    }

    /**
     * Log data yang diupdate
     *
     * @param string $modul Nama modul
     * @param int $id ID record yang diupdate
     * @param array $dataLama Data sebelum update (original)
     * @param array $dataBaru Data setelah update (new)
     *
     * @return void
     */
    public static function updated(string $modul, int $id, array $dataLama, array $dataBaru): void
    {
        // Hanya simpan field yang berubah
        $diff = [];
        foreach ($dataBaru as $key => $value) {
            if (($dataLama[$key] ?? null) !== $value) {
                $diff[$key] = $value;
            }
        }

        // Hapus field sensitif dari diff
        $diff = self::sanitizeData($diff);
        // Jika tidak ada field yang berubah, jangan log
        if (empty($diff)) {
            return;
        }

        self::log('update', $modul, $id, $dataLama, $diff);
    }

    /**
     * Log soft delete (pindah ke gudang)
     *
     * @param string $modul Nama modul
     * @param int $id ID record yang dihapus
     * @param string $nama Nama/identifier record (untuk keterangan)
     *
     * @return void
     */
    public static function deleted(string $modul, int $id, string $nama = ''): void
    {
        $keterangan = $nama ? "Gudang: {$nama}" : 'Gudang';
        self::log('soft_delete', $modul, $id, null, null, $keterangan);
    }

    /**
     * Log restore dari gudang
     *
     * @param string $modul Nama modul
     * @param int $id ID record yang di-restore
     * @param string $nama Nama/identifier record (untuk keterangan)
     *
     * @return void
     */
    public static function restored(string $modul, int $id, string $nama = ''): void
    {
        $keterangan = $nama ? "Restore: {$nama}" : 'Restore';
        self::log('restore', $modul, $id, null, null, $keterangan);
    }

    /**
     * Log export data
     *
     * @param string $modul Nama modul yang diexport
     * @param string $format Format export (xlsx, csv, pdf, dsb)
     *
     * @return void
     */
    public static function exported(string $modul, string $format = 'xlsx'): void
    {
        self::log('export', $modul, null, null, null, "Format: {$format}");
    }

    /**
     * Log purge data (hapus permanen)
     *
     * @param string $modul Nama modul
     * @param int $count Jumlah record yang dihapus
     *
     * @return void
     */
    public static function purged(string $modul, int $count = 0): void
    {
        $keterangan = $count > 0 ? "Purge {$count} record" : 'Purge';
        self::log('purge', $modul, null, null, null, $keterangan);
    }

    /**
     * ═══════════════════════════════════════════════════════════════════════════
     * PRIVATE HELPER METHODS
     * ═══════════════════════════════════════════════════════════════════════════
     */

    /**
     * Hapus field sensitif dari data array
     *
     * @param array $data Data yang akan disanitasi
     *
     * @return array Data yang sudah dihapus field sensitif
     */
    private static function sanitizeData(array $data): array
    {
        foreach (self::$sensitiveFields as $field) {
            unset($data[$field]);
        }
        return $data;
    }

    /**
     * Get PDO connection
     *
     * @return PDO|null
     */
    private static function getConnection(): ?PDO
    {
        try {
            // Gunakan function getDbConnection dari Config/database.php
            return getDbConnection();
        } catch (Exception $e) {
            error_log('ActivityLogger: Cannot get DB connection - ' . $e->getMessage());
            return null;
        }
    }
}
