<?php

/**
 * ChatPermissionService
 * Service untuk mengecek permission akses chat berdasar RBAC
 */
class ChatPermissionService
{
    private $userModel;
    private $pdo;
    public function __construct()
    {
        // Load database connection (singleton dari database.php)
        require_once APP_PATH . '/Config/database.php';
        $this->pdo = getDbConnection();
        $this->userModel = new UserModel();
    }

    /**
     * Cek apakah user A bisa initiate chat dengan user B
     *
     * Rules:
     * - Guru bisa chat dengan guru, siswa (yang diajar), orang tua (siswa yang diajar)
     * - Siswa bisa chat dengan guru (guru mereka), orang tua sendiri
     * - Orang tua bisa chat dengan guru (guru anak), kepala sekolah
     * - Admin bisa chat dengan siapa aja
     */
    public function canInitiateChat(int $userId, int $targetUserId): bool
    {
        // Jangan chat dengan diri sendiri
        if ($userId === $targetUserId) {
            return false;
        }

        $user = $this->userModel->findById($userId);
        $target = $this->userModel->findById($targetUserId);
        if (!$user || !$target) {
            return false;
        }

        // Cek apakah di-block
        if ($this->isBlocked($userId, $targetUserId)) {
            return false;
        }

        $userRole = $user['role'];
        $targetRole = $target['role'];
        // Guru bisa chat siapa aja (dalam wilayah ajar)
        if ($userRole === 'guru') {
            if ($targetRole === 'guru') {
                return true;
            } // guru ↔ guru
            if ($targetRole === 'admin') {
                return true;
            } // guru ↔ admin

            if ($targetRole === 'siswa') {
                return $this->isSiswaAjar($userId, $targetUserId);
                // hanya siswa yang diajar
            }

            if ($targetRole === 'ortu') {
                return $this->isOrangTuaSiswaAjar($userId, $targetUserId);
                // ortu siswa yang diajar
            }

            return false;
        }

        // Siswa hanya bisa chat guru & orang tua sendiri
        if ($userRole === 'siswa') {
            if ($targetRole === 'guru') {
                return $this->isSiswaAjar($targetUserId, $userId);
                // target adalah guru saya
            }
            if ($targetRole === 'ortu') {
                return $this->isOrangTuaSaya($userId, $targetUserId);
                // target adalah ortu saya
            }
            return false;
        }

        // Orang tua bisa chat guru & admin
        if ($userRole === 'ortu') {
            if ($targetRole === 'guru') {
                return $this->isGuruAnakSaya($userId, $targetUserId);
                // target adalah guru anak
            }
            if ($targetRole === 'admin') {
                return true;
            } // ortu ↔ admin
            return false;
        }

        // Admin bisa chat siapa aja
        if ($userRole === 'admin') {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah user bisa baca conversation
     */
    public function canReadConversation(int $userId, int $conversationId): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT 1 FROM conversation_members
            WHERE conversation_id = :conv_id
            AND user_id = :user_id
            AND deleted_at IS NULL
        ');
        $stmt->execute([
            ':conv_id' => $conversationId,
            ':user_id' => $userId,
        ]);
        return (bool) $stmt->fetch();
    }

    /**
     * Cek apakah user bisa kirim pesan
     */
    public function canSendMessage(int $userId, int $conversationId): bool
    {
        // Harus member yang tidak di-mute dan tidak left
        $stmt = $this->pdo->prepare('
            SELECT is_muted FROM conversation_members
            WHERE conversation_id = :conv_id
            AND user_id = :user_id
            AND left_at IS NULL
            AND deleted_at IS NULL
        ');
        $stmt->execute([
            ':conv_id' => $conversationId,
            ':user_id' => $userId,
        ]);
        $member = $stmt->fetch();
        return $member && !$member['is_muted'];
    }

    /**
     * Cek apakah user bisa delete message
     * - Owner pesan bisa delete sendiri
     * - Owner/moderator conversation bisa delete pesan user lain
     */
    public function canDeleteMessage(int $userId, int $messageId, int $conversationId): bool
    {
        $messageModel = new MessageModel();
        $message = $messageModel->findById($messageId);
        if (!$message) {
            return false;
        }

        // Owner pesan bisa delete
        if ($message['sender_id'] === $userId) {
            return true;
        }

        // Cek apakah user adalah owner/moderator conversation
        $stmt = $this->pdo->prepare('
            SELECT role FROM conversation_members
            WHERE conversation_id = :conv_id AND user_id = :user_id
        ');
        $stmt->execute([
            ':conv_id' => $conversationId,
            ':user_id' => $userId,
        ]);
        $role = $stmt->fetch();
        return $role && in_array($role['role'], ['owner', 'moderator']);
    }

    /**
     * Cek apakah user bisa add/remove member (hanya owner/moderator)
     */
    public function canManageMembers(int $userId, int $conversationId): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT role FROM conversation_members
            WHERE conversation_id = :conv_id AND user_id = :user_id
        ');
        $stmt->execute([
            ':conv_id' => $conversationId,
            ':user_id' => $userId,
        ]);
        $role = $stmt->fetch();
        return $role && in_array($role['role'], ['owner', 'moderator']);
    }

    /**
     * Cek apakah user bisa mute/unmute conversation
     */
    public function canMuteConversation(int $userId, int $conversationId): bool
    {
        return $this->canReadConversation($userId, $conversationId);
    }

    /**
     * Cek apakah siswa adalah siswa ajar guru
     */
    private function isSiswaAjar(int $guruId, int $siswaId): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT 1
            FROM jadwal_pelajaran jp
            JOIN guru g ON g.id = jp.guru_id
            JOIN siswa_kelas sk ON sk.kelas_id = jp.kelas_id
            JOIN siswa s ON s.id = sk.siswa_id
            WHERE g.user_id = :guru_user_id
            AND s.user_id = :siswa_user_id
            AND jp.deleted_at IS NULL
            AND g.deleted_at IS NULL
            AND s.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([
            ':guru_user_id' => $guruId,
            ':siswa_user_id' => $siswaId,
        ]);
        return (bool) $stmt->fetch();
    }

    /**
     * Cek apakah orang tua adalah orang tua saya
     */
    private function isOrangTuaSaya(int $siswaUserId, int $ortuUserId): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT 1 FROM siswa
            WHERE user_id = :siswa_id
            AND parent_user_id = :ortu_id
            AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([
            ':siswa_id' => $siswaUserId,
            ':ortu_id' => $ortuUserId,
        ]);
        return (bool) $stmt->fetch();
    }

