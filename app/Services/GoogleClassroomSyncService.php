<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * GoogleClassroomSyncService — Roster & Grade Sync Orchestration
 * ═══════════════════════════════════════════════════════════════════════════
 * Handle automatic syncing of students, teachers, and grades
 * between Google Classroom and local database
 * ═══════════════════════════════════════════════════════════════════════════
*/

class GoogleClassroomSyncService
{
    private PDO $pdo;
    private GoogleClassroomSettingsModel $settingsModel;
    private GoogleClassroomMappingModel $mappingModel;
    private GoogleClassroomAPI $api;
    private int $userId;

    public function __construct(PDO $pdo, int $userId = 0)
    {
        $this->pdo = $pdo;
        $this->userId = $userId ?? ($_SESSION['user']['id'] ?? 0);
        $this->settingsModel = new GoogleClassroomSettingsModel();
        $this->mappingModel = new GoogleClassroomMappingModel();
    }

    /**
     * Set API instance (for dependency injection)
     */
    public function setApi(GoogleClassroomAPI $api): void
    {
        $this->api = $api;
    }

    /**
     * Sync roster for all mapped classes
     * @return array Results with sync statistics
     */
    public function syncAllRosters(): array
    {
        $settings = $this->settingsModel->getCurrent();
        if (!$settings || !$this->settingsModel->isEnabled()) {
            return ['success' => false, 'message' => 'Google Classroom not enabled'];
        }

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            return ['success' => false, 'message' => 'Invalid access token'];
        }

        $this->api = new GoogleClassroomAPI($accessToken);
        $mappings = $this->mappingModel->getPendingSync();

        $totalStudents = 0;
        $totalTeachers = 0;
        $errors = [];

        foreach ($mappings as $mapping) {
            try {
                $result = $this->syncRosterForMapping($mapping);
                $totalStudents += $result['students'] ?? 0;
                $totalTeachers += $result['teachers'] ?? 0;
            } catch (Exception $e) {
                $errors[] = "Kelas {$mapping['kelas_name']}: " . $e->getMessage();
            }
        }

        // Log sync activity
        $this->logSyncActivity('roster_sync', [
            'students_synced' => $totalStudents,
            'teachers_synced' => $totalTeachers,
            'errors' => count($errors)
        ]);

