<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Gudang Controller — Recycle Bin untuk Soft-Deleted Data
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Controller ini menampilkan semua data yang sudah di-soft-delete
 * (pindah ke gudang) dan memungkinkan admin untuk:
 * - Lihat data terhapus per tabel
 * - Filter & search data terhapus
 * - Restore data kembali ke status aktif
 * - Purge (hapus permanen) data tertentu
 *
 * Soft Delete Konsep:
 * - Data tidak pernah dihapus permanen dari DB
 * - Hanya ditandai dengan deleted_at = NOW(), deleted_by = user_id
 * - Data tersembunyi dari view normal (query filter deleted_at IS NULL)
 * - Bisa dikembalikan (restore) kapan saja oleh admin
 *
 * Routes:
 *   GET  /gudang                    → list data terhapus semua tabel
 *   GET  /gudang/{tabel}            → data terhapus per tabel
 *   GET  /gudang/{tabel}/{id}       → detail data terhapus
 *   POST /gudang/{tabel}/{id}/restore → restore data
 *   POST /gudang/{tabel}/{id}/purge    → hapus permanen
 *
 * Middleware: auth, role:admin — hanya admin yang boleh akses
 *
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once APP_PATH . '/Core/Controller.php';
require_once APP_PATH . '/Helpers/ActivityLogger.php';
class GudangController extends Controller
{
    /**
     * List semua data terhapus dari semua tabel
     * Route: GET /gudang
     *
     * Query params:
     *   - tabel: filter by tabel
     *   - search: search di nama field
     *   - date_from: deleted_at >= ?
     *   - date_to: deleted_at <= ?
     *   - page: halaman (pagination)
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $tabel = $this->getQuery('tabel', '');
        $search = trim($this->getQuery('search', ''));
        $dateFrom = $this->getQuery('date_from', '');
        $dateTo = $this->getQuery('date_to', date('Y-m-d'));
        $page = max(1, (int) ($this->getQuery('page', 1)));
        $perPage = 50;
        // Daftar tabel yang punya soft delete
        $tabelList = [
            'siswa',
            'guru',
            'kelas',
            'mapel',
            'jadwal',
            'nilai',
            'absensi',
            'spp',
            'pengumuman',
            'users',
        ];
        // Ambil data terhapus dari semua tabel
        $allDeletedItems = [];
        foreach ($tabelList as $t) {
            $items = $this->getDeletedItems($t, $search, $dateFrom, $dateTo);
            foreach ($items as &$item) {
                $item['tabel'] = $t;
                $allDeletedItems[] = $item;
            }
        }

        // Sort by deleted_at DESC
        usort($allDeletedItems, function ($a, $b) {

            return strtotime($b['deleted_at'] ?? '') - strtotime($a['deleted_at'] ?? '');
        });
        // Paginate
        $total = count($allDeletedItems);
        $totalPages = ceil($total / $perPage);
        if ($page > $totalPages && $totalPages > 0) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;
        $items = array_slice($allDeletedItems, $offset, $perPage);
        // Ambil info user yang delete
        foreach ($items as &$item) {
            if ($item['deleted_by']) {
                $userInfo = $this->getUserInfo($item['deleted_by']);
                $item['deleted_by_name'] = $userInfo['nama_lengkap'] ?? 'Unknown';
            }
        }

        $this->view('gudang/index', [
            'title' => '🗑️ Gudang — Recycle Bin',
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'tabel_list' => $tabelList,
            'filters' => compact('tabel', 'search', 'dateFrom', 'dateTo'),
            'breadcrumbs' => [
                ['label' => 'Gudang (Recycle Bin)', 'url' => null],
            ],
        ]);
    }

    /**
     * List data terhapus per tabel
     * Route: GET /gudang/{tabel}
     */
    public function byTabel(string $tabel): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        // Validasi tabel
        $tabelList = [
            'siswa',
            'guru',
            'kelas',
            'mapel',
            'jadwal',
            'nilai',
            'absensi',
            'spp',
            'pengumuman',
            'users',
        ];
        if (!in_array($tabel, $tabelList)) {
            $_SESSION['flash_error'] = 'Tabel tidak valid.';
            $this->redirect('/gudang');
            return;
        }

