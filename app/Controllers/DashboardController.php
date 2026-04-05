<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * DashboardController — Halaman Dashboard
 * ═══════════════════════════════════════════════════════════════════════════
 * Dashboard berbeda untuk setiap role:
 * - Admin: statistik lengkap (siswa, guru, absensi, SPP)
 * - Guru: jadwal mengajar, absensi kelas, nilai
 * - Siswa: jadwal pelajaran, nilai, absensi sendiri
 * - Ortu: data anak, nilai anak, tagihan SPP
 * ═══════════════════════════════════════════════════════════════════════════
*/

class DashboardController extends Controller
{
    /**
     * Tampilkan dashboard sesuai role user
     * Route: GET /dashboard
     * Middleware: auth
*/
    public function index(): void
    {
        $user = $this->authUser();
        if (!$user) {
            $this->redirect('/login');
        }

        $role = $user['role'];

        // Calon siswa (PPDB) punya dashboard sendiri
        if ($role === 'calon_siswa' || !empty($user['is_calon'])) {
            $this->redirect('/ppdb/dashboard');
            return;
        }

        $dashboardModel = new DashboardModel();
        $data = [
            'title' => 'Dashboard',
            'user'  => $user,
        ];
// Get unread messages count for all roles
        require_once APP_PATH . '/Models/ConversationModel.php';
        $conversationModel = new ConversationModel();
        $conversations = $conversationModel->getUserConversations((int)$user['id'], 1000, 0);
        $totalUnread = 0;
        foreach ($conversations as $conv) {
            $totalUnread += (int) ($conv['unread_count'] ?? 0);
        }
        $data['unread_messages'] = $totalUnread;
        switch ($role) {
            case 'admin':
                // Get basic statistics
                $basicStats = $dashboardModel->getAdminDashboard();
                $data = array_merge($data, $basicStats);

                // Get analytics data
                $analytics = $dashboardModel->getAdminAnalytics();
                
                // Get user preferences untuk dashboard analytics
                require_once APP_PATH . '/Models/DashboardPreferencesModel.php';
                $preferencesModel = new DashboardPreferencesModel();
                $preferences = $preferencesModel->getByUserId((int)$user['id']);
                $data['dashboardPreferences'] = $preferences;

                // Merge academic analytics data (selalu ada)
                $data = array_merge($data, [
                    'nilaiPerKelas' => json_encode($analytics['nilaiPerKelas']),
                    'distribusiGrade' => json_encode($analytics['distribusiGrade']),
                    'kehadiranPerKelas' => json_encode($analytics['kehadiranPerKelas']),
                    'trenAbsensi' => json_encode($analytics['trenAbsensi']),
                    'topPerformers' => $analytics['topPerformers'],
                    'bottomPerformers' => $analytics['bottomPerformers'],
                    'sppPerKelas' => json_encode($analytics['sppPerKelas']),
                    'siswaArrears' => $analytics['siswaArrears'],
                    'totalArrears' => $analytics['totalArrears'],
                    'siswaWithHighestArrears' => $analytics['siswaWithHighestArrears'],
                    'siswaWithHighestAbsensi' => $analytics['siswaWithHighestAbsensi'],
                ]);

                // Merge additional analytics based on preferences
                if ($preferences['show_asset_analytics'] ?? 1) {
                    $data['assetAnalytics'] = $analytics['assetAnalytics'] ?? [];
                }
                if ($preferences['show_elearning_analytics'] ?? 1) {
                    $data['elearningAnalytics'] = $analytics['elearningAnalytics'] ?? [];
                }
                if ($preferences['show_forum_analytics'] ?? 1) {
                    $data['forumAnalytics'] = $analytics['forumAnalytics'] ?? [];
                }
                if ($preferences['show_gc_analytics'] ?? 1) {
                    $data['googleClassroomAnalytics'] = $analytics['googleClassroomAnalytics'] ?? [];
                }
                if ($preferences['show_activity_analytics'] ?? 1) {
                    $data['accountActivityAnalytics'] = $analytics['accountActivityAnalytics'] ?? [];
                }

                break;
            case 'guru':
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         $guruData = $dashboardModel->getGuruDashboard((int)$user['id']);
                $data = array_merge($data, $guruData);

                break;
            case 'siswa':
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         $siswaData = $dashboardModel->getSiswaDashboard((int)$user['id']);
                $data = array_merge($data, $siswaData);

                break;
            case 'ortu':
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         $ortuData = $dashboardModel->getOrtuDashboard((int)$user['id']);
                $data = array_merge($data, $ortuData);

                break;
        }

        // Load view sesuai role — dashboard-charts dibaca setelah Chart.js (CDN ada di view)
        // Tambah dashboard-preferences module untuk admin
        $scripts = ['dashboard', 'dashboard-charts'];
        if ($role === 'admin') {
            $scripts[] = 'dashboard-preferences';
        }
        $this->view('dashboard/index', $data, $scripts);
    }

