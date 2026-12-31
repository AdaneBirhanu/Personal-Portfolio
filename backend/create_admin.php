<?php

declare(strict_types=1);

/**
 * CLI-only script to create or update an admin account.
 *
 * Usage:
 *   php backend/create_admin.php [username]
 *
 * The password is read securely from the terminal, or from the ADMIN_PASSWORD
 * environment variable for automated setup.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit("This script can only be run from the command line.\n");
}

require __DIR__ . '/bootstrap.php';

/**
 * Read a line from STDIN.
 */
function prompt_line(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    $line = fgets(STDIN);

    if ($line === false) {
        return '';
    }

    return trim($line);
}

/**
 * Read a password without echoing it to the terminal.
 */
function prompt_password(string $prompt): string
{
    if (DIRECTORY_SEPARATOR === '\\') {
        fwrite(STDOUT, $prompt);
        $command = 'powershell -NoProfile -Command "$s = Read-Host -AsSecureString; '
            . '$b = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); '
            . 'try { [Runtime.InteropServices.Marshal]::PtrToStringBSTR($b) } '
            . 'finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($b) }"';
        $output = shell_exec($command);
        fwrite(STDOUT, "\n");

        return $output === null ? '' : rtrim($output, "\r\n");
    }

    fwrite(STDOUT, $prompt);
    shell_exec('stty -echo');
    $line = fgets(STDIN);
    shell_exec('stty echo');
    fwrite(STDOUT, "\n");

    return $line === false ? '' : rtrim($line, "\r\n");
}

try {
    $username = $argv[1] ?? prompt_line('Admin username: ');
    $username = trim((string) $username);

    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
        throw new RuntimeException('Username must be 3-50 characters and contain only letters, numbers, dots, underscores or hyphens.');
    }

    $envPassword = getenv('ADMIN_PASSWORD');
    if (is_string($envPassword) && $envPassword !== '') {
        $password = $envPassword;
    } else {
        $password = prompt_password('Admin password (minimum 10 characters): ');
        $confirm = prompt_password('Confirm password: ');

        if (!hash_equals($password, $confirm)) {
            throw new RuntimeException('Passwords do not match.');
        }
    }

    if (strlen($password) < 10) {
        throw new RuntimeException('Password must be at least 10 characters long.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo = db();

    $find = $pdo->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
    $find->execute([$username]);
    $existingId = $find->fetchColumn();

    if ($existingId !== false) {
        $stmt = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, $existingId]);
        fwrite(STDOUT, "Admin password updated for '{$username}'.\n");
    } else {
        $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, $hash]);
        fwrite(STDOUT, "Admin account created for '{$username}'.\n");
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Error: ' . $exception->getMessage() . "\n");
    exit(1);
}
