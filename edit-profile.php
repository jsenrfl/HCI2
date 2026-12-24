<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_login();

$userId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT username, display_name, bio, website_url, avatar_path FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch();
if (!$user) { http_response_code(404); exit('Account not found.'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session token expired. Please refresh and try again.';
    } else {
        $displayName = trim((string) ($_POST['display_name'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));
        $website = trim((string) ($_POST['website_url'] ?? ''));
        if ($displayName === '' || mb_strlen($displayName) > 80) $errors[] = 'Your display name must be between 1 and 80 characters.';
        if (mb_strlen($bio) > 500) $errors[] = 'Your bio must be 500 characters or fewer.';
        if ($website !== '' && (!filter_var($website, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($website, PHP_URL_SCHEME)), ['http','https'], true))) $errors[] = 'Enter a valid website address beginning with https:// or http://.';

        $avatarPath = $user['avatar_path'];
        $newAvatar = null;
        if (!$errors && isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['avatar'];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2 * 1024 * 1024) {
                $errors[] = 'Choose an image no larger than 2 MB.';
            } else {
                $tmp = (string) $file['tmp_name'];
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
                $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                if (!is_uploaded_file($tmp) || !getimagesize($tmp) || !isset($allowed[$mime])) {
                    $errors[] = 'Profile photos must be valid JPG, PNG, or WebP images.';
                } else {
                    $directory = __DIR__ . '/uploads/avatars';
                    if (!is_dir($directory)) mkdir($directory, 0755, true);
                    $filename = bin2hex(random_bytes(20)) . '.' . $allowed[$mime];
                    if (move_uploaded_file($tmp, $directory . '/' . $filename)) $newAvatar = 'uploads/avatars/' . $filename;
                    else $errors[] = 'The profile photo could not be saved. Please try again.';
                }
            }
        }

        if (!$errors) {
            $avatarPath = $newAvatar ?? $avatarPath;
            $update = $pdo->prepare('UPDATE users SET display_name = ?, bio = ?, website_url = ?, avatar_path = ? WHERE id = ?');
            $update->execute([$displayName, $bio ?: null, $website ?: null, $avatarPath, $userId]);
            $_SESSION['display_name'] = $displayName;
            if ($newAvatar && $user['avatar_path'] && str_starts_with($user['avatar_path'], 'uploads/avatars/')) {
                $old = __DIR__ . '/' . $user['avatar_path'];
                if (is_file($old)) @unlink($old);
            }
            redirect('profile.php?username=' . urlencode($user['username']) . '&updated=1');
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit profile | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/posts.css"><link rel="stylesheet" href="assets/css/social.css"></head><body>
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><nav class="main-navigation"><a class="nav-link" href="index.php">Discover</a><a class="nav-link" href="following.php">Following</a><a class="nav-link" href="boards.php">My boards</a></nav></header>
<main class="editor-wrap"><div class="editor-heading"><span class="eyebrow">MAKE IT YOURS</span><h1>Edit your <em>profile.</em></h1><p>Let the community know a little more about you.</p></div>
<?php foreach ($errors as $error): ?><p class="form-error"><?= e($error) ?></p><?php endforeach; ?>
<form class="post-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<?php if ($user['avatar_path']): ?><img class="avatar-preview" src="<?= e($user['avatar_path']) ?>" alt="Current profile photo"><?php endif; ?>
<div class="form-grid"><label class="form-wide">Profile photo<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, or WebP · Maximum 2 MB.</small></label>
<label class="form-wide">Username<input value="@<?= e($user['username']) ?>" disabled></label>
<label class="form-wide">Display name<input name="display_name" maxlength="80" value="<?= e($user['display_name']) ?>" required></label>
<label class="form-wide">Bio<textarea name="bio" rows="4" maxlength="500" placeholder="A little about you..."><?= e($user['bio']) ?></textarea><small>Up to 500 characters.</small></label>
<label class="form-wide">Website<input type="url" name="website_url" maxlength="255" value="<?= e($user['website_url']) ?>" placeholder="https://yourwebsite.com"></label></div>
<div class="form-actions"><a class="button button-outline" href="profile.php?username=<?= urlencode($user['username']) ?>">Cancel</a><button class="button button-dark" type="submit">Save profile</button></div></form></main></body></html>
