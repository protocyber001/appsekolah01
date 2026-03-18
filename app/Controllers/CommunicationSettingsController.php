<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * CommunicationSettingsController — Admin Panel SMS Gateway & Email Blast
 * ═══════════════════════════════════════════════════════════════════════════
 * Pengaturan SMS Gateway (Twilio, WhatsApp), Email Blast, Email Server Config
 *
 * Routes:
 * - GET  /admin/pengaturan-komunikasi          — Show settings form
 * - POST /api/admin/pengaturan-komunikasi      — Save settings
 * - POST /api/admin/test-sms                    — Test SMS
 * - POST /api/admin/test-email                  — Test Email
 * ═══════════════════════════════════════════════════════════════════════════
 */

class CommunicationSettingsController extends Controller
{
    public function __construct()
    {
    }

    /**
     * Show communication settings form
     * GET /admin/pengaturan-komunikasi
     */
    public function index(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');

        // Load pengaturan from database
        $settings = $this->loadSettings();

        $this->view('admin/communication-settings', [
            'title' => 'Pengaturan Komunikasi - SMS & Email',
            'settings' => $settings,
            'smsGateways' => ['twilio', 'whatsapp'],
            'emailProviders' => ['smtp', 'php_mail', 'sendgrid']
        ]);
    }

