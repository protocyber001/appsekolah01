<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ForumDiskusiModel — Forum Discussion Management
 * ═══════════════════════════════════════════════════════════════════════════
 * CRUD operations for class forum discussions (topics)
 * ═══════════════════════════════════════════════════════════════════════════
 */
class ForumDiskusiModel extends Model
{
    protected string $table = 'forum_diskusi';
    protected bool $softDelete = true;

    /**
     * Get all forums for a specific class
     */
    public function getByKelas(int $kelasId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare('
            SELECT f.*,
                   u.nama_lengkap as creator_nama,
                   gu.nama_lengkap as guru_nama,
                   COUNT(DISTINCT fk.id) as comment_count,
                   MAX(fk.created_at) as last_comment_at
            FROM forum_diskusi f
            LEFT JOIN users u ON f.created_by = u.id
            LEFT JOIN guru g ON f.guru_id = g.id
            LEFT JOIN users gu ON g.user_id = gu.id
            LEFT JOIN forum_komentar fk ON f.id = fk.forum_id AND fk.deleted_at IS NULL
            WHERE f.kelas_id = :kelas_id AND f.deleted_at IS NULL
            GROUP BY f.id
            ORDER BY f.is_pinned DESC, f.updated_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':kelas_id', $kelasId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get forum by ID with full details
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT f.*,
                   u.nama_lengkap as creator_nama,
                   gu.nama_lengkap as guru_nama,
                   k.nama_kelas,
                   COUNT(DISTINCT fk.id) as comment_count
            FROM forum_diskusi f
            LEFT JOIN users u ON f.created_by = u.id
            LEFT JOIN guru g ON f.guru_id = g.id
            LEFT JOIN users gu ON g.user_id = gu.id
            LEFT JOIN kelas k ON f.kelas_id = k.id
            LEFT JOIN forum_komentar fk ON f.id = fk.forum_id AND fk.deleted_at IS NULL
            WHERE f.id = :id AND f.deleted_at IS NULL
            GROUP BY f.id
        ');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get all forums (all classes) — for admin view
     */
    public function getAllForums(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare('
            SELECT f.*,
                   u.nama_lengkap as creator_nama,
                   gu.nama_lengkap as guru_nama,
                   k.nama_kelas,
                   COUNT(DISTINCT fk.id) as comment_count,
                   MAX(fk.created_at) as last_comment_at
            FROM forum_diskusi f
            LEFT JOIN users u ON f.created_by = u.id
            LEFT JOIN guru g ON f.guru_id = g.id
            LEFT JOIN users gu ON g.user_id = gu.id
            LEFT JOIN kelas k ON f.kelas_id = k.id
            LEFT JOIN forum_komentar fk ON f.id = fk.forum_id AND fk.deleted_at IS NULL
            WHERE f.deleted_at IS NULL
            GROUP BY f.id
            ORDER BY f.is_pinned DESC, f.updated_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create new forum topic
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO forum_diskusi (
                kelas_id, guru_id, judul, deskripsi, status, is_pinned, created_by
            ) VALUES (
                :kelas_id, :guru_id, :judul, :deskripsi, :status, :is_pinned, :created_by
            )
        ');
        $result = $stmt->execute([
            ':kelas_id' => $data['kelas_id'],
            ':guru_id' => $data['guru_id'],
            ':judul' => $data['judul'],
            ':deskripsi' => $data['deskripsi'] ?? '',
            ':status' => $data['status'] ?? 'open',
            ':is_pinned' => $data['is_pinned'] ?? 0,
            ':created_by' => $data['created_by'] ?? $_SESSION['user']['id'] ?? 0,
        ]);
        return $result ? (int) $this->pdo->lastInsertId() : 0;
    }

    /**
     * Update forum topic
     */
    public function update(int $id, array $data): bool
    {
        $allowed = ['judul', 'deskripsi', 'status', 'is_pinned'];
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

        $sql = 'UPDATE forum_diskusi SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Get forums by guru (created by teacher)
     */
    public function getByGuru(int $guruId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT f.*,
                   k.nama_kelas,
                   COUNT(DISTINCT fk.id) as comment_count
            FROM forum_diskusi f
            LEFT JOIN kelas k ON f.kelas_id = k.id
            LEFT JOIN forum_komentar fk ON f.id = fk.forum_id AND fk.deleted_at IS NULL
            WHERE f.guru_id = :guru_id AND f.deleted_at IS NULL
            GROUP BY f.id
            ORDER BY f.created_at DESC
        ');
        $stmt->execute([':guru_id' => $guruId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Search forums in class
     */
    public function search(int $kelasId, string $keyword): array
    {
        $stmt = $this->pdo->prepare('
            SELECT f.*,
                   u.nama_lengkap as creator_nama,
                   COUNT(DISTINCT fk.id) as comment_count
            FROM forum_diskusi f
            LEFT JOIN users u ON f.created_by = u.id
            LEFT JOIN forum_komentar fk ON f.id = fk.forum_id AND fk.deleted_at IS NULL
            WHERE f.kelas_id = :kelas_id
            AND (f.judul LIKE :keyword OR f.deskripsi LIKE :keyword)
            AND f.deleted_at IS NULL
            GROUP BY f.id
            ORDER BY f.is_pinned DESC, f.updated_at DESC
        ');
        $searchTerm = '%' . $keyword . '%';
        $stmt->execute([':kelas_id' => $kelasId, ':keyword' => $searchTerm]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Soft delete forum topic
     *
     * @param int $id Forum ID
     * @param int $deletedBy User ID performing deletion
     *
     * @return bool Success
     */
    public function softDelete(int $id, int $deletedBy): bool
    {
        $sql = 'UPDATE forum_diskusi
                SET deleted_at = NOW(),
                    deleted_by = :deleted_by
                WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id, ':deleted_by' => $deletedBy]);
    }

    /**
     * Update user reading status for forum
     *
     * @param int $forumId Forum ID
     * @param int $userId User ID
     *
     * @return bool Success
     */
    public function updateReadingStatus(int $forumId, int $userId): bool
    {
        $sql = 'INSERT INTO forum_user_reading (forum_id, user_id, last_read_at)
                VALUES (:forum_id, :user_id, NOW())
                ON DUPLICATE KEY UPDATE last_read_at = NOW()';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':forum_id' => $forumId, ':user_id' => $userId]);
    }
}
