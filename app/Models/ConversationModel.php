<?php

/**
 * ConversationModel
 * Model untuk tabel conversations
 */

class ConversationModel extends Model
{
    protected string $table = 'conversations';
    protected string $pk = 'id';
    protected bool $softDelete = true;

    /**
     * Get all conversations untuk user
     */
    public function getUserConversations(int $userId, int $limit = 20, int $offset = 0): array
    {
        $sql = "
            SELECT 
                c.id,
                c.conversation_type,
                c.title,
                c.created_by,
                c.created_at,
                cm.last_read_message_id,
                cm.last_read_at,
                cm.is_muted,
                (SELECT COUNT(*) FROM messages m 
                 WHERE m.conversation_id = c.id 
                 AND m.deleted_at IS NULL
                 AND m.created_at > COALESCE(cm.last_read_at, c.created_at)
                 AND m.sender_id != :uid1) as unread_count,
                (SELECT message_text FROM messages 
                 WHERE conversation_id = c.id 
                 AND deleted_at IS NULL
                 ORDER BY created_at DESC LIMIT 1) as last_message,
                (SELECT created_at FROM messages 
                 WHERE conversation_id = c.id 
                 AND deleted_at IS NULL
                 ORDER BY created_at DESC LIMIT 1) as last_message_at,
                GROUP_CONCAT(
                    CONCAT(u.id, '|', u.nama_lengkap, '|', COALESCE(u.foto, ''))
                    SEPARATOR '||'
                ) as other_members
            FROM conversations c
            JOIN conversation_members cm ON cm.conversation_id = c.id AND cm.deleted_at IS NULL
            LEFT JOIN conversation_members cm2 ON cm2.conversation_id = c.id 
                AND cm2.user_id != :uid2 AND cm2.deleted_at IS NULL AND cm2.left_at IS NULL
            LEFT JOIN users u ON u.id = cm2.user_id
            WHERE cm.user_id = :uid3
            AND cm.left_at IS NULL
            AND c.deleted_at IS NULL
            GROUP BY c.id
            ORDER BY last_message_at DESC, c.created_at DESC
            LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':uid1', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':uid2', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':uid3', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Create 1:1 conversation atau get existing
     */
    public function getOrCreateIndividual(int $userId1, int $userId2): ?array
    {
        // Cek existing
        $existing = $this->pdo->prepare("
            SELECT c.id FROM conversations c
            JOIN conversation_members cm1 ON cm1.conversation_id = c.id
            JOIN conversation_members cm2 ON cm2.conversation_id = c.id
            WHERE c.conversation_type = 'individual'
            AND ((cm1.user_id = :user1a AND cm2.user_id = :user2a) OR
                 (cm1.user_id = :user2b AND cm2.user_id = :user1b))
            AND cm1.deleted_at IS NULL AND cm2.deleted_at IS NULL
            AND c.deleted_at IS NULL
            LIMIT 1
        ");

                $existing->execute(
                    [':user1a' => $userId1,
                    ':user2a' => $userId2,
                    ':user1b' => $userId1,
                    ':user2b' => $userId2],
                );
        $result = $existing->fetch();

        if ($result) {
            return $this->findById($result['id']);
        }

        return null;
    }

    /**
     * Create group conversation
     */
    public function createGroup(int $creatorId, string $title, string $description = ''): ?int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO conversations (conversation_type, title, description,
                created_by, created_at)
            VALUES ('group', :title, :description, :creator_id, NOW())
        ");

        if (
            $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':creator_id' => $creatorId
            ])
        ) {
            return $this->pdo->lastInsertId();
        }

        return null;
    }

    /**
     * Get conversation dengan member details
     */
    public function getWithMembers(int $conversationId): ?array
    {
        $conv = $this->findById($conversationId);
        if (!$conv) {
            return null;
        }

        $memberStmt = $this->pdo->prepare("
            SELECT 
                cm.id as member_id,
                u.id as user_id,
                u.nama_lengkap,
                u.email,
                u.foto,
                u.role,
                cm.role as member_role,
                cm.is_muted,
                cm.joined_at,
                cm.left_at
            FROM conversation_members cm
            JOIN users u ON u.id = cm.user_id
            WHERE cm.conversation_id = :conv_id
            AND cm.deleted_at IS NULL
            ORDER BY cm.joined_at ASC
        ");
        $memberStmt->execute([':conv_id' => $conversationId]);
        $members = $memberStmt->fetchAll();

        $conv['members'] = $members;
        return $conv;
    }

    /**
     * Search conversations
     */
    public function searchByUser(int $userId, string $query, int $limit = 10): array
    {
        $queryLike = '%' . trim($query) . '%';

        $sql = "
            SELECT c.* FROM conversations c
            JOIN conversation_members cm ON cm.conversation_id = c.id
            WHERE cm.user_id = :user_id
            AND cm.deleted_at IS NULL
            AND c.deleted_at IS NULL
            AND (c.title LIKE :query1 OR c.description LIKE :query2)
            LIMIT " . (int)$limit;

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':query1', $queryLike);
        $stmt->bindValue(':query2', $queryLike);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get unread conversation count untuk user
     */
    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT c.id) as total FROM conversations c
            JOIN conversation_members cm ON cm.conversation_id = c.id
            WHERE cm.user_id = :uid1
            AND cm.deleted_at IS NULL
            AND c.deleted_at IS NULL
            AND EXISTS (
                SELECT 1 FROM messages m
                WHERE m.conversation_id = c.id
                AND m.deleted_at IS NULL
                AND m.sender_id != :uid2
                AND m.created_at > COALESCE(cm.last_read_at, c.created_at)
            )
        ");

        $stmt->execute([':uid1' => $userId, ':uid2' => $userId]);
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }
}
