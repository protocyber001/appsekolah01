<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Activity Log Controller — Audit Trail Dashboard & Reports
 * ═══════════════════════════════════════════════════════════════════════════
 *
 * Controller ini menampilkan semua aktivitas user dalam sistem:
 * - View activity log dengan filter & search
 * - Lihat detail perubahan data (before/after)
 * - Export activity log ke CSV/Excel
 * - Analytics: aktivitas per user, per modul, per aksi
 *
 * Routes:
 *   GET  /activity-log                     → list semua aktivitas
 *   GET  /activity-log/user/{userId}       → aktivitas per user
 *   GET  /activity-log/modul/{modul}       → aktivitas per modul
 *   GET  /activity-log/{id}                → detail aktivitas
 *   GET  /activity-log/export              → export CSV
 *   GET  /activity-log/stats               → statistik aktivitas
 *
 * Middleware: auth (semua route)
 * Role: admin, tugas (TU) — hanya bisa lihat
 *
 * ═══════════════════════════════════════════════════════════════════════════
 */

require_once APP_PATH . '/Core/Controller.php';
require_once APP_PATH . '/Helpers/ActivityLogger.php';
class ActivityLogController extends Controller
{
    private $pdo;
    private $page = 1;
    private $perPage = 50;
    public function __construct()
    {
        $this->pdo = getDbConnection();
    }

    /**
     * ═══════════════════════════════════════════════════════════════════════════
     * PUBLIC METHODS
     * ═══════════════════════════════════════════════════════════════════════════
     */

