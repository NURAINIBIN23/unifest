<?php
require_once __DIR__ . '/includes/init.php';
require_role('admin');

// All users, newest first
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

$counts = ['total' => count($users), 'suspended' => 0];
foreach ($users as $u) {
    if ($u['status'] === 'suspended') $counts['suspended']++;
    $counts[$u['role']] = ($counts[$u['role']] ?? 0) + 1;
}
$role_tone = ['admin' => 'gold', 'staff' => 'info', 'student' => 'primary', 'public' => 'neutral'];

$page_title = 'User Management';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <span class="eyebrow"><?= icon('users', 'icon icon--xs') ?>Admin</span>
        <h1>User Management</h1>
        <p><?= $counts['total'] ?> accounts · <?= $counts['student'] ?? 0 ?> students · <?= $counts['staff'] ?? 0 ?> staff · <?= $counts['public'] ?? 0 ?> public · <?= $counts['admin'] ?? 0 ?> admins<?= $counts['suspended'] ? ' · ' . $counts['suspended'] . ' suspended' : '' ?></p>
    </div>
    <a href="dashboard.php" class="btn btn--outline"><?= icon('home') ?>Back to Dashboard</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Name</th><th>Role</th><th>Status</th><th>Joined</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <?php $uid = (int) $u['id']; ?>
                    <tr>
                        <td>
                            <div class="row" style="flex-wrap:nowrap">
                                <span class="avatar" aria-hidden="true"><?= e(initials($u['name'])) ?></span>
                                <div><strong class="cell-title"><?= e($u['name']) ?></strong><small class="cell-sub"><?= e($u['email']) ?></small></div>
                            </div>
                        </td>
                        <td><?= pill(ucfirst((string) $u['role']), $role_tone[$u['role']] ?? 'neutral') ?></td>
                        <td>
                            <?php if ($u['status'] === 'suspended'): ?>
                                <?= pill('Suspended', 'danger') ?>
                            <?php else: ?>
                                <?= pill('Active', 'success') ?>
                            <?php endif; ?>
                        </td>
                        <td class="small muted"><?= e(fmt_date(substr((string) $u['created_at'], 0, 10), false)) ?></td>
                        <td>
                            <?php if ($uid !== current_user_id()): ?>
                                <div class="actions">
                                    <a href="edit_user.php?id=<?= $uid ?>" class="btn btn--outline btn--sm"><?= icon('edit') ?>Edit</a>

                                    <?php if ($u['status'] === 'suspended'): ?>
                                        <form method="POST" action="admin_action.php" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="activate_user">
                                            <input type="hidden" name="id" value="<?= $uid ?>">
                                            <button type="submit" class="btn btn--success btn--sm">Activate</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="admin_action.php" class="inline-form" onsubmit="return confirm('Suspend this user? They will be logged out immediately.');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="suspend_user">
                                            <input type="hidden" name="id" value="<?= $uid ?>">
                                            <button type="submit" class="btn btn--outline btn--sm">Suspend</button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" action="admin_action.php" class="inline-form" onsubmit="return confirm('Delete this user? Their events, registrations, reviews and notifications will also be deleted. This cannot be undone.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="id" value="<?= $uid ?>">
                                        <button type="submit" class="btn btn--danger btn--sm"><?= icon('trash') ?>Delete</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="muted small">(You)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
