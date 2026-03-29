<?php

/**
 * InventarisModel — Model untuk tabel inventaris
 *
 * Semua operasi database terkait inventaris & aset sekolah ada di sini.
 * Semua query menggunakan Prepared Statement.
 */
class InventarisModel extends Model
{
    protected string $table = 'inventaris';
    protected string $pk    = 'id';

    // ──────────────────────────────────────────────
    // CONSTANTS
    // ──────────────────────────────────────────────

    public const KATEGORI = [
        'mebel'        => 'Mebel / Furnitur',
        'elektronik'   => 'Elektronik',
        'olahraga'     => 'Peralatan Olahraga',
        'perpustakaan' => 'Perpustakaan',
        'laboratorium' => 'Laboratorium',
        'kebersihan'   => 'Kebersihan',
        'alat_tulis'   => 'Alat Tulis Kantor',
        'kendaraan'    => 'Kendaraan',
        'bangunan'     => 'Bangunan / Infrastruktur',
        'lainnya'      => 'Lainnya',
    ];

    public const KONDISI = [
        'baik'         => 'Baik',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat'  => 'Rusak Berat',
    ];

    public const STATUS = [
        'tersedia'    => 'Tersedia',
        'dipinjam'    => 'Dipinjam',
        'perbaikan'   => 'Dalam Perbaikan',
        'dihapuskan'  => 'Dihapuskan',
    ];

    public const SUMBER_DANA = [
        'apbn'    => 'APBN',
        'apbd'    => 'APBD',
        'bos'     => 'Dana BOS',
        'komite'  => 'Komite Sekolah',
        'hibah'   => 'Hibah / Donasi',
        'lainnya' => 'Lainnya',
    ];

    // ──────────────────────────────────────────────
    // READ
    // ──────────────────────────────────────────────

