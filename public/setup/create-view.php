<?php
/**
 * Setup View Creation Endpoint
 * URL: https://localhost:8902/setup/create-view
 * 
 * This endpoint creates the v_activity_log view in the database
 */

// Define ROOT_PATH before requiring config
define('ROOT_PATH', dirname(__DIR__, 2));

// Initialize PDO connection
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

// Check if already exists
try {
    $result = $pdo->query("SHOW TABLES LIKE 'v_activity_log'")->fetch();
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'View v_activity_log already exists',
            'status' => 'existing'
        ]);
        http_response_code(200);
        exit;
    }
} catch (Exception $e) {
    // View might not exist yet, continue
}

try {
    // Create the view
    $sql = "DROP VIEW IF EXISTS v_activity_log;

CREATE VIEW v_activity_log AS
SELECT
    al.id,
    al.user_id,
    u.email as user_email,
    u.nama_lengkap as user_name,
    u.role as user_role,
    al.aksi,
    al.modul,
    al.record_id,
    al.data_lama,
    al.data_baru,
    al.keterangan,
    al.ip_address,
    al.user_agent,
    al.created_at
FROM activity_log al
LEFT JOIN users u ON al.user_id = u.id
ORDER BY al.created_at DESC;";

    // Execute statement by statement
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $pdo->exec($statement);
        }
    }
    
    // Verify view was created
    $test = $pdo->query("SELECT COUNT(*) as total FROM v_activity_log")->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'message' => 'View v_activity_log created successfully',
        'status' => 'created',
        'total_entries' => $test['total']
    ]);
    http_response_code(200);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error creating view: ' . $e->getMessage(),
        'status' => 'error'
    ]);
    http_response_code(500);
}
?>
