<?php
/**
 * Verify View Creation & Display Activity Log Data
 * URL: https://localhost:8902/setup/verify-view.php
 */

// Define ROOT_PATH before requiring config
define('ROOT_PATH', dirname(__DIR__, 2));

require_once ROOT_PATH . '/app/Config/app.php';

// Initialize PDO database connection
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME,
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Exception $e) {
    $pdo = null;
}

try {
    // Check if view exists
    $viewExists = $pdo->query("
        SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES 
        WHERE TABLE_SCHEMA = 'sekolah_db' AND TABLE_NAME = 'v_activity_log' AND TABLE_TYPE = 'VIEW'
    ")->fetch(PDO::FETCH_ASSOC);
    
    if (!$viewExists) {
        echo "<div style='padding: 20px; color: red; font-weight: bold;'>";
        echo "❌ View v_activity_log does NOT exist in database<br>";
        echo "Please run: <a href='/setup/create-view.php'>/setup/create-view.php</a>";
        echo "</div>";
        exit;
    }
    
    echo "<h2>✅ View v_activity_log EXISTS</h2>";
    
    // Get total entries
    $total = $pdo->query("SELECT COUNT(*) as cnt FROM v_activity_log")->fetch(PDO::FETCH_ASSOC);
    echo "<p><strong>Total activity log entries:</strong> " . $total['cnt'] . "</p>";
    
    // Get recent login entries
    $logins = $pdo->query("
        SELECT 
            user_email, 
            user_name, 
            keterangan, 
            aksi,
            created_at 
        FROM v_activity_log 
        WHERE aksi='login' 
        ORDER BY created_at DESC 
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>📧 Recent Login Entries (Last 5):</h3>";
    
    if (empty($logins)) {
        echo "<p style='color: #666;'>No login entries yet</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='width: 100%; border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'><th>Email</th><th>Name</th><th>Keterangan</th><th>Timestamp</th></tr>";
        
        foreach ($logins as $login) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($login['user_email'] ?? 'unknown') . "</td>";
            echo "<td>" . htmlspecialchars($login['user_name'] ?? 'Unknown') . "</td>";
            echo "<td>" . htmlspecialchars($login['keterangan'] ?? '-') . "</td>";
            echo "<td>" . htmlspecialchars($login['created_at'] ?? '-') . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
    // Show all modules in log
    echo "<h3>📊 Activity by Module:</h3>";
    $modules = $pdo->query("
        SELECT modul, aksi, COUNT(*) as count
        FROM v_activity_log
        GROUP BY modul, aksi
        ORDER BY count DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($modules)) {
        echo "<p style='color: #666;'>No activity logged yet</p>";
    } else {
        echo "<table border='1' cellpadding='10' style='width: 100%; border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'><th>Module</th><th>Action</th><th>Count</th></tr>";
        
        foreach ($modules as $mod) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($mod['modul'] ?? 'unknown') . "</td>";
            echo "<td>" . htmlspecialchars($mod['aksi'] ?? 'unknown') . "</td>";
            echo "<td>" . $mod['count'] . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
    echo "<hr>";
    echo "<p style='color: #0066cc;'><strong>✅ Step 1 Complete!</strong> View is working correctly.</p>";
    echo "<p><a href='/login'>Proceed to Step 2: Test Login</a></p>";
    
} catch (Exception $e) {
    echo "<div style='padding: 20px; color: red; font-weight: bold;'>";
    echo "❌ ERROR: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "</div>";
}
?>
