<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Controller — Abstract Base Class untuk Semua Controller
 * ═══════════════════════════════════════════════════════════════════════════
 * Menyediakan helper methods untuk:
 * - Render view dengan layout
 * - JSON response untuk API
 * - Redirect
 * - Request input handling
 * - CSRF validation
 * - Auth helpers
 * ═══════════════════════════════════════════════════════════════════════════
 */
abstract class Controller
{
    private array $jsonBody = [];
    private bool $jsonBodyParsed = false;

    /**
     * Apply middleware(s) to the controller.
     * Typically called in the constructor of child controllers.
     *
     * @param object|array $middlewares A single middleware instance or an array of them.
     *
     * @return void
     */
    protected function applyMiddleware($middlewares): void
    {
        if (!is_array($middlewares)) {
            $middlewares = [$middlewares];
        }

        foreach ($middlewares as $middleware) {
            if (is_object($middleware) && method_exists($middleware, 'handle')) {
                $middleware->handle();
            } else {
                $className = is_object($middleware) ? get_class($middleware) : 'Middleware';
                throw new Exception("{$className} harus memiliki method handle().");
            }
        }
    }

    /**
     * Parse JSON request body
     *
     * @return array
     */
    private function parseJsonBody(): array
    {
        if ($this->jsonBodyParsed) {
            return $this->jsonBody;
        }

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (strpos($contentType, 'application/json') !== false) {
            $input = file_get_contents('php://input');
            if (!empty($input)) {
                $this->jsonBody = json_decode($input, true) ?? [];
            }
        }

        $this->jsonBodyParsed = true;
        return $this->jsonBody;
    }

    /**
     * Render view dengan layout (header, content, footer)
     *
     * @param string $viewPath Path ke view file (relatif dari app/Views/), contoh: 'siswa/index'
     * @param array $data Data yang akan di-extract ke view
     * @param array $scripts Array nama file JS module yang akan di-load (tanpa .js), contoh:
     * ['siswa', 'nilai']
     *
     * @return void
     */
    protected function view(string $viewPath, array $data = [], array $scripts = []): void
    {
        // Sinkronisasi role panitia PPDB untuk user guru agar view tidak perlu query DB.
        if (isset($_SESSION['user']) && (string) ($_SESSION['user']['role'] ?? '') === 'guru') {
            $hasPpdbRole = (string) ($_SESSION['user']['ppdb_role'] ?? '') === 'panitia_ppdb';
            if (!$hasPpdbRole && !empty($_SESSION['user']['id'])) {
                try {
                    $panitiaModel = new PanitiaModel();
                    if ($panitiaModel->isPanitia((int) $_SESSION['user']['id'])) {
                        $_SESSION['user']['ppdb_role'] = 'panitia_ppdb';
                    }
                } catch (Exception $e) {
                    // Biarkan default non-panitia jika sinkronisasi gagal.
                }
            }
        }

        // Auto-detect if guru is wali kelas (for sidebar menu)
        if (!isset($data['isWaliKelas']) && isset($_SESSION['user'])) {
            $user = $_SESSION['user'];
            $data['isWaliKelas'] = false;

            if ($user['role'] === 'guru' && isset($user['id'])) {
                try {
                    $guruModel = new GuruModel();
                    $tahunAjaranModel = new TahunAjaranModel();
                    $waliKelasModel = new WaliKelasModel();

                    $guruData = $guruModel->getByUserId($user['id']);
                    if ($guruData) {
                        $tahunAktif = $tahunAjaranModel->getAktif();
                        if ($tahunAktif) {
                            $waliKelasData = $waliKelasModel->getWaliKelasForGuru(
                                $guruData['id'],
                                $tahunAktif['id'],
                            );
                            $data['isWaliKelas'] = !empty($waliKelasData);
                        }
                    }
                } catch (Exception $e) {
                    // If error occurs, default to false
                    $data['isWaliKelas'] = false;
                }
            }
        }

        // Extract data menjadi variabel
        extract($data);

        // Set $scripts untuk diakses di footer.php
        // Jangan overwrite jika sudah ada di $data
        // Load layout + view
        require_once APP_PATH . '/Views/layouts/header.php';

        $viewFile = APP_PATH . '/Views/' . $viewPath . '.php';
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            // Tampilkan halaman error jika view tidak ditemukan
            http_response_code(404);
            $this->view('errors/404', ['message' => "View file tidak ditemukan: {$viewPath}.php"]);
            return;
        }

