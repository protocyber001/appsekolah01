<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Response Helper — Standarisasi JSON Response untuk API
 * ═══════════════════════════════════════════════════════════════════════════
 * Format response standar:
 * Success: { "success": true, "message": "...", "data": {...} }
 * Error:   { "success": false, "message": "...", "errors": {...} }
 * ═══════════════════════════════════════════════════════════════════════════
 */

class Response
{
    /**
     * Send JSON response (basic)
     *
     * @param mixed $data Data yang akan diencode ke JSON
     * @param int $status HTTP status code
     *
     * @return never
     */
    public static function json(mixed $data, int $status = 200): never
    {
        // Bersihkan output buffer — hapus stray output (BOM, PHP notice/warning)
        // agar JSON response tetap bersih
        if (ob_get_level() > 0) {
            ob_clean();
        }

        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Success response dengan message
     *
     * @param string $message Success message
     * @param mixed $data Optional data payload
     * @param int $status HTTP status code (default: 200)
     *
     * @return never
     */
    public static function success(string $message, mixed $data = null, int $status = 200): never
    {
        $response = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        self::json($response, $status);
    }

    /**
     * Error response dengan message
     *
     * @param string $message Error message untuk user
     * @param int $status HTTP status code (default: 400)
     * @param array $errors Optional array detail error per field
     *
     * @return never
     */
    public static function error(string $message, int $status = 400, array $errors = []): never
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        self::json($response, $status);
    }

    /**
     * Paginated data response
     *
     * @param array $data Array of records
     * @param int $total Total records di database
     * @param int $page Current page
     * @param int $perPage Records per page
     *
     * @return never
     */
    public static function paginated(array $data, int $total, int $page, int $perPage): never
    {
        $lastPage = (int) ceil($total / $perPage);

        $response = [
            'success' => true,
            'data'    => $data,
            'pagination' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'total_pages'  => $lastPage,
                'last_page'    => $lastPage,
                'from'         => ($page - 1) * $perPage + 1,
                'to'           => min($page * $perPage, $total),
            ],
        ];

        self::json($response);
    }

    /**
     * 404 Not Found response
     *
     * @param string $message Custom message (default: 'Data tidak ditemukan')
     *
     * @return never
     */
    public static function notFound(string $message = 'Data tidak ditemukan'): never
    {
        self::error($message, 404);
    }

    /**
     * 401 Unauthorized response (belum login)
     *
     * @param string $message Custom message
     *
     * @return never
     */
    public static function unauthorized(
        string $message = 'Unauthorized. Silakan login terlebih dahulu.',
    ): never
    {
        self::error($message, 401);
    }

    /**
     * 403 Forbidden response (tidak punya akses)
     *
     * @param string $message Custom message
     *
     * @return never
     */
    public static function forbidden(
        string $message = 'Forbidden. Anda tidak memiliki akses ke resource ini.',
    ): never
    {
        self::error($message, 403);
    }

    /**
     * 422 Unprocessable Entity (validation error)
     *
     * @param string $message Error message
     * @param array $errors Validation errors per field
     *
     * @return never
     */
    public static function validationError(
        string $message = 'Validasi gagal',
        array $errors = [],
    ): never
    {
        self::error($message, 422, $errors);
    }

    /**
     * 500 Internal Server Error
     *
     * @param string $message Error message (jangan expose detail internal di production)
     *
     * @return never
     */
    public static function serverError(
        string $message = 'Terjadi kesalahan server. Silakan coba lagi.',
    ): never
    {
        self::error($message, 500);
    }

    /**
     * 204 No Content (untuk DELETE yang berhasil)
     *
     * @return never
     */
    public static function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    /**
     * 201 Created (untuk POST yang berhasil create resource)
     *
     * @param string $message Success message
     * @param mixed $data Created resource data
     *
     * @return never
     */
    public static function created(string $message, mixed $data = null): never
    {
        self::success($message, $data, 201);
    }
}
