<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/posts.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Invalid request. Please go back and try again.');
}

$postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT) ?: 0;
$stmt = $pdo->prepare('SELECT image_path FROM posts WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$postId, (int) $_SESSION['user_id']]);
$imagePath = $stmt->fetchColumn();

if ($imagePath) {
    $delete = $pdo->prepare('UPDATE posts SET status = "removed", deleted_at = NOW() WHERE id = ? AND user_id = ?');
    $delete->execute([$postId, (int) $_SESSION['user_id']]);
    delete_post_image((string) $imagePath);
}

redirect('index.php?deleted=1');
