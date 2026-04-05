<?php

/**
 * PanitiaModel
 * Model untuk tabel ppdb_panitia
 *
 * Mengelola daftar guru yang ditunjuk sebagai Panitia PPDB.
 * Soft-delete support: deleted_at IS NULL = aktif sebagai panitia.
 */

class PanitiaModel extends Model
{
    protected string $table    = 'ppdb_panitia';
    protected string $pk       = 'id';
    protected bool   $softDelete = true;

    /**
     * Ambil semua panitia aktif beserta data guru dan user
     */
    public function getAllWithGuru(): array
    {
        $sql = "
            SELECT
                p.id,
                p.user_id,
                p.created_at,
                u.nama_lengkap,
                u.email,
                CONCAT(
                    COALESCE(g.gelar_depan, ''), ' ',
                    u.nama_lengkap, ' ',
                    COALESCE(g.gelar_belakang, '')
                ) AS nama_lengkap_gelar,
                g.nip,
                g.no_hp,
                admin.nama_lengkap AS ditambahkan_oleh
            FROM ppdb_panitia p
            INNER JOIN users u ON u.id = p.user_id AND u.deleted_at IS NULL
            INNER JOIN guru  g ON g.user_id = p.user_id AND g.deleted_at IS NULL
            LEFT JOIN  users admin ON admin.id = p.created_by
            WHERE p.deleted_at IS NULL
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ambil daftar guru yang BELUM menjadi panitia (untuk dropdown tambah)
     */
    public function getGuruTersedia(): array
    {
        $sql = "
            SELECT
                u.id AS user_id,
                u.nama_lengkap,
                u.email,
                CONCAT(
                    COALESCE(g.gelar_depan, ''), ' ',
                    u.nama_lengkap, ' ',
                    COALESCE(g.gelar_belakang, '')
                ) AS nama_lengkap_gelar
            FROM users u
            INNER JOIN guru g ON g.user_id = u.id AND g.deleted_at IS NULL
            WHERE u.role = 'guru'
              AND u.deleted_at IS NULL
              AND u.id NOT IN (
                  SELECT user_id FROM ppdb_panitia WHERE deleted_at IS NULL
              )
            ORDER BY u.nama_lengkap ASC
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Cek apakah user sudah menjadi panitia aktif
     */
    public function isAlreadyPanitia(int $userId): bool
    {
        $sql = "SELECT id FROM ppdb_panitia WHERE user_id = :uid AND deleted_at IS NULL LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        return (bool)$stmt->fetch();
    }

    /**
     * Cek panitia by user_id (untuk session login)
     */
    public function isPanitia(int $userId): bool
    {
        return $this->isAlreadyPanitia($userId);
    }

    /**
     * Cek apakah user_id adalah guru aktif
     */
    public function isValidGuruUser(int $userId): bool
    {
        $sql = "SELECT u.id FROM users u
                INNER JOIN guru g ON g.user_id = u.id AND g.deleted_at IS NULL
                WHERE u.id = :uid AND u.role = 'guru' AND u.deleted_at IS NULL
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':uid' => $userId]);
        return (bool)$stmt->fetch();
    }

    /**
     * Tambah guru sebagai panitia
     */
    public function addPanitia(int $userId, int $createdBy): bool
    {
        $sql = "
            INSERT INTO ppdb_panitia (user_id, created_by, created_at, updated_at)
            VALUES (:user_id, :created_by, NOW(), NOW())
        ";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':user_id'    => $userId,
            ':created_by' => $createdBy,
        ]);
    }

    /**
     * Soft-delete panitia
     */
    public function removePanitia(int $panitiaId, int $deletedBy): bool
    {
        $sql = "
            UPDATE ppdb_panitia
            SET deleted_at = NOW(),
                deleted_by = :deleted_by
            WHERE id = :id AND deleted_at IS NULL
        ";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $panitiaId, ':deleted_by' => $deletedBy]);
        return $stmt->rowCount() > 0;
    }
}
