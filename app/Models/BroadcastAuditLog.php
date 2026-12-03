<?php

/**
 * BroadcastAuditLog Model
 * Model untuk audit logging sistem broadcast (pengumuman & chat)
 *
 * Tabel: broadcast_audit_log
 * Melacak setiap aktivitas broadcast:
 * - Pengumuman (announcement)
 * - Chat group messages
 * - Email/SMS delivery
 */
class BroadcastAuditLog extends Model
{
    protected string $table = 'broadcast_audit_log';
    protected bool $softDelete = false; // Jangan soft delete audit logs

    /**
     * Log pengumuman yang dibuat/dikirim
     *
     * @param int $userId       User yang membuat pengumuman
     * @param int $pengumumanId ID pengumuman
     * @param string $action    'create', 'publish', 'send_email', 'send_sms'
     * @param array $recipients User IDs yang menerima (optional)
     * @param string $details   Detail tambahan (JSON string)
     *
     * @return bool
     */
    public function logBroadcast(
        int $userId,
        int $pengumumanId,
        string $action = 'create',
        array $recipients = [],
        string $details = ''
    ): bool {
        try {
            $pdo = $this->pdo;

            $stmt = $pdo->prepare("
                INSERT INTO broadcast_audit_log (
                    user_id,
                    broadcast_type,
                    broadcast_id,
                    action,
                    channel,
                    recipient_ids,
                    recipient_count,
                    details,
                    created_at
                ) VALUES (
                    :user_id,
                    'pengumuman',
                    :broadcast_id,
                    :action,
                    'multi',
                    :recipient_ids,
                    :recipient_count,
                    :details,
                    NOW()
                )
            ");

            return $stmt->execute([
                ':user_id' => $userId,
                ':broadcast_id' => $pengumumanId,
                ':action' => $action,
                ':recipient_ids' => json_encode($recipients),
                ':recipient_count' => count($recipients),
                ':details' => $details,
            ]);
        } catch (Exception $e) {
            error_log('[BroadcastAuditLog::logBroadcast] Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log group chat message
     *
     * @param int $userId          User pengirim
     * @param int $conversationId  ID conversation
     * @param int $messageId       ID message
     * @param string $action       'send', 'edit', 'delete'
     * @param array $recipients    Member IDs yang menerima
     *
     * @return bool
     */
    public function logGroupMessage(
        int $userId,
        int $conversationId,
        int $messageId,
        string $action = 'send',
        array $recipients = []
    ): bool {
        try {
            $pdo = $this->pdo;

            $stmt = $pdo->prepare("
                INSERT INTO broadcast_audit_log (
                    user_id,
                    broadcast_type,
                    broadcast_id,
                    message_id,
                    action,
                    channel,
                    recipient_ids,
                    recipient_count,
                    created_at
                ) VALUES (
                    :user_id,
                    'group_message',
                    :conv_id,
                    :msg_id,
                    :action,
                    'chat',
                    :recipient_ids,
                    :recipient_count,
                    NOW()
                )
            ");

            return $stmt->execute([
                ':user_id' => $userId,
                ':conv_id' => $conversationId,
                ':msg_id' => $messageId,
                ':action' => $action,
                ':recipient_ids' => json_encode($recipients),
                ':recipient_count' => count($recipients),
            ]);
        } catch (Exception $e) {
            error_log('[BroadcastAuditLog::logGroupMessage] Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log email/SMS delivery attempt
     *
     * @param int $queueId        ID dari email/sms_queue
     * @param string $type        'email' atau 'sms'
     * @param string $recipient   Email atau nomor HP
     * @param string $status      'queued', 'sent', 'failed', 'bounced'
     * @param string $details     Error message atau delivery info
     *
     * @return bool
     */
    public function logDelivery(
        int $queueId,
        string $type = 'email',
        string $recipient = '',
        string $status = 'queued',
        string $details = ''
    ): bool {
        try {
            $pdo = $this->pdo;

            $stmt = $pdo->prepare("
                INSERT INTO broadcast_audit_log (
                    broadcast_type,
                    action,
                    channel,
                    delivery_status,
                    delivery_recipient,
                    queue_id,
                    details,
                    created_at
                ) VALUES (
                    :type,
                    'delivery',
                    :type,
                    :status,
                    :recipient,
                    :queue_id,
                    :details,
                    NOW()
                )
            ");

            return $stmt->execute([
                ':type' => $type,
                ':status' => $status,
                ':recipient' => $recipient,
                ':queue_id' => $queueId,
                ':details' => $details,
            ]);
        } catch (Exception $e) {
            error_log('[BroadcastAuditLog::logDelivery] Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get audit logs dengan filter
     *
     * @param string $type       'pengumuman' | 'group_message' | 'email' | 'sms'
     * @param string $action     'create' | 'send' | 'delivery'
     * @param int $userId        Filter by user (optional)
     * @param int $days          Days back to query (default 30)
     * @param int $limit         Max results
     *
     * @return array
     */
    public function getLogs(
        string $type = '',
        string $action = '',
        int $userId = 0,
        int $days = 30,
        int $limit = 100
    ): array {
        try {
            $pdo = $this->pdo;

            $where = [];
            $params = [];

            if (!empty($type)) {
                $where[] = 'broadcast_type = :type';
                $params[':type'] = $type;
            }

            if (!empty($action)) {
                $where[] = 'action = :action';
                $params[':action'] = $action;
            }

            if ($userId > 0) {
                $where[] = 'user_id = :user_id';
                $params[':user_id'] = $userId;
            }

            $where[] = 'created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)';
            $params[':days'] = $days;

            $whereClause = implode(' AND ', $where);

            $sql = "
                SELECT
                    id, user_id, broadcast_type, broadcast_id, message_id,
                    action, channel, delivery_status, delivery_recipient,
                    recipient_count, queue_id, details, created_at
                FROM {$this->table}
                WHERE {$whereClause}
                ORDER BY created_at DESC
                LIMIT :limit
            ";

            $params[':limit'] = $limit;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log('[BroadcastAuditLog::getLogs] Error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get summary statistics
     *
     * @param int $days Days back
     *
     * @return array
     */
    public function getStatistics(int $days = 30): array
    {
        try {
            $pdo = $this->pdo;

            $stmt = $pdo->prepare("
                SELECT
                    broadcast_type,
                    action,
                    COUNT(*) as count,
                    COUNT(DISTINCT user_id) as unique_users
                FROM {$this->table}
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                GROUP BY broadcast_type, action
                ORDER BY broadcast_type, action
            ");
            $stmt->execute([':days' => $days]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log('[BroadcastAuditLog::getStatistics] Error: ' . $e->getMessage());
            return [];
        }
    }
}
