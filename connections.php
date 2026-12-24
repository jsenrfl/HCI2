<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';

$username = trim((string) ($_GET['username'] ?? ''));
$type = (string) ($_GET['type'] ?? 'followers');
if (!in_array($type, ['followers','following'], true)) $type = 'followers';
$userStmt = $pdo->prepare('SELECT id, username, display_name FROM users WHERE username = ? AND account_status = "active" LIMIT 1');
$userStmt->execute([$username]);
$profile = $userStmt->fetch();
if (!$profile) { http_response_code(404); exit('This profile could not be found.'); }
$profileId = (int) $profile['id'];
$viewerId = (int) ($_SESSION['user_id'] ?? 0);
if ($type === 'followers') {
    $sql = 'SELECT u.id, u.username, u.display_name, u.bio, u.avatar_path, EXISTS(SELECT 1 FROM follows mine WHERE mine.follower_id = ? AND mine.followed_id = u.id) AS is_following FROM follows f JOIN users u ON u.id = f.follower_id WHERE f.followed_id = ? AND u.account_status = "active" ORDER BY f.created_at DESC';
} else {
    $sql = 'SELECT u.id, u.username, u.display_name, u.bio, u.avatar_path, EXISTS(SELECT 1 FROM follows mine WHERE mine.follower_id = ? AND mine.followed_id = u.id) AS is_following FROM follows f JOIN users u ON u.id = f.followed_id WHERE f.follower_id = ? AND u.account_status = "active" ORDER BY f.created_at DESC';
}
$listStmt = $pdo->prepare($sql);
$listStmt->execute([$viewerId, $profileId]);
$users = $listStmt->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= ucfirst($type) ?> | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/social.css"></head><body>
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><nav class="main-navigation"><a class="nav-link" href="index.php">Discover</a><?php if ($viewerId): ?><a class="nav-link" href="following.php">Following</a><?php endif; ?></nav></header>
<main class="connections-wrap"><a class="back-link" href="profile.php?username=<?= urlencode($profile['username']) ?>">← Back to profile</a><div class="editor-heading"><span class="eyebrow">@<?= e($profile['username']) ?></span><h1><?= e($profile['display_name']) ?>'s <em><?= e($type) ?>.</em></h1><p>Good ideas grow better together.</p></div><div class="people-list">
<?php foreach ($users as $person): ?><article class="person-row"><a class="person-main" href="profile.php?username=<?= urlencode($person['username']) ?>"><span class="person-avatar"><?php if ($person['avatar_path']): ?><img src="<?= e($person['avatar_path']) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr($person['display_name'],0,1))) ?><?php endif; ?></span><span><strong><?= e($person['display_name']) ?></strong><small>@<?= e($person['username']) ?></small><?php if ($person['bio']): ?><small><?= e($person['bio']) ?></small><?php endif; ?></span></a>
<?php if ($viewerId && $viewerId !== (int) $person['id']): ?><form action="follow.php" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= (int) $person['id'] ?>"><input type="hidden" name="return_to" value="<?= e('connections.php?' . http_build_query(['username'=>$username,'type'=>$type])) ?>"><button class="button button-small <?= $person['is_following'] ? 'button-outline' : 'button-coral' ?>" name="action" value="<?= $person['is_following'] ? 'unfollow' : 'follow' ?>" type="submit"><?= $person['is_following'] ? 'Following' : 'Follow +' ?></button></form><?php endif; ?></article><?php endforeach; ?>
<?php if (!$users): ?><p class="empty-state">No <?= e($type) ?> to show just yet.</p><?php endif; ?></div></main></body></html>
