<?php

/**
 * E-CO Authentication API
 * Handles user registration, login, and 2FA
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
 * POST: Generate QR login code for current user (Profile)
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'generate-qr') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $userId = $_SESSION['user_id'];
    $qrToken = Security::generateQRToken();
    $qrUrl = Security::getQRLoginURL($userId, $qrToken);
    $qrExpires = date('Y-m-d H:i:s', time() + 1800); // 30 minutes

    $db->execute(
        "UPDATE users SET qr_token = ?, qr_code_url = ?, qr_expires = ? WHERE id = ?",
        [$qrToken, $qrUrl, $qrExpires, $userId]
    );

    Security::successResponse([
        'qr_code_url' => $qrUrl,
        'qr_token' => $qrToken,
        'expires' => $qrExpires
    ]);
}

/**
 * POST: Register new user
 */

if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'register') {
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);

    // Validate input
    $username = Security::sanitize($data['username'] ?? '');
    $email = Security::sanitizeEmail($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $fullName = Security::sanitize($data['full_name'] ?? '');

    // Validation checks
    if (empty($username) || empty($email) || empty($password)) {
        Security::errorResponse('All fields are required');
    }

    if (!Security::isValidUsername($username)) {
        Security::errorResponse('Username must be 3-50 characters, alphanumeric and underscore only');
    }

    if (!Security::isValidEmail($email)) {
        Security::errorResponse('Invalid email address');
    }

    if (!Security::isValidPassword($password)) {
        Security::errorResponse('Password must be at least 8 characters');
    }

    // Check existing user
    $existingUser = $db->fetch(
        "SELECT id FROM users WHERE username = ? OR email = ?",
        [$username, $email]
    );

    if ($existingUser) {
        Security::errorResponse('Username or email already exists');
    }

    // Hash password
    $hashedPassword = Security::hashPassword($password);

    // Generate verification code
    $verificationCode = Security::generateVerificationCode();
    $codeExpiry = date('Y-m-d H:i:s', time() + VERIFICATION_CODE_EXPIRY);

    // Insert user
    try {
        $userId = $db->insert(
            "INSERT INTO users (username, email, password, full_name, verification_code, verification_expires) 
             VALUES (?, ?, ?, ?, ?, ?)",
            [$username, $email, $hashedPassword, $fullName, $verificationCode, $codeExpiry]
        );

        // For demo purposes, auto-verify the user
        $db->execute(
            "UPDATE users SET verification_code = NULL, verification_expires = NULL WHERE id = ?",
            [$userId]
        );

        // Generate QR login
        $qrToken = Security::generateQRToken();
        $qrUrl = Security::getQRLoginURL($userId, $qrToken);
        $qrExpires = date('Y-m-d H:i:s', strtotime('+30 days'));

        $db->execute(
            "UPDATE users SET qr_token = ?, qr_code_url = ?, qr_expires = ? WHERE id = ?",
            [$qrToken, $qrUrl, $qrExpires, $userId]
        );

        Security::successResponse([
            'message' => 'Registration successful! Your QR login is ready.',
            'qr_code_url' => $qrUrl,
            'qr_token' => $qrToken,
            'qr_expires' => $qrExpires
        ]);
    } catch (Exception $e) {
        Security::errorResponse('Registration failed. Please try again.');
    }
}


