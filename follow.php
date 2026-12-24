<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Invalid request. Please go back and try again.');
}

$viewerId = (int) $_SESSION['user_id'];
$targetId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT) ?: 0;
$action = (string) ($_POST['action'] ?? 'follow');
$returnTo = (string) ($_POST['return_to'] ?? 'index.php');
if ($returnTo === '' || str_contains($returnTo, '://') || str_starts_with($returnTo, '//')) $returnTo = 'index.php';

if ($targetId > 0 && $targetId !== $viewerId) {
    $target = $pdo->prepare('SELECT id FROM users WHERE id = ? AND account_status = "active" LIMIT 1');
    $target->execute([$targetId]);
    if ($target->fetchColumn()) {
        if ($action === 'unfollow') {
            $pdo->prepare('DELETE FROM follows WHERE follower_id = ? AND followed_id = ?')->execute([$viewerId, $targetId]);
        } else {
            $insert = $pdo->prepare('INSERT IGNORE INTO follows (follower_id, followed_id) VALUES (?, ?)');
            $insert->execute([$viewerId, $targetId]);
            if ($insert->rowCount() > 0) {
                $pdo->prepare('INSERT INTO notifications (user_id, actor_id, type, reference_type, reference_id, message) VALUES (?, ?, "follow", "user", ?, ?)')
                    ->execute([$targetId, $viewerId, $viewerId, (string) ($_SESSION['display_name'] ?? $_SESSION['username'] ?? 'Someone') . ' started following you.']);
            }
        }
    }
}
redirect($returnTo);
