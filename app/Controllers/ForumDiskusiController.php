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
                $kelas = (new KelasModel())->getById($siswa['kelas_id']);
            }
        } elseif ($user['role'] === 'guru') {
            $guru = $this->guruModel->getByUserId($user['id']);
            if ($guru) {
                $forums = $this->forumModel->getByGuru($guru['id']);
            }
        } elseif ($user['role'] === 'admin') {
            // Admin bisa lihat semua forum dari semua kelas
            $forums = [];
        }

        $this->view('forum/list-forum', [
            'title' => 'Forum Diskusi',
            'forums' => $forums,
            'kelas' => $kelas,
            'user_role' => $user['role'],
            'breadcrumbs' => [
                ['label' => 'Forum Diskusi', 'url' => null]
            ]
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

        // Update reading status
        if ($user['role'] === 'siswa' || $user['role'] === 'guru') {
            $stmt = $this->pdo->prepare("
                INSERT INTO forum_user_reading (forum_id, user_id, last_read_at)
                VALUES (:forum_id, :user_id, NOW())
                ON DUPLICATE KEY UPDATE last_read_at = NOW()
            ");
            $stmt->execute([':forum_id' => $id, ':user_id' => $user['id']]);
        }

        $this->view('forum/detail-forum', [
            'title' => $forum['judul'],
            'forum' => $forum,
            'comments' => $comments,
            'user_role' => $user['role'],
            'breadcrumbs' => [
                ['label' => 'Forum Diskusi', 'url' => url('/forum')],
                ['label' => $forum['judul'], 'url' => null]
            ]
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
                ['label' => 'Buat Baru', 'url' => null]
            ]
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

        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('CSRF token tidak valid', 403);
            return;
        }

        $user = $this->authUser();
        $guru = $this->guruModel->getByUserId($user['id']);

        if (!$guru) {
            Response::error('Guru tidak ditemukan', 403);
            return;
        }

        // Validation
        $errors = [];
        $kelas_id = (int)($_POST['kelas_id'] ?? 0);
        $judul = trim($_POST['judul'] ?? '');
        $deskripsi = trim($_POST['deskripsi'] ?? '');

        if (!$judul) $errors['judul'] = 'Judul harus diisi';
        if (strlen($judul) > 255) $errors['judul'] = 'Judul terlalu panjang (max 255 karakter)';
        if (!$kelas_id) $errors['kelas_id'] = 'Kelas harus dipilih';

        // Verify guru teaches this class
        $kelas = (new KelasModel())->getById($kelas_id);
        if (!$kelas || $kelas['guru_id'] !== $guru['id']) {
            Response::error('Anda tidak mengajar kelas ini', 403);
            return;
        }

        if (!empty($errors)) {
            Response::error('Validasi gagal', 422, $errors);
            return;
        }

        // Create forum
        $forumId = $this->forumModel->create([
            'kelas_id' => $kelas_id,
            'guru_id' => $guru['id'],
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'status' => 'open',
            'created_by' => $user['id']
        ]);

        if ($forumId) {
            Response::json([
                'success' => true,
                'message' => 'Forum berhasil dibuat',
                'data' => ['forum_id' => $forumId],
                'redirect' => url("/forum/$forumId")
            ]);
        } else {
            Response::error('Gagal membuat forum', 500);
        }
    }

    /**
     * Edit forum topic
     * Route: POST /forum/:id/edit
     * Middleware: auth, guru
     */
    public function update(int $id): void
    {
        $this->requireAuth('guru');

        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('CSRF token tidak valid', 403);
            return;
        }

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

        if (!$judul) $errors['judul'] = 'Judul harus diisi';
        if (strlen($judul) > 255) $errors['judul'] = 'Judul terlalu panjang (max 255 karakter)';
        if (!in_array($status, ['open', 'closed'])) $errors['status'] = 'Status tidak valid';

        if (!empty($errors)) {
            Response::error('Validasi gagal', 422, $errors);
            return;
        }

        // Update forum
        $updated = $this->forumModel->update($id, [
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'status' => $status,
            'is_pinned' => ($_POST['is_pinned'] ?? 0) ? 1 : 0
        ]);

        if ($updated) {
            Response::json([
                'success' => true,
                'message' => 'Forum berhasil diperbarui',
                'redirect' => url("/forum/$id")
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

        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('CSRF token tidak valid', 403);
            return;
        }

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
                'redirect' => url('/forum')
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

        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('CSRF token tidak valid', 403);
            return;
        }

        $forum = $this->forumModel->getById($id);
        if (!$forum) {
            Response::error('Forum tidak ditemukan', 404);
            return;
        }

        // Check access
        $this->checkAccessToClass($this->authUser(), $forum['kelas_id']);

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

        // Check forum status
        if ($forum['status'] === 'closed') {
            Response::error('Forum sudah ditutup, tidak bisa menambah komentar', 403);
            return;
        }

        // Create comment
        $komentarId = $this->komentarModel->create([
            'forum_id' => $id,
            'user_id' => $this->authUser()['id'],
            'konten' => $konten,
            'created_by' => $this->authUser()['id']
        ]);

        if ($komentarId) {
            // Get full comment data
            $komentar = $this->komentarModel->getById($komentarId);
            Response::json([
                'success' => true,
                'message' => 'Komentar berhasil ditambahkan',
                'data' => $komentar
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

        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('CSRF token tidak valid', 403);
            return;
        }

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

        // Update
        $updated = $this->komentarModel->update($id, ['konten' => $konten]);

        if ($updated) {
            Response::json([
                'success' => true,
                'message' => 'Komentar berhasil diperbarui'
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

        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('CSRF token tidak valid', 403);
            return;
        }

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

        $forumId = $komentar['forum_id'];
        $deleted = $this->komentarModel->softDelete($id, $user['id']);

        if ($deleted) {
            Response::json([
                'success' => true,
                'message' => 'Komentar berhasil dihapus'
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
                        return stripos($forum['judul'], $keyword) !== false ||
                               stripos($forum['deskripsi'], $keyword) !== false;
                    });
                }
            }
        }

        Response::json([
            'success' => true,
            'data' => array_values($results),
            'total' => count($results)
        ]);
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
            $kelas = (new KelasModel())->getById($kelasId);
            if (!$guru || !$kelas || $kelas['guru_id'] !== $guru['id']) {
                http_response_code(403);
                Response::error('Akses ditolak', 403);
                exit;
            }
        }
    }
}
