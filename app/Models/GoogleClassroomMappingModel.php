<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════
 * GoogleClassroomMappingModel — Class to Google Classroom Mapping
 * ═══════════════════════════════════════════════════════════════════════════
 * Manage relationships between local classes and Google Classroom courses
 * ═══════════════════════════════════════════════════════════════════════════
*/

class GoogleClassroomMappingModel extends Model
{
    protected string $table = 'google_classroom_mapping';
    protected bool $softDelete = true;

    /**
     * Get mapping by kelas_id
     */
    public function getByKelasId(int $kelasId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM google_classroom_mapping 
            WHERE kelas_id = :kelas_id AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':kelas_id' => $kelasId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get mapping by Google Classroom ID
     */
    public function getByGoogleClassroomId(string $googleClassroomId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM google_classroom_mapping 
            WHERE google_classroom_id = :id AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':id' => $googleClassroomId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Get all pending sync mappings
     */
    public function getPendingSync(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare("
            SELECT m.*, k.nama_kelas
            FROM google_classroom_mapping m
            LEFT JOIN kelas k ON m.kelas_id = k.id
            WHERE m.sync_status = 'pending' AND m.deleted_at IS NULL
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find any row by kelas_id, including soft-deleted (for UNIQUE conflict resolution)
     */
    public function findAnyByKelasId(int $kelasId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM google_classroom_mapping WHERE kelas_id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $kelasId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Find any row by google_classroom_id, including soft-deleted (for UNIQUE conflict resolution)
     */
    public function findAnyByGcId(string $gcId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM google_classroom_mapping WHERE google_classroom_id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $gcId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Restore a soft-deleted row with new kelas_id and gc_id values.
     * Used to reclaim UNIQUE slots held by soft-deleted rows.
     * Returns the row id.
     */
    public function restoreMapping(
        int $id,
        int $kelasId,
        string $gcId,
        string $syncStatus = 'pending',
    ): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_mapping
            SET kelas_id             = :kelas_id,
                google_classroom_id  = :gc_id,
                sync_status          = :status,
                deleted_at           = NULL,
                mapped_at            = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id'       => $id,
            ':kelas_id' => $kelasId,
            ':gc_id'    => $gcId,
            ':status'   => $syncStatus,
        ]);
    }

    /**
     * "Free" a soft-deleted row's UNIQUE slot by mangling its gc_id.
     * Called when two different soft-deleted rows conflict during a restore.
     */
    public function freeDeletedGcSlot(int $id): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_mapping
            SET google_classroom_id = CONCAT('_freed_', id, '_', UNIX_TIMESTAMP())
            WHERE id = :id AND deleted_at IS NOT NULL
        ");
        $stmt->execute([':id' => $id]);
    }

    /**
     * Create new mapping
     */
    public function createMapping(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO google_classroom_mapping (
                kelas_id, google_classroom_id, google_section_id, google_owner_email, sync_status
            ) VALUES (
                :kelas_id, :gid, :section_id, :owner_email, :status
            )
        ");

        $result = $stmt->execute([
            ':kelas_id' => $data['kelas_id'],
            ':gid' => $data['google_classroom_id'],
            ':section_id' => $data['google_section_id'] ?? null,
            ':owner_email' => $data['google_owner_email'] ?? null,
            ':status' => $data['sync_status'] ?? 'pending'
        ]);

        return $result ? (int)$this->pdo->lastInsertId() : 0;
    }

    /**
     * Update sync status
     */
    public function updateSyncStatus(int $id, string $status): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_mapping 
            SET sync_status = :status, last_sync_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([':id' => $id, ':status' => $status]);
    }

    /**
     * Get all mappings (all sync statuses)
     */
    public function getAllSynced(): array
    {
        $stmt = $this->pdo->prepare("
            SELECT m.*, k.nama_kelas AS kelas_name
            FROM google_classroom_mapping m
            LEFT JOIN kelas k ON m.kelas_id = k.id
            WHERE m.deleted_at IS NULL
            ORDER BY m.mapped_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get mapping by ID
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM google_classroom_mapping 
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Soft delete a mapping
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE google_classroom_mapping 
            SET deleted_at = NOW()
            WHERE id = :id
        ");
        return $stmt->execute([':id' => $id]);
    }
}
