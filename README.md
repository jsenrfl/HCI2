# Summerly

Summerly is a Pinterest-inspired platform for discovering, collecting, and sharing visual inspiration.

## Technology

- PHP
- MySQL / MariaDB
- PDO for database access
- PHPMailer (already included through Composer)
- HTML, CSS, and JavaScript
- XAMPP for local development

## Requirements

- XAMPP with Apache, MySQL, and PHP 8.1 or newer
- Composer
- Git

## Local setup

1. Clone or download this repository into your XAMPP `htdocs` directory.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin`.
4. Select **Import**, choose `database/summerly.sql`, and import the file. It creates the `summerly_db` database and its tables.
5. Copy `.env.example` to a new file named `.env` in the project root.
6. Update the database settings in `.env` if your local MySQL username, password, host, or port differs from the example.
7. Install PHP dependencies from the project root:

   ```bash
   composer install
   ```

8. Visit the project URL in your browser. Use the URL that matches the folder name inside XAMPP's `htdocs` directory. For the current local setup, the folder is `myproject`, so use `http://localhost/myproject/` and keep `APP_URL=http://localhost/myproject` in your local `.env` file.

## Database connection

Include `includes/bootstrap.php` at the beginning of a PHP page that needs the application session and database connection. It provides:

- `$pdo` — a PDO connection to the Summerly database.
- `$appConfig` — the application settings array.

Example:

```php
<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';

$stmt = $pdo->query('SELECT name FROM categories ORDER BY name');
$categories = $stmt->fetchAll();
```

For PHP files inside subfolders, adjust the relative path to the includes directory.

## Project structure

```text
HCI2/
├── assets/
│   ├── css/
│   │   ├── style.css
│   │   ├── auth.css
│   │   ├── posts.css
│   │   └── social.css
│   └── js/
│       └── app.js
├── config/
│   ├── app.php
│   ├── database.php
│   └── env.php
├── database/
│   └── summerly.sql
├── includes/
│   ├── auth.php
│   ├── bootstrap.php
│   ├── functions.php
│   └── posts.php
├── uploads/
│   ├── avatars/
│   └── posts/
├── .env.example
├── .gitignore
├── composer.json
├── composer.lock
├── boards.php
├── connections.php
├── edit-profile.php
├── follow.php
├── following.php
├── profile.php
├── create-post.php
├── delete-post.php
├── edit-post.php
├── forgot-password.php
├── index.php
├── login.php
├── logout.php
├── register.php
├── reset-password.php
├── save-post.php
├── verify-email.php
├── view-post.php
└── README.md
```

## Security notes

- Never commit your real `.env` file, SMTP credentials, or database passwords.
- Passwords must be stored with PHP's `password_hash()` and checked with `password_verify()`.
- Use PDO prepared statements for values supplied by users.
- Escape output with the `e()` helper.
- Validate uploaded image type, size, and content on the server before saving it.
- Verification and password-reset codes should be stored as hashes and expire.
- The upload directory blocks PHP script execution. Keep uploaded files limited to approved image formats.

## Phase 3: Authentication setup

1. Pull the latest project files from GitHub.
2. From the project root, run `composer install` so PHPMailer is available in `vendor/`.
3. Copy `.env.example` to `.env` if you have not already done so.
4. Keep your existing root `config.php` with its SMTP array settings. It must stay local and must not be committed to GitHub.
5. For Gmail, use an app password where required by Google; do not use your normal Google account password.
6. Make sure the `summerly_db` database from Phase 1 has been imported. Do not re-import `database/summerly.sql` into a database that already contains data because the script drops and recreates its tables.
7. Open `http://localhost/HCI2/register.php` to create a test account.

The mailer reads `smtp_host`, `smtp_username`, `smtp_password`, `smtp_port`, `sender_email`, and `sender_name` from the array returned by your root `config.php`. Email delivery also requires the PHPMailer Composer dependency. If sending fails, check the PHP/Apache error log and your SMTP settings.


