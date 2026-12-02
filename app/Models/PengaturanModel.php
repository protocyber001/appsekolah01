<?php

class PengaturanModel extends Model
{
    protected string $table = 'pengaturan';
    protected bool $softDelete = false;

    /**
 * Static cache — satu kali query per PHP process/request
*/
    private static ?array $cache = null;

    public function __construct()
    {
        parent::__construct();
        $this->ensureTableExists();
    }

    private function ensureTableExists(): void
    {
        $stmt = $this->pdo->query("SHOW TABLES LIKE 'pengaturan'");
        if ($stmt->rowCount() === 0) {
            $this->pdo->exec("
                CREATE TABLE pengaturan (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    nama_pengaturan VARCHAR(255) NOT NULL UNIQUE,
                    nilai_pengaturan TEXT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB
            ");
            $this->pdo->exec("
                INSERT INTO pengaturan (nama_pengaturan, nilai_pengaturan) VALUES
                ('nama_sekolah',                    'Nama Sekolah Default'),
                ('alamat_sekolah',                  'Alamat Sekolah Default'),
                ('telepon_sekolah',                 ''),
                ('email_sekolah',                   ''),
                ('website_sekolah',                 ''),
                ('logo_sekolah',                    ''),
                ('banner_web',                      ''),
                ('peta_lokasi',                     ''),
                ('auto_purge_days',                 '0'),
                ('qr_token_length',                 '32'),
                ('qr_token_prefix',                 'SKL'),
                ('qr_card_expiry',                  '0'),
                ('qr_scan_mode',                    'petugas'),
                ('session_timeout_smartphone',      '21600'),
                ('session_timeout_desktop',         '3600')
            ");
        } else {
            // Pastikan kolom baru ada jika tabel sudah lama dibuat
            $existing = $this->pdo->query("SELECT nama_pengaturan FROM {$this->table}")
                                  ->fetchAll(PDO::FETCH_COLUMN);
            $defaults = [
                'website_sekolah'    => '',
                'auto_purge_days'    => '0',
                'latitude_sekolah'   => '',
                'longitude_sekolah'  => '',
                // ── Pengaturan Absensi QR ─────────────────────────────────
                'qr_token_length'  => '32',    // panjang random token (16–128)
                'qr_token_prefix'  => 'SKL',   // prefix 2–5 huruf kapital
                'qr_card_expiry'   => '0',     // hari, 0 = tidak pernah expired
                'qr_scan_mode'     => 'petugas', // petugas | mandiri | keduanya
            ];
            $sessionDefaults = [
                'session_timeout_smartphone' => '21600',  // 6 jam
                'session_timeout_desktop'    => '3600',   // 1 jam
            ];
            $defaults = array_merge($defaults, $sessionDefaults);

            foreach ($defaults as $nama => $nilai) {
                if (!in_array($nama, $existing)) {
                    $stmt = $this->pdo->prepare(
                        'INSERT IGNORE INTO ' . $this->table . '(nama_pengaturan, '
                            . 'nilai_pengaturan) VALUES (:n, :v)'
                    );
                    $stmt->execute([':n' => $nama, ':v' => $nilai]);
                }
            }
        }
    }

    /**
     * Ambil semua pengaturan sebagai associative array.
     * Gunakan getCached() dari luar class agar tidak query berulang.
     */
    public function getAllPengaturan(): array
    {
        $stmt = $this->pdo->query("SELECT nama_pengaturan, nilai_pengaturan FROM {$this->table}");
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /**
     * Static helper: ambil settings dengan cache in-request.
     * Dipanggil dari Controller::view() untuk inject $siteSettings.
     */
    public static function getCached(): array
    {
        if (self::$cache === null) {
            $instance = new self();
            self::$cache = $instance->getAllPengaturan();
        }
        return self::$cache;
    }

    /**
 * Paksa refresh cache setelah update
*/
    public static function clearCache(): void
    {
        self::$cache = null;
    }

    public function updatePengaturan(array $data): bool
    {
        $this->pdo->beginTransaction();
        try {
            foreach ($data as $nama => $nilai) {
                $stmt = $this->pdo->prepare(
                    'UPDATE ' . $this->table . 'SET nilai_pengaturan = :nilai WHERE '
                        . 'nama_pengaturan = :nama'
                );
                $stmt->execute([':nilai' => $nilai, ':nama' => $nama]);
            }
            $this->pdo->commit();
            self::clearCache();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log('PengaturanModel::updatePengaturan error: ' . $e->getMessage());
            return false;
        }
    }

    public function updateLogo(string $path): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE ' . $this->table . 'SET nilai_pengaturan = :path WHERE nama_pengaturan = '
                . '\'logo_sekolah\''
        );
        $ok = $stmt->execute([':path' => $path]);
        self::clearCache();
        return $ok;
    }

    public function updateBanner(string $path): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE ' . $this->table . 'SET nilai_pengaturan = :path WHERE nama_pengaturan = '
                . '\'banner_web\''
        );
        $ok = $stmt->execute([':path' => $path]);
        self::clearCache();
        return $ok;
    }

