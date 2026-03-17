<?php
/**
 * ═══════════════════════════════════════════════════════════════════════════
 * Validator — Input Validation Helper
 * ═══════════════════════════════════════════════════════════════════════════
 * Validasi data input dengan berbagai rules.
 * 
 * Supported Rules:
 * - required         : wajib diisi
 * - email            : format email valid
 * - min:n            : panjang minimal n karakter
 * - max:n            : panjang maksimal n karakter
 * - numeric          : harus angka
 * - integer          : harus integer
 * - in:a,b,c         : harus salah satu nilai
 * - date             : format tanggal valid (Y-m-d)
 * - unique:table,col : tidak boleh duplikat di database
 * - confirmed        : harus sama dengan {field}_confirmation
 * - regex:pattern    : cocokkan dengan regex pattern
 * ═══════════════════════════════════════════════════════════════════════════
 */

class Validator
{
    /**
     * Data yang akan divalidasi
     */
    private array $data = [];
    
    /**
     * Rules validasi
     */
    private array $rules = [];
    
    /**
     * Array error yang terjadi
     */
    private array $errors = [];
    
    /**
     * Constructor
     * 
     * @param array $data Data yang akan divalidasi
     * @param array $rules Rules validasi
     */
    public function __construct(array $data, array $rules = [])
    {
        $this->data = $data;
        $this->rules = $rules;
    }
    
    /**
     * Static factory method untuk membuat instance dan langsung validasi
     * 
     * @param array $data Data yang akan divalidasi
     * @param array $rules Rules validasi ['field' => 'required|email|min:5']
     * @return self
     */
    public static function make(array $data, array $rules): self
    {
        $validator = new self($data, $rules);
        $validator->validate();
        return $validator;
    }
    
