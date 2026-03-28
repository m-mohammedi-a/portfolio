<?php

/**
 * E-CO Orders API
 * Handles order management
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
 * GET: Get user orders
 */
if ($method === 'GET' && (!isset($_GET['action']) || $_GET['action'] === 'list')) {
    Security::requireAuth();
    header('Content-Type: application/json');

    $userId = $_SESSION['user_id'];
    $isAdmin = Security::isAdmin();

    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    $status = Security::sanitize($_GET['status'] ?? '');

    $where = ["o.user_id = ?"];
    $params = [$userId];

    if ($isAdmin && !empty($_GET['user_id'])) {
        $where = ["1=1"];
        $params = [];
        if (intval($_GET['user_id']) > 0) {
            $where[] = "o.user_id = ?";
            $params[] = intval($_GET['user_id']);
        }
    }

    if (!empty($status) && in_array($status, ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'])) {
        $where[] = "o.status = ?";
        $params[] = $status;
    }

    $whereClause = implode(' AND ', $where);

    // Get total count
    $total = $db->fetch(
        "SELECT COUNT(*) as count FROM orders o WHERE $whereClause",
        $params
    )['count'];

    // Get orders
    $orders = $db->fetchAll(
        "SELECT o.*, u.username, u.email 
         FROM orders o 
         JOIN users u ON o.user_id = u.id 
         WHERE $whereClause 
         ORDER BY o.created_at DESC 
         LIMIT ? OFFSET ?",
        [...$params, $limit, $offset]
    );

    // Get order items for each order
    foreach ($orders as &$order) {
        $order['items'] = $db->fetchAll(
            "SELECT oi.*, p.name, p.image 
             FROM order_items oi 
             JOIN products p ON oi.product_id = p.id 
             WHERE oi.order_id = ?",
            [$order['id']]
        );
    }

    Security::successResponse([
        'orders' => $orders,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ]
    ]);
}

/**
 * GET: Get single order
 */
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $id = intval($_GET['id'] ?? 0);
    $userId = $_SESSION['user_id'];
    $isAdmin = Security::isAdmin();

    if ($id <= 0) {
        Security::errorResponse('Invalid order ID');
    }

    $where = $isAdmin ? "o.id = ?" : "o.id = ? AND o.user_id = ?";
    $params = $isAdmin ? [$id] : [$id, $userId];

    $order = $db->fetch(
        "SELECT o.*, u.username, u.email, u.full_name, u.phone, u.address 
         FROM orders o 
         JOIN users u ON o.user_id = u.id 
         WHERE $where",
        $params
    );

    if (!$order) {
        Security::errorResponse('Order not found');
    }

    // Get order items
    $order['items'] = $db->fetchAll(
        "SELECT oi.*, p.name, p.image 
         FROM order_items oi 
         JOIN products p ON oi.product_id = p.id 
         WHERE oi.order_id = ?",
        [$id]
    );

    Security::successResponse($order);
}

