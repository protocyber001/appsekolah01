<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Mail Helper — Send Email Notifications
 * ═══════════════════════════════════════════════════════════════════════════
 * Mengirim email ke user dengan berbagai tujuan (password change, notifications, dll)
 * Menggunakan PHP mail() function dengan setup simple headers.
 * ═══════════════════════════════════════════════════════════════════════════
*/

class Mail
{
    /**
     * Send password change notification email
     *
     * @param string $email Recipient email
     * @param string $recipientName Full name of recipient
     * @param string $newPassword New password (plain text)
     *
     * @return bool Success or failure
     */
    public static function sendPasswordChangeNotification(
        string $email,
        string $recipientName,
        string $newPassword,
    ): bool
    {
        try {
            $schoolName = getenv('SCHOOL_NAME') ?: 'Sistem Manajemen Sekolah';
// Prepare email headers
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: noreply@sekolah.test\r\n";
            $headers .= "Reply-To: admin@sekolah.test\r\n";
// Email subject
            $subject = "Pemberitahuan Perubahan Password - {$schoolName}";
// Email body (HTML)
            $body = self::generatePasswordChangeEmailBody(
                $recipientName,
                $newPassword,
                $schoolName,
            );
// Send email
            $result = mail($email, $subject, $body, $headers);
            if ($result) {
                error_log("Email sent successfully to: $email");
                return true;
            } else {
                error_log("Failed to send email to: $email");
                return false;
            }
        } catch (Exception $e) {
            error_log("Mail::sendPasswordChangeNotification error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate HTML body for password change email
     *
     * @param string $recipientName Full name of recipient
     * @param string $newPassword New password
     * @param string $schoolName School name
     *
     * @return string HTML email body
     */
    private static function generatePasswordChangeEmailBody(
        string $recipientName,
        string $newPassword,
        string $schoolName,
    ): string
    {
        $currentYear = date('Y');
        $timestamp = date('d F Y H:i:s');
        $loginUrl = getenv('APP_URL_LAN') ?: (getenv('APP_URL') ?: 'https://192.168.0.100:8903');
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color:
            white; padding: 30px; border-radius: 8px 8px 0 0; text-align: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd;
            border-radius: 0 0 8px 8px; }
        .greeting { font-size: 16px; margin-bottom: 20px; }
        .password-box { background: #fff; border: 2px solid #667eea; border-radius:
            4px; padding: 20px; margin: 20px 0; }
        .password-label { font-size: 12px; color: #999; text-transform: uppercase;
            letter-spacing: 1px; }
        .password { font-size: 18px; font-weight: bold; color: #333; font-family:
            monospace; letter-spacing: 2px; }
        .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px;
            margin: 20px 0; border-radius: 4px; }
        .warning-title { font-weight: bold; color: #cc8800; margin-bottom: 8px; }
        .footer { text-align: center; color: #999; font-size: 12px; margin-top: 30px;
            padding-top: 20px; border-top: 1px solid #ddd; }
        .action-button { display: inline-block; background: #667eea; color: white;
            padding: 12px 30px; border-radius: 4px; text-decoration: none; margin: 15px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔒 Perubahan Password</h1>
            <p>{$schoolName}</p>
        </div>
        
        <div class="content">
            <div class="greeting">
                Halo <strong>{$recipientName}</strong>,<br><br>
                Password akun Anda telah berhasil diubah oleh administrator sistem.
            </div>
            
            <div class="password-box">
                <div class="password-label">Password Baru Anda:</div>
                <div class="password">{$newPassword}</div>
            </div>
            
            <p>
                Silakan gunakan password baru ini untuk login ke sistem. 
                Sebaiknya ganti password ini dengan password yang lebih mudah diingat setelah login.
            </p>
            
            <div class="warning">
                <div class="warning-title">⚠️ Penting:</div>
                <ul style="margin: 10px 0; padding-left: 20px;">
                    <li>Jangan bagikan password ini kepada siapapun</li>
                    <li>Untuk keamanan, ubah password setelah login pertama</li>
                    <li>Jika Anda tidak melakukan request ini, hubungi admin segera</li>
                </ul>
            </div>
            
            <p style="margin-top: 30px; margin-bottom: 10px;">
                <strong>Login ke sistem:</strong><br>
                <a href="{$loginUrl}" class="action-button">Buka Sistem</a>
            </p>
            
            <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
            
            <div class="footer">
                <p>Email ini dikirim pada: <strong>{$timestamp}</strong></p>
                <p style="margin-bottom: 0;">
                    © {$currentYear} {$schoolName}. Semua hak terlindungi.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Send generic notification email
     *
     * @param string $email Recipient email
     * @param string $subject Email subject
     * @param string $body Email body (plain text or HTML)
     * @param bool $isHtml Is body HTML or plain text
     *
     * @return bool Success or failure
     */
    public static function send(
        string $email,
        string $subject,
        string $body,
        bool $isHtml = true,
    ): bool
    {
        try {
            $headers = $isHtml
                ? "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\n"
                : "";
            $headers .= "From: noreply@sekolah.test\r\n";
            $headers .= "Reply-To: admin@sekolah.test\r\n";
            $result = mail($email, $subject, $body, $headers);
            if ($result) {
                error_log("Email sent to: $email");
                return true;
            } else {
                error_log("Failed to send email to: $email");
                return false;
            }
        } catch (Exception $e) {
            error_log("Mail::send error: " . $e->getMessage());
            return false;
        }
    }
}
