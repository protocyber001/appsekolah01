<?php

/**
 * PpdbBackupController
 * Backup data PPDB untuk admin: export database (dump .sql tabel PPDB)
 * dan kompresi dokumen berkas pendaftar per tahun ajaran.
 *
 * Routes:
 * - GET  /admin/ppdb/backup                 → index()          – halaman backup
 * - POST /admin/ppdb/backup/database        → exportDatabase() – dump .sql tabel PPDB
 * - POST /admin/ppdb/backup/dokumen         → exportDokumen()  – zip dokumen per tahun ajaran
 * - GET  /admin/ppdb/backup/download/{file} → download()       – unduh file backup
 * - POST /admin/ppdb/backup/{file}/hapus    → delete()         – hapus file backup
 */

class PpdbBackupController extends Controller
{
    private const TABLES = [
        'calon_siswa',
        'berkas_calon',
        'seleksi_ppdb',
        'hasil_seleksi',
        'nilai_calon_ppdb',
        'nilai_calon_ppdb_history',
        'prestasi_calon_siswa',
        'ppdb_panitia',
        'ppdb_email_cache',
        'pembayaran_pendaftaran',
        'registrasi_ulang',
    ];

    private const FILE_PATTERN = '/^ppdb-[A-Za-z0-9._-]+\.(sql|zip)$/';

    private PDO $pdo;

    private TahunAjaranModel $tahunAjaranModel;

    public function __construct()
    {
        $this->pdo = getDbConnection();
        $this->tahunAjaranModel = new TahunAjaranModel();
    }

    /**
     * Halaman backup data PPDB.
     *
     * @return void
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $aktif = $this->tahunAjaranModel->getAktif();

        $this->view('admin/ppdb/backup', [
            'title'         => 'Backup Data PPDB',
            'tables'        => $this->existingPpdbTables(),
            'files'         => $this->listBackupFiles(),
            'tahunList'     => $this->tahunAjaranModel->getAllTahunAjaran(),
            'activeTahunId' => (int)($aktif['id'] ?? 0),
            'breadcrumbs'   => [
                ['label' => 'Admin', 'url' => url('/admin')],
                ['label' => 'PPDB - Backup', 'url' => null],
            ],
        ]);
    }

    /**
     * Export database PPDB ke file .sql (dump struktur + data).
     * POST /admin/ppdb/backup/database
     *
     * @return void
     */
    public function exportDatabase(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        $tables = $this->existingPpdbTables();
        if ($tables === []) {
            $this->backWithFlash('error', 'Tidak ada tabel PPDB yang ditemukan di database');
        }

        set_time_limit(0);

        $fileName = 'ppdb-database-' . date('Ymd-His') . '.sql';
        $path = $this->backupPath($fileName);
        $bytes = $this->dumpTables($tables, $path);

        if ($bytes === false) {
            $this->backWithFlash('error', 'Gagal menulis file dump database ke storage/backup/');
        }

        if (($_POST['output'] ?? 'save') === 'download') {
            $this->sendFile($path, $fileName, 'application/sql');
        }

        $this->backWithFlash(
            'success',
            'Dump database PPDB tersimpan: ' . $fileName . ' (' . $this->formatSize($bytes) . ')'
        );
    }

    /**
     * Kompres dokumen berkas pendaftar per tahun ajaran ke file .zip.
     * POST /admin/ppdb/backup/dokumen
     *
     * @return void
     */
    public function exportDokumen(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();

        if (!class_exists(ZipArchive::class)) {
            $this->backWithFlash('error', 'Ekstensi PHP ZipArchive tidak tersedia di server ini');
        }

        $tahunId = (int)($_POST['tahun_ajaran_id'] ?? 0);
        $tahun = null;

        foreach ($this->tahunAjaranModel->getAllTahunAjaran() as $ta) {
            if ((int)$ta['id'] === $tahunId) {
                $tahun = $ta;
            }
        }

        if ($tahun === null) {
            $this->backWithFlash('error', 'Pilih tahun ajaran terlebih dahulu');
        }

        $rows = $this->getBerkasRows($tahunId);
        if ($rows === []) {
            $this->backWithFlash('error', 'Tidak ada berkas untuk tahun ajaran yang dipilih');
        }

        set_time_limit(0);

        $slug = $this->slugify($tahun['tahun'] . '-' . ($tahun['semester'] ?? ''));
        $fileName = 'ppdb-dokumen-' . $slug . '-' . date('Ymd-His') . '.zip';
        $path = $this->backupPath($fileName);
        $result = $this->zipBerkas($rows, STORAGE_PATH . '/uploads/berkas', $path);

        if ($result['added'] === 0) {
            @unlink($path);
            $this->backWithFlash(
                'error',
                'Tidak ada file fisik yang ditemukan (' . $result['skipped'] . ' entri dilewati)'
            );
        }

        if (($_POST['output'] ?? 'save') === 'download') {
            $this->sendFile($path, $fileName, 'application/zip');
        }

        $this->backWithFlash(
            'success',
            'Arsip dokumen tersimpan: ' . $fileName . ' ('
            . $result['added'] . ' dokumen, ' . $result['skipped'] . ' dilewati)'
        );
    }

