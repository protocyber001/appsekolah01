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
     * Get all comments for a forum topic
     */
    public function getByForum(int $forumId, int $limit = 100): array
    {
        $stmt = $this->pdo->prepare("
            SELECT fk.*,
                   u.nama_lengkap as user_nama,
                   u.foto as user_foto,
                   COUNT(DISTINCT fa.id) as attachment_count
            FROM forum_komentar fk
            LEFT JOIN users u ON fk.user_id = u.id
            LEFT JOIN forum_attach fa ON fk.id = fa.komentar_id AND fa.id IS NOT NULL
            WHERE fk.forum_id = :forum_id AND fk.deleted_at IS NULL
            GROUP BY fk.id
            ORDER BY fk.created_at ASC
            LIMIT :limit
        ");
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
        $stmt = $this->pdo->prepare("
            SELECT fk.*,
                   u.nama_lengkap as user_nama,
                   u.foto as user_foto
            FROM forum_komentar fk
            LEFT JOIN users u ON fk.user_id = u.id
            WHERE fk.id = :id AND fk.deleted_at IS NULL
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Create new comment/reply
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO forum_komentar (
                forum_id, user_id, konten, is_approved, created_by
            ) VALUES (
                :forum_id, :user_id, :konten, :is_approved, :created_by
            )
        ");
        $result = $stmt->execute([
            ':forum_id' => $data['forum_id'],
            ':user_id' => $data['user_id'],
            ':konten' => $data['konten'],
            ':is_approved' => $data['is_approved'] ?? 1,
            ':created_by' => $data['created_by'] ?? $_SESSION['user']['id'] ?? 0
        ]);
        return $result ? (int)$this->pdo->lastInsertId() : 0;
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
        $updates[] = "updated_by = :updated_by";
        $updates[] = "updated_at = NOW()";

        $sql = "UPDATE forum_komentar SET " . implode(", ", $updates) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Count comments for a forum
     */
    public function countByForum(int $forumId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count FROM forum_komentar
            WHERE forum_id = :forum_id AND deleted_at IS NULL
        ");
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
}
