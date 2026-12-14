<?php
/**
 * Shared page header.
 * Pages should run their logic (auth checks, POST handling, redirects)
 * BEFORE including this file, and may set $page_title first.
 */
require_once __DIR__ . '/init.php';

// Unread notification count for the bell badge
$unread_count = 0;
if (is_logged_in()) {
    $stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([current_user_id()]);
    $unread_count = (int) $stmt->fetchColumn();
}

$full_title = isset($page_title) ? $page_title . ' - UniFest' : 'UniFest - Campus Event System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($full_title) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header>
        <div class="navbar">
            <a href="index.php" class="logo">UniFest</a>
            <nav class="nav-links">
                <a href="index.php">Home</a>
                <?php if (is_logged_in()): ?>
                    <a href="dashboard.php">Dashboard</a>

                    <a href="notifications.php" aria-label="Notifications<?= $unread_count > 0 ? ' (' . $unread_count . ' unread)' : '' ?>">
                        🔔
                        <?php if ($unread_count > 0): ?>
                            <span class="badge"><?= $unread_count ?></span>
                        <?php endif; ?>
                    </a>

                    <a href="profile.php">My Profile</a>
                    <a href="logout.php" style="color: #ffcccc;">Logout (<?= e($_SESSION['user_name'] ?? '') ?>)</a>
                <?php else: ?>
                    <a href="login.php">Login</a>
                    <a href="register.php">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <div class="container">
        <?= render_flashes() ?>