    /**
     * Jalankan validasi berdasarkan rules
     * 
     * @return void
     */
    private function validate(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->data[$field] ?? null;
            
            foreach ($rules as $rule) {
                // Skip jika field sudah error
                if (isset($this->errors[$field])) {
                    break;
                }
                
                $this->applyRule($field, $value, $rule);
            }
        }
    }
    
    /**
     * Terapkan satu rule ke field
     * 
     * @param string $field Nama field
     * @param mixed $value Nilai field
     * @param string $rule Rule yang akan diterapkan
     * @return void
     */
    private function applyRule(string $field, mixed $value, string $rule): void
    {
        // Required
        if ($rule === 'required') {
            if (empty($value) && $value !== '0') {
                $this->errors[$field] = $this->getMessage($field, 'required');
                return;
            }
        }
        
        // Email
        if ($rule === 'email') {
            if (!empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $this->errors[$field] = $this->getMessage($field, 'email');
                return;
            }
        }
        
        // Min length
        if (str_starts_with($rule, 'min:')) {
            $min = (int) substr($rule, 4);
            if (!empty($value) && strlen((string)$value) < $min) {
                $this->errors[$field] = $this->getMessage($field, 'min', ['min' => $min]);
                return;
            }
        }
        
        // Max length
        if (str_starts_with($rule, 'max:')) {
            $max = (int) substr($rule, 4);
            if (!empty($value) && strlen((string)$value) > $max) {
                $this->errors[$field] = $this->getMessage($field, 'max', ['max' => $max]);
                return;
            }
        }
        
        // Numeric
        if ($rule === 'numeric') {
            if (!empty($value) && !is_numeric($value)) {
                $this->errors[$field] = $this->getMessage($field, 'numeric');
                return;
            }
        }
        
        // Integer
        if ($rule === 'integer') {
            if (!empty($value) && !filter_var($value, FILTER_VALIDATE_INT) && $value !== 0) {
                $this->errors[$field] = $this->getMessage($field, 'integer');
                return;
            }
        }
        
        // In (harus salah satu nilai)
        if (str_starts_with($rule, 'in:')) {
            $allowed = explode(',', substr($rule, 3));
            if (!empty($value) && !in_array($value, $allowed)) {
                $this->errors[$field] = $this->getMessage($field, 'in', ['values' => implode(', ', $allowed)]);
                return;
            }
        }
        
        // Date format (Y-m-d)
        if ($rule === 'date') {
            if (!empty($value)) {
                $d = \DateTime::createFromFormat('Y-m-d', $value);
                if (!$d || $d->format('Y-m-d') !== $value) {
                    $this->errors[$field] = $this->getMessage($field, 'date');
                    return;
                }
            }
        }
        
        // Unique (check di database)
        if (str_starts_with($rule, 'unique:')) {
            $parts = explode(',', substr($rule, 7));
            $table = $parts[0] ?? '';
            $column = $parts[1] ?? $field;
            $exceptId = $parts[2] ?? null; // optional: unique:table,col,exceptId
            
            if (!empty($value) && !empty($table)) {
                if (!$this->isUnique($table, $column, $value, $exceptId)) {
                    $this->errors[$field] = $this->getMessage($field, 'unique');
                    return;
                }
            }
        }
        
        // Confirmed (field harus sama dengan field_confirmation)
        if ($rule === 'confirmed') {
            $confirmField = $field . '_confirmation';
            $confirmValue = $this->data[$confirmField] ?? null;
            
            if ($value !== $confirmValue) {
                $this->errors[$field] = $this->getMessage($field, 'confirmed');
                return;
            }
        }
        
        // Regex
        if (str_starts_with($rule, 'regex:')) {
            $pattern = substr($rule, 6);
            if (!empty($value) && !preg_match($pattern, $value)) {
                $this->errors[$field] = $this->getMessage($field, 'regex');
                return;
            }
        }
    }
    
    /**
     * Check apakah value unique di database
     * 
     * @param string $table Nama tabel
     * @param string $column Nama kolom
     * @param mixed $value Nilai yang akan dicek
     * @param mixed $exceptId ID yang dikecualikan (untuk update)
     * @return bool True jika unique
     */
    private function isUnique(string $table, string $column, mixed $value, mixed $exceptId = null): bool
    {
        try {
            require_once APP_PATH . '/Config/database.php';
            $pdo = getDbConnection();
            
            $sql = "SELECT COUNT(*) as count FROM {$table} WHERE {$column} = :value";
            $params = [':value' => $value];
            
            // Exclude ID jika ada (untuk update)
            if ($exceptId !== null) {
                $sql .= " AND id != :id";
                $params[':id'] = $exceptId;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $result = $stmt->fetch();
            
            return (int)$result['count'] === 0;
            
        } catch (Exception $e) {
            // Jika error database, anggap tidak unique (safe default)
            return false;
        }
    }
    
    /**
     * Get error message untuk rule tertentu
     * 
     * @param string $field Nama field
     * @param string $rule Nama rule
     * @param array $params Parameter tambahan untuk message
     * @return string Error message
     */
    private function getMessage(string $field, string $rule, array $params = []): string
    {
        // Capitalize field name untuk display
        $fieldName = ucwords(str_replace('_', ' ', $field));
        
        $messages = [
            'required'  => "{$fieldName} wajib diisi.",
            'email'     => "{$fieldName} harus berupa alamat email yang valid.",
            'min'       => "{$fieldName} minimal {$params['min']} karakter.",
            'max'       => "{$fieldName} maksimal {$params['max']} karakter.",
            'numeric'   => "{$fieldName} harus berupa angka.",
            'integer'   => "{$fieldName} harus berupa bilangan bulat.",
            'in'        => "{$fieldName} harus salah satu dari: {$params['values']}.",
            'date'      => "{$fieldName} harus berupa tanggal yang valid (format: YYYY-MM-DD).",
            'unique'    => "{$fieldName} sudah terdaftar.",
            'confirmed' => "{$fieldName} tidak cocok dengan konfirmasi.",
            'regex'     => "{$fieldName} format tidak valid.",
        ];
        
        return $messages[$rule] ?? "{$fieldName} tidak valid.";
    }
    
    /**
     * Cek apakah validasi lolos (tidak ada error)
     * 
     * @return bool
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }
    
    /**
     * Cek apakah validasi gagal (ada error)
     * 
     * @return bool
     */
    public function fails(): bool
    {
        return !$this->passes();
    }
    
    /**
     * Get semua error messages
     * 
     * @return array ['field' => 'error message']
     */
    public function errors(): array
    {
        return $this->errors;
    }
    
    /**
     * Get data yang sudah tervalidasi (hanya field yang ada di rules)
     * 
     * @return array
     */
    public function validated(): array
    {
        $validated = [];
        foreach ($this->rules as $field => $rule) {
            if (isset($this->data[$field])) {
                $validated[$field] = $this->data[$field];
            }
        }
        return $validated;
    }
    
    /**
     * Get error untuk field tertentu
     * 
     * @param string $field Nama field
     * @return string|null Error message atau null jika tidak ada
     */
    public function error(string $field): string|null
    {
        return $this->errors[$field] ?? null;
    }
}
