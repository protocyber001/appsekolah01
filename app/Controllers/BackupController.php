<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * BackupController — Backup Data Utama Aplikasi (Admin)
 * ═══════════════════════════════════════════════════════════════════════════
 * Dump .sql (struktur + data) tabel-tabel aplikasi dalam 5 kelompok:
 * Master Data, Absensi & QR, E-Learning, SPP, dan Manajemen User.
 * Backup PPDB memiliki controller terpisah (PpdbBackupController).
 *
 * Routes:
 * - GET  /backup                 → index()          – halaman backup
 * - POST /backup/database        → exportDatabase() – dump .sql grup terpilih
 * - GET  /backup/download/{file} → download()       – unduh file backup
 * - POST /backup/{file}/hapus    → delete()         – hapus file backup
 * ═══════════════════════════════════════════════════════════════════════════
 */
class BackupController extends Controller
{
    /**
     * Label kelompok data yang dapat dibackup.
     */
    private const GROUP_LABELS = [
        'master' => 'Master Data',
        'absensi' => 'Absensi & QR',
        'elearning' => 'E-Learning',
        'spp' => 'SPP',
        'users' => 'Manajemen User',
    ];

    /**
     * Daftar tabel per kelompok (yang tidak ada di database dilewati).
     *
     * @var array<string, array<int, string>>
     */
    private const GROUP_TABLES = [
        'master' => [
            'tahun_ajaran',
            'pengaturan',
            'settings',
            'siswa',
            'guru',
            'kelas',
            'siswa_kelas',
            'mapel',
            'guru_mapel',
            'jadwal_pelajaran',
            'pengecualian_jadwal',
            'wali_kelas',
            'kkm',
            'bobot_nilai',
            'nilai_pengaturan',
            'poin_prestasi_master',
            'hari_libur',
            'kalender_akademik',
        ],
        'absensi' => [
            'absensi_siswa',
            'jadwal_piket',
            'scan_devices',
            'qr_login_sessions',
        ],
        'elearning' => [
            'materi',
            'submissions',
            'quiz_questions',
            'quiz_options',
            'quiz_answers',
            'quiz_responses',
            'gradebook',
            'forum_diskusi',
            'forum_komentar',
            'forum_attach',
            'forum_user_reading',
        ],
        'spp' => [
            'spp_payments',
        ],
        'users' => [
            'users',
            'login_attempts',
            'blocked_users',
            'activity_log',
            'notification_preferences',
            'email_verifications',
        ],
    ];

    private const FILE_PATTERN = '/^app-[A-Za-z0-9._-]+\.(sql|zip)$/';

    /**
     * Subdirektori storage yang TIDAK dimasukkan ke backup file upload.
     */
    private const SKIP_UPLOAD_DIRS = [
        'backup',
        'logs',
        'phpstan',
        'cache',
        'tmp',
    ];

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    /**
     * Halaman backup data aplikasi.
     *
     * @return void
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $this->view('backup/index', [
            'title' => 'Backup Data Aplikasi',
            'groups' => $this->groupSummaries(),
            'uploadDirs' => $this->uploadDirs(),
            'files' => $this->listBackupFiles(),
            'breadcrumbs' => [
                ['label' => 'Sistem', 'url' => null],
                ['label' => 'Backup Data', 'url' => null],
            ],
        ]);
    }

    /**
     * Dump .sql dari kelompok data yang dipilih.
     * POST /backup/database (form: groups[], output=save|download)
     *
     * @return void
     */
    public function exportDatabase(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $keys = $this->selectedGroups();
        if ($keys === []) {
            $this->backWithFlash('error', 'Pilih minimal satu kelompok data untuk dibackup');
        }

        $tables = $this->tablesForGroups($keys);
        if ($tables === []) {
            $this->backWithFlash('error', 'Tidak ada tabel yang cocok ditemukan di database');
        }

        set_time_limit(0);

        $fileName = 'app-' . implode('-', $keys) . '-' . date('Ymd-His') . '.sql';
        $path = $this->backupPath($fileName);
        $bytes = $this->dumpTables($tables, $path);

        if ($bytes === false) {
            $this->backWithFlash('error', 'Gagal menulis file dump database ke storage/backup/');
        }

        activity_log('export', 'backup_database', null, null, null, [
            'file' => $fileName,
            'grup' => implode(', ', $keys),
            'jumlah_tabel' => count($tables),
            'ukuran' => $this->formatSize($bytes),
        ]);

        if (($_POST['output'] ?? 'save') === 'download') {
            $this->sendFile($path, $fileName, 'application/sql');
        }

        $this->backWithFlash(
            'success',
            'Backup database tersimpan: ' . $fileName . ' (' . $this->formatSize($bytes) . ')'
        );
    }

