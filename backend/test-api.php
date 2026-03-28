<?php

/**
 * Test API endpoint
 */
header('Content-Type: application/json');

// Show errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/Database.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    echo json_encode([
        'success' => true,
        'message' => 'Database connection successful',
        'info' => [
            'server' => DB_HOST,
            'database' => DB_NAME,
            'user' => DB_USER
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
