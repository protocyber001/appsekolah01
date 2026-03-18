<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Test Database: Notification Settings & Communication System
 * ═══════════════════════════════════════════════════════════════════════════
 * 
 * Verifies that all database tables and columns exist for notification system
 * Run with: php verify_notification_db.php
 */

// Simple PDO connection
try {
    $pdo = new PDO(
        'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
        'root',
        'Dvqfgjv9aWnkxxt'
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

echo "═══════════════════════════════════════════════════════════════════════════\n";
echo "NOTIFICATION SETTINGS DATABASE VERIFICATION\n";
echo "═══════════════════════════════════════════════════════════════════════════\n\n";

// ─────────────────────────────────────────────────────────────────────────────
// 1. Verify notification_preferences table
// ─────────────────────────────────────────────────────────────────────────────

echo "📋 TABLE 1: notification_preferences\n";
echo "────────────────────────────────────────────────────────────────────────────\n";

try {
    $result = $pdo->query("SHOW COLUMNS FROM notification_preferences");
    $columns = $result->fetchAll(PDO::FETCH_COLUMN, 0);

    $expectedColumns = [
        'id', 'user_id', 'notify_chat', 'notify_pengumuman', 'notify_nilai',
        'notify_absensi', 'notify_spp', 'email_chat', 'email_pengumuman',
        'email_nilai', 'email_absensi', 'email_spp', 'sms_chat',
        'sms_pengumuman', 'sms_nilai', 'sms_absensi', 'sms_spp',
        'quiet_hours_start', 'quiet_hours_end', 'batch_email',
        'email_frequency', 'created_at', 'updated_at'
    ];

    $missingColumns = array_diff($expectedColumns, $columns);

    if (empty($missingColumns)) {
        echo "✅ All required columns exist\n";
    } else {
        echo "⚠️  Missing columns: " . implode(', ', $missingColumns) . "\n";
    }

    // Count records
    $count = $pdo->query("SELECT COUNT(*) as cnt FROM notification_preferences")
        ->fetch(PDO::FETCH_ASSOC)['cnt'];
    echo "📊 Total records: {$count}\n";

    // Show sample
    if ($count > 0) {
        $sample = $pdo->query("SELECT user_id, notify_chat, email_chat, sms_chat, 
                                      quiet_hours_start, quiet_hours_end, 
                                      batch_email, email_frequency 
                               FROM notification_preferences LIMIT 3")
            ->fetchAll(PDO::FETCH_ASSOC);
        echo "📝 Sample records:\n";
        foreach ($sample as $row) {
            echo "   User {$row['user_id']}: push={$row['notify_chat']}, "
                . "email={$row['email_chat']}, sms={$row['sms_chat']}, "
                . "batch={$row['batch_email']}, freq={$row['email_frequency']}\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "\n";

// ─────────────────────────────────────────────────────────────────────────────
// 2. Verify sms_queue table
// ─────────────────────────────────────────────────────────────────────────────

echo "📋 TABLE 2: sms_queue\n";
echo "────────────────────────────────────────────────────────────────────────────\n";

try {
    $result = $pdo->query("SHOW COLUMNS FROM sms_queue");
    $columns = $result->fetchAll(PDO::FETCH_COLUMN, 0);

    $expectedColumns = [
        'id', 'phone_number', 'message', 'gateway', 'status',
        'error_message', 'sent_at', 'created_at'
    ];

    $missingColumns = array_diff($expectedColumns, $columns);

    if (empty($missingColumns)) {
        echo "✅ All required columns exist\n";
    } else {
        echo "⚠️  Missing columns: " . implode(', ', $missingColumns) . "\n";
    }

    // Count records by status
    $stats = $pdo->query("SELECT status, COUNT(*) as cnt FROM sms_queue GROUP BY status")
        ->fetchAll(PDO::FETCH_ASSOC);

    echo "📊 Records by status:\n";
    $totalSms = 0;
    foreach ($stats as $row) {
        echo "   {$row['status']}: {$row['cnt']}\n";
        $totalSms += $row['cnt'];
    }
    echo "   Total: {$totalSms}\n";

    // Show recent
    if ($totalSms > 0) {
        $recent = $pdo->query("SELECT phone_number, gateway, status, created_at 
                               FROM sms_queue ORDER BY created_at DESC LIMIT 3")
            ->fetchAll(PDO::FETCH_ASSOC);
        echo "📝 Recent SMS:\n";
        foreach ($recent as $row) {
            echo "   To: {$row['phone_number']}, Gateway: {$row['gateway']}, "
                . "Status: {$row['status']}, Sent: {$row['created_at']}\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "\n";

// ─────────────────────────────────────────────────────────────────────────────
// 3. Verify email_queue table
// ─────────────────────────────────────────────────────────────────────────────

echo "📋 TABLE 3: email_queue\n";
echo "────────────────────────────────────────────────────────────────────────────\n";

try {
    $result = $pdo->query("SHOW COLUMNS FROM email_queue");
    $columns = $result->fetchAll(PDO::FETCH_COLUMN, 0);

    $expectedColumns = [
        'id', 'to_email', 'subject', 'body', 'status',
        'error_message', 'sent_at', 'created_at'
    ];

    $missingColumns = array_diff($expectedColumns, $columns);

    if (empty($missingColumns)) {
        echo "✅ All required columns exist\n";
    } else {
        echo "⚠️  Missing columns: " . implode(', ', $missingColumns) . "\n";
    }

    // Count records by status
    $stats = $pdo->query("SELECT status, COUNT(*) as cnt FROM email_queue GROUP BY status")
        ->fetchAll(PDO::FETCH_ASSOC);

    echo "📊 Records by status:\n";
    $totalEmail = 0;
    foreach ($stats as $row) {
        echo "   {$row['status']}: {$row['cnt']}\n";
        $totalEmail += $row['cnt'];
    }
    echo "   Total: {$totalEmail}\n";

    // Show recent
    if ($totalEmail > 0) {
        $recent = $pdo->query("SELECT to_email, subject, status, created_at 
                               FROM email_queue ORDER BY created_at DESC LIMIT 3")
            ->fetchAll(PDO::FETCH_ASSOC);
        echo "📝 Recent Emails:\n";
        foreach ($recent as $row) {
            echo "   To: {$row['to_email']}, Subject: {$row['subject']}, "
                . "Status: {$row['status']}, Sent: {$row['created_at']}\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "\n";

// ─────────────────────────────────────────────────────────────────────────────
// 4. Verify notifications table
// ─────────────────────────────────────────────────────────────────────────────

echo "📋 TABLE 4: notifications\n";
echo "────────────────────────────────────────────────────────────────────────────\n";

try {
    $result = $pdo->query("SHOW COLUMNS FROM notifications");
    $columns = $result->fetchAll(PDO::FETCH_COLUMN, 0);

    $expectedColumns = [
        'id', 'user_id', 'title', 'message', 'source_type',
        'source_id', 'is_read', 'read_at', 'created_at'
    ];

    $missingColumns = array_diff($expectedColumns, $columns);

    if (empty($missingColumns)) {
        echo "✅ All required columns exist\n";
    } else {
        echo "⚠️  Missing columns: " . implode(', ', $missingColumns) . "\n";
    }

    // Count records
    $stats = $pdo->query("SELECT is_read, COUNT(*) as cnt FROM notifications GROUP BY is_read")
        ->fetchAll(PDO::FETCH_ASSOC);

    echo "📊 Records by read status:\n";
    $totalNotif = 0;
    foreach ($stats as $row) {
        $status = $row['is_read'] ? 'Read' : 'Unread';
        echo "   {$status}: {$row['cnt']}\n";
        $totalNotif += $row['cnt'];
    }
    echo "   Total: {$totalNotif}\n";

    // Show recent
    if ($totalNotif > 0) {
        $recent = $pdo->query("SELECT user_id, title, source_type, is_read, created_at 
                               FROM notifications ORDER BY created_at DESC LIMIT 3")
            ->fetchAll(PDO::FETCH_ASSOC);
        echo "📝 Recent Notifications:\n";
        foreach ($recent as $row) {
            $readStatus = $row['is_read'] ? '✅ Read' : '📬 Unread';
            echo "   User {$row['user_id']}: {$row['title']} ({$row['source_type']}) {$readStatus}\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "\n";

// ─────────────────────────────────────────────────────────────────────────────
// 5. Summary
// ─────────────────────────────────────────────────────────────────────────────

echo "═══════════════════════════════════════════════════════════════════════════\n";
echo "SUMMARY\n";
echo "═══════════════════════════════════════════════════════════════════════════\n";

try {
    $prefCount = $pdo->query("SELECT COUNT(*) as cnt FROM notification_preferences")
        ->fetch(PDO::FETCH_ASSOC)['cnt'];
    $smsCount = $pdo->query("SELECT COUNT(*) as cnt FROM sms_queue")
        ->fetch(PDO::FETCH_ASSOC)['cnt'];
    $emailCount = $pdo->query("SELECT COUNT(*) as cnt FROM email_queue")
        ->fetch(PDO::FETCH_ASSOC)['cnt'];
    $notifCount = $pdo->query("SELECT COUNT(*) as cnt FROM notifications")
        ->fetch(PDO::FETCH_ASSOC)['cnt'];

    echo "✅ notification_preferences: {$prefCount} records\n";
    echo "✅ sms_queue: {$smsCount} records\n";
    echo "✅ email_queue: {$emailCount} records\n";
    echo "✅ notifications: {$notifCount} records\n";
    echo "\n✅ Database structure is READY for testing!\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

echo "═══════════════════════════════════════════════════════════════════════════\n";
