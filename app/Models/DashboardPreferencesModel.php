<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * DashboardPreferencesModel — User Dashboard Analytics Preferences
 * ═══════════════════════════════════════════════════════════════════════════
 * Menangani preferensi admin tentang analytics mana yang ditampilkan di dashboard
 * ═══════════════════════════════════════════════════════════════════════════
*/

class DashboardPreferencesModel extends Model
{
    protected string $table = 'dashboard_preferences';

    /**
     * Get preferences untuk user tertentu
     * Jika belum ada, create default preferences
     *
     * @param int $userId User ID
     *
     * @return array Preferences data
     */
    public function getByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM {$this->table}
            WHERE user_id = :user_id
        ");
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        // Jika belum ada preferences, create default
        if (!$result) {
            $this->createDefault($userId);
            $stmt->execute([':user_id' => $userId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        return $result ?: [];
    }

    /**
     * Create default preferences untuk user baru
     *
     * @param int $userId User ID
     *
     * @return bool
     */
    public function createDefault(int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO {$this->table} 
            (user_id, show_asset_analytics, show_elearning_analytics,
                show_forum_analytics, show_gc_analytics, show_activity_analytics)
            VALUES (:user_id, 1, 1, 1, 1, 1)
            ON DUPLICATE KEY UPDATE user_id = user_id
        ");

        return $stmt->execute([':user_id' => $userId]);
    }

    /**
     * Update preferensi user
     *
     * @param int $userId User ID
     * @param array $preferences Array of preferences to update
     *
     * @return bool
     */
    public function updatePreferences(int $userId, array $preferences): bool
    {
        // Build update query berdasarkan preferences yang diberikan
        $allowed_fields = [
            'show_asset_analytics',
            'show_elearning_analytics',
            'show_forum_analytics',
            'show_gc_analytics',
            'show_activity_analytics',
            'analytics_refresh_interval',
            'custom_settings'
        ];

        $set_clauses = [];
        $params = [':user_id' => $userId];

        foreach ($preferences as $key => $value) {
            if (in_array($key, $allowed_fields)) {
                if ($key === 'custom_settings') {
                    $value = json_encode($value);
                }
                $set_clauses[] = "$key = :$key";
                $params[":$key"] = $value;
            }
        }

        if (empty($set_clauses)) {
            return false;
        }

        // Tambah updated_at
        $set_clause_str = implode(', ', $set_clauses) . ', updated_at = NOW()';

        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET $set_clause_str
            WHERE user_id = :user_id
        ");

        return $stmt->execute($params);
    }

    /**
     * Toggle specific analytics visibility
     *
     * @param int $userId User ID
     * @param string $analyticsType Type of analytics (asset, elearning, forum, gc, activity)
     * @param bool $show Show or hide
     *
     * @return bool
     */
    public function toggleAnalytics(int $userId, string $analyticsType, bool $show): bool
    {
        $field_map = [
            'asset' => 'show_asset_analytics',
            'elearning' => 'show_elearning_analytics',
            'forum' => 'show_forum_analytics',
            'gc' => 'show_gc_analytics',
            'activity' => 'show_activity_analytics',
        ];

        if (!isset($field_map[$analyticsType])) {
            return false;
        }

        $field = $field_map[$analyticsType];
        $stmt = $this->pdo->prepare("
            UPDATE {$this->table}
            SET $field = :show, updated_at = NOW()
            WHERE user_id = :user_id
        ");

        return $stmt->execute([
            ':show' => $show ? 1 : 0,
            ':user_id' => $userId
        ]);
    }

    /**
     * Get analytics yang enabled untuk user
     *
     * @param int $userId User ID
     *
     * @return array List of enabled analytics
     */
    public function getEnabledAnalytics(int $userId): array
    {
        $prefs = $this->getByUserId($userId);
        $enabled = [];

        if ($prefs['show_asset_analytics'] ?? 1) {
            $enabled[] = 'asset';
        }
        if ($prefs['show_elearning_analytics'] ?? 1) {
            $enabled[] = 'elearning';
        }
        if ($prefs['show_forum_analytics'] ?? 1) {
            $enabled[] = 'forum';
        }
        if ($prefs['show_gc_analytics'] ?? 1) {
            $enabled[] = 'gc';
        }
        if ($prefs['show_activity_analytics'] ?? 1) {
            $enabled[] = 'activity';
        }

        return $enabled;
    }
}