    /**
     * List semua activity log dengan filter & search
     * Route: GET /activity-log
     * Query params:
     *   - aksi: login, logout, create, update, soft_delete, restore, export, purge
     *   - modul: siswa, guru, nilai, absensi, spp, dsb
     *   - user_id: filter by user
     *   - date_from: YYYY-MM-DD
     *   - date_to: YYYY-MM-DD
     *   - search: cari di keterangan & record_id
     *   - page: halaman (default 1)
     *   - per_page: item per halaman (default 50, max 500)
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'tugas');
        // Ambil filter dari query params
        $aksi = $this->getQuery('aksi', '');
        $modul = $this->getQuery('modul', '');
        $userId = (int) ($this->getQuery('user_id', 0));
        $dateFrom = $this->getQuery('date_from', '');
        $dateTo = $this->getQuery('date_to', date('Y-m-d'));
        // default hari ini
        $search = trim($this->getQuery('search', ''));
        $this->page = (int) ($this->getQuery('page', 1));
        $this->perPage = min((int) ($this->getQuery('per_page', 50)), 500);
        // Validasi tanggal
        if ($dateFrom && !$this->isValidDate($dateFrom)) {
            $dateFrom = '';
        }
        if ($dateTo && !$this->isValidDate($dateTo)) {
            $dateTo = '';
        }

        // Build query
        $where = ['1=1'];
        $params = [];
        if ($aksi) {
            $where[] = 'al.aksi = :aksi';
            $params[':aksi'] = $aksi;
        }

        if ($modul) {
            $where[] = 'al.modul = :modul';
            $params[':modul'] = $modul;
        }

        if ($userId > 0) {
            $where[] = 'al.user_id = :user_id';
            $params[':user_id'] = $userId;
        }

        if ($dateFrom) {
            $where[] = 'DATE(al.created_at) >= :date_from';
            $params[':date_from'] = $dateFrom;
        }

        if ($dateTo) {
            $where[] = 'DATE(al.created_at) <= :date_to';
            $params[':date_to'] = $dateTo;
        }

        if ($search) {
            $where[] = '(al.keterangan LIKE :search_ket'
                . ' OR CAST(al.record_id AS CHAR) LIKE :search_rid)';
            $params[':search_ket'] = "%{$search}%";
            $params[':search_rid'] = "%{$search}%";
        }

        $whereClause = implode(' AND ', $where);
        // Count total
        $countQuery = "SELECT COUNT(*) as total FROM activity_log al WHERE {$whereClause}";
        $stmt = $this->pdo->prepare($countQuery);
        $stmt->execute($params);
        $countResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = $countResult['total'] ?? 0;
        // Paginate
        $totalPages = ceil($total / $this->perPage);
        if ($this->page > $totalPages && $totalPages > 0) {
            $this->page = $totalPages;
        }
        if ($this->page < 1) {
            $this->page = 1;
        }

        $offset = ($this->page - 1) * $this->perPage;
        // Fetch data
        $query = "
            SELECT al.*, u.nama_lengkap as user_name, u.email as user_email
            FROM activity_log al
            LEFT JOIN users u ON u.id = al.user_id
            WHERE {$whereClause}
            ORDER BY al.created_at DESC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $this->pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $this->perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
        // Parse JSON fields untuk display
        foreach ($logs as &$log) {
            if ($log['data_lama']) {
                $log['data_lama_arr'] = json_decode($log['data_lama'], true);
            }
            if ($log['data_baru']) {
                $log['data_baru_arr'] = json_decode($log['data_baru'], true);
            }
        }

        // Ambil daftar modul & aksi untuk dropdown filter
        $modulList = $this->getModuleList();
        $aksiList = [
            'login',
            'logout',
            'create',
            'update',
            'soft_delete',
            'restore',
            'export',
            'purge',
            'user_created',
            'user_updated',
            'user_deleted',
            'user_status_changed',
            'user_password_reset',
            'login_locked',
            'login_blocked_locked',
            'qr_cleanup',
            'impersonate_start',
            'impersonate_end',
        ];
        $this->view('activity-log/index', [
            'title' => 'Activity Log — Audit Trail',
            'logs' => $logs,
            'total' => $total,
            'page' => $this->page,
            'per_page' => $this->perPage,
            'total_pages' => $totalPages,
            'filters' => compact('aksi', 'modul', 'userId', 'dateFrom', 'dateTo', 'search'),
            'modulList' => $modulList,
            'aksiList' => $aksiList,
            'breadcrumbs' => [
                ['label' => 'Activity Log', 'url' => null],
            ],
        ], ['activity-log']);
    }

    /**
     * Detail aktivitas tertentu dengan before/after data
     * Route: GET /activity-log/{id}
     */
    public function show(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'tugas');
        $query = '
            SELECT al.*, u.nama_lengkap as user_name, u.email as user_email
            FROM activity_log al
            LEFT JOIN users u ON u.id = al.user_id
            WHERE al.id = :id
        ';
        $stmt = $this->pdo->prepare($query);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $log = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$log) {
            $_SESSION['flash_error'] = 'Activity log tidak ditemukan.';
            $this->redirect('/activity-log');
        }

        // Parse JSON
        $log['data_lama_arr'] = $log['data_lama'] ? json_decode($log['data_lama'], true) : [];
        $log['data_baru_arr'] = $log['data_baru'] ? json_decode($log['data_baru'], true) : [];
        $this->view('activity-log/show', [
            'title' => 'Detail Activity — ' . $log['aksi'],
            'log' => $log,
            'breadcrumbs' => [
                ['label' => 'Activity Log', 'url' => url('/activity-log')],
                ['label' => 'Detail Aktivitas', 'url' => null],
            ],
        ]);
    }

    /**
     * Aktivitas per user
     * Route: GET /activity-log/user/{userId}
     */
    public function byUser(int $userId): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'tugas');
        // Ambil user
        $userQuery = 'SELECT * FROM users WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($userQuery);
        $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            $_SESSION['flash_error'] = 'User tidak ditemukan.';
            $this->redirect('/activity-log');
        }

        // Redirect ke index dengan filter user_id
        $this->redirect("/activity-log?user_id={$userId}");
    }

    /**
     * Aktivitas per modul
     * Route: GET /activity-log/modul/{modul}
     */
    public function byModul(string $modul): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'tugas');
        // Redirect ke index dengan filter modul
        $this->redirect('/activity-log?modul=' . urlencode($modul));
    }

    /**
     * Export activity log ke CSV
     * Route: GET /activity-log/export
     */
    public function export(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'tugas');
        // Ambil filter dari query params (sama seperti index)
        $aksi = $this->getQuery('aksi', '');
        $modul = $this->getQuery('modul', '');
        $userId = (int) ($this->getQuery('user_id', 0));
        $dateFrom = $this->getQuery('date_from', '');
        $dateTo = $this->getQuery('date_to', date('Y-m-d'));
        $search = trim($this->getQuery('search', ''));
        // Build query (sama seperti index, tanpa limit)
        $where = ['1=1'];
        $params = [];
        if ($aksi) {
            $where[] = 'al.aksi = :aksi';
            $params[':aksi'] = $aksi;
        }
        if ($modul) {
            $where[] = 'al.modul = :modul';
            $params[':modul'] = $modul;
        }
        if ($userId > 0) {
            $where[] = 'al.user_id = :user_id';
            $params[':user_id'] = $userId;
        }
        if ($dateFrom && $this->isValidDate($dateFrom)) {
            $where[] = 'DATE(al.created_at) >= :date_from';
            $params[':date_from'] = $dateFrom;
        }
        if ($dateTo && $this->isValidDate($dateTo)) {
            $where[] = 'DATE(al.created_at) <= :date_to';
            $params[':date_to'] = $dateTo;
        }
        if ($search) {
            $where[] = '(al.keterangan LIKE :search_ket'
                . ' OR CAST(al.record_id AS CHAR) LIKE :search_rid)';
            $params[':search_ket'] = "%{$search}%";
            $params[':search_rid'] = "%{$search}%";
        }

        $whereClause = implode(' AND ', $where);
        // Fetch data (limit 10000 untuk export)
        $query = "
            SELECT al.id, u.nama_lengkap, u.email, al.aksi, al.modul, al.record_id,
                   al.keterangan, al.ip_address, al.created_at
            FROM activity_log al
            LEFT JOIN users u ON u.id = al.user_id
            WHERE {$whereClause}
            ORDER BY al.created_at DESC
            LIMIT 10000
        ";
        $stmt = $this->pdo->prepare($query);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
        // Generate CSV
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="activity-log-'
            . date('Y-m-d-His')
            . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
        // UTF-8 BOM

        // Header
        fputcsv(
            $output,
            ['ID',
            'User',
            'Email',
            'Aksi',
            'Modul',
            'Record ID',
            'Keterangan',
            'IP Address',
            'Waktu'],
        );
        // Data
        foreach ($logs as $log) {
            fputcsv($output, [
                $log['id'],
                $log['nama_lengkap'] ?? '-',
                $log['email'] ?? '-',
                $log['aksi'],
                $log['modul'],
                $log['record_id'] ?? '-',
                $log['keterangan'] ?? '-',
                $log['ip_address'] ?? '-',
                $log['created_at'],
            ]);
        }

        fclose($output);
        exit();
    }

    /**
     * Statistik aktivitas
     * Route: GET /activity-log/stats
     */
    public function stats(): void
    {
        $this->requireAuth();
        $this->requireRole('admin', 'tugas');
        // 1. Total aktivitas per aksi (7 hari terakhir)
        $aksiStats = $this->getAksiStats();
        // 2. Top 10 user paling aktif
        $topUsers = $this->getTopUsers();
        // 3. Aktivitas per modul
        $modulStats = $this->getModulStats();
        // 4. Timeline aktivitas (24 jam terakhir per jam)
        $timeline = $this->getTimeline();
        // 5. Total aktivitas hari ini
        $todayTotal = $this->getTodayStats();
        $this->view('activity-log/stats', [
            'title' => 'Activity Statistics',
            'aksi_stats' => $aksiStats,
            'top_users' => $topUsers,
            'modul_stats' => $modulStats,
            'timeline' => $timeline,
            'today_stats' => $todayTotal,
            'breadcrumbs' => [
                ['label' => 'Activity Log', 'url' => url('/activity-log')],
                ['label' => 'Statistik', 'url' => null],
            ],
        ]);
    }

    /**
     * ═══════════════════════════════════════════════════════════════════════════
     * PRIVATE HELPER METHODS
     * ═══════════════════════════════════════════════════════════════════════════
     */

    /**
     * Get list of modules dari activity_log
     */
    private function getModuleList(): array
    {
        $query = 'SELECT DISTINCT modul FROM activity_log ORDER BY modul';
        $stmt = $this->pdo->query($query);
        $results = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return $results ?? [];
    }

    /**
     * Validasi format tanggal YYYY-MM-DD
     */
    private function isValidDate(string $date): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false;
    }

    /**
     * Statistik aksi (7 hari terakhir)
     */
    private function getAksiStats(): array
    {
        $query = '
            SELECT aksi, COUNT(*) as total
            FROM activity_log
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY aksi
            ORDER BY total DESC
        ';
        $stmt = $this->pdo->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
    }

    /**
     * Top 10 user paling aktif
     */
    private function getTopUsers(): array
    {
        $query = '
            SELECT u.id, u.nama_lengkap, u.email, COUNT(al.id) as total
            FROM activity_log al
            LEFT JOIN users u ON u.id = al.user_id
            WHERE al.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY al.user_id
            ORDER BY total DESC
            LIMIT 10
        ';
        $stmt = $this->pdo->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
    }

    /**
     * Statistik aktivitas per modul
     */
    private function getModulStats(): array
    {
        $query = '
            SELECT modul, COUNT(*) as total
            FROM activity_log
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
            GROUP BY modul
            ORDER BY total DESC
        ';
        $stmt = $this->pdo->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
    }

    /**
     * Timeline aktivitas per jam (24 jam terakhir)
     */
    private function getTimeline(): array
    {
        $query = "
            SELECT DATE_FORMAT(created_at, '%H:00') as jam, COUNT(*) as total
            FROM activity_log
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
            GROUP BY DATE_FORMAT(created_at, '%Y-%m-%d %H')
            ORDER BY jam
        ";
        $stmt = $this->pdo->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
    }

    /**
     * Statistik hari ini
     */
    private function getTodayStats(): array
    {
        $query = '
            SELECT aksi, COUNT(*) as total
            FROM activity_log
            WHERE DATE(created_at) = CURDATE()
            GROUP BY aksi
            ORDER BY aksi
        ';
        $stmt = $this->pdo->query($query);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
        $stats = [
            'login' => 0,
            'logout' => 0,
            'create' => 0,
            'update' => 0,
            'soft_delete' => 0,
            'restore' => 0,
            'export' => 0,
            'purge' => 0,
        ];
        foreach ($results as $row) {
            $stats[$row['aksi']] = $row['total'];
        }

        return $stats;
    }
}
