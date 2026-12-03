<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MateriModel — Learning Material Management
 * ═══════════════════════════════════════════════════════════════════════════
 * CRUD operations for learning materials (documents, videos, quizzes, assignments)
 * ═══════════════════════════════════════════════════════════════════════════
 */
class MateriModel extends Model
{
    protected string $table = 'materi';
    protected bool $softDelete = true;
    /**
     * Get all materials by mapel and kelas
     */
    public function getByMapelKelas(int $mapelId, int $kelasId, ?string $tipe = null): array
    {
        $sql = "SELECT m.*, 
                u.nama_lengkap as guru_nama,
                g.nip as guru_nip,
                COUNT(DISTINCT s.id) as submission_count,
                AVG(s.skor) as avg_skor
                FROM materi m
                LEFT JOIN guru g ON m.guru_id = g.id
                LEFT JOIN users u ON g.user_id = u.id
                LEFT JOIN submissions s ON m.id = s.materi_id AND s.status = 'graded'
                WHERE m.mapel_id = :mapel_id 
                AND m.kelas_id = :kelas_id
                AND m.is_published = 1
                AND m.deleted_at IS NULL";
        $params = [':mapel_id' => $mapelId, ':kelas_id' => $kelasId];
        if ($tipe) {
            $sql .= ' AND m.tipe = :tipe';
            $params[':tipe'] = $tipe;
        }

        $sql .= ' GROUP BY m.id ORDER BY m.created_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get material by ID with full details
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT m.*, 
                   u.nama_lengkap as guru_nama,
                   g.nip as guru_nip,
                   g.user_id as guru_user_id,
                   mp.nama as nama_mapel,
                   k.nama_kelas,
                   k.tingkat
            FROM materi m
            LEFT JOIN guru g ON m.guru_id = g.id
            LEFT JOIN users u ON g.user_id = u.id
            LEFT JOIN mapel mp ON m.mapel_id = mp.id
            LEFT JOIN kelas k ON m.kelas_id = k.id
            WHERE m.id = :id AND m.deleted_at IS NULL
        ');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get materials by guru
     */
    public function getByGuru(int $guruId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT m.*, mp.nama as nama_mapel, k.nama_kelas, u.nama_lengkap as guru_nama,
                   COUNT(DISTINCT s.id) as submission_count
            FROM materi m
            LEFT JOIN mapel mp ON m.mapel_id = mp.id
            LEFT JOIN kelas k ON m.kelas_id = k.id
            LEFT JOIN guru g ON m.guru_id = g.id
            LEFT JOIN users u ON g.user_id = u.id
            LEFT JOIN submissions s ON m.id = s.materi_id
            WHERE m.guru_id = :guru_id AND m.deleted_at IS NULL
            GROUP BY m.id
            ORDER BY m.created_at DESC
        ');
        $stmt->execute([':guru_id' => $guruId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check if material with same title already exists in target class
     * Prevent duplicating same material to same kelas
     */
    public function isDuplicateInKelas(string $judul, int $kelasId, int $excludeMateriId = 0): bool
    {
        $sql = '
            SELECT COUNT(*) as count
            FROM materi
            WHERE judul = :judul
            AND kelas_id = :kelas_id
            AND deleted_at IS NULL
        ';
        $params = [':judul' => $judul, ':kelas_id' => $kelasId];
        if ($excludeMateriId > 0) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeMateriId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] > 0;
    }

    /**
     * Create new material
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO materi (
                guru_id, mapel_id, kelas_id, judul, deskripsi, tipe,
                konten, file_path, video_url, durasi_menit, deadline,
                scheduled_publish_date, is_published, created_by
            ) VALUES (
                :guru_id, :mapel_id, :kelas_id, :judul, :deskripsi, :tipe,
                :konten, :file_path, :video_url, :durasi_menit, :deadline,
                :scheduled_publish_date, :is_published, :created_by
            )
        ');
        $result = $stmt->execute([
            ':guru_id' => $data['guru_id'],
            ':mapel_id' => $data['mapel_id'],
            ':kelas_id' => $data['kelas_id'],
            ':judul' => $data['judul'],
            ':deskripsi' => $data['deskripsi'] ?? null,
            ':tipe' => $data['tipe'],
            ':konten' => $data['konten'] ?? '',
            ':file_path' => $data['file_path'] ?? null,
            ':video_url' => $data['video_url'] ?? null,
            ':durasi_menit' => $data['durasi_menit'] ?? null,
            ':deadline' => $data['deadline'] ?? null,
            ':scheduled_publish_date' => $data['scheduled_publish_date'] ?? null,
            ':is_published' => $data['is_published'] ?? 0,
            ':created_by' => $data['created_by'] ?? $_SESSION['user']['id'] ?? 0,
        ]);
        return $result ? (int) $this->pdo->lastInsertId() : 0;
    }

    /**
     * Update material
     */
    public function update(int $id, array $data): bool
    {
        $updates = [];
        $params = [':id' => $id];
        foreach ($data as $key => $value) {
            if (
                in_array(
                    $key,
                    ['mapel_id',
                    'kelas_id',
                    'judul',
                    'deskripsi',
                    'tipe',
                    'konten',
                    'file_path',
                    'video_url',
                    'durasi_menit',
                    'deadline',
                    'scheduled_publish_date',
                    'is_published'],
                )
            ) {
                $updates[] = "$key = :$key";
                $params[":$key"] = $value;
            }
        }

        if (empty($updates)) {
            return false;
        }

        $sql = 'UPDATE materi SET '
            . implode(', ', $updates)
            . ', updated_at = NOW() WHERE id = :id AND deleted_at IS NULL';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete material (soft delete)
     */
    public function softDelete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE materi 
            SET deleted_at = NOW(), deleted_by = :user_id, updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ');
        return $stmt->execute([':id' => $id, ':user_id' => $userId]);
    }

    /**
     * Get pending submissions for material
     */
    public function getPendingSubmissions(int $materiId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT s.*, si.nisn, u.nama_lengkap as siswa_nama
            FROM submissions s
            JOIN siswa si ON s.siswa_id = si.id
            JOIN users u ON si.user_id = u.id
            WHERE s.materi_id = :materi_id 
            AND (s.status = 'submitted' OR s.status = 'revise_requested')
            AND s.deleted_at IS NULL
            ORDER BY s.submitted_at ASC
        ");
        $stmt->execute([':materi_id' => $materiId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get statistics for material
     */
    public function getStatistics(int $materiId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(CASE WHEN status = 'submitted' THEN 1 END) as pending_grading,
                COUNT(CASE WHEN status = 'graded' THEN 1 END) as graded_count,
                AVG(CASE WHEN status = 'graded' THEN skor END) as avg_skor,
                MIN(skor) as min_skor,
                MAX(skor) as max_skor
            FROM submissions
            WHERE materi_id = :materi_id AND deleted_at IS NULL
        ");
        $stmt->execute([':materi_id' => $materiId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Search materials by keyword
     */
    public function search(string $keyword, int $kelasId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT m.*, u.nama_lengkap as guru_nama
            FROM materi m
            LEFT JOIN guru g ON m.guru_id = g.id
            LEFT JOIN users u ON g.user_id = u.id
            WHERE (MATCH(m.judul, m.deskripsi) AGAINST(:keyword IN BOOLEAN MODE)
                   OR m.judul LIKE :like_keyword)
            AND m.kelas_id = :kelas_id
            AND m.is_published = 1
            AND m.deleted_at IS NULL
            ORDER BY m.created_at DESC
        ');
        $stmt->execute([
            ':keyword' => $keyword,
            ':like_keyword' => "%$keyword%",
            ':kelas_id' => $kelasId,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all published materials (for admin view)
     */
    public function getAllPublished(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare('
            SELECT m.*, mp.nama as nama_mapel, k.nama_kelas, u.nama_lengkap as guru_nama,
                   COUNT(DISTINCT s.id) as submission_count
            FROM materi m
            LEFT JOIN mapel mp ON m.mapel_id = mp.id
            LEFT JOIN kelas k ON m.kelas_id = k.id
            LEFT JOIN guru g ON m.guru_id = g.id
            LEFT JOIN users u ON g.user_id = u.id
            LEFT JOIN submissions s ON m.id = s.materi_id
            WHERE m.deleted_at IS NULL
            GROUP BY m.id
            ORDER BY m.created_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all published materials for a class (for student view)
     */
    public function getByKelas(int $kelasId, int $limit = 20): array
    {
        $stmt = $this->pdo->prepare('
            SELECT m.*, mp.nama as nama_mapel, k.nama_kelas, u.nama_lengkap as guru_nama,
                   COUNT(DISTINCT s.id) as submission_count
            FROM materi m
            LEFT JOIN mapel mp ON m.mapel_id = mp.id
            LEFT JOIN kelas k ON m.kelas_id = k.id
            LEFT JOIN guru g ON m.guru_id = g.id
            LEFT JOIN users u ON g.user_id = u.id
            LEFT JOIN submissions s ON m.id = s.materi_id
            WHERE m.kelas_id = :kelas_id
            AND m.is_published = 1
            AND m.deleted_at IS NULL
            GROUP BY m.id
            ORDER BY m.created_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':kelas_id', $kelasId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get upcoming assignments/quizzes with deadlines
     */
    public function getUpcoming(int $kelasId, int $limit = 10): array
    {
        $stmt = $this->pdo->prepare("
            SELECT m.*, u.nama_lengkap as guru_nama,
                   DATEDIFF(m.deadline, NOW()) as hari_sisa
            FROM materi m
            LEFT JOIN guru g ON m.guru_id = g.id
            LEFT JOIN users u ON g.user_id = u.id
            WHERE m.kelas_id = :kelas_id
            AND m.tipe IN ('tugas', 'kuis')
            AND m.deadline IS NOT NULL
            AND m.deadline > NOW()
            AND m.is_published = 1
            AND m.deleted_at IS NULL
            ORDER BY m.deadline ASC
            LIMIT :limit
        ");
        $stmt->bindValue(':kelas_id', $kelasId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
