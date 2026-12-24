<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$isLoggedIn = is_logged_in();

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
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php" aria-label="Summerly home">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 40 40" role="img"><circle cx="20" cy="20" r="7"></circle><path d="M20 2v6M20 32v6M2 20h6M32 20h6M7.3 7.3l4.2 4.2m17 17 4.2 4.2m0-25.4-4.2 4.2m-17 17-4.2 4.2"></path></svg>
            </span>
            <span>summerly</span>
        </a>
        <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="main-navigation"><span></span><span></span><span></span></button>
        <nav class="main-navigation" id="main-navigation" aria-label="Main navigation">
            <a class="nav-link active" href="#discover">Discover</a>
            <a class="nav-link" href="#categories">Explore</a>
            <a class="nav-link" href="#inspiration">Ideas</a>
        </nav>
        <div class="header-actions">
            <?php if ($isLoggedIn): ?>
                <span class="login-link">Hi, <?= e((string) ($_SESSION['display_name'] ?? $_SESSION['username'] ?? 'there')) ?></span>
                <form action="logout.php" method="post" class="header-logout-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="button button-coral button-small" type="submit">Log out</button>
                </form>
            <?php else: ?>
                <a class="login-link" href="login.php">Log in</a>
                <a class="button button-coral button-small" href="register.php">Sign up</a>
            <?php endif; ?>
        </div>
    </header>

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
                <div class="hero-sticker sticker-sun">☼</div>
                <div class="hero-sticker sticker-note">collect<br>little joys <span>♡</span></div>
                <div class="hero-doodle" aria-hidden="true">〰</div>
            </div>
        </section>

        <section class="inspiration-section" id="inspiration">
            <div class="section-heading">
                <div><span class="eyebrow">YOUR DAILY DOSE OF IDEAS</span><h2>Made for your <em>mood.</em></h2></div>
                <p>Save the things you love.<br>Come back whenever you need a spark.</p>
            </div>
            <div class="discovery-toolbar" id="categories">
                <div class="category-list" role="group" aria-label="Filter inspiration by category">
                    <button class="category-chip active" type="button" data-filter="all">For you</button>
                    <button class="category-chip" type="button" data-filter="interiors">Interiors</button>
                    <button class="category-chip" type="button" data-filter="style">Style</button>
                    <button class="category-chip" type="button" data-filter="food">Food</button>
                    <button class="category-chip" type="button" data-filter="travel">Travel</button>
                    <button class="category-chip" type="button" data-filter="nature">Nature</button>
                </div>
                <label class="feed-search"><span aria-hidden="true">⌕</span><input type="search" id="idea-search" placeholder="Find an idea..." aria-label="Search inspiration cards"></label>
            </div>
            <div class="masonry-grid" id="idea-grid">
                <article class="idea-card" data-category="interiors" data-search="sunny cozy living room neutral home decor">
                    <div class="idea-image image-tall"><img src="https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=800&q=85" alt="Warm and cozy neutral living room" loading="lazy"><button class="save-button" type="button" aria-label="Save cozy living room idea" aria-pressed="false">♡</button></div>
                    <div class="idea-meta"><div><span class="idea-category">INTERIORS</span><h3>A softer kind of Sunday</h3></div><span class="idea-more">↗</span></div>
                </article>
                <article class="idea-card" data-category="nature" data-search="wildflowers flowers garden summer nature">
                    <div class="idea-image"><img src="https://images.unsplash.com/photo-1490750967868-88aa4486c946?auto=format&fit=crop&w=800&q=85" alt="A bouquet of colorful spring flowers" loading="lazy"><button class="save-button" type="button" aria-label="Save flower inspiration" aria-pressed="false">♡</button></div>
                    <div class="idea-meta"><div><span class="idea-category">NATURE</span><h3>Flowers for no reason</h3></div><span class="idea-more">↗</span></div>
                </article>
                <article class="idea-card" data-category="food" data-search="fresh strawberries summer fruit food">
                    <div class="idea-image image-short"><img src="https://images.unsplash.com/photo-1464965911861-746a04b4bca6?auto=format&fit=crop&w=800&q=85" alt="Fresh strawberries in a bowl" loading="lazy"><button class="save-button" type="button" aria-label="Save fresh fruit idea" aria-pressed="false">♡</button></div>
                    <div class="idea-meta"><div><span class="idea-category">FOOD</span><h3>A taste of the sunshine</h3></div><span class="idea-more">↗</span></div>
                </article>
                <article class="idea-card" data-category="travel" data-search="coastal vacation ocean beach travel">
                    <div class="idea-image image-tall"><img src="https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=85" alt="Turquoise ocean and a sunny beach" loading="lazy"><button class="save-button" type="button" aria-label="Save beach destination" aria-pressed="false">♡</button></div>
                    <div class="idea-meta"><div><span class="idea-category">TRAVEL</span><h3>Somewhere by the sea</h3></div><span class="idea-more">↗</span></div>
                </article>
                <article class="idea-card" data-category="style" data-search="summer outfit fashion linen neutral style">
                    <div class="idea-image"><img src="https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=800&q=85" alt="Minimal summer fashion outfit" loading="lazy"><button class="save-button" type="button" aria-label="Save summer style idea" aria-pressed="false">♡</button></div>
                    <div class="idea-meta"><div><span class="idea-category">STYLE</span><h3>Easy days, easy outfits</h3></div><span class="idea-more">↗</span></div>
                </article>
                <article class="idea-card" data-category="interiors" data-search="minimal home interior plants room decor">
                    <div class="idea-image image-short"><img src="https://images.unsplash.com/photo-1616486029423-aaa4789e8c9a?auto=format&fit=crop&w=800&q=85" alt="Thoughtfully styled modern home interior" loading="lazy"><button class="save-button" type="button" aria-label="Save home decor idea" aria-pressed="false">♡</button></div>
                    <div class="idea-meta"><div><span class="idea-category">INTERIORS</span><h3>Make room for calm</h3></div><span class="idea-more">↗</span></div>
                </article>
                <article class="idea-card" data-category="nature" data-search="golden hour sunset landscape field">
                    <div class="idea-image"><img src="https://images.unsplash.com/photo-1470252649378-9c29740c9fa8?auto=format&fit=crop&w=800&q=85" alt="Golden hour across a quiet landscape" loading="lazy"><button class="save-button" type="button" aria-label="Save golden hour inspiration" aria-pressed="false">♡</button></div>
                    <div class="idea-meta"><div><span class="idea-category">NATURE</span><h3>Chasing golden hour</h3></div><span class="idea-more">↗</span></div>
                </article>
                <article class="idea-card" data-category="food" data-search="coffee cafe iced drink summer">
                    <div class="idea-image"><img src="https://images.unsplash.com/photo-1461023058943-07fcbe16d735?auto=format&fit=crop&w=800&q=85" alt="A refreshing iced coffee drink" loading="lazy"><button class="save-button" type="button" aria-label="Save coffee inspiration" aria-pressed="false">♡</button></div>
                    <div class="idea-meta"><div><span class="idea-category">FOOD</span><h3>Slow mornings, always</h3></div><span class="idea-more">↗</span></div>
                </article>
            </div>
            <p class="empty-state" id="empty-state" hidden>No ideas found. Try another search or category.</p>
        </section>

        <section class="join-banner">
            <div class="join-sun" aria-hidden="true">☼</div>
            <div><span class="eyebrow">A LITTLE SPACE FOR BIG IDEAS</span><h2>Your next favorite thing<br>is waiting to be found.</h2></div>
            <a class="button button-light" href="register.php">Make it yours <span aria-hidden="true">↗</span></a>
        </section>
    </main>
    <footer class="site-footer">
        <a class="brand brand-footer" href="index.php"><span class="brand-mark" aria-hidden="true">☼</span><span>summerly</span></a>
        <p>A place to collect inspiration, discover ideas, and share your world.</p>
        <span class="footer-copy">© <?= date('Y') ?> Summerly. Made for sunny minds.</span>
    </footer>
    <script src="assets/js/app.js"></script>
</body>
</html>
