<?php

declare(strict_types=1);

$config = require __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/auth.php';

require_admin();

$notice = flash_get();
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = is_int($page) && $page > 0 ? $page : 1;
$q = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$perPage = 8;

$total = 0;
$unreadTotal = 0;
$readTotal = 0;
$filteredTotal = 0;
$totalPages = 1;
$messages = [];

try {
    $pdo = db();

    // 1. Global Statistics (unaffected by search)
    $total = (int) $pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn();
    $unreadTotal = (int) $pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    $readTotal = max(0, $total - $unreadTotal);

    // 2. Search & Filtering
    $whereSql = '';
    $params = [];

    if ($q !== '') {
        $whereSql = 'WHERE name LIKE ? OR email LIKE ?';
        $searchTerm = '%' . $q . '%';
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }

    // Count matching messages for pagination
    if ($whereSql !== '') {
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM messages {$whereSql}");
        $countStmt->execute($params);
        $filteredTotal = (int) $countStmt->fetchColumn();
    } else {
        $filteredTotal = $total;
    }

    $totalPages = max(1, (int) ceil($filteredTotal / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    // Fetch messages list
    $sql = "SELECT id, name, email, message, ip_hash, is_read, created_at FROM messages {$whereSql} ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?";
    $stmt = $pdo->prepare($sql);

    $bindIndex = 1;
    foreach ($params as $param) {
        $stmt->bindValue($bindIndex++, $param, PDO::PARAM_STR);
    }
    $stmt->bindValue($bindIndex++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($bindIndex++, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $messages = $stmt->fetchAll();

} catch (Throwable $exception) {
    error_log('Admin dashboard error: ' . $exception);
    $notice = ['type' => 'error', 'message' => 'Messages could not be loaded right now. Please try again.'];
}

$adminName = (string) ($_SESSION['admin_username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Messages Dashboard — Adane Birhanu</title>
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
    <header class="admin-header">
        <div class="admin-nav">
            <a class="admin-brand" href="index.php">Adane Birhanu <span>Admin</span></a>
            <nav class="admin-actions" aria-label="Admin navigation">
                <a class="btn btn-light" href="../index.html">View portfolio</a>
                <form class="inline-form" method="post" action="logout.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="btn btn-ghost" type="submit">Log out</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="admin-main">
        <div class="dashboard-head">
            <div>
                <p class="eyebrow">Dashboard</p>
                <h1>Visitor messages</h1>
                <p class="muted">Signed in as <?= e($adminName) ?></p>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <span>Total</span>
                    <strong><?= e((string) $total) ?></strong>
                </div>
                <div class="stat-card">
                    <span>Unread</span>
                    <strong class="stat-unread"><?= e((string) $unreadTotal) ?></strong>
                </div>
                <div class="stat-card">
                    <span>Read</span>
                    <strong><?= e((string) $readTotal) ?></strong>
                </div>
            </div>
        </div>

        <section class="dashboard-controls" aria-label="Search and filter messages">
            <form class="search-form" method="get" action="index.php">
                <div class="search-input-wrap">
                    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search by name or email..." aria-label="Search messages by name or email" maxlength="100">
                </div>
                <button class="btn" type="submit">Search</button>
                <?php if ($q !== ''): ?>
                    <a class="btn btn-ghost" href="index.php">Clear search</a>
                <?php endif; ?>
            </form>
            <?php if ($q !== ''): ?>
                <p class="search-meta">
                    Found <strong><?= e((string) $filteredTotal) ?></strong> message<?= $filteredTotal === 1 ? '' : 's' ?> matching &ldquo;<?= e($q) ?>&rdquo;.
                </p>
            <?php endif; ?>
        </section>

        <?php if ($notice !== null): ?>
            <div class="alert alert-<?= e($notice['type']) ?>" role="<?= $notice['type'] === 'error' ? 'alert' : 'status' ?>">
                <?= e($notice['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($messages === []): ?>
            <section class="empty-state">
                <h2><?= $q !== '' ? 'No matching messages' : 'No messages yet' ?></h2>
                <p><?= $q !== '' ? 'Try searching for a different name or email address.' : 'When a visitor sends the contact form, their message will appear here.' ?></p>
                <?php if ($q !== ''): ?>
                    <div style="margin-top: 18px;">
                        <a class="btn btn-light" href="index.php">View all messages</a>
                    </div>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="message-list" aria-label="Visitor messages">
                <?php foreach ($messages as $message): ?>
                    <?php
                    $timestamp = strtotime((string) $message['created_at']);
                    $isUnread = ((int) ($message['is_read'] ?? 0)) === 0;
                    ?>
                    <article class="message-card <?= $isUnread ? 'message-unread' : 'message-read' ?>">
                        <header class="message-meta">
                            <div>
                                <div class="message-title-row">
                                    <h2><?= e($message['name']) ?></h2>
                                    <?php if ($isUnread): ?>
                                        <span class="badge badge-unread">Unread</span>
                                    <?php else: ?>
                                        <span class="badge badge-read">Read</span>
                                    <?php endif; ?>
                                </div>
                                <a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a>
                            </div>
                            <time datetime="<?= e(date(DATE_ATOM, $timestamp ?: time())) ?>">
                                <?= e(date('M j, Y · g:i A', $timestamp ?: time())) ?>
                            </time>
                        </header>

                        <p class="message-body"><?= nl2br(e($message['message']), false) ?></p>

                        <footer class="message-actions">
                            <a class="btn btn-light" href="mailto:<?= e($message['email']) ?>?subject=<?= e(rawurlencode('Reply to your message')) ?>">Reply by email</a>

                            <form class="inline-form" method="post" action="toggle-read.php">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= e((string) $message['id']) ?>">
                                <input type="hidden" name="page" value="<?= e((string) $page) ?>">
                                <?php if ($q !== ''): ?>
                                    <input type="hidden" name="q" value="<?= e($q) ?>">
                                <?php endif; ?>
                                <input type="hidden" name="action" value="<?= $isUnread ? 'read' : 'unread' ?>">
                                <button class="btn btn-light" type="submit"><?= $isUnread ? 'Mark as Read' : 'Mark as Unread' ?></button>
                            </form>

                            <form class="inline-form" method="post" action="delete.php">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= e((string) $message['id']) ?>">
                                <input type="hidden" name="page" value="<?= e((string) $page) ?>">
                                <?php if ($q !== ''): ?>
                                    <input type="hidden" name="q" value="<?= e($q) ?>">
                                <?php endif; ?>
                                <button class="btn btn-danger" type="submit">Delete</button>
                            </form>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </section>

            <?php if ($totalPages > 1): ?>
                <?php
                $paginationQuery = $q !== '' ? '&q=' . urlencode($q) : '';
                ?>
                <nav class="pagination" aria-label="Message pages">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-light" href="index.php?page=<?= e((string) ($page - 1)) ?><?= $paginationQuery ?>">← Previous</a>
                    <?php else: ?>
                        <span class="btn btn-light disabled" aria-disabled="true">← Previous</span>
                    <?php endif; ?>

                    <span>Page <?= e((string) $page) ?> of <?= e((string) $totalPages) ?></span>

                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-light" href="index.php?page=<?= e((string) ($page + 1)) ?><?= $paginationQuery ?>">Next →</a>
                    <?php else: ?>
                        <span class="btn btn-light disabled" aria-disabled="true">Next →</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </main>

</body>
</html>
