<?php

/**
 * SiswaOrtuModel — penghubung siswa ↔ akun ortu (users.role = 'ortu').
 *
 * Dipakai untuk notifikasi absensi: setiap siswa check-in (scan QR,
 * absen manual portal, atau absensi kelas oleh guru), akun ortu yang
 * terhubung mendapat notifikasi in-app.
 */
class SiswaOrtuModel extends Model
{
    protected string $table = 'siswa_ortu';

    /**
     * Daftar akun ortu yang terhubung ke satu siswa.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOrtuBySiswa(int $siswaId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT so.id, so.hubungan, u.id AS user_id, u.nama_lengkap, u.email'
            . ' FROM ' . $this->table . ' so'
            . ' INNER JOIN users u ON u.id = so.user_id'
            . ' WHERE so.siswa_id = :siswa_id AND so.deleted_at IS NULL'
            . ' AND u.deleted_at IS NULL AND u.is_active = 1'
            . ' ORDER BY so.id ASC'
        );
        $stmt->execute([':siswa_id' => $siswaId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Daftar siswa yang terhubung ke satu akun ortu.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSiswaByOrtu(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT so.id, so.hubungan, s.id AS siswa_id, s.nisn, s.nis,'
            . ' u.nama_lengkap'
            . ' FROM ' . $this->table . ' so'
            . ' INNER JOIN siswa s ON s.id = so.siswa_id AND s.deleted_at IS NULL'
            . ' INNER JOIN users u ON u.id = s.user_id'
            . ' WHERE so.user_id = :user_id AND so.deleted_at IS NULL'
            . ' ORDER BY u.nama_lengkap ASC'
        );
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Hubungkan akun ortu ke siswa (idempotent — relasi lama yang sudah
     * dihapus akan diaktifkan kembali).
     */
    public function link(int $siswaId, int $userId, string $hubungan = 'ortu'): bool
    {
        $hubungan = in_array($hubungan, ['ayah', 'ibu', 'wali'], true)
            ? $hubungan
            : 'ortu';

        // Relasi sudah ada (aktif atau terhapus)? -> aktifkan + update
        $stmt = $this->pdo->prepare(
            'SELECT id FROM ' . $this->table
            . ' WHERE siswa_id = :siswa_id AND user_id = :user_id LIMIT 1'
        );
        $stmt->execute([':siswa_id' => $siswaId, ':user_id' => $userId]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $stmt = $this->pdo->prepare(
                'UPDATE ' . $this->table
                . ' SET hubungan = :hubungan, deleted_at = NULL, updated_at = NOW()'
                . ' WHERE id = :id'
            );

            return $stmt->execute([':hubungan' => $hubungan, ':id' => $existing['id']]);
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO ' . $this->table . ' (siswa_id, user_id, hubungan)'
            . ' VALUES (:siswa_id, :user_id, :hubungan)'
        );

        return $stmt->execute([
            ':siswa_id' => $siswaId,
            ':user_id'  => $userId,
            ':hubungan' => $hubungan,
        ]);
    }

    /**
     * Putuskan hubungan ortu ↔ siswa (soft delete).
     */
    public function unlink(int $siswaId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE ' . $this->table . ' SET deleted_at = NOW(), updated_at = NOW()'
            . ' WHERE siswa_id = :siswa_id AND user_id = :user_id'
            . ' AND deleted_at IS NULL'
        );

        return $stmt->execute([':siswa_id' => $siswaId, ':user_id' => $userId]);
    }
}
