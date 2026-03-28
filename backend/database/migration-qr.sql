-- QR Login Migration for E-CO Shop
-- Run: mysql -u root -p eco_shop < migration-qr.sql (no pass on XAMPP)

USE eco_shop;

ALTER TABLE users 
ADD COLUMN qr_token VARCHAR(255) NULL UNIQUE,
ADD COLUMN qr_code_url TEXT NULL,
ADD COLUMN qr_expires DATETIME NULL;

-- Update existing users (optional)
-- UPDATE users SET qr_expires = DATE_ADD(NOW(), INTERVAL 30 DAY);

-- Indexes for performance/security
CREATE INDEX idx_qr_expires ON users(qr_expires);
CREATE INDEX idx_qr_token ON users(qr_token);
