<?php

/**
 * ════════════════════════════════════════════════════════════════════════════
 * StrukturOrganisasiModel — Jabatan & Pegawai dalam organisasi sekolah
 * ════════════════════════════════════════════════════════════════════════════
 */
class StrukturOrganisasiModel extends Model
{
    protected string $table = 'struktur_organisasi';

    /**
     * Semua jabatan aktif, terurut per tingkat lalu urutan.
     * Nama pegawai: gabung gelar dari tabel guru bila user ditautkan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllStruktur(): array
    {
        $sql = '
            SELECT
                so.id, so.nama_jabatan, so.tingkat, so.parent_id, so.urutan,
                so.pos_x, so.pos_y,
                so.deskripsi, so.user_id, so.nama_pegawai, so.foto_pegawai,
                u.nama_lengkap AS user_nama,
                u.email AS user_email,
                g.foto AS guru_foto,
                TRIM(CONCAT(COALESCE(g.gelar_depan, ""), " ", u.nama_lengkap, " ",
                    COALESCE(g.gelar_belakang, ""))) AS nama_gelar
            FROM struktur_organisasi so
            LEFT JOIN users u ON so.user_id = u.id
            LEFT JOIN guru g ON g.user_id = u.id AND g.deleted_at IS NULL
            WHERE so.deleted_at IS NULL
            ORDER BY so.tingkat ASC, so.urutan ASC, so.id ASC
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Satu jabatan berdasarkan ID.
     *
     * @return array<string, mixed>|false
     */
    public function findById(int $id): array|false
    {
        $sql = '
            SELECT *
            FROM struktur_organisasi
            WHERE id = :id AND deleted_at IS NULL
            LIMIT 1
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->fetch();
    }

    /**
     * Tambah jabatan baru, kembalikan ID-nya.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $sql = '
            INSERT INTO struktur_organisasi
                (nama_jabatan, tingkat, parent_id, urutan, deskripsi, user_id,
                 nama_pegawai, foto_pegawai)
            VALUES
                (:nama_jabatan, :tingkat, :parent_id, :urutan, :deskripsi, :user_id,
                 :nama_pegawai, :foto_pegawai)
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nama_jabatan' => $data['nama_jabatan'],
            ':tingkat' => (int) $data['tingkat'],
            ':parent_id' => (int) ($data['parent_id'] ?? 0),
            ':urutan' => (int) $data['urutan'],
            ':deskripsi' => $data['deskripsi'] ?: null,
            ':user_id' => $data['user_id'] > 0 ? (int) $data['user_id'] : null,
            ':nama_pegawai' => $data['nama_pegawai'] ?: null,
            ':foto_pegawai' => $data['foto_pegawai'] ?: null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Perbarui jabatan.
     *
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $sql = '
            UPDATE struktur_organisasi SET
                nama_jabatan = :nama_jabatan,
                tingkat = :tingkat,
                parent_id = :parent_id,
                urutan = :urutan,
                deskripsi = :deskripsi,
                user_id = :user_id,
                nama_pegawai = :nama_pegawai,
                foto_pegawai = :foto_pegawai
            WHERE id = :id AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':nama_jabatan' => $data['nama_jabatan'],
            ':tingkat' => (int) $data['tingkat'],
            ':parent_id' => (int) ($data['parent_id'] ?? 0),
            ':urutan' => (int) $data['urutan'],
            ':deskripsi' => $data['deskripsi'] ?: null,
            ':user_id' => $data['user_id'] > 0 ? (int) $data['user_id'] : null,
            ':nama_pegawai' => $data['nama_pegawai'] ?: null,
            ':foto_pegawai' => $data['foto_pegawai'] ?: null,
            ':id' => $id,
        ]);
    }

    /**
     * Soft delete jabatan.
     */
    public function softDelete(int $id): bool
    {
        $sql = '
            UPDATE struktur_organisasi
            SET deleted_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([':id' => $id]);
    }

    /**
     * Simpan posisi kartu (mode mindmap) untuk banyak jabatan sekaligus.
     *
     * @param array<int, array{id: int, x: int, y: int}> $list
     */
    public function updatePosisi(array $list): bool
    {
        $sql = '
            UPDATE struktur_organisasi
            SET pos_x = :x, pos_y = :y
            WHERE id = :id AND deleted_at IS NULL
        ';
        $stmt = $this->pdo->prepare($sql);
        $this->pdo->beginTransaction();
        try {
            foreach ($list as $item) {
                $stmt->execute([
                    ':x' => (int) $item['x'],
                    ':y' => (int) $item['y'],
                    ':id' => (int) $item['id'],
                ]);
            }
            $this->pdo->commit();

            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();

            return false;
        }
    }

    /**
     * Hapus semua posisi manual (kembali ke bagan otomatis).
     */
    public function resetPosisi(): bool
    {
        $sql = '
            UPDATE struktur_organisasi
            SET pos_x = NULL, pos_y = NULL
            WHERE deleted_at IS NULL
        ';

        return $this->pdo->exec($sql) !== false;
    }
}
