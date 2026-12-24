<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';

$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$stmt = $pdo->prepare(
    'SELECT p.*, u.username, u.display_name, c.name AS category_name
     FROM posts p JOIN users u ON u.id = p.user_id
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.status = "published" AND p.deleted_at IS NULL
       AND (p.visibility = "public" OR p.user_id = ?) LIMIT 1'
);
$stmt->execute([$postId, (int) ($_SESSION['user_id'] ?? 0)]);
$post = $stmt->fetch();
if (!$post) {
    http_response_code(404);
    exit('This post is unavailable.');
}

$tagStmt = $pdo->prepare('SELECT t.name FROM post_tags pt JOIN tags t ON t.id = pt.tag_id WHERE pt.post_id = ? ORDER BY t.name');
$tagStmt->execute([$postId]);
$tags = $tagStmt->fetchAll(PDO::FETCH_COLUMN);
$isOwner = is_logged_in() && (int) $_SESSION['user_id'] === (int) $post['user_id'];
$isSaved = false;
$userBoards = [];
if (is_logged_in()) {
    $savedStmt = $pdo->prepare('SELECT 1 FROM board_posts bp JOIN boards b ON b.id = bp.board_id WHERE bp.post_id = ? AND b.user_id = ? LIMIT 1');
    $savedStmt->execute([$postId, (int) $_SESSION['user_id']]);
    $isSaved = (bool) $savedStmt->fetchColumn();

    $boardStmt = $pdo->prepare('SELECT id, name FROM boards WHERE user_id = ? ORDER BY name');
    $boardStmt->execute([(int) $_SESSION['user_id']]);
    $userBoards = $boardStmt->fetchAll();
}
$returnFrom = in_array(($_GET['from'] ?? ''), ['following', 'notifications', 'profile'], true) ? (string) $_GET['from'] : '';
$returnTo = 'view-post.php?id=' . $postId . ($returnFrom !== '' ? '&from=' . rawurlencode($returnFrom) : '');

$boardReturn = null;
$requestedBoard = filter_input(INPUT_GET, 'board', FILTER_VALIDATE_INT) ?: 0;
if (is_logged_in() && ($_GET['from'] ?? '') === 'board' && $requestedBoard > 0) {
    $boardReturnStmt = $pdo->prepare(
        'SELECT b.id, b.name
         FROM boards b
         JOIN board_posts bp ON bp.board_id = b.id
         WHERE b.id = ? AND b.user_id = ? AND bp.post_id = ?
         LIMIT 1'
    );
    $boardReturnStmt->execute([$requestedBoard, (int) $_SESSION['user_id'], $postId]);
    $boardReturn = $boardReturnStmt->fetch() ?: null;
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($post['title']) ?> | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/posts.css"><link rel="stylesheet" href="assets/css/social.css"><link rel="stylesheet" href="assets/css/admin.css"></head>
<body>
<?php $activeNav = ''; require __DIR__ . '/includes/navigation.php'; ?>
<main class="post-detail-wrap"><?php if (($_GET['from'] ?? '') === 'notifications'): ?><a class="notification-return-link" href="notifications.php">← Back to notifications</a><?php elseif (($_GET['from'] ?? '') === 'following'): ?><a class="back-link" href="following.php">← Back to following</a><?php elseif (($_GET['from'] ?? '') === 'profile' && $isOwner): ?><a class="back-link" href="profile.php?username=<?= urlencode($post['username']) ?>">← Back to profile</a><?php elseif ($boardReturn): ?><a class="back-link" href="boards.php?board=<?= (int) $boardReturn['id'] ?>">← Back to <?= e($boardReturn['name']) ?></a><?php else: ?><a class="back-link" href="index.php">← Back to discovery</a><?php endif; ?><?php if (isset($_GET["reported"])): ?><p class="admin-alert success">Thanks. Your report has been submitted for review.</p><?php endif; ?><article class="post-detail"><div class="post-detail-image"><img src="<?= e($post['image_path']) ?>" alt="<?= e($post['title']) ?>"></div><div class="post-detail-copy"><span class="eyebrow"><?= e(strtoupper($post['category_name'] ?: 'INSPIRATION')) ?></span><h1><?= e($post['title']) ?></h1><p class="post-author">Shared by <a href="profile.php?username=<?= urlencode($post['username']) ?>"><?= e($post['display_name']) ?></a> · @<?= e($post['username']) ?></p><?php if ($post['description']): ?><p class="post-description"><?= nl2br(e($post['description'])) ?></p><?php endif; ?><?php if ($tags): ?><div class="post-tags"><?php foreach ($tags as $tag): ?><a href="index.php?q=<?= urlencode($tag) ?>">#<?= e($tag) ?></a><?php endforeach; ?></div><?php endif; ?><?php if ($post['destination_url']): ?><a class="button button-outline" href="<?= e($post['destination_url']) ?>" target="_blank" rel="noopener noreferrer">Visit link ↗</a><?php endif; ?>
<?php if (is_logged_in() && !$isOwner): ?><form class="inline-action" action="save-post.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="post_id" value="<?= $postId ?>"><input type="hidden" name="return_to" value="<?= e($returnTo) ?>"><?php if (!$isSaved): ?><label class="board-select-label">Save to <select name="board_id"><option value="0">Saved ideas (default)</option><?php foreach ($userBoards as $board): ?><option value="<?= (int) $board['id'] ?>"><?= e($board['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?><button class="button button-coral" name="action" value="<?= $isSaved ? 'unsave' : 'save' ?>" type="submit"><?= $isSaved ? 'Remove from saved' : 'Save this idea ♡' ?></button></form><?php elseif (!is_logged_in()): ?><a class="button button-coral" href="login.php">Log in to save</a><?php endif; ?>
<?php if ($isOwner): ?><div class="owner-actions"><a class="button button-outline" href="edit-post.php?id=<?= $postId ?>">Edit post</a><form action="delete-post.php" method="post" onsubmit="return confirm('Delete this post?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="post_id" value="<?= $postId ?>"><button class="button button-danger" type="submit">Delete post</button></form></div><?php endif; ?>
<?php if (is_logged_in() && !$isOwner): ?><form class="report-form" action="report.php" method="post"><h3>Report this post</h3><p>Tell us why this post should be reviewed.</p><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="target_type" value="post"><input type="hidden" name="target_id" value="<?= $postId ?>"><input type="hidden" name="return_to" value="<?= e($returnTo) ?>"><label for="post-report-reason">Reason</label><select id="post-report-reason" name="reason" required><option value="">Choose a reason</option><option>Spam</option><option>Harassment or bullying</option><option>Inappropriate content</option><option>Impersonation</option><option>Other</option></select><label for="post-report-details">Additional details (optional)</label><textarea id="post-report-details" name="details" rows="2" maxlength="1000"></textarea><button class="admin-button danger" type="submit">Submit report</button></form><?php endif; ?></div></article></main><script src="assets/js/app.js" defer></script>
</body></html>
