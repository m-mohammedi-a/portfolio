<?php
/**
 * E-CO Shop - Database Setup Script
 */

// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'eco_shop';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>E-CO Shop - Database Setup</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2563eb; }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .info { color: #3b82f6; }
        pre { background: #1e293b; color: #fff; padding: 20px; border-radius: 8px; overflow-x: auto; font-size: 14px; }
        .btn { display: inline-block; padding: 12px 24px; background: #2563eb; color: white; text-decoration: none; border-radius: 8px; margin-top: 20px; font-weight: bold; }
        .btn:hover { background: #1d4ed8; }
        .credentials { background: #dbeafe; padding: 20px; border-radius: 8px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔧 E-CO Shop - Setup</h1>
";

try {
    echo "<p class='info'>🔄 Connecting to MySQL...</p>";
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p class='success'>✅ Connected successfully</p><br>";
    
    // Drop and create database
    echo "<p class='info'>🗑️ Dropping existing database...</p>";
    $pdo->exec("DROP DATABASE IF EXISTS $dbname");
    
    echo "<p class='info'>📦 Creating database...</p>";
    $pdo->exec("CREATE DATABASE $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE $dbname");
    echo "<p class='success'>✅ Database '$dbname' created</p><br>";
    
    // Create tables
    echo "<p class='info'>📋 Creating tables...</p>";
    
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
    echo "<p class='success'>✅ Users table</p>";
    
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
    echo "<p class='success'>✅ Categories table</p>";
    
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
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    echo "<p class='success'>✅ Products table</p>";
    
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
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    echo "<p class='success'>✅ Orders table</p>";
    
    $pdo->exec("
        CREATE TABLE order_items (
            id INT PRIMARY KEY AUTO_INCREMENT,
            order_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT NOT NULL,
            unit_price DECIMAL(10, 2) NOT NULL,
            subtotal DECIMAL(10, 2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "<p class='success'>✅ Order items table</p>";
    
    $pdo->exec("
        CREATE TABLE cart (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            product_id INT NOT NULL,
            quantity INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    echo "<p class='success'>✅ Cart table</p>";
    
    $pdo->exec("
        CREATE TABLE login_attempts (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            ip_address VARCHAR(45) NOT NULL,
            attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            successful TINYINT(1) DEFAULT 0
        )
    ");
    echo "<p class='success'>✅ Login attempts table</p>";
    
    $pdo->exec("
        CREATE TABLE sessions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            session_token VARCHAR(255) UNIQUE NOT NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            expires_at DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "<p class='success'>✅ Sessions table</p>";
    
    $pdo->exec("
        CREATE TABLE admin_logs (
            id INT PRIMARY KEY AUTO_INCREMENT,
            admin_id INT NOT NULL,
            action VARCHAR(100) NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    echo "<p class='success'>✅ Admin logs table</p><br>";
    
    // Insert admin user with CORRECT bcrypt hash for 'admin123'
    $adminPassword = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
    
    echo "<p class='info'>👤 Creating admin user...</p>";
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['admin', 'admin@ecoshop.com', $adminPassword, 'System Administrator', 'admin']);
    echo "<p class='success'>✅ Admin user created</p><br>";
    
    // Insert categories
    echo "<p class='info'>📁 Inserting categories...</p>";
    $stmt = $pdo->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
    $stmt->execute(['Electronics', 'Latest gadgets and electronic devices']);
    $stmt->execute(['Clothing', 'Fashion and apparel']);
    $stmt->execute(['Home & Garden', 'Home improvement and garden tools']);
    $stmt->execute(['Sports', 'Sports equipment and accessories']);
    echo "<p class='success'>✅ 4 categories inserted</p><br>";
    
    // Insert products
    echo "<p class='info'>📦 Inserting products...</p>";
    $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock_quantity, is_featured) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([1, 'Smart Watch Pro', 'Advanced smartwatch with health monitoring', 299.99, 50, 1]);
    $stmt->execute([1, 'Wireless Earbuds', 'Premium noise-cancelling earbuds', 149.99, 100, 1]);
    $stmt->execute([1, 'Laptop Stand', 'Ergonomic aluminum laptop stand', 79.99, 75, 0]);
    $stmt->execute([2, 'Classic T-Shirt', 'Premium cotton casual t-shirt', 29.99, 200, 1]);
    $stmt->execute([2, 'Denim Jeans', 'Comfortable slim-fit denim jeans', 59.99, 150, 0]);
    $stmt->execute([2, 'Sports Hoodie', 'Warm fleece sports hoodie', 49.99, 120, 1]);
    $stmt->execute([3, 'Garden Tools Set', 'Complete 10-piece garden tools set', 89.99, 40, 0]);
    $stmt->execute([3, 'LED Desk Lamp', 'Adjustable LED desk lamp with USB', 39.99, 80, 1]);
    $stmt->execute([4, 'Yoga Mat Premium', 'Non-slip eco-friendly yoga mat', 34.99, 100, 0]);
    $stmt->execute([4, 'Resistance Bands Set', '5-level resistance bands for fitness', 24.99, 150, 1]);
    echo "<p class='success'>✅ 10 products inserted</p><br>";
    
    echo "
    </div>
    
    <div class='container'>
        <h2 style='color: #10b981;'>🎉 Setup Complete!</h2>
        
        <div class='credentials'>
            <h3>🔑 Admin Login Credentials:</h3>
            <pre>
Email:    admin@ecoshop.com
Password: admin123
            </pre>
        </div>
        
        <p style='font-size: 18px;'>Follow these steps:</p>
        <ol style='font-size: 16px; line-height: 2;'>
            <li>Click the button below to go to login</li>
            <li>Enter the credentials above</li>
            <li>You will be redirected to admin panel</li>
        </ol>
        
        <a href='login.php' class='btn'>🚀 Go to Login Page</a>
    </div>
    ";
    
} catch (PDOException $e) {
    echo "
    <div class='container'>
    <h2 style='color: #ef4444;'>❌ Error!</h2>
    
    <?php if (isset($e)): ?>
        <p class='error'>
            <?php echo htmlspecialchars($e->getMessage()); ?>
        </p>
    <?php endif; ?>

    <h3>Please check:</h3>
    <ul style='font-size: 16px; line-height: 2;'>
        <li>✅ Is XAMPP running?</li>
        <li>✅ Is MySQL service started?</li>
        <li>✅ Is the MySQL port correct (3306)?</li>
    </ul>

    <p>To start MySQL in XAMPP:</p>
    <ol>
        <li>Open XAMPP Control Panel</li>
        <li>Click "star" next to MySQL</li>
        <li>Wait until it shows green</li>
        <li>Refresh this page</li>
    </ol>

    <a href='setup.php' class='btn' style='background: #10b981;'>🔄 Try Again</a>
</div>