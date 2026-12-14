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

$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Portal - UniFest</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        /* --- ADMIN PORTAL: same layout as login.php, darker theme --- */
        body {
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #2b2b2b 0%, #111 60%, #3d0000 100%);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .login-card {
            background: white;
            padding: 40px 50px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.5);
            width: 100%;
            max-width: 400px;
            text-align: center;
            border-top: 6px solid #800000;
        }

        .portal-tag {
            display: inline-block;
            background: #333;
            color: #fff;
            font-size: 0.7rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 10px;
        }

        .login-card h2 {
            color: #333;
            font-weight: 700;
            margin: 0 0 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .subtitle { color: #666; margin-bottom: 30px; font-size: 0.9rem; }

        .form-group { margin-bottom: 20px; text-align: left; }

        label {
            display: block;
            color: #333;
            margin-bottom: 5px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #eee;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        input:focus {
            border-color: #333;
            outline: none;
            box-shadow: 0 0 0 4px rgba(0, 0, 0, 0.08);
        }

        .btn {
            background: #333;
            color: white;
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
        }

        .btn:hover {
            background: #800000;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .links { margin-top: 20px; font-size: 0.85rem; color: #666; }
        .links a { color: #800000; text-decoration: none; font-weight: 600; }
        .links a:hover { text-decoration: underline; }

        .msg {
            padding: 10px;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            border: 1px solid transparent;
        }
        .msg.success { background: #d4edda; color: #155724; border-color: #c3e6cb; }
        .msg.warning { background: #fff3cd; color: #856404; border-color: #ffeeba; }
        .msg.info    { background: #d1ecf1; color: #0c5460; border-color: #bee5eb; }
        .msg.error   { background: #fee2e2; color: #991b1b; border-color: #f87171; }

        .back-home {
            position: absolute;
            top: 20px;
            left: 20px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            font-size: 0.9rem;
        }
        .back-home:hover { color: white; }
    </style>
</head>
<body>

    <a href="index.php" class="back-home">&larr; Back to Home</a>

    <div class="login-card">
        <span class="portal-tag">Administrators only</span>
        <h2>Admin Portal</h2>
        <p class="subtitle">Sign in to manage events, users and reports.</p>

        <?php foreach ($flashes as $f): ?>
            <div class="msg <?= e($f['type']) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>

        <?php if ($error): ?>
            <div class="msg error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="admin_login.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Admin Email</label>
                <input type="email" id="email" name="email" required value="<?= e($email) ?>" autocomplete="username" <?= $email === '' ? 'autofocus' : '' ?>>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="••••••••" autocomplete="current-password" <?= $email !== '' ? 'autofocus' : '' ?>>
            </div>

            <button type="submit" class="btn">Sign in as Admin</button>
        </form>

        <div class="links">
            Not an administrator? <a href="login.php">User login</a>
        </div>
    </div>

</body>
</html>
