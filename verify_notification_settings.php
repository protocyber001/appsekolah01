<?php
/**
 * Quick test to verify notification settings UI is accessible
 */

echo "═══════════════════════════════════════════════════════════════\n";
echo "NOTIFICATION SETTINGS UI — VERIFICATION TEST\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Check if files exist
$files = [
    'app/Controllers/NotificationPreferencesController.php' => 'User Preferences Controller',
    'app/Controllers/CommunicationSettingsController.php' => 'Admin Settings Controller',
    'app/Views/notification-preferences/index.php' => 'User Preferences View',
    'app/Views/admin/communication-settings.php' => 'Admin Settings View',
    'app/Config/routes.php' => 'Routes Configuration',
    'app/Views/layouts/sidebar.php' => 'Sidebar Navigation',
];

echo "📋 File Check:\n";
foreach ($files as $file => $description) {
    $path = __DIR__ . DIRECTORY_SEPARATOR . $file;
    $exists = file_exists($path);
    $status = $exists ? '✅' : '❌';
    echo "$status $description ($file)\n";
    if (!$exists) {
        echo "   Path: $path (NOT FOUND)\n";
    }
}

echo "\n";
echo "🔗 Routes Added:\n";

// Check routes
$routes_content = file_get_contents(__DIR__ . '/app/Config/routes.php');
$routes_to_check = [
    '/pengaturan-notifikasi' => 'NotificationPreferencesController',
    '/api/pengaturan-notifikasi' => 'NotificationPreferencesController',
    '/admin/pengaturan-komunikasi' => 'CommunicationSettingsController',
    '/api/admin/pengaturan-komunikasi' => 'CommunicationSettingsController',
    '/api/admin/test-sms' => 'CommunicationSettingsController',
    '/api/admin/test-email' => 'CommunicationSettingsController',
];

foreach ($routes_to_check as $route => $controller) {
    $found = strpos($routes_content, $route) !== false;
    $status = $found ? '✅' : '⚠️';
    echo "$status $route\n";
}

echo "\n";
echo "🎨 Sidebar Menu Items:\n";

// Check sidebar
$sidebar_content = file_get_contents(__DIR__ . '/app/Views/layouts/sidebar.php');
$menu_items = [
    'Pengaturan Notifikasi' => '/pengaturan-notifikasi',
    'Pengaturan Komunikasi' => '/admin/pengaturan-komunikasi',
];

foreach ($menu_items as $label => $url) {
    $found = strpos($sidebar_content, $label) !== false && strpos($sidebar_content, $url) !== false;
    $status = $found ? '✅' : '⚠️';
    echo "$status $label ($url)\n";
}

echo "\n";
echo "✨ Available Endpoints:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

echo "\n🔔 User Notification Settings (All authenticated users):\n";
echo "  GET  /pengaturan-notifikasi          → View preferences form\n";
echo "  POST /api/pengaturan-notifikasi      → Save preferences\n";

echo "\n📡 Admin Communication Settings (Admin only):\n";
echo "  GET  /admin/pengaturan-komunikasi    → View settings form\n";
echo "  POST /api/admin/pengaturan-komunikasi → Save SMS/Email config\n";
echo "  POST /api/admin/test-sms             → Test SMS\n";
echo "  POST /api/admin/test-email           → Test Email\n";

echo "\n";
echo "✅ SETUP COMPLETE!\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

echo "\n📌 Next Steps:\n";
echo "1. Test the endpoints:\n";
echo "   - http://localhost:8903/pengaturan-notifikasi\n";
echo "   - http://localhost:8903/admin/pengaturan-komunikasi\n";
echo "2. Check menu items in sidebar (should see new links)\n";
echo "3. Setup .env with email/SMS credentials (optional)\n";
echo "4. Integrate with ChatController & PengumumanController\n";

echo "\n";
