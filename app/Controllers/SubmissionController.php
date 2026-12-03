<?php

class SubmissionController extends Controller
{
    private SubmissionModel $submissionModel;
    private MateriModel $materiModel;
    private SiswaModel $siswaModel;
    private GuruModel $guruModel;

    public function __construct()
    {
        if (!isset($_SESSION['user'])) {
            redirect('/login');
        }

        $this->submissionModel = new SubmissionModel();
        $this->materiModel = new MateriModel();
        $this->siswaModel = new SiswaModel();
        $this->guruModel = new GuruModel();
    }

    /**
     * List submissions for a material (Guru only)
     * GET /e-learning/{materiId}/submissions
     */
    public function indexByMateri($materiId)
    {
        if ($_SESSION['user']['role'] !== 'guru') {
            http_response_code(403);
            return Response::json(['success' => false, 'message' => 'Akses ditolak']);
        }

        $materi = $this->materiModel->getById($materiId);
        if (!$materi) {
            http_response_code(404);
            return Response::json(['success' => false, 'message' => 'Materi tidak ditemukan']);
        }

        // Check ownership - get guru record for current user
        $guru = $this->guruModel->getByUserId($_SESSION['user']['id']);
        if (!$guru || $materi['guru_id'] != $guru['id']) {
            http_response_code(403);
                        return Response::json(
                            ['success' => false,
                            'message' => 'Anda tidak memiliki akses ke materi ini'],
                        );
        }

        $submissions = $this->submissionModel->getByMateri($materiId);

        $data = [
            'page_title' => 'Daftar Pengumpulan Tugas',
            'materi' => $materi,
            'submissions' => $submissions,
                        'pending_count' => count(
                            array_filter(
                                $submissions,
                                fn($s) => $s['status'] === 'submitted'
                            ),
                        ),
            'breadcrumbs' => [
                ['label' => 'E-Learning', 'url' => url('/e-learning')],
                ['label' => 'Materi', 'url' => url('/e-learning')],
                [
                    'label' => htmlspecialchars($materi['judul']),
                    'url' => url('/e-learning/' . $materi['id']),
                ],
                ['label' => 'Submissions', 'url' => null]
            ]
        ];

        return $this->view('e-learning/submissions-list', $data);
    }

