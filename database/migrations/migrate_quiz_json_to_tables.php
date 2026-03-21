<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MIGRATION: JSON Quiz Data → Normalized Tables
 * ═══════════════════════════════════════════════════════════════════════════
 * Converts existing denormalized quiz data (JSON in materi.konten) to
 * normalized structure (quiz_questions, quiz_options, quiz_answers tables)
 * 
 * Run: php database/migrations/migrate_quiz_json_to_tables.php
 * ═══════════════════════════════════════════════════════════════════════════
 */

// Define constants
define('ROOT_PATH', __DIR__ . '/../../');
define('APP_PATH', __DIR__ . '/../../app/');
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'sekolah_db');
define('DB_USER', 'root');
define('DB_PASS', 'Dvqfgjv9aWnkxxt');

require __DIR__ . '/../../app/Config/database.php';
require __DIR__ . '/../../app/Core/Model.php';
require __DIR__ . '/../../app/Models/QuizQuestionModel.php';
require __DIR__ . '/../../app/Models/QuizOptionModel.php';

class QuizJsonMigration
{
    private PDO $pdo;
    private QuizQuestionModel $questionModel;
    private QuizOptionModel $optionModel;
    private int $totalMigrated = 0;
    private array $errors = [];

    public function __construct()
    {
        // Connect to database directly
        try {
            $this->pdo = new PDO(
                "mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4",
                'root',
                'Dvqfgjv9aWnkxxt'
            );
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (Exception $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
        
        $this->questionModel = new QuizQuestionModel();
        $this->optionModel = new QuizOptionModel();
    }

    public function migrate(): void
    {
        echo "╔═══════════════════════════════════════════════════════════════════════╗\n";
        echo "║        MIGRATE QUIZ: JSON → NORMALIZED TABLES                         ║\n";
        echo "╠═══════════════════════════════════════════════════════════════════════╣\n\n";

        try {
            // Get all kuis materi with JSON data
            $stmt = $this->pdo->prepare("
                SELECT id, judul, konten
                FROM materi
                WHERE tipe = 'kuis'
                AND konten IS NOT NULL
                AND konten != ''
                AND konten != '{}'
            ");
            $stmt->execute();
            $materiList = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($materiList)) {
                echo "ℹ️  Tidak ada quiz data untuk dimigrasikan\n";
                return;
            }

            echo "📚 Ditemukan: " . count($materiList) . " quiz materi\n\n";

            foreach ($materiList as $materi) {
                echo "──────────────────────────────────────────────────────────────────────\n";
                echo "📝 Materi: {$materi['judul']} (ID: {$materi['id']})\n";

                try {
                    $quizData = json_decode($materi['konten'], true);

                    if (json_last_error() !== JSON_ERROR_NONE) {
                        throw new Exception("Invalid JSON: " . json_last_error_msg());
                    }

                    if (empty($quizData['questions'])) {
                        echo "   ⚠️  Tidak ada questions di JSON, skip\n\n";
                        continue;
                    }

                    // Check if already migrated
                    $stmt = $this->pdo->prepare("
                        SELECT COUNT(*) as count
                        FROM quiz_questions
                        WHERE materi_id = :materi_id
                    ");
                    $stmt->execute([':materi_id' => $materi['id']]);
                    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($existing['count'] > 0) {
                        echo "   ⏭️  Sudah dimigrasikan ({$existing['count']} pertanyaan), skip\n\n";
                        continue;
                    }

                    // Migrate questions
                    $questionCount = 0;
                    $questionNumber = 1;

                    foreach ($quizData['questions'] as $q) {
                        try {
                            $questionId = $this->questionModel->create([
                                'materi_id' => $materi['id'],
                                'question_number' => $questionNumber++,
                                'question_text' => $q['text'] ?? $q['question'] ?? '',
                                'question_type' => $this->normalizeQuestionType($q['type'] ?? 'multiple_choice'),
                                'points' => $q['points'] ?? 10,
                                'explanation' => $q['explanation'] ?? null,
                                'is_graded_automatically' => in_array(
                                    $q['type'] ?? 'multiple_choice',
                                    ['multiple_choice', 'true_false', 'mcq']
                                ) ? 1 : 0
                            ]);

                            if ($questionId) {
                                // Migrate options (for MCQ)
                                if (isset($q['options']) && is_array($q['options'])) {
                                    $correctAnswer = $q['correct'] ?? $q['answer'] ?? null;

                                    foreach ($q['options'] as $idx => $optionText) {
                                        $optionLetter = chr(65 + $idx); // A, B, C, D, ...

                                        // Check if this is the correct answer
                                        $isCorrect = false;
                                        if (is_int($correctAnswer) && $correctAnswer === $idx) {
                                            $isCorrect = true;
                                        } elseif (is_string($correctAnswer) && strtoupper($correctAnswer) === $optionLetter) {
                                            $isCorrect = true;
                                        }

                                        $this->optionModel->createOption(
                                            $questionId,
                                            $optionLetter,
                                            $optionText,
                                            $isCorrect
                                        );
                                    }
                                }

                                $questionCount++;
                                $qNum = $questionNumber - 1;
                                $qText = $q['text'] ?? '';
                                echo "   ✅ Q{$qNum}: {$qText}\n";
                            }
                        } catch (Exception $e) {
                            $msg = "Error migrating question: " . $e->getMessage();
                            echo "   ❌ $msg\n";
                            $this->errors[] = $msg;
                        }
                    }

                    echo "\n   📊 Total migrated: $questionCount questions\n\n";
                    $this->totalMigrated += $questionCount;

                } catch (Exception $e) {
                    $msg = "Error processing materi {$materi['id']}: " . $e->getMessage();
                    echo "   ❌ $msg\n\n";
                    $this->errors[] = $msg;
                }
            }

            // Summary
            echo "╠═══════════════════════════════════════════════════════════════════════╣\n";
            echo "✅ Migration completed!\n";
            echo "   Total questions migrated: {$this->totalMigrated}\n";

            if (!empty($this->errors)) {
                echo "\n⚠️  Errors encountered: " . count($this->errors) . "\n";
                foreach ($this->errors as $error) {
                    echo "   • $error\n";
                }
            }

            echo "╚═══════════════════════════════════════════════════════════════════════╝\n";

        } catch (Exception $e) {
            echo "❌ Fatal Error: " . $e->getMessage() . "\n";
            exit(1);
        }
    }

    /**
     * Normalize question type from various formats
     * 
     * @param string $type
     * @return string
     */
    private function normalizeQuestionType(string $type): string
    {
        $type = strtolower(trim($type));
        $map = [
            'mcq' => 'multiple_choice',
            'pilihan_ganda' => 'multiple_choice',
            'multiple' => 'multiple_choice',
            'choice' => 'multiple_choice',
            'essay' => 'essay',
            'uraian' => 'essay',
            'true_false' => 'true_false',
            'benar_salah' => 'true_false',
            'true/false' => 'true_false',
            'short_answer' => 'short_answer',
            'pendek' => 'short_answer'
        ];

        return $map[$type] ?? 'multiple_choice';
    }
}

// Run migration
if (php_sapi_name() === 'cli') {
    try {
        $migration = new QuizJsonMigration();
        $migration->migrate();
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
        exit(1);
    }
} else {
    die("This script must be run from command line");
}
