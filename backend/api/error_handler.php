<?php

/**
 * Universal API Error Handler
 * Ensures JSON response even on fatal errors
 */

header('Content-Type: application/json; charset=utf-8');
http_response_code(500);

function sendJsonError($message, $code = 500)
{
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'error' => $message,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Catch fatal errors
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        sendJsonError('Internal server error: ' . $error['message']);
    }
});

// Catch exceptions
set_exception_handler(function ($e) {
    sendJsonError('Server exception: ' . $e->getMessage(), 500);
});

// Catch warnings/notices
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) return false;

    $errorTypes = [
        E_WARNING => 'Warning',
        E_NOTICE => 'Notice',
        E_USER_WARNING => 'User Warning',
        E_DEPRECATED => 'Deprecated'
    ];

    $type = $errorTypes[$errno] ?? 'Error';
    sendJsonError("{$type}: {$errstr} in {$errfile}:{$errline}", 500);
    return true;
});
