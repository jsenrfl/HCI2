<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function auth_flash(string $type, string $message): void
{
    $_SESSION['auth_flash'] = ['type' => $type, 'message' => $message];
}

function auth_take_flash(): ?array
{
    $flash = $_SESSION['auth_flash'] ?? null;
    unset($_SESSION['auth_flash']);
    return is_array($flash) ? $flash : null;
}

function auth_redirect_if_logged_in(): void
{
    if (is_logged_in()) {
        redirect('index.php');
    }
}

function auth_csrf_is_valid(): bool
{
    return verify_csrf_token($_POST['csrf_token'] ?? null);
}

function auth_send_email(string $recipient, string $recipientName, string $subject, string $htmlBody, string $plainBody): bool
{
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    $configPath = dirname(__DIR__) . '/config.php';

    if (!is_file($autoload)) {
        error_log('Summerly mail error: Composer dependencies are missing. Run composer install.');
        return false;
    }

    if (!is_file($configPath)) {
        error_log('Summerly mail error: The local config.php file was not found.');
        return false;
    }

    require_once $autoload;

    // config.php is intentionally kept out of GitHub because it contains private credentials.
    $mailConfig = require $configPath;

    if (!is_array($mailConfig)) {
        error_log('Summerly mail error: config.php must return an array of SMTP settings.');
        return false;
    }

    $host = (string) ($mailConfig['smtp_host'] ?? '');
    $username = (string) ($mailConfig['smtp_username'] ?? '');
    $password = (string) ($mailConfig['smtp_password'] ?? '');
    $fromEmail = (string) ($mailConfig['sender_email'] ?? $username);
    $fromName = (string) ($mailConfig['sender_name'] ?? 'Summerly');
    $port = (int) ($mailConfig['smtp_port'] ?? 587);

    if ($host === '' || $username === '' || $password === '' || $fromEmail === '') {
        error_log('Summerly mail error: SMTP settings are incomplete in config.php.');
        return false;
    }

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Port = $port;
        $mail->CharSet = 'UTF-8';

        if ($port === 465) {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($recipient, $recipientName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $plainBody;
        $mail->send();

        return true;
    } catch (Throwable $exception) {
        error_log('Summerly email delivery failed: ' . $exception->getMessage());
        return false;
    }
}

function auth_email_code(PDO $pdo, int $userId, string $email, string $displayName): bool
{
    $now = new DateTimeImmutable('now');
    $code = (string) random_int(100000, 999999);
    $expires = $now->modify('+10 minutes')->format('Y-m-d H:i:s');

    $pdo->prepare(
        'UPDATE email_verification_codes
         SET consumed_at = NOW()
         WHERE user_id = ? AND consumed_at IS NULL'
    )->execute([$userId]);

    $pdo->prepare(
        'INSERT INTO email_verification_codes (user_id, code_hash, expires_at)
         VALUES (?, ?, ?)'
    )->execute([$userId, hash('sha256', $code), $expires]);

    $safeName = e($displayName);
    $html = '<div style="font-family:Arial,sans-serif;color:#27352b;max-width:520px;margin:auto;padding:28px;background:#fff9ef;border-radius:12px">'
        . '<h1 style="color:#526b59">Welcome to Summerly!</h1>'
        . '<p>Hi ' . $safeName . ', use this six-digit code to verify your email address:</p>'
        . '<div style="font-size:32px;font-weight:bold;letter-spacing:9px;padding:18px;background:#f5c6a5;text-align:center;border-radius:8px">' . e($code) . '</div>'
        . '<p>This code expires in 10 minutes. If you did not create a Summerly account, you can ignore this email.</p></div>';

    return auth_send_email($email, $displayName, 'Verify your Summerly email', $html,
        "Hi {$displayName}, your Summerly verification code is {$code}. It expires in 10 minutes.");
}

function auth_page_start(string $title): void
{
    $flash = auth_take_flash();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="theme-color" content="#fff9ef">
        <title><?= e($title) ?> | Summerly</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/style.css">
        <link rel="stylesheet" href="assets/css/auth.css">
    </head>
    <body class="auth-body">
    <header class="auth-header">
        <a class="brand" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a>
        <a class="auth-home-link" href="index.php">Back to home</a>
    </header>
    <main class="auth-main">
        <section class="auth-card">
            <div class="auth-sun">✳</div>
            <?php if ($flash): ?>
                <div class="auth-alert <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
            <?php endif; ?>
    <?php
}

function auth_page_end(): void
{
    ?>
        </section>
    </main>
    <footer class="auth-footer">© <?= date('Y') ?> Summerly · Made for sunny minds.</footer>
    </body>
    </html>
    <?php
}
