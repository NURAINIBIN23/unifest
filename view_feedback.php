<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$event_id = input_int($_GET, 'id');
if ($event_id === null) {
    redirect('dashboard.php');
}
$event = find_event($pdo, $event_id);
if (!$event) {
    abort(404, 'Event not found.');
}
if (!can_manage_event($event)) {
    abort(403, 'Access denied: you do not own this event.');
}

$stmt = $pdo->prepare(
    "SELECT f.*, u.name FROM feedback f JOIN users u ON f.user_id = u.id
      WHERE f.event_id = ? ORDER BY f.created_at DESC"
);
$stmt->execute([$event_id]);
$feedbacks = $stmt->fetchAll();

$avg_rating = 0;
if (count($feedbacks) > 0) {
    $avg_rating = round(array_sum(array_column($feedbacks, 'rating')) / count($feedbacks), 1);
}

$page_title = 'Feedback';
require __DIR__ . '/includes/header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
    <h2>Feedback: <?= e($event['event_name']) ?></h2>
    <a href="dashboard.php" class="btn" style="background: #666;">&larr; Back to Dashboard</a>
</div>

<div style="background: var(--primary-color); color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
    <h1><?= e($avg_rating) ?> / 5.0</h1>
    <p>Average Rating from <?= count($feedbacks) ?> participants</p>
</div>

<div class="feedback-list">
    <?php if (count($feedbacks) > 0): ?>
        <?php foreach ($feedbacks as $fb): ?>
            <?php $stars = max(0, min(5, (int) $fb['rating'])); ?>
            <div style="background: white; border: 1px solid #ddd; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
                <div style="display:flex; justify-content:space-between;">
                    <strong><?= e($fb['name']) ?></strong>
                    <span style="color: #f39c12;" aria-label="<?= $stars ?> out of 5 stars"><?= str_repeat('⭐', $stars) ?></span>
                </div>
                <?php if ($fb['comment'] !== null && $fb['comment'] !== ''): ?>
                    <p style="margin-top: 10px; color: #555;">"<?= e($fb['comment']) ?>"</p>
                <?php endif; ?>
                <small style="color: #999;"><?= e($fb['created_at']) ?></small>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="text-align: center;">No feedback has been submitted yet.</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
