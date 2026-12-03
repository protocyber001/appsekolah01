<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * GoogleClassroomSettingsModel — Google Classroom Configuration
 * ═══════════════════════════════════════════════════════════════════════════
 * Manage OAuth2 credentials, tokens, and sync settings
 * ═══════════════════════════════════════════════════════════════════════════
 */
class GoogleClassroomSettingsModel extends Model
{
    protected string $table = 'google_classroom_settings';
    protected bool $softDelete = false;

    /**
     * Get current settings (usually only one record per school)
     */
    public function getCurrent(): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM google_classroom_settings LIMIT 1');
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Check if Google Classroom is enabled
     */
    public function isEnabled(): bool
    {
        $settings = $this->getCurrent();
        return $settings && $settings['is_enabled'];
    }

    /**
     * Check if access token is still valid
     */
    public function isAccessTokenValid(): bool
    {
        $settings = $this->getCurrent();
        if (!$settings || !$settings['access_token_expires_at']) {
            return false;
        }
        return strtotime($settings['access_token_expires_at']) > time();
    }

    /**
     * Update client credentials (Client ID and Secret)
     */
    public function updateCredentials(string $clientId, string $clientSecret): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE google_classroom_settings 
            SET client_id = :client_id,
                client_secret = :client_secret,
                updated_at = NOW()
            WHERE id = 1
        ');

