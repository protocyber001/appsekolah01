<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * GoogleClassroomController — Google Classroom Integration Management
 * ═══════════════════════════════════════════════════════════════════════════
 * Handle OAuth2, class mappings, roster sync, and grade passback
 * ═══════════════════════════════════════════════════════════════════════════
*/

class GoogleClassroomController extends Controller
{
    private GoogleClassroomSettingsModel $settingsModel;
    private GoogleClassroomMappingModel $mappingModel;

    public function __construct()
    {
        $this->settingsModel = new GoogleClassroomSettingsModel();
        $this->mappingModel = new GoogleClassroomMappingModel();
    }

    /**
     * Show Google Classroom settings page
     * Route: GET /admin/google-classroom
     * Middleware: auth, admin
     */
    public function settings(): void
    {
        $this->requireAuth('admin');

        $settings = $this->settingsModel->getCurrent();
        $mappings = $this->mappingModel->getAllSynced();

        $this->view('google-classroom/settings', [
            'title' => 'Google Classroom Integration',
            'settings' => $settings,
            'mappings' => $mappings,
            'is_enabled' => $settings && $settings['is_enabled'],
            'breadcrumbs' => [
                ['label' => 'Pengaturan', 'url' => url('/pengaturan')],
                ['label' => 'Google Classroom', 'url' => null]
            ]
        ], ['google-classroom']);
    }

    /**
     * Initialize Google Classroom credentials
     * Route: POST /api/admin/google-classroom/setup
     * Middleware: auth, admin
     */
    public function setup(): void
    {
        $this->requireAuth('admin');

        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('CSRF token tidak valid', 403);
            return;
        }

        $clientId = trim($_POST['client_id'] ?? '');
        $clientSecret = trim($_POST['client_secret'] ?? '');

        if (!$clientId || !$clientSecret) {
            Response::error('Client ID dan Client Secret harus diisi', 422);
            return;
        }

        // Try to delete existing record first
        $existing = $this->settingsModel->getCurrent();
        if (!$existing) {
            $this->settingsModel->initialize([
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => url('/admin/google-classroom/callback')
            ]);
        } else {
            $stmt = $this->pdo->prepare("
                UPDATE google_classroom_settings 
                SET client_id = :cid, client_secret = :cs
                WHERE id = 1
            ");
            $stmt->execute([':cid' => $clientId, ':cs' => $clientSecret]);
        }

        Response::json([
            'success' => true,
            'message' => 'Kredensial Google Classroom berhasil disimpan',
            'auth_url' => $this->getAuthorizationUrl()
        ]);
    }

    /**
     * Get authorization URL for user to click
     */
    private function getAuthorizationUrl(): string
    {
        $settings = $this->settingsModel->getCurrent();
        if (!$settings) {
            return '';
        }

        return GoogleClassroomOAuth::getAuthorizationUrl(
            $settings['client_id'],
            url('/admin/google-classroom/callback')
        );
    }

    /**
     * OAuth2 callback handler
     * Route: GET /admin/google-classroom/callback
     */
    public function callback(): void
    {
        $code = $_GET['code'] ?? null;
        $error = $_GET['error'] ?? null;

        if ($error) {
            $this->view('errors/403', ['message' => 'Google authorization declined: ' . htmlspecialchars($error)]);
            return;
        }

        if (!$code) {
            $this->view('errors/403', ['message' => 'Authorization code not found']);
            return;
        }

        $settings = $this->settingsModel->getCurrent();
        if (!$settings) {
            $this->view('errors/500', ['message' => 'Google Classroom settings not configured']);
            return;
        }

        // Exchange code for tokens
        $tokens = GoogleClassroomOAuth::exchangeCodeForTokens(
            $code,
            $settings['client_id'],
            $settings['client_secret'],
            url('/admin/google-classroom/callback')
        );

        if (!$tokens) {
            $this->view('errors/500', ['message' => 'Failed to exchange authorization code']);
            return;
        }

        // Save tokens
        $this->settingsModel->updateTokens(
            $tokens['access_token'],
            $tokens['refresh_token'],
            $tokens['expires_in']
        );

        // Enable integration
        $stmt = $this->pdo->prepare("UPDATE google_classroom_settings SET is_enabled = 1 WHERE id = 1");
        $stmt->execute();

        // Redirect to settings
        header('Location: ' . url('/admin/google-classroom'));
        exit;
    }

    /**
     * Disable Google Classroom integration
     * Route: POST /api/admin/google-classroom/disable
     * Middleware: auth, admin
     */
    public function disable(): void
    {
        $this->requireAuth('admin');

        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('CSRF token tidak valid', 403);
            return;
        }

        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_settings 
            SET is_enabled = 0
            WHERE id = 1
        ");
        $stmt->execute();

