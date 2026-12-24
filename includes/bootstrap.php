<?php
/**
 * Shared application bootstrap.
 * Include this file at the top of PHP pages that need the session and database.
 */
declare(strict_types=1);

$appConfig = require dirname(__DIR__) . '/config/app.php';
date_default_timezone_set($appConfig['timezone']);

$isHttps = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once dirname(__DIR__) . '/config/database.php';

try {
    $pdo = Database::connect();
} catch (PDOException $exception) {
    error_log('Summerly database connection failed: ' . $exception->getMessage());
    http_response_code(500);

    if (!empty($appConfig['debug'])) {
        exit('Database connection failed. Check your .env settings and confirm that MySQL is running.');
    }

    exit('The application is temporarily unavailable. Please try again later.');
}
