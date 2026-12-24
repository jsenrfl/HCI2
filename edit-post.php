<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/posts.php';

require_login();

$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$stmt = $pdo->prepare('SELECT * FROM posts WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([$postId, (int) $_SESSION['user_id']]);
$post = $stmt->fetch();
if (!$post) {
    http_response_code(404);
    exit('Post not found.');
}

$tagStmt = $pdo->prepare('SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ", ") FROM post_tags pt JOIN tags t ON t.id = pt.tag_id WHERE pt.post_id = ?');
$tagStmt->execute([$postId]);
$currentTags = (string) ($tagStmt->fetchColumn() ?: '');
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session token expired. Please refresh and try again.';
    }

    $title = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $tags = trim((string) ($_POST['tags'] ?? ''));
    $visibility = ($_POST['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
    $destination = trim((string) ($_POST['destination_url'] ?? ''));

    if ($title === '' || mb_strlen($title) > 150) $errors[] = 'Please enter a title between 1 and 150 characters.';
    if (mb_strlen($description) > 5000) $errors[] = 'The description must be 5,000 characters or fewer.';
    if ($destination !== '' && !filter_var($destination, FILTER_VALIDATE_URL)) $errors[] = 'Please enter a valid destination URL, including https://.';

    $newImage = null;
    if (!$errors) {
        try {
            if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $newImage = store_post_image($_FILES['image']);
            }

            $pdo->beginTransaction();
            $update = $pdo->prepare(
                'UPDATE posts SET category_id = ?, title = ?, description = ?, image_path = ?, destination_url = ?, visibility = ? WHERE id = ? AND user_id = ?'
            );
            $update->execute([
                $categoryId > 0 ? $categoryId : null,
                $title,
                $description !== '' ? $description : null,
                $newImage ?: $post['image_path'],
                $destination !== '' ? $destination : null,
                $visibility,
                $postId,
                (int) $_SESSION['user_id'],
            ]);
            sync_post_tags($pdo, $postId, $tags);
            $pdo->commit();

            if ($newImage) delete_post_image($post['image_path']);
            redirect('view-post.php?id=' . $postId . '&updated=1');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($newImage) delete_post_image($newImage);
            $errors[] = $exception instanceof RuntimeException ? $exception->getMessage() : 'The post could not be updated.';
            if (!$exception instanceof RuntimeException) error_log('Summerly post update failed: ' . $exception->getMessage());
        }
    }
}

function edit_value(string $key, mixed $fallback = ''): string {
    return e((string) ($_POST[$key] ?? $fallback));
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Edit post | Summerly"><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/posts.css"></head>
<body>
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><nav class="main-navigation"><a class="nav-link" href="index.php">Discover</a><a class="nav-link" href="boards.php">My boards</a></nav></header>
<main class="editor-wrap">
<div class="editor-heading"><span class="eyebrow">MAKE IT JUST RIGHT</span><h1>Edit your <em>post.</em></h1></div>
<form class="post-form" method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<?php foreach ($errors as $error): ?><p class="form-error"><?= e($error) ?></p><?php endforeach; ?>
<img class="current-post-image" src="<?= e($post['image_path']) ?>" alt="Current post image">
<label class="upload-zone" for="image"><strong>Replace image (optional)</strong><small>JPG, PNG, or WebP · Up to 5 MB</small><input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
<div class="form-grid">
<label>Title<input name="title" maxlength="150" required value="<?= edit_value('title', $post['title']) ?>"></label>
<label>Category<select name="category_id"><option value="0">No category</option><?php foreach ($categories as $category): $selected = (int) ($_POST['category_id'] ?? $post['category_id']) === (int) $category['id']; ?><option value="<?= (int) $category['id'] ?>" <?= $selected ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
<label class="form-wide">Description<textarea name="description" rows="5" maxlength="5000"><?= edit_value('description', $post['description']) ?></textarea></label>
<label class="form-wide">Tags<input name="tags" value="<?= edit_value('tags', $currentTags) ?>" maxlength="500" placeholder="Separate tags with commas"></label>
<label class="form-wide">Link<input type="url" name="destination_url" value="<?= edit_value('destination_url', $post['destination_url']) ?>"></label>
<label>Visibility<select name="visibility"><option value="public" <?= ($_POST['visibility'] ?? $post['visibility']) === 'public' ? 'selected' : '' ?>>Public</option><option value="private" <?= ($_POST['visibility'] ?? $post['visibility']) === 'private' ? 'selected' : '' ?>>Private</option></select></label>
</div>
<div class="form-actions"><a class="button button-outline" href="view-post.php?id=<?= $postId ?>">Cancel</a><button class="button button-dark" type="submit">Save changes ↗</button></div>
</form></main></body></html>
