<?php
require_once __DIR__ . '/includes/init.php';
require_login();

// Deleting is a POST-only action (with CSRF token) – a plain link could be
// triggered by another website or an <img> tag.
if (!is_post()) {
    redirect('dashboard.php');
}
csrf_verify();

$event_id = input_int($_POST, 'id');
$event = $event_id ? find_event($pdo, $event_id) : null;

if (!$event) {
    flash('error', 'Event not found.');
    redirect('dashboard.php');
}
if (!can_manage_event($event)) {
    abort(403, 'You do not have permission to delete this event.');
}

// Registrations and feedback are removed by ON DELETE CASCADE (migration 001)
$pdo->prepare("DELETE FROM events WHERE id = ?")->execute([$event_id]);
delete_poster_file($event['poster']);

flash('success', "Event '" . $event['event_name'] . "' was deleted.");
redirect('dashboard.php');
