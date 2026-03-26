<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * NotificationModel — User Notifications Management
 * ═══════════════════════════════════════════════════════════════════════════
 * Handle notifications for forum, comments, and replies
 * ═══════════════════════════════════════════════════════════════════════════
*/

class NotificationModel extends Model
{
    protected string $table = 'notifications';

    /**
     * Get unread notifications for a user (newest first)
     */
    public function getUnreadByUser(int $userId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare("
            SELECT n.*,
                   u_creator.nama_lengkap as creator_name,
                   f.judul as forum_judul
            FROM notifications n
            LEFT JOIN users u_creator ON n.created_by = u_creator.id
            LEFT JOIN forum_diskusi f ON n.forum_id = f.id
            WHERE n.user_id = :user_id AND n.read_at IS NULL
            ORDER BY n.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all notifications for a user
     */
    public function getByUser(int $userId, int $limit = 100): array
    {
        $stmt = $this->pdo->prepare("
            SELECT n.*,
                   u_creator.nama_lengkap as creator_name,
                   f.judul as forum_judul
            FROM notifications n
            LEFT JOIN users u_creator ON n.created_by = u_creator.id
            LEFT JOIN forum_diskusi f ON n.forum_id = f.id
            WHERE n.user_id = :user_id
            ORDER BY n.created_at DESC, n.read_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create a notification
     */
    public function create(array $data): int
    {
        $columns = ['user_id', 'type', 'title', 'message', 'created_by'];
        $placeholders = [':user_id', ':type', ':title', ':message', ':created_by'];
        $values = [
            ':user_id' => $data['user_id'],
            ':type' => $data['type'],
            ':title' => $data['title'],
            ':message' => $data['message'] ?? null,
            ':created_by' => $data['created_by'] ?? $_SESSION['user']['id'] ?? 0
        ];

        // Optional fields
        if (!empty($data['forum_id'])) {
            $columns[] = 'forum_id';
            $placeholders[] = ':forum_id';
            $values[':forum_id'] = $data['forum_id'];
        }
        if (!empty($data['comment_id'])) {
            $columns[] = 'comment_id';
            $placeholders[] = ':comment_id';
            $values[':comment_id'] = $data['comment_id'];
        }

        $sql = "INSERT INTO notifications (" . implode(', ', $columns) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute($values);
        return $result ? (int)$this->pdo->lastInsertId() : 0;
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE notifications 
            SET read_at = NOW() 
            WHERE id = :id AND read_at IS NULL
        ");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Mark all notifications as read for a user
     */
    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE notifications 
            SET read_at = NOW() 
            WHERE user_id = :user_id AND read_at IS NULL
        ");
        return $stmt->execute([':user_id' => $userId]);
    }

    /**
     * Count unread notifications for a user
     */
    public function countUnread(int $userId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE user_id = :user_id AND read_at IS NULL
        ");
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($result['count'] ?? 0);
    }

    /**
     * Delete old notifications (older than X days)
     */
    public function deleteOld(int $days = 30): bool
    {
        $sql = "DELETE FROM notifications 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':days' => $days]);
    }
}
