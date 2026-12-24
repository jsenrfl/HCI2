<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/functions.php';

$isLoggedIn = is_logged_in();
$userId = $isLoggedIn ? (int) $_SESSION['user_id'] : 0;
$search = trim((string) ($_GET['q'] ?? ''));
$categorySlug = trim((string) ($_GET['category'] ?? ''));

$categories = $pdo->query('SELECT id, name, slug FROM categories ORDER BY name')->fetchAll();
$where = ['p.status = "published"', 'p.deleted_at IS NULL', '(p.visibility = "public" OR p.user_id = ?)'];
$params = [$userId];

if ($categorySlug !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $categorySlug;
}
if ($search !== '') {
    $where[] = '(p.title LIKE ? OR p.description LIKE ? OR u.username LIKE ? OR u.display_name LIKE ? OR EXISTS (
        SELECT 1 FROM post_tags search_pt JOIN tags search_t ON search_t.id = search_pt.tag_id
        WHERE search_pt.post_id = p.id AND search_t.name LIKE ?
    ))';
    $term = '%' . $search . '%';
    array_push($params, $term, $term, $term, $term, $term);
}

$sql = 'SELECT p.id, p.user_id, p.title, p.description, p.image_path, p.created_at,
               u.username, u.display_name, c.name AS category_name, c.slug AS category_slug,
               EXISTS(
                   SELECT 1 FROM board_posts bp JOIN boards b ON b.id = bp.board_id
                   WHERE bp.post_id = p.id AND b.user_id = ?
               ) AS is_saved
        FROM posts p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY p.created_at DESC
        LIMIT 60';

$feedParams = [$userId, ...$params];
$feedStmt = $pdo->prepare($sql);
$feedStmt->execute($feedParams);
$posts = $feedStmt->fetchAll();

$people = [];
if ($search !== '') {
    $peopleStmt = $pdo->prepare(
        'SELECT u.id, u.username, u.display_name, u.bio, u.avatar_path,
                EXISTS(SELECT 1 FROM follows f WHERE f.follower_id = ? AND f.followed_id = u.id) AS is_following
         FROM users u
         WHERE u.account_status = "active"
           AND (u.username LIKE ? OR u.display_name LIKE ?)
         ORDER BY
           CASE WHEN u.username = ? THEN 0 WHEN u.display_name = ? THEN 1 ELSE 2 END,
           u.display_name ASC
         LIMIT 12'
    );
    $term = '%' . $search . '%';
    $peopleStmt->execute([$userId, $term, $term, $search, $search]);
    $people = $peopleStmt->fetchAll();
}

$pageTitle = 'Discover ideas for your sunny side';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#fff9ef">
    <meta name="description" content="Summerly is a place to collect inspiration, discover ideas, and share your world.">
    <title><?= e($pageTitle) ?> | Summerly</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/posts.css">
</head>
<body>
<?php $activeNav = 'discover'; require __DIR__ . '/includes/navigation.php'; ?>

