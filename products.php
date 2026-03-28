<?php

/**
 * E-CO Products API
 * Handles product CRUD operations
 */

define('ECO_APP', true);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/error_handler.php';

Security::initSecureSession();

try {
    $db = Database::getInstance();
    $method = $_SERVER['REQUEST_METHOD'];
} catch (Exception $e) {
    Security::errorResponse('Database connection failed', 500);
}

/**
 * GET: List products
 */
if ($method === 'GET' && (!isset($_GET['action']) || $_GET['action'] === 'list')) {
    header('Content-Type: application/json');

    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    $category = intval($_GET['category'] ?? 0);
    $search = Security::sanitize($_GET['search'] ?? '');
    $featured = isset($_GET['featured']) && $_GET['featured'] == 1;

    $where = ["p.is_active = 1"];
    $params = [];

    if ($category > 0) {
        $where[] = "p.category_id = ?";
        $params[] = $category;
    }

    if ($search) {
        $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($featured) {
        $where[] = "p.is_featured = 1";
    }

    $whereClause = implode(' AND ', $where);

    // Get total count
    $total = $db->fetch(
        "SELECT COUNT(*) as count FROM products p WHERE $whereClause",
        $params
    )['count'];

    // Get products
    $products = $db->fetchAll(
        "SELECT p.*, c.name as category_name 
         FROM products p 
         LEFT JOIN categories c ON p.category_id = c.id 
         WHERE $whereClause 
         ORDER BY p.created_at DESC 
         LIMIT ? OFFSET ?",
        [...$params, $limit, $offset]
    );

    Security::successResponse([
        'products' => $products,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ]
    ]);
}

/**
 * GET: Get single product
 */
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get') {
    header('Content-Type: application/json');

    $id = intval($_GET['id'] ?? 0);

    if ($id <= 0) {
        Security::errorResponse('Invalid product ID');
    }

    $product = $db->fetch(
        "SELECT p.*, c.name as category_name 
         FROM products p 
         LEFT JOIN categories c ON p.category_id = c.id 
         WHERE p.id = ? AND p.is_active = 1",
        [$id]
    );

    if (!$product) {
        Security::errorResponse('Product not found');
    }

    Security::successResponse($product);
}

/**
 * GET: Get categories
 */
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'categories') {
    header('Content-Type: application/json');

    $categories = $db->fetchAll(
        "SELECT c.*, COUNT(p.id) as product_count 
         FROM categories c 
         LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1 
         WHERE c.is_active = 1 
         GROUP BY c.id 
         ORDER BY c.name"
    );

    Security::successResponse($categories);
}

/**
 * GET: Get featured products
 */
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'featured') {
    header('Content-Type: application/json');

    $products = $db->fetchAll(
        "SELECT p.*, c.name as category_name 
         FROM products p 
         LEFT JOIN categories c ON p.category_id = c.id 
         WHERE p.is_featured = 1 AND p.is_active = 1 
         ORDER BY p.created_at DESC 
         LIMIT 8"
    );

    Security::successResponse($products);
}

/**
 * POST: Add product (Admin only)
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'add') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);

    $name = Security::sanitize($data['name'] ?? '');
    $description = Security::sanitize($data['description'] ?? '');
    $price = floatval($data['price'] ?? 0);
    $stock = intval($data['stock_quantity'] ?? 0);
    $categoryId = intval($data['category_id'] ?? 0) ?: null;
    $image = Security::sanitize($data['image'] ?? '');
    $featured = isset($data['is_featured']) ? 1 : 0;

    if (empty($name) || $price <= 0) {
        Security::errorResponse('Name and price are required');
    }

    $id = $db->insert(
        "INSERT INTO products (category_id, name, description, price, stock_quantity, image, is_featured) 
         VALUES (?, ?, ?, ?, ?, ?, ?)",
        [$categoryId, $name, $description, $price, $stock, $image, $featured]
    );

    // Log action
    $db->insert(
        "INSERT INTO admin_logs (admin_id, action, description) VALUES (?, ?, ?)",
        [$_SESSION['user_id'], 'add_product', "Added product: $name"]
    );

    Security::successResponse(['id' => $id], 'Product added successfully');
}

/**
 * POST: Update product (Admin only)
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);

    if ($id <= 0) {
        Security::errorResponse('Invalid product ID');
    }

    $product = $db->fetch("SELECT * FROM products WHERE id = ?", [$id]);
    if (!$product) {
        Security::errorResponse('Product not found');
    }

    $name = Security::sanitize($data['name'] ?? $product['name']);
    $description = Security::sanitize($data['description'] ?? $product['description']);
    $price = floatval($data['price'] ?? $product['price']);
    $stock = intval($data['stock_quantity'] ?? $product['stock_quantity']);
    $categoryId = isset($data['category_id']) ? intval($data['category_id']) : $product['category_id'];
    $image = Security::sanitize($data['image'] ?? $product['image']);
    $featured = isset($data['is_featured']) ? 1 : 0;
    $active = isset($data['is_active']) ? 1 : 0;

    $db->execute(
        "UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, 
         stock_quantity = ?, image = ?, is_featured = ?, is_active = ? WHERE id = ?",
        [$categoryId, $name, $description, $price, $stock, $image, $featured, $active, $id]
    );

    // Log action
    $db->insert(
        "INSERT INTO admin_logs (admin_id, action, description) VALUES (?, ?, ?)",
        [$_SESSION['user_id'], 'update_product', "Updated product: $name (ID: $id)"]
    );

    Security::successResponse(null, 'Product updated successfully');
}

/**
 * POST: Delete product (Admin only)
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'delete') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);

    if ($id <= 0) {
        Security::errorResponse('Invalid product ID');
    }

    $product = $db->fetch("SELECT name FROM products WHERE id = ?", [$id]);
    if (!$product) {
        Security::errorResponse('Product not found');
    }

    $db->execute("UPDATE products SET is_active = 0 WHERE id = ?", [$id]);

    // Log action
    $db->insert(
        "INSERT INTO admin_logs (admin_id, action, description) VALUES (?, ?, ?)",
        [$_SESSION['user_id'], 'delete_product', "Deleted product: {$product['name']} (ID: $id)"]
    );

    Security::successResponse(null, 'Product deleted successfully');
}

/**
 * POST: Add category (Admin only)
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'add_category') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $name = Security::sanitize($data['name'] ?? '');
    $description = Security::sanitize($data['description'] ?? '');
    $image = Security::sanitize($data['image'] ?? '');

    if (empty($name)) {
        Security::errorResponse('Category name is required');
    }

    $id = $db->insert(
        "INSERT INTO categories (name, description, image) VALUES (?, ?, ?)",
        [$name, $description, $image]
    );

    $db->insert(
        "INSERT INTO admin_logs (admin_id, action, description) VALUES (?, ?, ?)",
        [$_SESSION['user_id'], 'add_category', "Added category: $name"]
    );

    Security::successResponse(['id' => $id], 'Category added successfully');
}
