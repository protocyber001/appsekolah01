<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MateriController — E-Learning Material Management
 * ═══════════════════════════════════════════════════════════════════════════
 * Display, create, edit, and manage learning materials (docs, videos, quizzes, tasks)
 * ═══════════════════════════════════════════════════════════════════════════
*/

class MateriController extends Controller
{
    private MateriModel $materiModel;
    private SubmissionModel $submissionModel;
    private SiswaModel $siswaModel;
    private QuizController $quizController;

    public function __construct()
    {
        $this->materiModel = new MateriModel();
        $this->submissionModel = new SubmissionModel();
        $this->siswaModel = new SiswaModel();
        $this->quizController = new QuizController();
    }

    /**
     * List materials for current user
     * Route: GET /e-learning
     * Middleware: auth
*/
    public function index(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        $role = $user['role'] ?? '';
        $kelasList = [];
        if ($role === 'guru') {
        // Show materials created by this guru
            $guru = (new GuruModel())->getByUserId($user['id']);
            $materi = $guru ? $this->materiModel->getByGuru($guru['id']) : [];
        // Get all kelas for duplication modal
            $kelasList = (new KelasModel())->getAll();
        } elseif ($role === 'siswa') {
        // Show materials for student's class
            $siswa = $this->siswaModel->getByUserId($user['id']);
            if (!$siswa || empty($siswa['kelas_id'])) {
                $materi = [];
            } else {
                $materi = $this->materiModel->getByKelas($siswa['kelas_id'], 20);
            }
        } elseif ($role === 'admin') {
        // Show all materials from all classes
            $materi = $this->materiModel->getAllPublished(50);
        // Admin bisa duplikasi ke semua kelas
            $kelasList = (new KelasModel())->getAll();
        } else {
            $materi = [];
        }

        $this->view('e-learning/list-materi', [
            'title' => 'E-Learning',
            'materi' => $materi,
            'user_role' => $role,
            'kelas_list' => $kelasList,
            'breadcrumbs' => [
                ['label' => 'E-Learning', 'url' => url('/e-learning')],
                ['label' => 'Materi', 'url' => null]
            ]
        ], ['e-learning']);
    }

    /**
     * View material detail
     * Route: GET /e-learning/:id
     * Middleware: auth
*/
    public function showMateri(int $id): void
    {
        $this->requireAuth();
        $materi = $this->materiModel->getById($id);
        if (!$materi) {
            $this->view('errors/404', ['message' => 'Materi tidak ditemukan']);
            return;
        }

        $user = $this->authUser();
        $submission = null;
        $kelasSederajat = [];
        $quiz = null;

        if ($user['role'] === 'siswa') {
            // Get student's submission if exists
            $siswa = $this->siswaModel->getByUserId($user['id']);
            if ($siswa) {
                $submission = $this->submissionModel->getByMateriSiswa($id, $siswa['id']);
            }
        } elseif ($user['role'] === 'guru' && !empty($materi['tingkat'])) {
            // Get parallel classes for duplication (guru only)
            // Only if materi has tingkat set (via kelas relationship)
            $kelasSederajat = (new KelasModel())->getKelasSederajat(
                $materi['tingkat'],
                $materi['kelas_id'],
            );
        }

        // Load quiz questions if this is a quiz materi
        if ($materi['tipe'] === 'kuis') {
            $quiz = $this->quizController->getQuiz($id);
        }

        $this->view('e-learning/detail-materi', [
            'title' => 'Materi: ' . $materi['judul'],
            'materi' => $materi,
            'student_submission' => $submission,
            'user_role' => $user['role'],
            'kelas_sederajat' => $kelasSederajat,
            'quiz' => $quiz,
            'scripts' => ['e-learning'],
            'breadcrumbs' => [
                ['label' => 'E-Learning', 'url' => url('/e-learning')],
                ['label' => 'Materi', 'url' => url('/e-learning')],
                ['label' => htmlspecialchars($materi['judul']), 'url' => null]
            ]
        ]);
    }

    /**
     * Create material form (guru only)
     * Route: GET /e-learning/create
     * Middleware: auth, role:guru
*/
    public function create(): void
    {
        $this->requireRole('guru');
        $user = $this->authUser();
        $guruModel = new GuruModel();
        $kelasModel = new KelasModel();
// Get only mapel yang diampu oleh guru ini
        $mapelList = $guruModel->getMapelByGuruUserId($user['id']);
        $this->view('e-learning/form-materi', [
            'page_title' => 'Tambah Materi',
            'materi' => null,
            'is_edit' => false,
            'mapel_list' => $mapelList,
            'kelas_list' => $kelasModel->getAll(),
            'breadcrumbs' => [
                ['label' => 'E-Learning', 'url' => url('/e-learning')],
                ['label' => 'Materi', 'url' => url('/e-learning')],
                ['label' => 'Tambah', 'url' => null]
            ]
        ]);
    }

