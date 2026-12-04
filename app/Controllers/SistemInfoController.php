<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * SistemInfoController — Informasi Konfigurasi Server & Struktur Web (Admin)
 * ═══════════════════════════════════════════════════════════════════════════
 * Menampilkan ringkasan read-only: konfigurasi aplikasi & PHP, status database,
 * kapasitas disk/storage, struktur direktori, dan ringkasan routing.
 * Tidak menampilkan credential (password DB / APP_KEY / SMTP) sama sekali.
 *
 * Routes:
 * - GET /sistem/info → index()
 * ═══════════════════════════════════════════════════════════════════════════
 */
class SistemInfoController extends Controller
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    /**
     * Halaman informasi sistem.
     *
     * @return void
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $this->view('sistem/info', [
            'title' => 'Informasi Sistem',
            'app' => $this->appInfo(),
            'php' => $this->phpInfo(),
            'database' => $this->databaseInfo(),
            'storage' => $this->storageInfo(),
            'structure' => $this->structureInfo(),
            'routes' => $this->routeSummary(),
            'releases' => $this->releaseInfo(),
            'tree' => $this->webTree(),
            'breadcrumbs' => [
                ['label' => 'Sistem', 'url' => null],
                ['label' => 'Informasi Sistem', 'url' => null],
            ],
        ]);
    }

    /**
     * Konfigurasi aplikasi (hanya nilai non-sensitif).
     *
     * @return array<string, string>
     */
    private function appInfo(): array
    {
        return [
            'Nama aplikasi' => APP_NAME,
            'Environment' => APP_ENV,
            'Port aplikasi' => APP_PORT,
            'IP server (LAN)' => SERVER_IP,
            'URL LAN' => APP_URL_LAN !== '' ? APP_URL_LAN : '-',
            'ROOT_PATH' => ROOT_PATH,
            'APP_PATH' => APP_PATH,
            'PUBLIC_PATH' => PUBLIC_PATH,
            'STORAGE_PATH' => STORAGE_PATH,
            'Nama session' => (string) (ini_get('session.name') ?: '-'),
        ];
    }

    /**
     * Konfigurasi PHP dan ekstensi yang relevan untuk aplikasi.
     *
     * @return array<string, mixed>
     */
    private function phpInfo(): array
    {
        $extensions = [];

        $extensionsToCheck = [
            'pdo_mysql', 'mbstring', 'openssl', 'json', 'gd', 'zip', 'fileinfo', 'curl', 'intl',
        ];

        foreach ($extensionsToCheck as $ext) {
            $extensions[$ext] = extension_loaded($ext);
        }

        return [
            'Versi PHP' => PHP_VERSION,
            'SAPI' => (string) php_sapi_name(),
            'Sistem operasi' => php_uname(),
            'OS family' => PHP_OS_FAMILY,
            'Zona waktu' => (string) date_default_timezone_get(),
            'Waktu server' => date('d/m/Y H:i:s'),
            'memory_limit' => $this->iniValue('memory_limit'),
            'upload_max_filesize' => $this->iniValue('upload_max_filesize'),
            'post_max_size' => $this->iniValue('post_max_size'),
            'max_execution_time' => $this->iniValue('max_execution_time'),
            'display_errors' => $this->iniValue('display_errors'),
            'extensions' => $extensions,
        ];
    }

    /**
     * Status koneksi dan statistik database (tanpa credential).
     *
     * @return array<string, mixed>
     */
    private function databaseInfo(): array
    {
        $meta = $this->pdo
            ->query('SELECT VERSION() AS server_version, DATABASE() AS db_name')
            ->fetch(PDO::FETCH_ASSOC);

        $stats = $this->pdo
            ->query(
                'SELECT COUNT(*) AS table_count,'
                . ' COALESCE(SUM(data_length + index_length), 0) AS total_bytes'
                . ' FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
            )
            ->fetch(PDO::FETCH_ASSOC);

        return [
            'Host' => DB_HOST . ':' . DB_PORT,
            'Nama database' => (string) ($meta['db_name'] ?? '-'),
            'Versi server' => (string) ($meta['server_version'] ?? '-'),
            'Driver PDO' => (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME),
            'Jumlah tabel' => (int) ($stats['table_count'] ?? 0),
            'Ukuran database' => $this->formatSize((float) ($stats['total_bytes'] ?? 0)),
        ];
    }

    /**
     * Kapasitas disk dan status storage.
     *
     * @return array<string, string>
     */
    private function storageInfo(): array
    {
        $total = disk_total_space(STORAGE_PATH);
        $free = disk_free_space(STORAGE_PATH);

        return [
            'Storage writable' => is_writable(STORAGE_PATH) ? 'Ya' : 'TIDAK (periksa permission)',
            'Total disk' => $total === false ? '-' : $this->formatSize($total),
            'Sisa disk' => $free === false ? '-' : $this->formatSize($free),
            'Terpakai' => ($total === false || $free === false)
                ? '-'
                : $this->formatSize(max(0.0, $total - $free)),
        ];
    }

    /**
     * Struktur direktori utama: jumlah file dan ukuran per direktori.
     *
     * @return array<int, array<string, mixed>>
     */
    private function structureInfo(): array
    {
        $dirs = [
            'app/Config',
            'app/Controllers',
            'app/Core',
            'app/Helpers',
            'app/Middleware',
            'app/Models',
            'app/Services',
            'app/Views',
            'public',
            'public/assets',
            'database/migrations',
            'storage',
        ];

        $rows = [];

        foreach ($dirs as $dir) {
            $stats = $this->dirStats(ROOT_PATH . '/' . $dir);
            $rows[] = [
                'path' => $dir,
                'exists' => $stats['exists'],
                'files' => $stats['files'],
                'size' => $this->formatSize($stats['size']),
            ];
        }

        return $rows;
    }

    /**
     * Hitung jumlah file dan total ukuran satu direktori (rekursif).
     *
     * @param string $path
     *
     * @return array{exists: bool, files: int, size: float}
     */
    private function dirStats(string $path): array
    {
        if (!is_dir($path)) {
            return ['exists' => false, 'files' => 0, 'size' => 0.0];
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
        );

        $files = 0;
        $size = 0.0;

        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isFile()) {
                $files++;
                $size += (int) $fileInfo->getSize();
            }
        }

        return ['exists' => true, 'files' => $files, 'size' => $size];
    }

    /**
     * Rilis server: Apache, MySQL/MariaDB, PHP, OS.
     *
     * @return array<string, string>
     */
    private function releaseInfo(): array
    {
        $meta = $this->pdo
            ->query('SELECT VERSION() AS server_version, @@version_comment AS version_comment')
            ->fetch(PDO::FETCH_ASSOC);

        return [
            'Web server' => (string) ($_SERVER['SERVER_SOFTWARE']
                ?? ($this->apacheVersion() ?: '-')),
            'PHP' => 'PHP/' . PHP_VERSION,
            'Database' => (string) ($meta['server_version'] ?? '-')
                . ' (' . (string) ($meta['version_comment'] ?? '-') . ')',
            'Sistem operasi' => php_uname(),
        ];
    }

    /**
     * Versi Apache bila tersedia (modul apache mod_php).
     */
    private function apacheVersion(): string
    {
        if (function_exists('apache_get_version')) {
            /** @var string|false $version */
            $version = apache_get_version();

            return $version !== false ? $version : '';
        }

        return '';
    }

    /**
     * Pohon direktori aplikasi sebagai teks (dibatasi kedalaman 3 level).
     */
    private function webTree(): string
    {
        $lines = ['ROOT_PATH/'];

        return implode("\n", array_merge($lines, $this->treeLines(ROOT_PATH, '', 0)));
    }

    /**
     * Bangun baris pohon direktori (folder dulu, lalu file; skip .git/vendor).
     *
     * @return array<int, string>
     */
    private function treeLines(string $dir, string $prefix, int $depth): array
    {
        if ($depth > 3) {
            return [];
        }

        $skip = ['.git', 'vendor', 'node_modules', 'backup', 'logs', 'phpstan', 'cache', 'tmp'];
        $entries = @scandir($dir) ?: [];
        $dirs = [];
        $files = [];

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')
                || in_array($entry, $skip, true)) {
                continue;
            }

            if (is_dir($dir . '/' . $entry)) {
                $dirs[] = $entry;
            } else {
                $files[] = $entry;
            }
        }

        sort($dirs, SORT_NATURAL | SORT_FLAG_CASE);
        sort($files, SORT_NATURAL | SORT_FLAG_CASE);

        $lines = [];
        $all = array_merge($dirs, $files);
        $count = count($all);

        foreach ($all as $i => $name) {
            $last = $i === $count - 1;
            $branch = $last ? '└── ' : '├── ';
            $path = $dir . '/' . $name;
            $lines[] = $prefix . $branch . $name . (is_dir($path) ? '/' : '');

            if (is_dir($path)) {
                $childPrefix = $prefix . ($last ? '    ' : '│   ');

                if ($name === 'storage') {
                    $lines[] = $childPrefix . '└── (isi dinamis: qr-codes, submissions,'
                        . ' pengumuman/media, uploads, dsb — tidak ditampilkan)';
                    continue;
                }

                $lines = array_merge($lines, $this->treeLines($path, $childPrefix, $depth + 1));
            }
        }

        return $lines;
    }

    /**
     * Ringkasan routing: jumlah route per method HTTP + daftar controller.
     *
     * @return array<string, mixed>
     */
    private function routeSummary(): array
    {
        $source = (string) @file_get_contents(APP_PATH . '/Config/routes.php');

        preg_match_all("/Router::add\\(\\s*'([A-Z]+)'/", $source, $methodMatches);
        preg_match_all("/'([A-Za-z]+Controller)'/", $source, $controllerMatches);

        $methodList = array_map('strval', (array) $methodMatches[1]);
        $controllerList = array_map('strval', (array) $controllerMatches[1]);
        $controllers = array_values(array_unique($controllerList));
        sort($controllers);

        return [
            'total' => count($methodList),
            'per_method' => array_count_values($methodList),
            'controllers' => $controllers,
        ];
    }

    /**
     * Ambil nilai php.ini dengan fallback '-'.
     *
     * @param string $key
     *
     * @return string
     */
    private function iniValue(string $key): string
    {
        $value = ini_get($key);

        return ($value === false || $value === '') ? '-' : $value;
    }

    /**
     * Format ukuran byte agar mudah dibaca.
     *
     * @param float $bytes
     *
     * @return string
     */
    private function formatSize(float $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return number_format($bytes, 0) . ' B';
    }
}
