-- ================================================
-- E-CO Eco E-Commerce Website Database Schema
-- ================================================

-- Create database
CREATE DATABASE IF NOT EXISTS eco_shop;
USE eco_shop;

-- ================================================
-- Users Table
-- ================================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    is_active TINYINT(1) DEFAULT 1,
    verification_code VARCHAR(6) NULL,
    verification_expires DATETIME NULL,
    two_factor_enabled TINYINT(1) DEFAULT 0,
    two_factor_secret VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ================================================
-- Categories Table
-- ================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ================================================
-- Products Table
-- ================================================
CREATE TABLE IF NOT EXISTS products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    image VARCHAR(255),
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- ================================================
-- Orders Table
-- ================================================
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'confirmed', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT,
    shipping_phone VARCHAR(20),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ================================================
-- Order Items Table
-- ================================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ================================================
-- Cart Table
-- ================================================
CREATE TABLE IF NOT EXISTS cart (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, product_id)
);

-- ================================================
-- Login Attempts Table (Security)
-- ================================================
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    successful TINYINT(1) DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ================================================
-- Sessions Table
-- ================================================
CREATE TABLE IF NOT EXISTS sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ================================================
-- Admin Logs Table
-- ================================================
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ================================================
-- Insert Sample Data
-- ================================================

-- Admin User (password: admin123)
INSERT INTO users (username, email, password, full_name, role, two_factor_enabled) VALUES
('admin', 'admin@ecoshop.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', 0);

-- Sample Categories
INSERT INTO categories (name, description, image) VALUES
('Electronics', 'Latest gadgets and electronic devices', 'electronics.jpg'),
('Clothing', 'Fashion and apparel', 'clothing.jpg'),
('Home & Garden', 'Home improvement and garden tools', 'home.jpg'),
('Sports', 'Sports equipment and accessories', 'sports.jpg');

-- Sample Products
INSERT INTO products (category_id, name, description, price, stock_quantity, image, is_featured) VALUES
(1, 'Smart Watch Pro', 'Advanced smartwatch with health monitoring', 299.99, 50, 'smartwatch.jpg', 1),
(1, 'Wireless Earbuds', 'Premium noise-cancelling earbuds', 149.99, 100, 'earbuds.jpg', 1),
(1, 'Laptop Stand', 'Ergonomic aluminum laptop stand', 79.99, 75, 'laptop_stand.jpg', 0),
(2, 'Classic T-Shirt', 'Premium cotton casual t-shirt', 29.99, 200, 'tshirt.jpg', 1),
(2, 'Denim Jeans', 'Comfortable slim-fit denim jeans', 59.99, 150, 'jeans.jpg', 0),
(2, 'Sports Hoodie', 'Warm fleece sports hoodie', 49.99, 120, 'hoodie.jpg', 1),
(3, 'Garden Tools Set', 'Complete 10-piece garden tools set', 89.99, 40, 'garden_tools.jpg', 0),
(3, 'LED Desk Lamp', 'Adjustable LED desk lamp with USB', 39.99, 80, 'desk_lamp.jpg', 1),
(4, 'Yoga Mat Premium', 'Non-slip eco-friendly yoga mat', 34.99, 100, 'yoga_mat.jpg', 0),
(4, 'Resistance Bands Set', '5-level resistance bands for fitness', 24.99, 150, 'resistance_bands.jpg', 1);
