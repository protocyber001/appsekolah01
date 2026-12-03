<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ForumKomentarModel — Forum Comments Management
 * ═══════════════════════════════════════════════════════════════════════════
 * CRUD operations for forum topic comments/replies
 * ═══════════════════════════════════════════════════════════════════════════
 */
class ForumKomentarModel extends Model
{
    protected string $table = 'forum_komentar';
    protected bool $softDelete = true;

    /**
     * Get all comments for a forum topic with nested replies
     */
    public function getByForum(int $forumId, int $limit = 100): array
    {
        $stmt = $this->pdo->prepare('
            SELECT fk.*,
                   u.nama_lengkap as user_nama,
                   u.foto as user_foto,
                   COUNT(DISTINCT fa.id) as attachment_count
            FROM forum_komentar fk
            LEFT JOIN users u ON fk.user_id = u.id
            LEFT JOIN forum_attach fa ON fk.id = fa.komentar_id AND fa.id IS NOT NULL
            WHERE fk.forum_id = :forum_id AND fk.deleted_at IS NULL
            GROUP BY fk.id
            ORDER BY COALESCE(fk.parent_id, fk.id) ASC, fk.parent_id IS NULL DESC, fk.created_at ASC
            LIMIT :limit
        ');
        $stmt->bindValue(':forum_id', $forumId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get comment by ID
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT fk.*,
                   u.nama_lengkap as user_nama,
                   u.foto as user_foto
            FROM forum_komentar fk
            LEFT JOIN users u ON fk.user_id = u.id
            WHERE fk.id = :id AND fk.deleted_at IS NULL
        ');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Create new comment/reply
     */
    public function create(array $data): int
    {
        $columns = ['forum_id', 'user_id', 'konten', 'is_approved', 'created_by'];
        $placeholders = [':forum_id', ':user_id', ':konten', ':is_approved', ':created_by'];
        $values = [
            ':forum_id' => $data['forum_id'],
            ':user_id' => $data['user_id'],
            ':konten' => $data['konten'],
            ':is_approved' => $data['is_approved'] ?? 1,
            ':created_by' => $data['created_by'] ?? $_SESSION['user']['id'] ?? 0,
        ];

        // Add parent_id if provided (for nested replies)
        if (!empty($data['parent_id'])) {
            $columns[] = 'parent_id';
            $placeholders[] = ':parent_id';
            $values[':parent_id'] = $data['parent_id'];
        }

        $sql = 'INSERT INTO forum_komentar (' . implode(', ', $columns) . ') 
                VALUES (' . implode(', ', $placeholders) . ')';

        $stmt = $this->pdo->prepare($sql);
        $result = $stmt->execute($values);
        return $result ? (int) $this->pdo->lastInsertId() : 0;
    }

    /**
     * Update comment
     */
    public function update(int $id, array $data): bool
    {
        $allowed = ['konten', 'is_approved'];
        $updates = [];
        $params = [':id' => $id];

        foreach ($data as $key => $value) {
            if (in_array($key, $allowed)) {
                $updates[] = "$key = :$key";
                $params[":$key"] = $value;
            }
        }

        if (empty($updates)) {
            return false;
        }

        $params[':updated_by'] = $_SESSION['user']['id'] ?? 0;
        $updates[] = 'updated_by = :updated_by';
        $updates[] = 'updated_at = NOW()';

        $sql = 'UPDATE forum_komentar SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Count comments for a forum
     */
    public function countByForum(int $forumId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as count FROM forum_komentar
            WHERE forum_id = :forum_id AND deleted_at IS NULL
        ');
        $stmt->execute([':forum_id' => $forumId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    }

    /**
     * Get latest comments for multiple forums
     */
    public function getLatestByForums(array $forumIds, int $limit = 5): array
    {
        if (empty($forumIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($forumIds), '?'));
        $stmt = $this->pdo->prepare("
            SELECT fk.*,
                   u.nama_lengkap as user_nama
            FROM forum_komentar fk
            LEFT JOIN users u ON fk.user_id = u.id
            WHERE fk.forum_id IN ($placeholders) AND fk.deleted_at IS NULL
            ORDER BY fk.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute($forumIds);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Soft delete comment
     *
     * @param int $id Comment ID
     * @param int $deletedBy User ID performing deletion
     *
     * @return bool Success
     */
    public function softDelete(int $id, int $deletedBy): bool
    {
        $sql = 'UPDATE forum_komentar
                SET deleted_at = NOW(),
                    deleted_by = :deleted_by
                WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id, ':deleted_by' => $deletedBy]);
    }

    /**
     * Count replies to a comment
     *
     * @param int $parentId Parent comment ID
     *
     * @return int Number of direct replies
     */
    public function countReplies(int $parentId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as count 
            FROM forum_komentar 
            WHERE parent_id = :parent_id AND deleted_at IS NULL
        ');
        $stmt->execute([':parent_id' => $parentId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($result['count'] ?? 0);
    }

    /**
     * Update comment with edit history tracking
     * Appends current content to edit_history before updating
     *
     * @param int $id Comment ID
     * @param array $data {konten, current_konten, edit_history, edited_by}
     *
     * @return bool Success
     */
    public function updateWithHistory(int $id, array $data): bool
    {
        $currentKonten = $data['current_konten'] ?? null;
        $existingHistory = $data['edit_history'] ?? '[]';
        $newKonten = $data['konten'] ?? null;
        $editedBy = $data['edited_by'] ?? null;

        // Parse existing history (JSON array)
        $historyArray = [];
        if (!empty($existingHistory)) {
            $decoded = json_decode($existingHistory, true);
            if (is_array($decoded)) {
                $historyArray = $decoded;
            }
        }

        // Append current content to history before updating
        if (!empty($currentKonten)) {
            $historyArray[] = [
                'konten' => $currentKonten,
                'edited_at' => date('Y-m-d H:i:s'),
                'edited_by' => $editedBy,
            ];
        }

        $newHistory = json_encode($historyArray);

        // Update konten and edit_history
        $sql = 'UPDATE forum_komentar 
                SET konten = :konten,
                    edit_history = :edit_history,
                    updated_by = :updated_by,
                    updated_at = NOW()
                WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':konten' => $newKonten,
            ':edit_history' => $newHistory,
            ':updated_by' => $editedBy,
            ':id' => $id,
        ]);
    }
}