/**
 * POST: Login with 2FA support
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'login') {
    header('Content-Type: application/json');

    // Check for lockout
    $email = Security::sanitizeEmail($_POST['email'] ?? '');

    if (Security::isLockedOut($email)) {
        Security::errorResponse('Too many login attempts. Please try again later.', 429);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $email = Security::sanitizeEmail($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $rememberMe = $data['remember_me'] ?? false;

    if (empty($email) || empty($password)) {
        Security::errorResponse('Email and password are required');
    }

    // Find user
    $user = $db->fetch(
        "SELECT * FROM users WHERE email = ? AND is_active = 1",
        [$email]
    );

    if (!$user || !Security::verifyPassword($password, $user['password'])) {
        Security::logLoginAttempt($user['id'] ?? 0, false);
        Security::errorResponse('Invalid email or password');
    }

    // Check if 2FA is enabled
    if ($user['two_factor_enabled'] && !empty($user['two_factor_secret'])) {
        // Store partial session
        $_SESSION['2fa_user_id'] = $user['id'];
        $_SESSION['2fa_pending'] = true;
        Security::successResponse([
            'require_2fa' => true,
            'message' => 'Please enter your 2FA code'
        ]);
    }

    // Complete login
    completeLogin($user);
}

/**
 * POST: Verify 2FA code
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'verify2fa') {
    header('Content-Type: application/json');

    if (empty($_SESSION['2fa_user_id']) || empty($_SESSION['2fa_pending'])) {
        Security::errorResponse('Invalid session');
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $code = $data['code'] ?? '';

    if (empty($code) || strlen($code) !== 6) {
        Security::errorResponse('Invalid 2FA code');
    }

    $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['2fa_user_id']]);

    if (!$user) {
        Security::errorResponse('User not found');
    }

    if (!Security::verify2FACode($user['two_factor_secret'], $code)) {
        Security::errorResponse('Invalid 2FA code');
    }

    unset($_SESSION['2fa_user_id']);
    unset($_SESSION['2fa_pending']);

    completeLogin($user);
}

/**
 * POST: QR Login
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'qr-login') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);
    $token = Security::sanitize($data['token'] ?? '');

    if (empty($token)) {
        Security::errorResponse('QR token required');
    }

    $user = Security::validateQRToken($db, $token);
    if (!$user) {
        Security::errorResponse('Invalid or expired QR code');
    }

    // Optional: Invalidate after use (one-time use)
    // Security::invalidateQR($user['id'], $db);

    completeLogin($user);
}

/**
 * POST: Logout
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'logout') {
    if (Security::isLoggedIn()) {
        Security::invalidateQR($_SESSION['user_id'], $db);
    }
    Security::clearSession();
    Security::successResponse(null, 'Logged out successfully');
}


/**
 * POST: Enable 2FA
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'enable2fa') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $user = db()->fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);

    if (!$user) {
        Security::errorResponse('User not found');
    }

    if ($user['two_factor_enabled']) {
        Security::errorResponse('2FA is already enabled');
    }

    $secret = Security::generate2FASecret();
    $qrCodeUrl = Security::get2FAQRCodeURL($user['email'], $secret);

    // Store secret temporarily
    $_SESSION['2fa_pending_setup'] = $secret;

    Security::successResponse([
        'secret' => $secret,
        'qr_code_url' => $qrCodeUrl
    ]);
}

/**
 * POST: Confirm 2FA setup
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'confirm2fa') {
    Security::requireAuth();
    header('Content-Type: application/json');

    if (empty($_SESSION['2fa_pending_setup'])) {
        Security::errorResponse('Invalid session');
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $code = $data['code'] ?? '';

    if (empty($code) || strlen($code) !== 6) {
        Security::errorResponse('Invalid 2FA code');
    }

    if (!Security::verify2FACode($_SESSION['2fa_pending_setup'], $code)) {
        unset($_SESSION['2fa_pending_setup']);
        Security::errorResponse('Invalid 2FA code');
    }

    $db->execute(
        "UPDATE users SET two_factor_enabled = 1, two_factor_secret = ? WHERE id = ?",
        [$_SESSION['2fa_pending_setup'], $_SESSION['user_id']]
    );

    unset($_SESSION['2fa_pending_setup']);

    Security::successResponse(null, '2FA has been enabled successfully');
}

/**
 * POST: Disable 2FA
 */
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'disable2fa') {
    Security::requireAuth();
    header('Content-Type: application/json');

    $data = json_decode(file_get_contents('php://input'), true);
    $password = $data['password'] ?? '';

    $user = db()->fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);

    if (!$user || !Security::verifyPassword($password, $user['password'])) {
        Security::errorResponse('Invalid password');
    }

    $db->execute(
        "UPDATE users SET two_factor_enabled = 0, two_factor_secret = NULL WHERE id = ?",
        [$_SESSION['user_id']]
    );

    Security::successResponse(null, '2FA has been disabled');
}

/**
 * GET: Check authentication status
 */
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'status') {
    header('Content-Type: application/json');

    if (Security::isLoggedIn()) {
        $user = $db->fetch("SELECT id, username, email, full_name, two_factor_enabled, role FROM users WHERE id = ?", [$_SESSION['user_id']]);
        Security::successResponse(['authenticated' => true, 'user' => $user]);
    }

    Security::successResponse(['authenticated' => false]);
}

/**
 * Complete login process
 */
function completeLogin(array $user): void
{
    Security::logLoginAttempt($user['id'], true);
    Security::setSessionUser($user);

    // Create session record
    $token = Security::generateToken();
    $expiresAt = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);

    db()->insert(
        "INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at) 
         VALUES (?, ?, ?, ?, ?)",
        [$user['id'], $token, Security::getClientIP(), $_SERVER['HTTP_USER_AGENT'] ?? '', $expiresAt]
    );

    Security::successResponse([
        'authenticated' => true,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role']
        ],
        'token' => $token
    ]);
}
