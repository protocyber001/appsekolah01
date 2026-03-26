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

        // Read raw input FIRST - before validateCsrf() which might consume php://input
        $rawInput = file_get_contents('php://input');

        $this->validateCsrf();

        // Read from JSON body (Api.post sends JSON)
        $input = json_decode($rawInput, true) ?? [];
        $clientId = trim($input['client_id'] ?? '');
        $clientSecret = trim($input['client_secret'] ?? '');

        if (!$clientId || !$clientSecret) {
            Response::error('Client ID dan Client Secret harus diisi', 422);
            return;
        }

        // Get existing settings
        $existing = $this->settingsModel->getCurrent();
        
        if (!$existing) {
            // Create new settings
            $this->settingsModel->initialize([
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'redirect_uri' => url('/admin/google-classroom/callback')
            ]);
        } else {
            // Update existing settings
            $this->settingsModel->updateCredentials($clientId, $clientSecret);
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
            $errorDesc = $_GET['error_description'] ?? $error;
            http_response_code(403);
            echo "Google authorization declined: " . htmlspecialchars($errorDesc);
            return;
        }

        if (!$code) {
            http_response_code(400);
            echo "Authorization code not found";
            return;
        }

        $settings = $this->settingsModel->getCurrent();
        if (!$settings) {
            http_response_code(500);
            echo "Google Classroom settings not configured";
            error_log("Google Classroom callback: Settings not configured");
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
            http_response_code(500);
            echo "Failed to exchange authorization code. Check error logs for details.";
            error_log("Google Classroom callback: Failed to exchange code for tokens");
            return;
        }

        // Save tokens using model
        $this->settingsModel->updateTokens(
            $tokens['access_token'],
            $tokens['refresh_token'] ?? null,
            $tokens['expires_in']
        );

        // Enable integration using model
        $this->settingsModel->enableIntegration();

        // Redirect to settings with success
        header('Location: ' . url('/admin/google-classroom?success=1'));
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
        $this->validateCsrf();

        $this->settingsModel->disableIntegration();

        Response::json([
            'success' => true,
            'message' => 'Google Classroom integration berhasil dinonaktifkan'
        ]);
    }

    /**
     * Return the OAuth2 authorization URL (so JS can redirect user for re-auth)
     * Route: GET /api/admin/google-classroom/auth-url
     * Middleware: auth, admin
     */
    public function getAuthUrl(): void
    {
        $this->requireAuth('admin');

        $settings = $this->settingsModel->getCurrent();
        if (!$settings) {
            Response::error('Google Classroom belum dikonfigurasi', 404);
            return;
        }

        Response::json([
            'success'  => true,
            'auth_url' => $this->getAuthorizationUrl(),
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

        // Read raw input FIRST - before validateCsrf() which might consume php://input
        // as a fallback for reading the CSRF token from JSON body
        $rawInput = file_get_contents('php://input');

        $this->validateCsrf();

        // Parse JSON body
        $input = json_decode($rawInput, true) ?? [];
        $kelasId = (int)($input['kelas_id'] ?? 0);
        $googleClassroomId = trim($input['google_classroom_id'] ?? '');

        if (!$kelasId || !$googleClassroomId) {
            Response::error('Kelas dan Google Classroom harus dipilih', 422);
            return;
        }

        // Check if kelas exists
        $kelas = (new KelasModel())->findById($kelasId);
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

        $mapping = $this->mappingModel->getById($mappingId);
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

        $mapping = $this->mappingModel->getById($mappingId);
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

    /**
     * Create a new Google Classroom course and immediately map it to a local kelas
     * Route: POST /api/admin/google-classroom/create-course
     * Middleware: auth, admin
     */
    public function createCourse(): void
    {
        $this->requireAuth('admin');

        $rawInput = file_get_contents('php://input');
        $this->validateCsrf();

        $input            = json_decode($rawInput, true) ?? [];
        $courseName       = trim($input['course_name'] ?? '');
        $section          = trim($input['section'] ?? '');
        $description      = trim($input['description'] ?? '');
        $room             = trim($input['room'] ?? '');
        $kelasId          = (int)($input['kelas_id'] ?? 0);

        if (!$courseName) {
            Response::error('Nama kelas Google Classroom harus diisi', 422);
            return;
        }

        $settings = $this->settingsModel->getCurrent();
        if (!$settings || !$this->settingsModel->isEnabled()) {
            Response::error('Google Classroom belum aktif', 403);
            return;
        }

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error('Token Google Classroom tidak valid, silakan autentikasi ulang', 403);
            return;
        }

        $api    = new GoogleClassroomAPI($accessToken);
        $course = $api->createCourse([
            'name'        => $courseName,
            'section'     => $section,
            'description' => $description,
            'room'        => $room,
        ]);

        if (!$course || empty($course['id'])) {
            Response::error('Gagal membuat kelas di Google Classroom. Pastikan akun memiliki izin Teacher.', 500);
            return;
        }

        $responseData = [
            'google_classroom_id'   => $course['id'],
            'google_classroom_name' => $course['name'],
            'alternate_link'        => $course['alternateLink'] ?? null,
        ];

        // If a local kelas was selected, also create the mapping automatically
        if ($kelasId) {
            $kelas = (new KelasModel())->findById($kelasId);
            if (!$kelas) {
                Response::error('Kelas lokal tidak ditemukan', 404);
                return;
            }

            $existing = $this->mappingModel->getByKelasId($kelasId);
            if ($existing) {
                Response::error('Kelas lokal sudah dipetakan ke Google Classroom lain', 422);
                return;
            }

            $mappingId = $this->mappingModel->createMapping([
                'kelas_id'            => $kelasId,
                'google_classroom_id' => $course['id'],
                'sync_status'         => 'pending',
            ]);

            $responseData['mapping_id'] = $mappingId;
        }

        Response::json([
            'success' => true,
            'message' => 'Kelas Google Classroom berhasil dibuat' . ($kelasId ? ' dan dipetakan' : ''),
            'data'    => $responseData,
        ]);
    }

    /**
     * Delete a class mapping
     * Route: DELETE /api/admin/google-classroom/mapping/{id}
     * Middleware: auth, admin
     */
    public function deleteMapping(int $mappingId): void
    {
        $this->requireAuth('admin');

        $mapping = $this->mappingModel->getById($mappingId);
        if (!$mapping) {
            Response::error('Pemetaan tidak ditemukan', 404);
            return;
        }

        // Soft delete mapping
        if ($this->mappingModel->delete($mappingId)) {
            Response::json([
                'success' => true,
                'message' => 'Pemetaan berhasil dihapus'
            ]);
        } else {
            Response::error('Gagal menghapus pemetaan', 500);
        }
    }

    /**
     * Get sync logs for all classes
     * Route: GET /api/admin/google-classroom/sync-logs
     * Middleware: auth, admin
     */
    public function getSyncLogs(): void
    {
        $this->requireAuth('admin');

        $limit = (int)($_GET['limit'] ?? 50);
        $logs = $this->settingsModel->getSyncLogs($limit);

        Response::json([
            'success' => true,
            'data' => $logs,
            'total' => count($logs)
        ]);
    }

    /**
     * Get list of all kelas (for mapping dropdown)
     * Route: GET /api/kelas/list
     * Middleware: auth, admin
     */
    public function apiListKelas(): void
    {
        $this->requireAuth('admin');

        $kelasModel = new KelasModel();
        $kelas = $kelasModel->getAllWithJumlahSiswa();

        Response::json([
            'success' => true,
            'data' => $kelas,
            'total' => count($kelas)
        ]);
    }
}
