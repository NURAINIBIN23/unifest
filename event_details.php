<?php
require_once __DIR__ . '/includes/init.php';

// 1. Load the event
$event_id = input_int($_GET, 'id');
if ($event_id === null) {
    redirect('index.php');
}

$event = find_event($pdo, $event_id);

// Pending/archived events exist only for their organizer and admins
if (!$event || !can_view_event($event)) {
    abort(404, 'Event not found.');
}

// PRIVACY: University-only events require login
if ($event['visibility'] === 'university' && !is_logged_in()) {
    flash('warning', 'This is a University-only event. Please log in to view it.');
    redirect('login.php');
}

$user_id = current_user_id();
$self    = 'event_details.php?id=' . $event_id;

// 2. Handle actions (all POST + CSRF, then redirect = no resubmission on refresh)
if (is_post()) {
    require_login();
    csrf_verify();
    $action = $_POST['action'] ?? '';

    // --- JOIN ---
    if ($action === 'join') {
        $joined = false;
        try {
            $pdo->beginTransaction();

            // Lock the event row so two people cannot take the last slot at once
            $lock = $pdo->prepare("SELECT * FROM events WHERE id = ?" . sql_for_update());
            $lock->execute([$event_id]);
            $locked_event = $lock->fetch(PDO::FETCH_ASSOC);

            $reg = find_registration($pdo, $user_id, $event_id);

            if ($reg && $reg['status'] !== 'cancelled') {
                flash('info', 'You are already registered for this event.');
            } else {
                [$open, $reason] = registration_status($locked_event, count_active_registrations($pdo, $event_id));
                if (!$open) {
                    flash('error', $reason);
                } elseif ($reg) {
                    // Re-joining after cancelling: reuse the row (unique user+event)
                    // with a NEW check-in code, so an old screenshot stops working
                    $pdo->prepare("UPDATE registrations SET status = 'confirmed', registration_date = CURRENT_TIMESTAMP,
                                          checkin_code = ?, checked_in_at = NULL WHERE id = ?")
                        ->execute([generate_checkin_code($pdo), $reg['id']]);
                    $joined = true;
                } else {
                    $pdo->prepare("INSERT INTO registrations (user_id, event_id, checkin_code) VALUES (?, ?, ?)")
                        ->execute([$user_id, $event_id, generate_checkin_code($pdo)]);
                    $joined = true;
                }
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (!is_duplicate_key($e)) {
                throw $e;
            }
            flash('info', 'You are already registered for this event.'); // double-click
        }

        if ($joined) {
            // Notify the participant
            $msg = "Registration Confirmed: You have successfully joined '" . $event['event_name'] . "'.";
            addNotification($pdo, $user_id, $msg);
            sendEmail($_SESSION['user_email'] ?? '', 'Event Registration', $msg);

            // Notify the organizer
            $orgMsg = "New Participant: " . $_SESSION['user_name'] . " joined your event '" . $event['event_name'] . "'.";
            addNotification($pdo, $event['organizer_id'], $orgMsg);

            flash('success', 'Successfully registered!');
        }
    }

    // --- CANCEL ---
    elseif ($action === 'cancel') {
        $reg = find_registration($pdo, $user_id, $event_id);

        if (!$reg || $reg['status'] !== 'confirmed') {
            flash('error', 'You do not have an active registration to cancel.');
        } elseif ($event['event_date'] < date('Y-m-d')) {
            flash('error', 'You cannot cancel after the event has taken place.');
        } else {
            // Keep the row (history) but free the slot; the check-in code
            // is cleared so it can no longer be used at the door
            $pdo->prepare("UPDATE registrations SET status = 'cancelled', checkin_code = NULL WHERE id = ?")->execute([$reg['id']]);
            flash('success', 'Registration cancelled.');
        }
    }

    // --- FEEDBACK ---
    elseif ($action === 'feedback') {
        $reg     = find_registration($pdo, $user_id, $event_id);
        $rating  = input_int($_POST, 'rating', 1, 5);
        $comment = trim((string) ($_POST['comment'] ?? ''));

        if (!$reg || $reg['status'] === 'cancelled') {
            flash('error', 'Only registered participants can leave feedback.');
        } elseif ($event['event_date'] > date('Y-m-d')) {
            flash('error', 'Feedback opens once the event has taken place.');
        } elseif ($rating === null) {
            flash('error', 'Please choose a rating from 1 to 5.');
        } elseif (str_len($comment) > 1000) {
            flash('error', 'Comments must be at most 1000 characters.');
        } else {
            try {
                $pdo->prepare("INSERT INTO feedback (event_id, user_id, rating, comment) VALUES (?, ?, ?, ?)")
                    ->execute([$event_id, $user_id, $rating, $comment === '' ? null : $comment]);
                flash('success', 'Thank you for your feedback!');
            } catch (PDOException $e) {
                if (!is_duplicate_key($e)) {
                    throw $e;
                }
                flash('info', 'You have already submitted feedback for this event.');
            }
        }
    }

    redirect($self);
}

// 3. Data for display
$taken = count_active_registrations($pdo, $event_id);
[$is_open, $closed_reason] = registration_status($event, $taken);

$registration = $user_id ? find_registration($pdo, $user_id, $event_id) : null;
$is_registered = $registration && $registration['status'] !== 'cancelled';
// Rows created before migration 004 get their code on first view
$checkin_code = $is_registered ? ensure_checkin_code($pdo, $registration) : null;

$has_feedback = false;
if ($user_id) {
    $fb = $pdo->prepare("SELECT 1 FROM feedback WHERE user_id = ? AND event_id = ?");
    $fb->execute([$user_id, $event_id]);
    $has_feedback = (bool) $fb->fetchColumn();
}

$event_has_happened = $event['event_date'] <= date('Y-m-d');
$can_cancel = $is_registered && $registration['status'] === 'confirmed' && $event['event_date'] >= date('Y-m-d');

$page_title = $event['event_name'];
require __DIR__ . '/includes/header.php';
?>

<?php if ($event['status'] !== 'approved'): ?>
    <div class="flash flash--warning" role="status">
        This event is <strong><?= e($event['status']) ?></strong> and is only visible to you<?= has_role('admin') ? ' (admin)' : ' and the admins' ?>.
    </div>
<?php endif; ?>

<div style="display: flex; gap: 30px; flex-wrap: wrap;">
    <div style="flex: 1; min-width: 300px;">
        <img src="<?= e(poster_url($event['poster'])) ?>" alt="Poster for <?= e($event['event_name']) ?>" style="width: 100%; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
    </div>

    <div style="flex: 2;">
        <h1 style="color: var(--primary-color); margin-top: 0;"><?= e($event['event_name']) ?></h1>
        <p style="color: #666;">Organized by: <strong><?= e($event['organizer_name']) ?></strong></p>

        <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
            <p><strong>Date:</strong> <?= e($event['event_date']) ?> at <?= e($event['event_time']) ?></p>
            <p><strong>Venue:</strong> <?= e($event['venue']) ?> (<?= e($event['mode']) ?>)</p>
            <p><strong>Fee:</strong> RM <?= e($event['fee']) ?></p>
            <p><strong>Category:</strong> <?= e($event['type']) ?></p>
            <p><strong>Registration closes:</strong> <?= e($event['registration_close_date']) ?></p>
            <p><strong>Slots:</strong>
                <?= capacity_badge($event['max_participants'], $taken) ?>
                <?php if ($event['max_participants'] === null): ?>
                    Unlimited (<?= $taken ?> registered)
                <?php else: ?>
                    <?= $taken ?> / <?= (int) $event['max_participants'] ?> taken
                <?php endif; ?>
            </p>
        </div>

        <h3>Description</h3>
        <p style="line-height: 1.6;"><?= nl2br(e($event['description'])) ?></p>

        <hr style="margin: 20px 0;">

        <?php if ($user_id): ?>
            <?php if ($is_registered): ?>
                <div style="padding: 15px; background: #d4edda; color: #155724; border-radius: 5px; margin-bottom: 15px;">
                    ✅ You are registered for this event<?= $registration['status'] === 'attended' ? ' (attendance recorded)' : '' ?>.
                </div>

                <?php if ($registration['status'] === 'confirmed' && $checkin_code): ?>
                    <div class="checkin-ticket">
                        <span class="checkin-ticket__label">Your check-in code</span>
                        <span class="checkin-ticket__code"><?= e(format_checkin_code($checkin_code)) ?></span>
                        <span class="checkin-ticket__hint">Show this code to the organizer when you arrive.</span>
                    </div>
                <?php elseif ($registration['status'] === 'attended' && !empty($registration['checked_in_at'])): ?>
                    <p class="checkin-ticket__hint">Checked in on <?= e(date('j M Y, g:i A', strtotime($registration['checked_in_at']))) ?>.</p>
                <?php endif; ?>

                <div style="margin-top: 20px; border: 1px solid #ddd; padding: 20px; border-radius: 8px;">
                    <h3>Rate & Review</h3>
                    <?php if ($has_feedback): ?>
                        <p style="color: green;">You have already submitted feedback for this event. Thank you!</p>
                    <?php elseif (!$event_has_happened): ?>
                        <p style="color: #666;">Feedback opens once the event has taken place.</p>
                    <?php else: ?>
                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="feedback">
                            <label for="rating">Rating:</label>
                            <select id="rating" name="rating" required style="width: 160px; margin-bottom: 10px;">
                                <?php for ($r = 5; $r >= 1; $r--): ?>
                                    <option value="<?= $r ?>"><?= str_repeat('⭐', $r) ?> (<?= $r ?>)</option>
                                <?php endfor; ?>
                            </select>
                            <br>
                            <label for="comment">Comment:</label>
                            <textarea id="comment" name="comment" rows="3" maxlength="1000" style="width: 100%; margin-bottom: 10px;" placeholder="How was the event?"></textarea>
                            <button type="submit" class="btn">Submit Feedback</button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ($can_cancel): ?>
                    <form method="POST" style="margin-top: 20px;" onsubmit="return confirm('Cancel your registration for this event?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="btn" style="background: #dc3545;">Cancel Registration</button>
                    </form>
                <?php endif; ?>

            <?php elseif ($is_open): ?>
                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="join">
                    <button type="submit" class="btn" style="width: 100%; padding: 15px; font-size: 1.2rem;">Register for Event</button>
                </form>
            <?php else: ?>
                <div style="padding: 15px; background: #eee; color: #555; border-radius: 5px;">
                    <?= e($closed_reason) ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div style="padding: 15px; background: #fff3cd; color: #856404; border-radius: 5px;">
                Please <a href="login.php" style="font-weight: bold; color: #856404;">Login</a> to register for this event.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