    /**
     * API: Statistik real-time untuk auto-refresh dashboard
     * Route: GET /api/dashboard/stats
     * Middleware: auth, role:admin
     */
    public function apiStats(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        $dashboardModel = new DashboardModel();
        $stats = $dashboardModel->getAdminDashboard();

        Response::json([
            'success' => true,
            'data' => [
                'total_siswa'    => (int)($stats['total_siswa'] ?? 0),
                'total_guru'     => (int)($stats['total_guru'] ?? 0),
                'total_kelas'    => (int)($stats['total_kelas'] ?? 0),
                'hadir_hari_ini' => (int)($stats['siswa_hadir_hari_ini'] ?? 0),
                'sakit_hari_ini' => (int)($stats['siswa_sakit_hari_ini'] ?? 0),
                'izin_hari_ini'  => (int)($stats['siswa_izin_hari_ini'] ?? 0),
                'alpa_hari_ini'  => (int)($stats['siswa_alpa_hari_ini'] ?? 0),
            ]
        ]);
    }

    /**
     * Tampilkan broadcast monitoring dashboard (khusus admin & guru)
     * Route: GET /dashboard/broadcast
     */
    public function broadcast(): void
    {
        $user = $this->authUser();
        if (!$user) {
            $this->redirect('/login');
        }

        // Check authorization: only admin and guru can view broadcast dashboard
        if (!in_array($user['role'], ['admin', 'guru'])) {
            http_response_code(403);
            $this->view('error/403', ['title' => 'Forbidden']);
            return;
        }

        require_once APP_PATH . '/Models/BroadcastAuditLog.php';
        require_once APP_PATH . '/Models/UserModel.php';
        
        $auditLog = new BroadcastAuditLog();
        $userModel = new UserModel();

        // Get date range from query params (default: 30 days)
        $days = (int) ($_GET['days'] ?? 30);
        $search = $_GET['search'] ?? '';

        // Get logs sesuai role
        $logs = [];
        if ($user['role'] === 'admin') {
            $logs = $auditLog->getLogs(days: $days, limit: 1000);
        } else {
            // Guru hanya lihat broadcast mereka sendiri
            $logs = $auditLog->getLogs(userId: (int) $user['id'], days: $days, limit: 1000);
        }

        // Get statistics
        $stats = $auditLog->getStatistics(days: $days);

        // Build summary cards
        $summaryCards = [
            'total_broadcast' => 0,
            'pending_emails' => 0,
            'group_messages' => 0,
            'failed_delivery' => 0,
        ];

        foreach ($logs as $log) {
            if ($log['broadcast_type'] === 'pengumuman' && $log['action'] === 'publish') {
                $summaryCards['total_broadcast']++;
            }
            if ($log['broadcast_type'] === 'email' && $log['delivery_status'] === 'queued') {
                $summaryCards['pending_emails']++;
            }
            if ($log['broadcast_type'] === 'group_message' && $log['action'] === 'send') {
                $summaryCards['group_messages']++;
            }
            if ($log['delivery_status'] === 'failed') {
                $summaryCards['failed_delivery']++;
            }
        }

        // Enrich logs dengan user info
        $enrichedLogs = [];
        foreach (array_slice($logs, 0, 50) as $log) {
            if (!empty($log['user_id'])) {
                $logUser = $userModel->findById((int) $log['user_id']);
                $log['user_name'] = $logUser ? $logUser['nama_lengkap'] : 'Unknown';
            } else {
                $log['user_name'] = 'System';
            }
            $enrichedLogs[] = $log;
        }

        $data = [
            'title' => 'Monitoring Broadcast',
            'user' => $user,
            'days' => $days,
            'summary' => $summaryCards,
            'logs' => $enrichedLogs,
            'stats' => $stats,
            'total_logs' => count($logs),
            'extraScripts' => [
                'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js',
            ],
        ];

        $this->view('dashboard/broadcast-overview', $data, ['broadcast-dashboard']);
    }

