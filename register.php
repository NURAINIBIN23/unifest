<?php
require_once __DIR__ . '/includes/init.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

// Account types a visitor may choose for themselves.
// 'admin' is deliberately NOT here: only an existing admin can grant it
// (via Manage Users), which closes the self-registration privilege escalation.
const SELF_REGISTER_ROLES = [
    'student' => 'Student',
    'staff'   => 'Staff',
    'public'  => 'Public / Guest',
];

$errors = [];
$old = [
    'role'         => 'student',
    'name'         => '',
    'email'        => '',
    'phone'        => '',
    'organization' => '',
    'interests'    => [],
];

if (is_post()) {
    csrf_verify();

    $posted_interests = array_filter((array) ($_POST['interests'] ?? []), 'is_string');
    $old = [
        'role'         => (string) ($_POST['role'] ?? ''),
        'name'         => trim((string) ($_POST['name'] ?? '')),
        'email'        => strtolower(trim((string) ($_POST['email'] ?? ''))),
        'phone'        => trim((string) ($_POST['phone'] ?? '')),
        'organization' => trim((string) ($_POST['organization'] ?? '')),
        'interests'    => array_values(array_intersect(EVENT_TYPES, $posted_interests)),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    // --- Validation ---
    if (!array_key_exists($old['role'], SELF_REGISTER_ROLES)) {
        $errors[] = 'Please choose a valid account type.';
    }
    if (str_len($old['name']) < 2 || str_len($old['name']) > 100) {
        $errors[] = 'Full name must be 2–100 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 100) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $old['phone'])) {
        $errors[] = 'Phone number may only contain digits, spaces, + and - (7–20 characters).';
    }
    if (str_len($old['organization']) < 2 || str_len($old['organization']) > 100) {
        $errors[] = 'Organization / Faculty must be 2–100 characters.';
    }
    if (count($old['interests']) === 0) {
        $errors[] = 'Please select at least one interest.';
    }
    $errors = array_merge($errors, validate_password($password, $confirm));

    // --- Create the account ---
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT 1 FROM users WHERE email = ?");
        $stmt->execute([$old['email']]);

        if ($stmt->fetchColumn()) {
            $errors[] = 'This email is already registered. Please log in instead.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (category, name, email, phone, organization, interested_categories, password, role)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    role_to_category($old['role']),
                    $old['name'],
                    $old['email'],
                    $old['phone'],
                    $old['organization'],
                    implode(',', $old['interests']),
                    password_hash($password, PASSWORD_DEFAULT),
                    $old['role'],
                ]);

                flash('success', 'Registration successful! Please log in.');
                redirect('login.php');
            } catch (PDOException $e) {
                if (is_duplicate_key($e)) {
                    // Someone registered the same email at the same moment
                    $errors[] = 'This email is already registered. Please log in instead.';
                } else {
                    error_log('UniFest registration failed: ' . $e->getMessage());
                    $errors[] = 'Registration failed due to a server error. Please try again later.';
                }
            }
        }
    }
}

$page_title   = 'Create account';
$auth_variant = 'user';
$auth_wide    = true;
require __DIR__ . '/includes/auth_top.php';
?>
            <h2>Join UniFest</h2>
            <p class="muted">Create an account to join campus events and get personalised recommendations.</p>

            <?php if ($errors): ?>
                <ul class="form-errors" role="alert">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="POST" action="register.php" class="card card__body">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="role">I am a…</label>
                        <select id="role" name="role" required>
                            <?php foreach (SELF_REGISTER_ROLES as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $old['role'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" required maxlength="100" placeholder="e.g. Nur Aisyah binti Ahmad" value="<?= e($old['name']) ?>" autocomplete="name">
                    </div>
                    <div class="form-group">
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" required maxlength="100" placeholder="you@example.com" value="<?= e($old['email']) ?>" autocomplete="email">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone number</label>
                        <input type="text" id="phone" name="phone" required maxlength="20" placeholder="012-3456789" value="<?= e($old['phone']) ?>" autocomplete="tel">
                    </div>
                    <div class="form-group span-all">
                        <label for="organization">Organization / Faculty</label>
                        <input type="text" id="organization" name="organization" required maxlength="100" placeholder="e.g. Faculty of Computing & Informatics" value="<?= e($old['organization']) ?>">
                    </div>
                    <fieldset class="form-group span-all" style="border:0;padding:0;margin:0">
                        <legend class="label">Interests <span class="field-hint">— pick at least one; we use them for recommendations</span></legend>
                        <div class="chip-group mt-4">
                            <?php foreach (EVENT_TYPES as $type): ?>
                                <label class="chip-toggle">
                                    <input type="checkbox" name="interests[]" value="<?= e($type) ?>" <?= in_array($type, $old['interests'], true) ? 'checked' : '' ?>>
                                    <span><?= e($type) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <div class="form-group">
                        <label for="password">Create password</label>
                        <input type="password" id="password" name="password" required minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="72" placeholder="••••••••" autocomplete="new-password">
                        <span class="field-hint">At least <?= PASSWORD_MIN_LENGTH ?> characters, with a letter and a number.</span>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required maxlength="72" placeholder="••••••••" autocomplete="new-password">
                    </div>
                </div>
                <button type="submit" class="btn btn--primary btn--block btn--lg mt-5">Create account</button>
            </form>

            <p class="auth__alt">Already have an account? <a href="login.php">Log in</a></p>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
