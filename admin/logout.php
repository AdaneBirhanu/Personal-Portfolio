<?php

declare(strict_types=1);

$config = require __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Method not allowed.');
}

if (!admin_logged_in()) {
    redirect('login.php');
}

$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;

if (!csrf_validate($csrfToken)) {
    flash_set('error', 'Invalid security token. Please try again.');
    redirect('index.php');
}

destroy_session();
redirect('login.php?logged_out=1');
