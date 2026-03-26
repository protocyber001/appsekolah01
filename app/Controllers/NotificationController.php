<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * NotificationController — Handle notification operations
 * ═══════════════════════════════════════════════════════════════════════════
 * API endpoints for fetching and managing user notifications
 * ═══════════════════════════════════════════════════════════════════════════
*/

class NotificationController extends Controller
{
    private NotificationModel $notificationModel;

    public function __construct()
    {
        $this->notificationModel = new NotificationModel();
    }

    /**
     * Get unread notifications for logged-in user
     * Route: GET /api/notifications/unread
     * Middleware: auth
     * Returns: JSON array of unread notifications
     */
    public function apiGetUnread(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        
        $notifications = $this->notificationModel->getUnreadByUser($user['id']);
        $unreadCount = count($notifications);

        Response::json([
            'success' => true,
            'data' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    /**
     * Get all notifications for logged-in user (with pagination)
     * Route: GET /api/notifications
     * Middleware: auth
     * Query params: page, limit
     */
    public function apiGetAll(): void
    {
        $this->requireAuth();
        $user = $this->authUser();
        
        $limit = (int)($_GET['limit'] ?? 50);
        $limit = min($limit, 100); // Max 100
        
        $notifications = $this->notificationModel->getByUser($user['id'], $limit);
        
        Response::json([
            'success' => true,
            'data' => $notifications,
            'total' => count($notifications)
        ]);
    }

    /**
     * Mark notification as read
     * Route: POST /api/notifications/:id/read
     * Middleware: auth
     */
    public function apiMarkAsRead(int $notificationId): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        
        // Verify notification belongs to authenticated user
        // (optional for security)
        
        $marked = $this->notificationModel->markAsRead($notificationId);
        
        if ($marked) {
            Response::json([
                'success' => true,
                'message' => 'Notifikasi ditandai sebagai terbaca'
            ]);
        } else {
            Response::error('Gagal update notifikasi', 500);
        }
    }

    /**
     * Mark all notifications as read
     * Route: POST /api/notifications/read-all
     * Middleware: auth
     */
    public function apiMarkAllAsRead(): void
    {
        $this->requireAuth();
        $this->validateCsrf();
        
        $user = $this->authUser();
        $marked = $this->notificationModel->markAllAsRead($user['id']);
        
        if ($marked) {
            Response::json([
                'success' => true,
                'message' => 'Semua notifikasi ditandai sebagai terbaca'
            ]);
        } else {
            Response::error('Gagal update notifikasi', 500);
        }
    }
}
