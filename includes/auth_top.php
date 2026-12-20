<?php
/**
 * Split-screen layout for login.php, register.php and admin_login.php.
 * Expects: $page_title, $auth_variant ('user' | 'admin'), optional $auth_wide.
 * Close with includes/auth_bottom.php.
 */
$auth_variant = $auth_variant ?? 'user';
require_once __DIR__ . '/ui.php';
require __DIR__ . '/head.php';
?>
<body>
<div class="auth<?= $auth_variant === 'admin' ? ' auth--admin' : '' ?>">
    <aside class="auth__brand">
        <div>
            <a href="index.php" class="auth__back"><?= icon('arrow') ?>Back to events</a>
        </div>
        <div>
            <a href="index.php" class="brand" aria-label="UniFest home">
                <span class="brand__mark" aria-hidden="true">U</span><span>UniFest</span>
            </a>
            <?php if ($auth_variant === 'admin'): ?>
                <h1 class="mt-5">Run campus life <em>with confidence.</em></h1>
                <p>Approve events, manage accounts and see live analytics for every activity at UMS.</p>
                <ul class="auth__perks">
                    <li><?= icon('shield') ?>Separate, throttled administrator sign-in</li>
                    <li><?= icon('chart') ?>Fill rates, ratings and reports at a glance</li>
                    <li><?= icon('users') ?>Suspend, edit and remove accounts in one place</li>
                </ul>
            <?php else: ?>
                <h1 class="mt-5">Where planning becomes <em>momentum.</em></h1>
                <p>Discover workshops, sports, cultural nights and volunteering across UMS — and keep every event pass in one place.</p>
                <ul class="auth__perks">
                    <li><?= icon('sparkle') ?>Recommendations based on your interests</li>
                    <li><?= icon('ticket') ?>Digital event passes with check-in codes</li>
                    <li><?= icon('calendar') ?>One-click calendar invites</li>
                </ul>
            <?php endif; ?>
        </div>
        <p class="small mb-0" style="opacity:.6">Universiti Malaysia Sabah · Faculty of Computing and Informatics</p>
    </aside>
    <main class="auth__main" id="main">
        <div class="auth__card<?= !empty($auth_wide) ? ' auth__card--wide' : '' ?>">
