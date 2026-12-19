<?php
require_once __DIR__ . '/includes/init.php';
// Note: this page keeps its own full-screen layout (no standard header).

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$email = '';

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

        // Always run password_verify (against a dummy hash when the email is
        // unknown) so response time does not reveal which emails exist.
        // The dummy is a bcrypt hash of a random, discarded string.
        $hash = $user['password'] ?? '$2y$10$7dAfJZKlHz.OrJJuMsLgOOMMIKhP0rzUOM2.r.ZQpCack8qGAMdiO';
        $valid = password_verify($password, $hash) && $user;

        if (!$valid) {
            record_failed_login($pdo, $email, $ip);
            $error = 'Invalid email or password.';
        } elseif ($user['status'] === 'suspended') {
            $error = 'Your account has been suspended. Please contact the Admin.';
        } elseif ($user['role'] === 'admin') {
            // Administrators use the separate Admin Portal. Not logged in
            // here; their email is carried over so they only retype the password.
            clear_failed_logins($pdo, $email);
            $_SESSION['admin_login_email'] = $email;
            flash('info', 'Administrator accounts sign in through the Admin Portal.');
            redirect('admin_login.php');
        } else {
            clear_failed_logins($pdo, $email);

            // Upgrade old hashes automatically if PHP's default algorithm changes
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }

            login_user($user); // regenerates the session ID
            flash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect('dashboard.php');
        }
    }
}

$page_title   = 'Log in';
$auth_variant = 'user';
require __DIR__ . '/includes/auth_top.php';
?>
            <h2>Welcome back</h2>
            <p class="muted">Log in to register for events and manage your passes.</p>

            <?= render_flashes() ?>
            <?php if ($error): ?>
                <div class="flash flash--error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="card card__body">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" required placeholder="you@example.com" value="<?= e($email) ?>" autocomplete="username" autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••" autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn--primary btn--block btn--lg">Log in</button>
            </form>

            <p class="auth__alt">New to UniFest? <a href="register.php">Create an account</a></p>
            <a href="admin_login.php" class="auth__admin-link">Admin Portal</a>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
