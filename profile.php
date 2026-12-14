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

<div style="max-width: 800px; margin: auto;">
    <h2>My Profile</h2>

    <?php if ($errors): ?>
        <ul class="form-errors" role="alert">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div style="display: flex; gap: 40px; flex-wrap: wrap;">

        <div style="flex: 1; min-width: 300px;">
            <h3 style="color: var(--primary-color); border-bottom: 2px solid #ddd; padding-bottom: 10px;">Personal Details</h3>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_details">
                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" maxlength="100" value="<?= e($form['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email (Cannot be changed)</label>
                    <input type="email" id="email" value="<?= e($user['email']) ?>" disabled style="background: #eee;">
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" maxlength="20" value="<?= e($form['phone']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="organization">Organization / Faculty</label>
                    <input type="text" id="organization" name="organization" maxlength="100" value="<?= e($form['organization']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="interests">Interests</label>
                    <select id="interests" name="interests[]" multiple style="height: 120px;">
                        <?php foreach (EVENT_TYPES as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= in_array($cat, $form['interests'], true) ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color: #666;">Hold Ctrl/Cmd to select multiple.</small>
                </div>
                <button type="submit" class="btn">Save Changes</button>
            </form>
        </div>

        <div style="flex: 1; min-width: 300px;">
            <h3 style="color: var(--primary-color); border-bottom: 2px solid #ddd; padding-bottom: 10px;">Change Password</h3>
            <form method="POST" style="background: #f9f9f9; padding: 20px; border-radius: 8px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
                </div>
                <hr style="margin: 20px 0; border: 0; border-top: 1px solid #ddd;">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="72" autocomplete="new-password">
                    <small style="color: #666;">At least <?= PASSWORD_MIN_LENGTH ?> characters, with a letter and a number.</small>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required maxlength="72" autocomplete="new-password">
                </div>
                <button type="submit" class="btn" style="background: #333;">Update Password</button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
