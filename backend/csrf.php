<?php

declare(strict_types=1);

/**
 * Issues a CSRF token for the public contact form.
 * GET only.
 */

require __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    json_response([
        'success' => false,
        'message' => 'Method not allowed.',
    ], 405);
}

json_response([
    'success' => true,
    'token' => csrf_token(),
    'issued_at' => time(),
]);