    /**
     * Arsip .zip file-file yang diupload (isi storage/, kecuali backup/logs/phpstan).
     * POST /backup/files (form: dirs[], output=save|download)
     *
     * @return void
     */
    public function exportFiles(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        if (!class_exists(ZipArchive::class)) {
            $this->backWithFlash('error', 'Ekstensi PHP ZipArchive tidak tersedia di server ini');
        }

        $dirs = $this->selectedUploadDirs();
        if ($dirs === []) {
            $this->backWithFlash('error', 'Pilih minimal satu folder file untuk diarsipkan');
        }

        set_time_limit(0);

        $fileName = 'app-files-' . date('Ymd-His') . '.zip';
        $path = $this->backupPath($fileName);
        $result = $this->zipUploadDirs($dirs, $path);

        if ($result['added'] === 0) {
            @unlink($path);
            $this->backWithFlash('error', 'Tidak ada file fisik yang ditemukan di folder terpilih');
        }

        activity_log('export', 'backup_files', null, null, null, [
            'file' => $fileName,
            'folder' => implode(', ', $dirs),
            'jumlah_file' => $result['added'],
            'dilewati' => $result['skipped'],
        ]);

        if (($_POST['output'] ?? 'save') === 'download') {
            $this->sendFile($path, $fileName, 'application/zip');
        }

        $this->backWithFlash(
            'success',
            'Arsip file tersimpan: ' . $fileName . ' ('
            . $result['added'] . ' file, ' . $result['skipped'] . ' dilewati)'
        );
    }

    /**
     * Unduh file backup dari storage/backup.
     * GET /backup/download/{file}
     *
     * @param string $file
     *
     * @return void
     */
    public function download(string $file = ''): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $fileName = basename($file);
        $path = $this->backupPath($fileName);

        if (!preg_match(self::FILE_PATTERN, $fileName) || !is_file($path)) {
            $this->backWithFlash('error', 'File backup tidak ditemukan');
        }

