<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Database Configuration — Koneksi PDO dengan Singleton Pattern
 * ═══════════════════════════════════════════════════════════════════════════
 * File ini HANYA berisi definisi koneksi database.
 * TIDAK ADA query SQL di sini.
 *
 * Dipanggil oleh: Model base class (app/Core/Model.php)
 * ═══════════════════════════════════════════════════════════════════════════
 */

/**
 * Get Database Connection (Singleton)
 *
 * @return PDO Instance PDO yang sudah terkonfigurasi
 * @throws Exception Jika koneksi gagal
 */
if (!function_exists('getDbConnection')) {
    function getDbConnection(): PDO
    {
        static $pdo = null;

    // Return existing connection jika sudah dibuat
        if ($pdo !== null) {
            return $pdo;
        }

    // Validasi konstanta wajib ada
        $required = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_PORT'];
        foreach ($required as $const) {
            if (!defined($const)) {
                throw new Exception('Konstanta ' . $const . 'belum didefinisikan. Pastikan '
                    . 'app/Config/app.php sudah di-load.');
            }
        }

        try {
            // Build DSN dengan charset UTF-8
            $dsn = "mysql:host="
                . DB_HOST
                . ";port="
                . DB_PORT
                . ";dbname="
                . DB_NAME
                . ";charset=utf8mb4";

            // Opsi PDO untuk keamanan dan performa
            $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Throw exception pada error
            // Fetch sebagai array asosiatif
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Native prepared statement (lebih aman)
                        PDO::ATTR_EMULATE_PREPARES   => false,
            // Non-persistent (hindari connection leak)
                        PDO::ATTR_PERSISTENT         => false,
            // Paksa UTF-8
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
            ];

            // Buat koneksi PDO
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

            return $pdo;
        } catch (PDOException $e) {
            // Log error ke file
            $logDir = defined('LOG_PATH') ? LOG_PATH : STORAGE_PATH . '/logs';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }

            $logFile = $logDir . '/db-error.log';
            $timestamp = date('Y-m-d H:i:s');
            $errorMsg = "[{$timestamp}] Database Connection Error: " . $e->getMessage() . "\n";
            $errorMsg .= "DSN: mysql:host="
                . DB_HOST
                . ";port="
                . DB_PORT
                . ";dbname="
                . DB_NAME
                . "\n";
            $errorMsg .= "Stack trace: " . $e->getTraceAsString() . "\n";
            $errorMsg .= str_repeat('-', 80) . "\n";

            error_log($errorMsg, 3, $logFile);

            // Tampilkan pesan generik ke user (jangan expose detail DB)
            if (defined('APP_ENV') && APP_ENV === 'development') {
                // Development: tampilkan detail error
                throw new Exception("Database connection failed: " . $e->getMessage());
            } else {
                // Production: pesan generik saja
                throw new Exception(
                    "Tidak dapat terhubung ke database. Silakan hubungi administrator."
                );
            }
        }
    }
}