    /**
     * Ambil semua inventaris dengan filter & paginasi
     *
     * @param string $search     Kata kunci pencarian
     * @param string $kategori   Filter kategori
     * @param string $kondisi    Filter kondisi
     * @param string $status     Filter status
     * @param int    $page       Halaman
     * @param int    $perPage    Jumlah per halaman
     * @return array ['data' => [...], 'total' => int]
     */
    public function getFiltered(
        string $search   = '',
        string $kategori = '',
        string $kondisi  = '',
        string $status   = '',
        int    $page     = 1,
        int    $perPage  = 15
    ): array {
        $where  = ['i.deleted_at IS NULL'];
        $params = [];

        if (!empty($search)) {
            $where[]          = '(i.nama_barang LIKE :search OR i.kode_barang LIKE :search OR i.lokasi LIKE :search)';
            $params[':search'] = '%' . $search . '%';
        }
        if (!empty($kategori)) {
            $where[]           = 'i.kategori = :kategori';
            $params[':kategori'] = $kategori;
        }
        if (!empty($kondisi)) {
            $where[]           = 'i.kondisi = :kondisi';
            $params[':kondisi'] = $kondisi;
        }
        if (!empty($status)) {
            $where[]          = 'i.status = :status';
            $params[':status'] = $status;
        }

        $whereClause = implode(' AND ', $where);
        $offset      = ($page - 1) * $perPage;

        // Total count
        $countSql  = "SELECT COUNT(*) FROM inventaris i WHERE {$whereClause}";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        // Data
        $dataSql = "
            SELECT i.*,
                   u.nama_lengkap AS created_by_nama
            FROM inventaris i
            LEFT JOIN users u ON i.created_by = u.id
            WHERE {$whereClause}
            ORDER BY i.created_at DESC
            LIMIT " . (int)$perPage . " OFFSET " . (int)$offset . "
        ";
        $stmt = $this->pdo->prepare($dataSql);
        $stmt->execute($params);

        return [
            'data'  => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    /**
     * Ambil detail inventaris by ID beserta log kondisi
     */
    public function getDetail(int $id): array|false
    {
        $stmt = $this->pdo->prepare("
            SELECT i.*,
                   uc.nama_lengkap AS created_by_nama,
                   uu.nama_lengkap AS updated_by_nama
            FROM inventaris i
            LEFT JOIN users uc ON i.created_by = uc.id
            LEFT JOIN users uu ON i.updated_by = uu.id
            WHERE i.id = :id AND i.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Ambil riwayat perubahan kondisi suatu item
     */
    public function getKondisiLog(int $inventarisId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT l.*,
                   u.nama_lengkap AS user_nama
            FROM inventaris_kondisi_log l
            LEFT JOIN users u ON l.user_id = u.id
            WHERE l.inventaris_id = :id
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([':id' => $inventarisId]);
        return $stmt->fetchAll();
    }

    /**
     * Statistik ringkas untuk dashboard
     */
    public function getStatistik(): array
    {
        $stmt = $this->pdo->query("
            SELECT
                COUNT(*)                                         AS total,
                SUM(kondisi = 'baik')                            AS baik,
                SUM(kondisi = 'rusak_ringan')                    AS rusak_ringan,
                SUM(kondisi = 'rusak_berat')                     AS rusak_berat,
                SUM(status  = 'tersedia')                        AS tersedia,
                SUM(status  = 'perbaikan')                       AS perbaikan,
                SUM(harga_perolehan)                             AS total_nilai,
                SUM(jumlah)                                      AS total_unit
            FROM inventaris
            WHERE deleted_at IS NULL
        ");
        return $stmt->fetch() ?: [];
    }

    /**
     * Statistik per kategori
     */
    public function getStatistikPerKategori(): array
    {
        $stmt = $this->pdo->query("
            SELECT kategori,
                   COUNT(*) AS jumlah_jenis,
                   SUM(jumlah) AS total_unit
            FROM inventaris
            WHERE deleted_at IS NULL
            GROUP BY kategori
            ORDER BY jumlah_jenis DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Cek apakah kode barang sudah ada (untuk validasi)
     */
    public function isKodeBarangExists(string $kode, int $exceptId = 0): bool
    {
        $sql    = "SELECT COUNT(*) FROM inventaris WHERE kode_barang = :kode AND deleted_at IS NULL";
        $params = [':kode' => $kode];
        if ($exceptId > 0) {
            $sql             .= " AND id != :except_id";
            $params[':except_id'] = $exceptId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Generate kode barang otomatis
     * Format: INV-YYYY-XXXX (contoh: INV-2026-0001)
     */
    public function generateKodeBarang(): string
    {
        $year = date('Y');
        $stmt = $this->pdo->prepare("
            SELECT kode_barang FROM inventaris
            WHERE kode_barang LIKE :prefix
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([':prefix' => "INV-{$year}-%"]);
        $last = $stmt->fetchColumn();

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last);
            $seq   = ((int) end($parts)) + 1;
        }
        return sprintf('INV-%s-%04d', $year, $seq);
    }

    // ──────────────────────────────────────────────
    // WRITE
    // ──────────────────────────────────────────────

    /**
     * Simpan inventaris baru
     */
    public function createInventaris(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO inventaris
                (kode_barang, nama_barang, kategori, merk, model, spesifikasi,
                 tahun_pengadaan, sumber_dana, harga_perolehan, jumlah, satuan,
                 kondisi, status, lokasi, keterangan, foto, created_by, updated_by)
            VALUES
                (:kode_barang, :nama_barang, :kategori, :merk, :model, :spesifikasi,
                 :tahun_pengadaan, :sumber_dana, :harga_perolehan, :jumlah, :satuan,
                 :kondisi, :status, :lokasi, :keterangan, :foto, :created_by, :updated_by)
        ");
        $stmt->execute([
            ':kode_barang'     => $data['kode_barang'],
            ':nama_barang'     => $data['nama_barang'],
            ':kategori'        => $data['kategori'],
            ':merk'            => $data['merk']            ?? null,
            ':model'           => $data['model']           ?? null,
            ':spesifikasi'     => $data['spesifikasi']     ?? null,
            ':tahun_pengadaan' => $data['tahun_pengadaan'] ?? null,
            ':sumber_dana'     => $data['sumber_dana']     ?? null,
            ':harga_perolehan' => $data['harga_perolehan'] ?? 0,
            ':jumlah'          => $data['jumlah']          ?? 1,
            ':satuan'          => $data['satuan']          ?? 'unit',
            ':kondisi'         => $data['kondisi']         ?? 'baik',
            ':status'          => $data['status']          ?? 'tersedia',
            ':lokasi'          => $data['lokasi']          ?? null,
            ':keterangan'      => $data['keterangan']      ?? null,
            ':foto'            => $data['foto']            ?? null,
            ':created_by'      => $data['created_by']      ?? null,
            ':updated_by'      => $data['created_by']      ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update inventaris — catat log jika kondisi/status berubah
     */
    public function updateInventaris(int $id, array $data, int $userId): bool
    {
        // Ambil kondisi & status lama dulu
        $old = $this->findById($id);

        $stmt = $this->pdo->prepare("
            UPDATE inventaris SET
                kode_barang     = :kode_barang,
                nama_barang     = :nama_barang,
                kategori        = :kategori,
                merk            = :merk,
                model           = :model,
                spesifikasi     = :spesifikasi,
                tahun_pengadaan = :tahun_pengadaan,
                sumber_dana     = :sumber_dana,
                harga_perolehan = :harga_perolehan,
                jumlah          = :jumlah,
                satuan          = :satuan,
                kondisi         = :kondisi,
                status          = :status,
                lokasi          = :lokasi,
                keterangan      = :keterangan,
                foto            = :foto,
                updated_by      = :updated_by
            WHERE id = :id AND deleted_at IS NULL
        ");
        $ok = $stmt->execute([
            ':kode_barang'     => $data['kode_barang'],
            ':nama_barang'     => $data['nama_barang'],
            ':kategori'        => $data['kategori'],
            ':merk'            => $data['merk']            ?? null,
            ':model'           => $data['model']           ?? null,
            ':spesifikasi'     => $data['spesifikasi']     ?? null,
            ':tahun_pengadaan' => $data['tahun_pengadaan'] ?? null,
            ':sumber_dana'     => $data['sumber_dana']     ?? null,
            ':harga_perolehan' => $data['harga_perolehan'] ?? 0,
            ':jumlah'          => $data['jumlah']          ?? 1,
            ':satuan'          => $data['satuan']          ?? 'unit',
            ':kondisi'         => $data['kondisi'],
            ':status'          => $data['status'],
            ':lokasi'          => $data['lokasi']          ?? null,
            ':keterangan'      => $data['keterangan']      ?? null,
            ':foto'            => $data['foto'],
            ':updated_by'      => $userId,
            ':id'              => $id,
        ]);

        // Catat log jika kondisi atau status berubah
        if ($ok && $old) {
            $kondisiLama = $old['kondisi'];
            $statusLama  = $old['status'];
            $kondisiBaru = $data['kondisi'];
            $statusBaru  = $data['status'];

            if ($kondisiLama !== $kondisiBaru || $statusLama !== $statusBaru) {
                $this->addKondisiLog(
                    $id,
                    $kondisiLama,
                    $kondisiBaru,
                    $statusLama,
                    $statusBaru,
                    $data['keterangan_perubahan'] ?? null,
                    $userId
                );
            }
        }

        return $ok;
    }

    /**
     * Soft delete inventaris
     */
    public function softDelete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE inventaris
            SET deleted_at = NOW(), deleted_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ");
        return $stmt->execute([':id' => $id, ':user_id' => $userId]);
    }

    /**
     * Tambah log perubahan kondisi secara manual
     */
    public function addKondisiLog(
        int     $inventarisId,
        ?string $kondisiLama,
        string  $kondisiBaru,
        ?string $statusLama,
        string  $statusBaru,
        ?string $keterangan,
        int     $userId
    ): void {
        $stmt = $this->pdo->prepare("
            INSERT INTO inventaris_kondisi_log
                (inventaris_id, kondisi_lama, kondisi_baru, status_lama, status_baru, keterangan, user_id)
            VALUES
                (:inventaris_id, :kondisi_lama, :kondisi_baru, :status_lama, :status_baru, :keterangan, :user_id)
        ");
        $stmt->execute([
            ':inventaris_id' => $inventarisId,
            ':kondisi_lama'  => $kondisiLama,
            ':kondisi_baru'  => $kondisiBaru,
            ':status_lama'   => $statusLama,
            ':status_baru'   => $statusBaru,
            ':keterangan'    => $keterangan,
            ':user_id'       => $userId,
        ]);
    }
}
