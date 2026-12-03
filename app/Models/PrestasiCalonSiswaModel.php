<?php

/**
 * PrestasiCalonSiswaModel
 * Mengelola penilaian khusus bukti prestasi calon PPDB.
 */
class PrestasiCalonSiswaModel extends Model
{
    protected string $table = 'prestasi_calon_siswa';
    protected string $pk = 'id';
    protected bool $softDelete = false;

    /**
     * Daftar jenis berkas bukti prestasi dari dashboard calon.
     */
    public function getJenisBuktiPrestasi(): array
    {
        return [
            'prestasi_olimpiade',
            'prestasi_lomba_kabupaten',
            'prestasi_lomba_provinsi',
            'prestasi_lomba_nasional',
            'prestasi_pelatihan',
            'prestasi_kursus_bahasa',
        ];
    }

    public function getMasterJenisPrestasi(): array
    {
        $sql = '
            SELECT jenis_prestasi, tingkat, poin_base
            FROM poin_prestasi_master
            WHERE aktif = 1
            ORDER BY jenis_prestasi ASC, tingkat ASC
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBuktiPanelRows(int $seleksiId, string $search = ''): array
    {
        $params = [':seleksi_id' => $seleksiId];
        $jenis = $this->getJenisBuktiPrestasi();

        $inPlaceholders = [];
        foreach ($jenis as $i => $val) {
            $key = ':jenis_' . $i;
            $inPlaceholders[] = $key;
            $params[$key] = $val;
        }

        $where = '
            b.deleted_at IS NULL
            AND cs.deleted_at IS NULL
            AND b.jenis_berkas IN (' . implode(',', $inPlaceholders) . ')
            AND EXISTS (
                SELECT 1
                FROM nilai_calon_ppdb n
                WHERE n.calon_id = b.calon_id
                  AND n.seleksi_id = :seleksi_id
                  AND n.deleted_at IS NULL
            )
        ';

        if ($search !== '') {
            $where .= ' AND (cs.nama_lengkap LIKE :search_nama OR cs.email LIKE :search_email)';
            $like = '%' . $search . '%';
            $params[':search_nama'] = $like;
            $params[':search_email'] = $like;
        }

        $sql = "
            SELECT
                b.id AS berkas_id,
                b.calon_id,
                b.jenis_berkas,
                b.file_path,
                b.nama_file_original,
                b.mime_type,
                b.status AS status_berkas,
                b.uploaded_at,
                cs.nama_lengkap,
                cs.email,
                pcs.id AS prestasi_id,
                pcs.jenis_prestasi,
                pcs.tingkat,
                pcs.peringkat,
                pcs.poin_prestasi,
                pcs.tanggal_pencapaian,
                pcs.catatan_verifikasi,
                pcs.verified,
                u.nama_lengkap AS verified_by_nama,
                pcs.verified_at
            FROM berkas_calon b
            INNER JOIN calon_siswa cs ON cs.id = b.calon_id
            LEFT JOIN prestasi_calon_siswa pcs
                   ON pcs.calon_siswa_id = b.calon_id
                  AND pcs.sertifikat_file = b.file_path
                  AND pcs.is_deleted = 0
            LEFT JOIN users u ON u.id = pcs.verified_by
            WHERE {$where}
            ORDER BY b.uploaded_at DESC, b.id DESC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function upsertNilaiKhususByBerkas(
        int $berkasId,
        string $jenisPrestasi,
        string $tingkat,
        string $peringkat,
        int $poinPrestasi,
        string $catatan,
        int $verifiedBy,
        ?string $tanggalPencapaian = null
    ): bool {
        $bukti = $this->findBuktiPrestasiById($berkasId);
        if (!$bukti) {
            return false;
        }

        $tanggal = $tanggalPencapaian ?: date('Y-m-d');
        $judul = $this->mapJudulFromJenisBerkas((string) $bukti['jenis_berkas']);
        $deskripsi = 'Penilaian khusus bukti prestasi oleh panitia/guru PPDB';

        $existing = $this->findPrestasiByCalonAndFile(
            (int) $bukti['calon_id'],
            (string) $bukti['file_path']
        );

        if ($existing) {
            $sql = '
                UPDATE prestasi_calon_siswa
                SET jenis_prestasi = :jenis_prestasi,
                    tingkat = :tingkat,
                    judul_prestasi = :judul_prestasi,
                    deskripsi = :deskripsi,
                    peringkat = :peringkat,
                    tanggal_pencapaian = :tanggal_pencapaian,
                    poin_prestasi = :poin_prestasi,
                    verified = 1,
                    verified_by = :verified_by,
                    verified_at = NOW(),
                    catatan_verifikasi = :catatan,
                    is_deleted = 0,
                    updated_at = NOW()
                WHERE id = :id
            ';

            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                ':jenis_prestasi' => $jenisPrestasi,
                ':tingkat' => $tingkat,
                ':judul_prestasi' => $judul,
                ':deskripsi' => $deskripsi,
                ':peringkat' => $peringkat,
                ':tanggal_pencapaian' => $tanggal,
                ':poin_prestasi' => $poinPrestasi,
                ':verified_by' => $verifiedBy,
                ':catatan' => $catatan,
                ':id' => (int) $existing['id'],
            ]);
        }

        $sql = '
            INSERT INTO prestasi_calon_siswa (
                calon_siswa_id,
                jenis_prestasi,
                tingkat,
                judul_prestasi,
                deskripsi,
                peringkat,
                tanggal_pencapaian,
                sertifikat_file,
                poin_prestasi,
                verified,
                verified_by,
                verified_at,
                catatan_verifikasi,
                is_deleted,
                created_at,
                updated_at
            ) VALUES (
                :calon_siswa_id,
                :jenis_prestasi,
                :tingkat,
                :judul_prestasi,
                :deskripsi,
                :peringkat,
                :tanggal_pencapaian,
                :sertifikat_file,
                :poin_prestasi,
                1,
                :verified_by,
                NOW(),
                :catatan,
                0,
                NOW(),
                NOW()
            )
        ';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':calon_siswa_id' => (int) $bukti['calon_id'],
            ':jenis_prestasi' => $jenisPrestasi,
            ':tingkat' => $tingkat,
            ':judul_prestasi' => $judul,
            ':deskripsi' => $deskripsi,
            ':peringkat' => $peringkat,
            ':tanggal_pencapaian' => $tanggal,
            ':sertifikat_file' => (string) $bukti['file_path'],
            ':poin_prestasi' => $poinPrestasi,
            ':verified_by' => $verifiedBy,
            ':catatan' => $catatan,
        ]);
    }

    private function findBuktiPrestasiById(int $berkasId): array|false
    {
        $jenis = $this->getJenisBuktiPrestasi();
        $params = [':id' => $berkasId];
        $inPlaceholders = [];

        foreach ($jenis as $i => $val) {
            $key = ':jenis_' . $i;
            $inPlaceholders[] = $key;
            $params[$key] = $val;
        }

        $sql = '
            SELECT id, calon_id, jenis_berkas, file_path
            FROM berkas_calon
            WHERE id = :id
              AND deleted_at IS NULL
              AND jenis_berkas IN (' . implode(',', $inPlaceholders) . ')
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    private function findPrestasiByCalonAndFile(int $calonId, string $filePath): array|false
    {
        $sql = '
            SELECT id
            FROM prestasi_calon_siswa
            WHERE calon_siswa_id = :calon_id
              AND sertifikat_file = :sertifikat_file
              AND is_deleted = 0
            LIMIT 1
        ';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':calon_id' => $calonId,
            ':sertifikat_file' => $filePath,
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    private function mapJudulFromJenisBerkas(string $jenisBerkas): string
    {
        return match ($jenisBerkas) {
            'prestasi_olimpiade' => 'Bukti Mengikuti Olimpiade',
            'prestasi_lomba_kabupaten' => 'Bukti Lomba Tingkat Kabupaten',
            'prestasi_lomba_provinsi' => 'Bukti Lomba Tingkat Provinsi',
            'prestasi_lomba_nasional' => 'Bukti Lomba Tingkat Nasional',
            'prestasi_pelatihan' => 'Bukti Pelatihan',
            'prestasi_kursus_bahasa' => 'Bukti Kursus Bahasa',
            default => 'Bukti Prestasi',
        };
    }
}
