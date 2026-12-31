<?php

declare(strict_types=1);

/**
 * Read a value from the application configuration using dot notation.
 */
function config(?string $path = null, mixed $default = null): mixed
{
    $config = $GLOBALS['app_config'] ?? [];

    if ($path === null || $path === '') {
        return $config;
    }

    foreach (explode('.', $path) as $segment) {
        if (!is_array($config) || !array_key_exists($segment, $config)) {
            return $default;
        }
        $config = $config[$segment];
    }

    return $config;
}

/**
 * Escape a value for safe output in HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Send a JSON response and stop execution.
 */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Redirect to a relative URL and stop execution.
 */
function redirect(string $location): never
{
    header('Location: ' . $location, true, 302);
    exit;
}

/**
 * Return the visitor IP address (REMOTE_ADDR only; no proxy headers trusted).
 */
function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

    return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
}

/**
 * Hash an IP address with a secret pepper so raw addresses are not stored.
 */
function hash_ip(string $ip): string
{
    $pepper = (string) config('security.ip_pepper', '');

    return hash_hmac('sha256', $ip, $pepper);
}

/**
 * Return the current session's CSRF token, creating one when needed.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Replace the session's CSRF token with a fresh one.
 */
function rotate_csrf_token(): string
{
    unset($_SESSION['csrf_token']);

    return csrf_token();
}

/**
 * Constant-time CSRF token check.
 */
function csrf_validate(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    return is_string($sessionToken)
        && $sessionToken !== ''
        && is_string($token)
        && $token !== ''
        && hash_equals($sessionToken, $token);
}

/**
 * Store a one-time flash message for the next request.
 */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Read and remove the flash message.
 *
 * @return array{type: string, message: string}|null
 */
function flash_get(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    if (!isset($flash['type'], $flash['message'])) {
        return null;
    }

    return [
        'type' => (string) $flash['type'],
        'message' => (string) $flash['message'],
    ];
}

/**
 * Destroy the current session and expire its cookie.
 */
function destroy_session(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        $options = [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax',
        ];

        if (!empty($params['domain'])) {
            $options['domain'] = $params['domain'];
        }

        setcookie(session_name(), '', $options);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
