<?php

/**
 * E-CO Security Helper Class
 * Handles authentication, authorization, and security utilities
 */

class Security
{

    /**
     * Hash password securely
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => HASH_COST]);
    }

    /**
     * Verify password
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Generate random token
     */
    public static function generateToken(int $length = TOKEN_LENGTH): string
    {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Generate verification code
     */
    public static function generateVerificationCode(): string
    {
        return str_pad((string) random_int(0, 999999), VERIFICATION_CODE_LENGTH, '0', STR_PAD_LEFT);
    }

    /**
     * Generate 2FA secret
     */
    public static function generate2FASecret(): string
    {
        return bin2hex(random_bytes(20));
    }

    /**
     * Verify 2FA code
     */
    public static function verify2FACode(string $secret, string $code): bool
    {
        $timeSlice = floor(time() / 30);

        for ($i = -1; $i <= 1; $i++) {
            $expectedCode = self::getHOTPCode($secret, $timeSlice + $i);
            if (hash_equals($expectedCode, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get HOTP code
     */
    private static function getHOTPCode(string $secret, int $counter): string
    {
        $hash = hash_hmac('sha1', pack('N*', 0) . pack('N*', $counter), hex2bin($secret), true);
        $offset = ord($hash[strlen($hash) - 1]) & 0xf;

        $binary = (
            (ord($hash[$offset + 0]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff);

        $otp = $binary % pow(10, 6);
        return str_pad((string) $otp, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Generate TOTP URL for QR code
     */
    public static function get2FAQRCodeURL(string $accountName, string $secret): string
    {
        $issuer = urlencode('E-CO Shop');
        $account = urlencode($accountName);
        return "otpauth://totp/{$issuer}:{$account}?secret={$secret}&issuer={$issuer}&digits=6";
    }

    /**
     * Sanitize input
     */
    public static function sanitize(string $input): string
    {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        return $input;
    }

    /**
     * Sanitize email
     */
    public static function sanitizeEmail(string $email): string
    {
        return filter_var($email, FILTER_SANITIZE_EMAIL);
    }

    /**
     * Validate email
     */
    public static function isValidEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate username
     */
    public static function isValidUsername(string $username): bool
    {
        return preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username) === 1;
    }

    /**
     * Validate password strength
     */
    public static function isValidPassword(string $password): bool
    {
        return strlen($password) >= 8;
    }

    /**
     * Get client IP address
     */
    public static function getClientIP(): string
    {
        $ip = '';

        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        }

        return filter_var(trim($ip), FILTER_VALIDATE_IP) ?: '0.0.0.0';
    }

    /**
     * Check if request is AJAX
     */
    public static function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Generate CSRF token
     */
    public static function generateCSRFToken(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = self::generateToken();
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Validate CSRF token
     */
    public static function validateCSRFToken(string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return !empty($_SESSION['csrf_token']) &&
            hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Set secure session
     */
    public static function initSecureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Strict');
            session_start();
        }

        // Regenerate session ID periodically
        if (!isset($_SESSION['last_regeneration'])) {
            $_SESSION['last_regeneration'] = time();
        } elseif (time() - $_SESSION['last_regeneration'] > 300) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    }

    /**
     * Set session user
     */
    public static function setSessionUser(array $user): void
    {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_time'] = time();
    }

    /**
     * Get session user
     */
    public static function getSessionUser(): ?array
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'] ?? '',
            'email' => $_SESSION['email'] ?? '',
            'role' => $_SESSION['role'] ?? 'customer'
        ];
    }

    /**
     * Check if user is logged in
     */
    public static function isLoggedIn(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    /**
     * Check if user is admin
     */
    public static function isAdmin(): bool
    {
        return self::isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
    }

    /**
     * Clear session
     */
    public static function clearSession(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();
        }
    }

    /**
     * Log login attempt
     */
    public static function logLoginAttempt(int $userId, bool $successful): void
    {
        $db = db();
        $db->insert(
            "INSERT INTO login_attempts (user_id, ip_address, successful) VALUES (?, ?, ?)",
            [$userId, self::getClientIP(), $successful ? 1 : 0]
        );
    }

    /**
     * Check login attempts
     */
    public static function isLockedOut(string $email): bool
    {
        $db = db();
        $lockoutTime = time() - LOGIN_LOCKOUT_TIME;

        $result = $db->fetch(
            "SELECT COUNT(*) as attempts FROM login_attempts 
             WHERE ip_address = ? AND attempted_at > FROM_UNIXTIME(?) AND successful = 0",
            [self::getClientIP(), $lockoutTime]
        );

        return ($result['attempts'] ?? 0) >= MAX_LOGIN_ATTEMPTS;
    }

    /**
     * Set JSON response
     */
    public static function jsonResponse(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Set error response
     */
    public static function errorResponse(string $message, int $statusCode = 400): void
    {
        self::jsonResponse(['success' => false, 'error' => $message], $statusCode);
    }

    /**
     * Set success response
     */
    public static function successResponse(mixed $data = null, string $message = 'Success'): void
    {
        self::jsonResponse(['success' => true, 'message' => $message, 'data' => $data]);
    }

    /**
     * Require authentication
     */
    public static function requireAuth(): void
    {
        self::initSecureSession();

        if (!self::isLoggedIn()) {
            if (self::isAjax()) {
                self::errorResponse('Authentication required', 401);
            }
            header('Location: ' . APP_URL . '/login.php');
            exit;
        }
    }

    /**
     * Require admin
     */
    public static function requireAdmin(): void
    {
        self::initSecureSession();

        if (!self::isAdmin()) {
            if (self::isAjax()) {
                self::errorResponse('Admin access required', 403);
            }
            header('Location: ' . APP_URL);
            exit;
        }
    }

    /**
     * Generate QR login token
     */
    public static function generateQRToken(): string
    {
        return self::generateToken(32);
    }

    /**
     * Get QR code URL for user login
     */
    public static function getQRLoginURL(string $userId, string $token): string
    {
        $data = "ecoshop://login?user_id={$userId}&token=" . urlencode($token);
        $qrData = urlencode($data);
        return "https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl={$qrData}&choe=UTF-8";
    }

    /**
     * Invalidate QR token for user
     */
    public static function invalidateQR(int $userId, $db = null): bool
    {
        if (!$db) {
            $db = db();
        }
        return $db->execute(
            "UPDATE users SET qr_token = NULL, qr_code_url = NULL, qr_expires = NULL WHERE id = ?",
            [$userId]
        ) !== false;
    }

    /**
     * Validate QR login (called from auth)
     */
    public static function validateQRToken($db, string $token): ?array
    {
        $user = $db->fetch(
            "SELECT id, username, email, role FROM users 
             WHERE qr_token = ? AND qr_expires > NOW() AND is_active = 1",
            [$token]
        );
        return $user ?: null;
    }
}
