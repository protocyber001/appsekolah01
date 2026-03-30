<?php

/**
 * Migration: Add alamat_location_code column to guru table
 * Purpose: Store location code for address/domicile
 */

class Migration004AddAlamatLocationCodeToGuru
{
    public function up(): void
    {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASSWORD,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        // Check if column already exists
        $result = $pdo->query("
            SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_NAME = 'guru' 
            AND COLUMN_NAME = 'alamat_location_code'
        ");

        if ($result->rowCount() === 0) {
            // Column doesn't exist, add it
            $pdo->exec("
                ALTER TABLE guru 
                ADD COLUMN alamat_location_code VARCHAR(20) NULL DEFAULT NULL 
                COMMENT 'Location code untuk alamat domisili (provinsi/kabupaten/kecamatan/desa)' 
                AFTER alamat
            ");
            
            echo "✓ Column 'alamat_location_code' added to 'guru' table\n";
        } else {
            echo "⊘ Column 'alamat_location_code' already exists in 'guru' table\n";
        }
    }

    public function down(): void
    {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASSWORD,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        // Check if column exists before dropping
        $result = $pdo->query("
            SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_NAME = 'guru' 
            AND COLUMN_NAME = 'alamat_location_code'
        ");

        if ($result->rowCount() > 0) {
            $pdo->exec("ALTER TABLE guru DROP COLUMN alamat_location_code");
            echo "✓ Column 'alamat_location_code' removed from 'guru' table\n";
        }
    }
}
