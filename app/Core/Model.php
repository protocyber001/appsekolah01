<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Model — Abstract Base Class untuk Semua Model
 * ═══════════════════════════════════════════════════════════════════════════
 * Semua Model harus extend class ini.
 * Menyediakan CRUD methods standar dengan Prepared Statement.
 * 
 * ATURAN KETAT:
 * ✓ SEMUA query WAJIB pakai Prepared Statement
 * ✗ DILARANG string concatenation di SQL
 * ✗ DILARANG query langsung tanpa parameter binding
 * ═══════════════════════════════════════════════════════════════════════════
 */

abstract class Model
{
    /**
     * PDO connection instance
     */
    protected PDO $pdo;
    
    /**
     * Nama tabel database (WAJIB di-override di child class)
     */
    protected string $table = '';
    
    /**
     * Primary key column name (default: 'id')
     */
    protected string $pk = 'id';
    
    /**
     * Soft Delete — aktif secara default
     */
    protected bool $softDelete = true;
    
    /**
     * Kolom untuk soft delete timestamp
     */
    protected string $deletedAtColumn = 'deleted_at';
    
    /**
     * Kolom untuk user yang menghapus
     */
    protected string $deletedByColumn = 'deleted_by';
    
    /**
     * Constructor — inisialisasi database connection
     */
    public function __construct()
    {
        // Load database connection (singleton dari database.php)
        require_once APP_PATH . '/Config/database.php';
        $this->pdo = getDbConnection();
        
        // Validasi child class sudah set $table
        if (empty($this->table)) {
            throw new Exception("Property \$table harus didefinisikan di " . get_class($this));
        }
    }

    /**
     * Expose PDO connection (untuk query kustom di controller)
     */
    public function getPdo(): PDO
    {
        return $this->pdo;
    }
    
    /**
     * Get all records dengan optional filtering dan sorting
     * 
     * @param array $conditions Array kondisi WHERE ['column' => 'value']
     * @param string $orderBy ORDER BY clause, contoh: 'id DESC' atau 'nama ASC'
     * @return array Array of records
     */
    public function getAll(array $conditions = [], string $orderBy = 'id DESC'): array
    {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];
        
        // Build WHERE clause
        $where = [];
        
        // Soft delete filter
        if ($this->softDelete) {
            $where[] = "{$this->deletedAtColumn} IS NULL";
        }
        
        if (!empty($conditions)) {
            foreach ($conditions as $column => $value) {
                $where[] = "$column = :$column";
                $params[":$column"] = $value;
            }
        }
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        // Add ORDER BY
        if (!empty($orderBy)) {
            $sql .= " ORDER BY $orderBy";
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Find record by primary key
     * 
     * @param int $id Primary key value
     * @return array|false Record array atau false jika tidak ditemukan
     */
    public function findById(int $id): array|false
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->pk} = :id";
        
        // Soft delete filter
        if ($this->softDelete) {
            $sql .= " AND {$this->deletedAtColumn} IS NULL";
        }
        
