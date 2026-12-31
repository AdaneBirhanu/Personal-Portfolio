<?php

declare(strict_types=1);

$config = require __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/auth.php';

require_admin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Method not allowed.');
}

$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;

if (!csrf_validate($csrfToken)) {
    flash_set('error', 'Invalid security token. Please try again.');
    redirect('index.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$page = filter_input(INPUT_POST, 'page', FILTER_VALIDATE_INT);
$page = is_int($page) && $page > 0 ? $page : 1;
$q = is_string($_POST['q'] ?? null) ? trim($_POST['q']) : '';

$returnUrl = 'index.php?page=' . $page;
if ($q !== '') {
    $returnUrl .= '&q=' . urlencode($q);
}

if (!is_int($id) || $id < 1) {
    flash_set('error', 'Invalid message selection.');
    redirect($returnUrl);
}

try {
    $stmt = db()->prepare('DELETE FROM messages WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        flash_set('success', 'Message deleted.');
    } else {
        flash_set('error', 'That message was not found.');
    }
} catch (Throwable $exception) {
    error_log('Delete message error: ' . $exception);
    flash_set('error', 'The message could not be deleted right now. Please try again.');
}

redirect($returnUrl);
