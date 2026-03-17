<?php
/**
 * STEP 2 Testing Guide - Test Normal Login with Email Tracking
 * URL: https://localhost:8902/setup/step2-test.php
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

// Get list of test users
$users = $pdo->query("
    SELECT id, email, nama_lengkap, role 
    FROM users 
    WHERE deleted_at IS NULL 
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$recentLogins = [];
try {
    $recentLogins = $pdo->query("
        SELECT user_email, user_name, keterangan, created_at 
        FROM v_activity_log 
        WHERE aksi='login' 
        ORDER BY created_at DESC 
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // View doesn't exist yet - that's OK
    $viewNotCreated = true;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STEP 2: Test Login dengan Email Tracking</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: #0066cc; color: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .header p { opacity: 0.9; }
        .steps { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
        .step-card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .step-card h3 { color: #0066cc; margin-bottom: 10px; font-size: 18px; }
        .step-card ol { margin-left: 20px; line-height: 1.6; }
        .step-card li { margin-bottom: 8px; }
        .step-card code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
        .users-list { background: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .users-list h3 { color: #0066cc; margin-bottom: 15px; }
        .user-item { padding: 10px; margin-bottom: 8px; background: #f9f9f9; border-left: 3px solid #0066cc; }
        .user-item strong { display: block; margin-bottom: 3px; }
        .user-item small { color: #666; }
        table { width: 100%; border-collapse: collapse; }
        table th { background: #f0f0f0; padding: 10px; text-align: left; border-bottom: 2px solid #ddd; }
        table td { padding: 10px; border-bottom: 1px solid #ddd; }
        table tr:hover { background: #f9f9f9; }
        .success { color: #00aa00; font-weight: bold; }
        .warning { color: #ff6600; font-weight: bold; }
        .error { color: #cc0000; font-weight: bold; }
        .info-box { background: #e3f2fd; border-left: 4px solid #0066cc; padding: 15px; margin: 15px 0; border-radius: 3px; }
        .button { display: inline-block; background: #0066cc; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px; border: none; cursor: pointer; }
        .button:hover { background: #0052a3; }
        .button.secondary { background: #666; }
        .button.secondary:hover { background: #555; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>🧪 STEP 2: Test Login dengan Email Tracking</h1>
        <p>Verifikasi bahwa login berhasil di-track dengan email user yang jelas</p>
    </div>

    <div class="steps">
        <div class="step-card">
            <h3>📋 Test Checklist</h3>
            <ol>
                <li>Logout dari dashboard (jika sudah login)</li>
                <li>Go to <code>/login</code></li>
                <li>Pilih user dari list di bawah</li>
                <li>Login dengan email & password yang benar</li>
                <li>Verifikasi: Flash message muncul</li>
                <li>Redirect ke dashboard</li>
                <li>Check tabel di bawah untuk verifikasi log</li>
            </ol>
        </div>

        <div class="step-card">
            <h3>✅ Expected Results</h3>
            <ul style="margin-left: 20px; line-height: 1.6;">
                <li>Flash success: "Login berhasil! Selamat datang..."</li>
                <li>User email appears in activity log <span class="success">✓</span></li>
                <li>Keterangan shows: "Login Manual (Email & Password) — email@sekolah.test"</li>
                <li>Created_at timestamp recorded correctly</li>
                <li>Can see user's name from JOIN with users table</li>
            </ul>
        </div>
    </div>

    <div class="users-list">
        <h3>👥 Available Test Users</h3>
        <?php if (!empty($users)): ?>
            <?php foreach ($users as $user): ?>
                <div class="user-item">
                    <strong><?php echo htmlspecialchars($user['nama_lengkap']); ?></strong>
                    <small>📧 Email: <code><?php echo htmlspecialchars($user['email']); ?></code></small>
                    <small>🎯 Role: <code><?php echo htmlspecialchars($user['role']); ?></code></small>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="warning">No users found in database</p>
        <?php endif; ?>
        <br>
        <a href="/login" class="button">➡️ Go to Login Page</a>
    </div>

    <div class="info-box">
        <strong>💡 Note:</strong> Use the email addresses above to login. 
        Default passwords may be 'password' or as set during user creation.
        If you don't know the password, ask administrator.
    </div>

    <div class="users-list">
        <h3>📊 Recent Login Activity (Last 5)</h3>
        <?php if (isset($viewNotCreated)): ?>
            <div style="background: #fff3cd; border-left: 4px solid #ff6600; padding: 15px; border-radius: 3px; margin-bottom: 15px;">
                <strong style="color: #ff6600;">⚠️ Database view not created yet!</strong>
                <p style="margin-top: 10px;">The v_activity_log view must be created first. Please:</p>
                <ol style="margin-left: 20px; margin-top: 10px;">
                    <li>Go back to the testing dashboard</li>
                    <li>Click <strong>"STEP 1: Create Database View"</strong></li>
                    <li>Then return to this page</li>
                </ol>
                <a href="/setup/index.php" style="display: inline-block; background: #ff6600; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px; margin-top: 10px;">↩️ Back to Dashboard</a>
            </div>
        <?php elseif (!empty($recentLogins)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>User Name</th>
                        <th>Keterangan</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentLogins as $login): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($login['user_email'] ?? 'Unknown'); ?></strong></td>
                            <td><?php echo htmlspecialchars($login['user_name'] ?? 'Unknown User'); ?></td>
                            <td><?php echo htmlspecialchars($login['keterangan'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($login['created_at'] ?? '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p style="margin-top: 15px; color: #00aa00;">✅ Email tracking is working! You can see user emails in the log.</p>
        <?php else: ?>
            <p style="color: #ff6600;">⚠️ No login entries yet. Please test the login first.</p>
        <?php endif; ?>
    </div>

    <div class="info-box">
        <strong>🔍 What to verify:</strong>
        <ul style="margin-left: 20px; margin-top: 10px;">
            <li>✅ Email column shows actual user email (not just ID)</li>
            <li>✅ User Name shows from users table JOIN</li>
            <li>✅ Keterangan includes login type and email</li>
            <li>✅ Multiple logins are tracked sequentially</li>
        </ul>
    </div>

    <div style="margin-top: 30px; padding: 20px; background: #f9f9f9; border-radius: 5px; text-align: center;">
        <p><strong>After testing login, proceed to:</strong></p>
        <p style="margin-top: 10px;">
            <a href="/setup/step3-lockout.php" class="button">➡️ STEP 3: Test Account Lockout</a>
        </p>
    </div>
</div>

</body>
</html>