        return $stmt->execute([
            ':client_id' => $clientId,
            ':client_secret' => $clientSecret,
        ]);
    }

    /**
     * Update OAuth2 credentials after authentication
     */
    public function updateTokens(string $accessToken, ?string $refreshToken, int $expiresIn): bool
    {
        $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);

        $stmt = $this->pdo->prepare('
            UPDATE google_classroom_settings 
            SET access_token = :access_token,
                refresh_token = COALESCE(:refresh_token, refresh_token),
                access_token_expires_at = :expires_at,
                updated_at = NOW()
            WHERE id = 1
        ');

        return $stmt->execute([
            ':access_token' => $accessToken,
            ':refresh_token' => $refreshToken,
            ':expires_at' => $expiresAt,
        ]);
    }

    /**
     * Get access token (refresh if needed)
     */
    public function getValidAccessToken(): ?string
    {
        $settings = $this->getCurrent();

        if (!$settings || !$settings['refresh_token']) {
            return null;
        }

        // If token is still valid, return it
        if ($settings['access_token'] && $this->isAccessTokenValid()) {
            return $settings['access_token'];
        }

        // Otherwise, refresh the token
        $newToken = GoogleClassroomOAuth::refreshAccessToken($settings['refresh_token']);
        if ($newToken) {
            $this->pdo->prepare('
                UPDATE google_classroom_settings 
                SET access_token = :token,
                    access_token_expires_at = :expires_at
                WHERE id = 1
            ')->execute([
                ':token' => $newToken['access_token'],
                ':expires_at' => date('Y-m-d H:i:s', time() + $newToken['expires_in']),
            ]);
            return $newToken['access_token'];
        }

        return null;
    }

    /**
     * Update sync status
     */
    public function updateSyncStatus(string $status, ?string $errorMessage = null): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE google_classroom_settings 
            SET sync_status = :status,
                sync_error_message = :error,
                last_sync_at = NOW(),
                updated_at = NOW()
            WHERE id = 1
        ');

        return $stmt->execute([
            ':status' => $status,
            ':error' => $errorMessage,
        ]);
    }

    /**
     * Initialize settings (first time setup)
     */
    public function initialize(array $data): int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO google_classroom_settings (
                client_id, client_secret, redirect_uri, is_enabled
            ) VALUES (
                :client_id, :client_secret, :redirect_uri, 0
            )
        ');

        $result = $stmt->execute([
            ':client_id' => $data['client_id'] ?? '',
            ':client_secret' => $data['client_secret'] ?? '',
            ':redirect_uri' => $data['redirect_uri'] ?? '',
        ]);

        return $result ? (int) $this->pdo->lastInsertId() : 0;
    }

    /**
     * Enable Google Classroom integration
     */
    public function enableIntegration(): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE google_classroom_settings 
            SET is_enabled = 1,
                updated_at = NOW()
            WHERE id = 1
        ');

        return $stmt->execute();
    }

    /**
     * Disable Google Classroom integration
     */
    public function disableIntegration(): bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE google_classroom_settings 
            SET is_enabled = 0,
                updated_at = NOW()
            WHERE id = 1
        ');

        return $stmt->execute();
    }

    /**
     * Get sync logs
     */
    public function getSyncLogs(int $limit = 50): array
    {
        $limit = min($limit, 100);

        $stmt = $this->pdo->prepare('
            SELECT sl.*,
                   m.kelas_id,
                   k.nama_kelas
            FROM google_classroom_sync_logs sl
            LEFT JOIN google_classroom_mapping m ON sl.google_classroom_mapping_id = m.id
            LEFT JOIN kelas k ON m.kelas_id = k.id
            ORDER BY sl.created_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($logs as &$log) {
            $payload = $this->decodeSyncLogMessage((string) ($log['message'] ?? ''));
            $log['action_label'] = $this->formatSyncActionLabel((string) ($log['action'] ?? ''));
            $log['status_label'] = $this->formatSyncStatusLabel((string) ($log['status'] ?? ''));
            $log['summary_message'] = $this->formatSyncLogSummary(
                (string) ($log['action'] ?? ''),
                $payload,
                (string) ($log['message'] ?? ''),
            );
            $log['summary_records'] = $this->formatSyncLogRecords(
                (string) ($log['action'] ?? ''),
                $payload,
                (int) ($log['records_processed'] ?? 0),
                (int) ($log['records_failed'] ?? 0)
            );
            $log['summary_errors'] = $this->formatSyncLogErrors($payload);
        }
        unset($log);

        return $logs;
    }

    private function decodeSyncLogMessage(string $rawMessage): ?array
    {
        if ($rawMessage === '') {
            return null;
        }

        $decoded = json_decode($rawMessage, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function formatSyncActionLabel(string $action): string
    {
        return match ($action) {
            'grades_sync' => 'Sinkronisasi Nilai',
            'roster_sync' => 'Sinkronisasi Roster',
            'roster_push' => 'Dorong Roster',
            'materials_sync' => 'Sinkronisasi Materi',
            default => $action !== '' ? $action : '-',
        };
    }

    private function formatSyncStatusLabel(string $status): string
    {
        return match ($status) {
            'success' => 'Berhasil',
            'partial' => 'Sebagian',
            'failed' => 'Gagal',
            default => $status !== '' ? $status : '-',
        };
    }

    private function extractSyncErrors(?array $payload): array
    {
        if (!is_array($payload) || !isset($payload['errors'])) {
            return [];
        }

        $errors = $payload['errors'];
        if (!is_array($errors)) {
            return [];
        }

        $cleaned = [];
        foreach ($errors as $error) {
            if (is_array($error)) {
                $error = (string) ($error['message'] ?? json_encode($error));
            }

            if (!is_string($error)) {
                continue;
            }

            $line = trim($error);
            if ($line === '') {
                continue;
            }

            $line = preg_replace('/^Siswa\s+ID\s+\d+\s*:\s*/i', '', $line) ?? $line;
            $line = preg_replace('/\s+/', ' ', $line) ?? $line;
            if (strlen($line) > 120) {
                $line = substr($line, 0, 117) . '...';
            }

            $cleaned[] = $line;
        }

        return $cleaned;
    }

    private function formatSyncLogErrors(?array $payload): string
    {
        $errors = $this->extractSyncErrors($payload);
        if (empty($errors)) {
            return '';
        }

        $preview = array_slice($errors, 0, 2);
        $result = implode(' | ', $preview);

        if (count($errors) > 2) {
            $result .= ' | +' . (count($errors) - 2) . ' lainnya';
        }

        return $result;
    }

    private function formatSyncLogSummary(
        string $action,
        ?array $payload,
        string $fallbackMessage,
    ): string {
        if ($payload === null) {
            return $fallbackMessage !== '' ? $fallbackMessage : '-';
        }

        $segments = [];

        if ($action === 'grades_sync') {
            if (isset($payload['grades_synced'])) {
                $segments[] = (int) $payload['grades_synced'] . ' nilai dipush';
            }
            if (!empty($payload['grades_skipped'])) {
                $segments[] = (int) $payload['grades_skipped'] . ' dilewati';
            }
        }

        if ($action === 'roster_sync') {
            if (isset($payload['students_synced'])) {
                $segments[] = (int) $payload['students_synced'] . ' siswa';
            }
            if (isset($payload['teachers_synced'])) {
                $segments[] = (int) $payload['teachers_synced'] . ' guru';
            }
        }

        if ($action === 'roster_push') {
            if (isset($payload['students_pushed'])) {
                $segments[] = (int) $payload['students_pushed'] . ' siswa didorong';
            }
            if (isset($payload['teachers_pushed'])) {
                $segments[] = (int) $payload['teachers_pushed'] . ' guru didorong';
            }
        }

        if ($action === 'materials_sync' && isset($payload['pushed'])) {
            $segments[] = (int) $payload['pushed'] . ' materi dipush';
        }

        $errors = $this->extractSyncErrors($payload);
        $errorCount = count($errors);

        if ($errorCount > 0) {
            $errorPreview = $errors[0] ?? '';
            if ($errorPreview !== '') {
                $segments[] = $errorCount . ' error: ' . $errorPreview;
            } else {
                $segments[] = $errorCount . ' error';
            }
        }

        return !empty($segments)
            ? implode(' • ', $segments)
            : ($fallbackMessage !== '' ? $fallbackMessage : '-');
    }

    private function formatSyncLogRecords(
        string $action,
        ?array $payload,
        int $processed,
        int $failed,
    ): string {
        if ($action === 'grades_sync' && $payload !== null) {
            $synced = (int) ($payload['grades_synced'] ?? 0);
            $skipped = (int) ($payload['grades_skipped'] ?? 0);

            return sprintf(
                '%d total • %d push • %d skip • %d fail',
                $processed,
                $synced,
                $skipped,
                $failed,
            );
        }

        return sprintf('%d/%d', $processed, $failed);
    }
}
