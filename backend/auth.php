<?php

declare(strict_types=1);

/**
 * Admin authentication and login throttling helpers.
 */

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

/**
 * Protect admin-only pages. Redirects unauthenticated or idle users to login.
 */
function require_admin(): void
{
    if (!admin_logged_in()) {
        redirect('login.php');
    }

    $timeoutMinutes = max(1, (int) config('security.admin_idle_timeout_minutes', 30));
    $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);

    if ($lastActivity > 0 && (time() - $lastActivity) > ($timeoutMinutes * 60)) {
        destroy_session();
        redirect('login.php?expired=1');
    }

    $_SESSION['last_activity'] = time();
}

/**
 * @return array<string, mixed>|false
 */
function admin_find_by_username(string $username): array|false
{
    $stmt = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);

    return $stmt->fetch();
}

function login_attempt_count(string $ipHash, string $username): int
{
    $lockoutMinutes = max(1, (int) config('security.login_lockout_minutes', 15));
    $sql = sprintf(
        'SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ? AND username = ? AND attempted_at >= DATE_SUB(NOW(), INTERVAL %d MINUTE)',
        $lockoutMinutes
    );
    $stmt = db()->prepare($sql);
    $stmt->execute([$ipHash, $username]);

    return (int) $stmt->fetchColumn();
}

function login_is_limited(string $ipHash, string $username): bool
{
    $maxAttempts = max(1, (int) config('security.login_max_attempts', 5));

    return login_attempt_count($ipHash, $username) >= $maxAttempts;
}

function record_login_failure(string $ipHash, string $username): void
{
    $stmt = db()->prepare('INSERT INTO login_attempts (ip_hash, username) VALUES (?, ?)');
    $stmt->execute([$ipHash, $username]);

    // Opportunistic cleanup of old rows (roughly 1 in 20 failed logins).
    if (random_int(1, 20) === 1) {
        db()->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    }
}

function clear_login_failures(string $ipHash, string $username): void
{
    $stmt = db()->prepare('DELETE FROM login_attempts WHERE ip_hash = ? AND username = ?');
    $stmt->execute([$ipHash, $username]);
}
