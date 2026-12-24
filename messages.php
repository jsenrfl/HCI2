<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$error = '';

if (isset($_GET['user'])) {
    $username = trim((string) $_GET['user']);
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND account_status = "active" LIMIT 1');
    $stmt->execute([$username]);
    $targetId = (int) $stmt->fetchColumn();

    if (!$targetId || $targetId === $userId) {
        redirect('messages.php');
    }

    $find = $pdo->prepare(
        'SELECT cp1.conversation_id
         FROM conversation_participants cp1
         JOIN conversation_participants cp2 ON cp2.conversation_id = cp1.conversation_id
         WHERE cp1.user_id = ? AND cp2.user_id = ?
         AND (SELECT COUNT(*) FROM conversation_participants cp3 WHERE cp3.conversation_id = cp1.conversation_id) = 2
         LIMIT 1'
    );
    $find->execute([$userId, $targetId]);
    $conversationId = (int) $find->fetchColumn();

    if (!$conversationId) {
        $pdo->beginTransaction();
        try {
            $pdo->exec('INSERT INTO conversations () VALUES ()');
            $conversationId = (int) $pdo->lastInsertId();
            $add = $pdo->prepare('INSERT INTO conversation_participants (conversation_id, user_id) VALUES (?, ?), (?, ?)');
            $add->execute([$conversationId, $userId, $conversationId, $targetId]);
            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            error_log('Summerly conversation creation failed: ' . $exception->getMessage());
            redirect('messages.php');
        }
    }
    redirect('conversation.php?id=' . $conversationId);
}

$list = $pdo->prepare(
    'SELECT c.id, c.updated_at, other.id AS other_id, other.username, other.display_name, other.avatar_path,
            m.message_body, m.sent_at, m.sender_id,
            (SELECT COUNT(*) FROM messages unread
             WHERE unread.conversation_id = c.id AND unread.sender_id <> ? AND unread.read_at IS NULL) AS unread_count
     FROM conversation_participants mine
     JOIN conversations c ON c.id = mine.conversation_id
     JOIN conversation_participants theirs ON theirs.conversation_id = c.id AND theirs.user_id <> mine.user_id
     JOIN users other ON other.id = theirs.user_id
     LEFT JOIN messages m ON m.id = (
         SELECT m2.id FROM messages m2 WHERE m2.conversation_id = c.id ORDER BY m2.sent_at DESC, m2.id DESC LIMIT 1
     )
     WHERE mine.user_id = ?
     ORDER BY COALESCE(m.sent_at, c.updated_at) DESC'
);
$list->execute([$userId, $userId]);
$conversations = $list->fetchAll();
$unreadTotal = array_sum(array_map(static fn(array $row): int => (int) $row['unread_count'], $conversations));
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Messages | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/messaging.css"></head>
<body>
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><nav class="main-navigation"><a class="nav-link" href="index.php">Discover</a><a class="nav-link" href="following.php">Following</a><a class="nav-link active" href="messages.php">Messages</a><a class="nav-link" href="notifications.php">Notifications</a></nav><div class="header-actions"><a class="login-link" href="profile.php?username=<?= urlencode((string) $_SESSION['username']) ?>">My profile</a></div></header>
<main class="messaging-wrap">
<div class="messaging-heading"><span class="eyebrow">YOUR LITTLE CORNER</span><h1>Messages <em>inbox.</em></h1><p>Keep in touch with the people who inspire you.</p></div>
<section class="inbox-panel">
<div class="inbox-title"><h2>Conversations</h2><span><?= count($conversations) ?> chats<?= $unreadTotal ? ' · ' . $unreadTotal . ' unread' : '' ?></span></div>
<?php if (!$conversations): ?><div class="message-empty"><span>✉</span><h2>No messages yet</h2><p>Visit someone's profile and send them a message to start a conversation.</p><a class="button button-dark" href="index.php">Discover people</a></div>
<?php else: ?><div class="conversation-list">
<?php foreach ($conversations as $conversation): ?>
<a class="conversation-row" href="conversation.php?id=<?= (int) $conversation['id'] ?>">
<span class="message-avatar"><?php if ($conversation['avatar_path']): ?><img src="<?= e($conversation['avatar_path']) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr($conversation['display_name'], 0, 1))) ?><?php endif; ?></span>
<span class="conversation-preview"><strong><?= e($conversation['display_name']) ?></strong><small>@<?= e($conversation['username']) ?></small><span><?= $conversation['message_body'] !== null ? e(((int) $conversation['sender_id'] === $userId ? 'You: ' : '') . $conversation['message_body']) : 'Start a conversation' ?></span></span>
<span class="conversation-meta"><?php if ((int) $conversation['unread_count'] > 0): ?><b class="unread-dot"><?= (int) $conversation['unread_count'] ?></b><?php endif; ?><time><?= e(date('M j', strtotime((string) ($conversation['sent_at'] ?: $conversation['updated_at'])))) ?></time></span>
</a>
<?php endforeach; ?></div><?php endif; ?>
</section></main>
<footer class="site-footer"><a class="brand brand-footer" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><p>A place to collect inspiration, discover ideas, and share your world.</p></footer>
</body></html>
