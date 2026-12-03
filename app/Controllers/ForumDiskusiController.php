<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * ForumDiskusiController — Forum Discussion Management
 * ═══════════════════════════════════════════════════════════════════════════
 * Handle CRUD operations for class forum discussions and comments
 * ═══════════════════════════════════════════════════════════════════════════
 */
class ForumDiskusiController extends Controller
{
    private ForumDiskusiModel $forumModel;
    private ForumKomentarModel $komentarModel;
    private SiswaModel $siswaModel;
    private GuruModel $guruModel;

    public function __construct()
    {
        $this->forumModel = new ForumDiskusiModel();
        $this->komentarModel = new ForumKomentarModel();
        $this->siswaModel = new SiswaModel();
        $this->guruModel = new GuruModel();
    }

    /**
     * List all forums for current user's class
     * Route: GET /forum
     * Middleware: auth
     */
    public function index(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        $forums = [];
        $kelas = null;

        if ($user['role'] === 'siswa') {
            $siswa = $this->siswaModel->getByUserId($user['id']);
            if ($siswa && !empty($siswa['kelas_id'])) {
                $forums = $this->forumModel->getByKelas($siswa['kelas_id']);
                $kelas = (new KelasModel())->findById($siswa['kelas_id']);
            }
        } elseif ($user['role'] === 'guru') {
            $guru = $this->guruModel->getByUserId($user['id']);
            if ($guru) {
                $forums = $this->forumModel->getByGuru($guru['id']);
            }
        } elseif ($user['role'] === 'admin') {
            // Admin bisa lihat semua forum dari semua kelas
            $forums = $this->forumModel->getAllForums();
        }

        $this->view('forum/list-forum', [
            'title' => 'Forum Diskusi',
            'forums' => $forums,
            'kelas' => $kelas,
            'user_role' => $user['role'],
            'breadcrumbs' => [
                ['label' => 'Forum Diskusi', 'url' => null],
            ],
        ], ['forum']);
    }

