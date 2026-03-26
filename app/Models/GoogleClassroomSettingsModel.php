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
        $stmt = $this->pdo->prepare("SELECT * FROM google_classroom_settings LIMIT 1");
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
        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_settings 
            SET client_id = :client_id,
                client_secret = :client_secret,
                updated_at = NOW()
            WHERE id = 1
        ");
        
        return $stmt->execute([
            ':client_id' => $clientId,
            ':client_secret' => $clientSecret
        ]);
    }

    /**
     * Update OAuth2 credentials after authentication
     */
    public function updateTokens(string $accessToken, ?string $refreshToken, int $expiresIn): bool
    {
        $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);
        
        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_settings 
            SET access_token = :access_token,
                refresh_token = COALESCE(:refresh_token, refresh_token),
                access_token_expires_at = :expires_at,
                updated_at = NOW()
            WHERE id = 1
        ");
        
        return $stmt->execute([
            ':access_token' => $accessToken,
            ':refresh_token' => $refreshToken,
            ':expires_at' => $expiresAt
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
            $this->pdo->prepare("
                UPDATE google_classroom_settings 
                SET access_token = :token,
                    access_token_expires_at = :expires_at
                WHERE id = 1
            ")->execute([
                ':token' => $newToken['access_token'],
                ':expires_at' => date('Y-m-d H:i:s', time() + $newToken['expires_in'])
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
        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_settings 
            SET sync_status = :status,
                sync_error_message = :error,
                last_sync_at = NOW(),
                updated_at = NOW()
            WHERE id = 1
        ");
        
        return $stmt->execute([
            ':status' => $status,
            ':error' => $errorMessage
        ]);
    }

    /**
     * Initialize settings (first time setup)
     */
    public function initialize(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO google_classroom_settings (
                client_id, client_secret, redirect_uri, is_enabled
            ) VALUES (
                :client_id, :client_secret, :redirect_uri, 0
            )
        ");
        
        $result = $stmt->execute([
            ':client_id' => $data['client_id'] ?? '',
            ':client_secret' => $data['client_secret'] ?? '',
            ':redirect_uri' => $data['redirect_uri'] ?? ''
        ]);
        
        return $result ? (int)$this->pdo->lastInsertId() : 0;
    }

    /**
     * Enable Google Classroom integration
     */
    public function enableIntegration(): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_settings 
            SET is_enabled = 1,
                updated_at = NOW()
            WHERE id = 1
        ");
        
        return $stmt->execute();
    }

    /**
     * Disable Google Classroom integration
     */
    public function disableIntegration(): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_settings 
            SET is_enabled = 0,
                updated_at = NOW()
            WHERE id = 1
        ");
        
        return $stmt->execute();
    }

    /**
     * Get sync logs
     */
    public function getSyncLogs(int $limit = 50): array
    {
        $limit = min($limit, 100);
        
        $stmt = $this->pdo->prepare("
            SELECT sl.*,
                   m.kelas_id,
                   k.nama_kelas
            FROM google_classroom_sync_logs sl
            LEFT JOIN google_classroom_mapping m ON sl.google_classroom_mapping_id = m.id
            LEFT JOIN kelas k ON m.kelas_id = k.id
            ORDER BY sl.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
