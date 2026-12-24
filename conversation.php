<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$conversationId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
if ($conversationId < 1) { redirect('messages.php'); }

$participant = $pdo->prepare(
    'SELECT u.id, u.username, u.display_name, u.email, u.avatar_path
     FROM conversation_participants mine
     JOIN conversation_participants other ON other.conversation_id = mine.conversation_id AND other.user_id <> mine.user_id
     JOIN users u ON u.id = other.user_id
     WHERE mine.conversation_id = ? AND mine.user_id = ? AND u.account_status = "active"
     LIMIT 1'
);
$participant->execute([$conversationId, $userId]);
$other = $participant->fetch();
if (!$other) { http_response_code(404); exit('This conversation could not be found.'); }

$error = '';
$isAjaxRequest = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session token expired. Refresh the page and try again.';
        if ($isAjaxRequest) { http_response_code(403); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['success' => false, 'message' => $error]); exit; }
    } else {
        $body = trim((string) ($_POST['message_body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 3000) {
            $error = 'Write a message (up to 3,000 characters) before sending.';
            if ($isAjaxRequest) { http_response_code(422); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['success' => false, 'message' => $error]); exit; }
        } else {
            $pdo->beginTransaction();
            try {
                $insert = $pdo->prepare('INSERT INTO messages (conversation_id, sender_id, message_body) VALUES (?, ?, ?)');
                $insert->execute([$conversationId, $userId, $body]);
                $newMessageId = (int) $pdo->lastInsertId();
                $pdo->prepare('UPDATE conversations SET updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$conversationId]);
                $pdo->prepare('UPDATE conversation_participants SET last_read_at = NOW() WHERE conversation_id = ? AND user_id = ?')->execute([$conversationId, $userId]);
                $pdo->prepare(
                    'INSERT INTO notifications (user_id, actor_id, type, reference_type, reference_id, message)
                     VALUES (?, ?, "message", "conversation", ?, ?)'
                )->execute([(int) $other['id'], $userId, $conversationId, 'sent you a message.']);
                $pdo->commit();

                $safeSender = e((string) ($_SESSION['display_name'] ?? $_SESSION['username'] ?? 'Someone'));
                $safeBody = e(mb_substr($body, 0, 500));
                $html = '<div style="font-family:Arial,sans-serif;color:#27352b;max-width:560px;margin:auto;padding:28px;background:#fff9ef;border-radius:12px"><h2 style="color:#526b59">You have a new Summerly message</h2><p>' . $safeSender . ' sent you a message:</p><blockquote style="padding:14px;background:#fff;border-left:4px solid #f5c6a5">' . nl2br($safeBody) . '</blockquote><p>Log in to Summerly to reply.</p></div>';
                auth_send_email((string) $other['email'], (string) $other['display_name'], 'You have a new message on Summerly', $html, 'You have a new message on Summerly. Log in to read and reply.');
                if ($isAjaxRequest) {
                    $timeStmt = $pdo->prepare('SELECT sent_at FROM messages WHERE id = ? AND conversation_id = ?');
                    $timeStmt->execute([$newMessageId, $conversationId]);
                    $sentAt = (string) $timeStmt->fetchColumn();
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'success' => true,
                        'message' => [
                            'id' => $newMessageId,
                            'body' => $body,
                            'time' => date('M j, g:i A', strtotime($sentAt)),
                        ],
                    ]);
                    exit;
                }
                redirect('conversation.php?id=' . $conversationId . '&sent=1');
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log('Summerly message send failed: ' . $exception->getMessage());
                $error = 'Your message could not be sent. Please try again.';
                if ($isAjaxRequest) { http_response_code(500); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['success' => false, 'message' => $error]); exit; }
            }
        }
    }
}

$pdo->prepare('UPDATE conversation_participants SET last_read_at = NOW() WHERE conversation_id = ? AND user_id = ?')->execute([$conversationId, $userId]);
$pdo->prepare('UPDATE messages SET read_at = NOW() WHERE conversation_id = ? AND sender_id <> ? AND read_at IS NULL')->execute([$conversationId, $userId]);
$messagesStmt = $pdo->prepare(
    'SELECT m.id, m.sender_id, m.message_body, m.sent_at, m.read_at, u.display_name
     FROM messages m JOIN users u ON u.id = m.sender_id
     WHERE m.conversation_id = ? ORDER BY m.sent_at ASC, m.id ASC'
);
$messagesStmt->execute([$conversationId]);
$messages = $messagesStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Chat with <?= e($other['display_name']) ?> | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/messaging.css"></head>
<body>
<?php $activeNav = 'messages'; require __DIR__ . '/includes/navigation.php'; ?>
<main class="chat-wrap">
<?php if (($_GET['from'] ?? '') === 'notifications'): ?><a class="notification-return-link" href="notifications.php">← Back to notifications</a><?php else: ?><a class="back-link" href="messages.php">← Back to inbox</a><?php endif; ?>
<section class="chat-panel">
<div class="chat-person"><a href="profile.php?username=<?= urlencode((string) $other['username']) ?>"><span class="message-avatar"><?php if ($other['avatar_path']): ?><img src="<?= e($other['avatar_path']) ?>" alt=""><?php else: ?><?= e(mb_strtoupper(mb_substr($other['display_name'], 0, 1))) ?><?php endif; ?></span></a><div><strong><?= e($other['display_name']) ?></strong><small>@<?= e($other['username']) ?></small></div></div>
<?php if (isset($_GET['sent'])): ?><p class="chat-success">Message sent.</p><?php endif; ?><?php if ($error): ?><p class="chat-error"><?= e($error) ?></p><?php endif; ?>
<div class="chat-history" id="chat-history" aria-live="polite" aria-relevant="additions">
<?php if (!$messages): ?><div class="chat-first-message"><span>✉</span><p>Say hello to <?= e($other['display_name']) ?> and start the conversation.</p></div><?php endif; ?>
<?php foreach ($messages as $message): $mine = (int) $message['sender_id'] === $userId; ?>
<div class="chat-line <?= $mine ? 'chat-mine' : 'chat-theirs' ?>"><div class="chat-bubble"><?= nl2br(e($message['message_body'])) ?><time><?= e(date('M j, g:i A', strtotime((string) $message['sent_at']))) ?><?= $mine && $message['read_at'] ? ' · Read' : '' ?></time></div></div>
<?php endforeach; ?>
</div>
<p class="chat-send-status" id="chat-send-status" role="status" aria-live="polite"></p>
<form class="chat-compose" id="chat-compose" method="post" action="conversation.php?id=<?= $conversationId ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label class="visually-hidden" for="message_body">Your message</label><textarea id="message_body" name="message_body" rows="2" maxlength="3000" placeholder="Write a message..." required></textarea><button class="button button-dark" type="submit">Send ↗</button></form>
</section></main>
<script>const historyBox=document.getElementById('chat-history');if(historyBox){historyBox.scrollTop=historyBox.scrollHeight;}</script>
<script src="assets/js/app.js" defer></script>
</body></html>