    /**
     * Unduh file backup dari storage/backup.
     * GET /admin/ppdb/backup/download/{file}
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
     * POST /admin/ppdb/backup/{file}/hapus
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

        $this->backWithFlash('success', 'File backup dihapus: ' . $fileName);
    }

    /**
     * Daftar tabel PPDB yang benar-benar ada di database saat ini.
     *
     * @return array
     */
    private function existingPpdbTables(): array
    {
        $existing = [];

        foreach ($this->pdo->query('SHOW TABLES') as $row) {
            $name = (string)reset($row);
            if (in_array($name, self::TABLES, true)) {
                $existing[] = $name;
            }
        }

        return $existing;
    }

    /**
     * Dump struktur + data daftar tabel ke file .sql.
     *
     * @param array $tables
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

        fwrite($handle, "-- Backup PPDB app-manajemen-sekolah\n");
        fwrite($handle, '-- Dibuat: ' . date('Y-m-d H:i:s') . "\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($tables as $table) {
            fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");

            $create = $this->pdo
                ->query("SHOW CREATE TABLE `{$table}`")
                ->fetch(PDO::FETCH_NUM);

            if ($create !== false) {
                fwrite($handle, $create[1] . ";\n\n");
            }

            $this->dumpRows($handle, $table);
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        return (int)filesize($path);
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
        $stmt = $this->pdo->query("SELECT * FROM `{$table}`");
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
     * @param array $row
     *
     * @return string
     */
    private function rowToValues(array $row): string
    {
        $parts = [];

        foreach ($row as $value) {
            $parts[] = $value === null ? 'NULL' : $this->pdo->quote((string)$value);
        }

        return '(' . implode(', ', $parts) . ')';
    }

    /**
     * Susun pernyataan INSERT multi-baris dari satu batch.
     *
     * @param string $table
     * @param array $columns
     * @param array $batch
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
     * Ambil semua berkas aktif calon pada satu tahun ajaran.
     *
     * @param int $tahunId
     *
     * @return array
     */
    private function getBerkasRows(int $tahunId): array
    {
        $sql = "
            SELECT b.id, b.jenis_berkas, b.file_path, b.nama_file_original,
                   c.id AS calon_id, c.nama_lengkap
            FROM berkas_calon b
            INNER JOIN calon_siswa c ON c.id = b.calon_id
            WHERE b.deleted_at IS NULL
              AND c.tahun_ajaran_id = :tahun_id
            ORDER BY c.id, b.id
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':tahun_id' => $tahunId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Arsipkan berkas fisik ke file zip, dikelompokkan per calon.
     *
     * @param array $rows
     * @param string $dir
     * @param string $path
     *
     * @return array
     */
    private function zipBerkas(array $rows, string $dir, string $path): array
    {
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ['added' => 0, 'skipped' => count($rows)];
        }

        $added = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $disk = $dir . '/' . basename($row['file_path']);

            if (!is_file($disk)) {
                $skipped++;
                continue;
            }

            $folder = $row['calon_id'] . '-' . $this->slugify((string)$row['nama_lengkap']);
            $original = $row['nama_file_original'] ?: basename($row['file_path']);
            $base = basename($original);
            $entry = $folder . '/' . $row['id'] . '-' . $row['jenis_berkas'] . '-' . $base;

            $zip->addFile($disk, $entry);
            $added++;
        }

        $zip->close();

        return ['added' => $added, 'skipped' => $skipped];
    }

    /**
     * Daftar file backup di storage/backup (terbaru dulu).
     *
     * @return array
     */
    private function listBackupFiles(): array
    {
        $files = [];

        foreach (glob($this->backupDir() . '/ppdb-*.sql') ?: [] as $path) {
            $files[] = $path;
        }

        foreach (glob($this->backupDir() . '/ppdb-*.zip') ?: [] as $path) {
            $files[] = $path;
        }

        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));

        return array_map(fn ($path) => [
            'name' => basename($path),
            'size' => $this->formatSize((int)filesize($path)),
            'date' => date('d/m/Y H:i', (int)filemtime($path)),
        ], $files);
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
        header('Content-Length: ' . filesize($path));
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
        $this->redirect('/admin/ppdb/backup');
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
     * Ubah teks bebas menjadi slug aman untuk nama file.
     *
     * @param string $text
     *
     * @return string
     */
    private function slugify(string $text): string
    {
        $slug = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $text) ?? '');
        $slug = trim($slug, '-');

        return $slug !== '' ? substr($slug, 0, 60) : 'data';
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
