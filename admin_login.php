<?php
/**
 * Admin Portal – sign-in for administrator accounts only.
 * Regular users sign in through login.php.
 */
require_once __DIR__ . '/includes/init.php';

// Already signed in?
if (is_logged_in()) {
    if (has_role('admin')) {
        redirect('dashboard.php');
    }
    flash('warning', 'You are signed in with a non-admin account. Log out first to use the Admin Portal.');
    redirect('dashboard.php');
}

$error = '';
// Email carried over when an admin tried login.php first
$email = (string) ($_SESSION['admin_login_email'] ?? '');
unset($_SESSION['admin_login_email']);

if (is_post()) {
    csrf_verify();

    $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $ip       = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    if (login_is_throttled($pdo, $email, $ip)) {
        $error = 'Too many failed login attempts. Please wait 15 minutes and try again.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Same constant-time approach as login.php (dummy = hash of a random, discarded string)
        $hash  = $user['password'] ?? '$2y$10$7dAfJZKlHz.OrJJuMsLgOOMMIKhP0rzUOM2.r.ZQpCack8qGAMdiO';
        $valid = password_verify($password, $hash) && $user;

        if (!$valid) {
            record_failed_login($pdo, $email, $ip);
            $error = 'Invalid email or password.';
        } elseif ($user['role'] !== 'admin') {
            // Correct password, wrong portal: make sure no session is left
            // behind, then refuse. Counted as a failed attempt so this page
            // cannot be used to test non-admin passwords without limit.
            record_failed_login($pdo, $email, $ip);
            logout_user();
            session_start();
            flash('error', 'Access denied: Administrator account required');
            redirect('admin_login.php');
        } elseif ($user['status'] === 'suspended') {
            $error = 'This administrator account has been suspended.';
        } else {
            clear_failed_logins($pdo, $email);
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }

            login_user($user); // regenerates the session ID
            flash('success', 'Welcome to the Admin Portal, ' . $user['name'] . '.');
            redirect('dashboard.php');
        }
    }
}

$page_title   = 'Admin Portal';
$auth_variant = 'admin';
$noindex      = true;
require __DIR__ . '/includes/auth_top.php';
?>
            <span class="portal-tag"><?= icon('lock', 'icon icon--xs') ?>Administrators only</span>
            <h2>Admin Portal</h2>
            <p class="muted">Sign in to manage events, users and reports.</p>

            <?= render_flashes() ?>
            <?php if ($error): ?>
                <div class="flash flash--error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="admin_login.php" class="card card__body">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">Admin email</label>
                    <input type="email" id="email" name="email" required value="<?= e($email) ?>" autocomplete="username" <?= $email === '' ? 'autofocus' : '' ?>>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••" autocomplete="current-password" <?= $email !== '' ? 'autofocus' : '' ?>>
                </div>
                <button type="submit" class="btn btn--dark btn--block btn--lg"><?= icon('shield') ?>Sign in as Admin</button>
            </form>

            <p class="auth__alt">Not an administrator? <a href="login.php">User login</a></p>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
