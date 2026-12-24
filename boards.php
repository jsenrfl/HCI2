<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session token expired. Please refresh and try again.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $private = isset($_POST['is_private']) ? 1 : 0;

        if ($name === '' || mb_strlen($name) > 100) {
            $errors[] = 'Board names must be between 1 and 100 characters.';
        } elseif (mb_strlen($description) > 255) {
            $errors[] = 'Descriptions must be 255 characters or fewer.';
        } else {
            try {
                $insert = $pdo->prepare('INSERT INTO boards (user_id, name, description, is_private) VALUES (?, ?, ?, ?)');
                $insert->execute([(int) $_SESSION['user_id'], $name, $description ?: null, $private]);
                redirect('boards.php?created=1');
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') $errors[] = 'You already have a board with that name.';
                else {
                    error_log('Summerly board creation failed: ' . $exception->getMessage());
                    $errors[] = 'The board could not be created. Please try again.';
                }
            }
        }
    }
}

$boardsStmt = $pdo->prepare(
    'SELECT b.id, b.name, b.description, b.is_private, b.created_at, COUNT(bp.post_id) AS post_count
     FROM boards b LEFT JOIN board_posts bp ON bp.board_id = b.id
     WHERE b.user_id = ? GROUP BY b.id ORDER BY b.updated_at DESC'
);
$boardsStmt->execute([(int) $_SESSION['user_id']]);
$boards = $boardsStmt->fetchAll();

$selectedBoard = filter_input(INPUT_GET, 'board', FILTER_VALIDATE_INT) ?: 0;
$posts = [];
if ($selectedBoard) {
    $savedStmt = $pdo->prepare(
        'SELECT p.id, p.title, p.image_path, p.description, u.username, u.display_name
         FROM board_posts bp JOIN boards b ON b.id = bp.board_id
         JOIN posts p ON p.id = bp.post_id JOIN users u ON u.id = p.user_id
         WHERE b.id = ? AND b.user_id = ? AND p.deleted_at IS NULL AND p.status = "published"
         ORDER BY bp.added_at DESC'
    );
    $savedStmt->execute([$selectedBoard, (int) $_SESSION['user_id']]);
    $posts = $savedStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>My boards | Summerly</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/posts.css"></head>
<body>
<header class="site-header"><a class="brand" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><nav class="main-navigation"><a class="nav-link" href="index.php">Discover</a><a class="nav-link active" href="boards.php">My boards</a><a class="nav-link" href="create-post.php">Create post</a></nav><div class="header-actions"><a class="login-link" href="index.php">Feed</a></div></header>
<main class="boards-wrap">
<div class="editor-heading"><span class="eyebrow">YOUR LITTLE COLLECTIONS</span><h1>My <em>boards.</em></h1><p>Keep your favorite ideas together, all in one place.</p></div>
<?php if (isset($_GET['created'])): ?><p class="success-message">Your board has been created.</p><?php endif; ?>
<?php foreach ($errors as $error): ?><p class="form-error"><?= e($error) ?></p><?php endforeach; ?>
<form class="board-create-form" method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>New board name<input name="name" maxlength="100" placeholder="e.g. Dream home ideas" required></label><label>Description<input name="description" maxlength="255" placeholder="What is this collection about?"></label><label class="privacy-check"><input type="checkbox" name="is_private" checked> Private board</label><button class="button button-dark" type="submit">Create board +</button></form>
<div class="board-list">
<?php foreach ($boards as $board): ?><a class="board-tile" href="boards.php?board=<?= (int) $board['id'] ?>"><span class="board-symbol">✳</span><strong><?= e($board['name']) ?></strong><small><?= (int) $board['post_count'] ?> saved <?= (int) $board['post_count'] === 1 ? 'idea' : 'ideas' ?> · <?= $board['is_private'] ? 'Private' : 'Public' ?></small><?php if ($board['description']): ?><p><?= e($board['description']) ?></p><?php endif; ?></a><?php endforeach; ?>
<?php if (!$boards): ?><p class="empty-state">You haven't created any boards yet. Create one above or save a post from the discovery feed.</p><?php endif; ?>
</div>
<?php if ($selectedBoard): ?><section class="saved-board-posts"><h2>Saved ideas</h2><div class="masonry-grid"><?php foreach ($posts as $post): ?><article class="idea-card"><a href="view-post.php?id=<?= (int) $post['id'] ?>"><div class="idea-image"><img src="<?= e($post['image_path']) ?>" alt="<?= e($post['title']) ?>" loading="lazy"></div><div class="idea-meta"><div><h3><?= e($post['title']) ?></h3><span class="idea-category">BY <?= e($post['display_name']) ?></span></div></div></a></article><?php endforeach; ?></div><?php if (!$posts): ?><p class="empty-state">This board is empty. Save ideas from the discovery feed.</p><?php endif; ?></section><?php endif; ?>
</main></body></html>
