<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
auth_redirect_if_logged_in();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_is_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } else {
            $query = $pdo->prepare('SELECT id, email, display_name FROM users WHERE email = ? AND email_verified_at IS NOT NULL AND account_status = ? LIMIT 1');
            $query->execute([$email, 'active']);
            $user = $query->fetch();

            if ($user) {
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);
                $expires = (new DateTimeImmutable('+1 hour'))->format('Y-m-d H:i:s');
                $pdo->prepare('UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL')->execute([$user['id']]);
                $pdo->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)')->execute([$user['id'], $tokenHash, $expires]);

                $appUrl = rtrim(getenv('APP_URL') ?: 'http://localhost/HCI2', '/');
                $link = $appUrl . '/reset-password.php?token=' . urlencode($rawToken);
                $safeName = e($user['display_name']);
                $safeLink = e($link);
                $html = '<div style="font-family:Arial,sans-serif;color:#27352b;max-width:520px;margin:auto;padding:28px;background:#fff9ef;border-radius:12px"><h1 style="color:#526b59">Reset your password</h1><p>Hi ' . $safeName . ', click below to choose a new password.</p><p><a href="' . $safeLink . '" style="display:inline-block;padding:13px 20px;background:#526b59;color:white;text-decoration:none;border-radius:6px">Reset password</a></p><p>This link expires in one hour. If you did not request this, ignore this email.</p></div>';
                if (!auth_send_email($user['email'], $user['display_name'], 'Reset your Summerly password', $html, "Reset your password: {$link}")) {
                    error_log('Summerly could not send a password reset email for user ID ' . $user['id']);
                }
            }

            auth_flash('success', 'If an eligible account matches that email, a password-reset link will be sent shortly.');
            redirect('forgot-password.php');
        }
    }
}

auth_page_start('Forgot password');
?>
<h1>Forgot your password?</h1>
<p class="auth-intro">Enter the email address connected to your account. If it matches an eligible account, we'll send you a reset link.</p>
<?php if ($error !== ''): ?><div class="auth-alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="auth-form" method="post" action="forgot-password.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="auth-field"><label for="email">Email address</label><input id="email" name="email" type="email" maxlength="190" placeholder="you@example.com" autocomplete="email" required></div>
    <button class="button button-dark auth-submit" type="submit">Send reset link</button>
</form>
<div class="auth-links"><a href="login.php">Back to log in</a><a href="register.php">Create an account</a></div>
<?php auth_page_end(); ?>