        $sql .= " LIMIT 1";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Find records dengan kondisi (WHERE dengan AND)
     * 
     * @param array $conditions Array kondisi ['column' => 'value']
     * @return array Array of records
     */
    public function findWhere(array $conditions): array
    {
        if (empty($conditions)) {
            return $this->getAll();
        }
        
        $where = [];
        $params = [];
        
        // Soft delete filter
        if ($this->softDelete) {
            $where[] = "{$this->deletedAtColumn} IS NULL";
        }
        
        foreach ($conditions as $column => $value) {
            $where[] = "$column = :$column";
            $params[":$column"] = $value;
        }
        
        $sql = "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $where);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Find one record dengan kondisi (LIMIT 1)
     * 
     * @param array $conditions Array kondisi ['column' => 'value']
     * @return array|false Record array atau false jika tidak ditemukan
     */
    public function findOneWhere(array $conditions): array|false
    {
        if (empty($conditions)) {
            return false;
        }
        
        $where = [];
        $params = [];
        
        // Soft delete filter
        if ($this->softDelete) {
            $where[] = "{$this->deletedAtColumn} IS NULL";
        }
        
        foreach ($conditions as $column => $value) {
            $where[] = "$column = :$column";
            $params[":$column"] = $value;
        }
        
        $sql = "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $where) . " LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
    
    /**
     * Insert new record
     * 
     * @param array $data Array data ['column' => 'value']
     * @return int Last inserted ID
     */
    public function create(array $data): int
    {
        if (empty($data)) {
            throw new Exception("Data tidak boleh kosong untuk insert.");
        }
        
        $columns = array_keys($data);
        $placeholders = array_map(fn($col) => ":$col", $columns);
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $params = [];
        foreach ($data as $column => $value) {
            $params[":$column"] = $value;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return (int) $this->pdo->lastInsertId();
    }
    
    /**
     * Update record by primary key
     * 
     * @param int $id Primary key value
     * @param array $data Array data yang akan diupdate ['column' => 'value']
     * @return bool True jika berhasil
     */
    public function update(int $id, array $data): bool
    {
        if (empty($data)) {
            throw new Exception("Data tidak boleh kosong untuk update.");
        }
        
        $set = [];
        $params = [];
        foreach ($data as $column => $value) {
            $set[] = "$column = :$column";
            $params[":$column"] = $value;
        }
        $params[':id'] = $id;
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE {$this->pk} = :id";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Soft Delete — tandai record sebagai terhapus
     * 
     * @param int $id Primary key value
     * @return bool True jika berhasil
     */
    public function delete(int $id): bool
    {
        if (!$this->softDelete) {
            // Hard delete jika soft delete disabled
            $sql = "DELETE FROM {$this->table} WHERE {$this->pk} = :id";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([':id' => $id]);
        }
        
        // Soft delete — ambil user_id dari session
        $userId = $_SESSION['user']['id'] ?? 0;
        
        $sql = "UPDATE {$this->table} 
                SET {$this->deletedAtColumn} = NOW(), 
                    {$this->deletedByColumn} = :user_id 
                WHERE {$this->pk} = :id 
                AND {$this->deletedAtColumn} IS NULL";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId
        ]);
    }
    
    /**
     * Restore soft deleted record
     * 
     * @param int $id Primary key value
     * @return bool True jika berhasil
     */
    public function restore(int $id): bool
    {
        if (!$this->softDelete) {
            return false; // Tidak ada yang di-restore jika soft delete disabled
        }
        
        $sql = "UPDATE {$this->table} 
                SET {$this->deletedAtColumn} = NULL, 
                    {$this->deletedByColumn} = NULL 
                WHERE {$this->pk} = :id 
                AND {$this->deletedAtColumn} IS NOT NULL";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    /**
     * Ambil semua record yang soft deleted (untuk Gudang)
     * 
     * @return array Array of soft deleted records
     */
    public function getTrashed(): array
    {
        if (!$this->softDelete) {
            return []; // Jika soft delete disabled, return empty
        }
        
        $sql = "SELECT * FROM {$this->table} 
                WHERE {$this->deletedAtColumn} IS NOT NULL 
                ORDER BY {$this->deletedAtColumn} DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Hard Delete — hapus permanen dari database
     * // HANYA untuk script purge — jangan panggil dari Controller
     * 
     * @param int $id Primary key value
     * @return bool True jika berhasil
     */
    public function forceDelete(int $id): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE {$this->pk} = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    /**
     * Count records dengan optional kondisi
     * 
     * @param array $conditions Array kondisi ['column' => 'value']
     * @return int Jumlah record
     */
    public function count(array $conditions = []): int
    {
        $sql = "SELECT COUNT(*) as total FROM {$this->table}";
        $params = [];
        
        $where = [];
        
        // Soft delete filter
        if ($this->softDelete) {
            $where[] = "{$this->deletedAtColumn} IS NULL";
        }
        
        if (!empty($conditions)) {
            foreach ($conditions as $column => $value) {
                $where[] = "$column = :$column";
                $params[":$column"] = $value;
            }
        }
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return (int) $result['total'];
    }
    
    /**
     * Paginate records
     * 
     * @param int $page Current page (mulai dari 1)
     * @param int $perPage Records per page
     * @param array $conditions Optional WHERE conditions
     * @param string $orderBy Optional ORDER BY clause
     * @return array ['data' => [], 'total' => n, 'page' => n, 'per_page' => n, 'last_page' => n]
     */
    public function paginate(int $page = 1, int $perPage = 20, array $conditions = [], string $orderBy = 'id DESC'): array
    {
        // Pastikan page minimal 1
        $page = max(1, $page);
        
        // Count total records
        $total = $this->count($conditions);
        $lastPage = (int) ceil($total / $perPage);
        
        // Build query
        $sql = "SELECT * FROM {$this->table}";
        $params = [];
        
        // WHERE clause
        $where = [];
        
        // Soft delete filter
        if ($this->softDelete) {
            $where[] = "{$this->deletedAtColumn} IS NULL";
        }
        
        if (!empty($conditions)) {
            foreach ($conditions as $column => $value) {
                $where[] = "$column = :$column";
                $params[":$column"] = $value;
            }
        }
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        // ORDER BY
        if (!empty($orderBy)) {
            $sql .= " ORDER BY $orderBy";
        }
        
        // LIMIT & OFFSET
        $offset = ($page - 1) * $perPage;
        $sql .= " LIMIT :limit OFFSET :offset";
        
        $stmt = $this->pdo->prepare($sql);
        
        // Bind parameters
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        $data = $stmt->fetchAll();
        
        return [
            'data'      => $data,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $lastPage,
        ];
    }
    
    /**
     * Execute raw SQL query (untuk query kompleks)
     * HANYA digunakan di Model jika method standar tidak cukup
     * WAJIB pakai prepared statement dengan parameter binding
     * 
     * @param string $sql Query SQL dengan placeholder (:param)
     * @param array $params Parameter binding [':param' => value]
     * @return array Result set
     */
    public function rawQuery(string $sql, array $params = []): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    
    /**
     * Execute raw SQL command (INSERT/UPDATE/DELETE) tanpa return data
     * 
     * @param string $sql Query SQL dengan placeholder (:param)
     * @param array $params Parameter binding [':param' => value]
     * @return bool True jika berhasil
     */
    public function execute(string $sql, array $params = []): bool
    {
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit(): bool
    {
        return $this->pdo->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback(): bool
    {
        return $this->pdo->rollBack();
    }
}
