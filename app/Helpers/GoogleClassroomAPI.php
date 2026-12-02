<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * GoogleClassroomAPI — Google Classroom API Wrapper
 * ═══════════════════════════════════════════════════════════════════════════
 * Make API calls to Google Classroom for roster sync and grade passback
 * ═══════════════════════════════════════════════════════════════════════════
*/

class GoogleClassroomAPI
{
    private string $accessToken;
    private static string $apiEndpoint = 'https://classroom.googleapis.com/v1';

    /**
 * Last raw error from the API (HTTP code + body)
*/
    private array $lastError = ['http_code' => 0, 'body' => ''];

    public function __construct(string $accessToken)
    {
        $this->accessToken = $accessToken;
    }

    /**
     * Get list of courses (classrooms)
     */
    public function listCourses(?string $pageToken = null): ?array
    {
        $params = ['pageSize' => 100];
        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }

        $url = self::$apiEndpoint . '/courses?' . http_build_query($params);
        return $this->apiRequest('GET', $url);
    }

    /**
     * Get course details
     */
    public function getCourse(string $courseId): ?array
    {
        $url = self::$apiEndpoint . "/courses/$courseId";
        return $this->apiRequest('GET', $url);
    }

    /**
     * Get students in a course
     */
    public function listStudents(string $courseId, ?string $pageToken = null): ?array
    {
        $params = ['pageSize' => 100];
        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }

        $url = self::$apiEndpoint . "/courses/$courseId/students?" . http_build_query($params);
        return $this->apiRequest('GET', $url);
    }

    /**
     * Get individual student details (includes email address)
     */
    public function getStudent(string $courseId, string $userId): ?array
    {
        $url = self::$apiEndpoint . "/courses/$courseId/students/$userId";
        return $this->apiRequest('GET', $url);
    }

    /**
     * Get teachers in a course
     */
    public function listTeachers(string $courseId, ?string $pageToken = null): ?array
    {
        $params = ['pageSize' => 100];
        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }

        $url = self::$apiEndpoint . "/courses/$courseId/teachers?" . http_build_query($params);
        return $this->apiRequest('GET', $url);
    }

    /**
     * Get individual teacher details (includes email address)
     */
    public function getTeacher(string $courseId, string $userId): ?array
    {
        $url = self::$apiEndpoint . "/courses/$courseId/teachers/$userId";
        return $this->apiRequest('GET', $url);
    }

    /**
     * Add (invite/enroll) a student to a course by email or user ID.
     */
    public function addStudentToCourse(string $courseId, string $userId): ?array
    {
        $url = self::$apiEndpoint . "/courses/$courseId/students";
        return $this->apiRequest('POST', $url, ['userId' => $userId]);
    }

    /**
     * Add (invite/enroll) a teacher to a course by email or user ID.
     */
    public function addTeacherToCourse(string $courseId, string $userId): ?array
    {
        $url = self::$apiEndpoint . "/courses/$courseId/teachers";
        return $this->apiRequest('POST', $url, ['userId' => $userId]);
    }

    /**
     * Get all coursework (assignments) in a course
     */
    public function listCoursework(string $courseId, ?string $pageToken = null): ?array
    {
        $params = [
            'pageSize' => 100,
            'courseStates' => 'PUBLISHED,DRAFT'
        ];
        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }

        $url = self::$apiEndpoint . "/courses/$courseId/courseWork?" . http_build_query($params);
        return $this->apiRequest('GET', $url);
    }

    /**
     * Get student submissions for a coursework
     */
    public function listSubmissions(
        string $courseId,
        string $courseworkId,
        ?string $pageToken = null,
    ): ?array {
        $params = ['pageSize' => 100];
        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }

        $url = self::$apiEndpoint
            . "/courses/$courseId/courseWork/$courseworkId/studentSubmissions?"
            . http_build_query($params);
        return $this->apiRequest('GET', $url);
    }

    /**
     * Update student submission grade
     */
    public function gradeSubmission(
        string $courseId,
        string $courseworkId,
        string $submissionId,
        array $gradeData,
    ): ?array {
        $url = self::$apiEndpoint
             . "/courses/$courseId/courseWork/$courseworkId/studentSubmissions/$submissionId"
             . "?updateMask=draftGrade,assignedGrade";

        $grade = (float)($gradeData['grade'] ?? 0);
        $payload = [
            'draftGrade' => $grade,
            'assignedGrade' => $grade,
        ];

        return $this->apiRequest('PATCH', $url, $payload);
    }

    /**
     * Return submission to student
     */
    public function returnSubmission(
        string $courseId,
        string $courseworkId,
        string $submissionId,
    ): ?array {
        $url = self::$apiEndpoint
            . "/courses/$courseId/courseWork/$courseworkId/studentSubmissions/$submissionId:return";
        return $this->apiRequest('POST', $url, []);
    }

    /**
     * Create a new course (classroom) on Google Classroom
     *
     * @param array $courseData {name, section?, description?, room?, ownerId?}
     *
     * @return array|null  Full Course resource returned by API, or null on failure
     */
    public function createCourse(array $courseData): ?array
    {
        $url = self::$apiEndpoint . '/courses';

        $payload = [
            'name'    => $courseData['name'],
            'ownerId' => $courseData['ownerId'] ?? 'me',
            'courseState' => 'ACTIVE',
        ];

        if (!empty($courseData['section'])) {
            $payload['section'] = $courseData['section'];
        }
        if (!empty($courseData['description'])) {
            $payload['description'] = $courseData['description'];
        }
        if (!empty($courseData['room'])) {
            $payload['room'] = $courseData['room'];
        }

        return $this->apiRequest('POST', $url, $payload);
    }

    /**
     * Create new coursework (assignment)
     */
    public function createCoursework(string $courseId, array $courseworkData): ?array
    {
        $url = self::$apiEndpoint . "/courses/$courseId/courseWork";

        $payload = [
            'title' => $courseworkData['title'],
            'description' => $courseworkData['description'] ?? '',
            'workType' => $courseworkData['workType'] ?? 'ASSIGNMENT',
            'state' => $courseworkData['state'] ?? 'PUBLISHED',
            'maxPoints' => $courseworkData['max_points'] ?? 100
        ];

        if ($courseworkData['due_date'] ?? null) {
            [$year, $month, $day] = explode('-', $courseworkData['due_date']);
            $payload['dueDate'] = [
                'year' => (int)$year,
                'month' => (int)$month,
                'day' => (int)$day
            ];

            // Google Classroom requires dueTime when dueDate is set.
            $dueTime = $courseworkData['due_time'] ?? ['hours' => 23, 'minutes' => 59];
            $payload['dueTime'] = [
                'hours' => (int)($dueTime['hours'] ?? 23),
                'minutes' => (int)($dueTime['minutes'] ?? 59),
            ];
        }

        return $this->apiRequest('POST', $url, $payload);
    }

    /**
     * Make API request with authentication
     */
    private function apiRequest(string $method, string $url, ?array $payload = null): ?array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        // Add authorization header
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->accessToken,
            'Content-Type: application/json'
        ]);

        // Add payload for POST/PATCH
        if ($payload && ($method === 'POST' || $method === 'PATCH')) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        // Connection configuration for stability
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);           // Increase timeout to 60s
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);    // Connection timeout 10s
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_TCP_KEEPALIVE, 1);      // Enable TCP keepalive
        curl_setopt($ch, CURLOPT_TCP_KEEPIDLE, 120);     // Keepalive after 120s
        curl_setopt($ch, CURLOPT_NOSIGNAL, 1);           // Avoid signal handlers

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return json_decode($response, true);
        }

        $this->lastError = ['http_code' => $httpCode, 'body' => (string)$response];
                error_log(
                    "Google Classroom API Error: HTTP $httpCode - $curlError - " . substr(
                        $response ?? '',
                        0,
                        200
                    ),
                );
        return null;
    }

    /**
     * Return details of the last failed API request
     *
     * @return array{http_code: int, body: string}
     */
    public function getLastError(): array
    {
        return $this->lastError;
    }

    /**
     * Get parsed status from last error body (if available).
     */
    public function getLastErrorStatus(): string
    {
        $decoded = json_decode($this->lastError['body'] ?? '', true);
        return (string)($decoded['error']['status'] ?? '');
    }

    /**
     * Get parsed human-readable message from last error body (if available).
     */
    public function getLastErrorMessage(): string
    {
        $decoded = json_decode($this->lastError['body'] ?? '', true);
        return (string)($decoded['error']['message'] ?? 'Unknown Google Classroom API error');
    }

    /**
     * Return OAuth scopes currently attached to access token.
     *
     * @return string[]
     */
    public function getAccessTokenScopes(): array
    {
        $url = 'https://www.googleapis.com/oauth2/v1/tokeninfo?access_token='
            . urlencode($this->accessToken);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode < 200 || $httpCode >= 300 || !$response) {
            return [];
        }

        $decoded = json_decode($response, true);
        $scopeString = (string)($decoded['scope'] ?? '');
        if ($scopeString === '') {
            return [];
        }

        return array_values(array_filter(explode(' ', $scopeString)));
    }

    /**
     * Check whether current access token has all required scopes.
     *
     * @param string[] $requiredScopes
     *
     * @return array{ok: bool, missing: array}
     */
    public function hasRequiredScopes(array $requiredScopes): array
    {
        $granted = $this->getAccessTokenScopes();
        $missing = [];

        foreach ($requiredScopes as $scope) {
            if (!in_array($scope, $granted, true)) {
                $missing[] = $scope;
            }
        }

        return [
            'ok' => count($missing) === 0,
            'missing' => $missing,
        ];
    }
}
