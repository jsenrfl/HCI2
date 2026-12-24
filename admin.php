<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$adminCheck = $pdo->prepare('SELECT role, account_status FROM users WHERE id = ? LIMIT 1');
$adminCheck->execute([$userId]);
$currentAccount = $adminCheck->fetch();

if (!$currentAccount || $currentAccount['role'] !== 'admin' || $currentAccount['account_status'] !== 'active') {
    http_response_code(403);
    exit('You do not have permission to access the admin dashboard.');
}

$notice = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid request token. Refresh the page and try again.');
    }

    $action = (string) ($_POST['action'] ?? '');
    $targetId = filter_input(INPUT_POST, 'target_id', FILTER_VALIDATE_INT) ?: 0;

    try {
        if ($targetId < 1) {
            throw new RuntimeException('The selected item is invalid.');
        }

        if ($action === 'suspend_user' || $action === 'activate_user') {
            if ($targetId === $userId) {
                throw new RuntimeException('You cannot change your own account status here.');
            }
            $newStatus = $action === 'suspend_user' ? 'suspended' : 'active';
            $update = $pdo->prepare('UPDATE users SET account_status = ? WHERE id = ? AND role <> "admin"');
            $update->execute([$newStatus, $targetId]);
            if (!$update->rowCount()) {
                throw new RuntimeException('The user was not changed. Admin accounts cannot be suspended here.');
            }
            $notice = $newStatus === 'suspended' ? 'User account suspended.' : 'User account reactivated.';
        } elseif ($action === 'hide_post' || $action === 'restore_post') {
            if ($action === 'hide_post') {
                $update = $pdo->prepare('UPDATE posts SET status = "removed" WHERE id = ? AND deleted_at IS NULL AND status <> "removed"');
            } else {
                $update = $pdo->prepare('UPDATE posts SET status = "published" WHERE id = ? AND deleted_at IS NULL AND status = "removed"');
            }
            $update->execute([$targetId]);
            if (!$update->rowCount()) {
                throw new RuntimeException('The post was not changed. It may have been deleted by its owner.');
            }
            $notice = $action === 'hide_post' ? 'Post hidden from the public feed.' : 'Post restored to the public feed.';
        } elseif ($action === 'review_report' || $action === 'dismiss_report' || $action === 'action_report') {
            $status = match ($action) {
                'review_report' => 'reviewed',
                'dismiss_report' => 'dismissed',
                default => 'actioned',
            };
            $update = $pdo->prepare('UPDATE reports SET report_status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ? AND report_status = "pending"');
            $update->execute([$status, $userId, $targetId]);
            if (!$update->rowCount()) {
                throw new RuntimeException('This report has already been handled or no longer exists.');
            }
            $notice = 'Report status updated.';
        } else {
            throw new RuntimeException('Unknown admin action.');
        }
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        error_log('Summerly admin action failed: ' . $exception->getMessage());
        $error = 'The action could not be completed. Please try again.';
    }
}