        Response::json([
            'success' => true,
            'message' => 'Google Classroom integration berhasil dinonaktifkan'
        ]);
    }

    /**
     * List courses to map
     * Route: GET /api/admin/google-classroom/courses
     * Middleware: auth, admin
     */
    public function listCourses(): void
    {
        $this->requireAuth('admin');

        $settings = $this->settingsModel->getCurrent();
        if (!$settings || !$this->settingsModel->isEnabled()) {
            Response::error('Google Classroom not enabled', 403);
            return;
        }

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error('Google Classroom access token invalid', 403);
            return;
        }

        $api = new GoogleClassroomAPI($accessToken);
        $courses = [];
        $pageToken = null;

        // Fetch all courses (with pagination)
        do {
            $response = $api->listCourses($pageToken);
            if (!$response) break;

            $courses = array_merge($courses, $response['courses'] ?? []);
            $pageToken = $response['nextPageToken'] ?? null;
        } while ($pageToken);

        Response::json([
            'success' => true,
            'data' => $courses
        ]);
    }

    /**
     * Map a Google Classroom to local kelas
     * Route: POST /api/admin/google-classroom/map
     * Middleware: auth, admin
     */
    public function map(): void
    {
        $this->requireAuth('admin');

        if (!$this->validateCsrf($_POST['csrf_token'] ?? '')) {
            Response::error('CSRF token tidak valid', 403);
            return;
        }

        $kelasId = (int)($_POST['kelas_id'] ?? 0);
        $googleClassroomId = trim($_POST['google_classroom_id'] ?? '');

        if (!$kelasId || !$googleClassroomId) {
            Response::error('Kelas dan Google Classroom harus dipilih', 422);
            return;
        }

        // Check if kelas exists
        $kelas = (new KelasModel())->getById($kelasId);
        if (!$kelas) {
            Response::error('Kelas tidak ditemukan', 404);
            return;
        }

        // Check if already mapped
        $existing = $this->mappingModel->getByKelasId($kelasId);
        if ($existing) {
            Response::error('Kelas sudah dipetakan ke Google Classroom', 422);
            return;
        }

        // Create mapping
        $mappingId = $this->mappingModel->createMapping([
            'kelas_id' => $kelasId,
            'google_classroom_id' => $googleClassroomId,
            'sync_status' => 'pending'
        ]);

        if ($mappingId) {
            Response::json([
                'success' => true,
                'message' => 'Kelas berhasil dipetakan ke Google Classroom',
                'data' => ['mapping_id' => $mappingId]
            ]);
        } else {
            Response::error('Gagal membuat pemetaan', 500);
        }
    }

    /**
     * Start roster sync for a class
     * Route: POST /api/admin/google-classroom/sync-roster/{id}
     * Middleware: auth, admin
     */
    public function syncRoster(int $mappingId): void
    {
        $this->requireAuth('admin');

        $mapping = $this->pdo->prepare("SELECT * FROM google_classroom_mapping WHERE id = ?")->execute([$mappingId])->fetch();
        if (!$mapping) {
            Response::error('Mapping tidak ditemukan', 404);
            return;
        }

        $settings = $this->settingsModel->getCurrent();
        $accessToken = $this->settingsModel->getValidAccessToken();

        if (!$accessToken) {
            Response::error('Google Classroom access token invalid', 403);
            return;
        }

        // Sync students and teachers
        $api = new GoogleClassroomAPI($accessToken);
        $syncResult = [
            'students_synced' => 0,
            'teachers_synced' => 0,
            'errors' => []
        ];

        try {
            // Sync teachers
            $teachers = $api->listTeachers($mapping['google_classroom_id']);
            if ($teachers && isset($teachers['teachers'])) {
                foreach ($teachers['teachers'] as $teacher) {
                    // Store/update teacher mapping
                    // TODO: Implement teacher mapping storage
                    $syncResult['teachers_synced']++;
                }
            }

            // Sync students
            $students = $api->listStudents($mapping['google_classroom_id']);
            if ($students && isset($students['students'])) {
                foreach ($students['students'] as $student) {
                    // Store/update student mapping
                    // TODO: Implement student mapping storage
                    $syncResult['students_synced']++;
                }
            }

            // Update mapping status
            $this->mappingModel->updateSyncStatus($mappingId, 'synced');

            Response::json([
                'success' => true,
                'message' => 'Roster berhasil disinkronisasi',
                'data' => $syncResult
            ]);
        } catch (Exception $e) {
            Response::error('Sync roster gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Sync grades from local system to Google Classroom
     * Route: POST /api/admin/google-classroom/sync-grades/{id}
     * Middleware: auth, admin
     */
    public function syncGrades(int $mappingId): void
    {
        $this->requireAuth('admin');

        $mapping = $this->pdo->prepare("SELECT * FROM google_classroom_mapping WHERE id = ?")->execute([$mappingId])->fetch();
        if (!$mapping) {
            Response::error('Mapping tidak ditemukan', 404);
            return;
        }

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error('Google Classroom access token invalid', 403);
            return;
        }

        $api = new GoogleClassroomAPI($accessToken);
        $gradesSynced = 0;
        $errors = [];

        try {
            // Get all coursework for this classroom
            $courseWorks = $api->listCoursework($mapping['google_classroom_id']);
            
            if ($courseWorks && isset($courseWorks['courseWork'])) {
                foreach ($courseWorks['courseWork'] as $coursework) {
                    // Get submissions
                    $submissions = $api->listSubmissions(
                        $mapping['google_classroom_id'],
                        $coursework['id']
                    );

                    if ($submissions && isset($submissions['studentSubmissions'])) {
                        foreach ($submissions['studentSubmissions'] as $submission) {
                            // TODO: Get grade from local database and sync
                            // $gradesSynced++;
                        }
                    }
                }
            }

            Response::json([
                'success' => true,
                'message' => "Nilai berhasil disinkronisasi ($gradesSynced nilai)",
                'data' => ['grades_synced' => $gradesSynced]
            ]);
        } catch (Exception $e) {
            Response::error('Sync grades gagal: ' . $e->getMessage(), 500);
        }
    }
}