        require_once APP_PATH . '/Views/layouts/footer.php';
    }

    /**
     * Return JSON response (untuk API endpoint)
     *
     * @param mixed $data Data yang akan di-encode ke JSON
     * @param int $status HTTP status code
     *
     * @return never
     */
    protected function json(mixed $data, int $status = 200): never
    {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Redirect ke URL lain
     * Gunakan urlCurrent() untuk smart-detect host (localhost vs IP address)
     * agar redirect tetap ke domain yang sama seperti current request.
     * Important untuk QR login: ketika HP akses via IP (192.168.0.100),
     * redirect harus ke IP juga, bukan localhost.
     *
     * @param string $path Path relatif, contoh: '/dashboard' atau 'siswa/tambah'
     *
     * @return never
     */
    protected function redirect(string $path): never
    {
        header('Location: ' . urlCurrent($path));
        exit;
    }

    /**
     * Get value dari $_POST atau JSON body
     *
     * @param string $key Key name
     * @param mixed $default Default value jika key tidak ada
     *
     * @return mixed
     */
    protected function getPost(string $key, mixed $default = null): mixed
    {
        // Cek $_POST dulu
        if (isset($_POST[$key])) {
            return $_POST[$key];
        }

        // Cek JSON body
        $jsonBody = $this->parseJsonBody();
        if (isset($jsonBody[$key])) {
            return $jsonBody[$key];
        }

        return $default;
    }

    /**
     * Get value dari $_GET (query string)
     *
     * @param string $key Key name
     * @param mixed $default Default value jika key tidak ada
     *
     * @return mixed
     */
    protected function getQuery(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Get all $_POST data (including JSON body)
     *
     * @return array
     */
    protected function getAllPost(): array
    {
        $jsonBody = $this->parseJsonBody();
        return array_merge($jsonBody, $_POST);
    }

    /**
     * Get all $_GET data
     *
     * @return array
     */
    protected function getAllQuery(): array
    {
        return $_GET;
    }

    /**
     * Cek apakah request method adalah POST
     *
     * @return bool
     */
    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /**
     * Require request method to be POST, otherwise return 405 error
     *
     * @return void
     */
    protected function requirePost(): void
    {
        if (!$this->isPost()) {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
            exit;
        }
    }

    /**
     * Cek apakah request method adalah GET
     *
     * @return bool
     */
    protected function isGet(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }

    /**
     * Cek apakah request adalah AJAX/Fetch request
     *
     * Hasil TIDAK diingat phpstan antar-panggilan (request bisa berubah),
     * sehingga panggilan berikutnya dievaluasi ulang, bukan memakai hasil
     * penyempitan dari panggilan sebelumnya.
     *
     * @phpstan-impure
     *
     * @return bool
     */
    protected function isAjaxRequest(): bool
    {
        if (function_exists('getallheaders')) {
            $headers = array_change_key_case((array) getallheaders(), CASE_LOWER);
            $requestedWith = (string) ($headers['x-requested-with'] ?? '');
        } else {
            // CLI / SAPI tanpa getallheaders — tidak pernah AJAX
            $requestedWith = '';
        }

        return strtolower(trim($requestedWith)) === 'xmlhttprequest';
    }

    /**
     * Get JSON body dari request (untuk API PUT/PATCH/DELETE)
     *
     * @return array
     */
    protected function getJsonBody(): array
    {
        $json = file_get_contents('php://input');
        return json_decode($json, true) ?? [];
    }

    /**
     * Validate CSRF token dari form
     * Throw error 403 jika token tidak valid
     *
     * @return void
     */
    protected function validateCsrf(): void
    {
        // Check POST field first, then X-CSRF-Token header (for JSON requests),
        // then try reading from php://input (JSON body)
        $token = $_POST['csrf_token'] ?? '';
        if (empty($token)) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }
        if (empty($token)) {
            $jsonInput = json_decode(file_get_contents('php://input'), true);
            $token = $jsonInput['csrf_token'] ?? '';
        }
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        error_log('Controller::validateCsrf - Checking CSRF tokens:');
        error_log(
            '- POST token: "' . substr(
                $token,
                0,
                20
            ) . '..." (length: ' . strlen($token) . ')',
        );
        error_log(
            '- SESSION token: "' . substr(
                $sessionToken,
                0,
                20
            ) . '..." (length: ' . strlen($sessionToken) . ')',
        );
        error_log('- $_POST keys: ' . implode(', ', array_keys($_POST)));
        error_log('- Session ID: ' . session_id());
        error_log('- Tokens match: ' . (hash_equals($sessionToken, $token) ? 'YES' : 'NO'));

        if (!hash_equals($sessionToken, $token)) {
            error_log('❌ CSRF VALIDATION FAILED');
            error_log('   Request: ['
                . $_SERVER['REQUEST_METHOD']
                . '] '
                . ($_SERVER['REQUEST_URI'] ?? ''));
            error_log('   Token empty: ' . (empty($token) ? 'YES' : 'NO'));
            error_log('   Session token empty: ' . (empty($sessionToken) ? 'YES' : 'NO'));
            if ($this->isAjaxRequest()) {
                Response::error('CSRF token validation failed. Please refresh and try again.', 403);
            }
            http_response_code(403);
            die('CSRF token validation failed. Request ditolak.');
        }

        error_log('✓ CSRF validation PASSED');
    }

    /**
     * Get authenticated user data dari session
     *
     * @return array|null User data atau null jika belum login
     */
    protected function authUser(): array|null
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Get authenticated user ID
     *
     * @return int|null User ID atau null jika belum login
     */
    protected function authUserId(): int|null
    {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Get authenticated user role
     *
     * @return string|null Role (admin/guru/siswa/ortu) atau null jika belum login
     */
    protected function authUserRole(): string|null
    {
        return $_SESSION['user']['role'] ?? null;
    }

    /**
     * Check if user is authenticated
     *
     * @return bool True jika user sudah login, false sebaliknya
     */
    protected function isAuthenticated(): bool
    {
        return isset($_SESSION['user']) && !empty($_SESSION['user']);
    }

    /**
     * Require authentication — redirect ke login jika belum login
     * (Biasanya sudah dihandle oleh AuthMiddleware, ini sebagai fallback)
     *
     * @return void
     */
    protected function requireAuth(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['flash_error'] = 'Silakan login terlebih dahulu.';
            $requestUri = $_SERVER['REQUEST_URI'] ?? '';
            $strippedUri = strtok($requestUri, '?');
            if (
                str_starts_with($strippedUri, '/ppdb/')
                && !str_starts_with($strippedUri, '/ppdb/logout')
                && !str_starts_with($strippedUri, '/ppdb/login')
            ) {
                $this->redirect('/ppdb/logout');
            } else {
                $this->redirect('/login');
            }
        }
    }

    /**
     * Require specific role(s) — redirect ke 403 jika role tidak sesuai
     *
     * @param string ...$roles Daftar role yang diizinkan (admin, guru, siswa, ortu)
     *
     * @return void
     */
    protected function requireRole(string ...$roles): void
    {
        $userRole = $this->authUserRole();
        $ppdbRole = $_SESSION['user']['ppdb_role'] ?? null;

        $hasAccess = in_array($userRole, $roles)
            || ($ppdbRole && in_array($ppdbRole, $roles));

        if (!$hasAccess) {
            http_response_code(403);
            $this->view('errors/403', [
                'message' => 'Anda tidak memiliki akses ke halaman ini.',
            ]);
            exit;
        }
    }

    /**
     * Set flash message ke session (untuk notifikasi setelah redirect)
     *
     * @param string $type Type: success, error, warning, info
     * @param string $message Pesan yang akan ditampilkan
     *
     * @return void
     */
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION["flash_{$type}"] = $message;
    }

    /**
     * Get flash message dari session (auto-delete setelah dibaca)
     *
     * @param string $type Type: success, error, warning, info
     *
     * @return string|null
     */
    protected function getFlash(string $type): string|null
    {
        $message = $_SESSION["flash_{$type}"] ?? null;
        unset($_SESSION["flash_{$type}"]);
        return $message;
    }

    /**
     * Upload file helper
     *
     * @param array $file File dari $_FILES
     * @param string $destination Folder tujuan upload (relatif dari STORAGE_PATH)
     * @param array $allowedTypes Array MIME types yang diizinkan
     * @param int $maxSize Max file size dalam bytes
     *
     * @return string|false Nama file yang berhasil diupload atau false jika gagal
     */
    protected function uploadFile(
        array $file,
        string $destination,
        array $allowedTypes = [],
        int $maxSize = 5242880,
    ): string|false {
        // Validasi error upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        // Validasi size
        if ($file['size'] > $maxSize) {
            return false;
        }

        // Validasi MIME type
        if (!empty($allowedTypes) && !in_array($file['type'], $allowedTypes)) {
            return false;
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '_' . time() . '.' . $extension;

        // Path tujuan
        $uploadPath = STORAGE_PATH . '/' . trim($destination, '/');
        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $targetPath = $uploadPath . '/' . $filename;

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            return $filename;
        }

        return false;
    }

    /**
     * Validasi input sederhana
     * Return array error jika ada yang tidak valid
     *
     * @param array $data Data yang akan divalidasi
     * @param array $rules Rules validasi ['field' => 'required|min:3|max:100']
     *
     * @return array Array error (kosong jika semua valid)
     */
    protected function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $ruleList = explode('|', $ruleString);
            $value = $data[$field] ?? null;

            foreach ($ruleList as $rule) {
                // Required
                if ($rule === 'required' && empty($value)) {
                    $errors[$field] = ucfirst($field) . ' wajib diisi.';
                    break;
                }

                // Min length
                if (str_starts_with($rule, 'min:')) {
                    $min = (int) substr($rule, 4);
                    if (strlen($value ?? '') < $min) {
                        $errors[$field] = ucfirst($field) . " minimal {$min} karakter.";
                        break;
                    }
                }

                // Max length
                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);
                    if (strlen($value ?? '') > $max) {
                        $errors[$field] = ucfirst($field) . " maksimal {$max} karakter.";
                        break;
                    }
                }

                // Email
                if (
                    $rule === 'email'
                    && !empty($value)
                    && !filter_var($value, FILTER_VALIDATE_EMAIL)
                ) {
                    $errors[$field] = ucfirst($field) . ' harus berupa email valid.';
                    break;
                }

                // Numeric
                if ($rule === 'numeric' && !empty($value) && !is_numeric($value)) {
                    $errors[$field] = ucfirst($field) . ' harus berupa angka.';
                    break;
                }
            }
        }

        return $errors;
    }

    /**
     * Render view dengan layout (alias untuk view())
     *
     * @param string $viewPath Path ke view file
     * @param array $data Data untuk view
     * @param array $scripts Array nama file JS module
     *
     * @return void
     */
    protected function render(string $viewPath, array $data = [], array $scripts = []): void
    {
        $this->view($viewPath, $data, $scripts);
    }

    /**
     * Return JSON error response
     *
     * @param string $message Pesan error
     * @param int $status HTTP status code (default 400)
     * @param array $errors Detail error per field (optional)
     *
     * @return void
     */
    protected function jsonError(string $message, int $status = 400, array $errors = []): void
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        $this->json($response, $status);
    }

    /**
     * Return JSON success response
     *
     * @param mixed $data Data yang akan dikirim ke client
     * @param int $status HTTP status code (default 200)
     *
     * @return void
     */
    protected function jsonSuccess(mixed $data = null, int $status = 200): void
    {
        $response = [
            'success' => true,
        ];

        if ($data !== null) {
            if (is_array($data) && isset($data['message'])) {
                $response['message'] = $data['message'];
                $response['data'] = array_diff_key($data, ['message' => null]);
            } else {
                $response['data'] = $data;
            }
        }

        $this->json($response, $status);
    }
}
