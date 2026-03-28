<?php

/**
 * E-CO User API
 * Handles user profile and settings
 */
// معناه
define('ECO_APP', true); //معناه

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
 * GET: Get user profile
 */
if ($method === 'GET' && (!isset($_GET['action']) || $_GET['action'] === 'profile')) {
    Security::requireAuth();
    header('Content-Type: application/json');

    $user = $db->fetch(
        "SELECT id, username, email, full_name, phone, address, role, two_factor_enabled, created_at 
         FROM users WHERE id = ?",
        [$_SESSION['user_id']]
    );

    if (!$user) {
        Security::errorResponse('User not found');
    }

    // Get order count
    $user['order_count'] = $db->fetch(
        "SELECT COUNT(*) as count FROM orders WHERE user_id = ?",
        [$_SESSION['user_id']]
    )['count'];

    Security::successResponse($user);
}

/**
 * POST: Update profile
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $userId = $_SESSION['user_id'];

    $fullName = Security::sanitize($data['full_name'] ?? '');
    $phone = Security::sanitize($data['phone'] ?? '');
    $address = Security::sanitize($data['address'] ?? '');

    $db->execute(
        "UPDATE users SET full_name = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?",
        [$fullName, $phone, $address, $userId]
    );

    Security::successResponse(null, 'Profile updated successfully');
}

/**
 * POST: Change password
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'change_password') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $currentPassword = $data['current_password'] ?? '';
    $newPassword = $data['new_password'] ?? '';
    $confirmPassword = $data['confirm_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        Security::errorResponse('All password fields are required');
    }

    if ($newPassword !== $confirmPassword) {
        Security::errorResponse('New passwords do not match');
    }

    if (!Security::isValidPassword($newPassword)) {
        Security::errorResponse('Password must be at least 8 characters');
    }

    $user = $db->fetch("SELECT password FROM users WHERE id = ?", [$_SESSION['user_id']]);

    if (!$user || !Security::verifyPassword($currentPassword, $user['password'])) {
        Security::errorResponse('Current password is incorrect');
    }

    $hashedPassword = Security::hashPassword($newPassword);

    $db->execute(
        "UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?",
        [$hashedPassword, $_SESSION['user_id']]
    );

    Security::successResponse(null, 'Password changed successfully');
}

/**
 * GET: Get all users (Admin only)
 */
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'users') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = ITEMS_PER_PAGE;
    $offset = ($page - 1) * $limit;

    $total = $db->fetch("SELECT COUNT(*) as count FROM users")['count'];

    $users = $db->fetchAll(
        "SELECT id, username, email, full_name, role, is_active, two_factor_enabled, created_at 
         FROM users 
         ORDER BY created_at DESC 
         LIMIT ? OFFSET ?",
        [$limit, $offset]
    );

    // Get order count for each user
    foreach ($users as &$user) {
        $user['order_count'] = $db->fetch(
            "SELECT COUNT(*) as count FROM orders WHERE user_id = ?",
            [$user['id']]
        )['count'];
    }

    Security::successResponse([
        'users' => $users,
        'pagination' => [
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ]
    ]);
}

/**
 * POST: Toggle user status (Admin only)
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'toggle_status') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $userId = intval($data['user_id'] ?? 0);

    if ($userId <= 0 || $userId === $_SESSION['user_id']) {
        Security::errorResponse('Invalid user');
    }

    $db->execute(
        "UPDATE users SET is_active = NOT is_active WHERE id = ?",
        [$userId]
    );

    $db->insert(
        "INSERT INTO admin_logs (admin_id, action, description) VALUES (?, ?, ?)",
        [$_SESSION['user_id'], 'toggle_user_status', "Toggled status for user ID: $userId"]
    );

    Security::successResponse(null, 'User status updated');
}

/**
 * POST: Update user role (Admin only)
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update_role') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $userId = intval($data['user_id'] ?? 0);
    $role = Security::sanitize($data['role'] ?? '');

    if ($userId <= 0 || $userId === $_SESSION['user_id']) {
        Security::errorResponse('Invalid user');
    }

    if (!in_array($role, ['customer', 'admin'])) {
        Security::errorResponse('Invalid role');
    }

    $db->execute(
        "UPDATE users SET role = ?, updated_at = NOW() WHERE id = ?",
        [$role, $userId]
    );

    $db->insert(
        "INSERT INTO admin_logs (admin_id, action, description) VALUES (?, ?, ?)",
        [$_SESSION['user_id'], 'update_user_role', "Changed role to $role for user ID: $userId"]
    );

    Security::successResponse(null, 'User role updated');
}

/**
 * GET: Get admin logs (Admin only)
 */
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'logs') {
    Security::requireAdmin();
    header('Content-Type: application/json');

    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = 50;
    $offset = ($page - 1) * $limit;

    $logs = $db->fetchAll(
        "SELECT l.*, u.username 
         FROM admin_logs l 
         JOIN users u ON l.admin_id = u.id 
         ORDER BY l.created_at DESC 
         LIMIT ? OFFSET ?",
        [$limit, $offset]
    );

    Security::successResponse($logs);
}
