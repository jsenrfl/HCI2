<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Invalid request. Please go back and try again.');
}

$postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT) ?: 0;
$boardId = filter_input(INPUT_POST, 'board_id', FILTER_VALIDATE_INT) ?: 0;
$action = ($_POST['action'] ?? 'save') === 'unsave' ? 'unsave' : 'save';

$postCheck = $pdo->prepare('SELECT id FROM posts WHERE id = ? AND status = "published" AND deleted_at IS NULL AND (visibility = "public" OR user_id = ?) LIMIT 1');
$postCheck->execute([$postId, (int) $_SESSION['user_id']]);
if (!$postCheck->fetchColumn()) {
    http_response_code(404);
    exit('Post not found.');
}

if ($action === 'unsave') {
    $delete = $pdo->prepare('DELETE bp FROM board_posts bp JOIN boards b ON b.id = bp.board_id WHERE bp.post_id = ? AND b.user_id = ?');
    $delete->execute([$postId, (int) $_SESSION['user_id']]);
} else {
    if ($boardId > 0) {
        $boardCheck = $pdo->prepare('SELECT id FROM boards WHERE id = ? AND user_id = ? LIMIT 1');
        $boardCheck->execute([$boardId, (int) $_SESSION['user_id']]);
        $boardId = (int) ($boardCheck->fetchColumn() ?: 0);
    }

    if (!$boardId) {
        $pdo->prepare('INSERT IGNORE INTO boards (user_id, name, description, is_private) VALUES (?, "Saved ideas", "Posts I want to come back to.", 1)')
            ->execute([(int) $_SESSION['user_id']]);
        $boardQuery = $pdo->prepare('SELECT id FROM boards WHERE user_id = ? AND name = "Saved ideas" LIMIT 1');
        $boardQuery->execute([(int) $_SESSION['user_id']]);
        $boardId = (int) $boardQuery->fetchColumn();
    }

    $pdo->prepare('INSERT IGNORE INTO board_posts (board_id, post_id) VALUES (?, ?)')->execute([$boardId, $postId]);
}

$returnTo = (string) ($_POST['return_to'] ?? 'index.php');
if ($returnTo === '' || str_contains($returnTo, '://') || str_starts_with($returnTo, '//')) $returnTo = 'index.php';
redirect($returnTo);
