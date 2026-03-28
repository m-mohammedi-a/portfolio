<?php

/**
 * E-CO Cart API
 * Handles shopping cart operations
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
 * GET: Get cart items
 */
if ($method === 'GET') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $userId = $_SESSION['user_id'];

    $items = $db->fetchAll(
        "SELECT c.id as cart_id, c.quantity, p.* 
         FROM cart c 
         JOIN products p ON c.product_id = p.id 
         WHERE c.user_id = ? AND p.is_active = 1",
        [$userId]
    );

    $total = 0;
    foreach ($items as &$item) {
        $item['subtotal'] = $item['price'] * $item['quantity'];
        $total += $item['subtotal'];
    }

    Security::successResponse([
        'items' => $items,
        'total' => $total,
        'count' => count($items)
    ]);
}

/**
 * POST: Add to cart
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'add') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $productId = intval($data['product_id'] ?? 0);
    $quantity = max(1, intval($data['quantity'] ?? 1));
    $userId = $_SESSION['user_id'];

    if ($productId <= 0) {
        Security::errorResponse('Invalid product ID');
    }

    // Check if product exists and has stock
    $product = $db->fetch(
        "SELECT * FROM products WHERE id = ? AND is_active = 1",
        [$productId]
    );

    if (!$product) {
        Security::errorResponse('Product not found');
    }

    if ($product['stock_quantity'] < $quantity) {
        Security::errorResponse('Not enough stock available');
    }

    // Check if already in cart
    $existingItem = $db->fetch(
        "SELECT * FROM cart WHERE user_id = ? AND product_id = ?",
        [$userId, $productId]
    );

    if ($existingItem) {
        // Update quantity
        $newQuantity = $existingItem['quantity'] + $quantity;

        if ($newQuantity > $product['stock_quantity']) {
            $newQuantity = $product['stock_quantity'];
        }

        $db->execute(
            "UPDATE cart SET quantity = ? WHERE id = ?",
            [$newQuantity, $existingItem['id']]
        );
    } else {
        // Add new item
        $db->insert(
            "INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)",
            [$userId, $productId, $quantity]
        );
    }

    // Get cart count
    $cartCount = $db->fetch(
        "SELECT COUNT(*) as count FROM cart WHERE user_id = ?",
        [$userId]
    )['count'];

    Security::successResponse(['cart_count' => $cartCount], 'Product added to cart');
}

/**
 * POST: Update cart item quantity
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $cartId = intval($data['cart_id'] ?? 0);
    $quantity = intval($data['quantity'] ?? 0);
    $userId = $_SESSION['user_id'];

    if ($cartId <= 0) {
        Security::errorResponse('Invalid cart item');
    }

    if ($quantity <= 0) {
        Security::errorResponse('Invalid quantity');
    }

    // Get cart item
    $cartItem = $db->fetch(
        "SELECT c.*, p.stock_quantity 
         FROM cart c 
         JOIN products p ON c.product_id = p.id 
         WHERE c.id = ? AND c.user_id = ?",
        [$cartId, $userId]
    );

    if (!$cartItem) {
        Security::errorResponse('Cart item not found');
    }

    if ($quantity > $cartItem['stock_quantity']) {
        Security::errorResponse('Not enough stock available');
    }

    $db->execute(
        "UPDATE cart SET quantity = ? WHERE id = ?",
        [$quantity, $cartId]
    );

    Security::successResponse(null, 'Cart updated');
}

/**
 * POST: Remove from cart
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'remove') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $cartId = intval($data['cart_id'] ?? 0);
    $userId = $_SESSION['user_id'];

    if ($cartId <= 0) {
        Security::errorResponse('Invalid cart item');
    }

    $db->execute(
        "DELETE FROM cart WHERE id = ? AND user_id = ?",
        [$cartId, $userId]
    );

    Security::successResponse(null, 'Item removed from cart');
}

/**
 * POST: Clear cart
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'clear') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $userId = $_SESSION['user_id'];

    $db->execute("DELETE FROM cart WHERE user_id = ?", [$userId]);

    Security::successResponse(null, 'Cart cleared');
}

/**
 * GET: Get cart count (for header badge)
 */
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'count') {
    header('Content-Type: application/json');

    if (!Security::isLoggedIn()) {
        Security::successResponse(['count' => 0]);
    }

    $count = $db->fetch(
        "SELECT COUNT(*) as count FROM cart WHERE user_id = ?",
        [$_SESSION['user_id']]
    )['count'];

    Security::successResponse(['count' => $count]);
}
