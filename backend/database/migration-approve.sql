-- Migration: Add Admin Approval/Reject Workflow
-- Run: mysql -u root eco_shop < backend/database/migration-approve.sql

ALTER TABLE orders 
ADD COLUMN reject_reason TEXT NULL AFTER notes,
ADD COLUMN admin_id INT NULL AFTER reject_reason,
ADD COLUMN approved_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
ADD FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL;

-- Add indexes for performance
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_admin ON orders(admin_id);
CREATE INDEX idx_orders_approved ON orders(approved_at);

-- Success message
SELECT 'Migration completed: Approval workflow enabled' as status;

