<?php
require_once __DIR__ . '/includes/init.php';
require_login();

// 1. Load the event and check ownership
$event_id = input_int($_GET, 'id');
if ($event_id === null) {
    redirect('dashboard.php');
}

$event = find_event($pdo, $event_id);
if (!$event) {
    abort(404, 'Event not found.');
}
if (!can_manage_event($event)) {
    abort(403, 'Access denied. You do not own this event.');
}

$errors = [];
$form = $event; // DB column names match the form keys

// 2. Handle update
if (is_post()) {
    csrf_verify();

    // Editing an existing (possibly past) event: past dates are allowed
    [$form, $errors] = validate_event_input($_POST, false);

    $poster = ['name' => null, 'error' => null];
    if (!$errors) {
        $poster = handle_poster_upload($_FILES['poster'] ?? null);
        if ($poster['error']) {
            $errors[] = $poster['error'];
        }
    }

    if (!$errors) {
        $new_poster = $poster['name'] ?? $event['poster']; // keep old poster if none uploaded
        try {
            $stmt = $pdo->prepare(
                "UPDATE events SET
                    event_name = ?, type = ?, description = ?, venue = ?, mode = ?, visibility = ?,
                    event_date = ?, event_time = ?, registration_close_date = ?,
                    contact_person = ?, contact_no = ?, max_participants = ?, fee = ?, remarks = ?, poster = ?
                 WHERE id = ?"
            );
            $stmt->execute([
                $form['event_name'],
                $form['type'],
                $form['description'],
                $form['venue'],
                $form['mode'],
                $form['visibility'],
                $form['event_date'],
                $form['event_time'],
                $form['registration_close_date'],
                $form['contact_person'],
                $form['contact_no'],
                $form['max_participants'],
                $form['fee'],
                $form['remarks'],
                $new_poster,
                $event_id,
            ]);

            if ($poster['name']) {
                delete_poster_file($event['poster']); // remove the replaced poster
            }

            flash('success', 'Event updated successfully!');
            redirect('dashboard.php');
        } catch (PDOException $e) {
            delete_poster_file($poster['name']);
            error_log('UniFest edit_event failed: ' . $e->getMessage());
            $errors[] = 'The event could not be saved due to a server error. Please try again.';
        }
    }
}

$page_title = 'Edit Event';
require __DIR__ . '/includes/header.php';
?>

<a href="dashboard.php" class="back-link"><?= icon('arrow') ?>Back to Dashboard</a>
<div class="page-header">
    <div>
        <span class="eyebrow"><?= icon('edit', 'icon icon--xs') ?>Edit event</span>
        <h1>Edit Event: <?= e($event['event_name']) ?></h1>
        <p><?= event_status_pill($event['status']) ?></p>
    </div>
    <a href="event_details.php?id=<?= $event_id ?>" class="btn btn--outline">View event page</a>
</div>

<?php
$submit_label   = 'Update Event';
$current_poster = $event['poster'];
require __DIR__ . '/includes/event_form.php';
?>

<?php require __DIR__ . '/includes/footer.php'; ?>