    /**
     * Cek apakah orang tua adalah orang tua siswa yang guru ajar
     */
    private function isOrangTuaSiswaAjar(int $guruId, int $ortuUserId): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT 1
            FROM siswa s
            JOIN siswa_kelas sk ON sk.siswa_id = s.id
            JOIN jadwal_pelajaran jp ON jp.kelas_id = sk.kelas_id
            JOIN guru g ON g.id = jp.guru_id
            WHERE s.parent_user_id = :ortu_id
            AND g.user_id = :guru_user_id
            AND s.deleted_at IS NULL
            AND jp.deleted_at IS NULL
            AND g.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([
            ':ortu_id' => $ortuUserId,
            ':guru_user_id' => $guruId,
        ]);
        return (bool) $stmt->fetch();
    }

    /**
     * Cek apakah guru adalah guru anak
     */
    private function isGuruAnakSaya(int $ortuUserId, int $guruId): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT 1
            FROM siswa s
            JOIN siswa_kelas sk ON sk.siswa_id = s.id
            JOIN jadwal_pelajaran jp ON jp.kelas_id = sk.kelas_id
            JOIN guru g ON g.id = jp.guru_id
            WHERE s.parent_user_id = :ortu_id
            AND g.user_id = :guru_user_id
            AND s.deleted_at IS NULL
            AND jp.deleted_at IS NULL
            AND g.deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([
            ':ortu_id' => $ortuUserId,
            ':guru_user_id' => $guruId,
        ]);
        return (bool) $stmt->fetch();
    }

    /**
     * Cek apakah user di-block oleh target
     */
    private function isBlocked(int $userId, int $targetUserId): bool
    {
        $stmt = $this->pdo->prepare('
            SELECT 1 FROM blocked_users
            WHERE blocker_id = :blocker AND blocked_id = :blocked
            LIMIT 1
        ');
        $stmt->execute([
            ':blocker' => $targetUserId,
            ':blocked' => $userId,
        ]);
        return (bool) $stmt->fetch();
    }
}