        $mime = str_ends_with($fileName, '.zip') ? 'application/zip' : 'application/sql';
        $this->sendFile($path, $fileName, $mime);
    }

    /**
     * Hapus file backup dari storage/backup.
     * POST /backup/{file}/hapus
     *
     * @param string $file
     *
     * @return void
     */
    public function delete(string $file = ''): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $fileName = basename($file);
        $path = $this->backupPath($fileName);

        if (!preg_match(self::FILE_PATTERN, $fileName) || !is_file($path)) {
            $this->backWithFlash('error', 'File backup tidak ditemukan');
        }

        if (!@unlink($path)) {
            $this->backWithFlash('error', 'Gagal menghapus file backup');
        }

        activity_log('delete', 'backup_database', null, null, null, ['file' => $fileName]);

        $this->backWithFlash('success', 'File backup dihapus: ' . $fileName);
    }

    /**
     * Ringkasan kelompok data: tabel, keberadaan, dan jumlah baris.
     *
     * @return array<int, array<string, mixed>>
     */
    private function groupSummaries(): array
    {
        $existing = $this->allTables();
        $summaries = [];

        foreach (self::GROUP_LABELS as $key => $label) {
            $tables = [];

            foreach (self::GROUP_TABLES[$key] as $table) {
                $exists = in_array($table, $existing, true);
                $tables[] = [
                    'name' => $table,
                    'exists' => $exists,
                    'rows' => $exists ? $this->countRows($table) : null,
                ];
            }

            $summaries[] = [
                'key' => $key,
                'label' => $label,
                'tables' => $tables,
            ];
        }

        return $summaries;
    }

    /**
     * Validasi kelompok yang dipilih dari POST groups[].
     *
     * @return array<int, string>
     */
    private function selectedGroups(): array
    {
        $selected = $_POST['groups'] ?? [];

        if (!is_array($selected)) {
            return [];
        }

        $keys = [];

        foreach ($selected as $key) {
            if (is_string($key) && isset(self::GROUP_LABELS[$key])) {
                $keys[] = $key;
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * Gabung daftar tabel dari beberapa kelompok (hanya yang ada di database).
     *
     * @param array<int, string> $keys
     *
     * @return array<int, string>
     */
    private function tablesForGroups(array $keys): array
    {
        $existing = $this->allTables();
        $tables = [];

        foreach ($keys as $key) {
            foreach (self::GROUP_TABLES[$key] as $table) {
                if (in_array($table, $existing, true) && !in_array($table, $tables, true)) {
                    $tables[] = $table;
                }
            }
        }

        return $tables;
    }

    /**
     * Semua nama tabel di database saat ini.
     *
     * @return array<int, string>
     */
    private function allTables(): array
    {
        $names = [];

        foreach ($this->pdo->query('SHOW TABLES') as $row) {
            $names[] = (string) reset($row);
        }

        return $names;
    }

    /**
     * Jumlah baris satu tabel (0 bila query gagal).
     *
     * @param string $table
     *
     * @return int
     */
    private function countRows(string $table): int
    {
        try {
            $row = $this->pdo
                ->query('SELECT COUNT(*) FROM `' . $table . '`')
                ->fetch(PDO::FETCH_NUM);

            return $row === false ? 0 : (int) $row[0];
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Dump struktur + data daftar tabel ke file .sql.
     *
     * @param array<int, string> $tables
     * @param string $path
     *
     * @return int|false
     */
    private function dumpTables(array $tables, string $path): int|false
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            return false;
        }

        fwrite($handle, "-- Backup Data Aplikasi (app-manajemen-sekolah)\n");
        fwrite($handle, '-- Dibuat: ' . date('Y-m-d H:i:s') . "\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($tables as $table) {
            fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

            $create = $this->pdo
                ->query('SHOW CREATE TABLE `' . $table . '`')
                ->fetch(PDO::FETCH_NUM);

            if ($create !== false) {
                fwrite($handle, $create[1] . ";\n\n");
            }

            $this->dumpRows($handle, $table);
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        return (int) filesize($path);
    }

    /**
     * Tulis baris data satu tabel sebagai INSERT batch.
     *
     * @param resource $handle
     * @param string $table
     *
     * @return void
     */
    private function dumpRows($handle, string $table): void
    {
        $stmt = $this->pdo->query('SELECT * FROM `' . $table . '`');
        $columns = null;
        $batch = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $columns ??= array_keys($row);
            $batch[] = $this->rowToValues($row);

            if (count($batch) >= 100) {
                fwrite($handle, $this->insertStatement($table, $columns, $batch));
                $batch = [];
            }
        }

        if ($batch !== []) {
            fwrite($handle, $this->insertStatement($table, $columns, $batch));
        }

        fwrite($handle, "\n");
    }

    /**
     * Konversi satu baris hasil query menjadi daftar nilai SQL yang di-quote.
     *
     * @param array<string, mixed> $row
     *
     * @return string
     */
    private function rowToValues(array $row): string
    {
        $parts = [];

        foreach ($row as $value) {
            $parts[] = $value === null ? 'NULL' : $this->pdo->quote((string) $value);
        }

        return '(' . implode(', ', $parts) . ')';
    }

    /**
     * Susun pernyataan INSERT multi-baris dari satu batch.
     *
     * @param string $table
     * @param array<int, string> $columns
     * @param array<int, string> $batch
     *
     * @return string
     */
    private function insertStatement(string $table, array $columns, array $batch): string
    {
        $cols = implode(', ', array_map(fn ($c) => "`{$c}`", $columns));

        return "INSERT INTO `{$table}` ({$cols}) VALUES\n"
            . implode(",\n", $batch) . ";\n";
    }

    /**
     * Daftar subdirektori storage yang berisi file upload (statistik per folder).
     *
     * @return array<int, array<string, mixed>>
     */
    private function uploadDirs(): array
    {
        $rows = [];

        foreach (glob(STORAGE_PATH . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $name = basename($dir);

            if (in_array($name, self::SKIP_UPLOAD_DIRS, true)) {
                continue;
            }

            $stats = $this->dirFileStats($dir);
            $rows[] = [
                'name' => $name,
                'files' => $stats['files'],
                'size' => $this->formatSize($stats['size']),
            ];
        }

        usort($rows, fn ($a, $b) => strcmp((string) $a['name'], (string) $b['name']));

        return $rows;
    }

    /**
     * Validasi folder upload yang dipilih dari POST dirs[].
     *
     * @return array<int, string>
     */
    private function selectedUploadDirs(): array
    {
        $selected = $_POST['dirs'] ?? [];

        if (!is_array($selected)) {
            return [];
        }

        $valid = [];

        foreach ($selected as $name) {
            if (!is_string($name)) {
                continue;
            }

            $safe = basename($name);
            $path = STORAGE_PATH . '/' . $safe;
            $isSkipped = in_array($safe, self::SKIP_UPLOAD_DIRS, true);

            if ($safe !== '' && $safe !== '.' && !$isSkipped && is_dir($path)) {
                $valid[] = $safe;
            }
        }

        return array_values(array_unique($valid));
    }

    /**
     * Arsipkan file pada folder terpilih ke zip (nama entri relatif ke storage/).
     *
     * @param array<int, string> $dirs
     * @param string $path
     *
     * @return array{added: int, skipped: int}
     */
    private function zipUploadDirs(array $dirs, string $path): array
    {
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ['added' => 0, 'skipped' => 0];
        }

        $added = 0;
        $skipped = 0;

        foreach ($dirs as $dir) {
            $base = STORAGE_PATH . '/' . $dir;
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $fileInfo) {
                if (!$fileInfo->isFile()) {
                    continue;
                }

                $local = $dir . '/' . substr(
                    (string) $fileInfo->getPathname(),
                    strlen($base) + 1
                );

                if ($zip->addFile((string) $fileInfo->getPathname(), $local)) {
                    $added++;
                } else {
                    $skipped++;
                }
            }
        }

        $zip->close();

        return ['added' => $added, 'skipped' => $skipped];
    }

    /**
     * Jumlah file dan total ukuran satu direktori (rekursif).
     *
     * @param string $path
     *
     * @return array{files: int, size: int}
     */
    private function dirFileStats(string $path): array
    {
        if (!is_dir($path)) {
            return ['files' => 0, 'size' => 0];
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
        );

        $files = 0;
        $size = 0;

        foreach ($iterator as $fileInfo) {
            if ($fileInfo->isFile()) {
                $files++;
                $size += (int) $fileInfo->getSize();
            }
        }

        return ['files' => $files, 'size' => $size];
    }

    /**
     * Daftar file backup aplikasi di storage/backup (terbaru dulu).
     *
     * @return array<int, array<string, string>>
     */
    private function listBackupFiles(): array
    {
        $paths = array_merge(
            glob($this->backupDir() . '/app-*.sql') ?: [],
            glob($this->backupDir() . '/app-files-*.zip') ?: []
        );

        usort($paths, fn ($a, $b) => (int) filemtime($b) <=> (int) filemtime($a));

        $files = [];

        foreach ($paths as $path) {
            $files[] = [
                'name' => basename($path),
                'size' => $this->formatSize((int) filesize($path)),
                'date' => date('d/m/Y H:i', (int) filemtime($path)),
            ];
        }

        return $files;
    }

    /**
     * Kirim file ke browser sebagai attachment lalu hentikan eksekusi.
     *
     * @param string $path
     * @param string $fileName
     * @param string $mime
     *
     * @return never
     */
    private function sendFile(string $path, string $fileName, string $mime): never
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');

        readfile($path);
        exit;
    }

    /**
     * Set flash message lalu kembali ke halaman backup.
     *
     * @param string $type
     * @param string $message
     *
     * @return never
     */
    private function backWithFlash(string $type, string $message): never
    {
        $this->setFlash($type, $message);
        $this->redirect('/backup');
    }

    /**
     * Path lengkap file backup (folder dibuat bila belum ada).
     *
     * @param string $fileName
     *
     * @return string
     */
    private function backupPath(string $fileName): string
    {
        return $this->backupDir() . '/' . $fileName;
    }

    /**
     * Folder backup: storage/backup.
     *
     * @return string
     */
    private function backupDir(): string
    {
        $dir = STORAGE_PATH . '/backup';

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * Format ukuran file agar mudah dibaca.
     *
     * @param int $bytes
     *
     * @return string
     */
    private function formatSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}
