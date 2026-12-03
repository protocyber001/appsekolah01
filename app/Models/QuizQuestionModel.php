<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QuizQuestionModel — Quiz Questions Management
 * ═══════════════════════════════════════════════════════════════════════════
 * CRUD operations for quiz questions (normalized table structure)
 * ═══════════════════════════════════════════════════════════════════════════
 */
class QuizQuestionModel extends Model
{
    protected string $table = 'quiz_questions';
    protected bool $softDelete = true;

    /**
     * Get all questions for a quiz/materi
     *
     * @param int $materiId
     *
     * @return array
     */
    public function getByMateri(int $materiId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT qq.*
            FROM quiz_questions qq
            WHERE qq.materi_id = :materi_id
            AND qq.deleted_at IS NULL
            ORDER BY qq.question_number ASC
        ');
        $stmt->execute([':materi_id' => $materiId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get question with all its options
     *
     * @param int $questionId
     *
     * @return array|null
     */
    public function getWithOptions(int $questionId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT qq.*,
                   GROUP_CONCAT(
                       JSON_OBJECT(
                           'id', qo.id,
                           'letter', qo.option_letter,
                           'text', qo.option_text,
                           'is_correct', qo.is_correct
                       )
                   ) as options_json
            FROM quiz_questions qq
            LEFT JOIN quiz_options qo ON qq.id = qo.pertanyaan_id
            WHERE qq.id = :id
            AND qq.deleted_at IS NULL
            GROUP BY qq.id
        ");
        $stmt->execute([':id' => $questionId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && !empty($result['options_json'])) {
            $result['options'] = json_decode('[' . $result['options_json'] . ']', true);
        } else {
            $result['options'] = [];
        }

        return $result ?: null;
    }

    /**
     * Get all questions for a materi with options
     *
     * @param int $materiId
     *
     * @return array
     */
    public function getWithOptionsByMateri(int $materiId): array
    {
        $questions = $this->getByMateri($materiId);

        foreach ($questions as &$q) {
            $q['options'] = $this->getOptionsForQuestion($q['id']);
        }

        return $questions;
    }

    /**
     * Get options for a specific question
     *
     * @param int $questionId
     *
     * @return array
     */
    public function getOptionsForQuestion(int $questionId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, option_letter, option_text, is_correct
            FROM quiz_options
            WHERE pertanyaan_id = :question_id
            ORDER BY option_letter ASC
        ');
        $stmt->execute([':question_id' => $questionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Create new question
     *
     * @param array $data
     *
     * @return int Question ID
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO quiz_questions (
                materi_id, question_number, question_text, question_type,
                points, explanation, is_graded_automatically, correct_answer_text
            ) VALUES (
                :materi_id, :question_number, :question_text, :question_type,
                :points, :explanation, :is_graded_automatically, :correct_answer_text
            )
        ');

        $result = $stmt->execute([
            ':materi_id' => $data['materi_id'],
            ':question_number' => $data['question_number'] ?? 1,
            ':question_text' => $data['question_text'],
            ':question_type' => $data['question_type'] ?? 'multiple_choice',
            ':points' => $data['points'] ?? 10,
            ':explanation' => $data['explanation'] ?? null,
            ':is_graded_automatically' => $data['is_graded_automatically'] ?? 1,
            ':correct_answer_text' => $data['correct_answer_text'] ?? null,
        ]);

        return $result ? (int) $this->pdo->lastInsertId() : 0;
    }

    /**
     * Update question
     *
     * @param int $id
     * @param array $data
     *
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        $updates = [];
        $params = [':id' => $id];

        $allowedFields = [
            'question_text', 'question_type', 'points',
            'explanation', 'is_graded_automatically', 'correct_answer_text',
        ];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($updates)) {
            return false;
        }

        $sql = 'UPDATE quiz_questions SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete (soft delete) question
     *
     * @param int $id
     * @param int|null $deletedBy
     *
     * @return bool
     */
    public function delete(int $id, ?int $deletedBy = null): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE quiz_questions
            SET deleted_at = NOW(), deleted_by = :deleted_by
            WHERE id = :id AND deleted_at IS NULL
        ');

        return $stmt->execute([
            ':id' => $id,
            ':deleted_by' => $deletedBy ?? ($_SESSION['user']['id'] ?? null),
        ]);
    }

    /**
     * Count questions for a materi
     *
     * @param int $materiId
     *
     * @return int
     */
    public function countByMateri(int $materiId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as count
            FROM quiz_questions
            WHERE materi_id = :materi_id AND deleted_at IS NULL
        ');
        $stmt->execute([':materi_id' => $materiId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($result['count'] ?? 0);
    }

    /**
     * Get quiz statistics
     *
     * @param int $materiId
     *
     * @return array
     */
    public function getStatistics(int $materiId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                COUNT(*) as total_questions,
                SUM(points) as total_points,
                COUNT(CASE WHEN question_type = 'multiple_choice' THEN 1 END) as mcq_count,
                COUNT(CASE WHEN question_type = 'essay' THEN 1 END) as essay_count,
                COUNT(CASE WHEN question_type = 'true_false' THEN 1 END) as tf_count,
                COUNT(CASE WHEN question_type = 'short_answer' THEN 1 END) as short_answer_count
            FROM quiz_questions
            WHERE materi_id = :materi_id AND deleted_at IS NULL
        ");
        $stmt->execute([':materi_id' => $materiId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Restore deleted question
     *
     * @param int $id
     *
     * @return bool
     */
    public function restore(int $id): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE quiz_questions
            SET deleted_at = NULL, deleted_by = NULL
            WHERE id = :id
        ');
        return $stmt->execute([':id' => $id]);
    }
}
