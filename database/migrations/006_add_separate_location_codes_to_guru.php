<?php
/**
 * Migration 006: Add separate location codes for Tempat Lahir and Alamat Domisili
 * 
 * Saves each location level separately so they can be restored directly
 * without depending on cascading API calls
 */

class Migration006AddSeparateLocationCodesToGuru {
    public $name = '006_add_separate_location_codes_to_guru';
    
    public function up() {
        $pdo = new PDO(
            'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
            'root',
            'Dvqfgjv9aWnkxxt'
        );
        
        $columns_to_add = [
            // Tempat Lahir (Birth Location) - separate levels
            'provinsi_lahir_code'   => "VARCHAR(10) NULL DEFAULT NULL COMMENT 'Provinsi code for tempat lahir'",
            'kabupaten_lahir_code'  => "VARCHAR(10) NULL DEFAULT NULL COMMENT 'Kabupaten code for tempat lahir'",
            'kecamatan_lahir_code'  => "VARCHAR(10) NULL DEFAULT NULL COMMENT 'Kecamatan code for tempat lahir'",
            'desa_lahir_code'       => "VARCHAR(10) NULL DEFAULT NULL COMMENT 'Desa code for tempat lahir'",
            
            // Alamat Domisili (Residential Address) - separate levels
            'provinsi_alamat_code'  => "VARCHAR(10) NULL DEFAULT NULL COMMENT 'Provinsi code for alamat domisili'",
            'kabupaten_alamat_code' => "VARCHAR(10) NULL DEFAULT NULL COMMENT 'Kabupaten code for alamat domisili'",
            'kecamatan_alamat_code' => "VARCHAR(10) NULL DEFAULT NULL COMMENT 'Kecamatan code for alamat domisili'",
            'desa_alamat_code'      => "VARCHAR(10) NULL DEFAULT NULL COMMENT 'Desa code for alamat domisili'",
        ];
        
        $success_count = 0;
        $fail_count = 0;
        
        foreach ($columns_to_add as $column_name => $column_def) {
            $check_sql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                         WHERE TABLE_SCHEMA = 'sekolah_db' 
                         AND TABLE_NAME = 'guru' 
                         AND COLUMN_NAME = ?";
            
            $check_stmt = $pdo->prepare($check_sql);
            $check_stmt->execute([$column_name]);
            
            if ($check_stmt->rowCount() === 0) {
                // Column doesn't exist, add it
                $alter_sql = "ALTER TABLE guru ADD COLUMN {$column_name} {$column_def}";
                try {
                    $pdo->exec($alter_sql);
                    echo "✓ Column '{$column_name}' added to 'guru' table\n";
                    $success_count++;
                } catch (PDOException $e) {
                    echo "✗ Error adding '{$column_name}': " . $e->getMessage() . "\n";
                    $fail_count++;
                }
            } else {
                echo "⊘ Column '{$column_name}' already exists\n";
            }
        }
        
        echo "\n" . str_repeat("=", 60) . "\n";
        echo "Migration Result: {$success_count} added, {$fail_count} failed\n";
        echo str_repeat("=", 60) . "\n";
        
        return true;
    }
    
    public function down() {
        $pdo = new PDO(
            'mysql:host=localhost;port=3306;dbname=sekolah_db;charset=utf8mb4',
            'root',
            'Dvqfgjv9aWnkxxt'
        );
        
        $columns_to_remove = [
            'provinsi_lahir_code',
            'kabupaten_lahir_code',
            'kecamatan_lahir_code',
            'desa_lahir_code',
            'provinsi_alamat_code',
            'kabupaten_alamat_code',
            'kecamatan_alamat_code',
            'desa_alamat_code',
        ];
        
        foreach ($columns_to_remove as $column_name) {
            $sql = "ALTER TABLE guru DROP COLUMN IF EXISTS {$column_name}";
            $pdo->exec($sql);
            echo "✓ Column '{$column_name}' removed from 'guru' table\n";
        }
        
        return true;
    }
}
?>
