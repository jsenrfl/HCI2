<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';

$userId = (int) ($_SESSION['pending_verification_user_id'] ?? 0);
if ($userId < 1) {
    redirect('register.php');
}

$userQuery = $pdo->prepare('SELECT id, email, display_name, email_verified_at FROM users WHERE id = ? LIMIT 1');
$userQuery->execute([$userId]);
$user = $userQuery->fetch();
if (!$user) {
    unset($_SESSION['pending_verification_user_id']);
    redirect('register.php');
}
if ($user['email_verified_at'] !== null) {
    unset($_SESSION['pending_verification_user_id']);
    auth_flash('success', 'Your email is already verified. You can now log in.');
    redirect('login.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_is_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif (isset($_POST['resend_code'])) {
        $recent = $pdo->prepare('SELECT created_at FROM email_verification_codes WHERE user_id = ? ORDER BY id DESC LIMIT 1');
        $recent->execute([$userId]);
        $last = $recent->fetchColumn();
        if ($last && strtotime((string) $last) > time() - 60) {
            $error = 'Please wait one minute before requesting another code.';
        } elseif (auth_email_code($pdo, $userId, $user['email'], $user['display_name'])) {
            auth_flash('success', 'A new verification code has been sent.');
            redirect('verify-email.php');
        } else {
            $error = 'We could not send the email. Please check the SMTP settings.';
        }
    } else {
        $code = trim((string) ($_POST['code'] ?? ''));
        if (!preg_match('/^\d{6}$/', $code)) {
            $error = 'Enter the six-digit code from your email.';
        } else {
            $pdo->beginTransaction();
            $query = $pdo->prepare(
                'SELECT id, code_hash, attempts, expires_at
                 FROM email_verification_codes
                 WHERE user_id = ? AND consumed_at IS NULL
                 ORDER BY id DESC LIMIT 1 FOR UPDATE'
            );
            $query->execute([$userId]);
            $record = $query->fetch();

            if (!$record || strtotime($record['expires_at']) < time()) {
                $error = 'That code has expired. Request a new one.';
            } elseif ((int) $record['attempts'] >= 5) {
                $error = 'Too many attempts. Request a new code.';
            } elseif (!hash_equals($record['code_hash'], hash('sha256', $code))) {
                $pdo->prepare('UPDATE email_verification_codes SET attempts = attempts + 1 WHERE id = ?')->execute([$record['id']]);
                $error = 'That code is incorrect. Please try again.';
            } else {
                $pdo->prepare('UPDATE email_verification_codes SET consumed_at = NOW() WHERE id = ?')->execute([$record['id']]);
                $pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = ?')->execute([$userId]);
            }
            $pdo->commit();

            if ($error === '') {
                unset($_SESSION['pending_verification_user_id']);
                auth_flash('success', 'Email verified! You can now log in to Summerly.');
                redirect('login.php');
            }
        }
    }
}

auth_page_start('Verify your email');
?>
<h1>Check your inbox.</h1>
<p class="auth-intro">We sent a six-digit code to <strong><?= e($user['email']) ?></strong>. Enter it below to verify your account. The code expires in 10 minutes.</p>
<?php if ($error !== ''): ?><div class="auth-alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="auth-form" method="post" action="verify-email.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="auth-field"><label for="code">Six-digit verification code</label><input class="auth-code-input" id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" placeholder="000000" autocomplete="one-time-code" required></div>
    <button class="button button-dark auth-submit" type="submit">Verify email</button>
</form>
<form method="post" action="verify-email.php" class="auth-form" style="margin-top:12px">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <button class="button button-coral auth-submit" type="submit" name="resend_code" value="1">Send a new code</button>
</form>
<p class="auth-help">Didn't receive it? Check your spam folder or request a new code after one minute.</p>
<?php auth_page_end(); ?>