    /**
     * Store material (guru only)
     * Route: POST /e-learning/create
     * Middleware: auth, role:guru
*/
    public function store(): void
    {
        try {
            $this->requireRole('guru');
            $this->validateCsrf();
            $user = $this->authUser();
            $guru = (new GuruModel())->getByUserId($user['id']);
            if (!$guru) {
                Response::json(['success' => false, 'message' => 'Guru record not found'], 400);
                return;
            }

            $data = $this->getAllPost();
// Validate
            $errors = [];
            if (empty($data['judul'])) {
                $errors['judul'] = 'Judul wajib diisi';
            }
            if (empty($data['mapel_id'])) {
                $errors['mapel_id'] = 'Mata pelajaran wajib dipilih';
            }
            if (empty($data['kelas_id'])) {
                $errors['kelas_id'] = 'Kelas wajib dipilih';
            }
            if (empty($data['tipe'])) {
                $errors['tipe'] = 'Tipe materi wajib dipilih';
            }

            if (!empty($errors)) {
                                Response::json(
                                    ['success' => false,
                                    'message' => 'Validasi gagal',
                                    'errors' => $errors],
                                    422,
                                );
                return;
            }

            $materiData = [
                'guru_id' => $guru['id'],
                'mapel_id' => (int)$data['mapel_id'],
                'kelas_id' => (int)$data['kelas_id'],
                'judul' => trim($data['judul']),
                'deskripsi' => trim($data['deskripsi'] ?? ''),
                'tipe' => $data['tipe'],
                                'tipe_pengumpulan' => in_array(
                                    $data['tipe_tugas'] ?? '',
                                    ['file',
                                    'text',
                                    'link'],
                                ) ? $data['tipe_tugas'] : 'file',
                'konten' => '',
                'video_url' => $data['video_url'] ?? null,
                'durasi_menit' => !empty($data['durasi_menit']) ? (int)$data['durasi_menit'] : null,
                'deadline' => !empty($data['deadline']) ? $data['deadline'] : null,
                'scheduled_publish_date' => !empty($data['scheduled_publish_date'])
                    ? $data['scheduled_publish_date']
                    : null,
                'is_published' => (bool)($data['is_published'] ?? 0),
                'created_by' => $user['id']
            ];
// Handle konten based on tipe
            if ($data['tipe'] === 'kuis' && !empty($data['quiz_json'])) {
                // Validate quiz JSON format
                try {
                    $quizData = json_decode($data['quiz_json'], true);
                    if (!is_array($quizData) || empty($quizData)) {
                                                Response::json(
                                                    ['success' => false,
                                                    'message' => 'Format soal kuis tidak valid'],
                                                    422,
                                                );
                        return;
                    }
                    // Store quiz data as JSON in konten field
                    $materiData['konten'] = $data['quiz_json'];
                } catch (\Exception $e) {
                                        Response::json(
                                            ['success' => false,
                                            'message' => 'Format JSON soal kuis tidak valid'],
                                            422,
                                        );
                    return;
                }
            } else {
                // Default konten untuk non-kuis
                $materiData['konten'] = $data['konten'] ?? '';
            }

            // Handle file upload if exists
            if (!empty($_FILES['file']['name'])) {
                $file = $_FILES['file'];
                $allowedMimes = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-powerpoint',
                    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                ];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if (!in_array($mimeType, $allowedMimes)) {
                                        Response::json(
                                            ['success' => false,
                                            'message' => 'Hanya file PDF, Word, '
                                                . 'dan PowerPoint yang diizinkan'],
                                            400,
                                        );
                    return;
                }

                if ($file['size'] > 50 * 1024 * 1024) {
// 50MB
                                        Response::json(
                                            ['success' => false,
                                            'message' => 'Ukuran file maksimal 50MB'],
                                            400,
                                        );
                    return;
                }

                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'materi_' . time() . '.' . $ext;
                $uploadDir = __DIR__ . '/../../public/uploads/materi/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $uploadPath = $uploadDir . $filename;
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    $materiData['file_path'] = '/uploads/materi/' . $filename;
                }
            }

