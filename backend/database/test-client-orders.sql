-- Test Client Orders for Admin Approval
-- Run after migration-approve.sql

USE eco_shop;

-- Create test client user (if not exists)
INSERT IGNORE INTO users (id, username, email, password, full_name, role) VALUES 
(2, 'client1', 'client@eco.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Test Client', 'customer');

-- Test PENDING orders
INSERT INTO orders (user_id, order_number, total_amount, status, shipping_address, shipping_phone, notes) VALUES
(2, 'TEST-001', 349.98, 'pending', 'Client Street 123, City', '555-0123', 'Urgent delivery'),
(2, 'TEST-002', 89.98, 'pending', 'Test Ave 456', '555-0456', '');

-- Order items for TEST-001
INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES
( (SELECT id FROM orders WHERE order_number='TEST-001'), 1, 1, 299.99, 299.99),
( (SELECT id FROM orders WHERE order_number='TEST-001'), 2, 1, 49.99, 49.99);

-- Order items for TEST-002  
INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) VALUES
( (SELECT id FROM orders WHERE order_number='TEST-002'), 3, 1, 79.99, 79.99),
( (SELECT id FROM orders WHERE order_number='TEST-002'), 4, 1, 9.99, 9.99);

SELECT 'Test orders created! Check backend/admin/orders.php' as status;

