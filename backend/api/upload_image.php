و <?php

/**
 * E-CO Image Upload API - Admin only
 * Handles product image uploads
 */

define('ECO_APP', true);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/error_handler.php';

Security::initSecureSession();
Security::requireAdmin();

header('Content-Type: application/json');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        Security::errorResponse('Only POST allowed', 405);
    }

    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        Security::errorResponse('No image file provided', 400);
    }

    $file = $_FILES['image'];
    $fileName = $file['name'];
    $fileTmp = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    // Validate file size
    if ($fileSize > MAX_FILE_SIZE) {
        Security::errorResponse('File too large. Max 5MB', 400);
    }

    // Validate extension
    if (!in_array($fileExt, ALLOWED_EXTENSIONS)) {
        Security::errorResponse('Invalid file type. Allowed: JPG, PNG, GIF, WebP', 400);
    }

    // Generate unique filename
    $newFileName = uniqid('product_', true) . '.' . $fileExt;
    $uploadPath = UPLOAD_DIR . 'products/' . $newFileName;

    // Ensure upload directory exists
    if (!is_dir(UPLOAD_DIR . 'products/')) {
        mkdir(UPLOAD_DIR . 'products/', 0755, true);
    }

    // Move uploaded file
    if (!move_uploaded_file($fileTmp, $uploadPath)) {
        Security::errorResponse('Failed to save image', 500);
    }

    // Log admin action
    $db = Database::getInstance();
    $db->insert(
        "INSERT INTO admin_logs (admin_id, action, description) VALUES (?, ?, ?)",
        [$_SESSION['user_id'], 'upload_image', "Uploaded product image: $newFileName"]
    );

    Security::successResponse([
        'filename' => 'products/' . $newFileName,
        'url' => APP_URL . '/uploads/' . $newFileName
    ], 'Image uploaded successfully');
} catch (Exception $e) {
    Security::errorResponse('Upload failed: ' . $e->getMessage(), 500);
}