## Phase 5: Social functionality

Phase 5 adds the community layer to Summerly:

- Public user profiles with profile photos, display names, usernames, bios, websites, and published posts.
- Profile editing with server-validated JPG, PNG, and WebP avatar uploads (2 MB maximum).
- Follow and unfollow actions protected by CSRF validation.
- Followers and following lists with follow controls.
- A personalized Following feed showing recent public posts from followed accounts.
- In-app notifications when someone follows an account.

### Testing Phase 5

1. Pull the latest files from GitHub.
2. Log in with two verified test accounts.
3. Open one account's profile from a post author link and follow that account.
4. Confirm the follower count changes and a follow notification record is created.
5. Open the Followers and Following lists and verify the accounts shown.
6. Publish a post from the followed account and check that it appears on the other account's Following feed.
7. Edit the profile photo, display name, bio, and website; confirm the profile updates.
8. Test unfollowing and confirm the Following feed no longer shows new posts from that account.

The existing database already contains the users profile fields and follows relationship table required for this phase. No database re-import or schema change is required.


## Phase 6: Messaging and notifications

Phase 6 adds one-to-one private conversations, an inbox, message history, unread indicators, read status, in-app message notifications, and email alerts sent through the existing PHPMailer configuration. No new database tables are required.

### Testing Phase 6

1. Log in with two verified test accounts.
2. Open the other account's profile and select **Message**.
3. Send a message and verify that it appears in the recipient's inbox.
4. Reply from the second account and confirm the conversation history is visible to both accounts.
5. Open Notifications and verify the message notification appears.
6. Check the recipient email inbox for the new-message email.

## Phase 7: Admin dashboard and moderation

Phase 7 adds an administrator-only dashboard at `admin.php` with user statistics, post statistics, report queue, user suspension/reactivation, and post hiding/restoration. Logged-in users can submit reports on other users' profiles and posts. All management actions use POST requests and CSRF validation. Admin authorization is checked against the database on every dashboard request.

### Enable the first administrator

The database already includes a `role` field on the `users` table. After creating and verifying the account that should be the administrator, open phpMyAdmin, select `summerly_db`, open the SQL tab, and run the following statement after replacing the email with that account's verified email:

```sql
UPDATE users
SET role = 'admin'
WHERE email = 'your-verified-admin-email@example.com'
  AND email_verified_at IS NOT NULL;
```

Log out and log back in so the admin navigation link appears. Do not make every account an administrator.

### Testing Phase 7

1. Promote one verified account using the SQL statement above.
2. Log out and log in again with that account.
3. Open **Admin** from the navigation and confirm the dashboard loads.
4. Log in with a normal account and try opening `admin.php`; access should be denied.
5. Submit a report on another user's post or profile and confirm it appears in the report queue.
6. Review, dismiss, or action the report.
7. Suspend a test user and confirm the user cannot log in; reactivate the account from the dashboard.
8. Hide a test post and confirm it disappears from public discovery; restore it and confirm it appears again.

No database re-import or schema migration is required for Phase 7. The existing `users.role`, `users.account_status`, `posts.status`, and `reports` fields support the dashboard.

## Phase 8: Final testing and deployment preparation

Use [TESTING.md](TESTING.md) as the final quality-assurance checklist. It covers authentication, discovery and posts, boards, social features, messaging, notifications, administration, security, responsive layouts, and deployment preparation.

Before public deployment, configure HTTPS, set `APP_ENV=production` and `APP_DEBUG=false`, use a dedicated database account instead of MySQL root, and keep all credentials outside Git. Back up the database and uploaded files before making updates.

The root `.htaccess` blocks direct web requests for local `.env` and `config.php` files and denies access to Git metadata when Apache's rewrite module is enabled. Keep the server configured to honor `.htaccess` rules. This is an additional safeguard, not a replacement for keeping secrets out of the public web root.
