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

$flashes = get_flashes();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - UniFest</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        /* --- SPECIAL LOGIN PAGE STYLES --- */
        body {
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #800000 0%, #2c0000 100%); /* Maroon Gradient */
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .login-card {
            background: white;
            padding: 40px 50px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        .login-card h2 {
            color: #800000;
            font-weight: 700;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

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
            box-sizing: border-box; /* Important for padding */
            transition: all 0.3s ease;
        }

        input:focus {
            border-color: #800000;
            outline: none;
            box-shadow: 0 0 0 4px rgba(128, 0, 0, 0.1);
        }

        .btn {
            background: #800000;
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
            background: #5c0000;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(128, 0, 0, 0.3);
        }

        .links {
            margin-top: 20px;
            font-size: 0.85rem;
            color: #666;
        }

        .links a {
            color: #800000;
            text-decoration: none;
            font-weight: 600;
        }

        .links a:hover {
            text-decoration: underline;
        }

        .error-msg {
            background: #fee2e2;
            color: #991b1b;
            padding: 10px;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            border: 1px solid #f87171;
        }

        /* Back Button */
        .back-home {
            position: absolute;
            top: 20px;
            left: 20px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            font-size: 0.9rem;
        }
        .back-home:hover { color: white; }

        .flash-msg {
            padding: 10px;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            border: 1px solid transparent;
        }
        .flash-msg.success { background: #d4edda; color: #155724; border-color: #c3e6cb; }
        .flash-msg.warning { background: #fff3cd; color: #856404; border-color: #ffeeba; }
        .flash-msg.info    { background: #d1ecf1; color: #0c5460; border-color: #bee5eb; }
        .flash-msg.error   { background: #fee2e2; color: #991b1b; border-color: #f87171; }

        .links.admin-link { margin-top: 8px; font-size: 0.75rem; }
        .links.admin-link a { color: #999; font-weight: 400; }
    </style>
</head>
<body>

    <a href="index.php" class="back-home">&larr; Back to Home</a>

    <div class="login-card">
        <h2>UniFest Login</h2>
        <p class="subtitle">Welcome back! Please enter your details.</p>

        <?php foreach ($flashes as $f): ?>
            <div class="flash-msg <?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
        <?php endforeach; ?>

        <?php if ($error): ?>
            <div class="error-msg" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required placeholder="user@gmail.com" value="<?= e($email) ?>" autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="••••••••" autocomplete="current-password">
            </div>

            <button type="submit" class="btn">Login</button>
        </form>

        <div class="links">
            Don't have an account? <a href="register.php">Register here</a>
        </div>
        <div class="links admin-link">
            <a href="admin_login.php">Admin Portal</a>
        </div>
    </div>

</body>
</html>
