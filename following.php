<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_login();
$userId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT p.id, p.user_id, p.title, p.image_path, p.created_at, u.username, u.display_name, c.name AS category_name, EXISTS(SELECT 1 FROM board_posts bp JOIN boards b ON b.id = bp.board_id WHERE bp.post_id = p.id AND b.user_id = ?) AS is_saved FROM posts p JOIN follows f ON f.followed_id = p.user_id JOIN users u ON u.id = p.user_id LEFT JOIN categories c ON c.id = p.category_id WHERE f.follower_id = ? AND p.status = "published" AND p.deleted_at IS NULL AND p.visibility = "public" AND u.account_status = "active" ORDER BY p.created_at DESC LIMIT 60');
$stmt->execute([$userId, $userId]);
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Following | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/posts.css"><link rel="stylesheet" href="assets/css/social.css"></head><body>
<?php $activeNav = 'following'; require __DIR__ . '/includes/navigation.php'; ?>
<main class="following-wrap"><div class="editor-heading"><span class="eyebrow">YOUR COMMUNITY, IN ONE PLACE</span><h1>Fresh from your <em>circle.</em></h1><p>New ideas shared by the people you follow.</p></div><div class="masonry-grid">
<?php foreach ($posts as $post): ?><article class="idea-card"><div class="idea-image"><a href="view-post.php?id=<?= (int) $post['id'] ?>"><img src="<?= e($post['image_path']) ?>" alt="<?= e($post['title']) ?>" loading="lazy"></a><?php if ((int) $post['user_id'] !== $userId): ?><form class="feed-save-form" action="save-post.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>"><input type="hidden" name="return_to" value="following.php"><button class="save-button" type="submit" name="action" value="<?= $post['is_saved'] ? 'unsave' : 'save' ?>" aria-label="Save idea"><?= $post['is_saved'] ? '♥' : '♡' ?></button></form><?php endif; ?></div><div class="idea-meta"><div><span class="idea-category"><?= e(strtoupper($post['category_name'] ?: 'INSPIRATION')) ?></span><h3><a href="view-post.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a></h3><span class="post-card-author">by <a href="profile.php?username=<?= urlencode($post['username']) ?>"><?= e($post['display_name']) ?></a></span></div></div></article><?php endforeach; ?>
</div><?php if (!$posts): ?><div class="social-empty"><span>☼</span><h2>Your circle is just getting started.</h2><p>Follow creators whose ideas you love, and their latest public posts will appear here.</p><a class="button button-dark" href="index.php">Discover people and ideas</a></div><?php endif; ?></main><script src="assets/js/app.js" defer></script>
</body></html>
