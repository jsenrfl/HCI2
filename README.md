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

8. Visit the project URL in your browser. With the default example URL and a folder named `HCI2`, use `http://localhost/HCI2`.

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
├── assets/\n│   ├── css/\n│   │   └── style.css\n│   └── js/\n│       └── app.js\n├── config/
│   ├── app.php
│   ├── database.php
│   └── env.php
├── database/
│   └── summerly.sql
├── includes/
│   ├── bootstrap.php
│   └── functions.php
├── uploads/
│   ├── avatars/
│   └── posts/
├── .env.example
├── .gitignore
├── composer.json
├── composer.lock
├── index.php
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

## Current phase

Phase 1 establishes the database schema, configuration, shared bootstrap, and reusable helpers. Feature pages and workflows will be implemented in later phases.
