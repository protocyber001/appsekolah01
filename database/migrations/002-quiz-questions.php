<?php
/**
 * ════════════════════════════════════════════════════════════════════════════
 * Migration: Create quiz_questions & quiz_options Tables
 * ════════════════════════════════════════════════════════════════════════════
 * 
 * Normalizes quiz data from denormalized JSON in materi.konten
 * to properly structured relational tables
 * 
 * Run: php database/migrations/002-quiz-questions.php
 * ════════════════════════════════════════════════════════════════════════════
 */

class QuizQuestionsMigration
{
    private $pdo;
    private $dbConfig = [
        'host' => 'localhost',
        'port' => 3306,
        'dbname' => 'sekolah_db',
        'user' => 'root',
        'password' => 'Dvqfgjv9aWnkxxt'
    ];

    public function __construct()
    {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $this->dbConfig['host'],
                $this->dbConfig['port'],
                $this->dbConfig['dbname']
            );
            $this->pdo = new PDO($dsn, $this->dbConfig['user'], $this->dbConfig['password']);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }

    public function up(): void
    {
        echo "═════════════════════════════════════════════════════════════════\n";
        echo "Running Migration: Create quiz_questions & quiz_options Tables\n";
        echo "═════════════════════════════════════════════════════════════════\n\n";

        try {
            // 1. Create quiz_questions table
            echo "1️⃣  Creating quiz_questions table...\n";
            $this->createQuizQuestionsTable();
            echo "   ✅ quiz_questions table created successfully\n\n";

            // 2. Create quiz_options table
            echo "2️⃣  Creating quiz_options table...\n";
            $this->createQuizOptionsTable();
            echo "   ✅ quiz_options table created successfully\n\n";

            // 3. Create quiz_answers table (for student answers)
            echo "3️⃣  Creating quiz_answers table...\n";
            $this->createQuizAnswersTable();
            echo "   ✅ quiz_answers table created successfully\n\n";

            echo "═════════════════════════════════════════════════════════════════\n";
            echo "✅ Migration completed successfully!\n";
            echo "═════════════════════════════════════════════════════════════════\n";

        } catch (Exception $e) {
            echo "\n❌ Migration failed: " . $e->getMessage() . "\n";
            echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
            throw $e;
        }
    }

    private function createQuizQuestionsTable(): void
    {
        $sql = <<<SQL
        CREATE TABLE IF NOT EXISTS quiz_questions (
            id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
            materi_id INT UNSIGNED NOT NULL,
            question_number INT NOT NULL COMMENT 'Order in quiz',
            question_text VARCHAR(1000) NOT NULL,
            question_type ENUM('multiple_choice', 'essay', 'true_false', 'short_answer') DEFAULT 'multiple_choice',
            points INT DEFAULT 10 COMMENT 'Points for this question',
            explanation TEXT COMMENT 'Explanation shown after answering',
            
            -- For auto-grading validation
            is_graded_automatically TINYINT DEFAULT 1,
            correct_answer_text VARCHAR(1000) COMMENT 'Correct answer for essay/short_answer',
            
            -- Metadata
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at TIMESTAMP NULL,
            deleted_by INT NULL,
            
            -- Indexes
            INDEX idx_materi (materi_id),
            INDEX idx_type (question_type),
            UNIQUE KEY uq_materi_question (materi_id, question_number),
            FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        COMMENT='Normalized quiz questions - one row per question';
        SQL;

        $this->pdo->exec($sql);
    }

    private function createQuizOptionsTable(): void
    {
        $sql = <<<SQL
        CREATE TABLE IF NOT EXISTS quiz_options (
            id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
            pertanyaan_id INT UNSIGNED NOT NULL,
            option_letter CHAR(1) NOT NULL COMMENT 'A, B, C, D, E, etc',
            option_text VARCHAR(1000) NOT NULL,
            is_correct TINYINT DEFAULT 0,
            
            -- Metadata
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            
            -- Indexes
            INDEX idx_question (pertanyaan_id),
            UNIQUE KEY uq_question_letter (pertanyaan_id, option_letter),
            FOREIGN KEY (pertanyaan_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        COMMENT='Multiple choice options for quiz questions';
        SQL;

        $this->pdo->exec($sql);
    }

    private function createQuizAnswersTable(): void
    {
        $sql = <<<SQL
        CREATE TABLE IF NOT EXISTS quiz_answers (
            id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
            submission_id INT UNSIGNED NOT NULL,
            pertanyaan_id INT UNSIGNED NOT NULL,
            student_answer VARCHAR(1000) COMMENT 'Student answer (letter, text, or JSON)',
            is_correct TINYINT,
            points_earned INT UNSIGNED,
            
            -- Metadata
            answered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            graded_at TIMESTAMP NULL,
            graded_by INT UNSIGNED NULL,
            
            -- Indexes
            INDEX idx_submission (submission_id),
            INDEX idx_question (pertanyaan_id),
            UNIQUE KEY uq_submission_question (submission_id, pertanyaan_id),
            FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
            FOREIGN KEY (pertanyaan_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
            FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        COMMENT='Student answers to quiz questions - tracks each answer per question';
        SQL;

        $this->pdo->exec($sql);
    }

    public function down(): void
    {
        echo "Rolling back migration...\n";

        try {
            $this->pdo->exec("DROP TABLE IF EXISTS quiz_answers");
            echo "✅ Dropped quiz_answers table\n";

            $this->pdo->exec("DROP TABLE IF EXISTS quiz_options");
            echo "✅ Dropped quiz_options table\n";

            $this->pdo->exec("DROP TABLE IF EXISTS quiz_questions");
            echo "✅ Dropped quiz_questions table\n";

            echo "✅ Rollback completed\n";
        } catch (Exception $e) {
            echo "❌ Rollback failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
}

// Run migration
if (php_sapi_name() === 'cli') {
    $migration = new QuizQuestionsMigration();
    
    // Check for arguments
    $action = $argv[1] ?? 'up';
    
    if ($action === 'down') {
        $migration->down();
    } else {
        $migration->up();
    }
}
