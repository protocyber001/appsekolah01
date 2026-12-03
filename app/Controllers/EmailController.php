<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * EmailController — Controller untuk Email System
 * ═══════════════════════════════════════════════════════════════════════════
 * Mengelola request email (inbox, send, delete, dll)
 * ═══════════════════════════════════════════════════════════════════════════
 */
class EmailController extends Controller
{
    private EmailModel $emailModel;
    private EmailVerificationModel $verificationModel;
    protected PDO $pdo;

    public function __construct()
    {
        $this->emailModel = new EmailModel();
        $this->verificationModel = new EmailVerificationModel();
        $this->pdo = $this->emailModel->getPdo();
        $this->requireAuth();
    }

    /**
     * GET /email/inbox — Tampilkan inbox
     */
    public function inbox(): void
    {
        $userId = $_SESSION['user']['id'];

        $page = (int) ($_GET['page'] ?? 1);
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $filters = [
            'search' => $search,
            'status' => $status,
            'limit' => $limit,
            'offset' => $offset,
        ];

        $emails = $this->emailModel->getInbox($userId, $filters);
        $unreadCount = $this->emailModel->getUnreadCount($userId);

        // Count total untuk pagination
        $countQuery = '
            SELECT COUNT(*) as total
            FROM emails e
            JOIN users u ON e.from_user_id = u.id
            WHERE e.to_user_id = :user_id 
            AND e.deleted_at IS NULL
            AND u.deleted_at IS NULL
        ';

        if ($status === 'unread') {
            $countQuery .= ' AND e.is_read = 0';
        } elseif ($status === 'starred') {
            $countQuery .= ' AND e.is_starred = 1';
        } elseif ($status === 'archived') {
            $countQuery .= ' AND e.is_archived = 1';
        } else {
            $countQuery .= ' AND e.is_archived = 0';
        }

        if ($search) {
            $countQuery .= ' AND (e.subject LIKE :search OR u.nama_lengkap LIKE :search)';
        }

        $stmt = $this->pdo->prepare($countQuery);
        $params = [':user_id' => $userId];
        if ($search) {
            $params[':search'] = '%' . $search . '%';
        }
        $stmt->execute($params);
        $countResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalEmails = (int) $countResult['total'];
        $totalPages = ceil($totalEmails / $limit);

        $data = [
            'emails' => $emails,
            'unreadCount' => $unreadCount,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalEmails' => $totalEmails,
            'search' => $search,
            'status' => $status,
            'limit' => $limit,
        ];

        $this->view('email/inbox', $data);
    }

    /**
     * GET /email/sent — Tampilkan sent emails
     */
    public function sent(): void
    {
        $userId = $_SESSION['user']['id'];

        $page = (int) ($_GET['page'] ?? 1);
        $search = $_GET['search'] ?? '';
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $filters = [
            'search' => $search,
            'limit' => $limit,
            'offset' => $offset,
        ];

        $emails = $this->emailModel->getSent($userId, $filters);

        // Count total
        $countQuery = '
            SELECT COUNT(*) as total
            FROM emails e
            JOIN users u ON e.to_user_id = u.id
            WHERE e.from_user_id = :user_id 
            AND e.deleted_at IS NULL
            AND u.deleted_at IS NULL
        ';

        if ($search) {
            $countQuery .= ' AND (e.subject LIKE :search OR u.nama_lengkap LIKE :search)';
        }

        $stmt = $this->pdo->prepare($countQuery);
        $params = [':user_id' => $userId];
        if ($search) {
            $params[':search'] = '%' . $search . '%';
        }
        $stmt->execute($params);
        $countResult = $stmt->fetch(PDO::FETCH_ASSOC);
        $totalEmails = (int) $countResult['total'];
        $totalPages = ceil($totalEmails / $limit);

        $data = [
            'emails' => $emails,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'totalEmails' => $totalEmails,
            'search' => $search,
            'limit' => $limit,
        ];

        $this->view('email/sent', $data);
    }