    /**
     * Get session timeout settings
     *
     * @return array ['smartphone' => 21600, 'desktop' => 3600]
     */
    public function getSessionTimeouts(): array
    {
        $settings = self::getCached();

        return [
            'smartphone' => (int)($settings['session_timeout_smartphone'] ?? 21600),
            'desktop'    => (int)($settings['session_timeout_desktop'] ?? 3600),
        ];
    }

    /**
     * Ambil nilai pengaturan berdasarkan nama key.
     */
    public function getValue(string $nama, ?string $default = null): ?string
    {
        $stmt = $this->pdo->prepare(
            "SELECT nilai_pengaturan FROM {$this->table} WHERE nama_pengaturan = :nama LIMIT 1"
        );
        $stmt->execute([':nama' => $nama]);
        $value = $stmt->fetchColumn();

        if ($value === false || $value === null) {
            return $default;
        }

        return (string)$value;
    }

    /**
     * Simpan/upsert satu nilai pengaturan.
     */
    public function setValue(string $nama, string $nilai): bool
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO {$this->table} (nama_pengaturan, nilai_pengaturan)
             VALUES (:nama, :nilai)
             ON DUPLICATE KEY UPDATE nilai_pengaturan = VALUES(nilai_pengaturan),
             updated_at = CURRENT_TIMESTAMP"
        );

        $ok = $stmt->execute([
            ':nama' => $nama,
            ':nilai' => $nilai,
        ]);

        if ($ok) {
            self::clearCache();
        }

        return $ok;
    }

    /**
     * Ambil mapping hasil seleksi sumber -> daftar target seleksi dari token penawaran cadangan.
     *
     * @param int $sourceSeleksiId
     * @param array<int> $sourceHasilIds
     *
     * @return array<int, array<int>> [source_hasil_id => [target_seleksi_id, ...]]
     */
    public function getOfferTargetIdsBySourceHasilIds(
        int $sourceSeleksiId,
        array $sourceHasilIds,
    ): array {
        $sourceHasilIds = array_values(array_unique(array_map('intval', $sourceHasilIds)));
                $sourceHasilIds = array_values(
                    array_filter(
                        $sourceHasilIds,
                        static fn(int $id): bool => $id > 0
                    ),
                );
        if ($sourceSeleksiId <= 0 || empty($sourceHasilIds)) {
            return [];
        }

        $stmt = $this->pdo->prepare(
            "SELECT nilai_pengaturan
             FROM {$this->table}
             WHERE nama_pengaturan LIKE :prefix"
        );
        $stmt->execute([':prefix' => 'ppdb_offer_token_%']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $allowedIds = array_fill_keys($sourceHasilIds, true);
        $mapping = [];

        foreach ($rows as $row) {
            $raw = (string)($row['nilai_pengaturan'] ?? '');
            if ($raw === '') {
                continue;
            }

            $payload = json_decode($raw, true);
            if (!is_array($payload)) {
                continue;
            }

            $payloadSourceSeleksiId = (int)($payload['source_seleksi_id'] ?? 0);
            $payloadSourceHasilId = (int)($payload['source_hasil_id'] ?? 0);
            $payloadTargetSeleksiId = (int)($payload['target_seleksi_id'] ?? 0);

            if ($payloadSourceSeleksiId !== $sourceSeleksiId) {
                continue;
            }
            if (!isset($allowedIds[$payloadSourceHasilId])) {
                continue;
            }
            if ($payloadTargetSeleksiId <= 0) {
                continue;
            }

            if (!isset($mapping[$payloadSourceHasilId])) {
                $mapping[$payloadSourceHasilId] = [];
            }
            $mapping[$payloadSourceHasilId][$payloadTargetSeleksiId] = $payloadTargetSeleksiId;
        }

        foreach ($mapping as $hasilId => $targetIds) {
            $mapping[$hasilId] = array_values($targetIds);
        }

        return $mapping;
    }

    /**
     * Cari pending offer (belum digunakan) untuk calon tertentu.
     * Digunakan untuk menampilkan status "Ditawari ke {nama seleksi}" di halaman pengumuman.
     *
     * @return array|null ['target_seleksi_id' => int, ...payload] atau null
     */
    public function getPendingOfferByCalon(int $calonId): ?array
    {
        if ($calonId <= 0) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            "SELECT nilai_pengaturan
             FROM {$this->table}
             WHERE nama_pengaturan LIKE 'ppdb_offer_token_%'"
        );
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $raw = (string)($row['nilai_pengaturan'] ?? '');
            if ($raw === '') {
                continue;
            }
            $payload = json_decode($raw, true);
            if (!is_array($payload)) {
                continue;
            }
            if ((int)($payload['calon_id'] ?? 0) !== $calonId) {
                continue;
            }
            if (!empty($payload['used_at'])) {
                continue; // sudah digunakan
            }

            // Cek belum kadaluarsa
            $expiresAt = (string)($payload['expires_at'] ?? '');
            if (
                $expiresAt !== ''
                && strtotime($expiresAt) !== false
                && time() > strtotime($expiresAt)
            ) {
                continue;
            }

            return $payload;
        }
        return null;
    }
}
