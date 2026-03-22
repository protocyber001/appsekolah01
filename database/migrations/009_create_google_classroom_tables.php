<?php

/**
 * Migration 009 — Google Classroom Integration Tables
 * Stores Google Classroom credentials, class mappings, and sync history
 * 
 * Jalankan: php database/migrations/009_create_google_classroom_tables.php up
 */

// ── Load .env file constants ────────────────────────────────────────────────────
$envFile = __DIR__ . '/../../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$key, $val] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($val, " \t\n\r\0\x0B\"'");
    }
}

// ── Database Connection ─────────────────────────────────────────────────────────
$host = $_ENV['DB_HOST'] ?? 'localhost';
$port = $_ENV['DB_PORT'] ?? '3306';
$name = $_ENV['DB_NAME'] ?? 'sekolah_db';
$user = $_ENV['DB_USER'] ?? 'root';
$pass = $_ENV['DB_PASS'] ?? '';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("❌ Koneksi database gagal: " . $e->getMessage() . PHP_EOL);
}

class CreateGoogleClassroomTables
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function up()
    {
        try {
            // 1. Google Classroom Settings (one record per school)
            $sql1 = "
            CREATE TABLE IF NOT EXISTS google_classroom_settings (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                is_enabled BOOLEAN DEFAULT FALSE,
                client_id VARCHAR(512),
                client_secret VARCHAR(512),
                redirect_uri VARCHAR(512),
                refresh_token LONGTEXT,
                access_token LONGTEXT,
                access_token_expires_at DATETIME,
                sync_interval_minutes INT DEFAULT 60,
                last_sync_at DATETIME,
                sync_status ENUM('idle', 'running', 'error') DEFAULT 'idle',
                sync_error_message LONGTEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_settings (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // 2. Kelas to Google Classroom Mapping
            $sql2 = "
            CREATE TABLE IF NOT EXISTS google_classroom_mapping (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                kelas_id INT UNSIGNED NOT NULL UNIQUE,
                google_classroom_id VARCHAR(100) NOT NULL UNIQUE,
                google_section_id VARCHAR(100),
                google_owner_email VARCHAR(255),
                mapped_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_sync_at DATETIME,
                sync_status ENUM('pending', 'synced', 'error') DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
                INDEX idx_google_classroom_id (google_classroom_id),
                INDEX idx_sync_status (sync_status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // 3. Guru to Google Classroom Teacher Mapping
            $sql3 = "
            CREATE TABLE IF NOT EXISTS google_classroom_teachers (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                guru_id INT UNSIGNED NOT NULL,
                google_classroom_mapping_id INT UNSIGNED NOT NULL,
                google_user_id VARCHAR(100),
                google_email VARCHAR(255),
                synced_at DATETIME,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_guru_classroom (guru_id, google_classroom_mapping_id),
                FOREIGN KEY (guru_id) REFERENCES guru(id) ON DELETE CASCADE,
                FOREIGN KEY (google_classroom_mapping_id) REFERENCES google_classroom_mapping(id) ON DELETE CASCADE,
                INDEX idx_google_user_id (google_user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // 4. Siswa to Google Classroom Student Mapping
            $sql4 = "
            CREATE TABLE IF NOT EXISTS google_classroom_students (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                siswa_id INT UNSIGNED NOT NULL,
                google_classroom_mapping_id INT UNSIGNED NOT NULL,
                google_user_id VARCHAR(100),
                google_email VARCHAR(255),
                enrollment_state ENUM('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
                synced_at DATETIME,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_siswa_classroom (siswa_id, google_classroom_mapping_id),
                FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
                FOREIGN KEY (google_classroom_mapping_id) REFERENCES google_classroom_mapping(id) ON DELETE CASCADE,
                INDEX idx_google_user_id (google_user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // 5. Work (Assignment/Quiz) to Google Classroom Coursework Mapping
            $sql5 = "
            CREATE TABLE IF NOT EXISTS google_classroom_works (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                materi_id INT UNSIGNED NOT NULL,
                google_classroom_mapping_id INT UNSIGNED NOT NULL,
                google_coursework_id VARCHAR(100) NOT NULL UNIQUE,
                title VARCHAR(255),
                description LONGTEXT,
                due_date DATETIME,
                max_points DECIMAL(5,2),
                state ENUM('DRAFT', 'PUBLISHED', 'DONE') DEFAULT 'DRAFT',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                deleted_at DATETIME NULL,
                FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE CASCADE,
                FOREIGN KEY (google_classroom_mapping_id) REFERENCES google_classroom_mapping(id) ON DELETE CASCADE,
                INDEX idx_google_coursework_id (google_coursework_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // 6. Student Submission & Grade Sync History
            $sql6 = "
            CREATE TABLE IF NOT EXISTS google_classroom_submissions (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                submission_id INT UNSIGNED NOT NULL,
                google_classroom_work_id INT UNSIGNED NOT NULL,
                google_student_submission_id VARCHAR(100) NOT NULL UNIQUE,
                google_student_id VARCHAR(100),
                state ENUM('CREATED', 'TURNED_IN', 'RETURNED', 'RECLAIMED_BY_STUDENT') DEFAULT 'CREATED',
                assigned_grade DECIMAL(5,2),
                grade_synced_at DATETIME,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_submission_google (submission_id, google_classroom_work_id),
                FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
                FOREIGN KEY (google_classroom_work_id) REFERENCES google_classroom_works(id) ON DELETE CASCADE,
                INDEX idx_google_student_submission_id (google_student_submission_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // 7. Sync Log (untuk audit dan troubleshooting)
            $sql7 = "
            CREATE TABLE IF NOT EXISTS google_classroom_sync_logs (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                google_classroom_mapping_id INT UNSIGNED,
                action VARCHAR(50),
                status ENUM('success', 'failed', 'partial') DEFAULT 'success',
                message TEXT,
                records_processed INT DEFAULT 0,
                records_failed INT DEFAULT 0,
                duration_seconds INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (google_classroom_mapping_id) REFERENCES google_classroom_mapping(id) ON DELETE SET NULL,
                INDEX idx_status (status),
                INDEX idx_action (action),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ";

            // Execute all CREATE TABLE statements
            $this->pdo->exec($sql1);
            echo "✓ Tabel 'google_classroom_settings' berhasil dibuat." . PHP_EOL;

            $this->pdo->exec($sql2);
            echo "✓ Tabel 'google_classroom_mapping' berhasil dibuat." . PHP_EOL;

            $this->pdo->exec($sql3);
            echo "✓ Tabel 'google_classroom_teachers' berhasil dibuat." . PHP_EOL;

            $this->pdo->exec($sql4);
            echo "✓ Tabel 'google_classroom_students' berhasil dibuat." . PHP_EOL;

            $this->pdo->exec($sql5);
            echo "✓ Tabel 'google_classroom_works' berhasil dibuat." . PHP_EOL;

            $this->pdo->exec($sql6);
            echo "✓ Tabel 'google_classroom_submissions' berhasil dibuat." . PHP_EOL;

            $this->pdo->exec($sql7);
            echo "✓ Tabel 'google_classroom_sync_logs' berhasil dibuat." . PHP_EOL;

            echo PHP_EOL . "✅ Migration 009_create_google_classroom_tables completed successfully!" . PHP_EOL;
        } catch (PDOException $e) {
            die("❌ Gagal membuat tabel google classroom: " . $e->getMessage() . PHP_EOL);
        }
    }

    public function down()
    {
        try {
            $tables = [
                'google_classroom_sync_logs',
                'google_classroom_submissions',
                'google_classroom_works',
                'google_classroom_students',
                'google_classroom_teachers',
                'google_classroom_mapping',
                'google_classroom_settings'
            ];

            foreach ($tables as $table) {
                $this->pdo->exec("DROP TABLE IF EXISTS $table;");
                echo "✓ Tabel '$table' berhasil dihapus." . PHP_EOL;
            }

            echo PHP_EOL . "✅ Rollback 009_create_google_classroom_tables completed successfully!" . PHP_EOL;
        } catch (PDOException $e) {
            die("❌ Gagal menghapus tabel google classroom: " . $e->getMessage() . PHP_EOL);
        }
    }
}

// Untuk menjalankan migrasi ini dari CLI:
// php database/migrations/009_create_google_classroom_tables.php up
// php database/migrations/009_create_google_classroom_tables.php down

if (php_sapi_name() === 'cli' && isset($argv[1])) {
    $migration = new CreateGoogleClassroomTables($pdo);
    if ($argv[1] === 'up') {
        $migration->up();
    } elseif ($argv[1] === 'down') {
        $migration->down();
    } else {
        echo "Usage: php 009_create_google_classroom_tables.php [up|down]" . PHP_EOL;
    }
}
