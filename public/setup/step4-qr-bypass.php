<?php
/**
 * STEP 4 Testing Guide - Test QR Bypass (Login While Locked)
 * URL: https://localhost:8902/setup/step4-qr-bypass.php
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

// Get locked accounts from login_attempts table
$lockedAccounts = $pdo->query("
    SELECT email, attempts, locked_until, ip_address
    FROM login_attempts
    WHERE locked_until > NOW()
    ORDER BY locked_until DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Get QR login entries from activity log
$qrLogins = $pdo->query("
    SELECT user_email, user_name, keterangan, created_at
    FROM v_activity_log
    WHERE aksi='login' AND keterangan LIKE '%QR%'
    ORDER BY created_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>STEP 4: Test QR Bypass</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: #009900; color: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; }
        .header h1 { font-size: 28px; margin-bottom: 5px; }
        .step-card { background: white; padding: 20px; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .step-card h3 { color: #009900; margin-bottom: 15px; font-size: 18px; }
        .step-card ol { margin-left: 20px; line-height: 1.8; }
        .step-card li { margin-bottom: 10px; }
        .info-box { background: #d4edda; border-left: 4px solid #009900; padding: 15px; margin: 15px 0; border-radius: 3px; }
        .warning-box { background: #fff3cd; border-left: 4px solid #ff6600; padding: 15px; margin: 15px 0; border-radius: 3px; }
        table { width: 100%; border-collapse: collapse; }
        table th { background: #f0f0f0; padding: 10px; text-align: left; border-bottom: 2px solid #ddd; font-weight: bold; }
        table td { padding: 10px; border-bottom: 1px solid #ddd; }
        table tr:hover { background: #f9f9f9; }
        .button { display: inline-block; background: #009900; color: white; padding: 10px 20px; text-decoration: none; border-radius: 3px; border: none; cursor: pointer; }
        .button:hover { background: #007700; }
        .button.secondary { background: #666; }
        .success { color: #009900; font-weight: bold; }
        .error { color: #cc0000; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>📱 STEP 4: Test QR Login Bypass</h1>
        <p>Verify that QR login works even when account is locked</p>
    </div>

    <div class="step-card">
        <h3>📋 Testing Steps</h3>
        <ol>
            <li><strong>Prerequisite:</strong> You must have a locked account (from STEP 3)
                <div style="margin-left: 20px; margin-top: 5px; color: #ff6600;">
                    If no locked accounts exist, go back to STEP 3 and test lockout first
                </div>
            </li>
            <li><strong>Open /login</strong> in your browser</li>
            <li><strong>Click "Login dengan QR Code"</strong> button</li>
            <li><strong>Scan QR or confirm</strong> from another device with the locked user account</li>
            <li><strong>Expected result:</strong> <span class="success">✅ Login berhasil via QR Code</span>
                <div style="margin-left: 20px; margin-top: 5px; color: #0066cc;">
                    EVEN THOUGH the account is locked for manual login
                </div>
            </li>
            <li><strong>Check tables below:</strong> Verify that lock was reset after successful QR login</li>
        </ol>
    </div>

    <?php if (empty($lockedAccounts)): ?>
        <div class="warning-box">
            <strong>⚠️ No locked accounts found!</strong>
            <p style="margin-top: 10px;">You need to complete STEP 3 first (lock an account with 3 wrong password attempts).</p>
            <a href="/setup/step4-lockout.php" class="button" style="display: inline-block; margin-top: 10px;">← Go back to STEP 3</a>
        </div>
    <?php else: ?>
        <div class="info-box">
            <strong>✅ Ready to test QR bypass!</strong>
            <p style="margin-top: 10px;">You have <?php echo count($lockedAccounts); ?> locked account(s) to test with:</p>
            <ul style="margin-left: 20px; margin-top: 10px;">
                <?php foreach ($lockedAccounts as $lock): ?>
                    <li><code><?php echo htmlspecialchars($lock['email']); ?></code></li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <div class="step-card">
            <h3>🔐 Locked Accounts (Available for QR Bypass Test)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>Failed Attempts</th>
                        <th>Locked Until</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lockedAccounts as $lock): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($lock['email']); ?></strong></td>
                            <td><?php echo $lock['attempts']; ?>/3</td>
                            <td><?php echo htmlspecialchars($lock['locked_until']); ?></td>
                            <td><span class="error">🔒 LOCKED</span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if (!empty($qrLogins)): ?>
        <div class="step-card">
            <h3>📊 Recent QR Logins (Last 5)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Email</th>
                        <th>User Name</th>
                        <th>Login Method</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($qrLogins as $login): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($login['user_email'] ?? 'Unknown'); ?></strong></td>
                            <td><?php echo htmlspecialchars($login['user_name'] ?? 'Unknown'); ?></td>
                            <td><span class="success">📱 Via QR Code</span></td>
                            <td><?php echo htmlspecialchars($login['created_at'] ?? '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="info-box">
        <strong>🔍 What to verify after QR login:</strong>
        <ul style="margin-left: 20px; margin-top: 10px;">
            <li>✅ QR login works even when account locked</li>
            <li>✅ User redirected to dashboard successfully</li>
            <li>✅ Entry appears in activity_log with "Login via QR Code" message</li>
            <li>✅ locked_until is cleared in login_attempts table (lock reset)</li>
            <li>✅ User can login manually again (lock was reset by QR login)</li>
        </ul>
    </div>

    <div class="warning-box">
        <strong>💡 QR Bypass Security Note:</strong>
        <p style="margin-top: 10px;">
            The QR code login is a security bypass that allows users to login even when their manual login is locked.
            This is intentional — it gives users an alternative way to access their account when they've made too many password mistakes.
        </p>
    </div>

    <div style="margin-top: 30px; padding: 20px; background: #f9f9f9; border-radius: 5px; text-align: center;">
        <p><strong>All tests completed!</strong></p>
        <p style="margin-top: 10px;">
            <a href="/setup/step5-complete.php" class="button">✅ View Final Summary</a>
        </p>
    </div>
</div>

</body>
</html>
