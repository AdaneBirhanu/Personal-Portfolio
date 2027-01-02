<?php

declare(strict_types=1);

/**
 * Contact form endpoint.
 * POST only. Validates input, applies anti-spam checks, stores the message,
 * and returns a JSON response.
 */

require __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    json_response([
        'success' => false,
        'message' => 'Method not allowed.',
    ], 405);
}

try {
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!csrf_validate(is_string($csrfToken) ? $csrfToken : null)) {
        json_response([
            'success' => false,
            'code' => 'csrf',
            'message' => 'Your session expired. Please try again.',
        ], 419);
    }

    // Honeypot: real visitors never see or fill this field.
    // The field is named "subject" rather than "website" to avoid browser autofill false positives.
    $honeypot = $_POST['subject'] ?? '';
    if (!is_string($honeypot) || trim($honeypot) !== '') {
        json_response([
            'success' => false,
            'message' => 'Your message could not be sent.',
        ], 422);
    }

    // Time trap: the form should take more than a moment to complete.
    $startedAt = filter_input(INPUT_POST, 'form_started_at', FILTER_VALIDATE_INT);
    $elapsed = is_int($startedAt) ? time() - $startedAt : -1;
    if ($elapsed < 2 || $elapsed > 86400) {
        json_response([
            'success' => false,
            'code' => 'expired_form',
            'message' => 'Please take a moment to complete the form, then try again.',
        ], 422);
    }

    $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $messageRaw = is_string($_POST['message'] ?? null) ? $_POST['message'] : '';
    $message = trim(str_replace(["\r\n", "\r"], "\n", $messageRaw));

    $errors = [];
    $controlChars = '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u';

    if ($name === '') {
        $errors['name'] = 'Please enter your name.';
    } elseif (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100) {
        $errors['name'] = 'Name must be between 2 and 100 characters.';
    } elseif (!preg_match('/^[\p{L}\p{M} \'’.\-]+$/u', $name)) {
        $errors['name'] = 'Name may only contain letters, spaces, apostrophes, periods and hyphens.';
    }

    if ($email === '') {
        $errors['email'] = 'Please enter your email address.';
    } elseif (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($message === '') {
        $errors['message'] = 'Please enter a message.';
    } elseif (mb_strlen($message, 'UTF-8') < 10 || mb_strlen($message, 'UTF-8') > 5000) {
        $errors['message'] = 'Message must be between 10 and 5000 characters.';
    } elseif (!mb_check_encoding($message, 'UTF-8') || preg_match($controlChars, $message) === 1) {
        $errors['message'] = 'Message contains invalid characters.';
    }

    if ($errors !== []) {
        json_response([
            'success' => false,
            'code' => 'validation',
            'message' => 'Please correct the highlighted fields.',
            'errors' => $errors,
        ], 422);
    }

    $pdo = db();
    $ipHash = hash_ip(client_ip());
    $rateLimit = max(1, (int) config('security.contact_rate_limit', 3));
    $rateWindow = max(1, (int) config('security.contact_rate_window_minutes', 10));

    $rateSql = sprintf(
        'SELECT COUNT(*) FROM messages WHERE ip_hash = ? AND created_at >= DATE_SUB(NOW(), INTERVAL %d MINUTE)',
        $rateWindow
    );
    $rateStmt = $pdo->prepare($rateSql);
    $rateStmt->execute([$ipHash]);
    $recentCount = (int) $rateStmt->fetchColumn();

    if ($recentCount >= $rateLimit) {
        json_response([
            'success' => false,
            'code' => 'rate_limited',
            'message' => 'You have sent several messages recently. Please try again a little later.',
        ], 429);
    }

    $insert = $pdo->prepare(
        'INSERT INTO messages (name, email, message, ip_hash) VALUES (?, ?, ?, ?)'
    );
    $insert->execute([$name, $email, $message, $ipHash]);

    json_response([
        'success' => true,
        'message' => 'Thanks! Your message has been sent.',
    ], 201);
} catch (Throwable $exception) {
    error_log('Contact form error: ' . $exception);

    json_response([
        'success' => false,
        'message' => 'Something went wrong on our side. Please try again later.',
    ], 500);
}
