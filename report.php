<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Invalid request. Please go back and try again.');
}

$reporterId = (int) $_SESSION['user_id'];
$type = (string) ($_POST['target_type'] ?? '');
$targetId = filter_input(INPUT_POST, 'target_id', FILTER_VALIDATE_INT) ?: 0;
$reason = trim((string) ($_POST['reason'] ?? ''));
$details = trim((string) ($_POST['details'] ?? ''));
$requestedReturn = (string) ($_POST['return_to'] ?? 'index.php');
$returnTo = 'index.php';
if (preg_match('/^profile\\.php\\?username=[A-Za-z0-9_%.-]+$/', $requestedReturn) ||
    preg_match('/^view-post\\.php\\?id=[0-9]+$/', $requestedReturn)) {
    $returnTo = $requestedReturn;
}
if (!in_array($type, ['post', 'user'], true) || $targetId < 1 ||
    !in_array($reason, ['Spam', 'Harassment or bullying', 'Inappropriate content', 'Impersonation', 'Other'], true) ||
    mb_strlen($details) > 1000) {
    http_response_code(422);
    exit('Please provide a valid report reason and try again.');
}

if ($type === 'post') {
    $check = $pdo->prepare('SELECT user_id FROM posts WHERE id = ? AND deleted_at IS NULL LIMIT 1');
} else {
    $check = $pdo->prepare('SELECT id FROM users WHERE id = ? AND account_status <> "deactivated" LIMIT 1');
}
$check->execute([$targetId]);
$targetOwner = $check->fetchColumn();

if (!$targetOwner || ($type === 'user' && $targetId === $reporterId) ||
    ($type === 'post' && (int) $targetOwner === $reporterId)) {
    http_response_code(404);
    exit('This item cannot be reported.');
}

$duplicate = $pdo->prepare('SELECT id FROM reports WHERE reporter_id = ? AND target_type = ? AND target_id = ? AND report_status = "pending" LIMIT 1');
$duplicate->execute([$reporterId, $type, $targetId]);
if (!$duplicate->fetchColumn()) {
    $insert = $pdo->prepare('INSERT INTO reports (reporter_id, target_type, target_id, reason, details) VALUES (?, ?, ?, ?, ?)');
    $insert->execute([$reporterId, $type, $targetId, $reason, $details !== '' ? $details : null]);
}
redirect($returnTo . (str_contains($returnTo, '?') ? '&' : '?') . 'reported=1');
