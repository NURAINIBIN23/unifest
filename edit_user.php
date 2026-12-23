<?php
require_once __DIR__ . '/includes/init.php';
require_role('admin');

$id = input_int($_GET, 'id');
if ($id === null) {
    redirect('manage_users.php');
}
if ($id === current_user_id()) {
    // Changing your own role here could lock you out of the admin area
    flash('error', 'Use My Profile to edit your own account.');
    redirect('manage_users.php');
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    abort(404, 'User not found.');
}

$errors = [];
$form = $user;

// Handle form submit
if (is_post()) {
    csrf_verify();

    $form = [
        'name'  => trim((string) ($_POST['name'] ?? '')),
        'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
        'role'  => (string) ($_POST['role'] ?? ''),
    ];

    if (str_len($form['name']) < 2 || str_len($form['name']) > 100) {
        $errors[] = 'Name must be 2–100 characters.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 100) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $form['phone'])) {
        $errors[] = 'Phone number may only contain digits, spaces, + and - (7–20 characters).';
    }
    if (!in_array($form['role'], ROLES, true)) {
        $errors[] = 'Please choose a valid role.';
    }

    if (!$errors) {
        try {
            $pdo->prepare("UPDATE users SET name = ?, email = ?, role = ?, category = ?, phone = ? WHERE id = ?")
                ->execute([$form['name'], $form['email'], $form['role'], role_to_category($form['role']), $form['phone'], $id]);
            flash('success', "User '" . $form['name'] . "' updated.");
            redirect('manage_users.php');
        } catch (PDOException $e) {
            if (!is_duplicate_key($e)) {
                throw $e;
            }
            $errors[] = 'That email address is already used by another account.';
        }
    }
}

$page_title = 'Edit User';
require __DIR__ . '/includes/header.php';
?>

<a href="manage_users.php" class="back-link"><?= icon('arrow') ?>Back to users</a>
<div class="page-header">
    <div class="row">
        <span class="avatar avatar--lg" aria-hidden="true"><?= e(initials($user['name'])) ?></span>
        <div><h1>Edit User: <?= e($user['name']) ?></h1><p><?= e($user['email']) ?></p></div>
    </div>
</div>

<?php if ($errors): ?>
    <ul class="form-errors" role="alert" style="max-width:640px">
        <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="POST" class="card card__body" style="max-width:640px">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="form-group">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" maxlength="100" value="<?= e($form['name']) ?>" required>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" maxlength="100" value="<?= e($form['email']) ?>" required>
        </div>
        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" maxlength="20" value="<?= e($form['phone']) ?>" required>
        </div>
        <div class="form-group">
            <label for="role">Role</label>
            <select id="role" name="role">
                <?php foreach (ROLES as $r): ?>
                    <option value="<?= e($r) ?>" <?= $form['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="field-hint">Admins sign in through the Admin Portal.</span>
        </div>
    </div>
    <div class="row mt-5">
        <button type="submit" class="btn btn--primary">Update User</button>
        <a href="manage_users.php" class="btn btn--ghost">Cancel</a>
    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