        return [
            'success' => true,
            'students_synced' => $totalStudents,
            'teachers_synced' => $totalTeachers,
            'errors' => $errors
        ];
    }

    /**
     * Sync roster for specific mapping
     * @return array Results for this mapping
     */
    public function syncRosterForMapping(array $mapping): array
    {
        $courseId = $mapping['google_classroom_id'];
        $kelasId = $mapping['kelas_id'];

        // Get students from Google Classroom
        $getStudents = $this->api->listStudents($courseId);
        $syncedStudents = 0;

        if ($getStudents && isset($getStudents['students'])) {
            foreach ($getStudents['students'] as $gStudent) {
                if ($this->syncStudent($gStudent, $kelasId)) {
                    $syncedStudents++;
                }
            }
        }

        // Get teachers from Google Classroom
        $getTeachers = $this->api->listTeachers($courseId);
        $syncedTeachers = 0;

        if ($getTeachers && isset($getTeachers['teachers'])) {
            foreach ($getTeachers['teachers'] as $gTeacher) {
                if ($this->syncTeacher($gTeacher, $kelasId)) {
                    $syncedTeachers++;
                }
            }
        }

        // Update mapping status
        $this->mappingModel->updateSyncStatus($mapping['id'], 'synced');

        return [
            'students' => $syncedStudents,
            'teachers' => $syncedTeachers,
            'mapping_id' => $mapping['id']
        ];
    }

    /**
     * Sync individual student from Google Classroom to local database
     * @param array $gStudent Google Classroom student object
     * @param int $kelasId Local class ID
     * @return bool Success
     */
    private function syncStudent(array $gStudent, int $kelasId): bool
    {
        try {
            $googleStudentId = $gStudent['userId'] ?? null;
            $email = $gStudent['profile']['emailAddress'] ?? null;

            if (!$googleStudentId || !$email) {
                return false;
            }

            // Check if student already mapped
            $stmt = $this->pdo->prepare("
                SELECT * FROM google_classroom_students
                WHERE google_student_id = ? AND kelas_id = ?
            ");
            $stmt->execute([$googleStudentId, $kelasId]);
            $existing = $stmt->fetch();

            if ($existing) {
                return true; // Already mapped
            }

            // Try to find local student by email
            $siswaStmt = $this->pdo->prepare("
                SELECT id FROM siswa 
                WHERE email = ? AND deleted_at IS NULL
                LIMIT 1
            ");
            $siswaStmt->execute([$email]);
            $siswa = $siswaStmt->fetch();

            if (!$siswa) {
                return false; // Student not found locally
            }

            // Create mapping
            $insertStmt = $this->pdo->prepare("
                INSERT INTO google_classroom_students 
                (kelas_id, siswa_id, google_student_id, google_email, sync_status, synced_at)
                VALUES (?, ?, ?, ?, 'synced', NOW())
            ");

            return $insertStmt->execute([
                $kelasId,
                $siswa['id'],
                $googleStudentId,
                $email
            ]);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Sync individual teacher from Google Classroom to local database
     * @param array $gTeacher Google Classroom teacher object
     * @param int $kelasId Local class ID
     * @return bool Success
     */
    private function syncTeacher(array $gTeacher, int $kelasId): bool
    {
        try {
            $googleTeacherId = $gTeacher['userId'] ?? null;
            $email = $gTeacher['profile']['emailAddress'] ?? null;

            if (!$googleTeacherId || !$email) {
                return false;
            }

            // Check if teacher already mapped
            $stmt = $this->pdo->prepare("
                SELECT * FROM google_classroom_teachers
                WHERE google_teacher_id = ? AND kelas_id = ?
            ");
            $stmt->execute([$googleTeacherId, $kelasId]);
            $existing = $stmt->fetch();

            if ($existing) {
                return true; // Already mapped
            }

            // Try to find local teacher by email
            $guruStmt = $this->pdo->prepare("
                SELECT id FROM guru 
                WHERE email = ? AND deleted_at IS NULL
                LIMIT 1
            ");
            $guruStmt->execute([$email]);
            $guru = $guruStmt->fetch();

            if (!$guru) {
                return false; // Teacher not found locally
            }

            // Create mapping
            $insertStmt = $this->pdo->prepare("
                INSERT INTO google_classroom_teachers 
                (kelas_id, guru_id, google_teacher_id, google_email, sync_status, synced_at)
                VALUES (?, ?, ?, ?, 'synced', NOW())
            ");

            return $insertStmt->execute([
                $kelasId,
                $guru['id'],
                $googleTeacherId,
                $email
            ]);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Sync grades from local system to Google Classroom
     * @return array Results with grade sync statistics
     */
    public function syncAllGrades(): array
    {
        $settings = $this->settingsModel->getCurrent();
        if (!$settings || !$this->settingsModel->isEnabled()) {
            return ['success' => false, 'message' => 'Google Classroom not enabled'];
        }

        $accessToken = $this->settingsModel->getValidAccessToken();
        if (!$accessToken) {
            return ['success' => false, 'message' => 'Invalid access token'];
        }

        $this->api = new GoogleClassroomAPI($accessToken);
        $mappings = $this->mappingModel->getAllSynced();

        $totalGradesSynced = 0;
        $errors = [];

        foreach ($mappings as $mapping) {
            try {
                $result = $this->syncGradesForMapping($mapping);
                $totalGradesSynced += $result['grades_synced'] ?? 0;
            } catch (Exception $e) {
                $errors[] = "Kelas {$mapping['kelas_name']}: " . $e->getMessage();
            }
        }

        // Log sync activity
        $this->logSyncActivity('grades_sync', [
            'grades_synced' => $totalGradesSynced,
            'errors' => count($errors)
        ]);

        return [
            'success' => true,
            'grades_synced' => $totalGradesSynced,
            'errors' => $errors
        ];
    }

    /**
     * Sync grades for specific mapping
     * @return array Results for this mapping
     */
    public function syncGradesForMapping(array $mapping): array
    {
        $courseId = $mapping['google_classroom_id'];
        $kelasId = $mapping['kelas_id'];

        $courseWorks = $this->api->listCoursework($courseId);
        $gradesSynced = 0;

        if (!$courseWorks || !isset($courseWorks['courseWork'])) {
            return ['grades_synced' => 0];
        }

        foreach ($courseWorks['courseWork'] as $coursework) {
            $submissions = $this->api->listSubmissions($courseId, $coursework['id']);

            if (!$submissions || !isset($submissions['studentSubmissions'])) {
                continue;
            }

            foreach ($submissions['studentSubmissions'] as $submission) {
                // TODO: Get grade from local database and push to Google
                // This requires mapping submission to local nilai record
                // Sample implementation below:
                // if ($this->syncGradeToGoogle($submission, $coursework, $kelasId)) {
                //     $gradesSynced++;
                // }
            }
        }

        return ['grades_synced' => $gradesSynced];
    }

    /**
     * Push single grade to Google Classroom
     * @param array $submission Google submission data
     * @param array $coursework Google coursework data
     * @param int $kelasId Local class ID
     * @return bool Success
     */
    private function syncGradeToGoogle(array $submission, array $coursework, int $kelasId): bool
    {
        try {
            $studentId = $submission['userId'] ?? null;
            $submissionId = $submission['id'] ?? null;

            if (!$studentId || !$submissionId) {
                return false;
            }

            // TODO: Find corresponding local student and grade

            // Get local student
            $stmt = $this->pdo->prepare("
                SELECT gcs.siswa_id 
                FROM google_classroom_students gcs
                WHERE gcs.google_student_id = ? AND gcs.kelas_id = ?
            ");
            $stmt->execute([$studentId, $kelasId]);
            $mapping = $stmt->fetch();

            if (!$mapping) {
                return false; // Student not mapped locally
            }

            // TODO: Get grade from local nilai table
            // $grade = $this->getLocalGrade($mapping['siswa_id'], ...);
            // if (! $grade) return false;

            // Push to Google
            // $result = $this->api->gradeSubmission(
            //     $courseId,
            //     $coursework['id'],
            //     $submissionId,
            //     ['grade' => $grade]
            // );

            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Log sync activity for audit trail
     */
    private function logSyncActivity(string $type, array $data): bool
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO google_classroom_sync_logs 
                (sync_type, sync_data, synced_by, synced_at)
                VALUES (?, ?, ?, NOW())
            ");

            return $stmt->execute([
                $type,
                json_encode($data),
                $this->userId
            ]);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Get sync statistics
     */
    public function getSyncStats(): array
    {
        try {
            // Get last sync time
            $stmt = $this->pdo->prepare("
                SELECT MAX(synced_at) as last_sync_at 
                FROM google_classroom_sync_logs
            ");
            $stmt->execute();
            $lastSync = $stmt->fetch();

            // Get sync counts
            $stmtStudents = $this->pdo->query("
                SELECT COUNT(*) as total FROM google_classroom_students WHERE deleted_at IS NULL
            ");
            $studentsCount = $stmtStudents->fetch();

            $stmtTeachers = $this->pdo->query("
                SELECT COUNT(*) as total FROM google_classroom_teachers WHERE deleted_at IS NULL
            ");
            $teachersCount = $stmtTeachers->fetch();

            // Get mapping stats
            $stmtMappings = $this->pdo->query("
                SELECT COUNT(*) as total, 
                       SUM(CASE WHEN sync_status = 'synced' THEN 1 ELSE 0 END) as synced
                FROM google_classroom_mapping WHERE deleted_at IS NULL
            ");
            $mappingStats = $stmtMappings->fetch();

            return [
                'last_sync_at' => $lastSync['last_sync_at'] ?? null,
                'total_students_synced' => (int)($studentsCount['total'] ?? 0),
                'total_teachers_synced' => (int)($teachersCount['total'] ?? 0),
                'total_mappings' => (int)($mappingStats['total'] ?? 0),
                'mappings_synced' => (int)($mappingStats['synced'] ?? 0)
            ];
        } catch (Exception $e) {
            return [
                'error' => $e->getMessage(),
                'last_sync_at' => null,
                'total_students_synced' => 0,
                'total_teachers_synced' => 0,
                'total_mappings' => 0,
                'mappings_synced' => 0
            ];
        }
    }
}
