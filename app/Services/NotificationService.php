<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * NotificationService — In-app Push Notifications
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani:
 * - Membuat in-app notifications
 * - Tracking read status
 * - User preferences
 * - Triggering dari berbagai event (chat, pengumuman, etc)
 * ═══════════════════════════════════════════════════════════════════════════
 */
class NotificationService
{
    private PDO $pdo;
    private const TABLE = 'notifications';
    private const PREFS_TABLE = 'notification_preferences';

    public function __construct()
    {
        require_once APP_PATH . '/Config/database.php';
        $this->pdo = getDbConnection();
    }

    /**
     * Notify user dengan push notification
     *
     * @param int $userId User yang menerima notif
     * @param string $title Judul notif
     * @param string $message Isi pesan
     * @param string $sourceType Tipe sumber (chat, pengumuman, etc)
     * @param int|null $sourceId ID dari sumber
     * @param array $options Opsi tambahan
     *
     * @return int|false ID notif atau false
     */
    public function notify(
        int $userId,
        string $title,
        string $message,
        string $sourceType = 'system',
        ?int $sourceId = null,
        array $options = []
    ) {
        // Check user preference
        if (!$this->isNotificationEnabled($userId, $sourceType)) {
            return false;
        }

        $stmt = $this->pdo->prepare('
            INSERT INTO ' . self::TABLE . ' (
                user_id, title, message, icon,
                source_type, source_id, action_url,
                priority, is_read
            ) VALUES (
                :user_id, :title, :message, :icon,
                :source_type, :source_id, :action_url,
                :priority, FALSE
            )
        ');

        $result = $stmt->execute([
            ':user_id' => $userId,
            ':title' => $title,
            ':message' => $message,
            ':icon' => $options['icon'] ?? null,
            ':source_type' => $sourceType,
            ':source_id' => $sourceId,
            ':action_url' => $options['action_url'] ?? null,
            ':priority' => $options['priority'] ?? 'normal',
        ]);

        return $result ? (int) $this->pdo->lastInsertId() : false;
    }

    /**
     * Notify multiple users (for broadcasts)
     *
     * @param array $userIds User IDs
     * @param string $title Judul
     * @param string $message Pesan
     * @param string $sourceType Tipe sumber
     * @param int|null $sourceId ID sumber
     * @param array $options Opsi
     *
     * @return int Count notifikasi yang dibuat
     */
    public function notifyMultiple(
        array $userIds,
        string $title,
        string $message,
        string $sourceType = 'system',
        ?int $sourceId = null,
        array $options = []
    ): int {
        $count = 0;
        foreach ($userIds as $userId) {
            if ($this->notify($userId, $title, $message, $sourceType, $sourceId, $options)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Notify by role (admin, guru, siswa, ortu)
     *
     * @param string|array $roles Role(s) to notify
     * @param string $title Judul
     * @param string $message Pesan
     * @param string $sourceType Tipe sumber
     * @param int|null $sourceId ID sumber
     * @param array $options Opsi
     *
     * @return int Count notifikasi
     */
    public function notifyByRole(
        $roles,
        string $title,
        string $message,
        string $sourceType = 'system',
        ?int $sourceId = null,
        array $options = []
    ): int {
        $roles = (array) $roles;
        $placeholders = implode(',', array_fill(0, count($roles), '?'));

        $stmt = $this->pdo->prepare("
            SELECT id FROM users
            WHERE role IN ($placeholders)
            AND deleted_at IS NULL
        ");
        $stmt->execute($roles);
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

        return $this->notifyMultiple($users, $title, $message, $sourceType, $sourceId, $options);
    }

    /**
     * Get unread notifications for user
     *
     * @param int $userId User ID
     * @param int $limit Limit results
     *
     * @return array Unread notifications
     */
    public function getUnread(int $userId, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare('
            SELECT *
            FROM ' . self::TABLE . '
            WHERE user_id = :user_id
            AND is_read = FALSE
            AND deleted_at IS NULL
            ORDER BY created_at DESC
            LIMIT :limit
        ');

        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all notifications for user with pagination
     *
     * @param int $userId User ID
     * @param int $page Page number
     * @param int $limit Items per page
     *
     * @return array Notifications
     */
    public function getUserNotifications(int $userId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        $stmt = $this->pdo->prepare('
            SELECT *
            FROM ' . self::TABLE . '
            WHERE user_id = :user_id
            AND deleted_at IS NULL
            ORDER BY created_at DESC
            LIMIT :offset, :limit
        ');

        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mark notification as read
     *
     * @param int $notificationId Notification ID
     * @param int $userId User ID (security check)
     *
     * @return bool Success
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE ' . self::TABLE . '
            SET is_read = TRUE, read_at = NOW()
            WHERE id = :id
            AND user_id = :user_id
            AND deleted_at IS NULL
        ');

        return $stmt->execute([
            ':id' => $notificationId,
            ':user_id' => $userId,
        ]);
    }

    /**
     * Mark all as read for user
     *
     * @param int $userId User ID
     *
     * @return bool Success
     */
    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE ' . self::TABLE . '
            SET is_read = TRUE, read_at = NOW()
            WHERE user_id = :user_id
            AND is_read = FALSE
            AND deleted_at IS NULL
        ');

        return $stmt->execute([':user_id' => $userId]);
    }

    /**
     * Get unread count
     *
     * @param int $userId User ID
     *
     * @return int Count
     */
    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as count
            FROM ' . self::TABLE . '
            WHERE user_id = :user_id
            AND is_read = FALSE
            AND deleted_at IS NULL
        ');

        $stmt->execute([':user_id' => $userId]);
        return (int) $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    }

    /**
     * Check if notification type is enabled for user
     *
     * @param int $userId User ID
     * @param string $sourceType Source type (chat, pengumuman, etc)
     *
     * @return bool Enabled or not
     */
    private function isNotificationEnabled(int $userId, string $sourceType): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT notify_chat, notify_pengumuman, notify_nilai,
                   notify_absensi, notify_spp
            FROM ' . self::PREFS_TABLE . '
            WHERE user_id = :user_id
        ');

        $stmt->execute([':user_id' => $userId]);
        $prefs = $stmt->fetch(PDO::FETCH_ASSOC);

        // Default: all enabled
        if (!$prefs) {
            $this->initializePreferences($userId);
            return true;
        }

        $notifyField = 'notify_' . $sourceType;
        return isset($prefs[$notifyField]) && $prefs[$notifyField];
    }

    /**
     * Initialize default preferences for new user
     *
     * @param int $userId User ID
     *
     * @return bool Success
     */
    public function initializePreferences(int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO ' . self::PREFS_TABLE . ' (user_id)
            VALUES (:user_id)
            ON DUPLICATE KEY UPDATE user_id = :user_id
        ');

        return $stmt->execute([':user_id' => $userId]);
    }

    /**
     * Update user notification preferences
     *
     * @param int $userId User ID
     * @param array $preferences Preference updates
     *
     * @return bool Success
     */
    public function updatePreferences(int $userId, array $preferences): bool
    {
        $allowed = [
            'notify_chat', 'notify_pengumuman', 'notify_nilai',
            'notify_absensi', 'notify_spp',
            'email_chat', 'email_pengumuman', 'email_nilai',
            'email_absensi', 'email_spp',
            'sms_chat', 'sms_pengumuman', 'sms_nilai',
            'sms_absensi', 'sms_spp',
            'batch_email', 'email_frequency',
            'quiet_hours_enabled', 'quiet_hours_start', 'quiet_hours_end',
        ];

        $updates = [];
        $params = [':user_id' => $userId];

        foreach ($preferences as $key => $value) {
            if (in_array($key, $allowed)) {
                $updates[] = "$key = :$key";
                $params[":$key"] = $value;
            }
        }

        if (empty($updates)) {
            return false;
        }

        $sql = '
            UPDATE ' . self::PREFS_TABLE . '
            SET ' . implode(', ', $updates) . '
            WHERE user_id = :user_id
        ';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Get user preferences
     *
     * @param int $userId User ID
     *
     * @return array Preferences
     */
    public function getPreferences(int $userId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM ' . self::PREFS_TABLE . '
            WHERE user_id = :user_id
        ');

        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Delete notification (soft delete)
     *
     * @param int $notificationId Notification ID
     * @param int $userId User ID (security check)
     *
     * @return bool Success
     */
    public function delete(int $notificationId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE ' . self::TABLE . '
            SET deleted_at = NOW(), deleted_by = :user_id
            WHERE id = :id
            AND user_id = :user_id
        ');

        return $stmt->execute([
            ':id' => $notificationId,
            ':user_id' => $userId,
        ]);
    }

    /**
     * Delete all notifications for user
     *
     * @param int $userId User ID
     *
     * @return bool Success
     */
    public function deleteAll(int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE ' . self::TABLE . '
            SET deleted_at = NOW(), deleted_by = :user_id
            WHERE user_id = :user_id
            AND deleted_at IS NULL
        ');

        return $stmt->execute([':user_id' => $userId]);
    }
}
