<?php

/**
 * MessageModel
 * Model untuk tabel messages
 */
class MessageModel extends Model
{
    protected string $table = 'messages';
    protected string $pk = 'id';
    protected bool $softDelete = true;
    /**
     * Get messages dalam conversation dengan pagination
     */
    public function getByConversation(int $conversationId, int $page = 1, int $limit = 30): array
    {
        $offset = ($page - 1) * $limit;
        $sql = '
            SELECT 
                m.id,
                m.sender_id,
                u.nama_lengkap as sender_name,
                COALESCE(s.foto, u.foto) as foto,
                u.role,
                k.nama_kelas as sender_kelas,
                m.message_text,
                m.attachment_path,
                m.attachment_mime_type,
                m.attachment_size,
                m.reply_to_message_id,
                ru.nama_lengkap as reply_sender_name,
                rm.message_text as reply_message_text,
                m.created_at,
                m.edited_at,
                (SELECT COUNT(*) FROM message_reads 
                 WHERE message_id = m.id) as read_by_count
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            LEFT JOIN messages rm ON rm.id = m.reply_to_message_id AND rm.deleted_at IS NULL
            LEFT JOIN users ru ON ru.id = rm.sender_id
            LEFT JOIN siswa s ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON sk.siswa_id = s.id
            LEFT JOIN kelas k ON k.id = sk.kelas_id
            WHERE m.conversation_id = :conv_id
            AND m.deleted_at IS NULL
            AND m.created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)
            ORDER BY m.created_at ASC
            LIMIT ' . (int) $offset . ', ' . (int) $limit;
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':conv_id', $conversationId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get messages since timestamp (untuk polling)
     */
    public function getNewerThan(int $conversationId, string $since): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                m.id,
                m.sender_id,
                u.nama_lengkap as sender_name,
                COALESCE(s.foto, u.foto) as foto,
                u.role,
                k.nama_kelas as sender_kelas,
                m.message_text,
                m.attachment_path,
                m.attachment_mime_type,
                m.attachment_size,
                m.reply_to_message_id,
                ru.nama_lengkap as reply_sender_name,
                rm.message_text as reply_message_text,
                m.created_at,
                m.edited_at,
                (SELECT COUNT(*) FROM message_reads 
                 WHERE message_id = m.id) as read_by_count
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            LEFT JOIN messages rm ON rm.id = m.reply_to_message_id AND rm.deleted_at IS NULL
            LEFT JOIN users ru ON ru.id = rm.sender_id
            LEFT JOIN siswa s ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON sk.siswa_id = s.id
            LEFT JOIN kelas k ON k.id = sk.kelas_id
            WHERE m.conversation_id = :conv_id
            AND m.created_at > :since
            AND m.deleted_at IS NULL
            AND m.created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)
            ORDER BY m.created_at ASC
        ');
        $stmt->execute([
            ':conv_id' => $conversationId,
            ':since' => $since,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Get messages dari date range (untuk loading older messages)
     *
     * @param int $conversationId
     * @param int $daysAgo - mulai dari berapa hari yang lalu (0=hari ini, 1=kemarin, dll)
     * @param int $daysRange - jumlah hari yang ingin di-load (default 1 untuk satu hari spesifik)
     *
     * @return array
     */
    public function getByDateRange(int $conversationId, int $daysAgo, int $daysRange = 1): array
    {
        // Hitung date range
        // Jika daysAgo=0, daysRange=1 → ambil pesan dari hari ini saja
        // Jika daysAgo=1, daysRange=1 → ambil pesan dari kemarin saja
        // Jika daysAgo=4, daysRange=3 → ambil pesan dari 6 hari lalu sampai 4 hari lalu
        $endDay = $daysAgo;
        $startDay = $daysAgo + $daysRange - 1;

        $stmt = $this->pdo->prepare('
            SELECT 
                m.id,
                m.sender_id,
                u.nama_lengkap as sender_name,
                COALESCE(s.foto, u.foto) as foto,
                u.role,
                k.nama_kelas as sender_kelas,
                m.message_text,
                m.attachment_path,
                m.attachment_mime_type,
                m.attachment_size,
                m.reply_to_message_id,
                ru.nama_lengkap as reply_sender_name,
                rm.message_text as reply_message_text,
                m.created_at,
                m.edited_at,
                (SELECT COUNT(*) FROM message_reads 
                 WHERE message_id = m.id) as read_by_count
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            LEFT JOIN messages rm ON rm.id = m.reply_to_message_id AND rm.deleted_at IS NULL
            LEFT JOIN users ru ON ru.id = rm.sender_id
            LEFT JOIN siswa s ON s.user_id = u.id
            LEFT JOIN siswa_kelas sk ON sk.siswa_id = s.id
            LEFT JOIN kelas k ON k.id = sk.kelas_id
            WHERE m.conversation_id = :conv_id
            AND m.deleted_at IS NULL
            AND DATE(m.created_at) >= DATE(DATE_SUB(NOW(), INTERVAL :start_day DAY))
            AND DATE(m.created_at) <= DATE(DATE_SUB(NOW(), INTERVAL :end_day DAY))
            ORDER BY m.created_at ASC
        ');
        $stmt->bindValue(':conv_id', $conversationId, PDO::PARAM_INT);
        $stmt->bindValue(':start_day', $startDay, PDO::PARAM_INT);
        $stmt->bindValue(':end_day', $endDay, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get available dates (last 90 days) dengan jumlah pesan per tanggal
     * Format: ['2026-03-15' => 5, '2026-03-14' => 3, ...]
     */
    public function getAvailableDates(int $conversationId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT 
                DATE(m.created_at) as message_date,
                COUNT(*) as message_count
            FROM messages m
            WHERE m.conversation_id = :conv_id
            AND m.deleted_at IS NULL
            AND m.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
            GROUP BY DATE(m.created_at)
            ORDER BY message_date DESC
        ');
        $stmt->execute([':conv_id' => $conversationId]);

        // Convert to key-value format: date => count
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[$row['message_date']] = (int) $row['message_count'];
        }

        return $result;
    }

    /**
     * Create message baru.
     */
    public function createMessage(
        int $conversationId,
        int $senderId,
        string $messageText,
        ?int $replyToId = null,
        ?string $attachmentPath = null,
        ?string $mimeType = null,
        ?int $fileSize = null
    ): ?int {
        $stmt = $this->pdo->prepare('
            INSERT INTO messages
            (conversation_id, sender_id, message_text, reply_to_message_id,
             attachment_path, attachment_mime_type, attachment_size, created_at)
            VALUES
            (:conv_id, :sender_id, :message, :reply_id, :attach, :mime, :size, NOW())
        ');

        if (
            $stmt->execute([
            ':conv_id' => $conversationId,
            ':sender_id' => $senderId,
            ':message' => $messageText,
            ':reply_id' => $replyToId,
            ':attach' => $attachmentPath,
            ':mime' => $mimeType,
            ':size' => $fileSize,
            ])
        ) {
            return (int) $this->pdo->lastInsertId();
        }

        return null;
    }

    /**
     * Get message dengan reply details
     */
    public function getWithReply(int $messageId): ?array
    {
        $msg = $this->findById($messageId);
        if (!$msg || $msg['deleted_at']) {
            return null;
        }

        if ($msg['reply_to_message_id']) {
            $reply = $this->findById($msg['reply_to_message_id']);
            $msg['reply_to'] = $reply;
        }

        return $msg;
    }

    /**
     * Get unread message count untuk user di conversation
     */
    public function getUnreadCount(int $conversationId, int $userId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as total FROM messages m
            WHERE m.conversation_id = :conv_id
            AND m.sender_id != :user_id
            AND m.deleted_at IS NULL
            AND NOT EXISTS (
                SELECT 1 FROM message_reads mr
                WHERE mr.message_id = m.id AND mr.user_id = :user_id
            )
        ');
        $stmt->execute([
            ':conv_id' => $conversationId,
            ':user_id' => $userId,
        ]);
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Mark message as read
     */
    public function markAsRead(int $messageId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            INSERT IGNORE INTO message_reads (message_id, user_id, read_at)
            VALUES (:msg_id, :user_id, NOW())
        ');
        return $stmt->execute([
            ':msg_id' => $messageId,
            ':user_id' => $userId,
        ]);
    }

    /**
     * Mark all messages in conversation as read
     */
    public function markConversationAsRead(int $conversationId, int $userId): bool
    {
        // Get last message
        $stmt = $this->pdo->prepare('
            SELECT id FROM messages
            WHERE conversation_id = :conv_id
            AND deleted_at IS NULL
            ORDER BY created_at DESC
            LIMIT 1
        ');
        $stmt->execute([':conv_id' => $conversationId]);
        $lastMsg = $stmt->fetch();
        if (!$lastMsg) {
            return true;
            // No messages to mark
        }

        // Update last_read
        $stmt = $this->pdo->prepare('
            UPDATE conversation_members
            SET last_read_message_id = :msg_id, last_read_at = NOW()
            WHERE conversation_id = :conv_id AND user_id = :user_id
        ');
        return $stmt->execute([
            ':msg_id' => $lastMsg['id'],
            ':conv_id' => $conversationId,
            ':user_id' => $userId,
        ]);
    }

    /**
     * Search messages dalam conversation
     */
    public function search(int $conversationId, string $query, int $limit = 20): array
    {
        $query = '%' . trim($query) . '%';
        $stmt = $this->pdo->prepare('
            SELECT 
                m.id,
                m.sender_id,
                u.nama_lengkap as sender_name,
                m.message_text,
                m.created_at
            FROM messages m
            JOIN users u ON u.id = m.sender_id
            WHERE m.conversation_id = :conv_id
            AND m.deleted_at IS NULL
            AND m.message_text LIKE :query
            ORDER BY m.created_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':conv_id', $conversationId, PDO::PARAM_INT);
        $stmt->bindValue(':query', $query);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Get message count dalam conversation
     */
    public function getCount(int $conversationId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as total FROM messages
            WHERE conversation_id = :conv_id
            AND deleted_at IS NULL
            AND created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)
        ');
        $stmt->execute([':conv_id' => $conversationId]);
        $result = $stmt->fetch();
        return (int) ($result['total'] ?? 0);
    }

    /**
     * Soft delete message
     */
    public function softDelete(int $messageId, int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE messages
            SET deleted_at = NOW(), deleted_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ');
        return $stmt->execute([
            ':id' => $messageId,
            ':user_id' => $userId,
        ]);
    }
}