    /**
     * GET /email/view/:id — Lihat detail email
     */
    public function viewEmail(int $id): void
    {
        $userId = $_SESSION['user']['id'];
        $email = $this->emailModel->getEmailDetail($id, $userId);

        if (!$email) {
            $this->notFound();
            return;
        }

        // Cek apakah user adalah pengirim atau penerima
        $isRecipient = $email['to_user_id'] == $userId;

        $data = [
            'email' => $email,
            'isRecipient' => $isRecipient,
        ];

        $this->view('email/detail', $data);
    }

    /**
     * POST /api/email/send — Kirim email baru
     */
    public function apiSend(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method tidak diizinkan', 405);
            return;
        }

        $this->validateCsrf();

        $input = $this->getJsonInput();
        $userId = $_SESSION['user']['id'];

        // Validasi input
        $errors = [];

        if (empty($input['to_user_id']) || !is_numeric($input['to_user_id'])) {
            $errors['to_user_id'] = 'Penerima harus dipilih';
        }

        if (empty($input['subject']) || strlen($input['subject']) < 5) {
            $errors['subject'] = 'Subject minimal 5 karakter';
        }

        if (empty($input['body']) || strlen($input['body']) < 10) {
            $errors['body'] = 'Isi email minimal 10 karakter';
        }

        if (!empty($errors)) {
            Response::error('Validasi gagal', 422, $errors);
            return;
        }

        $toUserId = (int) $input['to_user_id'];
        $subject = htmlspecialchars($input['subject'], ENT_QUOTES);
        $body = $input['body']; // Tidak escape untuk memperbolehkan formatting

        // Cek user tujuan ada
        $stmt = $this->pdo->prepare('
            SELECT id FROM users WHERE id = :id AND deleted_at IS NULL
        ');
        $stmt->execute([':id' => $toUserId]);

        if (!$stmt->fetch()) {
            Response::error('User tujuan tidak ditemukan', 404);
            return;
        }

        // Tidak boleh kirim email ke diri sendiri
        if ($userId === $toUserId) {
            Response::error('Tidak boleh mengirim email ke diri sendiri', 400);
            return;
        }

        // Kirim email
        $emailId = $this->emailModel->sendEmail(
            $userId,
            $toUserId,
            $subject,
            $body
        );

        if ($emailId) {
            // Log activity
            $this->logActivity('send_email', 'Mengirim email ke ' . $input['to_name']);

            Response::json([
                'success' => true,
                'message' => 'Email berhasil dikirim',
                'data' => ['id' => $emailId],
            ]);
        } else {
            Response::error('Gagal mengirim email', 500);
        }
    }

    /**
     * POST /api/email/:id/read — Tandai email sebagai dibaca
     */
    public function apiMarkRead(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method tidak diizinkan', 405);
            return;
        }

        $this->validateCsrf();
        $userId = $_SESSION['user']['id'];

        // Cek email ada dan milik user
        $email = $this->emailModel->getEmailDetail($id, $userId);

        if (!$email) {
            Response::error('Email tidak ditemukan', 404);
            return;
        }