/**
 * POST: Create order (Checkout)
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'create') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $userId = $_SESSION['user_id'];
    $data = json_decode(file_get_contents('php://input'), true);

    // Get cart items
    $cartItems = $db->fetchAll(
        "SELECT c.*, p.price, p.stock_quantity, p.name 
         FROM cart c 
         JOIN products p ON c.product_id = p.id 
         WHERE c.user_id = ?",
        [$userId]
    );

    if (empty($cartItems)) {
        Security::errorResponse('Cart is empty');
    }

    // Validate stock
    foreach ($cartItems as $item) {
        if ($item['quantity'] > $item['stock_quantity']) {
            Security::errorResponse("Not enough stock for: {$item['name']}");
        }
    }

    // Calculate total
    $total = 0;
    foreach ($cartItems as $item) {
        $total += $item['price'] * $item['quantity'];
    }

    // Shipping info
    $shippingAddress = Security::sanitize($data['shipping_address'] ?? '');
    $shippingPhone = Security::sanitize($data['shipping_phone'] ?? '');
    $notes = Security::sanitize($data['notes'] ?? '');

    if (empty($shippingAddress) || empty($shippingPhone)) {
        Security::errorResponse('Shipping address and phone are required');
    }

    // Generate order number
    $orderNumber = 'ECO-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));

    $logFile = __DIR__ . '/../logs/order-debug.log';
    file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] CREATE ORDER START - user_id: " . $userId . ", cartItems: " . count($cartItems) . ", total: " . $total . " | IP: " . $_SERVER['REMOTE_ADDR'] . "\n", FILE_APPEND | LOCK_EX);

    // Verify session
    if (empty($_SESSION['user_id'])) {
        file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] ERROR: No user_id in session\n", FILE_APPEND | LOCK_EX);
        Security::errorResponse('Session invalid');
    }

    try {
        $db->beginTransaction();

        // Create order
        $orderId = $db->insert(
            "INSERT INTO orders (user_id, order_number, total_amount, status, shipping_address, shipping_phone, notes) 
             VALUES (?, ?, ?, 'pending', ?, ?, ?)",
            [$userId, $orderNumber, $total, $shippingAddress, $shippingPhone, $notes]
        );

        // Create order items
        foreach ($cartItems as $item) {
            $subtotal = $item['price'] * $item['quantity'];

            $db->insert(
                "INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal) 
                 VALUES (?, ?, ?, ?, ?)",
                [$orderId, $item['product_id'], $item['quantity'], $item['price'], $subtotal]
            );

            // Reduce stock
            $db->execute(
                "UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?",
                [$item['quantity'], $item['product_id']]
            );
        }

        // Clear cart
        $db->execute("DELETE FROM cart WHERE user_id = ?", [$userId]);

        $db->commit();

        file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] ORDER SUCCESS - ID: {$orderId}, Number: {$orderNumber}\n", FILE_APPEND | LOCK_EX);

        Security::successResponse([
            'order_id' => $orderId,
            'order_number' => $orderNumber
        ], 'Order placed successfully');
    } catch (Exception $e) {
        $db->rollback();
        file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] ORDER FAILED: " . $e->getMessage() . "\n", FILE_APPEND | LOCK_EX);
        Security::errorResponse('Failed to create order: ' . $e->getMessage());
    }
}

/**
 * POST: Update order status (Admin only)
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update_status') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $orderId = intval($data['order_id'] ?? 0);
    $status = Security::sanitize($data['status'] ?? '');
    $rejectReason = Security::sanitize($data['reject_reason'] ?? '');

    $validStatuses = ['confirmed', 'cancelled']; // Only approve/reject for pending orders

    if ($orderId <= 0 || !in_array($status, $validStatuses)) {
        Security::errorResponse('Valid actions: approve (confirmed) or reject (cancelled)');
    }

    $order = $db->fetch("SELECT * FROM orders WHERE id = ?", [$orderId]);

    if (!$order) {
        Security::errorResponse('Order not found');
    }

    if ($order['status'] !== 'pending') {
        Security::errorResponse('Only pending orders can be approved/rejected');
    }

    $adminId = $_SESSION['user_id'];
    $updateData = ['status' => $status, 'admin_id' => $adminId];

    if ($status === 'cancelled' && empty($rejectReason)) {
        Security::errorResponse('Reject reason required');
    }
    if ($status === 'cancelled') {
        $updateData['reject_reason'] = $rejectReason;
    } else {
        $updateData['approved_at'] = date('Y-m-d H:i:s');
    }

    $db->execute(
        "UPDATE orders SET status = ?, admin_id = ?, " .
            ($status === 'cancelled' ? "reject_reason = ?, " : "approved_at = ?, ") .
            "updated_at = NOW() WHERE id = ?",
        array_values(array_merge($updateData, [$orderId]))
    );

    // Stock handling (already correct: deduct on approve, restore on reject)
    if ($status === 'cancelled') {
        $items = $db->fetchAll(
            "SELECT product_id, quantity FROM order_items WHERE order_id = ?",
            [$orderId]
        );
        foreach ($items as $item) {
            $db->execute(
                "UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?",
                [$item['quantity'], $item['product_id']]
            );
        }
    }

    // Log action
    $actionDesc = $status === 'confirmed' ? 'Approved' : 'Rejected';
    $db->insert(
        "INSERT INTO admin_logs (admin_id, action, description) VALUES (?, ?, ?)",
        [$adminId, 'order_' . $status, "{$actionDesc} order #{$order['order_number']} " .
            ($status === 'cancelled' ? "- Reason: {$rejectReason}" : '')]
    );

    $responseMsg = $status === 'confirmed' ? 'Order approved successfully' : 'Order rejected';
    Security::successResponse(null, $responseMsg);
}

/**
 * POST: Cancel order
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'cancel') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $orderId = intval($data['order_id'] ?? 0);
    $userId = $_SESSION['user_id'];

    if ($orderId <= 0) {
        Security::errorResponse('Invalid order ID');
    }

    $order = $db->fetch(
        "SELECT * FROM orders WHERE id = ? AND user_id = ?",
        [$orderId, $userId]
    );

    if (!$order) {
        Security::errorResponse('Order not found');
    }

    // Only pending orders can be cancelled
    if ($order['status'] !== 'pending') {
        Security::errorResponse('Only pending orders can be cancelled');
    }

    try {
        $db->beginTransaction();

        $db->execute(
            "UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?",
            [$orderId]
        );

        // Restore stock
        $items = $db->fetchAll(
            "SELECT product_id, quantity FROM order_items WHERE order_id = ?",
            [$orderId]
        );

        foreach ($items as $item) {
            $db->execute(
                "UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?",
                [$item['quantity'], $item['product_id']]
            );
        }

        $db->commit();

        Security::successResponse(null, 'Order cancelled successfully');
    } catch (Exception $e) {
        $db->rollback();
        Security::errorResponse('Failed to cancel order');
    }
}

/**
 * GET: Get order statistics (Admin only)
 */
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'stats') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $stats = [];

    // Total orders
    $stats['total_orders'] = $db->fetch("SELECT COUNT(*) as count FROM orders")['count'];

    // Orders by status
    $stats['by_status'] = $db->fetchAll(
        "SELECT status, COUNT(*) as count FROM orders GROUP BY status"
    );

    // Total revenue
    $stats['total_revenue'] = $db->fetch(
        "SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status != 'cancelled'"
    )['total'];

    // Today's orders
    $stats['today_orders'] = $db->fetch(
        "SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()"
    )['count'];

    // Weekly orders
    $stats['weekly_orders'] = $db->fetch(
        "SELECT COUNT(*) as count FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
    )['count'];

    // Recent orders
    $stats['recent_orders'] = $db->fetchAll(
        "SELECT o.*, u.username 
         FROM orders o 
         JOIN users u ON o.user_id = u.id 
         ORDER BY o.created_at DESC 
         LIMIT 5"
    );

    Security::successResponse($stats);
}
