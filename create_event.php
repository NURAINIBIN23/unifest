<?php
require_once __DIR__ . '/includes/init.php';

// Same rule as the dashboard: admins, staff and students can organise events
require_role('admin', 'staff', 'student');

$errors = [];
$form = [
    'type'       => EVENT_TYPES[0],
    'mode'       => EVENT_MODES[0],
    'visibility' => 'public',
    'fee'        => '0.00',
];

if (is_post()) {
    csrf_verify();

    [$form, $errors] = validate_event_input($_POST, true);

    $poster = ['name' => null, 'error' => null];
    if (!$errors) {
        $poster = handle_poster_upload($_FILES['poster'] ?? null);
        if ($poster['error']) {
            $errors[] = $poster['error'];
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                                     event_date, event_time, mode, registration_close_date, max_participants, fee,
                                     remarks, poster, status, visibility)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)"
            );
            $stmt->execute([
                $form['event_name'],
                $form['description'],
                current_user_id(),
                $form['contact_person'],
                $form['contact_no'],
                $form['type'],
                $form['venue'],
                $form['event_date'],
                $form['event_time'],
                $form['mode'],
                $form['registration_close_date'],
                $form['max_participants'],
                $form['fee'],
                $form['remarks'],
                $poster['name'] ?? '',
                $form['visibility'],
            ]);

            flash('success', 'Event created successfully! It will be visible once an admin approves it.');
            redirect('dashboard.php');
        } catch (PDOException $e) {
            delete_poster_file($poster['name']); // don't leave an orphan upload
            error_log('UniFest create_event failed: ' . $e->getMessage());
            $errors[] = 'The event could not be saved due to a server error. Please try again.';
        }
    }
}

$page_title = 'Create Event';
require __DIR__ . '/includes/header.php';
?>

<a href="dashboard.php" class="back-link"><?= icon('arrow') ?>Back to Dashboard</a>
<div class="page-header">
    <div>
        <span class="eyebrow"><?= icon('plus', 'icon icon--xs') ?>New event</span>
        <h1>Create New Event</h1>
        <p>Your event goes live once an admin approves it.</p>
    </div>
</div>

<?php
$submit_label   = 'Submit Event';
$current_poster = null;
require __DIR__ . '/includes/event_form.php';
?>

<?php require __DIR__ . '/includes/footer.php'; ?>
