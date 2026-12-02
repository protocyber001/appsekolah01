<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Email Helper — Send Transactional Emails via SMTP
 * ═══════════════════════════════════════════════════════════════════════════
 * Mengirim email untuk:
 * - Email verification (PPDB registration)
 * - Password reset
 * - Notification alerts
 * Menggunakan SMTP configuration dari .env
 * ═══════════════════════════════════════════════════════════════════════════
 */

class EmailHelper
{
    /**
     * Send email verification link for PPDB registration
     *
     * @param string $email Recipient email
     * @param int $calonId Calon siswa ID
     * @param string $verificationToken Random token for verification
     *
     * @return bool Success or failure
     */
    public static function sendVerification(
        string $email,
        int $calonId,
        string $verificationToken,
    ): bool
    {
        try {
            $subject = "Verifikasi Email - Pendaftaran PPDB";

            // Generate verification link
            $verificationLink = url("/ppdb/verify/{$verificationToken}");

            // Build HTML email body
            $body = self::buildVerificationEmailBody($email, $verificationLink);

            // Send via SMTP
            return self::sendViaSMTP($email, $subject, $body);
        } catch (Exception $e) {
            error_log("EmailHelper::sendVerification error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send password reset email
     *
     * @param string $email Recipient email
     * @param string $resetToken Token for password reset
     * @param string $name User name
     *
     * @return bool Success or failure
     */
    public static function sendPasswordReset(string $email, string $resetToken, string $name): bool
    {
        try {
            $subject = "Reset Password - Sistem Manajemen Sekolah";

            // Generate reset link
            $resetLink = url("/reset-password/{$resetToken}");

            // Build HTML email body
            $body = self::buildPasswordResetEmailBody($name, $resetLink);

            // Send via SMTP
            return self::sendViaSMTP($email, $subject, $body);
        } catch (Exception $e) {
            error_log("EmailHelper::sendPasswordReset error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send generic notification email
     *
     * @param string $email Recipient email
     * @param string $subject Email subject
     * @param string $htmlBody HTML email body
     *
     * @return bool Success or failure
     */
    public static function send(string $email, string $subject, string $htmlBody): bool
    {
        try {
            return self::sendViaSMTP($email, $subject, $htmlBody);
        } catch (Exception $e) {
            error_log("EmailHelper::send error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send email via SMTP (PHPMailer) or fallback to PHP mail()
     * Development: Emails are logged to file for verification
     * Production: Use SMTP (Gmail, SendGrid, etc)
     *
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $htmlBody HTML email body
     *
     * @return bool Success or failure
     */
    private static function sendViaSMTP(string $to, string $subject, string $htmlBody): bool
    {
        // ═════════════════════════════════════════════════════════════════════
        // DEVELOPMENT: Log emails to file for inspection
        // This allows testing PPDB registration without external SMTP
        // Production: Will use real SMTP configuration
        // ═════════════════════════════════════════════════════════════════════

        // Always log verification emails for development
        if (
            stripos($subject, 'Verifikasi Email') !== false
            || stripos($subject, 'Verification') !== false
        ) {
            self::logVerificationEmail($to, $subject, $htmlBody);
            error_log("Email logged to file for: $to");

            // Also send to TempEmail if configured
            $provider = strtolower($_ENV['EMAIL_PROVIDER'] ?? 'smtp');
            if ($provider === 'tempemail') {
                                $apiUrl = $_ENV['TEMPEMAIL_API_URL']
                ?? 'https://192.168.0.100:8901/api';  // TempEmail runs on 8901
                $fromEmail = $_ENV['TEMPEMAIL_FROM_EMAIL'] ?? 'ppdb@sekolah.local';
                self::sendViaTempemail($to, $subject, $htmlBody, $apiUrl, $fromEmail);
            }

            return true;
        }

        // Check if PHPMailer is available
        $phpmailerPath = ROOT_PATH . '/vendor/autoload.php';

        // Try PHPMailer if available AND class exists
        if (file_exists($phpmailerPath)) {
            try {
                require_once $phpmailerPath;

                // Check if class actually exists before using
                if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);

                    // SMTP Configuration
                    $mail->isSMTP();
                    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
                    $mail->Host = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
                    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
                    $mail->Port = (int)($_ENV['SMTP_PORT'] ?? 587);
                    $mail->SMTPSecure = $_ENV['SMTP_ENCRYPTION'] ?? 'tls';
                    $mail->SMTPAuth = true;

                    // Credentials
                    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
                    $mail->Username = $_ENV['SMTP_USERNAME'] ?? '';
                    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
                    $mail->Password = $_ENV['SMTP_PASSWORD'] ?? '';

                    // From
                    $fromEmail = $_ENV['EMAIL_FROM'] ?? 'noreply@sekolah.local';
                    $fromName = $_ENV['EMAIL_FROM_NAME'] ?? 'Sistem Sekolah';
                    $mail->setFrom($fromEmail, $fromName);

                    // To
                    $mail->addAddress($to);

                    // Subject & Body
                    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
                    $mail->Subject = $subject;
                    $mail->isHTML(true);
                    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
                    $mail->Body = $htmlBody;
                    // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
                    $mail->AltBody = strip_tags($htmlBody);

                    // Send
                    $result = $mail->send();

                    if ($result) {
                        error_log("Email sent successfully to: $to (via PHPMailer)");
                    } else {
                        // phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps
                        error_log("Failed to send email to: $to - Error: " . $mail->ErrorInfo);
                    }

                    return $result;
                }
            } catch (Exception $e) {
                error_log("PHPMailer Error: " . $e->getMessage() . " - Falling back to PHP mail()");
            }
        }

        // Try TempEmail API (development)
        $provider = strtolower($_ENV['EMAIL_PROVIDER'] ?? 'smtp');
        if ($provider === 'tempemail') {
                        $apiUrl = $_ENV['TEMPEMAIL_API_URL']
            ?? 'https://192.168.0.100:8901/api';  // TempEmail runs on 8901
            $fromEmail = $_ENV['TEMPEMAIL_FROM_EMAIL'] ?? 'ppdb@sekolah.local';

            if (self::sendViaTempemail($to, $subject, $htmlBody, $apiUrl, $fromEmail)) {
                error_log("Email sent successfully to: $to (via TempEmail API)");
                return true;
            }
            error_log("TempEmail API failed for: $to, falling back to PHP mail()");
        }

        // Fallback to basic PHP mail() function
        return self::sendViaPhpMail($to, $subject, $htmlBody);
    }

    /**
     * Log verification emails for development/testing
     * Saves email details to storage/logs/ppdb-verification-emails.log
     *
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $htmlBody HTML email body
     *
     * @return void
     */
    private static function logVerificationEmail(
        string $to,
        string $subject,
        string $htmlBody,
    ): void
    {
        error_log("[logVerificationEmail] Called for: $to");
        try {
            $logFile = defined('STORAGE_PATH')
                ? STORAGE_PATH . '/logs/ppdb-verification-emails.log'
                : __DIR__ . '/../../storage/logs/ppdb-verification-emails.log';

            // Ensure directory exists
            $logDir = dirname($logFile);
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }

            // Extract verification link from HTML
            $verificationLink = '';
            if (preg_match('/href=(["\'])([^"\']*ppdb\/verify[^"\']*)\1/', $htmlBody, $matches)) {
                $verificationLink = $matches[2];
            }

            // Format log entry
            $logEntry = sprintf(
                "[%s] EMAIL TO: %s\nSUBJECT: %s\nVERIFICATION LINK: %s\n%s\n\n",
                date('Y-m-d H:i:s'),
                $to,
                $subject,
                $verificationLink ?: 'NOT FOUND',
                str_repeat('=', 80)
            );

            // Append to log file
            file_put_contents($logFile, $logEntry, FILE_APPEND);

            error_log("PPDB Verification email logged for: $to");
        } catch (\Throwable $e) {
            error_log("Failed to log verification email: "
                . $e->getMessage()
                . ' | '
                . $e->getFile()
                . ':'
                . $e->getLine());
        }
    }

    /**
     * Fallback: Send email via PHP mail() function
     * (Jika PHPMailer tidak tersedia, gunakan built-in PHP mail)
     *
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $htmlBody HTML email body
     *
     * @return bool Success or failure
     */
    private static function sendViaPhpMail(string $to, string $subject, string $htmlBody): bool
    {
        $fromEmail = $_ENV['EMAIL_FROM'] ?? 'noreply@sekolah.local';
        $fromName = $_ENV['EMAIL_FROM_NAME'] ?? 'Sistem Sekolah';

        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$fromName} <{$fromEmail}>\r\n";
        $headers .= "Reply-To: {$fromEmail}\r\n";

        $result = @mail($to, $subject, $htmlBody, $headers);

        if ($result) {
            error_log("Email sent successfully (via mail()) to: $to");
        } else {
            error_log("Failed to send email (via mail()) to: $to");
        }

        return $result;
    }

    /**
     * Send email via TempEmail API (development only)
     *
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $htmlBody HTML email body
     * @param string $apiUrl TempEmail API base URL
     * @param string $fromEmail Sender email
     *
     * @return bool Success or failure
     */
    private static function sendViaTempemail(
        string $to,
        string $subject,
        string $htmlBody,
        string $apiUrl,
        string $fromEmail,
    ): bool
    {
        try {
            $postData = http_build_query([
                'from'      => $fromEmail,
                'to'        => $to,
                'subject'   => $subject,
                'html_body' => $htmlBody,
            ]);

            $context = stream_context_create([
                'http' => [
                    'method'         => 'POST',
                    'header'         => 'Content-Type: application/x-www-form-urlencoded',
                    'content'        => $postData,
                    'timeout'        => 10,
                    'ignore_errors'  => true,
                ],
                'ssl' => [
                    'verify_peer'      => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ]);

            $response = @file_get_contents($apiUrl . '/receive', false, $context);

            if ($response === false) {
                error_log("TempEmail API: request failed (no response) for: $to");
                return false;
            }

            $result = json_decode($response, true);
            if (isset($result['success']) && $result['success']) {
                error_log("TempEmail API: email delivered to: $to");
                return true;
            }

            error_log("TempEmail API: error for $to — " . ($result['message'] ?? 'Unknown'));
            return false;
        } catch (\Throwable $e) {
            error_log("TempEmail API exception: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Build HTML body for email verification
     *
     * @param string $email User email
     * @param string $verificationLink Verification link
     *
     * @return string HTML email body
     */
    private static function buildVerificationEmailBody(
        string $email,
        string $verificationLink,
    ): string
    {
        $schoolName = $_ENV['APP_NAME'] ?? 'Sistem Manajemen Sekolah';
        $currentYear = date('Y');

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Email</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f5f5f5;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
        }
        .header p {
            margin: 10px 0 0 0;
            font-size: 14px;
            opacity: 0.9;
        }
        .content {
            padding: 40px 30px;
        }
        .greeting {
            font-size: 16px;
            margin-bottom: 20px;
        }
        .greeting strong {
            display: block;
            margin-bottom: 10px;
        }
        .verification-box {
            background: #f9f9f9;
            border: 2px dashed #667eea;
            border-radius: 6px;
            padding: 30px;
            margin: 30px 0;
            text-align: center;
        }
        .verification-text {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
        }
        .button {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 14px 40px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            transition: background 0.3s;
        }
        .button:hover {
            background: #5568d3;
        }
        .copy-link {
            font-size: 12px;
            color: #999;
            margin-top: 15px;
            word-break: break-all;
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            font-size: 14px;
        }
        .warning-title {
            font-weight: 600;
            color: #cc8800;
            margin-bottom: 8px;
        }
        .footer {
            text-align: center;
            color: #999;
            font-size: 12px;
            padding: 20px 30px;
            border-top: 1px solid #eee;
            background: #fafafa;
        }
        .footer a {
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>✉️ Verifikasi Email</h1>
            <p>{$schoolName}</p>
        </div>

        <!-- Content -->
        <div class="content">
            <div class="greeting">
                <strong>Terima kasih telah mendaftar!</strong>
                Kami menerima permintaan pendaftaran dari email
                    <strong>{$email}</strong> untuk Pendaftaran Peserta Didik Baru (PPDB).
            </div>

            <p>Klik tombol di bawah untuk memverifikasi email Anda dan
                menyelesaikan pendaftaran:</p>

            <!-- Verification Box -->
            <div class="verification-box">
                <div class="verification-text">
                    Klik tombol berikut untuk verifikasi email:
                </div>
                <a href="{$verificationLink}" class="button">
                    ✓ Verifikasi Email Saya
                </a>
                <div class="copy-link">
                    Atau salin dan paste link ini di browser:<br>
                    {$verificationLink}
                </div>
            </div>

            <!-- Warning -->
            <div class="warning">
                <div class="warning-title">⏰ Link berlaku 24 jam</div>
                Link verifikasi akan kadaluarsa dalam 24 jam. Jika sudah
                    kadaluarsa, silakan lakukan pendaftaran ulang.
            </div>

            <p>Pertanyaan? Hubungi kami di admin@sekolah.local</p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>© {$currentYear} {$schoolName}. Semua hak dilindungi.</p>
            <p>
                <a href="#">Kebijakan Privasi</a> | 
                <a href="#">Syarat & Ketentuan</a>
            </p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Build HTML body for password reset email
     *
     * @param string $name User name
     * @param string $resetLink Password reset link
     *
     * @return string HTML email body
     */
    private static function buildPasswordResetEmailBody(string $name, string $resetLink): string
    {
        $schoolName = $_ENV['APP_NAME'] ?? 'Sistem Manajemen Sekolah';
        $currentYear = date('Y');

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f5f5f5;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 700;
        }
        .content {
            padding: 40px 30px;
        }
        .greeting {
            font-size: 16px;
            margin-bottom: 20px;
        }
        .reset-box {
            background: #f9f9f9;
            border: 2px solid #f5576c;
            border-radius: 6px;
            padding: 30px;
            margin: 30px 0;
            text-align: center;
        }
        .button {
            display: inline-block;
            background: #f5576c;
            color: white;
            padding: 14px 40px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
        }
        .warning {
            background: #ffe5e5;
            border-left: 4px solid #f5576c;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            font-size: 14px;
        }
        .footer {
            text-align: center;
            color: #999;
            font-size: 12px;
            padding: 20px 30px;
            border-top: 1px solid #eee;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 Reset Password</h1>
        </div>

        <div class="content">
            <div class="greeting">
                Halo <strong>{$name}</strong>,
            </div>

            <p>Kami menerima permintaan untuk reset password akun Anda di {$schoolName}.</p>

            <div class="reset-box">
                <p>Klik tombol di bawah untuk membuat password baru:</p>
                <a href="{$resetLink}" class="button">🔑 Reset Password</a>
            </div>

            <div class="warning">
                <strong>Keamanan:</strong> Link ini akan kadaluarsa dalam 1
                    jam. Jika Anda tidak meminta reset password, abaikan email ini.
            </div>

            <p>Pertanyaan? Hubungi kami di admin@sekolah.local</p>
        </div>

        <div class="footer">
            <p>© {$currentYear} {$schoolName}</p>
        </div>
    </div>
</body>
</html>
HTML;
    }
}
