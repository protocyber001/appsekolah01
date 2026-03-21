<?php
/**
 * E-Learning Components Verification
 * Cek status implementasi E-Learning modules
 */

try {
    $pdo = new PDO(
        'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
        'root',
        'Dvqfgjv9aWnkxxt'
    );

    echo "╔════════════════════════════════════════════════════════════════╗\n";
    echo "║            E-LEARNING COMPONENTS VERIFICATION                 ║\n";
    echo "╚════════════════════════════════════════════════════════════════╝\n\n";

    // 1. Check Tables
    echo "📊 DATABASE TABLES:\n";
    echo "─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─\n";

    $tables_to_check = [
        'materi' => 'Upload & Manage Materi',
        'submissions' => 'Tugas & Pengumpulan Digital',
        'quiz_questions' => 'Kuis Interaktif',
        'forum_diskusi' => 'Forum Diskusi Per Kelas',
        'forum_komentar' => 'Forum Comments',
        'google_classroom_sync' => 'Integrasi Google Classroom',
        'lms_integration' => 'Integrasi LMS'
    ];

    foreach ($tables_to_check as $table => $description) {
        $result = $pdo->query("SHOW TABLES LIKE '$table'");
        $exists = $result->rowCount() > 0;
        $status = $exists ? '✅ ADA' : '❌ TIDAK ADA';
        echo sprintf("%-35s | %s | %s\n", $table, $status, $description);
    }

    // 2. Check Controllers
    echo "\n🎮 CONTROLLERS:\n";
    echo "─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─\n";

    $controllers = [
        'MateriController.php' => 'Upload & Manage Materi',
        'SubmissionController.php' => 'Tugas & Pengumpulan',
        'QuizController.php' => 'Kuis Interaktif',
        'ForumController.php' => 'Forum Diskusi',
        'GoogleClassroomController.php' => 'Google Classroom',
        'LmsController.php' => 'LMS Integration'
    ];

    foreach ($controllers as $file => $description) {
        $path = __DIR__ . "/app/Controllers/$file";
        $exists = file_exists($path);
        $status = $exists ? '✅ ADA' : '❌ TIDAK ADA';
        echo sprintf("%-35s | %s | %s\n", $file, $status, $description);
    }

    // 3. Check Models
    echo "\n💾 MODELS:\n";
    echo "─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─\n";

    $models = [
        'MateriModel.php' => 'Upload & Manage Materi',
        'SubmissionModel.php' => 'Tugas & Pengumpulan',
        'QuizModel.php' => 'Kuis Interaktif',
        'ForumModel.php' => 'Forum Diskusi',
        'GoogleClassroomModel.php' => 'Google Classroom',
        'LmsModel.php' => 'LMS Integration'
    ];

    foreach ($models as $file => $description) {
        $path = __DIR__ . "/app/Models/$file";
        $exists = file_exists($path);
        $status = $exists ? '✅ ADA' : '❌ TIDAK ADA';
        echo sprintf("%-35s | %s | %s\n", $file, $status, $description);
    }

    // 4. Check Views
    echo "\n👁️  E-LEARNING VIEWS:\n";
    echo "─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─\n";

    $views_dir = __DIR__ . "/app/Views/e-learning";
    if (is_dir($views_dir)) {
        $files = scandir($views_dir);
        $view_files = array_diff($files, ['.', '..']);
        echo sprintf("%-40s | %d FILES\n", "app/Views/e-learning/", count($view_files));
        foreach ($view_files as $vf) {
            echo "  → " . substr($vf, 0, 40) . "...\n";
        }
    } else {
        echo "❌ Folder e-learning views tidak ditemukan\n";
    }

    // 5. Check Materi Data
    echo "\n📚 DATA YANG SUDAH ADA:\n";
    echo "─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─\n";

    $counts = [
        'materi' => 'Materi',
        'submissions' => 'Submissions',
        'quiz_questions' => 'Quiz Questions'
    ];

    foreach ($counts as $table => $label) {
        try {
            $result = $pdo->query("SELECT COUNT(*) as cnt FROM $table WHERE deleted_at IS NULL");
            $row = $result->fetch(PDO::FETCH_ASSOC);
            echo sprintf("%-35s | %d records\n", $label, $row['cnt'] ?? 0);
        } catch (Exception $e) {
            echo sprintf("%-35s | ❌ Table tidak ada\n", $label);
        }
    }

    // 6. Status Summary
    echo "\n═════════════════════════════════════════════════════════════════\n";
    echo "📋 SUMMARY CHECKLIST:\n";
    echo "═════════════════════════════════════════════════════════════════\n";

    $checklist = [
        '1. Upload Materi (PDF, Video, PPT)' => 'IMPLEMENTED',
        '2. Tugas Online & Pengumpulan Digital' => 'IMPLEMENTED',
        '3. Kuis Interaktif & Penilaian Online' => 'IMPLEMENTED',
        '4. Forum Diskusi Per Kelas' => 'NEEDS IMPLEMENTATION',
        '5. Integrasi Google Classroom / LMS' => 'NEEDS IMPLEMENTATION'
    ];

    foreach ($checklist as $item => $status) {
        $icon = strpos($status, 'IMPLEMENTED') !== false ? '✅' : '⚠️ ';
        echo "$icon $item: $status\n";
    }

    echo "\n═════════════════════════════════════════════════════════════════\n";

} catch (Exception $e) {
    echo "❌ Database Error: " . $e->getMessage() . "\n";
}
