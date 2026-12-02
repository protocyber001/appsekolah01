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
        $reauth_needed = isset($_GET['reauth']) && $_GET['reauth'] === '1';

        $this->view('google-classroom/settings', [
            'title' => 'Google Classroom Integration',
            'settings' => $settings,
            'mappings' => $mappings,
            'is_enabled' => $settings && $settings['is_enabled'],
            'reauth_needed' => $reauth_needed,
            'auth_url' => ($settings && $settings['is_enabled'])
                ? $this->getAuthorizationUrl()
                : '',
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

        // If settings already existed before this callback = re-auth flow, not first setup
        $isReauth = $this->settingsModel->getCurrent()['is_enabled'] ?? false;

        header('Location: /admin/google-classroom?' . ($isReauth ? 'reauth=1' : 'success=1'));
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
            if (!$response) {
                break;
            }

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

        // Check if local kelas is already mapped to something
        $existing = $this->mappingModel->getByKelasId($kelasId);
        if ($existing) {
            Response::error('Kelas lokal sudah dipetakan ke Google Classroom lain', 422);
            return;
        }

        // Check if this Google Classroom course is already mapped to another kelas
        $gcExisting = $this->mappingModel->getByGoogleClassroomId($googleClassroomId);
        if ($gcExisting) {
            Response::error('Google Classroom ini sudah dipetakan ke kelas lokal lain', 422);
            return;
        }

        // Detect soft-deleted rows holding the UNIQUE slots and restore them instead of INSERT.
        // This avoids DB 23000 duplicate-key errors caused by soft-delete leaving index slots
        // occupied.
        $deletedByKelas = $this->mappingModel->findAnyByKelasId($kelasId);
        $deletedByGc    = $this->mappingModel->findAnyByGcId($googleClassroomId);

        if ($deletedByKelas && !empty($deletedByKelas['deleted_at'])) {
            // If the GC slot is also held by a DIFFERENT soft-deleted row, free it first.
            if (
                $deletedByGc
                && !empty($deletedByGc['deleted_at'])
                && $deletedByGc['id'] !== $deletedByKelas['id']
            ) {
                $this->mappingModel->freeDeletedGcSlot($deletedByGc['id']);
            }
            $this->mappingModel->restoreMapping(
                $deletedByKelas['id'],
                $kelasId,
                $googleClassroomId,
            );
            $mappingId = $deletedByKelas['id'];
        } elseif ($deletedByGc && !empty($deletedByGc['deleted_at'])) {
            $this->mappingModel->restoreMapping($deletedByGc['id'], $kelasId, $googleClassroomId);
            $mappingId = $deletedByGc['id'];
        } else {
            // No conflicting soft-deleted rows — normal INSERT.
            try {
                $mappingId = $this->mappingModel->createMapping([
                    'kelas_id'            => $kelasId,
                    'google_classroom_id' => $googleClassroomId,
                    'sync_status'         => 'pending',
                ]);
            } catch (\PDOException $e) {
                if ($e->getCode() === '23000') {
                    Response::error('Pemetaan ini sudah ada (duplicate entry)', 409);
                } else {
                    Response::error('Gagal menyimpan pemetaan ke database', 500);
                }
                return;
            }
        }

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

        $this->validateCsrf();

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error(
                'Google Classroom access token invalid, silakan autentikasi ulang',
                403,
            );
            return;
        }

        try {
            $pdo         = $this->settingsModel->getPdo();
            $userId      = $_SESSION['user']['id'] ?? 0;
            $syncService = new GoogleClassroomSyncService($pdo, $userId);
            $syncService->setApi(new GoogleClassroomAPI($accessToken));

            $result = $syncService->syncRosterForMapping($mapping);

            Response::json([
                'success' => true,
                'message' => 'Roster berhasil disinkronisasi: ' . $result['students'] . 'siswa, '
                    . $result['teachers'] . 'guru',
                'data'    => [
                    'students_synced' => $result['students'],
                    'teachers_synced' => $result['teachers'],
                ],
            ]);
        } catch (Exception $e) {
            Response::error('Sync roster gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Sync roster for all active mappings in one backend action
     * Route: POST /api/admin/google-classroom/sync-all-rosters
     * Middleware: auth, admin
     */
    public function syncAllRosters(): void
    {
        $this->requireAuth('admin');
        $this->validateCsrf();

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error(
                'Google Classroom access token invalid, silakan autentikasi ulang',
                403,
            );
            return;
        }

        try {
            $mappings = $this->mappingModel->getAllSynced();
            if (empty($mappings)) {
                Response::json([
                    'success' => true,
                    'message' => 'Tidak ada pemetaan untuk disinkronisasi',
                    'data' => [
                        'mappings_processed' => 0,
                        'students_synced' => 0,
                        'teachers_synced' => 0,
                        'errors' => [],
                    ],
                ]);
                return;
            }

            $pdo = $this->settingsModel->getPdo();
            $userId = $_SESSION['user']['id'] ?? 0;
            $syncService = new GoogleClassroomSyncService($pdo, $userId);
            $syncService->setApi(new GoogleClassroomAPI($accessToken));

            $studentsSynced = 0;
            $teachersSynced = 0;
            $errors = [];

            foreach ($mappings as $mapping) {
                try {
                    $result = $syncService->syncRosterForMapping($mapping);
                    $studentsSynced += (int)($result['students'] ?? 0);
                    $teachersSynced += (int)($result['teachers'] ?? 0);
                } catch (Exception $e) {
                    $kelasName = $mapping['kelas_name'] ?? ('Kelas #'
                        . ($mapping['kelas_id'] ?? '?'));
                    $errors[] = "Kelas {$kelasName}: " . $e->getMessage();
                }
            }

            $errorCount = count($errors);
            $message = $errorCount > 0
                ? "Sinkronisasi semua roster selesai dengan {$errorCount} kendala"
                : 'Sinkronisasi semua roster selesai';

            Response::json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'mappings_processed' => count($mappings),
                    'students_synced' => $studentsSynced,
                    'teachers_synced' => $teachersSynced,
                    'errors' => $errors,
                ],
            ]);
        } catch (Exception $e) {
            Response::error('Sinkronisasi semua roster gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Push local roster (siswa & guru) to Google Classroom
     * Route: POST /api/admin/google-classroom/push-roster/{id}
     * Middleware: auth, admin
     */
    public function pushRoster(int $mappingId): void
    {
        $this->requireAuth('admin');

        $mapping = $this->mappingModel->getById($mappingId);
        if (!$mapping) {
            Response::error('Mapping tidak ditemukan', 404);
            return;
        }

        $this->validateCsrf();

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error(
                'Google Classroom access token invalid, silakan autentikasi ulang',
                403,
            );
            return;
        }

        try {
            $pdo         = $this->settingsModel->getPdo();
            $userId      = $_SESSION['user']['id'] ?? 0;
            $syncService = new GoogleClassroomSyncService($pdo, $userId);
            $api = new GoogleClassroomAPI($accessToken);

            // Validate required roster write scope before processing many records.
            $scopeCheck = $api->hasRequiredScopes([
                'https://www.googleapis.com/auth/classroom.rosters',
            ]);
            if (!$scopeCheck['ok']) {
                Response::error(
                    'Token Google Classroom belum memiliki scope roster. '
                        . 'Lakukan Otorisasi Ulang (Update Izin). Missing scope: '
                        . implode(', ', $scopeCheck['missing']),
                    403
                );
                return;
            }

            $syncService->setApi($api);

            $result = $syncService->pushRosterToGoogle($mapping);

            Response::json([
                'success' => true,
                'message' => 'Roster berhasil didorong: ' . $result['students_pushed'] . 'siswa, '
                    . $result['teachers_pushed'] . 'guru',
                'data' => $result,
            ]);
        } catch (Exception $e) {
            Response::error('Push roster gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Push local roster (siswa & guru) for all active mappings in one backend action
     * Route: POST /api/admin/google-classroom/push-all-rosters
     * Middleware: auth, admin
     */
    public function pushAllRosters(): void
    {
        $this->requireAuth('admin');
        $this->validateCsrf();

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error(
                'Google Classroom access token invalid, silakan autentikasi ulang',
                403,
            );
            return;
        }

        try {
            $mappings = $this->mappingModel->getAllSynced();
            if (empty($mappings)) {
                Response::json([
                    'success' => true,
                    'message' => 'Tidak ada pemetaan untuk didorong',
                    'data' => [
                        'mappings_processed' => 0,
                        'students_pushed' => 0,
                        'teachers_pushed' => 0,
                        'errors' => [],
                    ],
                ]);
                return;
            }

            $pdo = $this->settingsModel->getPdo();
            $userId = $_SESSION['user']['id'] ?? 0;
            $syncService = new GoogleClassroomSyncService($pdo, $userId);
            $api = new GoogleClassroomAPI($accessToken);

            $scopeCheck = $api->hasRequiredScopes([
                'https://www.googleapis.com/auth/classroom.rosters',
            ]);
            if (!$scopeCheck['ok']) {
                Response::error(
                    'Token Google Classroom belum memiliki scope roster. '
                        . 'Lakukan Otorisasi Ulang (Update Izin). Missing scope: '
                        . implode(', ', $scopeCheck['missing']),
                    403
                );
                return;
            }

            $syncService->setApi($api);

            $studentsPushed = 0;
            $teachersPushed = 0;
            $errors = [];

            foreach ($mappings as $mapping) {
                try {
                    $result = $syncService->pushRosterToGoogle($mapping);
                    $studentsPushed += (int)($result['students_pushed'] ?? 0);
                    $teachersPushed += (int)($result['teachers_pushed'] ?? 0);
                    if (!empty($result['errors']) && is_array($result['errors'])) {
                        $kelasName = $mapping['kelas_name'] ?? ('Kelas #'
                            . ($mapping['kelas_id'] ?? '?'));
                        foreach ($result['errors'] as $errorMessage) {
                            $errors[] = "Kelas {$kelasName}: {$errorMessage}";
                        }
                    }
                } catch (Exception $e) {
                    $kelasName = $mapping['kelas_name'] ?? ('Kelas #'
                        . ($mapping['kelas_id'] ?? '?'));
                    $errors[] = "Kelas {$kelasName}: " . $e->getMessage();
                }
            }

            $errorCount = count($errors);
            $message = $errorCount > 0
                ? "Push semua roster selesai dengan {$errorCount} kendala"
                : 'Push semua roster selesai';

            Response::json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'mappings_processed' => count($mappings),
                    'students_pushed' => $studentsPushed,
                    'teachers_pushed' => $teachersPushed,
                    'errors' => $errors,
                ],
            ]);
        } catch (Exception $e) {
            Response::error('Push semua roster gagal: ' . $e->getMessage(), 500);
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

        $this->validateCsrf();

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error(
                'Google Classroom access token invalid, silakan autentikasi ulang',
                403,
            );
            return;
        }

        try {
            $pdo         = $this->settingsModel->getPdo();
            $userId      = $_SESSION['user']['id'] ?? 0;
            $syncService = new GoogleClassroomSyncService($pdo, $userId);
            $syncService->setApi(new GoogleClassroomAPI($accessToken));

            $result = $syncService->syncGradesForMapping($mapping);
            $gradesSynced = (int)($result['grades_synced'] ?? 0);
            $gradesSkipped = (int)($result['grades_skipped'] ?? 0);
            $message = $gradesSkipped > 0
                ? 'Nilai berhasil disinkronisasi (' . $gradesSynced . 'nilai dipush, '
                    . $gradesSkipped . 'submission dilewati karena belum ada nilai lokal)'
                : "Nilai berhasil disinkronisasi ({$gradesSynced} nilai)";

            Response::json([
                'success' => true,
                'message' => $message,
                'data'    => $result,
            ]);
        } catch (Exception $e) {
            Response::error('Sync grades gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Sync grades for all active mappings in one backend action
     * Route: POST /api/admin/google-classroom/sync-all-grades
     * Middleware: auth, admin
     */
    public function syncAllGrades(): void
    {
        $this->requireAuth('admin');
        $this->validateCsrf();

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error(
                'Google Classroom access token invalid, silakan autentikasi ulang',
                403,
            );
            return;
        }

        try {
            $pdo = $this->settingsModel->getPdo();
            $userId = $_SESSION['user']['id'] ?? 0;
            $syncService = new GoogleClassroomSyncService($pdo, $userId);
            $api = new GoogleClassroomAPI($accessToken);

            $scopeCheck = $api->hasRequiredScopes([
                'https://www.googleapis.com/auth/classroom.coursework.students',
            ]);
            if (!$scopeCheck['ok']) {
                Response::error(
                    'Token Google Classroom belum memiliki scope grade passback. '
                        . 'Lakukan Otorisasi Ulang (Update Izin). Missing scope: '
                        . implode(', ', $scopeCheck['missing']),,
                    403
                );
                return;
            }

            $syncService->setApi($api);
            $result = $syncService->syncAllGrades();

            if (empty($result['success'])) {
                Response::error($result['message'] ?? 'Sinkronisasi semua nilai gagal', 422);
                return;
            }

            $gradesSynced = (int)($result['grades_synced'] ?? 0);
            $gradesSkipped = (int)($result['grades_skipped'] ?? 0);
            $errorCount = is_array($result['errors'] ?? null) ? count($result['errors']) : 0;
            if ($errorCount > 0 && $gradesSkipped > 0) {
                $message = 'Sinkronisasi semua nilai selesai dengan ' . $errorCount . 'kendala ('
                    . $gradesSynced . 'nilai berhasil dipush, ' . $gradesSkipped . 'submission '
                    . 'dilewati)';
            } elseif ($errorCount > 0) {
                $message = 'Sinkronisasi semua nilai selesai dengan ' . $errorCount . 'kendala ('
                    . $gradesSynced . 'nilai berhasil dipush)';
            } elseif ($gradesSkipped > 0) {
                $message = 'Sinkronisasi semua nilai selesai (' . $gradesSynced . 'nilai berhasil '
                    . 'dipush, ' . $gradesSkipped . 'submission dilewati karena belum ada nilai '
                    . 'lokal)';
            } else {
                $message = 'Sinkronisasi semua nilai selesai (' . $gradesSynced . 'nilai berhasil '
                    . 'dipush)';
            }

            Response::json([
                'success' => true,
                'message' => $message,
                'data' => $result,
            ]);
        } catch (Exception $e) {
            Response::error('Sinkronisasi semua nilai gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Push published materi (tugas/kuis) to Google Classroom as coursework
     * Route: POST /api/admin/google-classroom/sync-materials/{id}
     * Middleware: auth, admin
     */
    public function syncMaterials(int $mappingId): void
    {
        $this->requireAuth('admin');

        $mapping = $this->mappingModel->getById($mappingId);
        if (!$mapping) {
            Response::error('Mapping tidak ditemukan', 404);
            return;
        }

        $this->validateCsrf();

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error(
                'Google Classroom access token invalid, silakan autentikasi ulang',
                403,
            );
            return;
        }

        try {
            $pdo         = $this->settingsModel->getPdo();
            $userId      = $_SESSION['user']['id'] ?? 0;
            $syncService = new GoogleClassroomSyncService($pdo, $userId);
            $syncService->setApi(new GoogleClassroomAPI($accessToken));

            $result = $syncService->syncMaterials($mapping);

            Response::json([
                'success' => true,
                'message' => "{$result['pushed']} materi berhasil dipush ke Google Classroom",
                'data'    => $result,
            ]);
        } catch (Exception $e) {
            Response::error('Sync materials gagal: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Push published materi for all active mappings in one backend action
     * Route: POST /api/admin/google-classroom/sync-all-materials
     * Middleware: auth, admin
     */
    public function syncAllMaterials(): void
    {
        $this->requireAuth('admin');
        $this->validateCsrf();

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error(
                'Google Classroom access token invalid, silakan autentikasi ulang',
                403,
            );
            return;
        }

        try {
            $mappings = $this->mappingModel->getAllSynced();
            if (empty($mappings)) {
                Response::json([
                    'success' => true,
                    'message' => 'Tidak ada pemetaan untuk sinkronisasi materi',
                    'data' => [
                        'mappings_processed' => 0,
                        'pushed' => 0,
                        'errors' => [],
                    ],
                ]);
                return;
            }

            $pdo = $this->settingsModel->getPdo();
            $userId = $_SESSION['user']['id'] ?? 0;
            $syncService = new GoogleClassroomSyncService($pdo, $userId);
            $syncService->setApi(new GoogleClassroomAPI($accessToken));

            $totalPushed = 0;
            $errors = [];

            foreach ($mappings as $mapping) {
                try {
                    $result = $syncService->syncMaterials($mapping);
                    $totalPushed += (int)($result['pushed'] ?? 0);
                    if (!empty($result['errors']) && is_array($result['errors'])) {
                        $kelasName = $mapping['kelas_name'] ?? ('Kelas #'
                            . ($mapping['kelas_id'] ?? '?'));
                        foreach ($result['errors'] as $errorMessage) {
                            $errors[] = "Kelas {$kelasName}: {$errorMessage}";
                        }
                    }
                } catch (Exception $e) {
                    $kelasName = $mapping['kelas_name'] ?? ('Kelas #'
                        . ($mapping['kelas_id'] ?? '?'));
                    $errors[] = "Kelas {$kelasName}: " . $e->getMessage();
                }
            }

            $errorCount = count($errors);
            $message = $errorCount > 0
                ? 'Sinkronisasi semua materi selesai dengan ' . $errorCount . 'kendala ('
                    . $totalPushed . 'materi dipush)'
                : "Sinkronisasi semua materi selesai ({$totalPushed} materi dipush)";

            Response::json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'mappings_processed' => count($mappings),
                    'pushed' => $totalPushed,
                    'errors' => $errors,
                ],
            ]);
        } catch (Exception $e) {
            Response::error('Sinkronisasi semua materi gagal: ' . $e->getMessage(), 500);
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
            $err     = $api->getLastError();
            $errBody = json_decode($err['body'] ?? '{}', true);
            $errMsg  = $errBody['error']['message'] ?? '';

            if (
                $err['http_code'] === 403
                && stripos($errMsg, 'insufficient authentication scopes') !== false
            ) {
                Response::json([
                    'success'      => false,
                    'needs_reauth' => true,
                    'auth_url'     => $this->getAuthorizationUrl(),
                    'message'      => 'Token Google Classroom tidak memiliki izin menulis. ' .
                        . 'Anda akan diarahkan ulang ke Google untuk memberikan ' .
                        . 'izin...',
                ], 403);
            } elseif ($err['http_code'] === 403) {
                Response::error(
                    'Akses ditolak Google: ' . ($errMsg ?: 'Pastikan akun Google Anda ' .
                        . 'terdaftar sebagai Teacher di ' .
                        . 'Google Classroom.'),
                    403
                );
            } else {
                Response::error(
                    'Gagal membuat kelas di Google Classroom'
                        . ($errMsg ? ': '
                        . $errMsg : '. Cek log server untuk detail.'),
                    500
                );
            }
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

            // Restore soft-deleted slot if needed, otherwise INSERT.
            $deletedByKelas = $this->mappingModel->findAnyByKelasId($kelasId);
            $deletedByGc    = $this->mappingModel->findAnyByGcId($course['id']);

            if ($deletedByKelas && !empty($deletedByKelas['deleted_at'])) {
                if (
                    $deletedByGc
                    && !empty($deletedByGc['deleted_at'])
                    && $deletedByGc['id'] !== $deletedByKelas['id']
                ) {
                    $this->mappingModel->freeDeletedGcSlot($deletedByGc['id']);
                }
                $this->mappingModel->restoreMapping($deletedByKelas['id'], $kelasId, $course['id']);
                $mappingId = $deletedByKelas['id'];
            } elseif ($deletedByGc && !empty($deletedByGc['deleted_at'])) {
                $this->mappingModel->restoreMapping($deletedByGc['id'], $kelasId, $course['id']);
                $mappingId = $deletedByGc['id'];
            } else {
                try {
                    $mappingId = $this->mappingModel->createMapping([
                        'kelas_id'            => $kelasId,
                        'google_classroom_id' => $course['id'],
                        'sync_status'         => 'pending',
                    ]);
                } catch (\PDOException $e) {
                    if ($e->getCode() === '23000') {
                        Response::error('Pemetaan ini sudah ada (duplicate entry)', 409);
                    } else {
                        Response::error('Gagal menyimpan pemetaan ke database', 500);
                    }
                    return;
                }
            }

            $responseData['mapping_id'] = $mappingId;
        }

        Response::json([
            'success' => true,
            'message' => 'Kelas Google Classroom berhasil dibuat'
                . ($kelasId ? ' dan dipetakan' : ''),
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
     * Get enrollment codes for all mapped classes from Google Classroom API
     * Route: GET /api/admin/google-classroom/enrollment-codes
     * Middleware: auth, admin
     */
    public function getEnrollmentCodes(): void
    {
        $this->requireAuth('admin');

        $settings = $this->settingsModel->getCurrent();
        if (!$settings || !$this->settingsModel->isEnabled()) {
            Response::error('Google Classroom belum dikonfigurasi', 403);
            return;
        }

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            Response::error(
                'Google Classroom access token tidak valid. Silakan otorisasi ulang.',
                403,
            );
            return;
        }

        $api      = new GoogleClassroomAPI($accessToken);
        $mappings = $this->mappingModel->getAllSynced();
        $result   = [];

        foreach ($mappings as $m) {
            $gcId  = $m['google_classroom_id'] ?? '';
            if (!$gcId) {
                continue;
            }

            $course = $api->getCourse($gcId);
            $result[] = [
                'mapping_id'          => $m['id'],
                'kelas_name'          => $m['kelas_name'] ?? 'Kelas ' . $m['kelas_id'],
                'google_classroom_id' => $gcId,
                'gc_course_name'      => $course['name'] ?? '-',
                'enrollment_code'     => $course['enrollmentCode'] ?? null,
                'alternate_link'      => $course['alternateLink'] ?? null,
                'student_count'       => $course['numberOfStudents'] ?? null,
            ];
        }

        Response::json([
            'success' => true,
            'data'    => $result,
            'total'   => count($result),
        ]);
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
