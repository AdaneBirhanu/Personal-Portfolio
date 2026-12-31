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
    $pdo = db();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : 'toggle';

    if ($action === 'read') {
        $stmt = $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = ?');
        $stmt->execute([$id]);
        flash_set('success', 'Message marked as read.');
    } elseif ($action === 'unread') {
        $stmt = $pdo->prepare('UPDATE messages SET is_read = 0 WHERE id = ?');
        $stmt->execute([$id]);
        flash_set('success', 'Message marked as unread.');
    } else {
        $stmt = $pdo->prepare('UPDATE messages SET is_read = 1 - is_read WHERE id = ?');
        $stmt->execute([$id]);
        flash_set('success', 'Message status updated.');
    }
} catch (Throwable $exception) {
    error_log('Toggle read status error: ' . $exception);
    flash_set('error', 'Message status could not be updated right now. Please try again.');
}

redirect($returnUrl);
