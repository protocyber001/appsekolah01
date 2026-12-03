<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * EmailBlastService — Email Queue & Batch Processing
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani:
 * - Queue emails untuk pengumuman
 * - Batch processing dengan retry logic
 * - Status tracking (sent, failed, bounced)
 * - Email templating
 * ═══════════════════════════════════════════════════════════════════════════
 */

class EmailBlastService
{
    private PDO $pdo;
    private const TABLE = 'email_queue';
    private const MAX_RETRIES = 3;
    private const BATCH_SIZE = 50;

    public function __construct()
    {
        require_once APP_PATH . '/Config/database.php';
        $this->pdo = getDbConnection();
    }

    /**
     * Queue email untuk dikirim nanti
     *
     * @param string $toEmail Email penerima
     * @param string $subject Subject
     * @param string $body Body email (HTML)
     * @param array $options Opsi tambahan
     *
     * @return int|false ID queue atau false
     */
    public function queue(
        string $toEmail,
        string $subject,
        string $body,
        array $options = []
    ) {
        $stmt = $this->pdo->prepare("
            INSERT INTO " . self::TABLE . " (
                to_email, to_name, user_id,
                subject, body, is_html,
                source_type, source_id
            ) VALUES (
                :to_email, :to_name, :user_id,
                :subject, :body, :is_html,
                :source_type, :source_id
            )
        ");

        $result = $stmt->execute([
            ':to_email' => $toEmail,
            ':to_name' => $options['to_name'] ?? null,
            ':user_id' => $options['user_id'] ?? null,
            ':subject' => $subject,
            ':body' => $body,
            ':is_html' => $options['is_html'] ?? true,
            ':source_type' => $options['source_type'] ?? 'manual',
            ':source_id' => $options['source_id'] ?? null,
        ]);

        return $result ? (int)$this->pdo->lastInsertId() : false;
    }

    /**
     * Queue emails untuk banyak penerima (bulk)
     *
     * @param array $recipients Array of ['email' => '...', 'name' => '...', 'user_id' => ...]
     * @param string $subject Subject
     * @param string $body Body email
     * @param array $options Opsi
     *
     * @return int Count emails yang di-queue
     */
    public function queueBulk(
        array $recipients,
        string $subject,
        string $body,
        array $options = []
    ): int {
        $count = 0;
        foreach ($recipients as $recipient) {
            $result = $this->queue(
                $recipient['email'],
                $subject,
                $body,
                array_merge($options, [
                    'to_name' => $recipient['name'] ?? null,
                    'user_id' => $recipient['user_id'] ?? null,
                ])
            );

            if ($result) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Queue email pengumuman ke target roles
     *
     * @param int $pengumumanId Pengumuman ID
     * @param string $title Judul pengumuman
     * @param string $content Isi pengumuman
     * @param array $targetRoles Roles: ['siswa', 'guru', 'ortu', ...]
     *
     * @return int Count emails queued
     */
    public function queuePengumuman(
        int $pengumumanId,
        string $title,
        string $content,
        array $targetRoles = []
    ): int {
        // Get recipients by role
        $recipients = $this->getRecipientsByRole($targetRoles);

        if (empty($recipients)) {
            return 0;
        }

        // Generate email body dari template
        $body = $this->generatePengumumanEmail($title, $content);

        // Queue untuk setiap recipient
        return $this->queueBulk(
            $recipients,
            "Pengumuman: $title",
            $body,
            [
                'source_type' => 'pengumuman',
                'source_id' => $pengumumanId,
                'is_html' => true,
            ]
        );
    }

    /**
     * Get recipients by role
     *
     * @param array $roles Roles to target
     *
     * @return array Recipients with email, name, user_id
     */
    private function getRecipientsByRole(array $roles): array
    {
        if (empty($roles)) {
            $roles = ['siswa', 'guru', 'ortu'];
        }

        $placeholders = implode(',', array_fill(0, count($roles), '?'));

        $stmt = $this->pdo->prepare("
            SELECT id, email, CONCAT(nama_lengkap) as name
            FROM users
            WHERE role IN ($placeholders)
            AND deleted_at IS NULL
            AND email IS NOT NULL
            AND email != ''
        ");

        $stmt->execute($roles);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Transform untuk queue format
        return array_map(function ($user) {
            return [
                'email' => $user['email'],
                'name' => $user['name'],
                'user_id' => $user['id'],
            ];
        }, $users);
    }

    /**
     * Generate HTML email untuk pengumuman
     *
     * @param string $title Judul
     * @param string $content Isi
     *
     * @return string HTML email
     */
    private function generatePengumumanEmail(string $title, string $content): string
    {
        $schoolName = getenv('SCHOOL_NAME') ?: 'Sistem Manajemen Sekolah';
        $baseUrl = getenv('APP_URL_LAN') ?: (getenv('APP_URL') ?: 'https://192.168.0.100:8903');

        return "
            <html>
            <head>
                <meta charset='UTF-8'>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding:
                        20px; background: #f9f9f9; }
                    .header { background: #007bff; color: white; padding:
                        20px; border-radius: 8px 8px 0 0; }
                    .header h1 { margin: 0; font-size: 24px; }
                    .content { background: white; padding: 20px; }
                    .footer { background: #f0f0f0; padding: 15px; text-align: center;
                        font-size: 12px; color: #666; border-radius: 0 0 8px 8px; }
                    .btn { display: inline-block; padding: 10px 20px; background: #007bff;
                        color: white; text-decoration: none; border-radius: 4px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>📢 Pengumuman</h1>
                        <p style='margin: 5px 0 0;'>$schoolName</p>
                    </div>
                    <div class='content'>
                        <h2>$title</h2>
                        <div>
                            " . nl2br(htmlspecialchars($content)) . "
                        </div>
                        <p style='margin-top: 30px;'>
                            <a href='$baseUrl/pengumuman' class='btn'>Lihat Lengkap</a>
                        </p>
                    </div>
                    <div class='footer'>
                        <p>Email ini dikirim oleh $schoolName. Jangan balas email ini.</p>
                        <p>&copy; " . date('Y') . " $schoolName. Semua hak dilindungi.</p>
                    </div>
                </div>
            </body>
            </html>
        ";
    }

    /**
     * Process email queue (run via cron/scheduler)
     *
     * @param int $limit Max emails to send per run
     *
     * @return array Status hasil processing
     */
    public function processQueue(int $limit = self::BATCH_SIZE): array
    {
        // Get pending emails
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

        $emails = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sent = 0;
        $failed = 0;

        foreach ($emails as $email) {
            if ($this->sendEmail($email)) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'total' => count($emails),
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Load email settings dari database dengan fallback nilai default
     *
     * @return array Settings array
     */
    private function getSettings(): array
    {
        try {
            require_once APP_PATH . '/Models/PengaturanModel.php';
            $allSettings = PengaturanModel::getCached();

            $defaults = [
                'email_from' => 'noreply@sekolah.local',
                'email_from_name' => 'Sistem Sekolah',
                'email_provider' => 'smtp',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_username' => '',
                'smtp_password' => '',
                'smtp_encryption' => 'tls',
            ];

            $result = [];
            foreach ($defaults as $key => $defaultValue) {
                $result[$key] = $allSettings[$key] ?? $defaultValue;
            }

            return $result;
        } catch (Exception $e) {
            // Fallback to defaults if DB access fails
            return [
                'email_from' => 'noreply@sekolah.local',
                'email_from_name' => 'Sistem Sekolah',
                'email_provider' => 'smtp',
                'smtp_host' => 'smtp.gmail.com',
                'smtp_port' => 587,
                'smtp_username' => '',
                'smtp_password' => '',
                'smtp_encryption' => 'tls',
            ];
        }
    }

    /**
     * Send single email
     *
     * @param array $email Email record dari database
     *
     * @return bool Success
     */
    private function sendEmail(array $email): bool
    {
        try {
            // Load settings dari DB
            $settings = $this->getSettings();

            $emailFrom = $settings['email_from'] ?? 'noreply@sekolah.local';
            $emailFromName = $settings['email_from_name'] ?? 'Sistem Sekolah';

            // Prepare headers
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: {$emailFromName} <{$emailFrom}>\r\n";
            $headers .= "Reply-To: {$emailFrom}\r\n";

            // Send email
            $result = mail(
                $email['to_email'],
                $email['subject'],
                $email['body'],
                $headers
            );

            if ($result) {
                // Mark as sent
                $this->markAsSent($email['id']);
                return true;
            } else {
                // Mark as failed
                $this->markAsFailed($email['id'], 'Mail function returned false');
                return false;
            }
        } catch (Exception $e) {
            $this->markAsFailed($email['id'], $e->getMessage());
            return false;
        }
    }

    /**
     * Mark email as sent
     *
     * @param int $emailId Email ID
     *
     * @return bool Success
     */
    private function markAsSent(int $emailId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE " . self::TABLE . "
            SET status = 'sent', sent_at = NOW(), attempt_count = attempt_count + 1
            WHERE id = :id
        ");

        return $stmt->execute([':id' => $emailId]);
    }

    /**
     * Mark email as failed
     *
     * @param int $emailId Email ID
     * @param string $error Error message
     *
     * @return bool Success
     */
    private function markAsFailed(int $emailId, string $error): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE " . self::TABLE . "
            SET status = 'failed',
                last_error = :error,
                attempt_count = attempt_count + 1
            WHERE id = :id
        ");

        return $stmt->execute([
            ':id' => $emailId,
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
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed
            FROM " . self::TABLE . "
        ");

        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total' => 0,
            'pending' => 0,
            'sent' => 0,
            'failed' => 0,
        ];
    }

    /**
     * Get failed emails untuk review
     *
     * @param int $limit Limit results
     *
     * @return array Failed emails
     */
    public function getFailedEmails(int $limit = 20): array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM " . self::TABLE . "
            WHERE status = 'failed'
            ORDER BY created_at DESC
            LIMIT :limit
        ");

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retry failed email
     *
     * @param int $emailId Email ID
     *
     * @return bool Success
     */
    public function retryEmail(int $emailId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM " . self::TABLE . "
            WHERE id = :id
        ");

        $stmt->execute([':id' => $emailId]);
        $email = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$email) {
            return false;
        }

        // Reset status to pending
        $stmt = $this->pdo->prepare("
            UPDATE " . self::TABLE . "
            SET status = 'pending', last_error = NULL, attempt_count = 0
            WHERE id = :id
        ");

        return $stmt->execute([':id' => $emailId]);
    }
}
