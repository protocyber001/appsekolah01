<?php
/**
 * Final Verification: API returns correct groups
 * Simulates actual /api/chat/special-groups calls
 */

define('ROOT_PATH', __DIR__);
define('APP_PATH', ROOT_PATH . '/app');

require_once APP_PATH . '/Config/app.php';
require_once APP_PATH . '/Config/database.php';

$pdo = getDbConnection();

echo "═══════════════════════════════════════════════════════════\n";
echo "FINAL VERIFICATION: Chat Groups Display\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// TEST 1: Dedi Gilang Hartono (Guru)
echo "TEST 1: Dedi Gilang Hartono (Guru)\n";
echo "───────────────────────────────────────────────────────────\n";

$dediStmt = $pdo->prepare("
    SELECT u.id, u.nama_lengkap
    FROM users u
    WHERE u.nama_lengkap LIKE '%Dedi%Gilang%'
    AND u.deleted_at IS NULL
");
$dediStmt->execute();
$dedi = $dediStmt->fetch();

if ($dedi) {
    $userId = $dedi['id'];
    
    // Get guru ID
    $guruStmt = $pdo->prepare("
        SELECT id FROM guru WHERE user_id = :user_id AND deleted_at IS NULL
    ");
    $guruStmt->execute([':user_id' => $userId]);
    $guru = $guruStmt->fetch();
    
    if ($guru) {
        echo "Logged in as: {$dedi['nama_lengkap']}\n\n";
        
        // Subject groups
        echo "SUBJECT GROUPS visible:\n";
        $stmt = $pdo->prepare("
            SELECT DISTINCT m.id, m.nama as mapel_name
            FROM jadwal_pelajaran jp
            JOIN mapel m ON m.id = jp.mapel_id
            WHERE jp.guru_id = :guru_id
            AND jp.deleted_at IS NULL
            AND m.deleted_at IS NULL
            ORDER BY m.nama ASC
        ");
        $stmt->execute([':guru_id' => $guru['id']]);
        $subjects = $stmt->fetchAll();
        
        $sejarahFound = false;
        foreach ($subjects as $mapel) {
            $title = "Kelas: {$mapel['mapel_name']}";
            echo "  📚 $title\n";
            if (strpos($mapel['mapel_name'], 'Sejarah') !== false) {
                $sejarahFound = true;
            }
        }
        
        echo "\n";
        
        // Class groups
        echo "CLASS GROUPS visible:\n";
        
        // Teaching classes
        $stmt1 = $pdo->prepare("
            SELECT DISTINCT k.id, k.nama_kelas
            FROM jadwal_pelajaran jp
            JOIN kelas k ON k.id = jp.kelas_id
            WHERE jp.guru_id = :guru_id
            AND jp.deleted_at IS NULL
            AND k.deleted_at IS NULL
            ORDER BY k.nama_kelas ASC
        ");
        $stmt1->execute([':guru_id' => $guru['id']]);
        $teachingClasses = $stmt1->fetchAll();
        
        // Advising classes
        $stmt2 = $pdo->prepare("
            SELECT DISTINCT k.id, k.nama_kelas
            FROM wali_kelas wk
            JOIN kelas k ON k.id = wk.kelas_id
            WHERE wk.guru_id = :guru_id
            AND wk.deleted_at IS NULL
            AND k.deleted_at IS NULL
            ORDER BY k.nama_kelas ASC
        ");
        $stmt2->execute([':guru_id' => $guru['id']]);
        $advisingClasses = $stmt2->fetchAll();
        
        // Merge
        $allClassesMap = [];
        foreach ($teachingClasses as $row) {
            $allClassesMap[$row['id']] = $row;
        }
        foreach ($advisingClasses as $row) {
            if (!isset($allClassesMap[$row['id']])) {
                $allClassesMap[$row['id']] = $row;
            }
        }
        $allClasses = array_values($allClassesMap);
        
        $xbFound = false;
        foreach ($allClasses as $kelas) {
            $title = "Kelas: {$kelas['nama_kelas']}";
            echo "  👥 $title\n";
            if ($kelas['nama_kelas'] === 'X-B') {
                $xbFound = true;
            }
        }
        
        echo "\n✓ Guru Dedi Results:\n";
        echo "  [" . ($xbFound ? "✅" : "❌") . "] Kelas: X-B is visible\n";
        echo "  [" . ($sejarahFound ? "✅" : "❌") . "] Kelas: Sejarah Indonesia is visible\n";
    }
} else {
    echo "❌ Guru Dedi not found\n";
}

echo "\n\n";

// TEST 2: Siswa X-B
echo "TEST 2: Siswa from Kelas X-B\n";
echo "───────────────────────────────────────────────────────────\n";

$siswaStmt = $pdo->prepare("
    SELECT u.id, u.nama_lengkap
    FROM users u
    JOIN siswa s ON s.user_id = u.id
    JOIN siswa_kelas sk ON sk.siswa_id = s.id
    JOIN kelas k ON k.id = sk.kelas_id
    WHERE k.nama_kelas = 'X-B'
    AND u.deleted_at IS NULL
    AND s.deleted_at IS NULL
    LIMIT 1
");
$siswaStmt->execute();
$siswa = $siswaStmt->fetch();

if ($siswa) {
    $userId = $siswa['id'];
    echo "Logged in as: {$siswa['nama_lengkap']} (X-B)\n\n";
    
    // Class groups
    echo "CLASS GROUPS visible:\n";
    $stmt = $pdo->prepare("
        SELECT DISTINCT k.id, k.nama_kelas
        FROM siswa s
        JOIN siswa_kelas sk ON sk.siswa_id = s.id
        JOIN kelas k ON k.id = sk.kelas_id
        WHERE s.user_id = :user_id
        AND s.deleted_at IS NULL
        AND k.deleted_at IS NULL
    ");
    $stmt->execute([':user_id' => $userId]);
    $siswaClasses = $stmt->fetchAll();
    
    $xbFound = false;
    foreach ($siswaClasses as $kelas) {
        $title = "Kelas: {$kelas['nama_kelas']}";
        echo "  👥 $title\n";
        if ($kelas['nama_kelas'] === 'X-B') {
            $xbFound = true;
        }
    }
    
    echo "\n";
    
    // Subject groups
    echo "SUBJECT GROUPS visible:\n";
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.nama_lengkap, m.nama
        FROM jadwal_pelajaran jp
        JOIN kelas k ON k.id = jp.kelas_id
        JOIN siswa_kelas sk ON sk.kelas_id = k.id
        JOIN siswa s ON s.id = sk.siswa_id
        JOIN guru g ON g.id = jp.guru_id
        JOIN users u ON u.id = g.user_id
        JOIN mapel m ON m.id = jp.mapel_id
        WHERE s.user_id = :user_id
        AND jp.deleted_at IS NULL
        AND s.deleted_at IS NULL
        ORDER BY u.nama_lengkap, m.nama
    ");
    $stmt->execute([':user_id' => $userId]);
    $siswaTeachers = $stmt->fetchAll();
    
    $sejarahFound = false;
    foreach ($siswaTeachers as $teacher) {
        $title = "Guru: {$teacher['nama_lengkap']} ({$teacher['nama']})";
        echo "  📚 $title\n";
        if (strpos($teacher['nama'], 'Sejarah') !== false) {
            $sejarahFound = true;
        }
    }
    
    echo "\n✓ Siswa X-B Results:\n";
    echo "  [" . ($xbFound ? "✅" : "❌") . "] Kelas: X-B is visible\n";
    echo "  [" . ($sejarahFound ? "✅" : "❌") . "] Guru Sejarah is visible\n";
} else {
    echo "❌ Siswa X-B not found\n";
}

echo "\n\n";
echo "═══════════════════════════════════════════════════════════\n";
echo "EXPECTED RESULTS:\n";
echo "✅ Guru Dedi: sees 'Kelas: X-B' + 'Kelas: Sejarah Indonesia'\n";
echo "✅ Siswa X-B: sees 'Kelas: X-B' + teachers' subject groups\n";
echo "═══════════════════════════════════════════════════════════\n";