        if ($this->emailModel->markAsRead($id)) {
            Response::json([
                'success' => true,
                'message' => 'Email ditandai sebagai dibaca',
            ]);
        } else {
            Response::error('Gagal memperbarui status email', 500);
        }
    }

    /**
     * POST /api/email/:id/unread — Tandai email sebagai belum dibaca
     */
    public function apiMarkUnread(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method tidak diizinkan', 405);
            return;
        }

        $this->validateCsrf();
        $userId = $_SESSION['user']['id'];

        $email = $this->emailModel->getEmailDetail($id, $userId);

        if (!$email) {
            Response::error('Email tidak ditemukan', 404);
            return;
        }

        if ($this->emailModel->markAsUnread($id)) {
            Response::json([
                'success' => true,
                'message' => 'Email ditandai sebagai belum dibaca',
            ]);
        } else {
            Response::error('Gagal memperbarui status email', 500);
        }
    }

    /**
     * POST /api/email/:id/star — Toggle star email
     */
    public function apiToggleStar(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method tidak diizinkan', 405);
            return;
        }

        $this->validateCsrf();
        $userId = $_SESSION['user']['id'];

        $email = $this->emailModel->getEmailDetail($id, $userId);

        if (!$email) {
            Response::error('Email tidak ditemukan', 404);
            return;
        }

        if ($this->emailModel->toggleStar($id)) {
            Response::json([
                'success' => true,
                'message' => 'Status star berhasil diperbarui',
            ]);
        } else {
            Response::error('Gagal memperbarui status star', 500);
        }
    }

    /**
     * POST /api/email/:id/archive — Archive email
     */
    public function apiArchive(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method tidak diizinkan', 405);
            return;
        }

        $this->validateCsrf();
        $userId = $_SESSION['user']['id'];

        $email = $this->emailModel->getEmailDetail($id, $userId);

        if (!$email) {
            Response::error('Email tidak ditemukan', 404);
            return;
        }

        if ($this->emailModel->archiveEmail($id)) {
            Response::json([
                'success' => true,
                'message' => 'Email berhasil diarsipkan',
            ]);
        } else {
            Response::error('Gagal mengarsipkan email', 500);
        }
    }

    /**
     * POST /api/email/:id/delete — Hapus (soft delete) email
     */
    public function apiDelete(int $id): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method tidak diizinkan', 405);
            return;
        }

        $this->validateCsrf();
        $userId = $_SESSION['user']['id'];

        $email = $this->emailModel->getEmailDetail($id, $userId);

        if (!$email) {
            Response::error('Email tidak ditemukan', 404);
            return;
        }

        if ($this->emailModel->deleteEmail($id, $userId)) {
            Response::json([
                'success' => true,
                'message' => 'Email berhasil dihapus',
            ]);
        } else {
            Response::error('Gagal menghapus email', 500);
        }
    }

    /**
     * GET /api/email/unread-count — Dapatkan jumlah email belum dibaca
     */
    public function apiUnreadCount(): void
    {
        $userId = $_SESSION['user']['id'];
        $count = $this->emailModel->getUnreadCount($userId);

        Response::json([
            'success' => true,
            'data' => ['unread_count' => $count],
        ]);
    }

    /**
     * POST /api/email/verify-email — Verifikasi email
     */
    public function apiVerifyEmail(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Response::error('Method tidak diizinkan', 405);
            return;
        }

        $input = $this->getJsonInput();
        $token = $input['token'] ?? '';

        if (empty($token)) {
            Response::error('Token verifikasi diperlukan', 400);
            return;
        }

        // Verifikasi token
        $verification = $this->verificationModel->verifyToken($token);

        if (!$verification) {
            Response::error('Token tidak valid atau sudah expired', 400);
            return;
        }

        // Mark sebagai verified
        if ($this->verificationModel->markAsVerified($token)) {
            // Update email di users table jika diperlukan
            $stmt = $this->pdo->prepare('
                UPDATE users
                SET email = :email,
                    email_verified_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                ':email' => $verification['email'],
                ':id' => $verification['user_id'],
            ]);

            Response::json([
                'success' => true,
                'message' => 'Email berhasil diverifikasi',
            ]);
        } else {
            Response::error('Gagal memverifikasi email', 500);
        }
    }

    /**
     * Helper untuk log activity
     */
    private function logActivity(string $action, string $description = ''): void
    {
        try {
            $stmt = $this->pdo->prepare('
                INSERT INTO activity_log (
                    user_id,
                    action,
                    description,
                    ip_address,
                    user_agent,
                    created_at
                ) VALUES (
                    :user_id,
                    :action,
                    :description,
                    :ip_address,
                    :user_agent,
                    NOW()
                )
            ');

            $stmt->execute([
                ':user_id' => $_SESSION['user']['id'],
                ':action' => $action,
                ':description' => $description,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            ]);
        } catch (Exception $e) {
            // Silent fail untuk log
        }
    }
}
