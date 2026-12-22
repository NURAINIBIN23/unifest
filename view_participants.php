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
    abort(403, 'Access denied: you do not own this event.');
}

$self = 'view_participants.php?id=' . $event_id;

// 2. Actions (POST + CSRF)
if (is_post()) {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    // --- Check in by code (CR-002) ---
    if ($action === 'check_in') {
        [$ok, $message] = check_in_by_code($pdo, $event_id, (string) ($_POST['checkin_code'] ?? ''));
        flash($ok ? 'success' : 'error', $message);
    }

    // --- Mark Present (manual fallback, e.g. participant lost their code) ---
    elseif ($action === 'mark_present') {
        $reg_id = input_int($_POST, 'reg_id');
        // "AND event_id = ?" stops an organizer marking registrations of
        // someone else's event by changing the reg_id (IDOR fix)
        $stmt = $pdo->prepare(
            "UPDATE registrations SET status = 'attended', checked_in_at = ?
              WHERE id = ? AND event_id = ? AND status = 'confirmed'"
        );
        $stmt->execute([date('Y-m-d H:i:s'), $reg_id, $event_id]);
        flash($stmt->rowCount() ? 'success' : 'error',
              $stmt->rowCount() ? 'Attendance recorded.' : 'That registration could not be updated.');
    }

    // --- Broadcast message ---
    elseif ($action === 'broadcast') {
        $text = trim((string) ($_POST['broadcast_msg'] ?? ''));

        if ($text === '' || str_len($text) > 1000) {
            flash('error', 'The message must be 1–1000 characters.');
        } else {
            $recipients = $pdo->prepare(
                "SELECT u.id, u.email FROM registrations r JOIN users u ON r.user_id = u.id
                  WHERE r.event_id = ? AND r.status IN ('confirmed', 'attended')"
            );
            $recipients->execute([$event_id]);
            $recipients = $recipients->fetchAll();

            $message = "Update for '" . $event['event_name'] . "': " . $text;
            $count = 0;
            foreach ($recipients as $p) {
                addNotification($pdo, $p['id'], $message);                          // in-system
                sendEmail($p['email'], 'Event Update: ' . $event['event_name'], $message); // mock email
                $count++;
            }
            flash('success', "Message sent to $count participant(s).");
        }
    }

    redirect($self);
}

// 3. Participants (cancelled registrations are not listed)
$stmt = $pdo->prepare(
    "SELECT r.id AS reg_id, r.status AS attendance_status, r.checked_in_at,
            u.name, u.email, u.phone, u.organization
       FROM registrations r
       JOIN users u ON r.user_id = u.id
      WHERE r.event_id = ? AND r.status IN ('confirmed', 'attended')
      ORDER BY r.registration_date"
);
$stmt->execute([$event_id]);
$participants = $stmt->fetchAll();

$checked_in = count(array_filter($participants, fn($p) => $p['attendance_status'] === 'attended'));

$page_title = 'Participants';
require __DIR__ . '/includes/header.php';
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
    <div>
        <h2>Participants: <?= e($event['event_name']) ?></h2>
        <a href="dashboard.php" class="btn" style="background: #666;">&larr; Back to Dashboard</a>
    </div>
    <a href="export_participants.php?id=<?= $event_id ?>" class="btn" style="background-color: green;">
        Download Excel/CSV
    </a>
</div>

<div class="checkin-panel">
    <div>
        <h3 style="margin-top: 0;">Check in a participant</h3>
        <p class="checkin-panel__stats">
            <?= capacity_badge($event['max_participants'], count($participants)) ?>
            <strong><?= $checked_in ?></strong> of <?= count($participants) ?> checked in
        </p>
    </div>
    <form method="POST" class="checkin-panel__form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="check_in">
        <label for="checkin_code" class="visually-hidden">Check-in code</label>
        <input type="text" id="checkin_code" name="checkin_code" required autofocus autocomplete="off"
               maxlength="12" placeholder="ABCD-EF23" class="checkin-panel__input">
        <button type="submit" class="btn">Check in</button>
    </form>
</div>

<table style="width:100%; border-collapse: collapse; background: white; box-shadow: 0 0 10px rgba(0,0,0,0.1);">
    <thead>
        <tr style="background-color: var(--primary-color); color: white; text-align: left;">
            <th style="padding: 12px;">No.</th>
            <th style="padding: 12px;">Name</th>
            <th style="padding: 12px;">Email</th>
            <th style="padding: 12px;">Phone</th>
            <th style="padding: 12px;">Faculty/Org</th>
            <th style="padding: 12px;">Status</th>
            <th style="padding: 12px;">Action</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($participants) > 0): ?>
            <?php $i = 1; foreach ($participants as $p): ?>
                <tr style="border-bottom: 1px solid #ddd;">
                    <td style="padding: 12px;"><?= $i++ ?></td>
                    <td style="padding: 12px;"><?= e($p['name']) ?></td>
                    <td style="padding: 12px;"><?= e($p['email']) ?></td>
                    <td style="padding: 12px;"><?= e($p['phone']) ?></td>
                    <td style="padding: 12px;"><?= e($p['organization']) ?></td>
                    <td style="padding: 12px;">
                        <?php if ($p['attendance_status'] === 'attended'): ?>
                            <span style="color: green; font-weight: bold;">✔ Present</span>
                            <?php if ($p['checked_in_at']): ?>
                                <br><small style="color: #666;"><?= e(date('j M, g:i A', strtotime($p['checked_in_at']))) ?></small>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color: orange;">Registered</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 12px;">
                        <?php if ($p['attendance_status'] !== 'attended'): ?>
                            <form method="POST" class="inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="mark_present">
                                <input type="hidden" name="reg_id" value="<?= (int) $p['reg_id'] ?>">
                                <button type="submit" class="btn" style="padding: 5px 10px; font-size: 0.8rem;">Mark Present</button>
                            </form>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="7" style="padding: 20px; text-align: center;">No participants have registered yet.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<div style="margin-top: 40px; background: #f9f9f9; padding: 20px; border-radius: 8px; border: 1px solid #ddd;">
    <h3 style="color: var(--primary-color); margin-top: 0;">📢 Communicate with Participants</h3>
    <p style="color: #666;">Send an update or reminder to everyone registered for this event.</p>

    <form method="POST" onsubmit="return confirm('Send this message to all participants?');">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="broadcast">
        <label for="broadcast_msg" style="font-weight: bold;">Message:</label>
        <textarea id="broadcast_msg" name="broadcast_msg" rows="3" maxlength="1000" style="width: 100%; margin-top: 5px; padding: 10px; border-radius: 4px; border: 1px solid #ccc;" required placeholder="e.g., Don't forget the event starts tomorrow at 8 AM!"></textarea>
        <br><br>
        <button type="submit" class="btn" style="background-color: #004085;">Send Notification & Email</button>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
