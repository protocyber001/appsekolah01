<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * SMSGatewayHelper — SMS & WhatsApp Integration
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani:
 * - Queue SMS/WhatsApp untuk pengiriman
 * - Integrasi dengan provider (Twilio, WhatsApp Business API)
 * - Status tracking & retry logic
 * - OTP & notification messages
 * ═══════════════════════════════════════════════════════════════════════════
 */

class SMSGatewayHelper
{
    private PDO $pdo;
    private const TABLE = 'sms_queue';
    private const MAX_RETRIES = 3;

    // Gateway configs
    private const TWILIO_ACCOUNT_SID = 'TWILIO_ACCOUNT_SID';
    private const TWILIO_AUTH_TOKEN = 'TWILIO_AUTH_TOKEN';
    private const TWILIO_PHONE = 'TWILIO_PHONE';
    private const WHATSAPP_API_KEY = 'WHATSAPP_API_KEY';
    private const WHATSAPP_PHONE = 'WHATSAPP_PHONE';

    public function __construct()
    {
        require_once APP_PATH . '/Config/database.php';
        $this->pdo = getDbConnection();
    }

    /**
     * Queue SMS untuk pengiriman
     *
     * @param string $phoneNumber Nomor tujuan (+62...)
     * @param string $message Isi pesan
     * @param array $options Opsi tambahan
     *
     * @return int|false ID queue atau false
     */
    public function queueSMS(
        string $phoneNumber,
        string $message,
        array $options = []
    ) {
        $stmt = $this->pdo->prepare("
            INSERT INTO " . self::TABLE . " (
                phone_number, user_id,
                message, message_type,
                gateway,
                source_type, source_id
            ) VALUES (
                :phone_number, :user_id,
                :message, :message_type,
                :gateway,
                :source_type, :source_id
            )
        ");

        $result = $stmt->execute([
            ':phone_number' => $phoneNumber,
            ':user_id' => $options['user_id'] ?? null,
            ':message' => $message,
            ':message_type' => $options['message_type'] ?? 'notification',
            ':gateway' => $options['gateway'] ?? 'twilio',
            ':source_type' => $options['source_type'] ?? 'system',
            ':source_id' => $options['source_id'] ?? null,
        ]);

        return $result ? (int)$this->pdo->lastInsertId() : false;
    }

    /**
     * Queue WhatsApp message
     *
     * @param string $phoneNumber Nomor tujuan (+62...)
     * @param string $message Isi pesan
     * @param array $options Opsi
     *
     * @return int|false ID queue
     */
    public function queueWhatsApp(
        string $phoneNumber,
        string $message,
        array $options = []
    ) {
        return $this->queueSMS($phoneNumber, $message, array_merge($options, [
            'gateway' => 'whatsapp_business',
        ]));
    }

    /**
     * Send OTP via SMS
     *
     * @param string $phoneNumber Nomor tujuan
     * @param string $otp OTP code
     * @param string $gateway Gateway (twilio|whatsapp_business)
     *
     * @return int|false Queue ID
     */
    public function sendOTP(string $phoneNumber, string $otp, string $gateway = 'twilio')
    {
        $message = "Kode OTP Anda: $otp. Jangan bagikan kode ini kepada siapa pun.";

        return $this->queueSMS($phoneNumber, $message, [
            'message_type' => 'otp',
            'gateway' => $gateway,
        ]);
    }

    /**
     * Queue bulk SMS to users by role
     *
     * @param array $roles Target roles
     * @param string $message Message
     * @param string $gateway Gateway to use
     *
     * @return int Count SMS queued
     */
    public function queueBulkToRole(
        array $roles,
        string $message,
        string $gateway = 'twilio'
    ): int {
        // Get users by role
        $placeholders = implode(',', array_fill(0, count($roles), '?'));

        $stmt = $this->pdo->prepare("
            SELECT id, phone_number FROM users
            WHERE role IN ($placeholders)
            AND deleted_at IS NULL
            AND phone_number IS NOT NULL
            AND phone_number != ''
        ");

        $stmt->execute($roles);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $count = 0;
        foreach ($users as $user) {
            if (
                $this->queueSMS($user['phone_number'], $message, [
                'user_id' => $user['id'],
                'gateway' => $gateway,
                ])
            ) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Process SMS queue (run via cron/scheduler)
     *
     * @param int $limit Max SMS to send per run
     *
     * @return array Status hasil
     */
    public function processQueue(int $limit = 50): array
    {
        // Get pending SMS
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM " . self::TABLE . "
            WHERE status = 'pending'
            AND attempt_count < :max_retries
            ORDER BY created_at ASC
            LIMIT :limit
        ");

        $stmt->bindValue(':max_retries', self::MAX_RETRIES, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sent = 0;
        $failed = 0;

        foreach ($messages as $sms) {
            if ($this->sendMessage($sms)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'total' => count($messages),
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Send single SMS/WhatsApp message
     *
     * @param array $sms SMS record dari database
     *
     * @return bool Success
     */
    private function sendMessage(array $sms): bool
    {
        try {
            $result = match ($sms['gateway']) {
                'twilio' => $this->sendViaTwilio($sms),
                'whatsapp_business' => $this->sendViaWhatsApp($sms),
                default => false,
            };

            if ($result) {
                $this->markAsSent($sms['id'], $result);
                return true;
            } else {
                $this->markAsFailed($sms['id'], 'Gateway response failed');
                return false;
            }
        } catch (Exception $e) {
            $this->markAsFailed($sms['id'], $e->getMessage());
            return false;
        }
    }

    /**
     * Load settings dari database dengan fallback ke environment variables
     *
     * @return array Settings array
     */
    private function getSettings(): array
    {
        try {
            require_once APP_PATH . '/Models/PengaturanModel.php';
            $allSettings = PengaturanModel::getCached();

            $defaults = [
                'twilio_account_sid' => getenv(self::TWILIO_ACCOUNT_SID) ?: '',
                'twilio_auth_token' => getenv(self::TWILIO_AUTH_TOKEN) ?: '',
                'twilio_phone' => getenv(self::TWILIO_PHONE) ?: '',
                'whatsapp_api_key' => getenv(self::WHATSAPP_API_KEY) ?: '',
                'whatsapp_phone' => getenv(self::WHATSAPP_PHONE) ?: '',
                'sms_gateway' => 'twilio',
            ];

            $result = [];
            foreach ($defaults as $key => $defaultValue) {
                $result[$key] = $allSettings[$key] ?? $defaultValue;
            }

            return $result;
        } catch (Exception $e) {
            // Fallback if DB access fails
            return [
                'twilio_account_sid' => getenv(self::TWILIO_ACCOUNT_SID) ?: '',
                'twilio_auth_token' => getenv(self::TWILIO_AUTH_TOKEN) ?: '',
                'twilio_phone' => getenv(self::TWILIO_PHONE) ?: '',
                'whatsapp_api_key' => getenv(self::WHATSAPP_API_KEY) ?: '',
                'whatsapp_phone' => getenv(self::WHATSAPP_PHONE) ?: '',
                'sms_gateway' => 'twilio',
            ];
        }
    }

    /**
     * Send via Twilio API
     *
     * @param array $sms SMS record
     *
     * @return string|false External ID atau false
     */
    private function sendViaTwilio(array $sms)
    {
        // Load settings dari DB, fallback ke env vars
        $settings = $this->getSettings();

        $accountSid = $settings['twilio_account_sid'] ?? null;
        $authToken = $settings['twilio_auth_token'] ?? null;
        $fromNumber = $settings['twilio_phone'] ?? null;

        if (!$accountSid || !$authToken || !$fromNumber) {
            throw new Exception('Twilio credentials not configured');
        }

        $url = "https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json";

        $postData = [
            'From' => $fromNumber,
            'To' => $sms['phone_number'],
            'Body' => $sms['message'],
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_USERPWD, "$accountSid:$authToken");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode < 200 || $httpCode >= 300) {
            return false;
        }

        $json = json_decode($response, true);
        return $json['sid'] ?? false;
    }

    /**
     * Send via WhatsApp Business API
     *
     * @param array $sms SMS record (untuk WhatsApp)
     *
     * @return string|false External ID atau false
     */
    private function sendViaWhatsApp(array $sms)
    {
        // Load settings dari DB, fallback ke env vars
        $settings = $this->getSettings();

        $apiKey = $settings['whatsapp_api_key'] ?? null;
        $fromPhone = $settings['whatsapp_phone'] ?? null;

        if (!$apiKey || !$fromPhone) {
            throw new Exception('WhatsApp credentials not configured');
        }

        // Format: https://api.whatsapp.com/send?phone={phone}&text={text}
        // Atau gunakan Cloud API jika tersedia
        // Untuk demo, kita gunakan placeholder

        $url = "https://graph.instagram.com/v18.0/{$fromPhone}/messages";

        $payload = json_encode([
            'messaging_product' => 'whatsapp',
            'to' => $sms['phone_number'],
            'type' => 'text',
            'text' => [
                'preview_url' => true,
                'body' => $sms['message'],
            ],
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode < 200 || $httpCode >= 300) {
            return false;
        }

        $json = json_decode($response, true);
        return $json['messages'][0]['id'] ?? false;
    }

    /**
     * Mark SMS as sent
     *
     * @param int $smsId SMS ID
     * @param string $externalId External ID dari provider
     *
     * @return bool Success
     */
    private function markAsSent(int $smsId, string $externalId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE " . self::TABLE . "
            SET status = 'sent',
                external_id = :external_id,
                sent_at = NOW(),
                attempt_count = attempt_count + 1
            WHERE id = :id
        ");

        return $stmt->execute([
            ':id' => $smsId,
            ':external_id' => $externalId,
        ]);
    }

    /**
     * Mark SMS as failed
     *
     * @param int $smsId SMS ID
     * @param string $error Error message
     *
     * @return bool Success
     */
    private function markAsFailed(int $smsId, string $error): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE " . self::TABLE . "
            SET status = 'failed',
                last_error = :error,
                attempt_count = attempt_count + 1
            WHERE id = :id
        ");

        return $stmt->execute([
            ':id' => $smsId,
            ':error' => substr($error, 0, 255),
        ]);
    }

    /**
     * Get queue status/stats
     *
     * @return array Stats
     */
    public function getQueueStats(): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                gateway,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
            FROM " . self::TABLE . "
            GROUP BY gateway
        ");

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
