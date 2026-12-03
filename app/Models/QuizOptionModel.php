<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QuizOptionModel — Quiz Multiple Choice Options
 * ═══════════════════════════════════════════════════════════════════════════
 * CRUD operations for quiz options (multiple choice answers)
 * ═══════════════════════════════════════════════════════════════════════════
 */
class QuizOptionModel extends Model
{
    protected string $table = 'quiz_options';
    protected bool $softDelete = false; // Options don't use soft delete

    /**
     * Get options for a question
     *
     * @param int $questionId
     *
     * @return array
     */
    public function getByQuestion(int $questionId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, option_letter, option_text, is_correct
            FROM quiz_options
            WHERE pertanyaan_id = :pertanyaan_id
            ORDER BY option_letter ASC
        ');
        $stmt->execute([':pertanyaan_id' => $questionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get correct option for a question
     *
     * @param int $questionId
     *
     * @return array|null
     */
    public function getCorrectOption(int $questionId): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT id, option_letter, option_text
            FROM quiz_options
            WHERE pertanyaan_id = :pertanyaan_id AND is_correct = 1
            LIMIT 1
        ');
        $stmt->execute([':pertanyaan_id' => $questionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Create new option
     *
     * @param int $questionId
     * @param string $optionLetter (A, B, C, D, E)
     * @param string $optionText
     * @param bool $isCorrect
     *
     * @return int Option ID
     */
    public function createOption(
        int $questionId,
        string $optionLetter,
        string $optionText,
        bool $isCorrect = false,
    ): int {
        $stmt = $this->pdo->prepare('
            INSERT INTO quiz_options (pertanyaan_id, option_letter, option_text, is_correct)
            VALUES (:pertanyaan_id, :option_letter, :option_text, :is_correct)
        ');

        $result = $stmt->execute([
            ':pertanyaan_id' => $questionId,
            ':option_letter' => strtoupper($optionLetter),
            ':option_text' => $optionText,
            ':is_correct' => (int) $isCorrect,
        ]);

        return $result ? (int) $this->pdo->lastInsertId() : 0;
    }

    /**
     * Create multiple options at once
     *
     * @param int $questionId
     * @param array $options [['letter' => 'A', 'text' => '...', 'correct' => false], ...]
     *
     * @return array Created option IDs
     */
    public function createBatch(int $questionId, array $options): array
    {
        $ids = [];

        foreach ($options as $option) {
            $id = $this->createOption(
                $questionId,
                $option['letter'] ?? 'A',
                $option['text'] ?? '',
                $option['correct'] ?? false
            );
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * Update option
     *
     * @param int $id
     * @param array $data
     *
     * @return bool
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE quiz_options
            SET option_text = COALESCE(:option_text, option_text),
                is_correct = COALESCE(:is_correct, is_correct)
            WHERE id = :id
        ');

        return $stmt->execute([
            ':id' => $id,
            ':option_text' => $data['option_text'] ?? null,
            ':is_correct' => isset($data['is_correct']) ? (int) $data['is_correct'] : null,
        ]);
    }

    /**
     * Delete option
     *
     * @param int $id
     *
     * @return bool
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM quiz_options WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Delete all options for a question
     *
     * @param int $questionId
     *
     * @return bool
     */
    public function deleteByQuestion(int $questionId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM quiz_options WHERE pertanyaan_id = :pertanyaan_id'
        );
        return $stmt->execute([':pertanyaan_id' => $questionId]);
    }

    /**
     * Set correct answer for a question
     * (Only one can be correct for MCQ)
     *
     * @param int $questionId
     * @param string $correctLetter
     *
     * @return bool
     */
    public function setCorrectAnswer(int $questionId, string $correctLetter): bool
    {
        // First unset all
        $stmt = $this->pdo->prepare('
            UPDATE quiz_options SET is_correct = 0 WHERE pertanyaan_id = :pertanyaan_id
        ');
        $stmt->execute([':pertanyaan_id' => $questionId]);

        // Then set the correct one
        $stmt = $this->pdo->prepare('
            UPDATE quiz_options
            SET is_correct = 1
            WHERE pertanyaan_id = :pertanyaan_id AND option_letter = :letter
        ');

        return $stmt->execute([
            ':pertanyaan_id' => $questionId,
            ':letter' => strtoupper($correctLetter),
        ]);
    }

    /**
     * Count options for a question
     *
     * @param int $questionId
     *
     * @return int
     */
    public function countByQuestion(int $questionId): int
    {
        $stmt = $this->pdo->prepare('
            SELECT COUNT(*) as count FROM quiz_options WHERE pertanyaan_id = :pertanyaan_id
        ');
        $stmt->execute([':pertanyaan_id' => $questionId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($result['count'] ?? 0);
    }
}