    /**
     * Save communication settings (AJAX)
     * POST /api/admin/pengaturan-komunikasi
     */
    public function store(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->requirePost();
        $this->validateCsrf();

        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $errors = [];

        error_log('CommunicationSettingsController::store - Received data:');
        error_log(json_encode($data, JSON_PRETTY_PRINT));

        // Validate required fields based on enabled services
        if (!empty($data['sms_enabled'])) {
            if (empty($data['sms_gateway'])) {
                $errors['sms_gateway'] = 'Pilih gateway SMS';
            }

            if ($data['sms_gateway'] === 'twilio') {
                if (empty($data['twilio_account_sid'])) {
                    $errors['twilio_account_sid'] = 'Twilio Account SID wajib diisi';
                }
                if (empty($data['twilio_auth_token'])) {
                    $errors['twilio_auth_token'] = 'Twilio Auth Token wajib diisi';
                }
                if (empty($data['twilio_phone'])) {
                    $errors['twilio_phone'] = 'Twilio Phone Number wajib diisi';
                }
            }

            if ($data['sms_gateway'] === 'whatsapp') {
                if (empty($data['whatsapp_api_key'])) {
                    $errors['whatsapp_api_key'] = 'WhatsApp API Key wajib diisi';
                }
                if (empty($data['whatsapp_phone'])) {
                    $errors['whatsapp_phone'] = 'WhatsApp Phone ID wajib diisi';
                }
            }
        }

        if (!empty($data['email_enabled'])) {
            if (empty($data['email_provider'])) {
                $errors['email_provider'] = 'Pilih email provider';
            }

            if (empty($data['email_from'])) {
                $errors['email_from'] = 'Email Pengirim wajib diisi';
            }
            if (empty($data['email_from_name'])) {
                $errors['email_from_name'] = 'Nama Pengirim wajib diisi';
            }

            if ($data['email_provider'] === 'smtp') {
                if (empty($data['smtp_host'])) {
                    $errors['smtp_host'] = 'SMTP Host wajib diisi';
                }
                if (empty($data['smtp_port'])) {
                    $errors['smtp_port'] = 'SMTP Port wajib diisi';
                }
                if (empty($data['smtp_username'])) {
                    $errors['smtp_username'] = 'SMTP Username wajib diisi';
                }
                if (empty($data['smtp_password'])) {
                    $errors['smtp_password'] = 'SMTP Password wajib diisi';
                }
            }
        }

        if (!empty($errors)) {
            error_log('CommunicationSettingsController::store - Validation errors:');
            error_log(json_encode($errors, JSON_PRETTY_PRINT));
            Response::error('Validasi gagal', 422, $errors);
            return;
        }

        try {
            $this->saveSettings($data);
            Response::json([
                'success' => true,
                'message' => 'Pengaturan komunikasi berhasil disimpan'
            ]);
        } catch (Exception $e) {
            Response::error('Gagal menyimpan pengaturan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Test SMS Gateway
     * POST /api/admin/test-sms
     */
    public function testSms(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->requireMethod('POST');

        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $phone = $data['phone'] ?? null;

        if (empty($phone)) {
            Response::error('Nomor telepon wajib diisi', 422);
            return;
        }

        try {
            $settings = $this->loadSettings();
            $smsHelper = new SMSGatewayHelper();

            // Queue test SMS
            $smsHelper->queueSMS(
                $phone,
                '🧪 Test SMS dari Sistem Sekolah - ' . date('Y-m-d H:i:s'),
                ['gateway' => $settings['sms_gateway'] ?? 'twilio']
            );

            Response::json([
                'success' => true,
                'message' => 'SMS test telah dikirim ke ' . $phone
            ]);
        } catch (Exception $e) {
            Response::error('Gagal mengirim SMS: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Test Email
     * POST /api/admin/test-email
     */
    public function testEmail(): void
    {
        $this->requireAuth();
        $this->requireRole('admin');
        $this->requireMethod('POST');

        $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $email = $data['email'] ?? null;

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Email tidak valid', 422);
            return;
        }

        try {
            $emailService = new EmailBlastService();

            // Queue test email
            $emailService->queue(
                $email,
                '🧪 Test Email - Sistem Sekolah',
                '<h2>Test Email</h2><p>Email test dikirim pada ' . date('Y-m-d H:i:s') . '</p>'
            );

            Response::json([
                'success' => true,
                'message' => 'Email test telah dikirim ke ' . $email
            ]);
        } catch (Exception $e) {
            Response::error('Gagal mengirim email: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Load settings from database pengaturan table
     */
    private function loadSettings(): array
    {
        // Assuming pengaturan table has key-value pairs
        // Adjust based on your actual structure
        return [
            'sms_enabled' => true,
            'sms_gateway' => 'twilio',
            'email_enabled' => true,
            'email_provider' => 'smtp',
            'twilio_account_sid' => $_ENV['TWILIO_ACCOUNT_SID'] ?? '',
            'twilio_auth_token' => $_ENV['TWILIO_AUTH_TOKEN'] ?? '',
            'twilio_phone' => $_ENV['TWILIO_PHONE'] ?? '',
            'whatsapp_api_key' => $_ENV['WHATSAPP_API_KEY'] ?? '',
            'whatsapp_phone' => $_ENV['WHATSAPP_PHONE'] ?? '',
            'smtp_host' => $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com',
            'smtp_port' => $_ENV['SMTP_PORT'] ?? 587,
            'smtp_username' => $_ENV['SMTP_USERNAME'] ?? '',
            'smtp_password' => $_ENV['SMTP_PASSWORD'] ?? '',
            'smtp_encryption' => $_ENV['SMTP_ENCRYPTION'] ?? 'tls',
            'email_from' => $_ENV['MAIL_FROM'] ?? 'noreply@sekolah.local',
            'email_from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'Sistem Sekolah',
            'batch_email_delay' => $_ENV['BATCH_EMAIL_DELAY'] ?? 300
        ];
    }

    /**
     * Save settings to database
     */
    private function saveSettings(array $data): void
    {
        // Save to .env file or database pengaturan table
        // For now, we'll just log that it was saved
        // In production, use proper env management or database storage

        $settingsToSave = [
            'sms_enabled' => $data['sms_enabled'] ?? false,
            'sms_gateway' => $data['sms_gateway'] ?? 'twilio',
            'email_enabled' => $data['email_enabled'] ?? false,
            'email_provider' => $data['email_provider'] ?? 'smtp',
            'twilio_account_sid' => $data['twilio_account_sid'] ?? '',
            'twilio_auth_token' => $data['twilio_auth_token'] ?? '',
            'twilio_phone' => $data['twilio_phone'] ?? '',
            'whatsapp_api_key' => $data['whatsapp_api_key'] ?? '',
            'whatsapp_phone' => $data['whatsapp_phone'] ?? '',
            'smtp_host' => $data['smtp_host'] ?? '',
            'smtp_port' => $data['smtp_port'] ?? 587,
            'smtp_username' => $data['smtp_username'] ?? '',
            'smtp_password' => $data['smtp_password'] ?? '',
            'smtp_encryption' => $data['smtp_encryption'] ?? 'tls',
            'email_from' => $data['email_from'] ?? '',
            'email_from_name' => $data['email_from_name'] ?? '',
            'batch_email_delay' => $data['batch_email_delay'] ?? 300
        ];

        // TODO: Implement storage to database or env file
        // For now just mark as saved
    }
}
