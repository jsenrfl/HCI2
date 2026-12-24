<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';

$username = trim((string) ($_GET['username'] ?? ''));
$stmt = $pdo->prepare('SELECT id, username, display_name, bio, avatar_path, website_url, created_at FROM users WHERE username = ? AND account_status = "active" LIMIT 1');
$stmt->execute([$username]);
$profile = $stmt->fetch();
if (!$profile) { http_response_code(404); exit('This profile could not be found.'); }

$viewerId = (int) ($_SESSION['user_id'] ?? 0);
$profileId = (int) $profile['id'];
$isOwner = $viewerId === $profileId;
$counts = $pdo->prepare('SELECT (SELECT COUNT(*) FROM follows WHERE followed_id = ?) AS followers, (SELECT COUNT(*) FROM follows WHERE follower_id = ?) AS following, (SELECT COUNT(*) FROM posts WHERE user_id = ? AND status = "published" AND deleted_at IS NULL AND visibility = "public") AS posts');
$counts->execute([$profileId, $profileId, $profileId]);
$stats = $counts->fetch();
$isFollowing = false;
if ($viewerId && !$isOwner) {
    $check = $pdo->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND followed_id = ?');
    $check->execute([$viewerId, $profileId]);
    $isFollowing = (bool) $check->fetchColumn();
}
$postStmt = $pdo->prepare('SELECT id, title, image_path, created_at FROM posts WHERE user_id = ? AND status = "published" AND deleted_at IS NULL AND (visibility = "public" OR (? = 1 AND visibility = "private")) ORDER BY created_at DESC LIMIT 60');
$postStmt->execute([$profileId, $isOwner ? 1 : 0]);
$posts = $postStmt->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($profile['display_name']) ?> (@<?= e($profile['username']) ?>) | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/posts.css"><link rel="stylesheet" href="assets/css/social.css"><link rel="stylesheet" href="assets/css/admin.css"></head><body>
<?php $activeNav = ''; require __DIR__ . '/includes/navigation.php'; ?>
<main class="profile-wrap"><?php if (($_GET['from'] ?? '') === 'notifications'): ?><a class="notification-return-link" href="notifications.php">← Back to notifications</a><?php endif; ?><?php if (isset($_GET["reported"])): ?><p class="admin-alert success">Thanks. Your report has been submitted for review.</p><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><p class="success-message">Your profile has been updated.</p><?php endif; ?>
<section class="profile-card"><div class="profile-avatar"><?php if ($profile['avatar_path']): ?><img src="<?= e($profile['avatar_path']) ?>" alt="<?= e($profile['display_name']) ?>"><?php else: ?><span><?= e(mb_strtoupper(mb_substr($profile['display_name'],0,1))) ?></span><?php endif; ?></div><div class="profile-details"><span class="eyebrow">A SUNNY LITTLE CORNER</span><h1><?= e($profile['display_name']) ?></h1><p class="profile-handle">@<?= e($profile['username']) ?></p><?php if ($profile['bio']): ?><p class="profile-bio"><?= nl2br(e($profile['bio'])) ?></p><?php else: ?><p class="profile-bio muted">This user hasn't added a bio yet.</p><?php endif; ?><?php if ($profile['website_url']): ?><a class="profile-website" href="<?= e($profile['website_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($profile['website_url']) ?> ↗</a><?php endif; ?><div class="profile-stats"><a href="connections.php?username=<?= urlencode($profile['username']) ?>&type=followers"><strong><?= (int) $stats['followers'] ?></strong><span>followers</span></a><a href="connections.php?username=<?= urlencode($profile['username']) ?>&type=following"><strong><?= (int) $stats['following'] ?></strong><span>following</span></a><div><strong><?= (int) $stats['posts'] ?></strong><span>posts</span></div></div></div><div class="profile-actions"><?php if ($isOwner): ?><a class="button button-dark" href="edit-profile.php">Edit profile</a><?php elseif ($viewerId): ?><a class="button button-outline" href="messages.php?user=<?= urlencode($profile['username']) ?><?= (($_GET['from'] ?? '') === 'notifications') ? '&amp;from=notifications' : '' ?>">Message</a><form action="follow.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= $profileId ?>"><input type="hidden" name="return_to" value="<?= e('profile.php?username=' . urlencode($profile['username']) . ((($_GET['from'] ?? '') === 'notifications') ? '&from=notifications' : '')) ?>"><button class="button <?= $isFollowing ? 'button-outline' : 'button-coral' ?>" name="action" value="<?= $isFollowing ? 'unfollow' : 'follow' ?>" type="submit"><?= $isFollowing ? 'Following ✓' : 'Follow +' ?></button></form><?php else: ?><a class="button button-coral" href="login.php">Log in to follow</a><?php endif; ?></div><?php if ($viewerId && !$isOwner): ?><form class="report-form" action="report.php" method="post"><h3>Report this profile</h3><p>Let the Summerly team know if something seems wrong.</p><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="target_type" value="user"><input type="hidden" name="target_id" value="<?= $profileId ?>"><input type="hidden" name="return_to" value="<?= e('profile.php?username=' . urlencode($profile['username'])) ?>"><label for="profile-report-reason">Reason</label><select id="profile-report-reason" name="reason" required><option value="">Choose a reason</option><option>Spam</option><option>Harassment or bullying</option><option>Inappropriate content</option><option>Impersonation</option><option>Other</option></select><label for="profile-report-details">Additional details (optional)</label><textarea id="profile-report-details" name="details" rows="2" maxlength="1000"></textarea><button class="admin-button danger" type="submit">Submit report</button></form><?php endif; ?></section>
<section class="profile-posts"><div class="section-heading"><div><span class="eyebrow">COLLECTED MOMENTS</span><h2><?= $isOwner ? 'Your' : e($profile['display_name']) . "'s" ?> <em>ideas.</em></h2></div></div><div class="masonry-grid"><?php foreach ($posts as $post): ?><article class="idea-card"><a href="view-post.php?id=<?= (int) $post['id'] ?>"><div class="idea-image"><img src="<?= e($post['image_path']) ?>" alt="<?= e($post['title']) ?>" loading="lazy"></div><div class="idea-meta"><div><h3><?= e($post['title']) ?></h3></div></div></a></article><?php endforeach; ?></div><?php if (!$posts): ?><p class="empty-state">No published ideas here yet.</p><?php endif; ?></section>
</main><footer class="site-footer"><a class="brand brand-footer" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><p>A place to collect inspiration, discover ideas, and share your world.</p><span class="footer-copy">© 2026 Summerly. Made for sunny minds.</span></footer><script src="assets/js/app.js" defer></script>
</body></html>
