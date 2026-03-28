<?php

/**
 * E-CO Database Configuration
 * Secure configuration for MySQL connection
 */

// Prevent direct access
if (!defined('ECO_APP')) {
    die('Direct access not permitted');
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'eco_shop');
define('DB_USER', 'root');
define('DB_PASS','');
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'E-CO Shop');
define('APP_URL', 'http://localhost/eco');
define('APP_DEBUG', true); // Set to false in production

// Session Configuration
define('SESSION_LIFETIME', 86400); // 24 hours
define('SESSION_NAME', 'eco_session');

// Security Configuration
define('HASH_ALGO', 'bcrypt');
define('HASH_COST', 12);
define('TOKEN_LENGTH', 32);
define('VERIFICATION_CODE_LENGTH', 6);
define('VERIFICATION_CODE_EXPIRY', 900); // 15 minutes
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes

// 2FA Configuration
define('2FA_ISSUER', 'E-CO Shop');
define('2FA_DIGITS', 6);
define('2FA_PERIOD', 30);

// Pagination
define('ITEMS_PER_PAGE', 12);

// File Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Timezone
date_default_timezone_set('UTC');

// Error Reporting (Production)
if (!APP_DEBUG) {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