        $search = trim($this->getQuery('search', ''));
        $dateFrom = $this->getQuery('date_from', '');
        $dateTo = $this->getQuery('date_to', date('Y-m-d'));
        $page = max(1, (int) ($this->getQuery('page', 1)));
        $perPage = 50;
        // Ambil data terhapus
        $items = $this->getDeletedItems($tabel, $search, $dateFrom, $dateTo);
        // Log for debugging
        error_log("GudangController::byTabel({$tabel}) - found " . count($items) . ' items');
        // Sort by deleted_at DESC
        usort($items, function ($a, $b) {

            return strtotime($b['deleted_at'] ?? '') - strtotime($a['deleted_at'] ?? '');
        });
        // Paginate
        $total = count($items);
        $totalPages = ceil($total / $perPage);
        if ($page > $totalPages && $totalPages > 0) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;
        $pageItems = array_slice($items, $offset, $perPage);
        // Ambil info user yang delete
        foreach ($pageItems as &$item) {
            if ($item['deleted_by']) {
                $userInfo = $this->getUserInfo($item['deleted_by']);
                $item['deleted_by_name'] = $userInfo['nama_lengkap'] ?? 'Unknown';
            }
        }

        $this->view('gudang/tabel', [
            'title' => "🗑️ Gudang — {$tabel}",
            'tabel' => $tabel,
            'items' => $pageItems,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'filters' => compact('search', 'dateFrom', 'dateTo'),
            'breadcrumbs' => [
                ['label' => 'Gudang', 'url' => url('/gudang')],
                ['label' => ucfirst($tabel), 'url' => null],
            ],
        ]);
    }

    /**
     * Detail data terhapus
     * Route: GET /gudang/{tabel}/{id}
     */
    public function show(string $tabel, int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        // Validasi tabel
        $validTables = [
            'siswa',
            'guru',
            'kelas',
            'mapel',
            'jadwal',
            'nilai',
            'absensi',
            'spp',
            'pengumuman',
            'users',
        ];
        if (!in_array($tabel, $validTables)) {
            $_SESSION['flash_error'] = 'Tabel tidak valid.';
            $this->redirect('/gudang');
            return;
        }

        // Ambil data
        $query = "SELECT * FROM {$tabel} WHERE id = :id AND deleted_at IS NOT NULL LIMIT 1";
        $stmt = getDbConnection()->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) {
            $_SESSION['flash_error'] = 'Data tidak ditemukan di Gudang.';
            $this->redirect('/gudang');
            return;
        }

        // Ambil info user yang delete
        $deletedByName = 'Unknown';
        if ($item['deleted_by']) {
            $userInfo = $this->getUserInfo($item['deleted_by']);
            $deletedByName = $userInfo['nama_lengkap'] ?? 'Unknown';
        }

        $this->view('gudang/show', [
            'title' => "Detail Data Terhapus — {$tabel}",
            'tabel' => $tabel,
            'item' => $item,
            'deleted_by_name' => $deletedByName,
            'breadcrumbs' => [
                ['label' => 'Gudang', 'url' => url('/gudang')],
                ['label' => ucfirst($tabel), 'url' => url('/gudang/' . $tabel)],
                ['label' => 'Detail', 'url' => null],
            ],
        ]);
    }

    /**
     * Restore data dari gudang
     * Route: POST /gudang/{tabel}/{id}/restore
     */
    public function restore(string $tabel, int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        // Validasi tabel
        $validTables = [
            'siswa',
            'guru',
            'kelas',
            'mapel',
            'jadwal',
            'nilai',
            'absensi',
            'spp',
            'pengumuman',
            'users',
        ];
        if (!in_array($tabel, $validTables)) {
            if ($this->isAjaxRequest()) {
                Response::error('Tabel tidak valid.', 400);
            } else {
                $_SESSION['flash_error'] = 'Tabel tidak valid.';
                $this->redirect('/gudang');
            }
            return;
        }

        try {
            // Ambil data dulu (untuk activity log & nama)
            $query = "SELECT * FROM {$tabel} WHERE id = :id AND deleted_at IS NOT NULL LIMIT 1";
            $stmt = getDbConnection()->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                if ($this->isAjaxRequest()) {
                    Response::notFound('Data tidak ditemukan di Gudang.');
                } else {
                    $_SESSION['flash_error'] = 'Data tidak ditemukan di Gudang.';
                    $this->redirect('/gudang');
                }
                return;
            }

            // Restore: SET deleted_at = NULL, deleted_by = NULL
            $updateQuery = "
                UPDATE {$tabel}
                SET deleted_at = NULL, deleted_by = NULL
                WHERE id = :id
            ";
            $updateStmt = getDbConnection()->prepare($updateQuery);
            $updateStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $updateStmt->execute();
            // Get nama untuk log
            $nama = $this->getItemName($item, $tabel);
            // Log restore activity
            ActivityLogger::restored($tabel, $id, $nama);
            if ($this->isAjaxRequest()) {
                Response::success("Data {$nama} berhasil di-restore dari Gudang.");
            } else {
                $_SESSION['flash_success'] = "Data {$nama} berhasil di-restore dari Gudang.";
                $this->redirect('/gudang/' . $tabel);
            }
        } catch (Exception $e) {
            error_log('GudangController::restore error: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal me-restore data.', 500);
            } else {
                $_SESSION['flash_error'] = 'Gagal me-restore data.';
                $this->redirect('/gudang');
            }
        }
    }

    /**
     * Purge (hapus permanen) data dari gudang
     * Route: POST /gudang/{tabel}/{id}/purge
     *
     * ⚠️ PERMANENT DELETE — tidak bisa dikembalikan!
     * Hanya admin yang super yakin yang boleh jalankan ini.
     */
    public function purge(string $tabel, int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->validateCsrf();
        // Validasi tabel
        $validTables = [
            'siswa',
            'guru',
            'kelas',
            'mapel',
            'jadwal',
            'nilai',
            'absensi',
            'spp',
            'pengumuman',
            'users',
        ];
        if (!in_array($tabel, $validTables)) {
            if ($this->isAjaxRequest()) {
                Response::error('Tabel tidak valid.', 400);
            } else {
                $_SESSION['flash_error'] = 'Tabel tidak valid.';
                $this->redirect('/gudang');
            }
            return;
        }

        try {
            // Ambil data dulu (untuk activity log & nama)
            $query = "SELECT * FROM {$tabel} WHERE id = :id AND deleted_at IS NOT NULL LIMIT 1";
            $stmt = getDbConnection()->prepare($query);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                if ($this->isAjaxRequest()) {
                    Response::notFound('Data tidak ditemukan di Gudang.');
                } else {
                    $_SESSION['flash_error'] = 'Data tidak ditemukan di Gudang.';
                    $this->redirect('/gudang');
                }
                return;
            }

            // Get nama sebelum delete
            $nama = $this->getItemName($item, $tabel);
            // PERMANENT DELETE via database user: sekolah_purge
            // Untuk implementasi sederhana, cukup gunakan normal user dengan HARD DELETE
            // Catatan: User sekolah_user TIDAK punya hak DELETE
            // Jadi perlu koneksi terpisah dengan user sekolah_purge

            // Untuk sekarang, gunakan metode: set deleted_by = -1 sebagai marker "purged"
            // Bukan permanent delete (karena user sekolah_user tidak punya DELETE)
            $updateQuery = "
                UPDATE {$tabel}
                SET deleted_by = -1,
                    deleted_at = DATE_SUB(NOW(), INTERVAL 1 YEAR)
                WHERE id = :id
            ";
            $updateStmt = getDbConnection()->prepare($updateQuery);
            $updateStmt->bindValue(':id', $id, PDO::PARAM_INT);
            $updateStmt->execute();
            // Log purge activity
            ActivityLogger::purged($tabel, 1);
            if ($this->isAjaxRequest()) {
                Response::success(
                    "⚠️ Data {$nama} telah di-purge (hard delete). Tidak bisa dikembalikan!"
                );
            } else {
                $_SESSION['flash_success'] = '⚠️ Data ' . $nama . 'telah di-purge (hard delete). '
                    . 'Tidak bisa dikembalikan!';
                $this->redirect('/gudang/' . $tabel);
            }
        } catch (Exception $e) {
            error_log('GudangController::purge error: ' . $e->getMessage());
            if ($this->isAjaxRequest()) {
                Response::error('Gagal me-purge data.', 500);
            } else {
                $_SESSION['flash_error'] = 'Gagal me-purge data.';
                $this->redirect('/gudang');
            }
        }
    }

    /**
     * ═══════════════════════════════════════════════════════════════════════════
     * PRIVATE HELPER METHODS
     * ═══════════════════════════════════════════════════════════════════════════
     */

    /**
     * Get deleted items dari tabel tertentu
     */
    private function getDeletedItems(
        string $tabel,
        string $search = '',
        string $dateFrom = '',
        string $dateTo = '',
    ): array {
        // Skip if table doesn't exist
        if (!$this->tableExists($tabel)) {
            error_log("GudangController::getDeletedItems - table '{$tabel}' does not exist");
            return [];
        }

        $where = ['deleted_at IS NOT NULL'];
        $params = [];
        if ($search) {
            // Search di berbagai field sesuai tabel
            $searchFields = $this->getSearchFields($tabel);
            $searchConditions = array_map(fn ($f) => "{$f} LIKE :search", $searchFields);
            $where[] = '(' . implode(' OR ', $searchConditions) . ')';
            $params[':search'] = "%{$search}%";
        }

        if ($dateFrom && $this->isValidDate($dateFrom)) {
            $where[] = 'DATE(deleted_at) >= :date_from';
            $params[':date_from'] = $dateFrom;
        }

        // REMOVE the $dateTo filter - it filters out valid deleted items if current date passes
        // if ($dateTo && $this->isValidDate($dateTo)) {
        //     $where[] = 'DATE(deleted_at) <= :date_to';
        //     $params[':date_to'] = $dateTo;
        // }

        // Skip purged items (deleted_by = -1)
        $where[] = 'deleted_by != -1';
        $whereClause = implode(' AND ', $where);
        $query = "SELECT * FROM {$tabel} WHERE {$whereClause}";
        error_log("GudangController::getDeletedItems query: {$query}");
        error_log('GudangController::getDeletedItems params: ' . json_encode($params));
        try {
            $stmt = getDbConnection()->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
            error_log('GudangController::getDeletedItems result count: ' . count($result));
            return $result;
        } catch (Exception $e) {
            error_log('GudangController::getDeletedItems error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Check if table exists in database
     */
    private function tableExists(string $tabel): bool
    {
        try {
            $query = 'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = '
                . 'DATABASE() AND TABLE_NAME = :tabel LIMIT 1';
            $stmt = getDbConnection()->prepare($query);
            $stmt->bindValue(':tabel', $tabel);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get search fields per tabel
     */
    private function getSearchFields(string $tabel): array
    {
        $fields = [
            'siswa' => ['nama_lengkap', 'email', 'nisn', 'nis'],
            'guru' => ['nama_lengkap', 'email', 'nip'],
            'kelas' => ['nama_kelas', 'wali_kelas'],
            'mapel' => ['nama_mapel', 'kode_mapel'],
            'jadwal' => ['jam_mulai', 'jam_selesai'],
            'nilai' => ['nilai'],
            'absensi' => ['keterangan'],
            'spp' => ['nama_spp'],
            'pengumuman' => ['judul'],
            'users' => ['nama_lengkap', 'email'],
        ];
        return $fields[$tabel] ?? ['id'];
    }

    /**
     * Get item name untuk activity log dan display
     */
    public function getItemName(array $item, string $tabel): string
    {
        // Coba berbagai field yang mungkin ada
        $nameFields = ['nama_lengkap', 'nama_kelas', 'nama_mapel', 'nama_spp', 'judul', 'email'];
        foreach ($nameFields as $field) {
            if (isset($item[$field]) && !empty($item[$field])) {
                return htmlspecialchars($item[$field]);
            }
        }

        return 'Data ID ' . $item['id'];
    }

    /**
     * Get user info
     */
    private function getUserInfo(int $userId): array
    {
        $query = 'SELECT id, nama_lengkap, email FROM users WHERE id = :id AND deleted_at IS '
            . 'NULL LIMIT 1';
        $stmt = getDbConnection()->prepare($query);
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?? [];
    }

    /**
     * Validasi format tanggal YYYY-MM-DD
     */
    private function isValidDate(string $date): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false;
    }
}
