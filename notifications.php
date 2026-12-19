<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$user_id = current_user_id();

// Fetch FIRST so unread items can still be highlighted on this visit...
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC");
$stmt->execute([$user_id]);
$notifs = $stmt->fetchAll();
$unread = count(array_filter($notifs, static fn($n) => !$n['is_read']));

// ...THEN mark them read (before the header, so the bell badge clears too)
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$user_id]);

/** Pick an icon from the message text. */
function notif_icon(string $msg): string
{
    return match (true) {
        str_starts_with($msg, 'Registration Confirmed') => 'ticket',
        str_starts_with($msg, 'New Participant')        => 'users',
        str_starts_with($msg, 'Good news')              => 'check',
        str_starts_with($msg, 'Alert')                  => 'x',
        str_starts_with($msg, 'Update for')             => 'megaphone',
        default                                         => 'bell',
    };
}

$page_title = 'Notifications';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <span class="eyebrow"><?= icon('bell', 'icon icon--xs') ?>Inbox</span>
        <h1>My Notifications</h1>
        <p><?= $unread ? $unread . ' new since your last visit' : 'You\'re all caught up.' ?></p>
    </div>
    <a href="dashboard.php" class="btn btn--outline"><?= icon('home') ?>Back to Dashboard</a>
</div>

<?php if (count($notifs) > 0): ?>
    <div class="card" style="overflow:hidden">
        <ul class="list">
            <?php foreach ($notifs as $n): ?>
                <li class="list__item<?= $n['is_read'] ? '' : ' is-unread' ?>">
                    <span class="list__icon"><?= icon(notif_icon($n['message'])) ?></span>
                    <div class="list__body">
                        <p><?php if (!$n['is_read']): ?><span class="new-dot">New ·</span><?php endif; ?><?= e($n['message']) ?></p>
                        <span class="list__time" title="<?= e(fmt_timestamp($n['created_at'])) ?>"><?= e(time_ago($n['created_at'])) ?></span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="empty-state"><?= icon('bell') ?><h3>No notifications yet</h3><p class="mb-0">Updates about your events will appear here.</p></div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
