<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$user_id = current_user_id();
$errors = [];
$form = null; // re-filled values after a failed details update

if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    // --- CASE A: UPDATE PERSONAL DETAILS ---
    if ($action === 'update_details') {
        $posted_interests = array_filter((array) ($_POST['interests'] ?? []), 'is_string');
        $form = [
            'name'         => trim((string) ($_POST['name'] ?? '')),
            'phone'        => trim((string) ($_POST['phone'] ?? '')),
            'organization' => trim((string) ($_POST['organization'] ?? '')),
            'interests'    => array_values(array_intersect(EVENT_TYPES, $posted_interests)),
        ];

        if (str_len($form['name']) < 2 || str_len($form['name']) > 100) {
            $errors[] = 'Full name must be 2–100 characters.';
        }
        if (!preg_match('/^[0-9+\-\s]{7,20}$/', $form['phone'])) {
            $errors[] = 'Phone number may only contain digits, spaces, + and - (7–20 characters).';
        }
        if (str_len($form['organization']) < 2 || str_len($form['organization']) > 100) {
            $errors[] = 'Organization / Faculty must be 2–100 characters.';
        }

        if (!$errors) {
            $pdo->prepare("UPDATE users SET name = ?, phone = ?, organization = ?, interested_categories = ? WHERE id = ?")
                ->execute([$form['name'], $form['phone'], $form['organization'], implode(',', $form['interests']), $user_id]);
            $_SESSION['user_name'] = $form['name'];
            flash('success', 'Profile details updated successfully!');
            redirect('profile.php');
        }
    }

    // --- CASE B: CHANGE PASSWORD ---
    elseif ($action === 'change_password') {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $hash = (string) $stmt->fetchColumn();

        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify((string) ($_POST['current_password'] ?? ''), $hash)) {
            $errors[] = 'Incorrect current password.';
        } else {
            $errors = validate_password($new, $confirm);
            if (password_verify($new, $hash)) {
                $errors[] = 'The new password must be different from the current one.';
            }
        }

        if (!$errors) {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user_id]);
            session_regenerate_id(true); // new session ID after a credential change
            flash('success', 'Password changed successfully!');
            redirect('profile.php');
        }
    }
}

// Fetch current data for display
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$form ??= [
    'name'         => $user['name'],
    'phone'        => $user['phone'],
    'organization' => $user['organization'],
    'interests'    => explode(',', (string) $user['interested_categories']),
];

$page_title = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="row">
        <span class="avatar avatar--lg" aria-hidden="true"><?= e(initials($user['name'])) ?></span>
        <div>
            <h1>My Profile</h1>
            <p class="row" style="gap:.5rem"><?= pill(ucfirst($user['role']), 'primary', 'user') ?><span><?= e($user['email']) ?></span></p>
        </div>
    </div>
</div>

<?php if ($errors): ?>
    <ul class="form-errors" role="alert">
        <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<div class="grid-2 grid-2--wide-left">
    <form method="POST" class="card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_details">
        <div class="card__header"><h2>Personal Details</h2></div>
        <div class="card__body">
            <div class="form-grid">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" maxlength="100" value="<?= e($form['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email <span class="field-hint">(cannot be changed)</span></label>
                    <input type="email" id="email" value="<?= e($user['email']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" maxlength="20" value="<?= e($form['phone']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="organization">Organization / Faculty</label>
                    <input type="text" id="organization" name="organization" maxlength="100" value="<?= e($form['organization']) ?>" required>
                </div>
                <fieldset class="form-group span-all" style="border:0;padding:0;margin:0">
                    <legend class="label">Interests <span class="field-hint">— used for your “Recommended For You” picks</span></legend>
                    <div class="chip-group mt-4">
                        <?php foreach (EVENT_TYPES as $cat): ?>
                            <label class="chip-toggle">
                                <input type="checkbox" name="interests[]" value="<?= e($cat) ?>" <?= in_array($cat, $form['interests'], true) ? 'checked' : '' ?>>
                                <span><?= e($cat) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            </div>
            <button type="submit" class="btn btn--primary mt-5">Save Changes</button>
        </div>
    </form>

    <form method="POST" class="card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">
        <div class="card__header"><h2>Change Password</h2><?= icon('lock') ?></div>
        <div class="card__body">
            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" required minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="72" autocomplete="new-password">
                <span class="field-hint">At least <?= PASSWORD_MIN_LENGTH ?> characters, with a letter and a number.</span>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required maxlength="72" autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn--dark">Update Password</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
