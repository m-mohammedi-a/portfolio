<?php

/**
 * E-CO Shop - Database Setup Script
 * Run this file to set up the database automatically
 */

// Database configuration
$host = 'localhost:3307';
$user = 'root';
$pass = '';
$dbname = 'eco_shop';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>E-CO Shop - Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .btn { display: inline-block; padding: 10px 20px; background: #2563eb; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    </style>
</head>
<body>
    <h1>🔧 E-CO Shop - Database Setup</h1>
";

try {
    // Connect to MySQL
    echo "<p class='info'>Connecting to MySQL...</p>";
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p class='success'>✓ Connected successfully</p>";

    // Drop database if exists
    echo "<p class='info'>Dropping existing database (if any)...</p>";
    $pdo->exec("DROP DATABASE IF EXISTS $dbname");
    echo "<p class='success'>✓ Database dropped</p>";

    // Create database
    echo "<p class='info'>Creating database...</p>";
    $pdo->exec("CREATE DATABASE $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "<p class='success'>✓ Database created: $dbname</p>";

    // Select database
    $pdo->exec("USE $dbname");

    // Create tables
    echo "<p class='info'>Creating tables...</p>";

    // Users table
    $pdo->exec("
        CREATE TABLE users (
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
        )
    ");
    echo "<p class='success'>✓ Users table created</p>";

    // Categories table
    $pdo->exec("
        CREATE TABLE categories (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            image VARCHAR(255),
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "<p class='success'>✓ Categories table created</p>";

    // Products table
    $pdo->exec("
        CREATE TABLE products (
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
        )
    ");
    echo "<p class='success'>✓ Products table created</p>";

    // Orders table
    $pdo->exec("
        CREATE TABLE orders (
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
        )
    ");
    echo "<p class='success'>✓ Orders table created</p>";

    // Order items table
    $pdo->exec("
        CREATE TABLE order_items (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10, 2) NOT NULL,
            subtotal DECIMAL(10, 2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )
    ");
    echo "<p class='success'>✓ Order items table created</p>";

    // Cart table
    $pdo->exec("
        CREATE TABLE cart (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            UNIQUE KEY unique_cart_item (user_id, product_id)
        )
    ");
    echo "<p class='success'>✓ Cart table created</p>";

    // Login attempts table
    $pdo->exec("
        CREATE TABLE login_attempts (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            ip_address VARCHAR(45) NOT NULL,
            attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            successful TINYINT(1) DEFAULT 0,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    echo "<p class='success'>✓ Login attempts table created</p>";

    // Sessions table
    $pdo->exec("
        CREATE TABLE sessions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            session_token VARCHAR(255) UNIQUE NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    echo "<p class='success'>✓ Sessions table created</p>";

    // Admin logs table
    $pdo->exec("
        CREATE TABLE admin_logs (
            id INT PRIMARY KEY AUTO_INCREMENT,
            admin_id INT NOT NULL,
            action VARCHAR(100) NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    echo "<p class='success'>✓ Admin logs table created</p>";

    // Insert admin user (password: admin123)
    echo "<p class='info'>Creating admin user...</p>";
    $adminPassword = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['admin', 'admin@ecoshop.com', $adminPassword, 'System Administrator', 'admin']);
    echo "<p class='success'>✓ Admin user created</p>";

    // Insert categories
    echo "<p class='info'>Inserting sample categories...</p>";
    $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
    $stmt->execute(['Electronics', 'Latest gadgets and electronic devices']);
    $stmt->execute(['Clothing', 'Fashion and apparel']);
    $stmt->execute(['Home & Garden', 'Home improvement and garden tools']);
    $stmt->execute(['Sports', 'Sports equipment and accessories']);
    echo "<p class='success'>✓ Categories inserted</p>";

    // Insert products
    echo "<p class='info'>Inserting sample products...</p>";
    $products = [
        [1, 'Smart Watch Pro', 'Advanced smartwatch with health monitoring', 299.99, 50, 1],
        [1, 'Wireless Earbuds', 'Premium noise-cancelling earbuds', 149.99, 100, 1],
        [1, 'Laptop Stand', 'Ergonomic aluminum laptop stand', 79.99, 75, 0],
        [2, 'Classic T-Shirt', 'Premium cotton casual t-shirt', 29.99, 200, 1],
        [2, 'Denim Jeans', 'Comfortable slim-fit denim jeans', 59.99, 150, 0],
        [2, 'Sports Hoodie', 'Warm fleece sports hoodie', 49.99, 120, 1],
        [3, 'Garden Tools Set', 'Complete 10-piece garden tools set', 89.99, 40, 0],
        [3, 'LED Desk Lamp', 'Adjustable LED desk lamp with USB', 39.99, 80, 1],
        [4, 'Yoga Mat Premium', 'Non-slip eco-friendly yoga mat', 34.99, 100, 0],
        [4, 'Resistance Bands Set', '5-level resistance bands for fitness', 24.99, 150, 1],
    ];

    $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock_quantity, is_featured) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($products as $p) {
        $stmt->execute($p);
    }
    echo "<p class='success'>✓ Products inserted</p>";

    echo "</body></html>";

    echo "
    <div style='margin-top: 30px; padding: 20px; background: #d1fae5; border-radius: 10px;'>
        <h2 style='color: #065f46; margin-top: 0;'>🎉 Setup Complete!</h2>
        <h3>Admin Login Credentials:</h3>
        <pre style='background: white; padding: 15px; border-radius: 5px;'>
Email:    admin@ecoshop.com
Password: admin123
        </pre>
        <a href='login.php' class='btn'>Go to Login Page</a>
    </div>
    ";
} catch (PDOException $e) {
    echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Make sure:</p>";
    echo "<ul>";
    echo "<li>XAMPP MySQL is running</li>";
    echo "<li>MySQL service is started</li>";
    echo "<li>No password is set for root user</li>";
    echo "</ul>";
}

echo "</body></html>";
