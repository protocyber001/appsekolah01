<?php
/**
 * Testing Dashboard - Central Hub for Login Security Tests
 * URL: https://localhost:8902/setup/index.php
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

// Check if required components exist
$components = [
    'LoginAttemptTracker' => file_exists(__DIR__ . '/../../app/Helpers/LoginAttemptTracker.php'),
    'activity_log_view' => false,
    'login_attempts_table' => false,
];

try {
    // Check if view exists
    $result = $pdo->query("SHOW TABLES LIKE 'v_activity_log'")->fetch();
    $components['activity_log_view'] = (bool)$result;
    
    // Check if table exists
    $result = $pdo->query("SHOW TABLES LIKE 'login_attempts'")->fetch();
    $components['login_attempts_table'] = (bool)$result;
} catch (Exception $e) {
    // Silently fail
}

// Get status counts
$lockedCount = 0;
$totalLogins = 0;
try {
    $lockedCount = $pdo->query("SELECT COUNT(*) as cnt FROM login_attempts WHERE locked_until > NOW()")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
    $totalLogins = $pdo->query("SELECT COUNT(*) as cnt FROM v_activity_log WHERE aksi='login'")->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0;
} catch (Exception $e) {
    // Silently fail
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Security Testing Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: linear-gradient(135deg, #0066cc, #0052a3); color: white; padding: 30px; border-radius: 5px; margin-bottom: 30px; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .header p { opacity: 0.9; }
        .status-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .status-card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-top: 4px solid #0066cc; }
        .status-card h3 { color: #0066cc; margin-bottom: 10px; font-size: 16px; }
        .status-card .status { font-size: 24px; font-weight: bold; margin: 10px 0; }
        .status-card .status.ok { color: #009900; }
        .status-card .status.pending { color: #ff6600; }
        .steps-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .step-card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-left: 4px solid #0066cc; }
        .step-card h3 { color: #0066cc; margin-bottom: 10px; font-size: 18px; }
        .step-card p { color: #666; margin-bottom: 15px; }
        .step-card .button { display: block; background: #0066cc; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px; text-align: center; }
        .step-card .button:hover { background: #0052a3; }
        .step-card.completed { border-left-color: #009900; background: #f0f8f5; }
        .step-card.in-progress { border-left-color: #ff6600; background: #fff8f0; }
        .step-badge { display: inline-block; background: #0066cc; color: white; padding: 3px 8px; border-radius: 3px; font-size: 12px; margin-bottom: 10px; }
        .step-badge.completed { background: #009900; }
        .step-badge.in-progress { background: #ff6600; }
        .step-badge.pending { background: #666; }
        .feature-list { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .feature-list h2 { color: #0066cc; margin-bottom: 15px; font-size: 22px; border-bottom: 2px solid #0066cc; padding-bottom: 10px; }
        .feature-list ul { margin-left: 20px; line-height: 1.8; }
        .feature-list li { margin-bottom: 10px; }
        .feature-list .check { color: #009900; font-weight: bold; }
        .info-box { background: #e3f2fd; border-left: 4px solid #0066cc; padding: 15px; margin: 20px 0; border-radius: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        table th { background: #f0f0f0; padding: 10px; text-align: left; border-bottom: 2px solid #ddd; }
        table td { padding: 10px; border-bottom: 1px solid #ddd; }
        table tr:hover { background: #f9f9f9; }
        .ok { color: #009900; font-weight: bold; }
        .error { color: #cc0000; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>🔐 Login Security Testing Dashboard</h1>
        <p>Complete testing suite for login attempt tracking and account lockout</p>
    </div>

    <div class="status-grid">
        <div class="status-card">
            <h3>📁 LoginAttemptTracker</h3>
            <div class="status <?php echo $components['LoginAttemptTracker'] ? 'ok' : 'pending'; ?>">
                <?php echo $components['LoginAttemptTracker'] ? '✅ Ready' : '⏳ Missing'; ?>
            </div>
            <small><?php echo $components['LoginAttemptTracker'] ? 'File exists' : 'File not found'; ?></small>
        </div>

        <div class="status-card">
            <h3>📊 activity_log View</h3>
            <div class="status <?php echo $components['activity_log_view'] ? 'ok' : 'pending'; ?>">
                <?php echo $components['activity_log_view'] ? '✅ Created' : '⏳ Pending'; ?>
            </div>
            <small><?php echo $components['activity_log_view'] ? 'View exists in DB' : 'Not created yet'; ?></small>
        </div>

        <div class="status-card">
            <h3>🔒 login_attempts Table</h3>
            <div class="status <?php echo $components['login_attempts_table'] ? 'ok' : 'pending'; ?>">
                <?php echo $components['login_attempts_table'] ? '✅ Created' : '⏳ Auto-Created'; ?>
            </div>
            <small><?php echo $components['login_attempts_table'] ? 'Table exists' : 'Will create on first use'; ?></small>
        </div>

        <div class="status-card">
            <h3>📈 Total Logins</h3>
            <div class="status ok"><?php echo $totalLogins; ?></div>
            <small>Activity log entries</small>
        </div>

        <div class="status-card">
            <h3>🔐 Locked Accounts</h3>
            <div class="status <?php echo $lockedCount > 0 ? 'error' : 'ok'; ?>">
                <?php echo $lockedCount; ?>
            </div>
            <small>Currently locked</small>
        </div>
    </div>

    <div class="feature-list">
        <h2>✨ Implemented Features</h2>
        <ul>
            <li><span class="check">✅</span> User email tracking in login activity logs</li>
            <li><span class="check">✅</span> Distinction between manual and QR code logins</li>
            <li><span class="check">✅</span> Failed login attempt tracking (per email + IP)</li>
            <li><span class="check">✅</span> Automatic account lockout after 3 failed attempts</li>
            <li><span class="check">✅</span> 15-minute auto-unlock mechanism</li>
            <li><span class="check">✅</span> QR code login bypass for locked accounts</li>
            <li><span class="check">✅</span> Database view for easy activity log queries</li>
        </ul>
    </div>

    <div class="info-box">
        <strong>📋 Testing Instructions:</strong>
        <p style="margin-top: 10px;">
            Follow the steps below to test all security features. Each step builds on the previous one.
            Estimated time: 10-15 minutes for complete testing.
        </p>
    </div>

    <div class="steps-grid">
        <div class="step-card <?php echo $components['activity_log_view'] ? 'completed' : 'in-progress'; ?>">
            <span class="step-badge <?php echo $components['activity_log_view'] ? 'completed' : 'in-progress'; ?>">
                <?php echo $components['activity_log_view'] ? 'COMPLETED' : 'IN PROGRESS'; ?>
            </span>
            <h3>✅ STEP 1: Create Database View</h3>
            <p>Create the v_activity_log database view for easy querying.</p>
            <a href="/setup/step2-test.php" class="button">Start →</a>
        </div>

        <div class="step-card in-progress">
            <span class="step-badge in-progress">READY</span>
            <h3>🧪 STEP 2: Test Normal Login</h3>
            <p>Test login with correct credentials and verify email is tracked in activity log.</p>
            <a href="/setup/step2-test.php" class="button">Start →</a>
        </div>

        <div class="step-card in-progress">
            <span class="step-badge in-progress">READY</span>
            <h3>🔒 STEP 3: Test Account Lockout</h3>
            <p>Test account lockout by entering wrong password 3 times.</p>
            <a href="/setup/step4-lockout.php" class="button">Start →</a>
        </div>

        <div class="step-card in-progress">
            <span class="step-badge in-progress">READY</span>
            <h3>📱 STEP 4: Test QR Bypass</h3>
            <p>Test QR login while account is locked (should work).</p>
            <a href="/setup/step4-qr-bypass.php" class="button">Start →</a>
        </div>

        <div class="step-card in-progress">
            <span class="step-badge pending">VIEW</span>
            <h3>📊 STEP 5: View Summary</h3>
            <p>View final summary, statistics, and implementation details.</p>
            <a href="/setup/step5-complete.php" class="button">Start →</a>
        </div>
    </div>

    <div class="feature-list">
        <h2>🧮 Test Coverage</h2>
        <table>
            <thead>
                <tr>
                    <th>Feature</th>
                    <th>Test Method</th>
                    <th>Expected Result</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Email Tracking</strong></td>
                    <td>Login normally → Check activity_log</td>
                    <td>Email shown in keterangan field</td>
                </tr>
                <tr>
                    <td><strong>Failed Attempts</strong></td>
                    <td>Wrong password 3x</td>
                    <td>Counter shows remaining attempts, then locks</td>
                </tr>
                <tr>
                    <td><strong>Account Lockout</strong></td>
                    <td>After 3 failed attempts, try correct password</td>
                    <td>Login rejected with lock message</td>
                </tr>
                <tr>
                    <td><strong>QR Bypass</strong></td>
                    <td>QR login while account locked</td>
                    <td>Login succeeds via QR (bypass works)</td>
                </tr>
                <tr>
                    <td><strong>Lock Reset</strong></td>
                    <td>After QR login, try manual login</td>
                    <td>Manual login works (lock reset)</td>
                </tr>
                <tr>
                    <td><strong>Activity Logging</strong></td>
                    <td>Review activity_log entries</td>
                    <td>All logins and failed attempts logged</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="feature-list">
        <h2>🔍 Useful Database Queries</h2>
        
        <h3 style="color: #0066cc; margin-bottom: 10px; margin-top: 15px;">View all logins with email:</h3>
        <code style="display: block; background: #f0f0f0; padding: 10px; border-radius: 3px; margin-bottom: 15px;">
            SELECT user_email, user_name, keterangan, created_at FROM v_activity_log WHERE aksi='login' ORDER BY created_at DESC;
        </code>

        <h3 style="color: #0066cc; margin-bottom: 10px;">View locked accounts:</h3>
        <code style="display: block; background: #f0f0f0; padding: 10px; border-radius: 3px; margin-bottom: 15px;">
            SELECT email, attempts, locked_until FROM login_attempts WHERE locked_until > NOW();
        </code>

        <h3 style="color: #0066cc; margin-bottom: 10px;">View failed login attempts:</h3>
        <code style="display: block; background: #f0f0f0; padding: 10px; border-radius: 3px; margin-bottom: 15px;">
            SELECT aksi, keterangan, created_at FROM activity_log WHERE aksi IN ('login_blocked_locked', 'login_locked') ORDER BY created_at DESC;
        </code>

        <h3 style="color: #0066cc; margin-bottom: 10px;">View QR vs Manual logins:</h3>
        <code style="display: block; background: #f0f0f0; padding: 10px; border-radius: 3px; margin-bottom: 15px;">
            SELECT CASE WHEN keterangan LIKE '%QR%' THEN 'QR' ELSE 'Manual' END as type, COUNT(*) FROM v_activity_log WHERE aksi='login' GROUP BY type;
        </code>
    </div>

    <div style="margin-top: 40px; padding: 30px; background: white; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center;">
        <h2 style="color: #0066cc; margin-bottom: 15px;">Ready to test?</h2>
        <p style="color: #666; margin-bottom: 20px;">Start with STEP 1 to create the database view.</p>
        <a href="/setup/step2-test.php" style="display: inline-block; background: #0066cc; color: white; padding: 15px 30px; text-decoration: none; border-radius: 3px; font-size: 16px;">
            🚀 Begin Testing
        </a>
    </div>
</div>

</body>
</html>