    /**
     * Submit work (Siswa only)
     * POST /e-learning/{materiId}/submit
     */
    public function submitWork($materiId)
    {
        if ($_SESSION['user']['role'] !== 'siswa') {
            http_response_code(403);
            return Response::error('Hanya siswa yang dapat mengumpulkan tugas', 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return Response::error('Method tidak diizinkan', 405);
        }

        // Validate CSRF (validateCsrf() handles token extraction internally)
        $this->validateCsrf();

        $materi = $this->materiModel->getById($materiId);
        if (!$materi) {
            http_response_code(404);
            return Response::error('Materi tidak ditemukan', 404);
        }

        // Check deadline
        if ($materi['deadline'] && strtotime($materi['deadline']) < time()) {
            return Response::error('Waktu pengumpulan telah berakhir', 422, [
                'deadline' => 'Deadline telah terlewat'
            ]);
        }

        // Get the siswa record for current user
        $siswa = $this->siswaModel->getByUserId($_SESSION['user']['id']);
        if (!$siswa) {
            http_response_code(400);
            return Response::error('Data siswa tidak ditemukan', 400);
        }
        $siswaId = $siswa['id'];  // Use actual siswa_id from siswa table, not user_id

        // Check if submission already exists
        $existing = $this->submissionModel->getByMateriSiswa($materiId, $siswaId);
        if ($existing && $materi['tipe'] !== 'kuis') {
            return Response::error('Anda sudah memiliki pengumpulan untuk tugas ini', 422, [
                'submission' => 'Sudah ada'
            ]);
        }

        // For quiz type, allow resubmission (update existing if present)

        // Handle file upload (if material type is dokumen/tugas)
        $filePath = null;
        $jawaban = '';

        if (in_array($materi['tipe'], ['dokumen', 'tugas'])) {
            $tipePengumpulan = $materi['tipe_pengumpulan'] ?? 'file';

            if ($tipePengumpulan === 'text') {
                // Text/essay submission
                $jawaban = trim($_POST['jawaban_text'] ?? '');
                if (empty($jawaban)) {
                    return Response::error('Jawaban teks tidak boleh kosong', 422);
                }
            } elseif ($tipePengumpulan === 'link') {
                // Link submission (Google Docs, etc.)
                $link = trim($_POST['jawaban_link'] ?? '');
                if (empty($link) || !filter_var($link, FILTER_VALIDATE_URL)) {
                    return Response::error(
                        'Link tidak valid. Pastikan URL lengkap (https://...)',
                        422,
                    );
                }
                $jawaban = $link;
            } else {
                // File submission (default)
                if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['file'];

                    // Validate file type
                    $allowedMimes = [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-powerpoint',
                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                    ];
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $detectedMime = finfo_file($finfo, $file['tmp_name']);
                    finfo_close($finfo);
                    if (!in_array($detectedMime, $allowedMimes)) {
                        return Response::error(
                            'Format file tidak diizinkan. Hanya PDF, Word, dan PowerPoint '
                            . 'yang diperbolehkan',
                            422,
                        );
                    }

                    // Validate file size (max 50MB)
                    $maxSize = 50 * 1024 * 1024;
                    if ($file['size'] > $maxSize) {
                        return Response::error('Ukuran file terlalu besar. Maksimal 50MB', 422);
                    }

                    // Create upload directory
                    $uploadDir = STORAGE_PATH . '/submissions/' . date('Y/m/d');
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    // Generate unique filename
                    $filename = uniqid('submission_') . '_' . basename($file['name']);
                    $fileFullPath = $uploadDir . '/' . $filename;

                    if (!move_uploaded_file($file['tmp_name'], $fileFullPath)) {
                        return Response::error('Gagal mengupload file', 500);
                    }

                    // Store relative path
                    $filePath = 'submissions/' . date('Y/m/d') . '/' . $filename;
                }
            }
        } elseif ($materi['tipe'] === 'kuis') {
            // For quiz, store answers as-is (already JSON from client)
            $jawaban = $_POST['answers'] ?? '[]';
        } else {
            // For video, store just notes if provided
            $jawaban = $_POST['catatan'] ?? '';
        }

        // Create submission
        $submissionData = [
            'materi_id' => $materiId,
            'siswa_id' => $siswaId,
            'file_path' => $filePath,
            'jawaban_text' => $jawaban,
            'status' => 'draft'
        ];

        // Auto-grade kuis
        if ($materi['tipe'] === 'kuis' && isset($_POST['quiz_score'])) {
            $hasEssay = !empty($_POST['has_essay']);
            if ($hasEssay) {
                // Contains essay answers — partial auto-grade, needs manual grading for essays
                $submissionData['status'] = 'submitted';
                $submissionData['skor'] = (int)$_POST['quiz_score'];
                $submissionData['feedback'] = sprintf(
                    'Skor otomatis (pilihan ganda): %d/100. Essay memerlukan penilaian '
                        . 'manual oleh guru.',
                    (int)$_POST['quiz_score']
                );
            } else {
                // All MCQ — fully auto-graded
                $submissionData['status'] = 'graded';
                $submissionData['skor'] = (int)$_POST['quiz_score'];
                $submissionData['feedback'] = sprintf(
                    "Skor otomatis: %d/100 (%d dari %d jawaban benar)",
                    (int)$_POST['quiz_score'],
                    (int)($_POST['correct_count'] ?? 0),
                    (int)($_POST['total_questions'] ?? 0)
                );
            }
        }

        try {
            // For quiz resubmission, update existing submission
            if ($existing && $materi['tipe'] === 'kuis') {
                $this->submissionModel->update($existing['id'], $submissionData);
                $submissionId = $existing['id'];
            } else {
                $submissionId = $this->submissionModel->create($submissionData);
            }

            return Response::json([
                'success' => true,
                'message' => $materi['tipe'] === 'kuis'
                    ? (!empty($_POST['has_essay'])
                        ? 'Kuis berhasil disubmit! Skor pilihan ganda: '
                            . (int)($_POST['quiz_score']
                            ?? 0)
                            . '/100. Essay akan dinilai guru.'
                        : 'Kuis berhasil disubmit! Skor Anda: '
                            . (int)($_POST['quiz_score']
                            ?? 0)
                            . '/100')
                    : 'Pengumpulan berhasil disimpan',
                'submission_id' => $submissionId,
                'redirect' => url("/submission/{$submissionId}")
            ]);
        } catch (\Exception $e) {
            return Response::error('Gagal menyimpan pengumpulan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * View submission detail
     * GET /submission/{submissionId}
     */
    public function viewSubmission($submissionId)
    {
        $submission = $this->submissionModel->getById($submissionId);
        if (!$submission) {
            http_response_code(404);
            return $this->view('404', ['message' => 'Pengumpulan tidak ditemukan']);
        }

        // Check access: guru owns material OR siswa owns submission
        if ($_SESSION['user']['role'] === 'guru') {
            // Check if guru owns the material
            if ($submission['guru_user_id'] != $_SESSION['user']['id']) {
                http_response_code(403);
                return $this->view('403', ['message' => 'Akses ditolak']);
            }
        } elseif ($_SESSION['user']['role'] === 'siswa') {
            // Check if siswa owns the submission
            if ($submission['siswa_user_id'] != $_SESSION['user']['id']) {
                http_response_code(403);
                return $this->view('403', ['message' => 'Akses ditolak']);
            }
        } else {
            http_response_code(403);
            return $this->view('403', ['message' => 'Akses ditolak']);
        }

        $data = [
            'page_title' => 'Detail Pengumpulan',
            'submission' => $submission,
            'can_edit' => $_SESSION['user']['role'] === 'siswa'
                && $submission['status'] === 'draft',
            'can_grade' => $_SESSION['user']['role'] === 'guru'
                && $submission['status'] === 'submitted',
            'breadcrumbs' => [
                ['label' => 'E-Learning', 'url' => url('/e-learning')],
                ['label' => 'Materi', 'url' => url('/e-learning')],
                [
                    'label' => htmlspecialchars($submission['materi_judul']),
                    'url' => url('/e-learning/' . $submission['materi_id']),
                ],
                [
                    'label' => 'Submissions',
                    'url' => url('/e-learning/' . $submission['materi_id'] . '/submissions'),
                ],
                ['label' => htmlspecialchars($submission['siswa_nama']), 'url' => null]
            ]
        ];

        return $this->view('e-learning/submission-detail', $data);
    }

    /**
     * Edit submission form (Siswa only)
     * GET /submission/{submissionId}/edit
     */
    public function editSubmission($submissionId)
    {
        if ($_SESSION['user']['role'] !== 'siswa') {
            http_response_code(403);
            return $this->view(
                'errors/403',
                ['message' => 'Hanya siswa yang dapat mengedit pengumpulan'],
            );
        }

        $submission = $this->submissionModel->getById($submissionId);
        if (!$submission) {
            http_response_code(404);
            return $this->view('404', ['message' => 'Pengumpulan tidak ditemukan']);
        }

        // Check ownership
        if ($submission['siswa_id'] != $_SESSION['user']['id']) {
            http_response_code(403);
            return $this->view(
                'errors/403',
                ['message' => 'Anda tidak memiliki akses ke pengumpulan ini'],
            );
        }

        // Check status is draft or revise_requested
        if (!in_array($submission['status'], ['draft', 'revise_requested'])) {
            return $this->view('error', [
                'page_title' => 'Error',
                'message' => 'Pengumpulan tidak dapat diedit. Status: ' . $submission['status']
            ]);
        }

        $data = [
            'page_title' => 'Edit Pengumpulan',
            'submission' => $submission,
            'materi' => $this->materiModel->getById($submission['materi_id']),
            'breadcrumbs' => [
                ['label' => 'E-Learning', 'url' => url('/e-learning')],
                ['label' => 'Materi', 'url' => url('/e-learning')],
                [
                    'label' => htmlspecialchars($submission['materi_judul']),
                    'url' => url('/e-learning/' . $submission['materi_id']),
                ],
                [
                    'label' => 'Submissions',
                    'url' => url('/e-learning/' . $submission['materi_id'] . '/submissions'),
                ],
                [
                    'label' => htmlspecialchars($submission['siswa_nama']),
                    'url' => url('/submission/' . $submission['id']),
                ],
                ['label' => 'Edit', 'url' => null]
            ]
        ];

        return $this->view('e-learning/submission-edit', $data);
    }

    /**
     * Resubmit work (Siswa only)
     * POST /submission/{submissionId}/resubmit
     */
    public function resubmitWork($submissionId)
    {
        if ($_SESSION['user']['role'] !== 'siswa') {
            http_response_code(403);
            return Response::error('Hanya siswa yang dapat mengumpulkan ulang', 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return Response::error('Method tidak diizinkan', 405);
        }

        // Validate CSRF
        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            return Response::error('CSRF validation gagal', 403);
        }

        $submission = $this->submissionModel->getById($submissionId);
        if (!$submission) {
            http_response_code(404);
            return Response::error('Pengumpulan tidak ditemukan', 404);
        }

        // Check ownership
        if ($submission['siswa_id'] != $_SESSION['user']['id']) {
            http_response_code(403);
            return Response::error('Anda tidak memiliki akses ke pengumpulan ini', 403);
        }

        // Check status
        if (!in_array($submission['status'], ['draft', 'revise_requested'])) {
            return Response::error('Pengumpulan tidak dapat diubah pada status ini', 422);
        }

        // Get material
        $materi = $this->materiModel->getById($submission['materi_id']);

        // Check deadline
        if ($materi['deadline'] && strtotime($materi['deadline']) < time()) {
            return Response::error('Waktu pengumpulan telah berakhir', 422);
        }

        // Handle file upload
        $filePath = $submission['file_path']; // Keep existing if not updated
        $jawaban = $submission['jawaban_text'];

        if (in_array($materi['tipe'], ['dokumen', 'tugas']) && isset($_FILES['file'])) {
            if ($_FILES['file']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['file'];

                // Validate file
                $allowedMimes = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ];
                if (!in_array($file['type'], $allowedMimes)) {
                    return Response::error('Format file tidak diizinkan', 422);
                }

                $maxSize = 50 * 1024 * 1024;
                if ($file['size'] > $maxSize) {
                    return Response::error('Ukuran file terlalu besar', 422);
                }

                $uploadDir = STORAGE_PATH . '/submissions/' . date('Y/m/d');
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $filename = uniqid('submission_') . '_' . basename($file['name']);
                $newFilePath = $uploadDir . '/' . $filename;

                if (!move_uploaded_file($file['tmp_name'], $newFilePath)) {
                    return Response::error('Gagal mengupload file', 500);
                }

                $filePath = 'submissions/' . date('Y/m/d') . '/' . $filename;

                // Delete old file if exists
                if ($submission['file_path']) {
                    $oldPath = STORAGE_PATH . '/' . $submission['file_path'];
                    if (file_exists($oldPath)) {
                        unlink($oldPath);
                    }
                }
            }
        } elseif ($materi['tipe'] === 'kuis') {
            $jawaban = json_encode($_POST['answers'] ?? []);
        } elseif ($materi['tipe'] === 'video') {
            $jawaban = $_POST['catatan'] ?? '';
        }

        try {
            // Update submission
            $this->submissionModel->update($submissionId, [
                'file_path' => $filePath,
                'jawaban_text' => $jawaban,
            ]);

            // Log activity
            ActivityLog::log(
                'e-learning',
                'resubmit',
                "Mengumpulkan ulang: {$materi['judul']}",
                ['submission_id' => $submissionId]
            );

            return Response::json([
                'success' => true,
                'message' => 'Pengumpulan berhasil diperbarui',
                'redirect' => url("/submission/{$submissionId}")
            ]);
        } catch (\Exception $e) {
            return Response::error('Gagal memperbarui pengumpulan', 500);
        }
    }

    /**
     * Grade form (Guru only)
     * GET /submission/{submissionId}/grade
     */
    public function gradeForm($submissionId)
    {
        if ($_SESSION['user']['role'] !== 'guru') {
            http_response_code(403);
            return $this->view('errors/403', ['message' => 'Hanya guru yang dapat menilai']);
        }

        $submission = $this->submissionModel->getById($submissionId);
        if (!$submission) {
            http_response_code(404);
            return $this->view('404', ['message' => 'Pengumpulan tidak ditemukan']);
        }

        // Check ownership of material
        if ($submission['guru_id'] != $_SESSION['user']['id']) {
            http_response_code(403);
            return $this->view(
                'errors/403',
                ['message' => 'Anda tidak memiliki akses ke tugas ini'],
            );
        }

        $data = [
            'page_title' => 'Beri Nilai',
            'submission' => $submission,
            'materi' => $this->materiModel->getById($submission['materi_id']),
            'breadcrumbs' => [
                ['label' => 'E-Learning', 'url' => url('/e-learning')],
                ['label' => 'Materi', 'url' => url('/e-learning')],
                [
                    'label' => htmlspecialchars($submission['materi_judul']),
                    'url' => url('/e-learning/' . $submission['materi_id']),
                ],
                [
                    'label' => 'Submissions',
                    'url' => url('/e-learning/' . $submission['materi_id'] . '/submissions'),
                ],
                [
                    'label' => htmlspecialchars($submission['siswa_nama']),
                    'url' => url('/submission/' . $submission['id']),
                ],
                ['label' => 'Nilai', 'url' => null]
            ]
        ];

        return $this->view('e-learning/grade-submission', $data);
    }

    /**
     * Grade submission (Guru only)
     * POST /submission/{submissionId}/grade
     */
    public function gradeSubmission($submissionId)
    {
        if ($_SESSION['user']['role'] !== 'guru') {
            http_response_code(403);
            return Response::error('Hanya guru yang dapat menilai', 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return Response::error('Method tidak diizinkan', 405);
        }

        // Validate CSRF
        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            return Response::error('CSRF validation gagal', 403);
        }

        $submission = $this->submissionModel->getById($submissionId);
        if (!$submission) {
            http_response_code(404);
            return Response::error('Pengumpulan tidak ditemukan', 404);
        }

        // Check ownership
        if ($submission['guru_id'] != $_SESSION['user']['id']) {
            http_response_code(403);
            return Response::error('Anda tidak memiliki akses ke tugas ini', 403);
        }

        // Validate score
        $skor = intval($_POST['skor'] ?? 0);
        if ($skor < 0 || $skor > 100) {
            return Response::error('Nilai harus antara 0-100', 422, [
                'skor' => 'Nilai tidak valid'
            ]);
        }

        $feedback = trim($_POST['feedback'] ?? '');

        try {
            // Grade submission
            $this->submissionModel->grade($submissionId, $skor, $feedback, $_SESSION['user']['id']);

            // Log activity
            ActivityLog::log(
                'e-learning',
                'grade',
                "Memberi nilai pengumpulan (Skor: {$skor})",
                ['submission_id' => $submissionId, 'skor' => $skor]
            );

            return Response::json([
                'success' => true,
                'message' => 'Pengumpulan berhasil dinilai',
                'redirect' => url("/e-learning/{$submission['materi_id']}/submissions")
            ]);
        } catch (\Exception $e) {
            return Response::error('Gagal menilai pengumpulan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Request revision (Guru only)
     * POST /submission/{submissionId}/revise-request
     */
    public function requestRevision($submissionId)
    {
        if ($_SESSION['user']['role'] !== 'guru') {
            http_response_code(403);
            return Response::error('Hanya guru yang dapat meminta revisi', 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            return Response::error('Method tidak diizinkan', 405);
        }

        // Validate CSRF
        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            return Response::error('CSRF validation gagal', 403);
        }

        $submission = $this->submissionModel->getById($submissionId);
        if (!$submission) {
            http_response_code(404);
            return Response::error('Pengumpulan tidak ditemukan', 404);
        }

        // Check ownership
        if ($submission['guru_id'] != $_SESSION['user']['id']) {
            http_response_code(403);
            return Response::error('Anda tidak memiliki akses ke tugas ini', 403);
        }

        $feedback = trim($_POST['feedback'] ?? '');

        try {
            $this->submissionModel->requestRevision(
                $submissionId,
                $feedback,
                $_SESSION['user']['id'],
            );

            // Log activity
            ActivityLog::log(
                'e-learning',
                'revise_request',
                'Meminta revisi pengumpulan',
                ['submission_id' => $submissionId]
            );

            return Response::json([
                'success' => true,
                'message' => 'Permintaan revisi berhasil dikirim',
                'redirect' => url("/e-learning/{$submission['materi_id']}/submissions")
            ]);
        } catch (\Exception $e) {
            return Response::error('Gagal mengirim permintaan revisi', 500);
        }
    }

    /**
     * View student grades (Siswa only)
     * GET /e-learning/grades
     */
    public function viewStudentGrades()
    {
        if ($_SESSION['user']['role'] !== 'siswa') {
            http_response_code(403);
            return $this->view(
                'errors/403',
                ['message' => 'Hanya siswa yang dapat melihat nilai mereka'],
            );
        }

        // Get the siswa record for current user
        $siswa = $this->siswaModel->getByUserId($_SESSION['user']['id']);
        if (!$siswa) {
            http_response_code(400);
            return $this->view('errors/400', ['message' => 'Data siswa tidak ditemukan']);
        }
        $siswaId = $siswa['id'];  // Use actual siswa_id from siswa table, not user_id

        // Get student's gradebook entries
        try {
            $pdo = $this->pdo;
            $stmt = $pdo->prepare("
                SELECT 
                    g.*,
                    m.nama as mapel_nama
                FROM gradebook g
                JOIN mapel m ON g.mapel_id = m.id
                WHERE g.siswa_id = :siswa_id
                ORDER BY m.nama ASC
            ");
            $stmt->execute([':siswa_id' => $siswaId]);
            $gradebook = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            $gradebook = [];
        }

        // Get student's submissions
        $submissions = $this->submissionModel->getBySiswa($siswaId);

        $data = [
            'page_title' => 'Nilai Saya',
            'gradebook' => $gradebook,
            'submissions' => $submissions,
            'breadcrumbs' => [
                ['label' => 'E-Learning', 'url' => url('/e-learning')],
                ['label' => 'Nilai', 'url' => null]
            ]
        ];

        return $this->view('e-learning/student-grades', $data);
    }

    /**
     * API: Get submissions for a material (JSON)
     * GET /api/e-learning/{materiId}/submissions
     */
    public function apiSubmissions($materiId)
    {
        if ($_SESSION['user']['role'] !== 'guru') {
            http_response_code(403);
            return Response::json(['success' => false, 'message' => 'Akses ditolak']);
        }

        $materi = $this->materiModel->getById($materiId);
        if (!$materi || $materi['guru_id'] != $_SESSION['user']['id']) {
            http_response_code(403);
            return Response::json(['success' => false, 'message' => 'Akses ditolak']);
        }

        $submissions = $this->submissionModel->getByMateri($materiId);

        return Response::json([
            'success' => true,
            'data' => $submissions,
            'total' => count($submissions),
            'pending' => count(array_filter($submissions, fn($s) => $s['status'] === 'submitted')),
        ]);
    }

    /**
     * Reset submission back to draft (Guru / Admin only)
     * POST /submission/{submissionId}/reset
     */
    public function resetSubmission(int $submissionId): void
    {
        $role = $_SESSION['user']['role'] ?? '';
        if (!in_array($role, ['admin', 'guru'])) {
            http_response_code(403);
            Response::json(['success' => false, 'message' => 'Akses ditolak']);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            Response::json(['success' => false, 'message' => 'Method tidak diizinkan']);
            return;
        }

        $this->validateCsrf();

        $submission = $this->submissionModel->getById($submissionId);
        if (!$submission) {
            http_response_code(404);
            Response::json(['success' => false, 'message' => 'Pengumpulan tidak ditemukan']);
            return;
        }

        // Guru may only reset submissions belonging to their own materi
        if ($role === 'guru') {
            $materi = $this->materiModel->getById($submission['materi_id']);
            $guru   = $this->guruModel->getByUserId($_SESSION['user']['id']);
            if (!$guru || !$materi || $materi['guru_id'] != $guru['id']) {
                http_response_code(403);
                                Response::json(
                                    ['success' => false,
                                    'message' => 'Anda tidak memiliki akses ke pengumpulan ini'],
                                );
                return;
            }
        }

        // Delete the physical file if it exists
        if (!empty($submission['file_path'])) {
            $filePath = STORAGE_PATH . '/' . ltrim($submission['file_path'], '/');
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }

        $ok = $this->submissionModel->resetToDraft($submissionId);
        if (!$ok) {
            http_response_code(500);
            Response::json(['success' => false, 'message' => 'Gagal mereset pengumpulan']);
            return;
        }

        ActivityLog::log(
            'e-learning',
            'reset_submission',
            'Mereset pengumpulan ke draft',
            ['submission_id' => $submissionId]
        );

        Response::json([
            'success' => true,
            'message' => 'Pengumpulan berhasil direset ke draft'
        ]);
    }

    /**
     * Securely download a submission file
     * GET /submission/{submissionId}/download
     * Access: owner siswa, guru of the materi, admin
     */
    public function downloadFile(int $submissionId): void
    {
        $submission = $this->submissionModel->getById($submissionId);
        if (!$submission || empty($submission['file_path'])) {
            http_response_code(404);
            echo 'File tidak ditemukan';
            return;
        }

        $role = $_SESSION['user']['role'] ?? '';
        $userId = $_SESSION['user']['id'] ?? 0;
        $allowed = false;

        if ($role === 'admin') {
            $allowed = true;
        } elseif ($role === 'siswa') {
            $siswa = $this->siswaModel->getByUserId($userId);
            $allowed = $siswa && $siswa['id'] == $submission['siswa_id'];
        } elseif ($role === 'guru') {
            $materi = $this->materiModel->getById($submission['materi_id']);
            $guru = $this->guruModel->getByUserId($userId);
            $allowed = $guru && $materi && $materi['guru_id'] == $guru['id'];
        }

        if (!$allowed) {
            http_response_code(403);
            echo 'Akses ditolak';
            return;
        }

        // Build absolute path — submissions stored in storage/submissions/...
        $filePath = STORAGE_PATH . '/' . ltrim($submission['file_path'], '/');

        if (!file_exists($filePath)) {
            http_response_code(404);
            echo 'File tidak ditemukan di server';
            return;
        }

        // Detect MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $filePath);
        finfo_close($finfo);

        $filename = basename($filePath);

        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . addslashes($filename) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-store');
        readfile($filePath);
        exit;
    }
}