    /**
     * AJAX API untuk broadcast statistics (untuk charts)
     * Route: GET /api/dashboard/broadcast-stats
     */
    public function apiBroadcastStats(): void
    {
        $user = $this->authUser();
        if (!$user || !in_array($user['role'], ['admin', 'guru'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        require_once APP_PATH . '/Models/BroadcastAuditLog.php';
        $auditLog = new BroadcastAuditLog();

        $days = (int) ($_GET['days'] ?? 30);
        
        // Get stats
        $stats = $auditLog->getStatistics(days: $days);

        // Build chart data
        $chartByType = [];
        $chartByAction = [];
        $userActivity = [];

        foreach ($stats as $stat) {
            $type = $stat['broadcast_type'] ?? 'unknown';
            $action = $stat['action'] ?? 'unknown';
            $count = $stat['count'] ?? 0;

            // Build by type
            if (!isset($chartByType[$type])) {
                $chartByType[$type] = 0;
            }
            $chartByType[$type] += $count;

            // Build by action
            $key = "{$type}/{$action}";
            $chartByAction[$key] = $count;
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'by_type' => $chartByType,
                'by_action' => $chartByAction,
                'stats' => $stats,
            ]
        ]);
    }

    /**
     * AJAX API untuk get/update dashboard preferences
     * Route: POST /api/dashboard/preferences
     * Middleware: auth, role:admin
     */
    public function apiPreferences(): void
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'admin') {
            http_response_code(403);
            Response::json(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        // Handle different request methods
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            // Get preferences
            require_once APP_PATH . '/Models/DashboardPreferencesModel.php';
            $preferencesModel = new DashboardPreferencesModel();
            $preferences = $preferencesModel->getByUserId((int)$user['id']);

            Response::json([
                'success' => true,
                'data' => $preferences
            ]);
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Update preferences
            $data = json_decode(file_get_contents('php://input'), true);

            require_once APP_PATH . '/Models/DashboardPreferencesModel.php';
            $preferencesModel = new DashboardPreferencesModel();
            
            $result = $preferencesModel->updatePreferences((int)$user['id'], $data);

            Response::json([
                'success' => $result,
                'message' => $result ? 'Preferences updated successfully' : 'Failed to update preferences'
            ]);
        } else {
            http_response_code(405);
            Response::json(['success' => false, 'message' => 'Method not allowed']);
        }
    }

    /**
     * AJAX API untuk get analytics data berdasarkan preferences
     * Route: GET /api/dashboard/analytics
     * Middleware: auth, role:admin
     */
    public function apiAnalytics(): void
    {
        $user = $this->authUser();
        if (!$user || $user['role'] !== 'admin') {
            http_response_code(403);
            Response::json(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        // Get which analytics to return (dari query params)
        $type = $_GET['type'] ?? null; // specific type atau null untuk all

        require_once APP_PATH . '/Models/DashboardModel.php';
        require_once APP_PATH . '/Models/DashboardPreferencesModel.php';
        
        $dashboardModel = new DashboardModel();
        $preferencesModel = new DashboardPreferencesModel();
        
        $preferences = $preferencesModel->getByUserId((int)$user['id']);
        $analytics = $dashboardModel->getAdminAnalytics();

        $result = [];

        // Return based on preferences only
        if (!$type || $type === 'asset') {
            if ($preferences['show_asset_analytics'] ?? 1) {
                $result['assetAnalytics'] = $analytics['assetAnalytics'] ?? [];
            }
        }
        if (!$type || $type === 'elearning') {
            if ($preferences['show_elearning_analytics'] ?? 1) {
                $result['elearningAnalytics'] = $analytics['elearningAnalytics'] ?? [];
            }
        }
        if (!$type || $type === 'forum') {
            if ($preferences['show_forum_analytics'] ?? 1) {
                $result['forumAnalytics'] = $analytics['forumAnalytics'] ?? [];
            }
        }
        if (!$type || $type === 'gc') {
            if ($preferences['show_gc_analytics'] ?? 1) {
                $result['googleClassroomAnalytics'] = $analytics['googleClassroomAnalytics'] ?? [];
            }
        }
        if (!$type || $type === 'activity') {
            if ($preferences['show_activity_analytics'] ?? 1) {
                $result['accountActivityAnalytics'] = $analytics['accountActivityAnalytics'] ?? [];
            }
        }

        Response::json([
            'success' => true,
            'data' => $result
        ]);
    }
}
