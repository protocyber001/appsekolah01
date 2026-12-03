<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * NotificationPreferencesController — Manajemen User Notification Preferences
 * ═══════════════════════════════════════════════════════════════════════════
 * Halaman user untuk manage push notification, email, dan SMS preferences.
 *
 * Routes:
 * - GET  /pengaturan-notifikasi          — Show preferences form
 * - POST /api/pengaturan-notifikasi      — Save preferences
 * ═══════════════════════════════════════════════════════════════════════════
 */
class NotificationPreferencesController extends Controller
{
    private NotificationService $notificationService;

    public function __construct()
    {
        $this->notificationService = new NotificationService();
    }

    /**
     * Show notification preferences form
     * GET /pengaturan-notifikasi
     */
    public function index(): void
    {
        $this->requireAuth();

        $userId = $_SESSION['user']['id'] ?? null;
        $preferences = $this->notificationService->getPreferences($userId);

        // Set default preferences if not exists
        if (empty($preferences)) {
            $preferences = [
                'user_id' => $userId,
                'notify_chat' => true,
                'notify_pengumuman' => true,
                'notify_nilai' => true,
                'notify_absensi' => true,
                'notify_spp' => true,
                'email_chat' => false,
                'email_pengumuman' => false,
                'email_nilai' => false,
                'email_absensi' => false,
                'email_spp' => false,
                'sms_chat' => false,
                'sms_pengumuman' => false,
                'sms_nilai' => false,
                'sms_absensi' => false,
                'sms_spp' => false,
                'batch_email' => false,
                'email_frequency' => 'immediate',
                'quiet_hours_start' => '22:00',
                'quiet_hours_end' => '06:00',
                'quiet_hours_enabled' => false,
            ];
        }

        $this->view('notification-preferences/index', [
            'title' => 'Pengaturan Notifikasi',
            'preferences' => $preferences,
            'notifTypes' => [
                'chat' => 'Pesan Chat',
                'pengumuman' => 'Pengumuman',
                'nilai' => 'Nilai & Raport',
                'absensi' => 'Absensi',
                'spp' => 'SPP & Pembayaran',
            ],
            'freqOptions' => [
                'immediate' => 'Langsung',
                'daily' => 'Setiap Hari',
                'weekly' => 'Setiap Minggu',
            ],
        ]);
    }

    /**
     * Save notification preferences (AJAX)
     * POST /api/pengaturan-notifikasi
     */
    public function store(): void
    {
        $this->requireAuth();
        $this->requirePost();
        $this->validateCsrf();

        $userId = $_SESSION['user']['id'] ?? null;
        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        // Validate data
        $errors = [];

        // Build preferences array from submitted data
        $preferences = [
            'user_id' => $userId,
            'notify_chat' => (bool) ($data['notify_chat'] ?? false),
            'notify_pengumuman' => (bool) ($data['notify_pengumuman'] ?? false),
            'notify_nilai' => (bool) ($data['notify_nilai'] ?? false),
            'notify_absensi' => (bool) ($data['notify_absensi'] ?? false),
            'notify_spp' => (bool) ($data['notify_spp'] ?? false),
            'email_chat' => (bool) ($data['email_chat'] ?? false),
            'email_pengumuman' => (bool) ($data['email_pengumuman'] ?? false),
            'email_nilai' => (bool) ($data['email_nilai'] ?? false),
            'email_absensi' => (bool) ($data['email_absensi'] ?? false),
            'email_spp' => (bool) ($data['email_spp'] ?? false),
            'sms_chat' => (bool) ($data['sms_chat'] ?? false),
            'sms_pengumuman' => (bool) ($data['sms_pengumuman'] ?? false),
            'sms_nilai' => (bool) ($data['sms_nilai'] ?? false),
            'sms_absensi' => (bool) ($data['sms_absensi'] ?? false),
            'sms_spp' => (bool) ($data['sms_spp'] ?? false),
            'batch_email' => (bool) ($data['batch_email'] ?? false),
            'email_frequency' => $data['email_frequency'] ?? 'immediate',
            'quiet_hours_start' => $data['quiet_hours_start'] ?? '22:00',
            'quiet_hours_end' => $data['quiet_hours_end'] ?? '06:00',
            'quiet_hours_enabled' => (bool) ($data['quiet_hours_enabled'] ?? false),
        ];

        // Validate email frequency
        if (!in_array($preferences['email_frequency'], ['immediate', 'daily', 'weekly'])) {
            $preferences['email_frequency'] = 'immediate';
        }

        if (empty($errors)) {
            try {
                $this->notificationService->updatePreferences($userId, $preferences);
                Response::json([
                    'success' => true,
                    'message' => 'Pengaturan notifikasi berhasil disimpan',
                ]);
            } catch (Exception $e) {
                Response::error('Gagal menyimpan pengaturan: ' . $e->getMessage(), 500);
            }
        } else {
            Response::error('Validasi gagal', 422, $errors);
        }
    }
}
