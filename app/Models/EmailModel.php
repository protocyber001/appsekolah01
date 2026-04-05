<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * EmailModel — Model untuk Email System
 * ═══════════════════════════════════════════════════════════════════════════
 * Mengelola email yang dikirim dan diterima dalam sistem internal
 * ═══════════════════════════════════════════════════════════════════════════
 */

class EmailModel extends Model
{
    protected string $table = 'emails';
    protected bool $softDelete = true;

    /**
     * Dapatkan inbox—semua email yang diterima oleh user
     */
    public function getInbox(int $userId, array $filters = []): array
    {
        $query = "
            SELECT 
                e.id,
                e.from_user_id,
                u_from.nama_lengkap as from_name,
                u_from.email as from_email,
                e.subject,
                e.body,
                e.is_read,
                e.is_starred,
                e.is_archived,
                e.sent_at,
                e.read_at,
                e.attachment_path,
                SUBSTRING(e.body, 1, 100) as preview
            FROM {$this->table} e
            JOIN users u_from ON e.from_user_id = u_from.id
            WHERE e.to_user_id = :user_id 
            AND e.deleted_at IS NULL
            AND u_from.deleted_at IS NULL
        ";

        $params = [':user_id' => $userId];

        // Filter berdasarkan status
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'unread') {
                $query .= " AND e.is_read = 0";
            } elseif ($filters['status'] === 'starred') {
                $query .= " AND e.is_starred = 1";
            } elseif ($filters['status'] === 'archived') {
                $query .= " AND e.is_archived = 1";
            }
        } else {
            // Default: tampilkan email yang tidak diarchived
            $query .= " AND e.is_archived = 0";
        }

        // Filter pencarian
        if (!empty($filters['search'])) {
            $query .= " AND (e.subject LIKE :search OR u_from.nama_lengkap LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        // Sorting
        $query .= " ORDER BY e.sent_at DESC";

        // Pagination
        if (!empty($filters['limit'])) {
            $offset = $filters['offset'] ?? 0;
            $query .= " LIMIT :limit OFFSET :offset";
            $params[':limit'] = (int)$filters['limit'];
            $params[':offset'] = (int)$offset;
        }

        $stmt = $this->pdo->prepare($query);
        
        if (isset($params[':limit'])) {
            $stmt->bindValue(':limit', $params[':limit'], PDO::PARAM_INT);
            $stmt->bindValue(':offset', $params[':offset'], PDO::PARAM_INT);
            unset($params[':limit'], $params[':offset']);
        }

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
    }

    /**
     * Dapatkan sent—semua email yang dikirim oleh user
     */
    public function getSent(int $userId, array $filters = []): array
    {
        $query = "
            SELECT 
                e.id,
                e.to_user_id,
                u_to.nama_lengkap as to_name,
                u_to.email as to_email,
                e.subject,
                e.body,
                e.is_read,
                e.sent_at,
                e.read_at,
                e.attachment_path,
                SUBSTRING(e.body, 1, 100) as preview
            FROM {$this->table} e
            JOIN users u_to ON e.to_user_id = u_to.id
            WHERE e.from_user_id = :user_id 
            AND e.deleted_at IS NULL
            AND u_to.deleted_at IS NULL
        ";

        $params = [':user_id' => $userId];

        // Filter pencarian
        if (!empty($filters['search'])) {
            $query .= " AND (e.subject LIKE :search OR u_to.nama_lengkap LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        // Sorting
        $query .= " ORDER BY e.sent_at DESC";

        // Pagination
        if (!empty($filters['limit'])) {
            $offset = $filters['offset'] ?? 0;
            $query .= " LIMIT :limit OFFSET :offset";
            $params[':limit'] = (int)$filters['limit'];
            $params[':offset'] = (int)$offset;
        }

        $stmt = $this->pdo->prepare($query);
        
        if (isset($params[':limit'])) {
            $stmt->bindValue(':limit', $params[':limit'], PDO::PARAM_INT);
            $stmt->bindValue(':offset', $params[':offset'], PDO::PARAM_INT);
            unset($params[':limit'], $params[':offset']);
        }

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?? [];
    }

    /**
     * Dapatkan detail email berdasarkan ID
     */
    public function getEmailDetail(int $emailId, int $userId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                e.*,
                u_from.nama_lengkap as from_name,
                u_from.email as from_email,
                u_to.nama_lengkap as to_name,
                u_to.email as to_email
            FROM {$this->table} e
            JOIN users u_from ON e.from_user_id = u_from.id
            JOIN users u_to ON e.to_user_id = u_to.id
            WHERE e.id = :id 
            AND (e.from_user_id = :user_id OR e.to_user_id = :user_id)
            AND e.deleted_at IS NULL
        ");

        $stmt->execute([
            ':id' => $emailId,
            ':user_id' => $userId
        ]);

        $email = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Mark as read jika email diterima oleh user
        if ($email && $email['to_user_id'] == $userId && !$email['is_read']) {
            $this->markAsRead($emailId);
            $email['is_read'] = 1;
            $email['read_at'] = date('Y-m-d H:i:s');
        }

        return $email ?: null;
    }

    /**
     * Kirim email baru
     */
    public function sendEmail(
        int $fromUserId,
        int $toUserId,
        string $subject,
        string $body,
        ?string $attachmentPath = null
    ): int|false {
        // Validasi user tujuan ada dan tidak dihapus
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE id = :id AND deleted_at IS NULL");
        $stmt->execute([':id' => $toUserId]);
        
        if (!$stmt->fetch()) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO {$this->table} (
                from_user_id,
                to_user_id,
                subject,
                body,
                attachment_path,
                sent_at
            ) VALUES (
                :from_user_id,
                :to_user_id,
                :subject,
                :body,
                :attachment_path,
                NOW()
            )
        ");

        $result = $stmt->execute([
            ':from_user_id' => $fromUserId,
            ':to_user_id' => $toUserId,
            ':subject' => $subject,
            ':body' => $body,
            ':attachment_path' => $attachmentPath
        ]);

        return $result ? $this->pdo->lastInsertId() : false;
    }

    /**
     * Tandai email sebagai dibaca
     */
    public function markAsRead(int $emailId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET is_read = 1, read_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ");

        return $stmt->execute([':id' => $emailId]);
    }

    /**
     * Tandai email sebagai unread
     */
    public function markAsUnread(int $emailId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET is_read = 0, read_at = NULL
            WHERE id = :id AND deleted_at IS NULL
        ");

        return $stmt->execute([':id' => $emailId]);
    }

    /**
     * Tandai email sebagai starred
     */
    public function toggleStar(int $emailId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET is_starred = NOT is_starred
            WHERE id = :id AND deleted_at IS NULL
        ");

        return $stmt->execute([':id' => $emailId]);
    }

    /**
     * Archive email
     */
    public function archiveEmail(int $emailId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET is_archived = 1
            WHERE id = :id AND deleted_at IS NULL
        ");

        return $stmt->execute([':id' => $emailId]);
    }

    /**
     * Unarchive email
     */
    public function unarchiveEmail(int $emailId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET is_archived = 0
            WHERE id = :id AND deleted_at IS NULL
        ");

        return $stmt->execute([':id' => $emailId]);
    }

    /**
     * Hitung jumlah email yang belum dibaca
     */
    public function getUnreadCount(int $userId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count
            FROM {$this->table}
            WHERE to_user_id = :user_id
            AND is_read = 0
            AND is_archived = 0
            AND deleted_at IS NULL
        ");

        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return (int)($result['count'] ?? 0);
    }

    /**
     * Soft delete email
     */
    public function deleteEmail(int $emailId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET deleted_at = NOW(),
                deleted_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ");

        return $stmt->execute([
            ':id' => $emailId,
            ':user_id' => $userId
        ]);
    }

    /**
     * Restore email yang dihapus
     */
    public function restoreEmail(int $emailId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET deleted_at = NULL,
                deleted_by = NULL
            WHERE id = :id
        ");

        return $stmt->execute([':id' => $emailId]);
    }
}
