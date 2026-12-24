<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
auth_redirect_if_logged_in();

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$tokenValid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
$record = null;
if ($tokenValid) {
    $query = $pdo->prepare(
        'SELECT id, user_id, expires_at FROM password_reset_tokens
         WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
    );
    $query->execute([hash('sha256', $token)]);
    $record = $query->fetch();
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_is_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif (!$record) {
        $error = 'This password-reset link is invalid or has expired. Request a new one.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if (strlen($password) < 8 || strlen($password) > 72) {
            $error = 'Your new password must be at least 8 characters long.';
        } elseif ($password !== $confirm) {
            $error = 'The passwords do not match.';
        } else {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT id, user_id FROM password_reset_tokens WHERE id = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE');
            $lock->execute([$record['id']]);
            $lockedRecord = $lock->fetch();
            if (!$lockedRecord) {
                $pdo->rollBack();
                $error = 'This password-reset link has already been used or has expired.';
            } else {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $record['user_id']]);
                $pdo->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([$record['user_id']]);
                $pdo->commit();
                auth_flash('success', 'Your password has been changed. Please log in with your new password.');
                redirect('login.php');
            }
        }
    }
}

auth_page_start('Choose a new password');
?>
<h1>Choose a new password.</h1>
<p class="auth-intro">Create a new password for your Summerly account.</p>
<?php if ($error !== ''): ?><div class="auth-alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if (!$record): ?>
    <div class="auth-alert error">This reset link is invalid or expired. You can request another one.</div>
    <div class="auth-links"><a href="forgot-password.php">Request a new reset link</a><a href="login.php">Back to log in</a></div>
<?php else: ?>
<form class="auth-form" method="post" action="reset-password.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="auth-field"><label for="password">New password</label><input id="password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></div>
    <div class="auth-field"><label for="confirm_password">Confirm new password</label><input id="confirm_password" name="confirm_password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></div>
    <button class="button button-dark auth-submit" type="submit">Update password</button>
</form>
<?php endif; ?>
<?php auth_page_end(); ?>
