<?php

declare(strict_types=1);

/**
 * Shared bootstrap for all PHP entry points.
 * Returns the application configuration array.
 */

$configFile = __DIR__ . '/config/config.local.php';

if (!is_file($configFile)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Application is not configured. Copy backend/config/config.example.php to backend/config/config.local.php.');
}

$config = require $configFile;

if (!is_array($config)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Invalid application configuration.');
}

$GLOBALS['app_config'] = $config;

$isCli = PHP_SAPI === 'cli';
$timezone = $config['app']['timezone'] ?? 'UTC';
date_default_timezone_set(is_string($timezone) && $timezone !== '' ? $timezone : 'UTC');

$environment = $config['app']['env'] ?? 'production';
$isDevelopment = $environment === 'development';

error_reporting(E_ALL);
ini_set('display_errors', $isDevelopment ? '1' : '0');
ini_set('log_errors', '1');

$logDir = __DIR__ . '/logs';
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/php-error.log');
}

if (!$isCli && session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_name('portfolio_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

if (!$isCli && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");
}

if (!$isCli) {
    set_exception_handler(static function (Throwable $exception): void {
        error_log('Uncaught exception: ' . $exception);

        if (!headers_sent()) {
            http_response_code(500);
        }

        $isApi = str_contains((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/backend/');

        if ($isApi) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=UTF-8');
                header('Cache-Control: no-store');
            }
            echo json_encode([
                'success' => false,
                'message' => 'Something went wrong on our side. Please try again later.',
            ]);
            return;
        }

        if (!headers_sent()) {
            header('Content-Type: text/plain; charset=UTF-8');
        }
        echo 'An unexpected error occurred. Please try again later.';
    });
}

return $config;
