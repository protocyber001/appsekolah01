<?php
/**
 * Discover TempEmail API endpoints that put emails into inbox
 */
$baseUrl = 'https://192.168.0.100:8901/api';
$ctx = stream_context_create([
    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true],
    'http' => ['timeout' => 5, 'ignore_errors' => true]
]);

$endpoints = [
    '/inbox'         => 'GET',
    '/sent'          => 'GET', 
    '/receive'       => 'POST',
    '/incoming'      => 'POST',
    '/deliver'       => 'POST',
    '/inbox/receive' => 'POST',
    '/inbox/add'     => 'POST',
    '/messages'      => 'POST',
];

$testData = json_encode([
    'from'      => 'ppdb@sekolah.local',
    'to'        => 'andicalya2@anaksekolah.com',
    'subject'   => 'Inbox Test ' . date('H:i:s'),
    'html_body' => '<p>Testing inbox delivery</p>',
    'body'      => 'Testing inbox delivery',
]);

echo "=== Discovering TempEmail Inbox Endpoints ===" . PHP_EOL . PHP_EOL;

foreach ($endpoints as $ep => $method) {
    $url = $baseUrl . $ep;
    
    if ($method === 'GET') {
        $resp = @file_get_contents($url, false, $ctx);
    } else {
        $postCtx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nAccept: application/json",
                'content' => $testData,
                'timeout' => 5,
                'ignore_errors' => true,
            ],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true],
        ]);
        $resp = @file_get_contents($url, false, $postCtx);
    }
    
    $status = isset($http_response_header) ? $http_response_header[0] : 'no response';
    echo "$method $ep → $status" . PHP_EOL;
    if ($resp) {
        $decoded = json_decode($resp, true);
        if ($decoded) {
            echo "   " . json_encode($decoded, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        }
    }
    echo PHP_EOL;
}

// Also try POST to /api/inbox directly
echo "--- POST /api/inbox (form-urlencoded) ---" . PHP_EOL;
$formCtx = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => 'Content-Type: application/x-www-form-urlencoded',
        'content' => http_build_query([
            'from' => 'ppdb@sekolah.local',
            'to'   => 'andicalya2@anaksekolah.com',
            'subject' => 'Inbox Form Test ' . date('H:i:s'),
            'html_body' => '<p>Form inbox test</p>',
        ]),
        'timeout' => 5,
        'ignore_errors' => true,
    ],
    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true],
]);
$resp = @file_get_contents($baseUrl . '/inbox', false, $formCtx);
$status = isset($http_response_header) ? $http_response_header[0] : 'no response';
echo "$status" . PHP_EOL;
echo ($resp ?: 'empty') . PHP_EOL . PHP_EOL;

// Try POST /api/send with type=inbox or folder=inbox
echo "--- POST /api/send with folder=inbox ---" . PHP_EOL;
$inboxData = json_encode([
    'from'      => 'ppdb@sekolah.local',
    'to'        => 'andicalya2@anaksekolah.com',
    'subject'   => 'Send+Folder Test ' . date('H:i:s'),
    'html_body' => '<p>Testing send with folder=inbox</p>',
    'folder'    => 'inbox',
    'type'      => 'incoming',
]);
$folderCtx = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/json",
        'content' => $inboxData,
        'timeout' => 5,
        'ignore_errors' => true,
    ],
    'ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true],
]);
$resp = @file_get_contents($baseUrl . '/send', false, $folderCtx);
$status = isset($http_response_header) ? $http_response_header[0] : 'no response';
echo "$status" . PHP_EOL;
echo ($resp ?: 'empty') . PHP_EOL . PHP_EOL;

// Check inbox count now
echo "--- Final Inbox Check ---" . PHP_EOL;
$resp = @file_get_contents($baseUrl . '/inbox', false, $ctx);
$data = json_decode($resp, true);
echo "Total in inbox: " . ($data['data']['total'] ?? 'unknown') . PHP_EOL;

// Check sent count now
echo "--- Final Sent Check ---" . PHP_EOL;
$resp = @file_get_contents($baseUrl . '/sent', false, $ctx);
$data = json_decode($resp, true);
echo "Total in sent: " . ($data['data']['total'] ?? 'unknown') . PHP_EOL;
