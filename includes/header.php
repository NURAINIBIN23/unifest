<?php
/**
 * Shared page header: sticky glass navigation with a mobile hamburger menu,
 * active-page highlight and unread-notification badge.
 * Pages run their logic (auth checks, POST handling, redirects) BEFORE
 * including this file, and may set $page_title first.
 */
require_once __DIR__ . '/init.php';
require_once __DIR__ . '/ui.php';
// Unread notification count for the bell badge
$unread_count = 0;
if (is_logged_in()) {
    $stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([current_user_id()]);
    $unread_count = (int) $stmt->fetchColumn();
}

// Active-page highlight: each nav item lists the pages that belong to it
$current_page = basename($_SERVER['SCRIPT_NAME'] ?? '');
$nav_active = static function (string ...$pages) use ($current_page): string {
    return in_array($current_page, $pages, true) ? ' is-active" aria-current="page' : '';
};

require __DIR__ . '/head.php';
?>
<body>
    <a class="sr-only" href="#main">Skip to content</a>
    <header class="site-header">
        <nav class="nav" aria-label="Main">
            <a href="index.php" class="brand" aria-label="UniFest home">
                <span class="brand__mark" aria-hidden="true">U</span><span>Uni<span class="brand__accent">Fest</span></span>
            </a>

            <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="nav-links" aria-label="Open menu">
                <?= icon('menu', 'icon icon--open') ?><?= icon('x', 'icon icon--close') ?>
            </button>

            <div class="nav__links" id="nav-links">
                <a href="index.php" class="nav__link<?= $nav_active('index.php', 'event_details.php') ?>"><?= icon('grid') ?>Explore</a>
                <?php if (is_logged_in()): ?>
                    <a href="dashboard.php" class="nav__link<?= $nav_active('dashboard.php', 'create_event.php', 'edit_event.php', 'view_participants.php', 'view_feedback.php') ?>"><?= icon('home') ?>Dashboard</a>
                    <?php if (has_role('admin')): ?>
                        <a href="admin_reports.php" class="nav__link<?= $nav_active('admin_reports.php') ?>"><?= icon('chart') ?>Reports</a>
                        <a href="manage_users.php" class="nav__link<?= $nav_active('manage_users.php', 'edit_user.php') ?>"><?= icon('users') ?>Users</a>
                    <?php endif; ?>
                    <a href="notifications.php" class="nav__link nav__link--icon<?= $nav_active('notifications.php') ?>"
                       aria-label="Notifications<?= $unread_count > 0 ? ' (' . $unread_count . ' unread)' : '' ?>">
                        <?= icon('bell') ?><span class="nav__label-mobile">Notifications</span>
                        <?php if ($unread_count > 0): ?>
                            <span class="nav-badge"><?= $unread_count > 99 ? '99+' : $unread_count ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="profile.php" class="nav__user<?= $nav_active('profile.php') ?>" title="My Profile">
                        <span class="avatar" aria-hidden="true"><?= e(initials($_SESSION['user_name'] ?? '')) ?></span>
                        <span><?= e($_SESSION['user_name'] ?? '') ?></span>
                    </a>
                    <a href="logout.php" class="nav__link" title="Log out"><?= icon('logout') ?><span>Logout</span></a>
                <?php else: ?>
                    <a href="login.php" class="nav__link<?= $nav_active('login.php') ?>">Log in</a>
                    <a href="register.php" class="btn btn--primary btn--sm">Join UniFest</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main class="container" id="main">
        <?= render_flashes() ?>
