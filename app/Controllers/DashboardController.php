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

        // Load view sesuai role
        $this->view('dashboard/index', $data, ['dashboard']);
    }
}
