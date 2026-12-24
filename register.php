<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth.php';
auth_redirect_if_logged_in();

$errors = [];
$username = '';
$displayName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_is_valid()) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    }

    $username = trim((string) ($_POST['username'] ?? ''));
    $displayName = trim((string) ($_POST['display_name'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username must be 3–30 characters and contain only letters, numbers, or underscores.';
    }
    if ($displayName === '' || mb_strlen($displayName) > 80) {
        $errors[] = 'Please enter a display name with no more than 80 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Your password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'The passwords do not match.';
    }

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
        $check->execute([$username, $email]);
        if ($check->fetch()) {
            $errors[] = 'That username or email address is already in use.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $insert = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash, display_name)
                 VALUES (?, ?, ?, ?)'
            );
            $insert->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $displayName]);
            $userId = (int) $pdo->lastInsertId();
            $pdo->commit();

            if (auth_email_code($pdo, $userId, $email, $displayName)) {
                $_SESSION['pending_verification_user_id'] = $userId;
                auth_flash('success', 'Your account was created. We sent a six-digit verification code to your email.');
                redirect('verify-email.php');
            }

            auth_flash('error', 'Your account was created, but the verification email could not be sent. Check your SMTP settings, then request a new code.');
            $_SESSION['pending_verification_user_id'] = $userId;
            redirect('verify-email.php');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Summerly registration error: ' . $exception->getMessage());
            $errors[] = 'We could not create your account right now. Please try again.';
        }
    }
}

auth_page_start('Create your account');
?>
<h1>Find your sunshine.</h1>
<p class="auth-intro">Create a Summerly account and start collecting the things that inspire you.</p>
<?php if ($errors): ?><div class="auth-alert error" role="alert"><?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?></div><?php endif; ?>
<form class="auth-form register-form" method="post" action="register.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="auth-field"><label for="display_name">Your name</label><input id="display_name" name="display_name" type="text" maxlength="80" value="<?= e($displayName) ?>" placeholder="e.g. Alex Santos" autocomplete="name" required></div>
    <div class="auth-field"><label for="username">Username</label><input id="username" name="username" type="text" minlength="3" maxlength="30" pattern="[A-Za-z0-9_]{3,30}" value="<?= e($username) ?>" placeholder="Choose a username" autocomplete="username" required></div>
    <div class="auth-field"><label for="email">Email address</label><input id="email" name="email" type="email" maxlength="190" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="email" required></div>
    <div class="auth-field"><label for="password">Password</label><input id="password" name="password" type="password" minlength="8" maxlength="72" placeholder="At least 8 characters" autocomplete="new-password" required></div>
    <div class="auth-field"><label for="confirm_password">Confirm password</label><input id="confirm_password" name="confirm_password" type="password" minlength="8" maxlength="72" placeholder="Enter your password again" autocomplete="new-password" required></div>
    <button class="button button-dark auth-submit" type="submit">Create account <span>↗</span></button>
</form>
<div class="auth-links"><span>Already have an account?</span><a href="login.php">Log in</a></div>\n<div class="signup-loading" id="signup-loading" aria-hidden="true" role="status" aria-live="polite">\n    <div class="signup-loading-card">\n        <div class="signup-loading-logo"><span class="brand-mark">☼</span><span>summerly</span></div>\n        <div class="signup-spinner" aria-hidden="true"></div>\n        <h2>Getting things ready...</h2>\n        <p>Creating your account and sending your verification code.</p>\n    </div>\n</div>
<?php auth_page_end(); ?>