<main>
    <section class="hero" id="discover">
        <div class="hero-copy">
            <span class="eyebrow"><span class="eyebrow-sun">✳</span> A little inspiration goes a long way</span>
            <h1>Find your kind<br>of <em>sunshine.</em></h1>
            <p>A place to collect inspiration, discover ideas, and share your world. Whatever you're dreaming up, let it start here.</p>
            <a class="button button-dark" href="#inspiration">Explore inspiration <span aria-hidden="true">↗</span></a>
            <div class="hero-note"><span class="note-avatars"><i>✿</i><i>☼</i><i>✳</i></span><span>Good ideas grow better together.</span></div>
        </div>
        <div class="hero-art" aria-label="Summer inspired collage">
            <div class="hero-photo hero-photo-main"><img src="https://images.unsplash.com/photo-1470252649378-9c29740c9fa8?auto=format&fit=crop&w=1000&q=85" alt="Warm golden sunlight over a field"></div>
            <div class="hero-photo hero-photo-small"><img src="https://images.unsplash.com/photo-1490750967868-88aa4486c946?auto=format&fit=crop&w=600&q=85" alt="Soft colorful flowers"></div>
            <div class="hero-sticker sticker-sun">☼</div><div class="hero-sticker sticker-note">collect<br>little joys <span>♡</span></div><div class="hero-doodle" aria-hidden="true">〰</div>
        </div>
    </section>

    <section class="inspiration-section" id="inspiration">
        <div class="section-heading">
            <div><span class="eyebrow">YOUR DAILY DOSE OF IDEAS</span><h2>Made for your <em>mood.</em></h2></div>
            <p>Save the things you love.<br>Come back whenever you need a spark.</p>
        </div>
        <?php if (isset($_GET['posted'])): ?><p class="success-message">Your post is now live. Thanks for sharing!</p><?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?><p class="success-message">Your post has been removed.</p><?php endif; ?>
        <form class="discovery-toolbar discovery-form" method="get" action="index.php">
            <div class="category-list" role="group" aria-label="Filter posts by category">
                <a class="category-chip <?= $categorySlug === '' ? 'active' : '' ?>" href="index.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>">For you</a>
                <?php foreach ($categories as $category): ?>
                    <a class="category-chip <?= $categorySlug === $category['slug'] ? 'active' : '' ?>" href="index.php?category=<?= urlencode($category['slug']) ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"><?= e($category['name']) ?></a>
                <?php endforeach; ?>
            </div>
            <label class="feed-search"><span aria-hidden="true">⌕</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search ideas or people..." aria-label="Search posts and people"><button type="submit">Search</button></label>
            <?php if ($categorySlug !== ''): ?><input type="hidden" name="category" value="<?= e($categorySlug) ?>"><?php endif; ?>
        </form>

        <?php if ($search !== ''): ?>
            <section class="search-people-section" aria-labelledby="people-results-heading">
                <div class="search-results-heading">
                    <div>
                        <span class="eyebrow">FIND YOUR PEOPLE</span>
                        <h2 id="people-results-heading">People <em>you may know.</em></h2>
                    </div>
                    <span class="search-result-count"><?= count($people) ?> <?= count($people) === 1 ? 'person' : 'people' ?></span>
                </div>
                <?php if ($people): ?>
                    <div class="search-people-grid">
                        <?php foreach ($people as $person): ?>
                            <article class="search-person-card">
                                <a class="search-person-profile" href="profile.php?username=<?= urlencode($person['username']) ?>">
                                    <span class="search-person-avatar">
                                        <?php if (!empty($person['avatar_path'])): ?>
                                            <img src="<?= e($person['avatar_path']) ?>" alt="">
                                        <?php else: ?>
                                            <?= e(mb_strtoupper(mb_substr($person['display_name'], 0, 1))) ?>
                                        <?php endif; ?>
                                    </span>
                                    <span class="search-person-info">
                                        <strong><?= e($person['display_name']) ?></strong>
                                        <small>@<?= e($person['username']) ?></small>
                                        <?php if (!empty($person['bio'])): ?><span class="search-person-bio"><?= e($person['bio']) ?></span><?php endif; ?>
                                    </span>
                                    <span class="search-person-arrow" aria-hidden="true">↗</span>
                                </a>
                                <?php if ($isLoggedIn && (int) $person['id'] !== $userId): ?>
                                    <form class="search-person-follow" action="follow.php" method="post">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int) $person['id'] ?>">
                                        <input type="hidden" name="return_to" value="<?= e('index.php?' . http_build_query($_GET)) ?>">
                                        <button class="button <?= $person['is_following'] ? 'button-outline' : 'button-coral' ?>" type="submit" name="action" value="<?= $person['is_following'] ? 'unfollow' : 'follow' ?>"><?= $person['is_following'] ? 'Following ✓' : 'Follow +' ?></button>
                                    </form>
                                <?php elseif ($isLoggedIn): ?>
                                    <span class="search-person-you">You</span>
                                <?php else: ?>
                                    <a class="search-person-follow-link" href="login.php">Log in to follow</a>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="search-people-empty">No people matched “<?= e($search) ?>”. Try another name or username.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <div class="search-results-heading post-results-heading">
            <div>
                <span class="eyebrow">IDEAS TO EXPLORE</span>
                <h2>Posts <em>for you.</em></h2>
            </div>
            <?php if ($search !== ''): ?><span class="search-result-count"><?= count($posts) ?> <?= count($posts) === 1 ? 'post' : 'posts' ?></span><?php endif; ?>
        </div>
        <div class="masonry-grid" id="idea-grid">
            <?php foreach ($posts as $post): ?>
                <article class="idea-card">
                    <div class="idea-image <?= (strlen((string) $post['title']) % 3 === 0) ? 'image-tall' : '' ?>">
                        <a href="view-post.php?id=<?= (int) $post['id'] ?>"><img src="<?= e($post['image_path']) ?>" alt="<?= e($post['title']) ?>" loading="lazy"></a>
                        <?php if ($isLoggedIn && (int) $post['user_id'] !== $userId): ?>
                            <form class="feed-save-form" action="save-post.php" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                                <input type="hidden" name="return_to" value="<?= e('index.php?' . http_build_query($_GET)) ?>">
                                <button class="save-button" type="submit" name="action" value="<?= $post['is_saved'] ? 'unsave' : 'save' ?>" aria-label="<?= $post['is_saved'] ? 'Remove saved post' : 'Save post' ?>"><?= $post['is_saved'] ? '♥' : '♡' ?></button>
                            </form>
                        <?php elseif (!$isLoggedIn): ?><a class="save-button save-link" href="login.php" aria-label="Log in to save">♡</a><?php endif; ?>
                    </div>
                    <div class="idea-meta"><div><span class="idea-category"><?= e(strtoupper($post['category_name'] ?: 'INSPIRATION')) ?></span><h3><a href="view-post.php?id=<?= (int) $post['id'] ?>"><?= e($post['title']) ?></a></h3><span class="post-card-author">by <a href="profile.php?username=<?= urlencode($post['username']) ?>"><?= e($post['display_name']) ?></a></span></div><a class="idea-more" href="view-post.php?id=<?= (int) $post['id'] ?>" aria-label="View post">↗</a></div>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (!$posts): ?><p class="empty-state"><?= $search !== '' || $categorySlug !== '' ? 'No posts matched your search. Try another keyword or category.' : 'There are no posts here yet. Be the first to share a little inspiration!' ?></p><?php endif; ?>
        <?php if ($isLoggedIn): ?><div class="feed-create-cta"><span>Have something inspiring to share?</span><a class="button button-dark" href="create-post.php">Create a post ↗</a></div><?php endif; ?>
    </section>
    <section class="join-banner"><div class="join-sun" aria-hidden="true">☼</div><div><span class="eyebrow">A LITTLE SPACE FOR BIG IDEAS</span><h2>Your next favorite thing<br>is waiting to be found.</h2></div><a class="button button-light" href="<?= $isLoggedIn ? 'create-post.php' : 'register.php' ?>"><?= $isLoggedIn ? 'Share an idea' : 'Make it yours' ?> <span aria-hidden="true">↗</span></a></section>
</main>
<footer class="site-footer"><a class="brand brand-footer" href="index.php"><span class="brand-mark">☼</span><span>summerly</span></a><p>A place to collect inspiration, discover ideas, and share your world.</p><span class="footer-copy">© 2026 Summerly. Made for sunny minds.</span></footer>
<script src="assets/js/app.js"></script>
</body>
</html>
