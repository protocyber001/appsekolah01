<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * MapelModel — Model untuk tabel mapel (Mata Pelajaran)
 * ═══════════════════════════════════════════════════════════════════════════
 * CRUD lengkap dengan soft delete, toggle aktif, dan validasi penggunaan.
 * ═══════════════════════════════════════════════════════════════════════════
 */

class MapelModel extends Model
{
    protected string $table = 'mapel';
    protected string $pk = 'id';
    protected bool $softDelete = true;
    
    /**
     * Ambil semua mata pelajaran (dengan filter opsional aktif saja)
     * Include daftar guru pengampu via GROUP_CONCAT
     * 
     * @param bool $aktifSaja Jika true, hanya ambil yang is_active = 1
     * @return array
     */
    public function getAllMapel(bool $aktifSaja = false): array
    {
        $sql = "SELECT m.id, m.kode, m.nama, m.deskripsi, m.is_active,
                       m.created_at, m.updated_at,
                       GROUP_CONCAT(
                           CONCAT(
                               COALESCE(g.gelar_depan, ''), ' ',
                               u.nama_lengkap, ' ',
                               COALESCE(g.gelar_belakang, '')
                           )
                           ORDER BY u.nama_lengkap
                           SEPARATOR ', '
                       ) AS pengampu
                FROM {$this->table} m
                LEFT JOIN guru_mapel gm ON m.id = gm.mapel_id
                LEFT JOIN guru g ON gm.guru_id = g.id AND g.deleted_at IS NULL
                LEFT JOIN users u ON g.user_id = u.id
                WHERE m.deleted_at IS NULL";
        
        if ($aktifSaja) {
            $sql .= " AND m.is_active = 1";
        }
        
        $sql .= " GROUP BY m.id
                  ORDER BY m.nama ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Ambil mapel yang diajarkan di kelas tertentu pada tahun ajaran
     * 
     * @param int $kelasId ID kelas
     * @param int $tahunAjaranId ID tahun ajaran
     * @return array
     */
    public function getMapelByKelas(int $kelasId, int $tahunAjaranId): array
    {
        $sql = "SELECT DISTINCT 
                    m.id,
                    m.kode,
                    m.nama,
                    m.nama AS nama_mapel,
                    m.deskripsi,
                    m.is_active
                FROM mapel m
                JOIN jadwal_pelajaran jp ON m.id = jp.mapel_id
                WHERE jp.kelas_id = :kelas_id
                AND jp.tahun_ajaran_id = :tahun_ajaran_id
                AND m.deleted_at IS NULL
                AND jp.deleted_at IS NULL
                ORDER BY m.nama ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':kelas_id' => $kelasId,
            ':tahun_ajaran_id' => $tahunAjaranId
        ]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Cari mata pelajaran berdasarkan kode mapel
     * 
     * @param string $kode Kode mapel (contoh: MTK, IPA, IND)
     * @return array|false
     */
    public function findByKode(string $kode): array|false
    {
        $sql = "SELECT * FROM {$this->table}
                WHERE kode = :kode
                AND deleted_at IS NULL
                LIMIT 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':kode' => strtoupper($kode)]);
        return $stmt->fetch();
    }
    
    /**
     * Cari mata pelajaran berdasarkan keyword
     * 
     * @param string $keyword Kata kunci pencarian
     * @return array
     */
    public function search(string $keyword): array
    {
        $sql = "SELECT m.*, 
                       GROUP_CONCAT(
                           CONCAT(
                               COALESCE(g.gelar_depan,''),' ',
                               u.nama_lengkap,' ',
                               COALESCE(g.gelar_belakang,'')
                           )
                           ORDER BY u.nama_lengkap
                           SEPARATOR ', '
                       ) AS pengampu
                FROM mapel m
                LEFT JOIN guru_mapel gm ON m.id = gm.mapel_id
                LEFT JOIN guru g ON gm.guru_id = g.id
                          AND g.deleted_at IS NULL
                LEFT JOIN users u ON g.user_id = u.id
                WHERE m.deleted_at IS NULL
                AND (
                    m.nama  LIKE :kw1
                    OR m.kode LIKE :kw2
                    OR u.nama_lengkap LIKE :kw3
                )
                GROUP BY m.id
                ORDER BY m.nama ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':kw1' => '%' . $keyword . '%',
            ':kw2' => '%' . $keyword . '%',  
            ':kw3' => '%' . $keyword . '%'
        ]);
        return $stmt->fetchAll();
    }
    
    /**
     * Toggle status aktif/nonaktif mata pelajaran
     * 
     * @param int $id ID mata pelajaran
     * @return bool
     */
    public function toggleAktif(int $id): bool
    {
        $sql = "UPDATE {$this->table}
                SET is_active = IF(is_active = 1, 0, 1),
                    updated_at = NOW()
                WHERE id = :id
                AND deleted_at IS NULL";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    /**
     * Cek apakah mata pelajaran masih digunakan di jadwal
     * 
     * @param int $id ID mata pelajaran
     * @return bool
     */
    public function isUsedByJadwal(int $id): bool
    {
        $sql = "SELECT COUNT(*) as total
                FROM jadwal_pelajaran
                WHERE mapel_id = :id
                AND deleted_at IS NULL";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        
        return ($result['total'] ?? 0) > 0;
    }
    
    /**
     * Hitung berapa jadwal yang menggunakan mapel ini
     * 
     * @param int $id ID mata pelajaran
     * @return int
     */
    public function countUsageInJadwal(int $id): int
    {
        $sql = "SELECT COUNT(*) as total
                FROM jadwal_pelajaran
                WHERE mapel_id = :id
                AND deleted_at IS NULL";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        
        return (int)($result['total'] ?? 0);
    }
    
    /**
     * Ambil semua mapel yang aktif (untuk dropdown)
     * 
     * @return array
     */
    public function getAktif(): array
    {
        return $this->getAllMapel(true);
    }
    
    /**
     * Cek apakah kode mapel sudah digunakan
     * 
     * @param string $kode Kode mapel
     * @param int|null $excludeId ID yang dikecualikan (untuk update)
     * @return bool
     */
    public function isKodeExists(string $kode, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) as total
                FROM {$this->table}
                WHERE kode = :kode
                AND deleted_at IS NULL";
        
        if ($excludeId !== null) {
            $sql .= " AND id != :id";
        }
        
        $stmt = $this->pdo->prepare($sql);
        $params = [':kode' => strtoupper($kode)];
        
        if ($excludeId !== null) {
            $params[':id'] = $excludeId;
        }
        
        $stmt->execute($params);
        $result = $stmt->fetch();
        
        return ($result['total'] ?? 0) > 0;
    }
    
    /**
     * Ambil daftar guru yang mengampu mata pelajaran tertentu
     * 
     * @param int $mapelId ID mata pelajaran
     * @return array Array of guru with columns: id, nama_lengkap, gelar_depan, gelar_belakang
     */
    public function getGuruByMapel(int $mapelId): array
    {
        $sql = "SELECT g.id, u.nama_lengkap,
                       g.gelar_depan, g.gelar_belakang,
                       CONCAT(
                           COALESCE(g.gelar_depan, ''), ' ',
                           u.nama_lengkap, ' ',
                           COALESCE(g.gelar_belakang, '')
                       ) AS nama_lengkap_gelar
                FROM guru_mapel gm
                JOIN guru g ON gm.guru_id = g.id
                JOIN users u ON g.user_id = u.id
                WHERE gm.mapel_id = :mapel_id
                AND g.deleted_at IS NULL
                ORDER BY u.nama_lengkap ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':mapel_id' => $mapelId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Ambil semua guru dengan daftar mapel yang mereka ampu
     * Gunakan untuk form create/edit (show semua guru + mapel_lain)
     * 
     * @return array Array of guru with mapel_lain
     */
    public function getAllGuruWithMapel(): array
    {
        $sql = "SELECT g.id, u.nama_lengkap,
                       g.gelar_depan, g.gelar_belakang,
                       CONCAT(
                           COALESCE(g.gelar_depan, ''), ' ',
                           u.nama_lengkap, ' ',
                           COALESCE(g.gelar_belakang, '')
                       ) AS nama_lengkap_gelar
                FROM guru g
                JOIN users u ON g.user_id = u.id
                WHERE g.deleted_at IS NULL
                ORDER BY u.nama_lengkap ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        $guru = $stmt->fetchAll();
        
        // Add mapel_lain untuk setiap guru
        foreach ($guru as &$g) {
            $g['mapel_lain'] = $this->getMapelByGuru($g['id'], 0); // 0 = don't exclude any
        }
        unset($g); // break reference
        
        return $guru;
    }
    
    /**
     * Ambil mapel yang diampu guru tertentu (exclude mapel tertentu)
     * 
     * @param int $guruId ID guru
     * @param int $excludeMapelId Exclude mapel ID ini (default: 0 = tidak exclude)
     * @return array
     */
    public function getMapelByGuru(int $guruId, int $excludeMapelId = 0): array
    {
        $sql = "SELECT m.id, m.kode, m.nama
                FROM guru_mapel gm
                JOIN mapel m ON gm.mapel_id = m.id
                WHERE gm.guru_id = :guru_id
                AND m.deleted_at IS NULL";
        
        $params = [':guru_id' => $guruId];
        
        if ($excludeMapelId > 0) {
            $sql .= " AND gm.mapel_id != :exclude_id";
            $params[':exclude_id'] = $excludeMapelId;
        }
        
        $sql .= " ORDER BY m.nama ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Simpan relasi guru-mapel (replace semua)
     * 
     * @param int $mapelId ID mata pelajaran
     * @param array $guruIds Array of guru IDs
     * @return bool
     */
    public function syncGuruPengampu(int $mapelId, array $guruIds): bool
    {
        try {
            $this->pdo->beginTransaction();
            
            // Hapus semua relasi lama untuk mapel ini
            $sqlDelete = "DELETE FROM guru_mapel WHERE mapel_id = :mapel_id";
            $stmtDelete = $this->pdo->prepare($sqlDelete);
            $stmtDelete->execute([':mapel_id' => $mapelId]);
            
            // Insert relasi baru (jika ada)
            if (!empty($guruIds)) {
                $sqlInsert = "INSERT INTO guru_mapel (guru_id, mapel_id) VALUES (:guru_id, :mapel_id)";
                $stmtInsert = $this->pdo->prepare($sqlInsert);
                
                foreach ($guruIds as $guruId) {
                    $stmtInsert->execute([
                        ':guru_id' => (int)$guruId,
                        ':mapel_id' => $mapelId
                    ]);
                }
            }
            
            $this->pdo->commit();
            return true;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log('MapelModel::syncGuruPengampu error: ' . $e->getMessage());
            return false;
        }
    }
}