    /**
     * Show forum detail with comments
     * Route: GET /forum/:id
     * Middleware: auth
     */
    public function show(int $id): void
    {
        $this->requireAuth();
        $forum = $this->forumModel->getById($id);

        if (!$forum) {
            $this->view('errors/404', ['message' => 'Forum tidak ditemukan']);
            return;
        }

        $user = $this->authUser();
        // Check if user belongs to the class
        $this->checkAccessToClass($user, $forum['kelas_id']);

        // Get comments
        $comments = $this->komentarModel->getByForum($id);

        // Load attachments per comment (keyed by komentar_id)
        $attachments = [];
        if (!empty($comments)) {
            $komIds = implode(',', array_map('intval', array_column($comments, 'id')));
            $attachRows = $this->forumModel->getPdo()->query("
                SELECT * FROM forum_attach WHERE komentar_id IN ($komIds) ORDER BY created_at ASC
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($attachRows as $attach) {
                $attachments[(int) $attach['komentar_id']][] = $attach;
            }
        }

        // Update reading status
        if ($user['role'] === 'siswa' || $user['role'] === 'guru') {
            $this->forumModel->updateReadingStatus($id, $user['id']);
        }

        $this->view('forum/detail-forum', [
            'title' => $forum['judul'],
            'forum' => $forum,
            'comments' => $comments,
            'attachments' => $attachments,
            'authUser' => $user,
            'user_role' => $user['role'],
            'breadcrumbs' => [
                ['label' => 'Forum Diskusi', 'url' => url('/forum')],
                ['label' => $forum['judul'], 'url' => null],
            ],
        ], ['forum']);
    }

    /**
     * Show form to create new forum topic
     * Route: GET /forum/new
     * Middleware: auth, guru
     */
    public function create(): void
    {
        $this->requireAuth('guru');
        $user = $this->authUser();
        $guru = $this->guruModel->getByUserId($user['id']);

        if (!$guru) {
            http_response_code(403);
            $this->view('errors/403', ['message' => 'Akses ditolak']);
            return;
        }

        // Get teacher's classes
        $classes = (new KelasModel())->getAllByGuru($guru['id']);

        $this->view('forum/form-forum', [
            'title' => 'Buat Forum Baru',
            'kelas_list' => $classes,
            'form_action' => url('/forum'),
            'form_method' => 'POST',
            'breadcrumbs' => [
                ['label' => 'Forum Diskusi', 'url' => url('/forum')],
                ['label' => 'Buat Baru', 'url' => null],
            ],
        ], ['forum']);
    }

    /**
     * Store new forum topic
     * Route: POST /forum
     * Middleware: auth, guru
     */
    public function store(): void
    {
        $this->requireAuth('guru');
        $this->validateCsrf();

        $user = $this->authUser();
        $guru = $this->guruModel->getByUserId($user['id']);

        if (!$guru) {
            Response::error('Guru tidak ditemukan', 403);
            return;
        }

        // Validation
        $errors = [];
        $kelasId = (int) ($_POST['kelas_id'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (!$judul) {
            $errors['judul'] = 'Judul harus diisi';
        }
        if (strlen($judul) > 255) {
            $errors['judul'] = 'Judul terlalu panjang (max 255 karakter)';
        }
        if (!$kelasId) {
            $errors['kelas_id'] = 'Kelas harus dipilih';
        }

        // Check validation errors first
        if (!empty($errors)) {
            Response::error('Validasi gagal', 422, $errors);
            return;
        }

        // Verify guru teaches this class
        $guruKelas = (new KelasModel())->getAllByGuru($guru['id']);
        $isTeachingClass = in_array($kelasId, array_column($guruKelas, 'id'));

        if (!$isTeachingClass) {
            Response::error('Anda tidak mengajar kelas ini', 403);
            return;
        }

        // Keep raw text for MarkdownHelper.parse() to handle XSS protection
        // Don't use htmlspecialchars here - MarkdownHelper will do it
        $deskripsi = strip_tags($deskripsi, '<strong><em><a><br>');

        // Create forum
        $forumId = $this->forumModel->create([
            'kelas_id' => $kelasId,
            'guru_id' => $guru['id'],
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'status' => 'open',
            'created_by' => $user['id'],
        ]);

        if ($forumId) {
            // 🔔 Notify all students in the class about new forum
            // Create snippet of description (first 150 chars)
            $snippet = strlen($deskripsi) > 150 ? substr($deskripsi, 0, 150) . '...' : $deskripsi;
            $this->notifyClassStudents($kelasId, $user['id'], [
                'type' => 'new_forum',
                'title' => 'Forum Baru: ' . $judul,
                'message' => $snippet,
                'forum_id' => $forumId,
                'created_by' => $user['id'],
            ]);

            Response::json([
                'success' => true,
                'message' => 'Forum berhasil dibuat',
                'data' => ['forum_id' => $forumId],
                'redirect' => url("/forum/$forumId"),
            ]);
        } else {
            Response::error('Gagal membuat forum', 500);
        }
    }

    /**
     * Show forum edit form
     * Route: GET /forum/:id/edit
     * Middleware: auth, guru
     */
    public function editForm(int $id): void
    {
        $this->requireAuth('guru');

        $forum = $this->forumModel->getById($id);
        if (!$forum) {
            $this->view('errors/404', ['message' => 'Forum tidak ditemukan']);
            return;
        }

        $user = $this->authUser();
        // Check if user is creator or admin
        if ($forum['created_by'] !== $user['id'] && $user['role'] !== 'admin') {
            $this->view('errors/403', ['message' => 'Anda tidak bersangkutan dengan forum ini']);
            return;
        }

        // Get available classes
        $guru = $this->guruModel->getByUserId($user['id']);
        $kelasModel = new KelasModel();
        $kelasList = $guru ? $kelasModel->getAllByGuru($guru['id']) : [];

        $this->view('forum/form-forum', [
            'title' => 'Edit Forum: ' . $forum['judul'],
            'forum' => $forum,
            'kelas_list' => $kelasList,
            'form_action' => url("/forum/$id/edit"),
            'authUser' => $user,
            'user_role' => $user['role'],
            'breadcrumbs' => [
                ['label' => 'Forum Diskusi', 'url' => url('/forum')],
                ['label' => $forum['judul'], 'url' => url('/forum/' . $forum['id'])],
                ['label' => 'Edit', 'url' => null],
            ],
        ], ['forum']);
    }

    /**
     * Edit forum topic
     * Route: POST /forum/:id/edit
     * Middleware: auth, guru
     */
    public function update(int $id): void
    {
        $this->requireAuth('guru');
        $this->validateCsrf();

        $forum = $this->forumModel->getById($id);
        if (!$forum) {
            Response::error('Forum tidak ditemukan', 404);
            return;
        }

        $user = $this->authUser();
        // Check if user is creator or admin
        if ($forum['created_by'] !== $user['id'] && $user['role'] !== 'admin') {
            Response::error('Anda tidak bersangkutan dengan forum ini', 403);
            return;
        }

        // Validation
        $errors = [];
        $judul = trim($_POST['judul'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $status = $_POST['status'] ?? 'open';

        if (!$judul) {
            $errors['judul'] = 'Judul harus diisi';
        }
        if (strlen($judul) > 255) {
            $errors['judul'] = 'Judul terlalu panjang (max 255 karakter)';
        }
        if (!in_array($status, ['open', 'closed'])) {
            $errors['status'] = 'Status tidak valid';
        }

        if (!empty($errors)) {
            Response::error('Validasi gagal', 422, $errors);
            return;
        }

        // Keep raw HTML tags for MarkdownHelper.parse() to handle
        // (don't use htmlspecialchars here - it causes double-encoding)
        // MarkdownHelper will handle XSS protection
        $deskripsi = strip_tags($deskripsi, '<strong><em><a><br>');

        // Update forum
        $updated = $this->forumModel->update($id, [
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'status' => $status,
            'is_pinned' => ($_POST['is_pinned'] ?? 0) ? 1 : 0,
        ]);

        if ($updated) {
            // 🔔 Notify all students in the class about forum edit
            // Create snippet of description (first 150 chars)
            $snippet = strlen($deskripsi) > 150 ? substr($deskripsi, 0, 150) . '...' : $deskripsi;
            $this->notifyClassStudents((int) $forum['kelas_id'], $user['id'], [
                'type' => 'edit_forum',
                'title' => 'Forum Diperbarui: ' . $judul,
                'message' => $snippet,
                'forum_id' => $id,
                'created_by' => $user['id'],
            ]);

            Response::json([
                'success' => true,
                'message' => 'Forum berhasil diperbarui',
                'redirect' => url("/forum/$id"),
            ]);
        } else {
            Response::error('Gagal memperbarui forum', 500);
        }
    }

    /**
     * Delete (soft delete) forum
     * Route: POST /forum/:id/delete
     * Middleware: auth
     */
    public function delete(int $id): void
    {
        $this->requireAuth();
        $this->validateCsrf();

        $forum = $this->forumModel->getById($id);
        if (!$forum) {
            Response::error('Forum tidak ditemukan', 404);
            return;
        }

        $user = $this->authUser();
        // Check if user is creator or admin
        if ($forum['created_by'] !== $user['id'] && $user['role'] !== 'admin') {
            Response::error('Anda tidak bersangkutan dengan forum ini', 403);
            return;
        }

        // Soft delete
        $deleted = $this->forumModel->softDelete($id, $user['id']);

        if ($deleted) {
            Response::json([
                'success' => true,
                'message' => 'Forum dipindahkan ke Gudang',
                'redirect' => url('/forum'),
            ]);
        } else {
            Response::error('Gagal menghapus forum', 500);
        }
    }

    /**
     * Add comment to forum
     * Route: POST /forum/:id/komentar
     * Middleware: auth
     */
    public function addKomentar(int $id): void
    {
        $this->requireAuth();
        $this->validateCsrf();

        $forum = $this->forumModel->getById($id);
        if (!$forum) {
            Response::error('Forum tidak ditemukan', 404);
            return;
        }

        // Check access
        $this->checkAccessToClass($this->authUser(), $forum['kelas_id']);

        // Validation
        $konten = trim($_POST['konten'] ?? '');
        $parentId = isset($_POST['parent_id']) ? (int) $_POST['parent_id'] : null;

        if (!$konten) {
            Response::error('Komentar tidak boleh kosong', 422);
            return;
        }
        if (strlen($konten) > 5000) {
            Response::error('Komentar terlalu panjang (max 5000 karakter)', 422);
            return;
        }

        // Validate parent comment exists if replying
        if ($parentId) {
            $parentKomentar = $this->komentarModel->getById($parentId);
            if (!$parentKomentar || $parentKomentar['forum_id'] != $id) {
                Response::error('Komentar induk tidak ditemukan', 404);
                return;
            }
        }

        // Check forum status
        if ($forum['status'] === 'closed') {
            Response::error('Forum sudah ditutup, tidak bisa menambah komentar', 403);
            return;
        }

        // Keep raw text for MarkdownHelper.parse() to handle XSS protection
        // Don't use htmlspecialchars here - MarkdownHelper will do it
        $konten = strip_tags($konten, '<strong><em><a><br>');

        // Create comment
        $data = [
            'forum_id' => $id,
            'user_id' => $this->authUser()['id'],
            'konten' => $konten,
            'created_by' => $this->authUser()['id'],
        ];

        if ($parentId) {
            $data['parent_id'] = $parentId;
        }

        $komentarId = $this->komentarModel->create($data);

        if ($komentarId) {
            // Handle optional file attachment
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['attachment'];

                $allowedMimes = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
                ];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);

                if (in_array($mime, $allowedMimes) && $file['size'] <= 10 * 1024 * 1024) {
                    $uploadDir = STORAGE_PATH . '/forum/' . date('Y/m/d');
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $safeName = uniqid('fa_')
                        . '_'
                        . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
                    $dest = $uploadDir . '/' . $safeName;
                    if (move_uploaded_file($file['tmp_name'], $dest)) {
                        $relPath = 'forum/' . date('Y/m/d') . '/' . $safeName;
                        $this->forumModel->getPdo()->prepare('
                            INSERT INTO forum_attach (forum_id, komentar_id,
                                nama_file, path_file, tipe_file, ukuran_file, uploaded_by)
                            VALUES (:forum_id, :komentar_id,
                                :nama_file, :path_file, :tipe_file, :ukuran_file, :uploaded_by)
                        ')->execute([
                            ':forum_id' => $id,
                            ':komentar_id' => $komentarId,
                            ':nama_file' => basename($file['name']),
                            ':path_file' => $relPath,
                            ':tipe_file' => $mime,
                            ':ukuran_file' => $file['size'],
                            ':uploaded_by' => $this->authUser()['id'],
                        ]);
                    }
                }
            }

            // Get full comment data (with attachments)
            $komentar = $this->komentarModel->getById($komentarId);

            // 🔔 Notify ALL students in the class
            $currentUser = $this->authUser();
            $notifType = $parentId ? 'reply_comment' : 'new_comment';
            $notifTitle = $parentId ? 'Balasan Komentar di '
                . $forum['judul'] : 'Komentar Baru di '
                . $forum['judul'];
            // Create snippet of konten (first 150 chars)
            $snippet = strlen($konten) > 150 ? substr($konten, 0, 150) . '...' : $konten;

            $this->notifyClassStudents((int) $forum['kelas_id'], (int) $currentUser['id'], [
                'type' => $notifType,
                'title' => $notifTitle,
                'message' => $snippet,
                'forum_id' => $id,
                'comment_id' => $komentarId,
                'created_by' => $currentUser['id'],
            ]);

            Response::json([
                'success' => true,
                'message' => 'Komentar berhasil ditambahkan',
                'data' => $komentar,
            ]);
        } else {
            Response::error('Gagal menambah komentar', 500);
        }
    }

    /**
     * Edit comment
     * Route: POST /forum/komentar/:id/edit
     * Middleware: auth
     */
    public function updateKomentar(int $id): void
    {
        $this->requireAuth();
        $this->validateCsrf();

        $komentar = $this->komentarModel->getById($id);
        if (!$komentar) {
            Response::error('Komentar tidak ditemukan', 404);
            return;
        }

        $user = $this->authUser();
        // Check if user is creator or admin
        if ($komentar['user_id'] !== $user['id'] && $user['role'] !== 'admin') {
            Response::error('Anda tidak bersangkutan dengan komentar ini', 403);
            return;
        }

        // Validation
        $konten = trim($_POST['konten'] ?? '');
        if (!$konten) {
            Response::error('Komentar tidak boleh kosong', 422);
            return;
        }
        if (strlen($konten) > 5000) {
            Response::error('Komentar terlalu panjang (max 5000 karakter)', 422);
            return;
        }

        // Keep raw text for MarkdownHelper.parse() to handle XSS protection
        // Don't use htmlspecialchars here - MarkdownHelper will do it
        $konten = strip_tags($konten, '<strong><em><a><br>');

        // Update with edit history tracking
        $updated = $this->komentarModel->updateWithHistory($id, [
            'konten' => $konten,
            'edited_by' => $user['id'],
            'current_konten' => $komentar['konten'],  // Pass current content for history
            'edit_history' => $komentar['edit_history'],  // Pass existing history
        ]);

        if ($updated) {
            // 🔔 Notify all students in the class about comment edit
            $forum = $this->forumModel->getById($komentar['forum_id']);
            if ($forum) {
                // Create snippet of updated konten (first 150 chars)
                $snippet = strlen($konten) > 150 ? substr($konten, 0, 150) . '...' : $konten;
                $this->notifyClassStudents((int) $forum['kelas_id'], (int) $user['id'], [
                    'type' => 'edit_comment',
                    'title' => 'Komentar Diperbarui di ' . $forum['judul'],
                    'message' => $snippet,
                    'forum_id' => (int) $komentar['forum_id'],
                    'comment_id' => $id,
                    'created_by' => $user['id'],
                ]);
            }

            Response::json([
                'success' => true,
                'message' => 'Komentar berhasil diperbarui',
            ]);
        } else {
            Response::error('Gagal memperbarui komentar', 500);
        }
    }

    /**
     * Delete comment (soft delete)
     * Route: POST /forum/komentar/:id/delete
     * Middleware: auth
     */
    public function deleteKomentar(int $id): void
    {
        $this->requireAuth();
        $this->validateCsrf();

        $komentar = $this->komentarModel->getById($id);
        if (!$komentar) {
            Response::error('Komentar tidak ditemukan', 404);
            return;
        }

        $user = $this->authUser();
        $forum = $this->forumModel->getById($komentar['forum_id']);

        // Check if user is comment creator, forum creator, or admin
        $isCommentCreator = $komentar['user_id'] === $user['id'];
        $isForumCreator = $forum && $forum['created_by'] === $user['id'];
        $isAdmin = $user['role'] === 'admin';

        if (!$isCommentCreator && !$isForumCreator && !$isAdmin) {
            Response::error('Anda tidak bersangkutan dengan komentar ini', 403);
            return;
        }

        // ❌ PERMISSION RULE: Komentator tidak boleh delete jika ada reply
        // ✅ EXCEPTION: Pembuat forum & admin bisa delete apapun
        if ($isCommentCreator && !$isForumCreator && !$isAdmin) {
            // Check if this comment has child replies
            $replyCount = $this->komentarModel->countReplies($id);
            if ($replyCount > 0) {
                Response::error(
                    'Komentar tidak dapat dihapus karena sudah ada balasan. Anda hanya bisa '
                        . 'mengedit atau menambah versi baru.',
                    403
                );
                return;
            }
        }

        $forumId = $komentar['forum_id'];
        $deleted = $this->komentarModel->softDelete($id, $user['id']);

        if ($deleted) {
            Response::json([
                'success' => true,
                'message' => 'Komentar berhasil dihapus',
            ]);
        } else {
            Response::error('Gagal menghapus komentar', 500);
        }
    }

    /**
     * Search forums in class
     * Route: GET /forum/search?q=...
     * Middleware: auth
     */
    public function search(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        $keyword = trim($_GET['q'] ?? '');
        $results = [];

        if (strlen($keyword) > 2) {
            if ($user['role'] === 'siswa') {
                $siswa = $this->siswaModel->getByUserId($user['id']);
                if ($siswa && !empty($siswa['kelas_id'])) {
                    $results = $this->forumModel->search($siswa['kelas_id'], $keyword);
                }
            } elseif ($user['role'] === 'guru') {
                $guru = $this->guruModel->getByUserId($user['id']);
                if ($guru) {
                    $results = $this->forumModel->getByGuru($guru['id']);
                    // Filter manually (dapat diimprove dengan method di model)
                    $results = array_filter($results, function ($forum) use ($keyword) {
                        return stripos($forum['judul'], $keyword) !== false
                               || stripos($forum['deskripsi'], $keyword) !== false;
                    });
                }
            }
        }

        Response::json([
            'success' => true,
            'data' => array_values($results),
            'total' => count($results),
        ]);
    }

    /**
     * Helper: Notify all students in a class + forum creator about forum activity
     * Skips the user who triggered the action (no self-notification)
     * Each user receives notification ONLY ONCE per event
     */
    private function notifyClassStudents(int $kelasId, int $excludeUserId, array $notifData): void
    {
        try {
            $notificationModel = new NotificationModel();
            $notifiedUserIds = [];  // Track who we've already notified

            // 1) Notify all students in the class
            $students = $this->siswaModel->getByKelas($kelasId);
            foreach ($students as $siswa) {
                $uid = (int) $siswa['user_id'];

                // Skip: actor of the action (no self-notification)
                if ($uid === $excludeUserId) {
                    continue;
                }

                // Skip: already notified in this batch
                if (in_array($uid, $notifiedUserIds, true)) {
                    continue;
                }

                // Create notification
                $notificationModel->create(array_merge($notifData, [
                    'user_id' => $uid,
                ]));
                $notifiedUserIds[] = $uid;
            }

            // 2) Notify forum creator (guru) if applicable and not already notified
            if (!empty($notifData['forum_id'])) {
                $forum = $this->forumModel->getById((int) $notifData['forum_id']);
                if ($forum) {
                    $creatorId = (int) $forum['created_by'];

                    // Skip: creator is the actor OR creator already in notified list
                    if (
                        $creatorId !== $excludeUserId
                        && !in_array($creatorId, $notifiedUserIds, true)
                    ) {
                        $notificationModel->create(array_merge($notifData, [
                            'user_id' => $creatorId,
                        ]));
                        $notifiedUserIds[] = $creatorId;  // Track that we notified them
                    }
                }
            }
        } catch (\Exception $e) {
            error_log('[NOTIFICATION_ERROR] notifyClassStudents: ' . $e->getMessage());
        }
    }

    /**
     * Helper: Check if user has access to a class
     */
    private function checkAccessToClass(array $user, int $kelasId): void
    {
        if ($user['role'] === 'siswa') {
            $siswa = $this->siswaModel->getByUserId($user['id']);
            if (!$siswa || $siswa['kelas_id'] !== $kelasId) {
                http_response_code(403);
                Response::error('Akses ditolak', 403);
                exit;
            }
        } elseif ($user['role'] === 'guru') {
            $guru = $this->guruModel->getByUserId($user['id']);
            $kelas = (new KelasModel())->findById($kelasId);
            if (!$guru || !$kelas) {
                http_response_code(403);
                Response::error('Akses ditolak', 403);
                exit;
            }

            // Check if guru teaches this class (via wali_kelas table)
            $tahunAjaranAktif = (new KelasModel())->getTahunAjaranAktif();
            $tahunAjaranId = $tahunAjaranAktif ? $tahunAjaranAktif['id'] : 0;

            if (
                !$tahunAjaranId
                || !((new WaliKelasModel())->isWaliKelas($guru['id'], $kelasId, $tahunAjaranId))
            ) {
                http_response_code(403);
                Response::error('Akses ditolak', 403);
                exit;
            }
        }
    }

    /**
     * Download / serve a forum attachment
     * GET /forum/attachment/{id}
     */
    public function downloadAttachment(int $id): void
    {
        $this->requireAuth();

        $stmt = $this->forumModel->getPdo()->prepare('
            SELECT fa.*, fk.user_id as komentar_user_id, fd.kelas_id
            FROM forum_attach fa
            LEFT JOIN forum_komentar fk ON fa.komentar_id = fk.id
            LEFT JOIN forum_diskusi  fd ON fa.forum_id = fd.id
            WHERE fa.id = :id
        ');
        $stmt->execute([':id' => $id]);
        $attach = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$attach) {
            http_response_code(404);
            echo 'Lampiran tidak ditemukan';
            return;
        }

        // Access check: must belong to same class (or admin)
        $user = $this->authUser();
        if ($user['role'] !== 'admin') {
            $this->checkAccessToClass($user, (int) $attach['kelas_id']);
        }

        $filePath = STORAGE_PATH . '/' . ltrim($attach['path_file'], '/');
        if (!file_exists($filePath)) {
            http_response_code(404);
            echo 'File tidak ditemukan di server';
            return;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $filePath);
        finfo_close($finfo);

        $disposition = str_starts_with($mime, 'image/') ? 'inline' : 'attachment';

        header('Content-Type: ' . $mime);
        header('Content-Disposition: '
            . $disposition
            . '; filename="'
            . addslashes(basename($filePath))
            . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-store');
        readfile($filePath);
        exit;
    }
}
