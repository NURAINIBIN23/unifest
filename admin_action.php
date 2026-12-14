<?php
require_once __DIR__ . '/includes/init.php';

// Strictly Admin only, POST only, CSRF-checked
require_role('admin');
if (!is_post()) {
    redirect('dashboard.php');
}
csrf_verify();

$action = (string) ($_POST['action'] ?? '');
$id     = input_int($_POST, 'id');

$event_actions = ['approve', 'reject'];
$user_actions  = ['delete_user', 'suspend_user', 'activate_user'];

if ($id === null || !in_array($action, array_merge($event_actions, $user_actions), true)) {
    flash('error', 'Invalid request.');
    redirect('dashboard.php');
}

// ---------------------------------------------------------------------------
// Event moderation
// ---------------------------------------------------------------------------
if (in_array($action, $event_actions, true)) {
    $event = find_event($pdo, $id);
    if (!$event) {
        flash('error', 'Event not found.');
        redirect('dashboard.php');
    }

    if ($action === 'approve') {
        $pdo->prepare("UPDATE events SET status = 'approved' WHERE id = ?")->execute([$id]);
        addNotification($pdo, $event['organizer_id'],
            "Good news! Your event '" . $event['event_name'] . "' has been APPROVED by Admin.");
        flash('success', "Event '" . $event['event_name'] . "' approved.");
    } else { // reject
        $pdo->prepare("UPDATE events SET status = 'archived' WHERE id = ?")->execute([$id]);
        addNotification($pdo, $event['organizer_id'],
            "Alert: Your event '" . $event['event_name'] . "' was REJECTED/ARCHIVED by Admin.");
        flash('success', "Event '" . $event['event_name'] . "' rejected/archived.");
    }
    redirect('dashboard.php');
}

// ---------------------------------------------------------------------------
// User management
// ---------------------------------------------------------------------------
if ($id === current_user_id()) {
    // Prevents an admin from locking themselves out
    flash('error', 'You cannot change or delete your own account here.');
    redirect('manage_users.php');
}

$stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
$stmt->execute([$id]);
$target = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$target) {
    flash('error', 'User not found.');
    redirect('manage_users.php');
}

if ($action === 'delete_user') {
    // Collect poster files first; the rows go via ON DELETE CASCADE
    $posters = $pdo->prepare("SELECT poster FROM events WHERE organizer_id = ?");
    $posters->execute([$id]);
    $poster_files = $posters->fetchAll(PDO::FETCH_COLUMN);

    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);

    foreach ($poster_files as $file) {
        delete_poster_file($file);
    }
    flash('success', "User '" . $target['name'] . "' and their data were deleted.");
} elseif ($action === 'suspend_user') {
    $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ?")->execute([$id]);
    flash('success', "User '" . $target['name'] . "' suspended. They are logged out on their next page load.");
} else { // activate_user
    $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$id]);
    flash('success', "User '" . $target['name'] . "' activated.");
}
redirect('manage_users.php');
