<?php

/**
 * ChatController
 * Controller untuk API chat & messaging
 *
 * Endpoints:
 * GET    /api/conversations                       → list conversation
 * POST   /api/conversations                       → create conversation (1:1)
 * GET    /api/conversations/{id}/messages         → load messages
 * POST   /api/conversations/{id}/messages         → kirim message
 * GET    /api/conversations/{id}/members          → list group members
 * POST   /api/conversations/{id}/members/add      → add members ke group
 * DELETE /api/conversations/{id}/members/{memberId} → remove member dari group
 * DELETE /api/messages/{id}                       → delete message
 * POST   /api/messages/{id}/read                  → mark as read
 * GET    /api/messages/unread-count               → get total unread count
 * GET    /api/users/search                        → search users bisa dichat
 */
class ChatController extends Controller
{
    private $conversationModel;
    private $messageModel;
    private $permissionService;
    private $userModel;
    private $notificationService;
    private BroadcastAuditLog $auditLog;

    public function __construct()
    {
        $this->conversationModel = new ConversationModel();
        $this->messageModel = new MessageModel();
        $this->permissionService = new ChatPermissionService();
        $this->userModel = new UserModel();
        $this->notificationService = new NotificationService();
        $this->auditLog = new BroadcastAuditLog();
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
    public function showChatPage(): void
    {
        $this->view('chat/index', [
            'title' => 'Pesan',
            'scripts' => ['chat'],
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
            $conversations = $this->conversationModel->getUserConversations(
                $userId,
                $limit,
                $offset,
            );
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
                    'members' => $this->parseMembers($conv['other_members'] ?? ''),
                ];
            }

            return Response::json([
                'success' => true,
                'data' => $result,
                'total' => count($result),
            ]);
        } catch (Exception $e) {
            return Response::error('Error loading conversations: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/chat/special-groups
     * Get broadcast & group channels (broadcast all, subject groups, class groups)
     */
    public function getSpecialGroups()
    {
        $userId = $_SESSION['user']['id'];
        $userRole = $_SESSION['user']['role'] ?? '';

        try {
            $pdo = $this->conversationModel->getPdo();
            $specialGroups = [];

            // 1. BROADCAST ALL (untuk admin & guru)
            if (in_array($userRole, ['admin', 'guru'], true)) {
                $stmt = $pdo->prepare("
                    SELECT id, title, description, created_at
                    FROM conversations
                    WHERE title LIKE '%Broadcast%'
                    OR title LIKE '%Semua Pengguna%'
                    ORDER BY title ASC
                    LIMIT 1
                ");
                $stmt->execute();
                $broadcast = $stmt->fetch();

                if (!$broadcast) {
                    // Auto-create broadcast conversation
                    $stmt = $pdo->prepare("
                        INSERT INTO conversations (conversation_type,
                            title, description, created_by, created_at)
                        VALUES ('broadcast', 'Broadcast ke Semua',
                            'Kirim pesan ke semua pengguna', :user_id, NOW())
                    ");
                    $stmt->execute([':user_id' => $userId]);
                    $broadcastId = (int) $pdo->lastInsertId();

                    // Auto-add all users to broadcast
                    $usersStmt = $pdo->query('SELECT id FROM users WHERE deleted_at IS NULL');
                    $usersStmt->execute();
                    foreach ($usersStmt as $user) {
                        $pdo->prepare("
                            INSERT IGNORE INTO conversation_members
                                (conversation_id, user_id, role, joined_at)
                            VALUES (:conv_id, :user_id, 'member', NOW())
                        ")->execute([':conv_id' => $broadcastId, ':user_id' => $user['id']]);
                    }

                    $specialGroups[] = [
                        'id' => $broadcastId,
                        'title' => 'Broadcast ke Semua',
                        'type' => 'broadcast',
                        'description' => '👥 Semua pengguna',
                        'icon' => '📢',
                        'member_count' => 0,
                        'members' => [],
                    ];
                } else {
                    $specialGroups[] = [
                        'id' => (int) $broadcast['id'],
                        'title' => $broadcast['title'],
                        'type' => 'broadcast',
                        'description' => '👥 Semua pengguna',
                        'icon' => '📢',
                        'member_count' => 0,
                        'members' => [],
                    ];
                }
            }

            // 2. SUBJECT GROUPS (Dari mata pelajaran yang diajar/diambil)
            if ($userRole === 'guru') {
                // Guru: grup per mata pelajaran yang diajar
                $stmt = $pdo->prepare('
                    SELECT DISTINCT m.id, m.nama as mapel_name
                    FROM jadwal_pelajaran jp
                    JOIN mapel m ON m.id = jp.mapel_id
                    WHERE jp.guru_id = :user_id
                    AND jp.deleted_at IS NULL
                    AND m.deleted_at IS NULL
                    ORDER BY m.nama ASC
                ');
                $stmt->execute([':user_id' => $userId]);

                foreach ($stmt as $mapel) {
                    $groupTitle = 'Kelas: ' . $mapel['mapel_name'];
                    // Find or create conversation
                    $convStmt = $pdo->prepare("
                        SELECT id FROM conversations
                        WHERE title = :title
                        AND conversation_type = 'subject_group'
                        AND deleted_at IS NULL
                        LIMIT 1
                    ");
                    $convStmt->execute([':title' => $groupTitle]);
                    $conv = $convStmt->fetch();

                    if (!$conv) {
                        // Create conversation
                        $createStmt = $pdo->prepare("
                            INSERT INTO conversations
                                (conversation_type, title, description, created_by, created_at)
                            VALUES ('subject_group', :title, :desc, :user_id, NOW())
                        ");
                        $createStmt->execute([
                            ':title' => $groupTitle,
                            ':desc' => $mapel['mapel_name'],
                            ':user_id' => $userId,
                        ]);
                        $convId = (int) $pdo->lastInsertId();
                    } else {
                        $convId = (int) $conv['id'];
                    }

                    // Add current user as member if not already
                    $pdo->prepare("
                        INSERT IGNORE INTO conversation_members
                            (conversation_id, user_id, role, joined_at)
                        VALUES (:conv_id, :user_id, 'member', NOW())
                    ")->execute([':conv_id' => $convId, ':user_id' => $userId]);

                    $specialGroups[] = [
                        'id' => $convId,
                        'title' => $groupTitle,
                        'type' => 'subject_group',
                        'description' => $mapel['mapel_name'],
                        'icon' => '📚',
                        'member_count' => 0,
                        'members' => [],
                    ];
                }
            } elseif ($userRole === 'siswa') {
                // Siswa: grup per guru yang mengajar
                $stmt = $pdo->prepare('
                    SELECT DISTINCT jp.guru_id, u.nama_lengkap, m.nama as mapel_name
                    FROM jadwal_pelajaran jp
                    JOIN kelas k ON k.id = jp.kelas_id
                    JOIN siswa_kelas sk ON sk.kelas_id = k.id
                    JOIN siswa s ON s.id = sk.siswa_id
                    JOIN guru g ON g.id = jp.guru_id
                    JOIN users u ON u.id = g.user_id
                    JOIN mapel m ON m.id = jp.mapel_id
                    WHERE s.user_id = :user_id
                    AND jp.deleted_at IS NULL
                    AND s.deleted_at IS NULL
                    ORDER BY u.nama_lengkap ASC
                ');
                $stmt->execute([':user_id' => $userId]);

                foreach ($stmt as $row) {
                    $groupTitle = 'Guru: ' . $row['nama_lengkap'] . ' (' . $row['mapel_name'] . ')';
                    // Find or create conversation
                    $convStmt = $pdo->prepare("
                        SELECT id FROM conversations
                        WHERE title = :title
                        AND conversation_type = 'subject_group'
                        AND deleted_at IS NULL
                        LIMIT 1
                    ");
                    $convStmt->execute([':title' => $groupTitle]);
                    $conv = $convStmt->fetch();

                    if (!$conv) {
                        $createStmt = $pdo->prepare("
                            INSERT INTO conversations
                                (conversation_type, title, description, created_by, created_at)
                            VALUES ('subject_group', :title, :desc, :user_id, NOW())
                        ");
                        $createStmt->execute([
                            ':title' => $groupTitle,
                            ':desc' => $row['mapel_name'],
                            ':user_id' => $userId,
                        ]);
                        $convId = (int) $pdo->lastInsertId();
                    } else {
                        $convId = (int) $conv['id'];
                    }

                    // Add current user as member if not already
                    $pdo->prepare("
                        INSERT IGNORE INTO conversation_members
                            (conversation_id, user_id, role, joined_at)
                        VALUES (:conv_id, :user_id, 'member', NOW())
                    ")->execute([':conv_id' => $convId, ':user_id' => $userId]);

                    $specialGroups[] = [
                        'id' => $convId,
                        'title' => $groupTitle,
                        'type' => 'subject_group',
                        'description' => $row['mapel_name'],
                        'icon' => '📚',
                        'member_count' => 0,
                        'members' => [],
                    ];
                }
            }

            // 3. CLASS GROUPS (Dari kelas)
            if (in_array($userRole, ['guru', 'siswa'], true)) {
                if ($userRole === 'guru') {
                    // Guru: grup per kelas yang diampu (ajar OR wali kelas)
                    // Use two separate queries then merge results to avoid UNION binding issues
                    $teachingClasses = [];
                    $advisingClasses = [];

                    // Query 1: Classes teaching via jadwal_pelajaran
                    $stmt1 = $pdo->prepare('
                        SELECT DISTINCT k.id, k.nama_kelas
                        FROM jadwal_pelajaran jp
                        JOIN kelas k ON k.id = jp.kelas_id
                        WHERE jp.guru_id = :user_id
                        AND jp.deleted_at IS NULL
                        AND k.deleted_at IS NULL
                        ORDER BY k.nama_kelas ASC
                    ');
                    $stmt1->execute([':user_id' => $userId]);
                    $teachingClasses = $stmt1->fetchAll(PDO::FETCH_ASSOC);

                    // Query 2: Classes advising via wali_kelas
                    $stmt2 = $pdo->prepare('
                        SELECT DISTINCT k.id, k.nama_kelas
                        FROM wali_kelas wk
                        JOIN kelas k ON k.id = wk.kelas_id
                        WHERE wk.guru_id = :user_id
                        AND wk.deleted_at IS NULL
                        AND k.deleted_at IS NULL
                        ORDER BY k.nama_kelas ASC
                    ');
                    $stmt2->execute([':user_id' => $userId]);
                    $advisingClasses = $stmt2->fetchAll(PDO::FETCH_ASSOC);

                    // Merge both sets, removing duplicates by id
                    $allClassesMap = [];
                    foreach ($teachingClasses as $row) {
                        $allClassesMap[$row['id']] = $row;
                    }
                    foreach ($advisingClasses as $row) {
                        if (!isset($allClassesMap[$row['id']])) {
                            $allClassesMap[$row['id']] = $row;
                        }
                    }

                    // Convert map to array for foreach
                    $stmt = array_values($allClassesMap);
                } else {
                    // Siswa: grup kelas sendiri
                    $stmt = $pdo->prepare('
                        SELECT DISTINCT k.id, k.nama_kelas
                        FROM siswa s
                        JOIN siswa_kelas sk ON sk.siswa_id = s.id
                        JOIN kelas k ON k.id = sk.kelas_id
                        WHERE s.user_id = :user_id
                        AND s.deleted_at IS NULL
                        AND k.deleted_at IS NULL
                    ');
                    $stmt->execute([':user_id' => $userId]);
                    $stmt = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }

                foreach ($stmt as $kelas) {
                    $groupTitle = 'Kelas: ' . $kelas['nama_kelas'];
                    // Find or create conversation
                    $convStmt = $pdo->prepare("
                        SELECT id FROM conversations
                        WHERE title = :title
                        AND conversation_type = 'class_group'
                        AND deleted_at IS NULL
                        LIMIT 1
                    ");
                    $convStmt->execute([':title' => $groupTitle]);
                    $conv = $convStmt->fetch();

                    if (!$conv) {
                        $createStmt = $pdo->prepare("
                            INSERT INTO conversations
                                (conversation_type, title, description, created_by, created_at)
                            VALUES ('class_group', :title, :desc, :user_id, NOW())
                        ");
                        $createStmt->execute([
                            ':title' => $groupTitle,
                            ':desc' => $kelas['nama_kelas'],
                            ':user_id' => $userId,
                        ]);
                        $convId = (int) $pdo->lastInsertId();
                    } else {
                        $convId = (int) $conv['id'];
                    }

                    // Add current user as member if not already
                    $pdo->prepare("
                        INSERT IGNORE INTO conversation_members
                            (conversation_id, user_id, role, joined_at)
                        VALUES (:conv_id, :user_id, 'member', NOW())
                    ")->execute([':conv_id' => $convId, ':user_id' => $userId]);

                    // Auto-add wali kelas if this is a class group
                    if ($userRole === 'siswa') {
                        $waliStmt = $pdo->prepare('
                            SELECT DISTINCT g.user_id
                            FROM wali_kelas wk
                            JOIN guru g ON g.id = wk.guru_id
                            WHERE wk.kelas_id = :kelas_id
                            AND wk.deleted_at IS NULL
                            AND g.deleted_at IS NULL
                        ');
                        $waliStmt->execute([':kelas_id' => $kelas['id']]);
                        foreach ($waliStmt as $wali) {
                            $pdo->prepare("
                                INSERT IGNORE INTO
                                    conversation_members (conversation_id, user_id, role, joined_at)
                                VALUES (:conv_id, :user_id, 'member', NOW())
                            ")->execute([':conv_id' => $convId, ':user_id' => $wali['user_id']]);
                        }
                    }

                    $specialGroups[] = [
                        'id' => $convId,
                        'title' => $groupTitle,
                        'type' => 'class_group',
                        'description' => $kelas['nama_kelas'],
                        'icon' => '👥',
                        'member_count' => 0,
                        'members' => [],
                    ];
                }
            }

            // 4. GURU GROUP (untuk guru saja)
            if ($userRole === 'guru') {
                $stmt = $pdo->prepare("
                    SELECT id, title, description, created_at
                    FROM conversations
                    WHERE title LIKE '%Grup Guru%'
                    AND conversation_type = 'broadcast'
                    AND deleted_at IS NULL
                    LIMIT 1
                ");
                $stmt->execute();
                $guruGroup = $stmt->fetch();

                if (!$guruGroup) {
                    // Auto-create guru group
                    $createStmt = $pdo->prepare("
                        INSERT INTO conversations (conversation_type,
                            title, description, created_by, created_at)
                        VALUES ('broadcast', 'Grup Guru', 'Komunikasi antar guru', :user_id, NOW())
                    ");
                    $createStmt->execute([':user_id' => $userId]);
                    $guruGroupId = (int) $pdo->lastInsertId();

                    // Auto-add all active teachers
                    $guruStmt = $pdo->prepare("
                        SELECT DISTINCT u.id
                        FROM guru g
                        JOIN users u ON u.id = g.user_id
                        WHERE g.deleted_at IS NULL
                        AND u.deleted_at IS NULL
                        AND u.role = 'guru'
                    ");
                    $guruStmt->execute();
                    foreach ($guruStmt as $guru) {
                        $pdo->prepare("
                            INSERT IGNORE INTO conversation_members
                                (conversation_id, user_id, role, joined_at)
                            VALUES (:conv_id, :user_id, 'member', NOW())
                        ")->execute([':conv_id' => $guruGroupId, ':user_id' => $guru['id']]);
                    }

                    $specialGroups[] = [
                        'id' => $guruGroupId,
                        'title' => 'Grup Guru',
                        'type' => 'broadcast',
                        'description' => '👨‍🏫 Komunikasi antar guru',
                        'icon' => '👥',
                        'member_count' => 0,
                        'members' => [],
                    ];
                } else {
                    $specialGroups[] = [
                        'id' => (int) $guruGroup['id'],
                        'title' => $guruGroup['title'],
                        'type' => 'broadcast',
                        'description' => '👨‍🏫 Komunikasi antar guru',
                        'icon' => '👥',
                        'member_count' => 0,
                        'members' => [],
                    ];
                }
            }

            return Response::json([
                'success' => true,
                'data' => $specialGroups,
            ]);
        } catch (Exception $e) {
            return Response::error('Error loading special groups: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/conversations
     * Create 1:1 atau group conversation
     *
     * 1:1 Conversation:
     *   Body: { "type": "individual", "target_user_id": 5 }
     *
     * Group Conversation:
     *   Body: {
     *     "type": "group",
     *     "title": "Matematika A",
     *     "description": "Diskusi MP Matematika"
     *   }
     * Note: Member add via POST /api/conversations/{id}/members/add
     */
    public function createConversation()
    {
        $this->validateCsrf();
        $userId = $_SESSION['user']['id'];
        $userRole = $_SESSION['user']['role'] ?? '';
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $type = trim((string) ($input['type'] ?? 'individual'));

        try {
            $pdo = $this->conversationModel->getPdo();

            // ═════ TYPE: INDIVIDUAL (1:1) ═════
            if ($type === 'individual') {
                // BLOCK: Siswa tidak boleh membuat japri (individual chat)
                // Semua komunikasi harus melalui grup (class_group, subject_group, broadcast)
                if ($userRole === 'siswa') {
                    return Response::error(
                        'Siswa hanya bisa berkomunikasi melalui grup kelas, grup mapel, '
                        . 'atau grup guru. Percakapan pribadi tidak diperbolehkan.',
                        403,
                    );
                }

                $targetId = (int) ($input['target_user_id'] ?? 0);
                if ($targetId <= 0) {
                    return Response::error(
                        'target_user_id wajib untuk individual conversation',
                        400,
                    );
                }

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
                        'message' => 'Conversation sudah ada',
                    ]);
                }

                // Create
                $stmt = $pdo->prepare("
                    INSERT INTO conversations (conversation_type, created_by, created_at)
                    VALUES ('individual', :user_id, NOW())
                ");
                $stmt->execute([':user_id' => $userId]);
                $convId = (int) $pdo->lastInsertId();

                // Add members
                $pdo->prepare("
                    INSERT INTO conversation_members (conversation_id, user_id, role)
                    VALUES ({$convId}, :user_id, 'member'),
                           ({$convId}, :target_id, 'member')
                ")->execute([
                    ':user_id' => $userId,
                    ':target_id' => $targetId,
                ]);

                return Response::json([
                    'success' => true,
                    'data' => ['id' => (int) $convId],
                    'message' => 'Conversation dibuat',
                ], 201);
            } elseif ($type === 'group') {
                // ═════ TYPE: GROUP ═════
                $title = trim((string) ($input['title'] ?? ''));
                $description = trim((string) ($input['description'] ?? ''));

                // Validasi title
                if (empty($title)) {
                    return Response::error('title wajib untuk group', 400);
                }

                if (strlen($title) > 255) {
                    return Response::error('title max 255 chars', 400);
                }

                // Cek permission - hanya admin, guru, bisa create group
                $userRole = $_SESSION['user']['role'] ?? '';
                if (!in_array($userRole, ['admin', 'guru'], true)) {
                    return Response::error('Hanya admin & guru yang bisa create group', 403);
                }

                // Create group
                $stmt = $pdo->prepare("
                    INSERT INTO conversations (conversation_type, title,
                        description, created_by, created_at)
                    VALUES ('group', :title, :desc, :user_id, NOW())
                ");
                $stmt->execute([
                    ':title' => $title,
                    ':desc' => $description ?: null,
                    ':user_id' => $userId,
                ]);
                $convId = (int) $pdo->lastInsertId();

                // Add creator sebagai owner
                $ownerStmt = $pdo->prepare("
                    INSERT INTO conversation_members (conversation_id, user_id, role)
                    VALUES (:conv_id, :user_id, 'owner')
                ");
                $ownerStmt->execute([
                    ':conv_id' => $convId,
                    ':user_id' => $userId,
                ]);

                return Response::json([
                    'success' => true,
                    'data' => ['id' => (int) $convId],
                    'message' => 'Group dibuat',
                ], 201);
            }
            return Response::error('type harus individual atau group', 400);
        } catch (Exception $e) {
            return Response::error('Error creating conversation: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/conversations/{id}/members/add
     * Add member ke group conversation
     *
     * Body: {
     *   "member_ids": [5, 6, 7],    // array of user IDs
     *   "role": "member"             // default: member, bisa moderator (owner only)
     * }
     */
    public function addGroupMembers($conversationId)
    {
        $this->validateCsrf();
        $userId = $_SESSION['user']['id'];
        $conversationId = (int) $conversationId;
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $memberIds = (array) ($input['member_ids'] ?? []);
        $role = trim((string) ($input['role'] ?? 'member'));

        try {
            // Validasi role
            if (!in_array($role, ['member', 'moderator'], true)) {
                return Response::error('Role harus member atau moderator', 400);
            }

            // Cek conversation exists dan user adalah owner/moderator
            $conversation = $this->conversationModel->getWithMembers($conversationId);
            if (!$conversation) {
                return Response::error('Conversation tidak ditemukan', 404);
            }

            // Validasi conversation type = group
            if ($conversation['conversation_type'] !== 'group') {
                return Response::error('Hanya bisa tambah member ke group conversation', 400);
            }

            // Cek permission - must be owner atau moderator
            if (!$this->permissionService->canManageMembers($userId, $conversationId)) {
                return Response::error('Anda tidak punya akses kelola member grup ini', 403);
            }

            // Validasi member_ids tidak kosong
            if (empty($memberIds)) {
                return Response::error('member_ids tidak boleh kosong', 400);
            }

            // Validasi setiap member bisa dichat (permission app/Services/ChatPermissionService)
            $pdo = $this->conversationModel->getPdo();
            $addedCount = 0;
            $errors = [];

            foreach ($memberIds as $memberId) {
                $memberId = (int) $memberId;
                if ($memberId <= 0) {
                    continue;
                }

                // Cek user exists
                $member = $this->userModel->findById($memberId);
                if (!$member || empty($member['is_active'])) {
                    $errors[] = "User ID {$memberId} tidak ditemukan atau tidak aktif";
                    continue;
                }

                // Cek permission rahasia - guru only add siswa yang diajar / parent siswa, dll
                if (!$this->permissionService->canInitiateChat($userId, $memberId)) {
                    $errors[] = "Anda tidak boleh tambah {$member['nama_lengkap']} ke grup ini";
                    continue;
                }

                // Cek sudah member
                $checkStmt = $pdo->prepare('
                    SELECT id FROM conversation_members
                    WHERE conversation_id = :conv_id
                    AND user_id = :user_id
                    AND deleted_at IS NULL
                ');
                $checkStmt->execute([':conv_id' => $conversationId, ':user_id' => $memberId]);
                if ($checkStmt->fetch()) {
                    $errors[] = "{$member['nama_lengkap']} sudah menjadi member";
                    continue;
                }

                // Insert member
                $insertStmt = $pdo->prepare('
                    INSERT INTO conversation_members (conversation_id, user_id, role)
                    VALUES (:conv_id, :user_id, :role)
                ');
                if (
                    $insertStmt->execute([
                    ':conv_id' => $conversationId,
                    ':user_id' => $memberId,
                    ':role' => $role,
                    ])
                ) {
                    $addedCount++;
                }
            }

            return Response::json([
                'success' => true,
                'data' => [
                    'added_count' => $addedCount,
                    'errors' => $errors,
                ],
                'message' => "{$addedCount} member ditambahkan",
            ]);
        } catch (Exception $e) {
            return Response::error('Error adding members: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/conversations/{id}/members/{memberId}
     * Remove member dari group conversation (soft delete)
     *
     * Query: none
     */
    public function removeGroupMember($conversationId, $memberId)
    {
        $userId = $_SESSION['user']['id'];
        $conversationId = (int) $conversationId;
        $memberId = (int) $memberId;

        try {
            // Cek conversation exists
            $conversation = $this->conversationModel->getWithMembers($conversationId);
            if (!$conversation) {
                return Response::error('Conversation tidak ditemukan', 404);
            }

            // Validasi conversation type = group
            if ($conversation['conversation_type'] !== 'group') {
                return Response::error('Hanya bisa remove member dari group conversation', 400);
            }

            // Cek permission
            // Case 1: Remover adalah owner/moderator
            // Case 2: User menghapus dirinya sendiri
            $isOwnerOrModerator = $this->permissionService->canManageMembers(
                $userId,
                $conversationId,
            );
            $isRemovingSelf = ($userId === $memberId);

            if (!$isOwnerOrModerator && !$isRemovingSelf) {
                return Response::error('Anda tidak punya akses remove member', 403);
            }

            // Soft delete member
            $pdo = $this->conversationModel->getPdo();
            $stmt = $pdo->prepare('
                UPDATE conversation_members
                SET deleted_at = NOW(),
                    deleted_by = :remover_id,
                    left_at = NOW()
                WHERE conversation_id = :conv_id
                AND user_id = :member_id
                AND deleted_at IS NULL
            ');
            if (
                $stmt->execute([
                ':conv_id' => $conversationId,
                ':member_id' => $memberId,
                ':remover_id' => $userId,
                ])
            ) {
                return Response::json([
                    'success' => true,
                    'message' => 'Member dihapus dari grup',
                ]);
            }

            return Response::error('Gagal remove member', 500);
        } catch (Exception $e) {
            return Response::error('Error removing member: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/conversations/{id}/members
     * List semua member dari group (buat UI)
     */
    public function getGroupMembers($conversationId)
    {
        $userId = $_SESSION['user']['id'];
        $conversationId = (int) $conversationId;

        try {
            // Cek permission - must be member
            if (!$this->permissionService->canReadConversation($userId, $conversationId)) {
                return Response::error('Anda tidak punya akses group ini', 403);
            }

            // Get members
            $pdo = $this->conversationModel->getPdo();
            $stmt = $pdo->prepare("
                SELECT
                    cm.user_id,
                    cm.role,
                    cm.joined_at,
                    u.nama_lengkap,
                    u.email,
                    u.role as user_role,
                    u.foto
                FROM conversation_members cm
                JOIN users u ON u.id = cm.user_id
                WHERE cm.conversation_id = :conv_id
                AND cm.deleted_at IS NULL
                AND u.deleted_at IS NULL
                ORDER BY
                    CASE WHEN cm.role = 'owner' THEN 1
                         WHEN cm.role = 'moderator' THEN 2
                         ELSE 3
                    END,
                    u.nama_lengkap ASC
            ");
            $stmt->execute([':conv_id' => $conversationId]);
            $members = $stmt->fetchAll();

            $result = array_map(function ($m) {
                return [
                    'user_id' => (int) $m['user_id'],
                    'nama_lengkap' => $m['nama_lengkap'],
                    'email' => $m['email'],
                    'role' => $m['role'],
                    'user_role' => $m['user_role'],
                    'foto' => $this->resolveUserFotoUrl(
                        (string) ($m['foto'] ?? ''),
                        (string) ($m['user_role'] ?? ''),
                    ),
                    'joined_at' => $m['joined_at'],
                ];
            }, $members);

            return Response::json([
                'success' => true,
                'data' => $result,
                'total' => count($result),
            ]);
        } catch (Exception $e) {
            return Response::error('Error getting members: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/users/search?q=keyword
     * Cari user yang bisa diajak chat
     */
    public function searchUsers()
    {
        $userId = $_SESSION['user']['id'];
        $role = $_SESSION['user']['role'];
        $q = trim($_GET['q'] ?? '');
        if (strlen($q) < 2) {
            return Response::json(['success' => true, 'data' => []]);
        }

        try {
            $pdo = $this->userModel->getPdo();
            $like = '%' . $q . '%';
            // Admin bisa cari semua user aktif
            // Guru/siswa/ortu hanya user aktif (permission dicek saat create conversation)
            $sql = '
                SELECT id, nama_lengkap, role, foto
                FROM users
                WHERE deleted_at IS NULL
                AND is_active = 1
                AND id != :uid
                AND (nama_lengkap LIKE :q1 OR email LIKE :q2)
                ORDER BY nama_lengkap ASC
                LIMIT 20
            ';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':uid' => $userId, ':q1' => $like, ':q2' => $like]);
            $users = $stmt->fetchAll();
            $result = array_map(function ($u) {

                $fotoUrlResolved = $this->resolveUserFotoUrl(
                    (string) ($u['foto'] ?? ''),
                    (string) ($u['role'] ?? ''),
                );
                return [
                    'id' => (int) $u['id'],
                    'nama_lengkap' => $u['nama_lengkap'],
                    'role' => $u['role'],
                    'foto' => $fotoUrlResolved,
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
                            'message_text' => $msg['reply_message_text'],
                        ];
                    }
                }
                return $msg;
            }, $messages);
            // Normalisasi URL foto & attachment agar tidak broken
            $messages = array_map(function ($msg) {

                $msg['foto'] = $this->resolveUserFotoUrl(
                    (string) ($msg['foto'] ?? ''),
                    (string) ($msg['role'] ?? ''),
                );
                $msg['attachment_path'] = $this->resolveAttachmentUrl(
                    (string) ($msg['attachment_path'] ?? '')
                );
                return $msg;
            }, $messages);
            return Response::json([
                        'success' => true,
                        'data' => $messages,
                        'page' => $page,
                        'limit' => $limit,
                        'total' => $this->messageModel->getCount($conversationId),
            ]);
        } catch (Exception $e) {
            return Response::error('Error loading messages: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/conversations/{id}/messages/available-dates
     * Get available dates (last 30 days) dengan jumlah pesan per tanggal
     */
    public function getAvailableDates($conversationId)
    {
        $userId = $_SESSION['user']['id'];
        $conversationId = (int) $conversationId;

        try {
            // Cek permission
            if (!$this->permissionService->canReadConversation($userId, $conversationId)) {
                return Response::error('Anda tidak bisa akses conversation ini', 403);
            }

            // Get dates dengan message counts
            $dates = $this->messageModel->getAvailableDates($conversationId);

            return Response::json([
                'success' => true,
                'data' => $dates,
                'today' => date('Y-m-d'),
            ]);
        } catch (Exception $e) {
            return Response::error('Error loading available dates: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/conversations/{id}/messages/older
     * Get older messages by date range
     */
    public function getOlderMessages($conversationId)
    {
        $userId = $_SESSION['user']['id'];
        $conversationId = (int) $conversationId;
        $daysAgo = (int) ($_GET['days_ago'] ?? 4);      // Mulai dari hari ke-berapa
        $daysRange = (int) ($_GET['range'] ?? 3);       // Ambil berapa hari (default 3 hari)

        // Safety: limit nilai untuk mencegah abuse
        $daysAgo = min(max($daysAgo, 1), 365);          // 1-365 hari
        $daysRange = min(max($daysRange, 1), 30);       // 1-30 hari range

        try {
            // Cek permission
            if (!$this->permissionService->canReadConversation($userId, $conversationId)) {
                return Response::error('Anda tidak bisa akses conversation ini', 403);
            }

            // Load older messages
            $messages = $this->messageModel->getByDateRange($conversationId, $daysAgo, $daysRange);

            // Add reply details
            $messages = array_map(function ($msg) {
                if ($msg['reply_to_message_id']) {
                    if (!empty($msg['reply_message_text'])) {
                        $msg['reply_to'] = [
                            'id' => (int) $msg['reply_to_message_id'],
                            'sender_name' => $msg['reply_sender_name'] ?? 'Unknown',
                            'message_text' => $msg['reply_message_text'],
                        ];
                    }
                }
                return $msg;
            }, $messages);

            // Normalize photos & attachments
            $messages = array_map(function ($msg) {
                $msg['foto'] = $this->resolveUserFotoUrl(
                    (string) ($msg['foto'] ?? ''),
                    (string) ($msg['role'] ?? ''),
                );
                $msg['attachment_path'] = $this->resolveAttachmentUrl(
                    (string) ($msg['attachment_path'] ?? '')
                );
                return $msg;
            }, $messages);

            return Response::json([
                'success' => true,
                'data' => $messages,
                'days_ago' => $daysAgo,
                'range' => $daysRange,
                'count' => count($messages),
            ]);
        } catch (Exception $e) {
            return Response::error('Error loading older messages: ' . $e->getMessage(), 500);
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
                    !$replyMsg
                    || !empty($replyMsg['deleted_at'])
                    || (int) ($replyMsg['conversation_id'] ?? 0) !== $conversationId
                ) {
                    return Response::error('Pesan yang dibalas tidak valid', 422);
                }

                $replySender = $this->userModel->findById((int) ($replyMsg['sender_id'] ?? 0));
                $replyToData = [
                    'id' => (int) $replyMsg['id'],
                    'sender_name' => $replySender['nama_lengkap'] ?? 'Unknown',
                    'message_text' => $replyMsg['message_text'] ?? '',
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
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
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
                    // Simpan di public/storage/messages agar bisa diakses
                    // via URL /storage/messages/*
                    $uploadDir = PUBLIC_PATH
                        . DIRECTORY_SEPARATOR
                        . 'storage'
                        . DIRECTORY_SEPARATOR
                        . 'messages';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $safeName = preg_replace(
                        '/[^A-Za-z0-9._-]/',
                        '_',
                        (string) ($file['name'] ?? 'file'),
                    );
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
            $messageId = $this->messageModel->createMessage(
                $conversationId,
                $userId,
                $messageText,
                $replyToId,
                $attachmentPath,
                $mimeType,
                $fileSize,
            );
            if (!$messageId) {
                return Response::error('Gagal menyimpan pesan', 500);
            }

            // Get conversation details untuk audit logging
            $conversation = $this->conversationModel->getWithMembers($conversationId);
            if ($conversation && $conversation['conversation_type'] === 'group') {
                // Get member IDs untuk audit log
                $pdo = $this->conversationModel->getPdo();
                $stmt = $pdo->prepare('
                    SELECT user_id FROM conversation_members
                    WHERE conversation_id = :conv_id
                    AND deleted_at IS NULL
                    AND user_id != :sender_id
                ');
                $stmt->execute([':conv_id' => $conversationId, ':sender_id' => $userId]);
                $members = $stmt->fetchAll();
                $memberIds = array_map(fn ($m) => (int) $m['user_id'], $members);

                // Log audit: group message sent
                $this->auditLog->logGroupMessage(
                    $userId,
                    $conversationId,
                    $messageId,
                    'send',
                    $memberIds
                );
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
                    'foto' => $this->resolveUserFotoUrl(
                        (string) ($_SESSION['user']['foto'] ?? ''),
                        (string) ($_SESSION['user']['role'] ?? ''),
                    ),
                    'message_text' => $messageText,
                    'reply_to_message_id' => $replyToId,
                    'reply_to' => $replyToData,
                    'attachment_path' => $this->resolveAttachmentUrl((string) $attachmentPath),
                    'attachment_mime_type' => $mimeType,
                    'created_at' => date('c'),
                ],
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
        $this->validateCsrf();
        $userId = $_SESSION['user']['id'];
        $messageId = (int) $messageId;
        try {
            $message = $this->messageModel->findById($messageId);
            if (!$message) {
                return Response::error('Pesan tidak ditemukan', 404);
            }

            // Cek permission
            if (
                !$this->permissionService->canReadConversation($userId, $message['conversation_id'])
            ) {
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
                'foto' => $fotoUrlResolved,
                ];
            }
        }

        return $result;
    }

    private function resolveUserFotoUrl(string $fotoRaw, string $role = ''): string
    {
        $fotoRaw = trim($fotoRaw);
        if (
            $fotoRaw === ''
            || in_array(strtolower($fotoRaw), ['null', 'undefined', 'none', '-', '0'], true)
        ) {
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
        $fotoUrl = fotoUrl($fotoRaw, $roleType);

        // Verifikasi file benar-benar ada, jika tidak return placeholder
        $publicDir = __DIR__ . '/../../public';
        $parsedUrl = parse_url($fotoUrl);
        $filePath = $publicDir . $parsedUrl['path'];

        if (!file_exists($filePath)) {
            return url('/assets/img/avatar-placeholder.png');
        }

        return $fotoUrl;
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
            $publicFile = PUBLIC_PATH
                . DIRECTORY_SEPARATOR
                . 'storage'
                . DIRECTORY_SEPARATOR
                . 'messages'
                . DIRECTORY_SEPARATOR
                . $relativeFile;
            $legacyFile = STORAGE_PATH
                . DIRECTORY_SEPARATOR
                . 'messages'
                . DIRECTORY_SEPARATOR
                . $relativeFile;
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

    private function notifyNewMessage(int $conversationId, int $senderId, int $messageId): void
    {
        // Get sender info
        $sender = $this->userModel->findById($senderId);
        $senderName = $sender['nama_lengkap'] ?? 'Unknown';

        // Get message info
        $message = $this->messageModel->findById($messageId);
        $messagePreview = substr((string) ($message['message_text'] ?? ''), 0, 100);

        // Get all members
        $pdo = $this->conversationModel->getPdo();
        $stmt = $pdo->prepare('
            SELECT user_id FROM conversation_members
            WHERE conversation_id = :conv_id
            AND user_id != :sender_id
            AND deleted_at IS NULL
            AND left_at IS NULL
        ');
        $stmt->execute([
            ':conv_id' => $conversationId,
            ':sender_id' => $senderId,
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
                if (!empty($preferences['notify_chat'])) {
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
                        $smsHelper->queueSMS(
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
                'data' => ['total_unread' => $totalUnread],
            ]);
        } catch (Exception $e) {
            return Response::error('Error getting unread count: ' . $e->getMessage(), 500);
        }
    }
}
