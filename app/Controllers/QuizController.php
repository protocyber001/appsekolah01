<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * QuizController — Quiz Management & Grading
 * ═══════════════════════════════════════════════════════════════════════════
 * Handle quiz CRUD, student submissions, and auto-grading
 * ═══════════════════════════════════════════════════════════════════════════
 */
class QuizController
{
    private QuizQuestionModel $questionModel;
    private QuizOptionModel $optionModel;
    private QuizAnswerModel $answerModel;
    private SubmissionModel $submissionModel;

    public function __construct()
    {
        $this->questionModel = new QuizQuestionModel();
        $this->optionModel = new QuizOptionModel();
        $this->answerModel = new QuizAnswerModel();
        $this->submissionModel = new SubmissionModel();
    }

    /**
     * Store quiz questions & options from form input
     * Called from MateriController::store() when tipe='kuis'
     *
     * @param int $materiId
     * @param array $quizData [ 'questions' => [ 0 => ['text' => '...', 'type' => 'multiple_choice',
     * 'options' => ['A' => 'text', 'B' => '...'], 'correct' => 'A', 'points' => 10], ... ] ]
     *
     * @return bool
     */
    public function store(int $materiId, array $quizData): bool
    {
        try {
            if (empty($quizData['questions'])) {
                throw new Exception('Tidak ada pertanyaan quiz');
            }

            $questions = $quizData['questions'];
            $questionNumber = 1;

            foreach ($questions as $q) {
                // Create question
                $questionId = $this->questionModel->create([
                    'materi_id' => $materiId,
                    'question_number' => $questionNumber++,
                    'question_text' => $q['text'] ?? '',
                    'question_type' => $q['type'] ?? 'multiple_choice',
                    'points' => $q['points'] ?? 10,
                    'explanation' => $q['explanation'] ?? null,
                                        'is_graded_automatically' => in_array(
                                            $q['type'] ?? 'multiple_choice',
                                            ['multiple_choice',
                                            'true_false'],
                                        ) ? 1 : 0,
                ]);

                if (!$questionId) {
                    throw new Exception('Gagal membuat pertanyaan');
                }

                // Create options (for MCQ & True/False)
                if (isset($q['options']) && is_array($q['options'])) {
                    $correctAnswer = $q['correct'] ?? null;

                    foreach ($q['options'] as $optionLetter => $optionText) {
                        $isCorrect = ($optionLetter === $correctAnswer) ? 1 : 0;

                        $this->optionModel->createOption(
                            $questionId,
                            $optionLetter,
                            $optionText,
                            $isCorrect === 1
                        );
                    }
                }
            }

            return true;
        } catch (Exception $e) {
            error_log('QuizController::store() Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all questions with options for a quiz (materi)
     *
     * @param int $materiId
     *
     * @return array
     */
    public function getQuiz(int $materiId): array
    {
        $questions = $this->questionModel->getWithOptionsByMateri($materiId);

        // Add options to each question
        foreach ($questions as &$q) {
            if ($q['question_type'] !== 'essay' && $q['question_type'] !== 'short_answer') {
                $q['options'] = $this->optionModel->getByQuestion($q['id']);
            }
        }

        return $questions;
    }

    /**
     * Submit student quiz answers
     *
     * @param int $submissionId
     * @param int $materiId
     * @param array $answers [questionId => studentAnswer, ...]
     *
     * @return bool
     */
    public function submitAnswers(int $submissionId, int $materiId, array $answers): bool
    {
        try {
            // Get all questions to auto-grade MCQ
            $questions = $this->questionModel->getByMateri($materiId);

            foreach ($answers as $questionId => $studentAnswer) {
                // Save answer
                $answerId = $this->answerModel->saveAnswer(
                    $submissionId,
                    (int) $questionId,
                    $studentAnswer,
                );

                // Find question details
                $question = null;
                foreach ($questions as $q) {
                    if ($q['id'] == $questionId) {
                        $question = $q;
                        break;
                    }
                }

                if (!$question) {
                    continue;
                }

                // Auto-grade MCQ & True/False
                if (in_array($question['question_type'], ['multiple_choice', 'true_false'])) {
                    $correctOption = $this->optionModel->getCorrectOption((int) $questionId);
                    $isCorrect = ($correctOption
                        && $correctOption['option_letter'] === strtoupper($studentAnswer));
                    $pointsEarned = $isCorrect ? $question['points'] : 0;

                    $this->answerModel->gradeAnswer(
                        $answerId,
                        $isCorrect,
                        $pointsEarned
                    );
                }
            }

            // Update submission status
            $this->submissionModel->update($submissionId, [
                'status' => 'submitted',
                'submitted_at' => date('Y-m-d H:i:s'),
            ]);

            return true;
        } catch (Exception $e) {
            error_log('QuizController::submitAnswers() Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get quiz results for a submission
     *
     * @param int $submissionId
     * @param int $materiId
     *
     * @return array ['total_questions' => ..., 'answered' => ..., 'correct' => ..., 'score' => ...,
     * 'percentage' => ..., 'questions' => [...]]
     */
    public function getResults(int $submissionId, int $materiId): array
    {
        try {
            $questions = $this->questionModel->getByMateri($materiId);
            $answers = $this->answerModel->getBySubmission($submissionId);

            $results = [
                'total_questions' => count($questions),
                'answered' => 0,
                'graded' => 0,
                'correct' => 0,
                'total_points' => 0,
                'earned_points' => 0,
                'percentage' => 0,
                'questions' => [],
            ];

            // Map answers by question ID
            $answerMap = [];
            foreach ($answers as $answer) {
                $answerMap[$answer['pertanyaan_id']] = $answer;
                if (!is_null($answer['student_answer'])) {
                    $results['answered']++;
                }
                if (!is_null($answer['is_correct'])) {
                    $results['graded']++;
                    if ($answer['is_correct']) {
                        $results['correct']++;
                    }
                }
            }

            // Build detailed question results
            foreach ($questions as $q) {
                $answer = $answerMap[$q['id']] ?? null;
                $results['total_points'] += $q['points'];

                $questionResult = [
                    'id' => $q['id'],
                    'question_text' => $q['question_text'],
                    'question_type' => $q['question_type'],
                    'points' => $q['points'],
                    'student_answer' => $answer['student_answer'] ?? null,
                    'is_correct' => $answer['is_correct'] ?? null,
                    'points_earned' => $answer['points_earned'] ?? 0,
                ];

                if ($answer && isset($answer['is_correct'])) {
                    $results['earned_points'] += $answer['points_earned'] ?? 0;
                }

                // Add options for MCQ review
                if (
                    $q['question_type'] === 'multiple_choice'
                    || $q['question_type'] === 'true_false'
                ) {
                    $questionResult['options'] = $this->optionModel->getByQuestion($q['id']);
                }

                $results['questions'][] = $questionResult;
            }

            // Calculate percentage
            if ($results['total_points'] > 0) {
                $results['percentage'] = round(
                    ($results['earned_points'] / $results['total_points']) * 100,
                    2,
                );
            }

            return $results;
        } catch (Exception $e) {
            error_log('QuizController::getResults() Error: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Grade manual essay/short answer
     *
     * @param int $answerId
     * @param bool $isCorrect
     * @param int $pointsEarned
     * @param int|null $gradedBy (teacher ID)
     *
     * @return bool
     */
    public function gradeAnswer(
        int $answerId,
        bool $isCorrect,
        int $pointsEarned,
        ?int $gradedBy = null,
    ): bool {
        return $this->answerModel->gradeAnswer($answerId, $isCorrect, $pointsEarned, $gradedBy);
    }

    /**
     * Get pending questions needing manual grading
     *
     * @param int $materiId
     *
     * @return array
     */
    public function getPendingGrading(int $materiId): array
    {
        try {
            // Use a temporary PDO connection (models don't expose theirs publicly)
            $pdo = new PDO(
                'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
                'root',
                'Dvqfgjv9aWnkxxt'
            );

            $stmt = $pdo->prepare("
                SELECT qa.id, qa.submission_id, qa.pertanyaan_id, qa.student_answer,
                       qq.question_text, qq.question_type, qq.points,
                       s.submitted_at
                FROM quiz_answers qa
                JOIN quiz_questions qq ON qa.pertanyaan_id = qq.id
                JOIN submissions s ON qa.submission_id = s.id
                WHERE qq.materi_id = :materi_id
                AND qq.question_type IN ('essay', 'short_answer')
                AND qa.is_correct IS NULL
                ORDER BY s.submitted_at ASC
            ");
            $stmt->execute([':materi_id' => $materiId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('QuizController::getPendingGrading() Error: ' . $e->getMessage());
            return [];
        }
    }
}
