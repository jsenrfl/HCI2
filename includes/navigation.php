<?php
/**
 * Shared Summerly navigation.
 * Set $activeNav before including this file: discover, following, boards,
 * messages, notifications, or admin.
 */
$activeNav = $activeNav ?? '';
$loggedIn = is_logged_in();
$currentUsername = (string) ($_SESSION['username'] ?? '');
?>
<header class="site-header">
    <a class="brand" href="index.php" aria-label="Summerly home">
        <span class="brand-mark">☼</span><span>summerly</span>
    </a>

    <button class="menu-toggle" type="button" aria-label="Open navigation"
            aria-expanded="false" aria-controls="main-navigation">
        <span></span><span></span><span></span>
    </button>

    <nav class="main-navigation" id="main-navigation" aria-label="Main navigation">
        <a class="nav-link <?= $activeNav === 'discover' ? 'active' : '' ?>" href="index.php">Discover</a>
        <?php if ($loggedIn): ?>
            <a class="nav-link <?= $activeNav === 'following' ? 'active' : '' ?>" href="following.php">Following</a>
            <a class="nav-link <?= $activeNav === 'boards' ? 'active' : '' ?>" href="boards.php">My boards</a>
            <a class="nav-link <?= $activeNav === 'messages' ? 'active' : '' ?>" href="messages.php">Messages</a>
            <a class="nav-link <?= $activeNav === 'notifications' ? 'active' : '' ?>" href="notifications.php">Notifications</a>
            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                <a class="nav-link <?= $activeNav === 'admin' ? 'active' : '' ?>" href="admin.php">Admin</a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>

    <div class="header-actions">
        <?php if ($loggedIn): ?>
            <a class="login-link" href="profile.php?username=<?= urlencode($currentUsername) ?>">My profile</a>
            <a class="button button-dark button-small" href="create-post.php">＋ Create</a>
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
