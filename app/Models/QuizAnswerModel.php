<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QuizAnswerModel — Student Quiz Answers
 * ═══════════════════════════════════════════════════════════════════════════
 * Track and grade student answers to quiz questions
 * ═══════════════════════════════════════════════════════════════════════════
 */
class QuizAnswerModel extends Model
{
    protected string $table = 'quiz_answers';
    protected bool $softDelete = false;

    /**
     * Save student answer
     *
     * @param int $submissionId
     * @param int $questionId
     * @param string $studentAnswer
     *
     * @return int Answer ID
     */
    public function saveAnswer(int $submissionId, int $questionId, string $studentAnswer): int
    {
        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO quiz_answers (submission_id, pertanyaan_id, student_answer, answered_at)
                VALUES (:submission_id, :pertanyaan_id, :student_answer, NOW())
            ');

            $result = $stmt->execute([
                ':submission_id' => $submissionId,
                ':pertanyaan_id' => $questionId,
                ':student_answer' => $studentAnswer,
            ]);

            return $result ? (int) $this->pdo->lastInsertId() : 0;
        } catch (Exception $e) {
            // If duplicate, update instead
            if (strpos($e->getMessage(), '1062') !== false) {
                $stmt = $this->pdo->prepare('
                    UPDATE quiz_answers 
                    SET student_answer = :student_answer, answered_at = NOW()
                    WHERE submission_id = :submission_id AND pertanyaan_id = :pertanyaan_id
                ');
                $stmt->execute([
                    ':submission_id' => $submissionId,
                    ':pertanyaan_id' => $questionId,
                    ':student_answer' => $studentAnswer,
                ]);
                return 0;
            }
            throw $e;
        }
    }

    /**
     * Get student answer for a question
     *
     * @param int $submissionId
     * @param int $questionId
     *
     * @return array|null
     */
    public function getAnswer(int $submissionId, int $questionId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT qa.*,
                   qq.question_text, qq.question_type, qq.points,
                   GROUP_CONCAT(qo.option_letter) as available_options
            FROM quiz_answers qa
            JOIN quiz_questions qq ON qa.pertanyaan_id = qq.id
            LEFT JOIN quiz_options qo ON qq.id = qo.pertanyaan_id
            WHERE qa.submission_id = :submission_id AND qa.pertanyaan_id = :pertanyaan_id
            GROUP BY qa.id
        ');
        $stmt->execute([
            ':submission_id' => $submissionId,
            ':pertanyaan_id' => $questionId,
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get all answers for a submission
     *
     * @param int $submissionId
     *
     * @return array
     */
    public function getBySubmission(int $submissionId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT qa.*,
                   qq.question_text, qq.question_type, qq.points,
                   qq.question_number
            FROM quiz_answers qa
            JOIN quiz_questions qq ON qa.pertanyaan_id = qq.id
            WHERE qa.submission_id = :submission_id
            ORDER BY qq.question_number ASC
        ');
        $stmt->execute([':submission_id' => $submissionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Grade answer (auto or manual)
     *
     * @param int $answerId
     * @param bool $isCorrect
     * @param int|null $pointsEarned
     * @param int|null $gradedBy
     *
     * @return bool
     */
    public function gradeAnswer(
        int $answerId,
        bool $isCorrect,
        ?int $pointsEarned = null,
        ?int $gradedBy = null,
    ): bool {
        $stmt = $this->pdo->prepare('
            UPDATE quiz_answers
            SET is_correct = :is_correct,
                points_earned = :points_earned,
                graded_at = NOW(),
                graded_by = :graded_by
            WHERE id = :id
        ');

        return $stmt->execute([
            ':id' => $answerId,
            ':is_correct' => (int) $isCorrect,
            ':points_earned' => $pointsEarned,
            ':graded_by' => $gradedBy ?? ($_SESSION['user']['id'] ?? null),
        ]);
    }

    /**
     * Auto-grade MCQ answer
     *
     * @param int $questionId
     * @param string $studentAnswer (letter: A, B, C, D)
     *
     * @return array ['is_correct' => bool, 'points' => int]
     */
    public function autoGradeMcq(int $questionId, string $studentAnswer): array
    {
        $stmt = $this->pdo->prepare('
            SELECT qq.points,
                   CASE
                       WHEN qo.is_correct = 1 THEN 1
                       ELSE 0
                   END as is_correct
            FROM quiz_questions qq
            LEFT JOIN quiz_options qo ON qq.id = qo.pertanyaan_id
                AND qo.option_letter = :student_answer
            WHERE qq.id = :pertanyaan_id
            LIMIT 1
        ');
        $stmt->execute([
            ':pertanyaan_id' => $questionId,
            ':student_answer' => strtoupper($studentAnswer),
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            return ['is_correct' => false, 'points' => 0];
        }

        return [
            'is_correct' => (bool) $result['is_correct'],
            'points' => $result['is_correct'] ? (int) $result['points'] : 0,
        ];
    }

    /**
     * Get submission score summary
     *
     * @param int $submissionId
     *
     * @return array
     */
    public function getSubmissionScore(int $submissionId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT
                COUNT(*) as total_answered,
                SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct_count,
                COUNT(CASE WHEN is_correct IS NULL THEN 1 END) as ungraded_count,
                SUM(points_earned) as total_points,
                SUM(qq.points) as max_points,
                ROUND(SUM(points_earned) / SUM(qq.points) * 100, 2) as percentage
            FROM quiz_answers qa
            JOIN quiz_questions qq ON qa.pertanyaan_id = qq.id
            WHERE qa.submission_id = :submission_id
        ');
        $stmt->execute([':submission_id' => $submissionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Count answered questions in submission
     *
     * @param int $submissionId
     *
     * @return int
     */
    public function countAnswered(int $submissionId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as count FROM quiz_answers WHERE submission_id = :submission_id
        ');
        $stmt->execute([':submission_id' => $submissionId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($result['count'] ?? 0);
    }

    /**
     * Count graded answers in submission
     *
     * @param int $submissionId
     *
     * @return int
     */
    public function countGraded(int $submissionId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as count FROM quiz_answers
            WHERE submission_id = :submission_id AND is_correct IS NOT NULL
        ');
        $stmt->execute([':submission_id' => $submissionId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($result['count'] ?? 0);
    }

    /**
     * Check if submission is fully graded
     *
     * @param int $submissionId
     *
     * @return bool
     */
    public function isFullyGraded(int $submissionId): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as ungraded_count
            FROM quiz_answers
            WHERE submission_id = :submission_id AND is_correct IS NULL
        ');
        $stmt->execute([':submission_id' => $submissionId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($result['ungraded_count'] ?? 0) === 0;
    }
}
