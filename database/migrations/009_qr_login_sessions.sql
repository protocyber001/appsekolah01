-- ════════════════════════════════════════════════════════════════════════════
-- MIGRATION: Create QR Login Sessions Table
-- ════════════════════════════════════════════════════════════════════════════
-- Tabel untuk menyimpan token QR login yang dinamis
-- Setiap QR code memiliki token unik yang expire dalam 5 menit
-- 
-- FLOW:
-- 1. PC generate QR code → create row dengan status 'pending'
-- 2. HP scan QR → get token dari URL
-- 3. HP confirm login → update status = 'confirmed', set user_id
-- 4. PC polling detect 'confirmed' → create session untuk PC
-- 5. Token diset 'expired' setelah digunakan 1x
-- ════════════════════════════════════════════════════════════════════════════

-- Drop jika ada
DROP TABLE IF EXISTS qr_login_sessions;

-- Create table
CREATE TABLE qr_login_sessions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Token untuk QR code (random 64 char hex)
    -- Disimpan sebagai hash SHA256 di DB untuk security
    token_hash VARCHAR(64) NOT NULL UNIQUE COMMENT 'SHA256 hash dari token',
    
    -- User yang scan QR (dari HP)
    user_id INT UNSIGNED NULL COMMENT 'User ID yang scan QR',
    
    -- Device info (untuk audit trail)
    user_agent VARCHAR(512) NULL COMMENT 'User-Agent dari HP',
    ip_address VARCHAR(45) NULL COMMENT 'IP address dari HP',
    
    -- Status flow: pending → confirmed → expired / cancelled
    status ENUM('pending', 'confirmed', 'expired', 'cancelled') NOT NULL DEFAULT 'pending',
    
    -- Timestamp
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL COMMENT 'Token expire dalam 5 menit',
    confirmed_at DATETIME NULL COMMENT 'Kapan HP confirm login',
    cancelled_at DATETIME NULL COMMENT 'Kapan PC/HP cancel',
    
    -- Indexing untuk performa
    INDEX idx_token_hash (token_hash),
    INDEX idx_status (status),
    INDEX idx_expires_at (expires_at),
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at),
    
    -- Foreign key ke users (nullable untuk cleanup)
    CONSTRAINT fk_qr_login_user_id 
        FOREIGN KEY (user_id) 
        REFERENCES users(id) 
        ON DELETE SET NULL
        ON UPDATE CASCADE
        
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Token QR Login - untuk autentikasi via scan HP';

-- ════════════════════════════════════════════════════════════════════════════
-- Verifikasi: Jalankan query ini di MySQL:
-- 
-- SHOW TABLES LIKE 'qr_login_sessions';
-- DESCRIBE qr_login_sessions;
-- ════════════════════════════════════════════════════════════════════════════