            $id = $this->materiModel->create($materiData);
            if ($id) {
                // If quiz, store questions in normalized tables
                if ($data['tipe'] === 'kuis' && !empty($data['quiz_json'])) {
                    try {
                        $quizData = json_decode($data['quiz_json'], true);
                        $this->quizController->store((int)$id, $quizData);
                    } catch (\Exception $e) {
                        error_log('[MateriController::store] Quiz storage error: '
                            . $e->getMessage());
                        // Don't fail materi creation if quiz storage fails
                    }
                }

                Response::json([
                    'success' => true,
                    'message' => 'Materi berhasil dibuat',
                    'redirect' => url('/e-learning/' . $id)
                ]);
            } else {
                Response::json(['success' => false, 'message' => 'Gagal membuat materi'], 500);
            }
        } catch (\Exception $e) {
            error_log('[MateriController::store] Exception: '
                . $e->getMessage()
                . '\n'
                . $e->getTraceAsString());
            Response::json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Edit material (guru only)
     * Route: GET /e-learning/:id/edit
*/
    public function edit(int $id): void
    {
        $this->requireRole('guru');
        $materi = $this->materiModel->getById($id);
        if (!$materi) {
            $this->view('errors/404');
            return;
        }

        $user = $this->authUser();
        $guru = (new GuruModel())->getByUserId($user['id']);
        if ($materi['guru_id'] !== $guru['id']) {
            http_response_code(403);
            echo 'Forbidden';
            exit;
        }

        $guruModel = new GuruModel();
        $kelasModel = new KelasModel();
// Get only mapel yang diampu oleh guru ini
        $mapelList = $guruModel->getMapelByGuruUserId($user['id']);
        $this->view('e-learning/form-materi', [
            'page_title' => 'Edit Materi',
            'materi' => $materi,
            'is_edit' => true,
            'mapel_list' => $mapelList,
            'kelas_list' => $kelasModel->getAll(),
            'breadcrumbs' => [
                ['label' => 'E-Learning', 'url' => url('/e-learning')],
                ['label' => 'Materi', 'url' => url('/e-learning')],
                [
                    'label' => htmlspecialchars($materi['judul']),
                    'url' => url('/e-learning/' . $materi['id']),
                ],
                ['label' => 'Edit', 'url' => null]
            ]
        ]);
    }

    /**
     * Update material (guru only)
     * Route: POST /e-learning/:id/edit
*/
    public function update(int $id): void
    {
        try {
            $this->requireRole('guru');
            $this->validateCsrf();
            $materi = $this->materiModel->getById($id);
            if (!$materi) {
                Response::json(['success' => false, 'message' => 'Materi tidak ditemukan'], 404);
                return;
            }

            $user = $this->authUser();
            $guru = (new GuruModel())->getByUserId($user['id']);
            if ($materi['guru_id'] !== $guru['id']) {
                Response::json(['success' => false, 'message' => 'Tidak diizinkan'], 403);
                return;
            }

            $data = $this->getAllPost();
            $updateData = [];
            if (!empty($data['mapel_id'])) {
                $updateData['mapel_id'] = (int)$data['mapel_id'];
            }
            if (!empty($data['kelas_id'])) {
                $updateData['kelas_id'] = (int)$data['kelas_id'];
            }
            if (!empty($data['judul'])) {
                $updateData['judul'] = trim($data['judul']);
            }
            if (isset($data['deskripsi'])) {
                $updateData['deskripsi'] = trim($data['deskripsi']);
            }
            // Save tipe_pengumpulan if this is a tugas
            if ($materi['tipe'] === 'tugas' && !empty($data['tipe_tugas'])) {
                                $updateData['tipe_pengumpulan'] = in_array(
                                    $data['tipe_tugas'],
                                    ['file',
                                    'text',
                                    'link'],
                                ) ? $data['tipe_tugas'] : 'file';
            }

            // Handle konten based on tipe
            if ($materi['tipe'] === 'kuis' && !empty($data['quiz_json'])) {
// Validate and store quiz JSON
                try {
                    $quizData = json_decode($data['quiz_json'], true);
                    if (!is_array($quizData) || empty($quizData)) {
                                                Response::json(
                                                    ['success' => false,
                                                    'message' => 'Format soal kuis tidak valid'],
                                                    422,
                                                );
                        return;
                    }
                    $updateData['konten'] = $data['quiz_json'];
                } catch (\Exception $e) {
                                        Response::json(
                                            ['success' => false,
                                            'message' => 'Format JSON soal kuis tidak valid'],
                                            422,
                                        );
                    return;
                }
            } elseif (!empty($data['konten'])) {
            // Default konten untuk non-kuis
                $updateData['konten'] = $data['konten'];
            }

            if (!empty($data['video_url'])) {
                $updateData['video_url'] = $data['video_url'];
            }
            if (!empty($data['durasi_menit'])) {
                $updateData['durasi_menit'] = (int)$data['durasi_menit'];
            }
            if (isset($data['deadline'])) {
                $updateData['deadline'] = !empty($data['deadline']) ? $data['deadline'] : null;
            }
            if (isset($data['scheduled_publish_date'])) {
                $updateData['scheduled_publish_date'] = !empty($data['scheduled_publish_date'])
                    ? $data['scheduled_publish_date']
                    : null;
            }
            if (isset($data['is_published'])) {
                $updateData['is_published'] = (bool)$data['is_published'];
            }

            // Handle file upload if exists (for dokumen type)
            if (!empty($_FILES['file']['name'])) {
                $file = $_FILES['file'];
                $allowedMimes = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-powerpoint',
                    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                ];
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if (!in_array($mimeType, $allowedMimes)) {
                                        Response::json(
                                            ['success' => false,
                                            'message' => 'Hanya file PDF, Word, '
                                                . 'dan PowerPoint yang diizinkan'],
                                            400,
                                        );
                    return;
                }

                if ($file['size'] > 50 * 1024 * 1024) {
// 50MB
                                        Response::json(
                                            ['success' => false,
                                            'message' => 'Ukuran file maksimal 50MB'],
                                            400,
                                        );
                    return;
                }

                // Delete old file if exists
                if (!empty($materi['file_path'])) {
                    $oldFilePath = __DIR__ . '/../../public' . $materi['file_path'];
                    if (file_exists($oldFilePath)) {
                        unlink($oldFilePath);
                    }
                }

                // Upload new file
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'materi_' . time() . '.' . $ext;
                $uploadDir = __DIR__ . '/../../public/uploads/materi/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $uploadPath = $uploadDir . $filename;
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    $updateData['file_path'] = '/uploads/materi/' . $filename;
                }
            }

            if ($this->materiModel->update($id, $updateData)) {
                Response::json([
                    'success' => true,
                    'message' => 'Materi berhasil diperbarui'
                ]);
            } else {
                Response::json(['success' => false, 'message' => 'Gagal memperbarui materi'], 500);
            }
        } catch (\Exception $e) {
            error_log('[MateriController::update] Exception: '
                . $e->getMessage()
                . '\n'
                . $e->getTraceAsString());
            Response::json([
                'success' => false,
                'message' => 'Terjadi kesalahan server: ' . $e->getMessage()
            ], 500);
        } catch (\Throwable $t) {
            error_log('[MateriController::update] Fatal Error: '
                . $t->getMessage()
                . '\n'
                . $t->getTraceAsString());
            Response::json([
                'success' => false,
                'message' => 'Terjadi kesalahan fatal server'
            ], 500);
        }
    }

    /**
     * Delete material (guru only)
     * Route: POST /e-learning/:id/delete
*/
    public function delete(int $id): void
    {
        $this->requireRole('guru');
        $this->validateCsrf();
        $materi = $this->materiModel->getById($id);
        if (!$materi) {
            Response::json(['success' => false, 'message' => 'Materi tidak ditemukan'], 404);
            return;
        }

        $user = $this->authUser();
        $guru = (new GuruModel())->getByUserId($user['id']);
        if ($materi['guru_id'] !== $guru['id']) {
            Response::json(['success' => false, 'message' => 'Tidak diizinkan'], 403);
            return;
        }

        if ($this->materiModel->softDelete($id, $user['id'])) {
            Response::json([
                'success' => true,
                'message' => 'Materi berhasil dihapus'
            ]);
        } else {
            Response::json(['success' => false, 'message' => 'Gagal menghapus materi'], 500);
        }
    }

    /**
     * Get duplicate info - check which classes already have this material
     * Route: GET /api/e-learning/{id}/check-duplicate
     * Middleware: auth, role:guru
*/
    public function checkDuplicate(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $materi = $this->materiModel->getById($id);
        if (!$materi) {
            Response::json(['success' => false, 'message' => 'Materi tidak ditemukan'], 404);
            return;
        }

        $user = $this->authUser();
        $guru = (new GuruModel())->getByUserId($user['id']);
        if ($materi['guru_id'] !== $guru['id']) {
            Response::json(['success' => false, 'message' => 'Tidak diizinkan'], 403);
            return;
        }

        // Get list of classes with same tingkat
        if (empty($materi['tingkat'])) {
            Response::json(['success' => false, 'message' => 'Tingkat kelas tidak ditemukan'], 400);
            return;
        }

        $kelasSederajat = (new KelasModel())->getKelasSederajat(
            $materi['tingkat'],
            $materi['kelas_id'],
        );
// Check which ones have the same material
        $conflictingClasses = [];
        foreach ($kelasSederajat as $kelas) {
            if (
                $this->materiModel->isDuplicateInKelas(
                    $materi['judul'],
                    $kelas['id'],
                    $materi['id'],
                )
            ) {
                $conflictingClasses[] = $kelas['id'];
            }
        }

        Response::json([
            'success' => true,
            'kelas_sederajat' => $kelasSederajat,
            'conflicting_classes' => $conflictingClasses
        ]);
    }

    /**
     * Duplicate material to another class
     * Route: POST /api/e-learning/{id}/duplicate
     * Middleware: auth, role:guru
*/
    public function duplicate(int $id): void
    {
        $this->requireAuth();
        $this->requireRole('guru');
        $this->validateCsrf();
        $user = $this->authUser();
        $guru = (new GuruModel())->getByUserId($user['id']);
// Check if material exists and belongs to this guru
        $materi = $this->materiModel->getById($id);
        if (!$materi) {
            Response::json(['success' => false, 'message' => 'Materi tidak ditemukan'], 404);
            return;
        }

        if ($materi['guru_id'] !== $guru['id']) {
                        Response::json(
                            ['success' => false,
                            'message' => 'Tidak diizinkan mengedit materi ini'],
                            403,
                        );
            return;
        }

        // Get request data
        $data = json_decode(file_get_contents('php://input'), true);
        $targetKelasId = (int) ($data['target_kelas_id'] ?? 0);
        $includeDeadline = (int) ($data['include_deadline'] ?? 0);
        if (!$targetKelasId) {
            Response::json(['success' => false, 'message' => 'Kelas tujuan harus dipilih'], 400);
            return;
        }

        // Check if material with same title already exists in target class
        if (
            $this->materiModel->isDuplicateInKelas($materi['judul'], $targetKelasId, $materi['id'])
        ) {
            Response::json([
                'success' => false,
                'message' => 'Materi dengan judul yang sama sudah ada di kelas tujuan. Hapus '
                    . 'materi lama terlebih dahulu jika ingin menduplikasi.'
            ], 409);
            return;
        }

        // Verify target class belongs to this guru
        $guruKelas = (new GuruModel())->getByUserId($user['id']);
        if (!$guruKelas) {
            Response::json(['success' => false, 'message' => 'Data guru tidak ditemukan'], 400);
            return;
        }

        try {
// Check if target class is taught by this guru (optional - allow cross-class duplication)
            // For now, allow any class to be targeted

            // Prepare duplicate data
            $duplicateData = [
                'guru_id' => $guru['id'],
                'mapel_id' => $materi['mapel_id'],
                'kelas_id' => $targetKelasId,
                'judul' => $materi['judul'],
                'deskripsi' => $materi['deskripsi'],
                'tipe' => $materi['tipe'],
                'konten' => $materi['konten'],
                'file_path' => $materi['file_path'],
                'video_url' => $materi['video_url'],
                'durasi_menit' => $materi['durasi_menit'],
                'deadline' => $includeDeadline ? $materi['deadline'] : null,
                'is_published' => 1,
                'created_by' => $user['id']
            ];
            error_log("Duplicate data: " . json_encode($duplicateData));
// Insert duplicate materi
            $newMateriId = $this->materiModel->create($duplicateData);
            error_log("New materi ID: " . $newMateriId);
            if ($newMateriId) {
            // Log activity - 'create' action for new duplicated material
                ActivityLogger::log(
                    'create',
                    'materi',
                    $newMateriId,
                    null,
                    null,
                    'Duplikasi dari materi ID ' . $id . ' ke kelas ' . $targetKelasId,
                );
                Response::json([
                    'success' => true,
                    'message' => 'Materi berhasil diduplikasi ke kelas tujuan',
                    'new_materi_id' => $newMateriId
                ]);
            } else {
                                Response::json(
                                    ['success' => false,
                                    'message' => 'Gagal membuat duplikat materi'],
                                    500,
                                );
            }
        } catch (Exception $e) {
            error_log("MateriController::duplicate error: " . $e->getMessage());
            error_log("Exception trace: " . $e->getTraceAsString());
                        Response::json(
                            ['success' => false,
                            'message' => 'Terjadi kesalahan saat menduplikasi materi'],
                            500,
                        );
        }
    }
}
