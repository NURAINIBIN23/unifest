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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - UniFest</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        /* --- SPECIAL REGISTER PAGE STYLES --- */
        body {
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #800000 0%, #2c0000 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px; /* Prevent cutting off on small screens */
        }
        
        .register-card {
            background: white;
            padding: 40px 50px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 600px; /* Wider than login */
        }

        .register-card h2 {
            color: #800000;
            font-weight: 700;
            margin-top: 0;
            margin-bottom: 10px;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 0.9rem;
            text-align: center;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-full {
            grid-column: span 2;
        }

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            color: #333;
            margin-bottom: 5px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        input, select {
            width: 100%;
            padding: 10px;
            border: 2px solid #eee;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }

        select {
            height: 120px; /* For the multiple select box */
        }

        input:focus, select:focus {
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
            margin-top: 20px;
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
            text-align: center;
        }

        .links a {
            color: #800000;
            text-decoration: none;
            font-weight: 600;
        }

        .error-msg {
            background: #fee2e2;
            color: #991b1b;
            padding: 10px;
            border-radius: 6px;
            font-size: 0.9rem;
            margin-bottom: 20px;
            border: 1px solid #f87171;
            text-align: center;
        }
        
        /* Mobile adjustment */
        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-full { grid-column: span 1; }
        }
        .error-msg ul { margin: 0; padding-left: 18px; text-align: left; }
        .hint { color: #888; font-size: 0.75rem; }
    </style>
</head>
<body>

    <div class="register-card">
        <h2>Join UniFest</h2>
        <p class="subtitle">Create an account to manage and join campus events.</p>

        <?php if ($errors): ?>
            <div class="error-msg" role="alert">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label for="role">I am a...</label>
                    <select id="role" name="role" required style="height: auto;">
                        <?php foreach (SELF_REGISTER_ROLES as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $old['role'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" required maxlength="100" placeholder="Full Name" value="<?= e($old['name']) ?>">
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required maxlength="100" placeholder="example@gmail.com" value="<?= e($old['email']) ?>" autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" id="phone" name="phone" required maxlength="20" placeholder="012-3456789" value="<?= e($old['phone']) ?>" autocomplete="tel">
                </div>

                <div class="form-group form-full">
                    <label for="organization">Organization / Faculty</label>
                    <input type="text" id="organization" name="organization" required maxlength="100" placeholder="e.g. Faculty of Computing & Informatics" value="<?= e($old['organization']) ?>">
                </div>

                <div class="form-group form-full">
                    <label for="interests">Interests (Hold Ctrl to select multiple)</label>
                    <select id="interests" name="interests[]" multiple required>
                        <?php foreach (EVENT_TYPES as $type): ?>
                            <option value="<?= e($type) ?>" <?= in_array($type, $old['interests'], true) ? 'selected' : '' ?>><?= e($type) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="password">Create Password</label>
                    <input type="password" id="password" name="password" required minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="72" placeholder="••••••••" autocomplete="new-password">
                    <span class="hint">At least <?= PASSWORD_MIN_LENGTH ?> characters, with a letter and a number.</span>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required maxlength="72" placeholder="••••••••" autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="btn">Register Account</button>
        </form>

        <div class="links">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>

</body>
</html>
