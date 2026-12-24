# Summerly — Final Testing and Deployment Checklist

Use this checklist after pulling the latest `main` branch. Test with at least two verified accounts: one regular user and one administrator.

## 1. Before testing

- [ ] Start Apache and MySQL in XAMPP.
- [ ] Confirm the `summerly_db` database is available in phpMyAdmin.
- [ ] Confirm the local `.env` file has the correct database settings and local `APP_URL`.
- [ ] Confirm the root `config.php` contains working SMTP settings. Keep this file local; never commit it.
- [ ] Run `composer install` if the `vendor/` directory is missing.
- [ ] Confirm `uploads/posts` and `uploads/avatars` are writable by the Apache/PHP process.
- [ ] Do not re-import `database/summerly.sql` into a database that already contains data; the SQL setup script recreates tables.

## 2. Authentication

- [ ] Register a new account with valid information.
- [ ] Confirm the six-digit verification email arrives.
- [ ] Verify the account with a correct code.
- [ ] Confirm an incorrect code is rejected and attempts are limited.
- [ ] Confirm an expired code cannot be used.
- [ ] Log in with correct credentials.
- [ ] Confirm incorrect credentials are rejected.
- [ ] Confirm an unverified or suspended account cannot log in.
- [ ] Log out and confirm protected pages require login.
- [ ] Request a password reset, use the email link, and log in with the new password.
- [ ] Confirm an expired or already-used reset link is rejected.

## 3. Discovery, posts, and boards

- [ ] Open the discovery page and confirm posts and categories load.
- [ ] Search by post title, description, tag, and keyword.
- [ ] Search by username and display name; confirm matching people appear.
- [ ] Open a post and its creator's profile.
- [ ] Create a post with a valid image and required details.
- [ ] Confirm the uploaded image displays after saving.
- [ ] Confirm unsupported files and oversized images are rejected.
- [ ] Edit a post and confirm the changes are saved.
- [ ] Delete a test post and confirm it is no longer publicly visible.
- [ ] Save and unsave a post.
- [ ] Create a board and save a post to it.
- [ ] Confirm private posts are not visible to other users.

## 4. Social features

- [ ] Use two accounts to follow and unfollow each other.
- [ ] Confirm follower and following counts update.
- [ ] Open the followers and following lists.
- [ ] Confirm the Following feed shows posts from followed accounts.
- [ ] Edit a profile's display name, bio, website, and avatar.
- [ ] Confirm invalid or oversized avatar uploads are rejected.
- [ ] Confirm a follow notification appears for the followed account.

## 5. Messages and notifications

- [ ] Open another user's profile and start a conversation.
- [ ] Send messages from both accounts.
- [ ] Confirm only conversation participants can open the conversation.
- [ ] Confirm message history appears in the correct order.
- [ ] Confirm unread counts and read indicators update.
- [ ] Confirm an in-app notification appears for a new message.
- [ ] Confirm the email notification arrives when SMTP is configured.
- [ ] Mark one notification as read and mark all notifications as read.

## 6. Administration and reports

- [ ] Confirm the administrator can open `admin.php`.
- [ ] Confirm a regular user is denied access to `admin.php`.
- [ ] Submit a report on another user's profile and another user's post.
- [ ] Confirm users cannot report themselves or their own posts.
- [ ] Confirm duplicate pending reports are not created.
- [ ] Review, dismiss, and action test reports.
- [ ] Suspend a regular test account and confirm it cannot log in.
- [ ] Reactivate the test account.
- [ ] Hide a test post and confirm it disappears from public discovery.
- [ ] Restore the post and confirm it becomes visible again.
- [ ] Confirm an administrator cannot suspend their own account or another administrator through the dashboard.

## 7. Security and error handling

- [ ] Confirm forms that change data reject missing or invalid CSRF tokens.
- [ ] Confirm user-supplied text displays as text rather than executable HTML.
- [ ] Confirm database operations use prepared statements for user-supplied values.
- [ ] Confirm uploaded files are limited to supported image formats and cannot execute as PHP.
- [ ] Confirm local `.env` and `config.php` files are not downloadable over HTTP.
- [ ] Confirm debug output is disabled before any public deployment.
- [ ] Check the Apache/PHP error log after testing; fix unexpected warnings, notices, and fatal errors.
- [ ] Check the browser console for JavaScript errors.
- [ ] Test the layout at desktop and mobile widths.

## 8. Before public deployment

- [ ] Use HTTPS and set the production application URL.
- [ ] Set `APP_ENV=production` and `APP_DEBUG=false`.
- [ ] Use a dedicated database user with only the permissions the application needs; do not use the MySQL root account.
- [ ] Store database and SMTP credentials outside the public web root where possible.
- [ ] Keep `.env`, `config.php`, `vendor/`, and uploaded user content out of Git.
- [ ] Back up the database and uploaded images before updates.
- [ ] Confirm the hosting environment uses a supported PHP version and required extensions.
- [ ] Confirm SMTP works from the hosting environment.
- [ ] Review the hosting provider's PHP upload limits and writable-directory settings.

## Test record

Record the date, tester, browser/device, test case, result (Pass/Fail), and notes for any failed case. Do not mark a test as passed until it has been performed in the local or target environment.
