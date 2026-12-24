<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

// Always load a fresh feed after follow/unfollow actions instead of reusing a cached page.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$userId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT p.id, p.user_id, p.title, p.image_path, p.created_at, u.username, u.display_name, c.name AS category_name, EXISTS(SELECT 1 FROM board_posts bp JOIN boards b ON b.id = bp.board_id WHERE bp.post_id = p.id AND b.user_id = ?) AS is_saved FROM posts p JOIN follows f ON f.followed_id = p.user_id JOIN users u ON u.id = p.user_id LEFT JOIN categories c ON c.id = p.category_id WHERE f.follower_id = ? AND p.status = "published" AND p.deleted_at IS NULL AND p.visibility = "public" AND u.account_status = "active" ORDER BY p.created_at DESC, p.id DESC LIMIT 60');
$stmt->execute([$userId, $userId]);
$posts = $stmt->fetchAll();

$search = trim((string) ($_GET['q'] ?? ''));
$people = [];
if ($search !== '') {
    $peopleStmt = $pdo->prepare(
        'SELECT u.id, u.username, u.display_name, u.bio, u.avatar_path,
                EXISTS(SELECT 1 FROM follows f WHERE f.follower_id = ? AND f.followed_id = u.id) AS is_following
         FROM users u
         WHERE u.account_status = "active"
           AND u.id <> ?
           AND (u.username LIKE ? OR u.display_name LIKE ?)
         ORDER BY
           CASE WHEN u.username = ? THEN 0 WHEN u.display_name = ? THEN 1 ELSE 2 END,
           u.display_name ASC
         LIMIT 20'
    );
    $term = '%' . $search . '%';
    $peopleStmt->execute([$userId, $userId, $term, $term, $search, $search]);
    $people = $peopleStmt->fetchAll();
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Following | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/posts.css"><link rel="stylesheet" href="assets/css/social.css"></head><body>
<?php $activeNav = 'following'; require __DIR__ . '/includes/navigation.php'; ?>
<main class="following-wrap"><div class="editor-heading"><span class="eyebrow">YOUR COMMUNITY, IN ONE PLACE</span><h1>Fresh from your <em>circle.</em></h1><p>New ideas shared by the people you follow.</p></div>
<form id="following-people-search" class="following-people-search feed-search" method="get" action="following.php" role="search">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search people..." aria-label="Search people to follow">
    <button type="submit">Search</button>
    <?php if ($search !== ''): ?><a class="following-search-clear" href="following.php" aria-label="Clear people search">Clear</a><?php endif; ?>
</form>
<div id="following-search-results" aria-live="polite">
<?php if ($search !== ''): ?>
<section class="search-people-section following-search-results" aria-labelledby="people-results-heading">
    <div class="search-results-heading">
        <div><span class="eyebrow">FIND YOUR PEOPLE</span><h2 id="people-results-heading">People <em>you may know.</em></h2></div>
        <span class="search-result-count"><?= count($people) ?> <?= count($people) === 1 ? 'person' : 'people' ?></span>
    </div>
    <?php if ($people): ?>
        <div class="search-people-grid">
            <?php foreach ($people as $person): ?>
                <article class="search-person-card">
                    <a class="search-person-profile" href="profile.php?username=<?= urlencode($person['username']) ?>">
                        <span class="search-person-avatar">
                            <?php if (!empty($person['avatar_path'])): ?><img src="<?= e($person['avatar_path']) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr($person['display_name'], 0, 1))) ?><?php endif; ?>
                        </span>
                        <span class="search-person-info"><strong><?= e($person['display_name']) ?></strong><small>@<?= e($person['username']) ?></small><?php if (!empty($person['bio'])): ?><span class="search-person-bio"><?= e($person['bio']) ?></span><?php endif; ?></span>
                        <span class="search-person-arrow" aria-hidden="true">↗</span>
                    </a>
                    <form class="search-person-follow" action="follow.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="user_id" value="<?= (int) $person['id'] ?>">
                        <input type="hidden" name="return_to" value="<?= e('following.php' . ($search !== '' ? '?q=' . rawurlencode($search) : '')) ?>">
                        <button class="button <?= $person['is_following'] ? 'button-outline' : 'button-coral' ?>" type="submit" name="action" value="<?= $person['is_following'] ? 'unfollow' : 'follow' ?>"><?= $person['is_following'] ? 'Following ✓' : 'Follow +' ?></button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?><p class="search-people-empty">No people matched “<?= e($search) ?>”. Try another name or username.</p><?php endif; ?>
</section>
<?php endif; ?>
</div>
<div class="masonry-grid">
<?php foreach ($posts as $post): ?><article class="idea-card"><div class="idea-image"><a href="view-post.php?id=<?= (int) $post['id'] ?>&amp;from=following"><img src="<?= e($post['image_path']) ?>" alt="<?= e($post['title']) ?>" loading="lazy"></a><?php if ((int) $post['user_id'] !== $userId): ?><form class="feed-save-form" action="save-post.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>"><input type="hidden" name="return_to" value="following.php"><button class="save-button" type="submit" name="action" value="<?= $post['is_saved'] ? 'unsave' : 'save' ?>" aria-label="Save idea"><?= $post['is_saved'] ? '♥' : '♡' ?></button></form><?php endif; ?></div><div class="idea-meta"><div><span class="idea-category"><?= e(strtoupper($post['category_name'] ?: 'INSPIRATION')) ?></span><h3><a href="view-post.php?id=<?= (int) $post['id'] ?>&amp;from=following"><?= e($post['title']) ?></a></h3><span class="post-card-author">by <a href="profile.php?username=<?= urlencode($post['username']) ?>"><?= e($post['display_name']) ?></a></span></div></div></article><?php endforeach; ?>
</div><?php if (!$posts): ?><div class="social-empty"><span>☼</span><h2>Your circle is just getting started.</h2><p>Follow creators whose ideas you love, and their latest public posts will appear here.</p><a class="button button-dark" href="index.php#inspiration">Find people to follow</a></div><?php endif; ?></main><script src="assets/js/app.js" defer></script>
</body></html>
