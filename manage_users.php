<?php
require_once __DIR__ . '/includes/init.php';
require_role('admin');

// All users, newest first
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

$page_title = 'User Management';
require __DIR__ . '/includes/header.php';
?>

<h2>User Management</h2>
<a href="dashboard.php" class="btn" style="background:#666; margin-bottom:20px;">&larr; Back to Dashboard</a>

<table style="width:100%; border-collapse: collapse; background: white; box-shadow: 0 0 10px rgba(0,0,0,0.1);">
    <thead>
        <tr style="background-color: #333; color: white; text-align: left;">
            <th style="padding: 10px;">Name</th>
            <th style="padding: 10px;">Role</th>
            <th style="padding: 10px;">Status</th>
            <th style="padding: 10px;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as $u): ?>
            <?php $uid = (int) $u['id']; ?>
            <tr style="border-bottom: 1px solid #ddd;">
                <td style="padding: 10px;">
                    <strong><?= e($u['name']) ?></strong><br>
                    <small style="color:#666;"><?= e($u['email']) ?></small>
                </td>
                <td style="padding: 10px;"><?= e(ucfirst((string) $u['role'])) ?></td>
                <td style="padding: 10px;">
                    <?php if ($u['status'] === 'suspended'): ?>
                        <span style="color:red; font-weight:bold;">Suspended</span>
                    <?php else: ?>
                        <span style="color:green;">Active</span>
                    <?php endif; ?>
                </td>
                <td style="padding: 10px;">
                    <?php if ($uid !== current_user_id()): ?>
                        <a href="edit_user.php?id=<?= $uid ?>" class="btn" style="padding:5px 10px; background:blue; font-size:0.8rem; margin-right:5px;">Edit</a>

                        <?php if ($u['status'] === 'suspended'): ?>
                            <form method="POST" action="admin_action.php" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="activate_user">
                                <input type="hidden" name="id" value="<?= $uid ?>">
                                <button type="submit" class="btn" style="padding:5px 10px; background:green; font-size:0.8rem; margin-right:5px;">Activate</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" action="admin_action.php" class="inline-form" onsubmit="return confirm('Suspend this user? They will be logged out immediately.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="suspend_user">
                                <input type="hidden" name="id" value="<?= $uid ?>">
                                <button type="submit" class="btn" style="padding:5px 10px; background:orange; font-size:0.8rem; margin-right:5px;">Suspend</button>
                            </form>
                        <?php endif; ?>

                        <form method="POST" action="admin_action.php" class="inline-form" onsubmit="return confirm('Delete this user? Their events, registrations, reviews and notifications will also be deleted. This cannot be undone.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="id" value="<?= $uid ?>">
                            <button type="submit" class="btn" style="padding:5px 10px; background:red; font-size:0.8rem;">Delete</button>
                        </form>
                    <?php else: ?>
                        <span style="color:#999;">(You)</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require __DIR__ . '/includes/footer.php'; ?>
