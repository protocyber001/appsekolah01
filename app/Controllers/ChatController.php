<?php

/**
 * ChatController
 * Controller untuk API chat & messaging
 *
 * Endpoints:
 * GET    /api/conversations              → list conversation
 * POST   /api/conversations              → create conversation
 * GET    /api/conversations/{id}/messages → load messages
 * POST   /api/conversations/{id}/messages → kirim message
 * DELETE /api/messages/{id}              → delete message
 * POST   /api/messages/{id}/read         → mark as read
*/

class ChatController extends Controller
{
    private $conversationModel;
    private $messageModel;
    private $permissionService;
    private $userModel;
    private $notificationService;

    public function __construct()
    {
        $this->conversationModel = new ConversationModel();
        $this->messageModel = new MessageModel();
        $this->permissionService = new ChatPermissionService();
        $this->userModel = new UserModel();
        $this->notificationService = new NotificationService();
        // Require auth
        if (!isset($_SESSION['user'])) {
            http_response_code(401);
            die(json_encode(['success' => false, 'message' => 'Unauthorized']));
        }
    }

    /**
     * GET /pesan
     * Show chat page (UI)
*/
    public function showChatPage()
    {
        return $this->view('chat/index', [
            'title' => 'Pesan',
            'scripts' => ['chat']
        ]);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // CONVERSATIONS
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * GET /api/conversations
     * List semua conversation user
*/
    public function getConversations()
    {
        $userId = $_SESSION['user']['id'];
        $page = (int) ($_GET['page'] ?? 1);
        $limit = min((int) ($_GET['limit'] ?? 20), 50);
        $offset = ($page - 1) * $limit;
        try {
            $conversations = $this->conversationModel->getUserConversations($userId, $limit, $offset);
            $result = [];
            foreach ($conversations as $conv) {
                $result[] = [
                    'id' => (int) $conv['id'],
                    'type' => $conv['conversation_type'],
                    'title' => $conv['title'] ?? $this->getOtherMemberName($conv),
                    'unread_count' => (int) ($conv['unread_count'] ?? 0),
                    'last_message' => $conv['last_message'],
                    'last_message_at' => $conv['last_message_at'],
                    'is_muted' => (bool) $conv['is_muted'],
                    'members' => $this->parseMembers($conv['other_members'] ?? '')
                ];
            }

            return Response::json([
                'success' => true,
                'data' => $result,
                'total' => count($result)
            ]);
        } catch (Exception $e) {
            return Response::error('Error loading conversations: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/conversations
     * Create atau get existing 1:1 conversation
     *
     * Body: { "target_user_id": 5 }
*/
    public function createConversation()
    {
        $userId = $_SESSION['user']['id'];
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $targetId = (int) ($input['target_user_id'] ?? 0);
// Validasi
        if ($targetId <= 0) {
            return Response::error('target_user_id wajib', 400);
        }

        try {
// Cek permission
            if (!$this->permissionService->canInitiateChat($userId, $targetId)) {
                return Response::error('Anda tidak bisa chat dengan user ini', 403);
            }

            // Cek existing
            $existing = $this->conversationModel->getOrCreateIndividual($userId, $targetId);
            if ($existing) {
                return Response::json([
                    'success' => true,
                    'data' => ['id' => (int) $existing['id']],
                    'message' => 'Conversation sudah ada'
                ]);
            }

            // Create
            $pdo = $this->conversationModel->getPdo();
            $stmt = $pdo->prepare("
                INSERT INTO conversations (conversation_type, created_by, created_at)
                VALUES ('individual', :user_id, NOW())
            ");
            $stmt->execute([':user_id' => $userId]);
            $convId = (int) $pdo->lastInsertId();
// Add members (use literal conv_id to avoid duplicate param issue)
            $pdo->prepare("
                INSERT INTO conversation_members (conversation_id, user_id, role)
                VALUES ({$convId}, :user_id, 'member'),
                       ({$convId}, :target_id, 'member')
            ")->execute([
                ':user_id' => $userId,
                ':target_id' => $targetId
            ]);
            return Response::json([
                'success' => true,
                'data' => ['id' => (int) $convId],
                'message' => 'Conversation dibuat'
            ], 201);
        } catch (Exception $e) {
            return Response::error('Error creating conversation: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/users/search?q=keyword
     * Cari user yang bisa diajak chat
*/
    public function searchUsers()
    {
        $userId = $_SESSION['user']['id'];
        $role   = $_SESSION['user']['role'];
        $q      = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) {
            return Response::json(['success' => true, 'data' => []]);
        }

        try {
            $pdo  = $this->userModel->getPdo();
            $like = '%' . $q . '%';
// Admin bisa cari semua user aktif
            // Guru/siswa/ortu hanya user aktif (permission dicek saat create conversation)
            $sql = "
                SELECT id, nama_lengkap, role, foto
                FROM users
                WHERE deleted_at IS NULL
                AND is_active = 1
                AND id != :uid
                AND (nama_lengkap LIKE :q1 OR email LIKE :q2)
                ORDER BY nama_lengkap ASC
                LIMIT 20
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':uid' => $userId, ':q1' => $like, ':q2' => $like]);
            $users = $stmt->fetchAll();
            $result = array_map(function ($u) {

                $fotoUrlResolved = $this->resolveUserFotoUrl((string) ($u['foto'] ?? ''), (string) ($u['role'] ?? ''));
                return [
                    'id'           => (int) $u['id'],
                    'nama_lengkap' => $u['nama_lengkap'],
                    'role'         => $u['role'],
                    'foto'         => $fotoUrlResolved,
                ];
            }, $users);
            return Response::json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            return Response::error('Error searching users: ' . $e->getMessage(), 500);
        }
    }

    // ═════════════════════════════════════════════════════════════════════════
    // MESSAGES
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * GET /api/conversations/{id}/messages
     * Load messages dengan pagination atau polling
*/
    public function getMessages($conversationId)
    {
        $userId = $_SESSION['user']['id'];
        $conversationId = (int) $conversationId;
        $page = (int) ($_GET['page'] ?? 1);
        $limit = min((int) ($_GET['limit'] ?? 30), 100);
        $since = $_GET['since'] ?? null;
        try {
        // Cek permission
            if (!$this->permissionService->canReadConversation($userId, $conversationId)) {
                return Response::error('Anda tidak bisa akses conversation ini', 403);
            }

            // Load messages
            if ($since) {
// Polling - ambil pesan baru sejak timestamp
                $messages = $this->messageModel->getNewerThan($conversationId, $since);
            } else {
        // Initial load dengan pagination
                $messages = $this->messageModel->getByConversation($conversationId, $page, $limit);
        // Mark all as read
                $this->messageModel->markConversationAsRead($conversationId, $userId);
            }

            // Add reply details untuk setiap message yang punya reply_to_message_id
            $messages = array_map(function ($msg) {

                if ($msg['reply_to_message_id']) {
                    if (!empty($msg['reply_message_text'])) {
                        $msg['reply_to'] = [
                            'id' => (int) $msg['reply_to_message_id'],
                            'sender_name' => $msg['reply_sender_name'] ?? 'Unknown',
                            'message_text' => $msg['reply_message_text']
                        ];
                    }
                }
                return $msg;
            }, $messages);
        // Normalisasi URL foto & attachment agar tidak broken
                    $messages = array_map(function ($msg) {

                        $msg['foto'] = $this->resolveUserFotoUrl((string) ($msg['foto'] ?? ''), (string) ($msg['role'] ?? ''));
                        $msg['attachment_path'] = $this->resolveAttachmentUrl((string) ($msg['attachment_path'] ?? ''));
                        return $msg;
                    }, $messages);
            return Response::json([
                        'success' => true,
                        'data' => $messages,
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $this->messageModel->getCount($conversationId)
            ]);
        } catch (Exception $e) {
            return Response::error('Error loading messages: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/conversations/{id}/messages
     * Kirim pesan baru
     *
     * Form: {
     *   "message_text": "Halo",
     *   "reply_to_message_id": null,
     *   "attachment": <file>
     * }
*/
    public function sendMessage($conversationId)
    {
        $userId = $_SESSION['user']['id'];
        $conversationId = (int) $conversationId;
        try {
        // Validasi CSRF (akan auto-return 403 via Response::error jika invalid)
            $this->validateCsrf();
        // Cek permission
            if (!$this->permissionService->canSendMessage($userId, $conversationId)) {
                return Response::error('Anda tidak bisa kirim pesan', 403);
            }

            $messageText = trim($_POST['message_text'] ?? '');
            $replyToId = (int) ($_POST['reply_to_message_id'] ?? 0) ?: null;
        // Validasi
            if (empty($messageText) && empty($_FILES['attachment'] ?? null)) {
                return Response::error('Pesan atau attachment wajib diisi', 400);
            }

            $messageText = substr($messageText, 0, 5000);
        // Validasi reply target harus berada di conversation yang sama dan tidak terhapus
            $replyToData = null;
            if ($replyToId) {
                $replyMsg = $this->messageModel->findById($replyToId);
                if (
                    !$replyMsg ||
                    !empty($replyMsg['deleted_at']) ||
                    (int) ($replyMsg['conversation_id'] ?? 0) !== $conversationId
                ) {
                    return Response::error('Pesan yang dibalas tidak valid', 422);
                }

                $replySender = $this->userModel->findById((int) ($replyMsg['sender_id'] ?? 0));
                $replyToData = [
                    'id' => (int) $replyMsg['id'],
                    'sender_name' => $replySender['nama_lengkap'] ?? 'Unknown',
                    'message_text' => $replyMsg['message_text'] ?? ''
                ];
            }

            // Handle attachment
            $attachmentPath = null;
            $mimeType = null;
            $fileSize = null;
            if (!empty($_FILES['attachment'])) {
                $file = $_FILES['attachment'];
                $maxSize = 10 * 1024 * 1024;
    // 10MB

                // Validasi file
                if ($file['size'] > $maxSize) {
                    return Response::error('File terlalu besar (max 10MB)', 400);
                }

                $allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/gif',
                'image/webp',
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                ];
                if (!in_array($file['type'], $allowedTypes)) {
                    return Response::error('Tipe file tidak diizinkan', 400);
                }

                // Jika image dan tersedia API key host gratis (ImgBB), upload ke sana dulu
                $isImage = str_starts_with((string) $file['type'], 'image/');
                if ($isImage) {
                    $hostedUrl = $this->uploadImageToFreeHost($file);
                    if (!empty($hostedUrl)) {
                        $attachmentPath = $hostedUrl;
                    }
                }

                // Fallback: simpan lokal jika host gratis tidak tersedia / gagal
                if (empty($attachmentPath)) {
    // Simpan di public/storage/messages agar bisa diakses via URL /storage/messages/*
                    $uploadDir = PUBLIC_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'messages';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($file['name'] ?? 'file'));
                    $filename = time() . '_' . $safeName;
                    $uploadPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
                    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
                        return Response::error('Upload file gagal', 500);
                    }

                    $attachmentPath = 'storage/messages/' . $filename;
                }

                $mimeType = $file['type'];
                $fileSize = $file['size'];
            }

            // Create message
            $messageId = $this->messageModel->createMessage($conversationId, $userId, $messageText, $replyToId, $attachmentPath, $mimeType, $fileSize);
            if (!$messageId) {
                return Response::error('Gagal menyimpan pesan', 500);
            }

            // Notify other members
            $this->notifyNewMessage($conversationId, $userId, $messageId);
// Get message details untuk response
            $message = $this->messageModel->findById($messageId);
            return Response::json([
                'success' => true,
                'data' => [
                    'id' => (int) $messageId,
                    'sender_id' => $userId,
                    'sender_name' => $_SESSION['user']['nama_lengkap'] ?? 'Saya',
                    'foto' => $this->resolveUserFotoUrl((string) ($_SESSION['user']['foto'] ?? ''), (string) ($_SESSION['user']['role'] ?? '')),
                    'message_text' => $messageText,
                    'reply_to_message_id' => $replyToId,
                    'reply_to' => $replyToData,
                    'attachment_path' => $this->resolveAttachmentUrl((string) $attachmentPath),
                    'attachment_mime_type' => $mimeType,
                    'created_at' => date('c')
                ]
            ], 201);
        } catch (Exception $e) {
            return Response::error('Error sending message: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/messages/{id}
     * Soft delete message
*/
    public function deleteMessage($messageId)
    {
        $userId = $_SESSION['user']['id'];
        $messageId = (int) $messageId;
        try {
            $message = $this->messageModel->findById($messageId);
            if (!$message) {
                return Response::error('Pesan tidak ditemukan', 404);
            }

            // Cek permission
            $conversationId = $message['conversation_id'];
            if (!$this->permissionService->canDeleteMessage($userId, $messageId, $conversationId)) {
                return Response::error('Anda tidak bisa hapus pesan ini', 403);
            }

            // Soft delete
            if ($this->messageModel->softDelete($messageId, $userId)) {
                return Response::json(['success' => true, 'message' => 'Pesan dihapus']);
            }

            return Response::error('Gagal menghapus pesan', 500);
        } catch (Exception $e) {
            return Response::error('Error deleting message: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/messages/{id}/read
     * Mark message sebagai read
*/
    public function markAsRead($messageId)
    {
        $userId = $_SESSION['user']['id'];
        $messageId = (int) $messageId;
        try {
            $message = $this->messageModel->findById($messageId);
            if (!$message) {
                return Response::error('Pesan tidak ditemukan', 404);
            }

            // Cek permission
            if (!$this->permissionService->canReadConversation($userId, $message['conversation_id'])) {
                return Response::error('Unauthorized', 403);
            }

            // Mark as read
            $this->messageModel->markAsRead($messageId, $userId);
            return Response::json(['success' => true]);
        } catch (Exception $e) {
            return Response::error('Error marking message: ' . $e->getMessage(), 500);
        }
    }

    // ═════════════════════════════════════════════════════════════════════════
    // HELPERS
    // ═════════════════════════════════════════════════════════════════════════

    private function getOtherMemberName($conversation): string
    {
        $members = $this->parseMembers($conversation['other_members'] ?? '');
        if (empty($members)) {
            return 'Unknown';
        }
        return $members[0]['nama_lengkap'] ?? 'Unknown';
    }

    private function parseMembers($memberString): array
    {
        if (empty($memberString)) {
            return [];
        }

        $result = [];
        $pairs = explode('||', $memberString);
        foreach ($pairs as $pair) {
            if (empty(trim($pair))) {
                continue;
            }
            $parts = explode('|', $pair);
            if (count($parts) >= 2) {
                $fotoRaw = $parts[2] ?? '';
                $fotoUrlResolved = $this->resolveUserFotoUrl((string) $fotoRaw, '');
                $result[] = [
                'id' => (int) $parts[0],
                'nama_lengkap' => $parts[1],
                'foto' => $fotoUrlResolved
                ];
            }
        }

        return $result;
    }

    private function resolveUserFotoUrl(string $fotoRaw, string $role = ''): string
    {
        $fotoRaw = trim($fotoRaw);
        if ($fotoRaw === '' || in_array(strtolower($fotoRaw), ['null', 'undefined', 'none', '-', '0'], true)) {
            return url('/assets/img/avatar-placeholder.png');
        }

        // URL absolut
        if (str_starts_with($fotoRaw, 'http://') || str_starts_with($fotoRaw, 'https://')) {
            return $fotoRaw;
        }

        // Sudah path absolut aplikasi
        if (str_starts_with($fotoRaw, '/')) {
            return url($fotoRaw);
        }

        // Path relatif uploads/*
        if (str_starts_with($fotoRaw, 'uploads/')) {
            return url('/' . $fotoRaw);
        }

        // Fallback gunakan helper fotoUrl sesuai role
        $roleType = ($role === 'siswa') ? 'siswa' : 'guru';
        return fotoUrl($fotoRaw, $roleType);
    }

    private function resolveAttachmentUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        // Sudah URL absolut (termasuk host gratis)
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Path absolut aplikasi
        if (str_starts_with($path, '/')) {
            return url($path);
        }

        // Backward compatibility: attachment lama tersimpan di STORAGE_PATH/messages
        // tapi URL publik mengarah ke /storage/messages. Sinkronkan otomatis jika perlu.
        $normalized = ltrim($path, '/');
        if (str_starts_with($normalized, 'storage/messages/')) {
            $relativeFile = substr($normalized, strlen('storage/messages/'));
            $publicFile = PUBLIC_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'messages' . DIRECTORY_SEPARATOR . $relativeFile;
            $legacyFile = STORAGE_PATH . DIRECTORY_SEPARATOR . 'messages' . DIRECTORY_SEPARATOR . $relativeFile;
            if (!is_file($publicFile) && is_file($legacyFile)) {
                $publicDir = dirname($publicFile);
                if (!is_dir($publicDir)) {
                    @mkdir($publicDir, 0755, true);
                }
                @copy($legacyFile, $publicFile);
            }

            return url('/' . $normalized);
        }

        // Path relatif aplikasi
        return url('/' . ltrim($path, '/'));
    }

    /**
     * Upload image ke ImgBB (host gratis) jika IMGBB_API_KEY tersedia.
     * Return URL gambar jika sukses, null jika gagal / tidak tersedia.
*/
    private function uploadImageToFreeHost(array $file): ?string
    {
        $apiKey = trim((string) ($_ENV['IMGBB_API_KEY'] ?? ''));
        if ($apiKey === '') {
            return null;
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            return null;
        }

        $binary = @file_get_contents($tmp);
        if ($binary === false) {
            return null;
        }

        $ch = curl_init('https://api.imgbb.com/1/upload?key=' . urlencode($apiKey));
        if (!$ch) {
            return null;
        }

        $payload = [
            'image' => base64_encode($binary),
            'name' => pathinfo((string) ($file['name'] ?? 'image'), PATHINFO_FILENAME),
        ];
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false || $httpCode < 200 || $httpCode >= 300) {
            return null;
        }

        $json = json_decode($raw, true);
        if (!is_array($json) || empty($json['success'])) {
            return null;
        }

        $url = (string) ($json['data']['url'] ?? '');
        return $url !== '' ? $url : null;
    }

    private function notifyNewMessage(int $conversationId, int $senderId, int $messageId)
    {
        // Get sender info
        $sender = $this->userModel->findById($senderId);
        $senderName = $sender['nama_lengkap'] ?? 'Unknown';

        // Get message info
        $message = $this->messageModel->findById($messageId);
        $messagePreview = substr((string) ($message['message_text'] ?? ''), 0, 100);

        // Get all members
        $pdo = $this->conversationModel->getPdo();
        $stmt = $pdo->prepare("
            SELECT user_id FROM conversation_members
            WHERE conversation_id = :conv_id
            AND user_id != :sender_id
            AND deleted_at IS NULL
            AND left_at IS NULL
        ");
        $stmt->execute([
            ':conv_id' => $conversationId,
            ':sender_id' => $senderId
        ]);
        $members = $stmt->fetchAll();

        // Send notifications to each member respecting their preferences
        foreach ($members as $member) {
            $recipientId = (int) $member['user_id'];

            // Get recipient notification preferences
            $preferences = $this->notificationService->getPreferences($recipientId);

            // Check if user has chat notifications enabled
            if (!empty($preferences)) {
                // Send push notification if enabled
                if (!empty($preferences['push_chat'])) {
                    $this->notificationService->notify(
                        $recipientId,
                        "📧 Pesan dari {$senderName}",
                        $messagePreview,
                        'chat',
                        $messageId,
                        ['priority' => 'high', 'icon' => '💬']
                    );
                }

                // Queue email notification if enabled
                if (!empty($preferences['email_chat'])) {
                    $emailService = new EmailBlastService();
                    $recipient = $this->userModel->findById($recipientId);
                    $recipientEmail = $recipient['email'] ?? null;

                    if (!empty($recipientEmail)) {
                        $emailService->queue(
                            $recipientEmail,
                            "Pesan baru dari {$senderName}",
                            "<p>Anda menerima pesan baru dari <strong>{$senderName}</strong></p>
                            <blockquote>{$messagePreview}</blockquote>
                            <p><a href='" . url('/pesan') . "'>Buka Pesan</a></p>"
                        );
                    }
                }

                // Queue SMS notification if enabled (requires SMSGatewayHelper)
                if (!empty($preferences['sms_chat'])) {
                    $recipient = $this->userModel->findById($recipientId);
                    $recipientPhone = $recipient['no_hp'] ?? null;

                    if (!empty($recipientPhone)) {
                        $smsHelper = new SMSGatewayHelper();
                        $smsHelper->queue(
                            $recipientPhone,
                            "Pesan dari {$senderName}: {$messagePreview}"
                        );
                    }
                }
            }
        }
    }

    /**
     * GET /api/messages/unread-count
     * Get total unread messages count for current user
*/
    public function getUnreadCount()
    {
        $userId = $_SESSION['user']['id'];
        try {
            $conversations = $this->conversationModel->getUserConversations($userId, 1000, 0);
        // Get all conversations

            $totalUnread = 0;
            foreach ($conversations as $conv) {
                $totalUnread += (int) ($conv['unread_count'] ?? 0);
            }

            return Response::json([
                'success' => true,
                'data' => ['total_unread' => $totalUnread]
            ]);
        } catch (Exception $e) {
            return Response::error('Error getting unread count: ' . $e->getMessage(), 500);
        }
    }
}
