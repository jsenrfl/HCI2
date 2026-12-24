<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
auth_redirect_if_logged_in();

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!auth_csrf_is_valid()) {
        $error = 'Your session expired. Refresh the page and try again.';
    } else {
        $query = $pdo->prepare(
            'SELECT id, username, email, password_hash, display_name, role, account_status, email_verified_at
             FROM users WHERE email = ? LIMIT 1'
        );
        $query->execute([$email]);
        $user = $query->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'The email or password you entered is incorrect.';
        } elseif ($user['email_verified_at'] === null) {
            $_SESSION['pending_verification_user_id'] = (int) $user['id'];
            auth_flash('info', 'Please verify your email before logging in.');
            redirect('verify-email.php');
        } elseif ($user['account_status'] !== 'active') {
            $error = 'This account is not currently available. Please contact support.';
        } else {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $rehash = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $rehash->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['display_name'] = $user['display_name'];
            $_SESSION['user_role'] = $user['role'];
            unset($_SESSION['csrf_token']);
            redirect('index.php');
        }
    }
}

auth_page_start('Log in');
?>
<h1>Welcome back.</h1>
<p class="auth-intro">Your little corner of inspiration is waiting for you.</p>
<?php if ($error !== ''): ?><div class="auth-alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="auth-form" method="post" action="login.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="auth-field"><label for="email">Email address</label><input id="email" name="email" type="email" maxlength="190" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="email" required></div>
    <div class="auth-field"><label for="password">Password</label><input id="password" name="password" type="password" maxlength="72" placeholder="Your password" autocomplete="current-password" required></div>
    <button class="button button-dark auth-submit" type="submit">Log in <span>↗</span></button>
</form>
<div class="auth-links"><a href="forgot-password.php">Forgot password?</a><a href="register.php">Create an account</a></div>
<?php auth_page_end(); ?>
