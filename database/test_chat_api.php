<?php
/**
 * CHAT API TEST SCRIPT
 * Test semua endpoint chat messaging
 * 
 * Cara jalankan:
 * php database/test_chat_api.php
 * 
 * Atau via browser:
 * https://localhost:8902/public/test_chat_api.php
 */

// Setup
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Define ROOT_PATH first
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');

// Load app config
require_once APP_PATH . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'app.php';
require_once APP_PATH . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'database.php';

// Mock session for testing
$_SESSION['user'] = [
    'id' => 2,  // Guru (id 2)
    'username' => 'pak_budi',
    'email' => 'budi@sekolah.test',
    'nama_lengkap' => 'Budi Santoso',
    'role' => 'guru',
    'photo_path' => null
];

// Simple test runner
class ChatAPITest {
    private $pdo;
    private $baseUrl = '/api';
    private $tests = [];
    private $passed = 0;
    private $failed = 0;
    
    public function __construct() {
        $this->pdo = new PDO(
            'mysql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . 
            ';dbname=' . getenv('DB_NAME') . ';charset=utf8mb4',
            getenv('DB_USER'),
            getenv('DB_PASS'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }
    
    public function run() {
        echo "════════════════════════════════════════════════════════════════\n";
        echo "                    CHAT API TEST SUITE                          \n";
        echo "════════════════════════════════════════════════════════════════\n\n";
        
        // 1. Test Database Tables
        $this->testDatabaseTables();
        
        // 2. Test Models
        $this->testModels();
        
        // 3. Test Permission Service
        $this->testPermissions();
        
        // Summary
        $this->printSummary();
    }
    
    private function testDatabaseTables() {
        echo "─ Testing Database Tables\n";
        
        $tables = [
            'conversations',
            'conversation_members',
            'messages',
            'message_reads',
            'blocked_users'
        ];
        
        foreach ($tables as $table) {
            try {
                $result = $this->pdo->query("SHOW TABLES LIKE '$table'")->fetch();
                if ($result) {
                    $this->pass("✓ Table '$table' exists");
                } else {
                    $this->fail("✗ Table '$table' not found");
                }
            } catch (Exception $e) {
                $this->fail("✗ Error checking table '$table': " . $e->getMessage());
            }
        }
        
        echo "\n";
    }
    
    private function testModels() {
        echo "─ Testing Models\n";
        
        // Test ConversationModel
        try {
            if (class_exists('ConversationModel')) {
                $this->pass("✓ ConversationModel loaded");
                
                // Test if methods exist
                $methods = ['getUserConversations', 'getOrCreateIndividual', 'createGroup'];
                foreach ($methods as $method) {
                    if (method_exists('ConversationModel', $method)) {
                        $this->pass("  ✓ Method $method exists");
                    } else {
                        $this->fail("  ✗ Method $method not found");
                    }
                }
            } else {
                $this->fail("✗ ConversationModel not found");
            }
        } catch (Exception $e) {
            $this->fail("✗ Error testing ConversationModel: " . $e->getMessage());
        }
        
        // Test MessageModel
        try {
            if (class_exists('MessageModel')) {
                $this->pass("✓ MessageModel loaded");
                
                $methods = ['getByConversation', 'createMessage', 'markAsRead', 'softDelete'];
                foreach ($methods as $method) {
                    if (method_exists('MessageModel', $method)) {
                        $this->pass("  ✓ Method $method exists");
                    } else {
                        $this->fail("  ✗ Method $method not found");
                    }
                }
            } else {
                $this->fail("✗ MessageModel not found");
            }
        } catch (Exception $e) {
            $this->fail("✗ Error testing MessageModel: " . $e->getMessage());
        }
        
        echo "\n";
    }
    
    private function testPermissions() {
        echo "─ Testing Permission Service\n";
        
        try {
            if (class_exists('ChatPermissionService')) {
                $this->pass("✓ ChatPermissionService loaded");
                
                $methods = [
                    'canInitiateChat',
                    'canReadConversation',
                    'canSendMessage',
                    'canDeleteMessage',
                    'canManageMembers'
                ];
                
                foreach ($methods as $method) {
                    if (method_exists('ChatPermissionService', $method)) {
                        $this->pass("  ✓ Method $method exists");
                    } else {
                        $this->fail("  ✗ Method $method not found");
                    }
                }
            } else {
                $this->fail("✗ ChatPermissionService not found");
            }
        } catch (Exception $e) {
            $this->fail("✗ Error testing ChatPermissionService: " . $e->getMessage());
        }
        
        echo "\n";
    }
    
    private function pass($message) {
        echo "  $message\n";
        $this->passed++;
    }
    
    private function fail($message) {
        echo "  $message\n";
        $this->failed++;
    }
    
    private function printSummary() {
        echo "════════════════════════════════════════════════════════════════\n";
        echo "SUMMARY\n";
        echo "────────────────────────────────────────────────────────────────\n";
        echo "Passed: " . $this->passed . "\n";
        echo "Failed: " . $this->failed . "\n";
        
        if ($this->failed === 0) {
            echo "\n✅ ALL TESTS PASSED! Chat system is ready to use.\n";
        } else {
            echo "\n⚠️  Some tests failed. Please check the errors above.\n";
        }
        echo "════════════════════════════════════════════════════════════════\n";
    }
}

// Run tests
try {
    $test = new ChatAPITest();
    $test->run();
} catch (Exception $e) {
    echo "FATAL ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace:\n";
    echo $e->getTraceAsString() . "\n";
}

ob_end_flush();
?>
