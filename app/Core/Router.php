<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Router — Core Routing System
 * ═══════════════════════════════════════════════════════════════════════════
 * Handle request routing dengan support:
 * - Dynamic parameter ({id}, {slug})
 * - Middleware (auth, role)
 * - REST methods (GET, POST, PUT, DELETE, PATCH)
 *
 * ZERO QUERY di file ini — hanya routing logic.
 * ═══════════════════════════════════════════════════════════════════════════
 */

class Router
{
    /**
     * Daftar routes yang terdaftar
     * Format: ['method' => 'GET', 'path' => '/user/{id}', 'controller' => 'UserController',
     * 'action' => 'show', 'middleware' => []]
     */
    private static array $routes = [];

    /**
     * Register route baru
     *
     * @param string $method HTTP Method (GET, POST, PUT, DELETE, PATCH)
     * @param string $path URL path dengan optional dynamic parameter (/user/{id})
     * @param string $controller Nama controller class (tanpa namespace)
     * @param string $action Method di controller yang akan dipanggil
     * @param array $middleware Array middleware yang akan dijalankan sebelum controller
     *
     * @return void
     */
    public static function add(
        string $method,
        string $path,
        string $controller,
        string $action,
        array $middleware = [],
    ): void
    {
        self::$routes[] = [
            'method'     => strtoupper($method),
            'path'       => $path,
            'controller' => $controller,
            'action'     => $action,
            'middleware' => $middleware,
        ];
    }

    /**
     * Dispatch request ke controller yang sesuai
     *
     * @param string $url URL dari query string ($_GET['url'])
     *
     * @return void
     */
    public static function dispatch(string $url): void
    {
        // Normalize URL: strip query string, trailing slash
        $url = parse_url($url, PHP_URL_PATH) ?? '/';
        $url = '/' . trim($url, '/');
        if ($url !== '/') {
            $url = rtrim($url, '/');
        }

        // Get HTTP method (support method override via _method field)
        $method = $_SERVER['REQUEST_METHOD'];
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        // Loop semua routes untuk menemukan yang cocok
        foreach (self::$routes as $route) {
            // Skip jika method tidak cocok
            if ($route['method'] !== $method) {
                continue;
            }

            // Convert route pattern ke regex
            // {id} → ([0-9]+)
            // {slug} → ([a-z0-9-]+)
            // {siswa_id}, {guru_id}, {kelas_id}, {user_id}, etc → ([0-9]+)
            // {any} → ([^/]+)
            $pattern = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', function ($matches) {
                $paramName = $matches[1];
                if ($paramName === 'id' || strpos($paramName, '_id') !== false) {
                    return '([0-9]+)';
                } elseif ($paramName === 'slug') {
                    return '([a-z0-9-]+)';
                } else {
                    return '([^/]+)';
                }
            }, $route['path']);

            // Escape forward slash untuk regex
            $pattern = '#^' . $pattern . '$#';

            // Cek apakah URL cocok dengan pattern
            if (preg_match($pattern, $url, $matches)) {
                // Ambil parameter dari URL (exclude full match di index 0)
                $params = array_slice($matches, 1);

                // Jalankan middleware
                self::runMiddleware($route['middleware']);

                // Instantiate controller
                $controllerClass = $route['controller'];
                if (!class_exists($controllerClass)) {
                    throw new Exception("Controller '{$controllerClass}' tidak ditemukan.");
                }

                $controller = new $controllerClass();
                $action = $route['action'];

                // Cek method exist
                if (!method_exists($controller, $action)) {
                    throw new Exception(
                        "Method '{$action}' tidak ditemukan di controller '{$controllerClass}'."
                    );
                }

                // Panggil controller method dengan parameter
                call_user_func_array([$controller, $action], $params);

                return; // Route found, stop
            }
        }

        // Tidak ada route yang cocok
        self::notFound();
    }

    /**
     * Jalankan middleware secara berurutan
     *
     * @param array $middlewares Array middleware names
     *
     * @return void
     */
    private static function runMiddleware(array $middlewares): void
    {
        foreach ($middlewares as $middleware) {
            // Guest middleware (redirect jika sudah login)
            if ($middleware === 'guest') {
                if (isset($_SESSION['user_id'])) {
                    // SMART HOST DETECTION: use urlCurrent() instead of url()
                    header('Location: ' . urlCurrent('/dashboard'));
                    exit;
                }
                continue;
            }

            // Auth middleware
            if ($middleware === 'auth') {
                $authMiddleware = new AuthMiddleware();
                $authMiddleware->handle();
                continue;
            }

            // Role middleware: role:admin, role:guru, role:admin,guru
            if (str_starts_with($middleware, 'role:')) {
                $rolesString = substr($middleware, 5); // ambil setelah "role:"
                $roles = array_map('trim', explode(',', $rolesString));
                $roleMiddleware = new RoleMiddleware(...$roles);
                $roleMiddleware->handle();
                continue;
            }

            // Custom middleware lain (jika ada)
            $middlewareClass = ucfirst($middleware) . 'Middleware';
            if (class_exists($middlewareClass)) {
                $instance = new $middlewareClass();
                if (method_exists($instance, 'handle')) {
                    $instance->handle();
                }
            }
        }
    }

    /**
     * Handle 404 Not Found
     *
     * @return void
     */
    private static function notFound(): void
    {
        http_response_code(404);

        // Jika request ke API, return JSON
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        if (str_starts_with($requestUri, '/api/')) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Endpoint tidak ditemukan.',
                'code'    => 404,
            ]);
            exit;
        }

        // Tampilkan halaman 404
        $viewPath = APP_PATH . '/Views/errors/404.php';
        if (file_exists($viewPath)) {
            require_once $viewPath;
        } else {
            echo '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px;
            background: #f5f5f5; }
        h1 { font-size: 72px; margin: 0; color: #333; }
        p { font-size: 18px; color: #666; }
        a { color: #007bff; text-decoration: none; }
    </style>
</head>
<body>
    <h1>404</h1>
    <p>Halaman yang Anda cari tidak ditemukan.</p>
    <a href="' . url('/dashboard') . '">← Kembali ke Dashboard</a>
</body>
</html>';
        }
        exit;
    }

    /**
     * Get all registered routes (untuk debugging)
     *
     * @return array
     */
    public static function getRoutes(): array
    {
        return self::$routes;
    }
}
