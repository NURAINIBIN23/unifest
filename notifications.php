<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$user_id = current_user_id();

// Fetch FIRST so unread items can still be highlighted on this visit...
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC");
$stmt->execute([$user_id]);
$notifs = $stmt->fetchAll();

// ...THEN mark them read (before the header, so the bell badge clears too)
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")->execute([$user_id]);

$page_title = 'Notifications';
require __DIR__ . '/includes/header.php';
?>

<h2>My Notifications</h2>
<a href="dashboard.php">&larr; Back to Dashboard</a>

<div style="margin-top: 20px;">
    <?php if (count($notifs) > 0): ?>
        <?php foreach ($notifs as $n): ?>
            <div style="padding: 15px; border-bottom: 1px solid #ddd; background: <?= $n['is_read'] ? '#fff' : '#f0f8ff' ?>;">
                <p style="margin: 0; font-size: 1.1rem;">
                    <?php if (!$n['is_read']): ?><strong style="color: #004085;">New · </strong><?php endif; ?>
                    <?= e($n['message']) ?>
                </p>
                <small style="color: #888;"><?= e($n['created_at']) ?></small>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No notifications yet.</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
