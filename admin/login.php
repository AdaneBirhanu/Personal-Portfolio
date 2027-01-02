<?php

declare(strict_types=1);

$config = require __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/auth.php';

if (admin_logged_in()) {
    redirect('index.php');
}

$errors = [];
$username = '';
$notice = null;

if (isset($_GET['expired'])) {
    $notice = ['type' => 'error', 'message' => 'Your session expired. Please sign in again.'];
} elseif (isset($_GET['logged_out'])) {
    $notice = ['type' => 'success', 'message' => 'You have been signed out.'];
}

$flash = flash_get();
if ($flash !== null) {
    $notice = $flash;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;

    if (!csrf_validate($csrfToken)) {
        http_response_code(419);
        $errors[] = 'Your session expired. Please try again.';
    } elseif ($username === '' || $password === '') {
        http_response_code(422);
        $errors[] = 'Please enter both username and password.';
    } else {
        try {
            $ipHash = hash_ip(client_ip());
            $attemptKey = mb_substr(strtolower($username), 0, 50, 'UTF-8');

            if (login_is_limited($ipHash, $attemptKey)) {
                http_response_code(429);
                $errors[] = 'Too many failed attempts. Please try again later.';
            } else {
                $admin = admin_find_by_username($username);
                // Verify against a throwaway hash when the username does not exist
                // so unknown and known usernames take comparable time to reject.
                $dummyHash = '$2y$12$g/II1RB4Z7/M.oFZeiUr4eLHwaY6i30jF9GafiD3xlvEtw0wNbDgq';
                $hashToCheck = $admin !== false ? (string) $admin['password_hash'] : $dummyHash;
                $passwordMatches = password_verify($password, $hashToCheck);
                $isValid = $admin !== false && $passwordMatches;

                if ($isValid) {
                    if (password_needs_rehash((string) $admin['password_hash'], PASSWORD_DEFAULT)) {
                        $rehash = db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
                        $rehash->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
                    }

                    clear_login_failures($ipHash, $attemptKey);

                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int) $admin['id'];
                    $_SESSION['admin_username'] = (string) $admin['username'];
                    $_SESSION['last_activity'] = time();
                    rotate_csrf_token();

                    redirect('index.php');
                }

                record_login_failure($ipHash, $attemptKey);
                http_response_code(401);
                $errors[] = 'Invalid username or password.';
            }
        } catch (Throwable $exception) {
            error_log('Admin login error: ' . $exception);
            http_response_code(500);
            $errors[] = 'Login is temporarily unavailable. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Sign In — Adane Birhanu</title>
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="login-body">
    <main class="login-card">
        <a class="admin-brand" href="../index.html">Adane Birhanu <span>Admin</span></a>
        <h1>Admin sign in</h1>
        <p class="muted">Sign in to read and manage visitor messages.</p>

        <?php if ($notice !== null): ?>
            <div class="alert alert-<?= e($notice['type']) ?>" role="<?= $notice['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= e($notice['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($errors !== []): ?>
            <div class="alert alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="admin-form" method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= e($username) ?>" maxlength="50" autocomplete="username" required<?= $username === '' ? ' autofocus' : '' ?>>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" maxlength="255" autocomplete="current-password" required<?= $username !== '' ? ' autofocus' : '' ?>>

            <button class="btn" type="submit">Sign in</button>
        </form>

        <p class="back-link"><a href="../index.html">← Back to portfolio</a></p>
    </main>
</body>
</html>
