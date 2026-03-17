<?php
/**
 * STEP 3 Testing Guide - Test Account Lockout (3x Wrong Password)
 * URL: https://localhost:8902/setup/step3-lockout.php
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

// Get test users
$users = $pdo->query("
    SELECT id, email, nama_lengkap, role 
    FROM users 
    WHERE deleted_at IS NULL 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Get locked accounts
$lockedAccounts = $pdo->query("
    SELECT email, attempts, last_attempt, locked_until, ip_address
    FROM login_attempts
    WHERE locked_until > NOW()
    ORDER BY locked_until DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get failed login attempts in activity log
$failedAttempts = $pdo->query("
    SELECT aksi, keterangan, created_at
    FROM activity_log
    WHERE aksi IN ('login_blocked_locked', 'login_locked')
    ORDER BY created_at DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STEP 3: Test Account Lockout</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: #cc0000; color: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .step-card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .step-card h3 { color: #cc0000; margin-bottom: 15px; font-size: 18px; }
        .step-card ol { margin-left: 20px; line-height: 1.8; }
        .step-card li { margin-bottom: 10px; }
        .step-card code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
        .users-list { background: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .user-item { padding: 10px; margin-bottom: 8px; background: #f9f9f9; border-left: 3px solid #cc0000; }
        table { width: 100%; border-collapse: collapse; }
        table th { background: #f0f0f0; padding: 10px; text-align: left; border-bottom: 2px solid #ddd; font-weight: bold; }
        table td { padding: 10px; border-bottom: 1px solid #ddd; }
        table tr:hover { background: #f9f9f9; }
        .success { color: #00aa00; font-weight: bold; }
        .warning { color: #ff6600; font-weight: bold; }
        .error { color: #cc0000; font-weight: bold; }
        .danger { color: #cc0000; background: #ffe6e6; padding: 10px; border-radius: 3px; margin: 10px 0; }
        .info-box { background: #fff3cd; border-left: 4px solid #ff6600; padding: 15px; margin: 15px 0; border-radius: 3px; }
        .success-box { background: #d4edda; border-left: 4px solid #00aa00; padding: 15px; margin: 15px 0; border-radius: 3px; }
        .button { display: inline-block; background: #cc0000; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px; border: none; cursor: pointer; }
        .button:hover { background: #aa0000; }
        .button.secondary { background: #666; }
        .button.secondary:hover { background: #555; }
        .locked { background: #ffcccc; padding: 10px; border-radius: 3px; color: #cc0000; font-weight: bold; }
        .unlock-btn { background: #0066cc; color: white; padding: 5px 10px; border: none; cursor: pointer; border-radius: 3px; }
        .unlock-btn:hover { background: #0052a3; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>🔒 STEP 3: Test Account Lockout (3x Wrong Password)</h1>
        <p>Verify that accounts lock after 3 failed login attempts</p>
    </div>

    <div class="step-card">
        <h3>📋 Testing Steps</h3>
        <ol>
            <li><strong>Pick a test user</strong> (see list below)</li>
            <li><strong>Go to /login</strong></li>
            <li><strong>Attempt 1:</strong> Enter WRONG password → Click Login
                <div style="margin-left: 20px; margin-top: 5px; color: #0066cc;">Expected: "Email atau password salah. (2 percobaan tersisa)"</div>
            </li>
            <li><strong>Attempt 2:</strong> Enter WRONG password again → Click Login
                <div style="margin-left: 20px; margin-top: 5px; color: #0066cc;">Expected: "Email atau password salah. (1 percobaan tersisa)"</div>
            </li>
            <li><strong>Attempt 3:</strong> Enter WRONG password again → Click Login
                <div style="margin-left: 20px; margin-top: 5px; color: #cc0000;">Expected: <strong>"Akun Anda terkunci akibat 3x percobaan login gagal."</strong></div>
            </li>
            <li><strong>Attempt 4:</strong> Enter CORRECT password → Click Login
                <div style="margin-left: 20px; margin-top: 5px; color: #cc0000;">Expected: <strong>"Akun Anda terkunci... gunakan QR Code Login."</strong> (BLOCKED!)</div>
            </li>
            <li><strong>Check tables below</strong> to verify lock status & activity log</li>
        </ol>
    </div>

    <div class="users-list">
        <h3>👥 Test Users (Use for Lockout Test)</h3>
        <?php if (!empty($users)): ?>
            <?php foreach ($users as $user): ?>
                <div class="user-item">
                    <strong><?php echo htmlspecialchars($user['nama_lengkap']); ?></strong> 
                    — <code><?php echo htmlspecialchars($user['email']); ?></code>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="warning">No users found</p>
        <?php endif; ?>
        <br>
        <a href="/login" class="button">➡️ Go to Login & Test Lockout</a>
    </div>

    <div class="info-box">
        <strong>⚠️ Important:</strong> After 3 failed attempts with a user, that account is locked for 15 minutes.
        To unlock immediately, use the "Manual Unlock" button in the locked accounts table below.
    </div>

    <?php if (!empty($lockedAccounts)): ?>
        <div class="step-card">
            <h3 style="color: #cc0000;">🔐 Currently Locked Accounts</h3>
            <table>
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Attempts</th>
                        <th>Last Attempt</th>
                        <th>Locked Until</th>
                        <th>IP Address</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lockedAccounts as $lock): ?>
                        <tr>
                            <td class="locked"><?php echo htmlspecialchars($lock['email']); ?></td>
                            <td><?php echo $lock['attempts']; ?></td>
                            <td><?php echo htmlspecialchars($lock['last_attempt']); ?></td>
                            <td><?php echo htmlspecialchars($lock['locked_until']); ?></td>
                            <td><?php echo htmlspecialchars($lock['ip_address']); ?></td>
                            <td>
                                <form method="POST" action="/api/admin/unlock-account" style="display: inline;">
                                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($lock['email']); ?>">
                                    <button type="submit" class="unlock-btn" onclick="return confirm('Unlock this account?');">🔓 Unlock</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="success-box">
            <strong>✅ No locked accounts currently.</strong> Start testing by attempting login with wrong password 3 times!
        </div>
    <?php endif; ?>

    <div class="step-card">
        <h3>📊 Failed Login Attempts in Activity Log (Last 10)</h3>
        <?php if (!empty($failedAttempts)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Keterangan</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($failedAttempts as $attempt): ?>
                        <tr>
                            <td>
                                <?php if ($attempt['aksi'] === 'login_locked'): ?>
                                    <span class="error">🔒 LOCKED</span>
                                <?php else: ?>
                                    <span class="warning">🚫 BLOCKED</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($attempt['keterangan'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($attempt['created_at'] ?? '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p style="margin-top: 15px; color: #00aa00;">✅ Failed attempts are being logged to activity_log!</p>
        <?php else: ?>
            <p style="color: #ff6600;">⚠️ No failed login attempts logged yet. Test the lockout first.</p>
        <?php endif; ?>
    </div>

    <div class="info-box">
        <strong>✅ Verification Checklist:</strong>
        <ul style="margin-left: 20px; margin-top: 10px;">
            <li>After attempt 1 & 2: Shows remaining attempts (2, then 1)</li>
            <li>After attempt 3: Account locked message appears</li>
            <li>Attempt 4 with correct password: Still blocked (lock is working)</li>
            <li>login_attempts table shows locked_until timestamp</li>
            <li>activity_log shows login_locked or login_blocked_locked entries</li>
        </ul>
    </div>

    <div style="margin-top: 30px; padding: 20px; background: #f9f9f9; border-radius: 5px; text-align: center;">
        <p><strong>After lockout testing, proceed to:</strong></p>
        <p style="margin-top: 10px;">
            <a href="/setup/step4-qr-bypass.php" class="button">➡️ STEP 4: Test QR Bypass</a>
        </p>
    </div>
</div>

</body>
</html>
