<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/posts.php';

require_login();

$errors = [];
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session token expired. Please refresh and try again.';
    }

    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $tags = trim((string) ($_POST['tags'] ?? ''));
    $visibility = ($_POST['visibility'] ?? 'public') === 'private' ? 'private' : 'public';

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Please enter a title between 1 and 150 characters.';
    }
    if (mb_strlen($description) > 5000) {
        $errors[] = 'The description must be 5,000 characters or fewer.';
    }
    if ($categoryId > 0) {
        $checkCategory = $pdo->prepare('SELECT id FROM categories WHERE id = ?');
        $checkCategory->execute([$categoryId]);
        if (!$checkCategory->fetchColumn()) {
            $errors[] = 'Please choose a valid category.';
        }
    } else {
        $categoryId = 0;
    }

    $imagePath = null;
    if (!$errors) {
        try {
            $imagePath = store_post_image($_FILES['image'] ?? []);
            $pdo->beginTransaction();

            $insert = $pdo->prepare(
                'INSERT INTO posts (user_id, category_id, title, description, image_path, destination_url, visibility, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, "published")'
            );
            $destination = trim((string) ($_POST['destination_url'] ?? ''));
            if ($destination !== '' && !filter_var($destination, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Please enter a valid destination URL, including https://.');
            }
            $insert->execute([
                (int) $_SESSION['user_id'],
                $categoryId ?: null,
                $title,
                $description !== '' ? $description : null,
                $imagePath,
                $destination !== '' ? $destination : null,
                $visibility,
            ]);

            sync_post_tags($pdo, (int) $pdo->lastInsertId(), $tags);
            $pdo->commit();
            redirect('index.php?posted=1');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($imagePath) {
                delete_post_image($imagePath);
            }
            $errors[] = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Your post could not be published. Please try again.';
            if (!$exception instanceof RuntimeException) {
                error_log('Summerly post creation failed: ' . $exception->getMessage());
            }
        }
    }
}

$pageTitle = 'Create a post';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Summerly</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/posts.css">
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a>
    <nav class="main-navigation"><a class="nav-link" href="index.php">Discover</a><a class="nav-link" href="boards.php">My boards</a></nav>
    <div class="header-actions"><a class="login-link" href="index.php">Back to feed</a></div>
</header>
<main class="editor-wrap">
    <div class="editor-heading"><span class="eyebrow">SHARE A LITTLE INSPIRATION</span><h1>Create a <em>post.</em></h1><p>Collect a moment, an idea, or something worth sharing.</p></div>
    <form class="post-form" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php foreach ($errors as $error): ?><p class="form-error"><?= e($error) ?></p><?php endforeach; ?>
        <label class="upload-zone" for="image"><span class="upload-icon">＋</span><strong>Choose an image</strong><small>JPG, PNG, or WebP · Up to 5 MB</small><input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required></label>
        <div class="form-grid">
            <label>Title<input type="text" name="title" maxlength="150" value="<?= e($_POST['title'] ?? '') ?>" placeholder="Give your post a title" required></label>
            <label>Category<select name="category_id"><option value="0">Choose a category</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) ($_POST['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
            <label class="form-wide">Description<textarea name="description" rows="5" maxlength="5000" placeholder="Tell everyone what makes this special..."><?= e($_POST['description'] ?? '') ?></textarea></label>
            <label class="form-wide">Tags <small>(separate with commas, up to 10)</small><input type="text" name="tags" maxlength="500" value="<?= e($_POST['tags'] ?? '') ?>" placeholder="summer, aesthetic, inspiration"></label>
            <label class="form-wide">Link (optional)<input type="url" name="destination_url" value="<?= e($_POST['destination_url'] ?? '') ?>" placeholder="https://example.com"></label>
            <label>Visibility<select name="visibility"><option value="public">Public — show in discovery</option><option value="private" <?= ($_POST['visibility'] ?? '') === 'private' ? 'selected' : '' ?>>Private — only me</option></select></label>
        </div>
        <div class="form-actions"><a class="button button-outline" href="index.php">Cancel</a><button class="button button-dark" type="submit">Publish post ↗</button></div>
    </form>
</main>
<script>
const imageInput = document.querySelector('#image');
imageInput?.addEventListener('change', () => {
    const file = imageInput.files?.[0];
    const label = imageInput.closest('.upload-zone');
    if (file && label) label.querySelector('strong').textContent = file.name;
});
</script>
</body>
</html>
