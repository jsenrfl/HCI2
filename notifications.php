<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = (int) $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid request token. Refresh the page and try again.');
    }
    if (($_POST['action'] ?? '') === 'read_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
    } elseif (($_POST['action'] ?? '') === 'read_one') {
        $notificationId = (int) ($_POST['notification_id'] ?? 0);
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$notificationId, $userId]);
    }
    redirect('notifications.php');
}

$stmt = $pdo->prepare(
    'SELECT n.id, n.type, n.reference_type, n.reference_id, n.message, n.is_read, n.created_at,
            actor.username AS actor_username, actor.display_name AS actor_name, actor.avatar_path AS actor_avatar
     FROM notifications n LEFT JOIN users actor ON actor.id = n.actor_id
     WHERE n.user_id = ? ORDER BY n.created_at DESC, n.id DESC LIMIT 100'
);
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();
$unread = count(array_filter($notifications, static fn(array $n): bool => !(bool) $n['is_read']));
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Notifications | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/messaging.css"></head>
<body>
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><nav class="main-navigation"><a class="nav-link" href="index.php">Discover</a><a class="nav-link" href="following.php">Following</a><a class="nav-link" href="messages.php">Messages</a><a class="nav-link active" href="notifications.php">Notifications</a></nav><div class="header-actions"><a class="login-link" href="profile.php?username=<?= urlencode((string) $_SESSION['username']) ?>">My profile</a></div></header>
<main class="messaging-wrap">
<div class="messaging-heading"><span class="eyebrow">A LITTLE UPDATE</span><h1>Your <em>notifications.</em></h1><p>See who's connecting with you on Summerly.</p></div>
<section class="inbox-panel">
<div class="inbox-title"><h2>Recent activity</h2><?php if ($unread): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="text-action" type="submit" name="action" value="read_all">Mark all as read</button></form><?php else: ?><span>All caught up</span><?php endif; ?></div>
<?php if (!$notifications): ?><div class="message-empty"><span>✳</span><h2>Nothing to see yet</h2><p>Your follows and new messages will appear here.</p></div>
<?php else: ?><div class="notification-list">
<?php foreach ($notifications as $notification):
    $target = 'index.php';
    if ($notification['reference_type'] === 'user' && $notification['actor_username']) {
        $target = 'profile.php?username=' . urlencode((string) $notification['actor_username']);
    } elseif ($notification['reference_type'] === 'conversation' && $notification['reference_id']) {
        $target = 'conversation.php?id=' . (int) $notification['reference_id'];
    } elseif ($notification['reference_type'] === 'post' && $notification['reference_id']) {
        $target = 'view-post.php?id=' . (int) $notification['reference_id'];
    }
?>
<div class="notification-row <?= $notification['is_read'] ? '' : 'notification-unread' ?>"><span class="notification-avatar"><?php if ($notification['actor_avatar']): ?><img src="<?= e($notification['actor_avatar']) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr((string) ($notification['actor_name'] ?? 'S'), 0, 1))) ?><?php endif; ?></span><div class="notification-copy"><a href="<?= e($target) ?>"><strong><?= e((string) ($notification['actor_name'] ?? 'Someone')) ?></strong> <?= e($notification['message']) ?></a><time><?= e(date('M j, Y · g:i A', strtotime((string) $notification['created_at']))) ?></time></div><?php if (!$notification['is_read']): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>"><button class="text-action" type="submit" name="action" value="read_one">Mark read</button></form><?php endif; ?></div>
<?php endforeach; ?></div><?php endif; ?>
</section></main>
<footer class="site-footer"><a class="brand brand-footer" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><p>A place to collect inspiration, discover ideas, and share your world.</p></footer>
</body></html>
