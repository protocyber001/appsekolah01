<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * SubmissionModel — Student Submission & Grading Management
 * ═══════════════════════════════════════════════════════════════════════════
 * Handle student submissions, grading, feedback, and grade calculation
 * ═══════════════════════════════════════════════════════════════════════════
 */
class SubmissionModel extends Model
{
    protected string $table = 'submissions';
    protected bool $softDelete = true;

    /**
     * Get submission by ID with full details
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT s.*, 
                   m.judul as materi_judul, m.tipe, m.deadline, m.guru_id,
                   g.user_id as guru_user_id,
                   si.user_id as siswa_user_id,
                   u.nama_lengkap as siswa_nama,
                   gu.nama_lengkap as graded_by_nama
            FROM submissions s
            JOIN materi m ON s.materi_id = m.id
            JOIN siswa si ON s.siswa_id = si.id
            JOIN users u ON si.user_id = u.id
            LEFT JOIN guru g ON m.guru_id = g.id
            LEFT JOIN users gu ON s.graded_by = gu.id
            WHERE s.id = :id AND s.deleted_at IS NULL
        ');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get submission by materi_id and siswa_id
     */
    public function getByMateriSiswa(int $materiId, int $siswaId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT s.*, 
                   m.judul as materi_judul, m.deadline,
                   u.nama_lengkap as siswa_nama
            FROM submissions s
            JOIN materi m ON s.materi_id = m.id
            JOIN siswa si ON s.siswa_id = si.id
            JOIN users u ON si.user_id = u.id
            WHERE s.materi_id = :materi_id 
            AND s.siswa_id = :siswa_id 
            AND s.deleted_at IS NULL
        ');
        $stmt->execute([':materi_id' => $materiId, ':siswa_id' => $siswaId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get all submissions for material
     */
    public function getByMateri(int $materiId, ?string $status = null): array
    {
        $sql = '
            SELECT s.*, u.nama_lengkap as siswa_nama, si.nisn
            FROM submissions s
            JOIN siswa si ON s.siswa_id = si.id
            JOIN users u ON si.user_id = u.id
            WHERE s.materi_id = :materi_id AND s.deleted_at IS NULL
        ';

        $params = [':materi_id' => $materiId];

        if ($status) {
            $sql .= ' AND s.status = :status';
            $params[':status'] = $status;
        }

        $sql .= ' ORDER BY s.status DESC, s.submitted_at ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get submissions by student
     */
    public function getBySiswa(int $siswaId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT s.*, m.judul as materi_judul, m.deadline, m.tipe
            FROM submissions s
            JOIN materi m ON s.materi_id = m.id
            WHERE s.siswa_id = :siswa_id AND s.deleted_at IS NULL
            ORDER BY m.deadline DESC
        ');
        $stmt->execute([':siswa_id' => $siswaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create submission (draft or graded for auto-scoring)
     */
    public function create(array $data): int
    {
        // Determine if this is an auto-graded submission (e.g., quiz)
        $isAutoGraded = isset($data['skor']) && $data['status'] === 'graded';

        if ($isAutoGraded) {
            $stmt = $this->pdo->prepare('
                INSERT INTO submissions (
                    materi_id, siswa_id, file_path, jawaban_text, status,
                        skor, feedback, submitted_at, graded_at
                ) VALUES (
                    :materi_id, :siswa_id, :file_path, :jawaban_text,
                        :status, :skor, :feedback, NOW(
                        (,
                    )
                        ),
                        NOW(,
                    ))
                )
            ');

            $result = $stmt->execute([
                ':materi_id' => $data['materi_id'],
                ':siswa_id' => $data['siswa_id'],
                ':file_path' => $data['file_path'] ?? '',
                ':jawaban_text' => $data['jawaban_text'] ?? null,
                ':status' => $data['status'],
                ':skor' => $data['skor'],
                ':feedback' => $data['feedback'] ?? '',
            ]);
        } else {
            $stmt = $this->pdo->prepare('
                INSERT INTO submissions (
                    materi_id, siswa_id, file_path, jawaban_text, status
                ) VALUES (
                    :materi_id, :siswa_id, :file_path, :jawaban_text, :status
                )
            ');

            $result = $stmt->execute([
                ':materi_id' => $data['materi_id'],
                ':siswa_id' => $data['siswa_id'],
                ':file_path' => $data['file_path'] ?? '',
                ':jawaban_text' => $data['jawaban_text'] ?? null,
                ':status' => $data['status'] ?? 'draft',
            ]);
        }

        return $result ? (int) $this->pdo->lastInsertId() : 0;
    }

    /**
     * Update submission (for resubmission/modifications)
     */
    public function update(int $id, array $data): bool
    {
        // Build UPDATE query dynamically
        $updates = [];
        $params = [':id' => $id];

        if (isset($data['materi_id'])) {
            $updates[] = 'materi_id = :materi_id';
            $params[':materi_id'] = $data['materi_id'];
        }
        if (isset($data['siswa_id'])) {
            $updates[] = 'siswa_id = :siswa_id';
            $params[':siswa_id'] = $data['siswa_id'];
        }
        if (isset($data['file_path'])) {
            $updates[] = 'file_path = :file_path';
            $params[':file_path'] = $data['file_path'] ?? '';
        }
        if (isset($data['jawaban_text'])) {
            $updates[] = 'jawaban_text = :jawaban_text';
            $params[':jawaban_text'] = $data['jawaban_text'];
        }
        if (isset($data['status'])) {
            $updates[] = 'status = :status';
            $params[':status'] = $data['status'];
        }
        if (isset($data['skor'])) {
            $updates[] = 'skor = :skor';
            $params[':skor'] = $data['skor'];
        }
        if (isset($data['feedback'])) {
            $updates[] = 'feedback = :feedback';
            $params[':feedback'] = $data['feedback'];
        }
        if (isset($data['graded_at'])) {
            $updates[] = 'graded_at = :graded_at';
            $params[':graded_at'] = $data['graded_at'];
        }

        if (empty($updates)) {
            return false;
        }

        $updates[] = 'updated_at = NOW()';
        $sql = 'UPDATE submissions SET '
            . implode(', ', $updates)
            . ' WHERE id = :id AND deleted_at IS NULL';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Submit work (change from draft to submitted)
     */
    public function submit(int $id, int $siswaId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE submissions
            SET status = 'submitted', submitted_at = NOW(), updated_at = NOW()
            WHERE id = :id AND siswa_id = :siswa_id AND status = 'draft' AND deleted_at IS NULL
        ");
        return $stmt->execute([':id' => $id, ':siswa_id' => $siswaId]);
    }

    /**
     * Grade submission
     */
    public function grade(int $id, int $skor, string $feedback, int $guruId): bool
    {
        if ($skor < 0 || $skor > 100) {
            return false;
        }

        $stmt = $this->pdo->prepare("
            UPDATE submissions
            SET skor = :skor, feedback = :feedback, status = 'graded',
                graded_by = :graded_by, graded_at = NOW(), updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ");

        $result = $stmt->execute([
            ':id' => $id,
            ':skor' => $skor,
            ':feedback' => $feedback,
            ':graded_by' => $guruId,
        ]);

        // Update gradebook if successful
        if ($result) {
            $submission = $this->getById($id);
            if ($submission) {
                $this->updateGradebook($submission['materi_id']);
            }
        }

        return $result;
    }

    /**
     * Request revision
     */
    public function requestRevision(int $id, string $feedback, int $guruId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE submissions
            SET status = 'revise_requested', feedback = :feedback,
                graded_by = :graded_by, graded_at = NOW(), updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ");

        return $stmt->execute([
            ':id' => $id,
            ':feedback' => $feedback,
            ':graded_by' => $guruId,
        ]);
    }

    /**
     * Update gradebook after grading
     */
    private function updateGradebook(int $materiId): void
    {
        $materi = $this->pdo->prepare(
            'SELECT * FROM materi WHERE id = :id'
        )->execute([':id' => $materiId]);
        $materi = $this->pdo->prepare('SELECT * FROM materi WHERE id = :id');
        $materi->execute([':id' => $materiId]);
        $materiData = $materi->fetch(PDO::FETCH_ASSOC);

        if (!$materiData) {
            return;
        }

        // Calculate all students' grades for this material
        $stmt = $this->pdo->prepare("
            SELECT s.siswa_id, AVG(CASE WHEN s.status = 'graded' THEN s.skor END) as avg_skor
            FROM submissions s
            WHERE s.materi_id = :materi_id AND s.deleted_at IS NULL
            GROUP BY s.siswa_id
        ");
        $stmt->execute([':materi_id' => $materiId]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Update gradebook for each student
        foreach ($results as $result) {
            $this->pdo->prepare('
                INSERT INTO gradebook (mapel_id, siswa_id, kelas_id, rata_rata_tugas, updated_at)
                VALUES (:mapel_id, :siswa_id, :kelas_id, :rata_rata_tugas, NOW())
                ON DUPLICATE KEY UPDATE
                    rata_rata_tugas = :rata_rata_tugas,
                    updated_at = NOW()
            ')->execute([
                ':mapel_id' => $materiData['mapel_id'],
                ':siswa_id' => $result['siswa_id'],
                ':kelas_id' => $materiData['kelas_id'],
                ':rata_rata_tugas' => $result['avg_skor'],
            ]);
        }
    }

    /**
     * Get overdue submissions
     */
    public function getOverdue(): array
    {
        $stmt = $this->pdo->prepare("
            SELECT s.*, m.judul as materi_judul, m.deadline, u.nama_lengkap as siswa_nama
            FROM submissions s
            JOIN materi m ON s.materi_id = m.id
            JOIN siswa si ON s.siswa_id = si.id
            JOIN users u ON si.user_id = u.id
            WHERE m.deadline < NOW()
            AND s.status IN ('draft', 'submitted')
            AND s.deleted_at IS NULL
            ORDER BY m.deadline ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Delete submission (soft delete)
     */
    public function softDelete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE submissions
            SET deleted_at = NOW(), deleted_by = :user_id, updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ');
        return $stmt->execute([':id' => $id, ':user_id' => $userId]);
    }

    /**
     * Reset submission: clear file/answers and set status back to 'draft'
     */
    public function resetToDraft(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE submissions
            SET file_path    = NULL,
                jawaban_text = NULL,
                skor         = NULL,
                feedback     = NULL,
                graded_by    = NULL,
                graded_at    = NULL,
                status       = 'draft',
                updated_at   = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ");
        return $stmt->execute([':id' => $id]);
    }
}