$stats = [
    'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'active_users' => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE account_status = "active"')->fetchColumn(),
    'posts' => (int) $pdo->query('SELECT COUNT(*) FROM posts WHERE status = "published" AND deleted_at IS NULL')->fetchColumn(),
    'pending_reports' => (int) $pdo->query('SELECT COUNT(*) FROM reports WHERE report_status = "pending"')->fetchColumn(),
];
$users = $pdo->query('SELECT id, username, display_name, email, role, account_status, created_at FROM users ORDER BY created_at DESC LIMIT 50')->fetchAll();
$posts = $pdo->query('SELECT p.id, p.title, p.status, p.deleted_at, p.created_at, u.username, u.display_name FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC LIMIT 50')->fetchAll();
$reports = $pdo->query(
    'SELECT r.id, r.target_type, r.target_id, r.reason, r.details, r.report_status, r.created_at,
            reporter.username AS reporter_username,
            CASE WHEN r.target_type = "post" THEN p.title ELSE target_user.username END AS target_label
     FROM reports r
     JOIN users reporter ON reporter.id = r.reporter_id
     LEFT JOIN posts p ON r.target_type = "post" AND p.id = r.target_id
     LEFT JOIN users target_user ON r.target_type = "user" AND target_user.id = r.target_id
     ORDER BY CASE WHEN r.report_status = "pending" THEN 0 ELSE 1 END, r.created_at DESC
     LIMIT 100'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin Dashboard | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/admin.css"></head>
<body>
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><nav class="main-navigation"><a class="nav-link" href="index.php">Discover</a><a class="nav-link" href="messages.php">Messages</a><a class="nav-link" href="notifications.php">Notifications</a><a class="nav-link active" href="admin.php">Admin</a></nav><div class="header-actions"><a class="login-link" href="profile.php?username=<?= urlencode((string) $_SESSION['username']) ?>">My profile</a></div></header>
<main class="admin-wrap">
<div class="admin-heading"><div><span class="eyebrow">SUMMERLY CONTROL ROOM</span><h1>Admin <em>dashboard.</em></h1><p>Manage the community and keep Summerly a welcoming place.</p></div><span class="admin-role">Administrator</span></div>
<?php if ($notice): ?><p class="admin-alert success"><?= e($notice) ?></p><?php endif; ?><?php if ($error): ?><p class="admin-alert error"><?= e($error) ?></p><?php endif; ?>
<section class="admin-stats">
<div class="admin-stat"><span>Total members</span><strong><?= number_format($stats['users']) ?></strong><small><?= number_format($stats['active_users']) ?> active</small></div>
<div class="admin-stat"><span>Published posts</span><strong><?= number_format($stats['posts']) ?></strong><small>Visible in discovery</small></div>
<div class="admin-stat"><span>Pending reports</span><strong><?= number_format($stats['pending_reports']) ?></strong><small>Awaiting review</small></div>
</section>
<section class="admin-section" id="reports"><div class="admin-section-heading"><div><span class="eyebrow">COMMUNITY SAFETY</span><h2>Report <em>queue.</em></h2></div><span><?= count(array_filter($reports, static fn(array $r): bool => $r['report_status'] === 'pending')) ?> pending</span></div>
<?php if (!$reports): ?><p class="admin-empty">There are no reports yet.</p><?php else: ?><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Report</th><th>Reported item</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($reports as $report): $targetUrl = $report['target_type'] === 'post' ? 'view-post.php?id=' . (int) $report['target_id'] : 'profile.php?username=' . urlencode((string) ($report['target_label'] ?? '')); ?>
<tr><td><strong>#<?= (int) $report['id'] ?></strong><small>by @<?= e($report['reporter_username']) ?></small><small><?= e(date('M j, Y', strtotime((string) $report['created_at']))) ?></small></td><td><a href="<?= e($targetUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e((string) ($report['target_label'] ?: 'Unavailable item')) ?></a><small><?= e(ucfirst($report['target_type'])) ?> #<?= (int) $report['target_id'] ?></small></td><td><?= e($report['reason']) ?><?php if ($report['details']): ?><small><?= e($report['details']) ?></small><?php endif; ?></td><td><span class="admin-status status-<?= e($report['report_status']) ?>"><?= e(ucfirst($report['report_status'])) ?></span></td><td><?php if ($report['report_status'] === 'pending'): ?><div class="admin-actions"><?php foreach (['review_report'=>'Review','dismiss_report'=>'Dismiss','action_report'=>'Action'] as $key=>$label): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="target_id" value="<?= (int) $report['id'] ?>"><button class="admin-button" name="action" value="<?= e($key) ?>" type="submit"><?= e($label) ?></button></form><?php endforeach; ?></div><?php else: ?><span class="admin-muted">Handled</span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<section class="admin-section" id="users"><div class="admin-section-heading"><div><span class="eyebrow">MEMBER MANAGEMENT</span><h2>Community <em>members.</em></h2></div><span>Latest 50 accounts</span></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Member</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead><tbody>
<?php foreach ($users as $member): ?><tr><td><a href="profile.php?username=<?= urlencode($member['username']) ?>" target="_blank" rel="noopener noreferrer"><strong><?= e($member['display_name']) ?></strong></a><small>@<?= e($member['username']) ?></small></td><td><?= e($member['email']) ?></td><td><?= e(ucfirst($member['role'])) ?></td><td><span class="admin-status status-<?= e($member['account_status']) ?>"><?= e(ucfirst($member['account_status'])) ?></span></td><td><?= e(date('M j, Y', strtotime((string) $member['created_at']))) ?></td><td><?php if ($member['role'] === 'admin' || (int) $member['id'] === $userId): ?><span class="admin-muted">Protected</span><?php elseif ($member['account_status'] === 'active'): ?><form method="post" onsubmit="return confirm('Suspend this account? The user will not be able to log in.');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="target_id" value="<?= (int) $member['id'] ?>"><button class="admin-button danger" name="action" value="suspend_user" type="submit">Suspend</button></form><?php elseif ($member['account_status'] === 'suspended'): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="target_id" value="<?= (int) $member['id'] ?>"><button class="admin-button" name="action" value="activate_user" type="submit">Reactivate</button></form><?php else: ?><span class="admin-muted">Deactivated</span><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<section class="admin-section" id="posts"><div class="admin-section-heading"><div><span class="eyebrow">CONTENT MODERATION</span><h2>Shared <em>ideas.</em></h2></div><span>Latest 50 posts</span></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Post</th><th>Creator</th><th>Status</th><th>Created</th><th>Action</th></tr></thead><tbody>
<?php foreach ($posts as $post): ?><tr><td><a href="view-post.php?id=<?= (int) $post['id'] ?>" target="_blank" rel="noopener noreferrer"><strong><?= e($post['title']) ?></strong></a><small>Post #<?= (int) $post['id'] ?></small></td><td>@<?= e($post['username']) ?></td><td><span class="admin-status status-<?= e($post['status']) ?>"><?= e(ucfirst($post['status'])) ?></span><?php if ($post['deleted_at']): ?><small>Deleted by owner</small><?php endif; ?></td><td><?= e(date('M j, Y', strtotime((string) $post['created_at']))) ?></td><td><?php if ($post['deleted_at']): ?><span class="admin-muted">Owner deleted</span><?php elseif ($post['status'] === 'published'): ?><form method="post" onsubmit="return confirm('Hide this post from the public feed?');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="target_id" value="<?= (int) $post['id'] ?>"><button class="admin-button danger" name="action" value="hide_post" type="submit">Hide post</button></form><?php elseif ($post['status'] === 'removed'): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="target_id" value="<?= (int) $post['id'] ?>"><button class="admin-button" name="action" value="restore_post" type="submit">Restore</button></form><?php else: ?><span class="admin-muted">Not published</span><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
</main><footer class="site-footer"><a class="brand brand-footer" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><p>Admin tools are available only to authorized Summerly administrators.</p></footer></body></html>
