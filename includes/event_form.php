<?php
/**
 * Shared create/edit event form (replaces two copies of the same markup).
 *
 * Expects:
 *   $form          array  current values, keyed by DB column names
 *   $errors        array  validation messages
 *   $submit_label  string button text
 *   $current_poster ?string existing poster file name (edit only)
 */
$val = static fn(string $k): string => e($form[$k] ?? '');
$sel = static fn(string $k, string $v): string => (string) ($form[$k] ?? '') === $v ? ' selected' : '';
?>
<?php if (!empty($errors)): ?>
    <ul class="form-errors" role="alert">
        <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="POST" action="" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= POSTER_MAX_BYTES ?>">

    <div style="display:flex; gap: 20px;">
        <div class="form-group" style="flex:1;">
            <label for="event_name">Event Name *</label>
            <input type="text" id="event_name" name="event_name" maxlength="255" value="<?= $val('event_name') ?>" required>
        </div>
        <div class="form-group" style="flex:1;">
            <label for="type">Event Type *</label>
            <select id="type" name="type" required>
                <?php foreach (EVENT_TYPES as $t): ?>
                    <option value="<?= e($t) ?>"<?= $sel('type', $t) ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-group">
        <label for="description">Description *</label>
        <textarea id="description" name="description" rows="4" maxlength="5000" required><?= $val('description') ?></textarea>
    </div>

    <div style="display:flex; gap: 20px;">
        <div class="form-group" style="flex:1;">
            <label for="venue">Venue *</label>
            <input type="text" id="venue" name="venue" maxlength="255" value="<?= $val('venue') ?>" required>
        </div>
        <div class="form-group" style="flex:1;">
            <label for="mode">Mode *</label>
            <select id="mode" name="mode" required>
                <?php foreach (EVENT_MODES as $m): ?>
                    <option value="<?= e($m) ?>"<?= $sel('mode', $m) ?>><?= e($m) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="flex:1;">
            <label for="visibility">Visibility *</label>
            <select id="visibility" name="visibility" required>
                <?php foreach (EVENT_VISIBILITY as $v => $label): ?>
                    <option value="<?= e($v) ?>"<?= $sel('visibility', $v) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div style="display:flex; gap: 20px;">
        <div class="form-group" style="flex:1;">
            <label for="event_date">Event Date *</label>
            <input type="date" id="event_date" name="event_date" value="<?= $val('event_date') ?>" required>
        </div>
        <div class="form-group" style="flex:1;">
            <label for="event_time">Time *</label>
            <input type="time" id="event_time" name="event_time" value="<?= e(substr((string) ($form['event_time'] ?? ''), 0, 5)) ?>" required>
        </div>
        <div class="form-group" style="flex:1;">
            <label for="close_date">Registration Close Date *</label>
            <input type="date" id="close_date" name="close_date" value="<?= $val('registration_close_date') ?>" required>
        </div>
    </div>

    <div style="display:flex; gap: 20px;">
        <div class="form-group" style="flex:1;">
            <label for="contact_person">Contact Person</label>
            <input type="text" id="contact_person" name="contact_person" maxlength="100" value="<?= $val('contact_person') ?>">
        </div>
        <div class="form-group" style="flex:1;">
            <label for="contact_no">Contact No</label>
            <input type="text" id="contact_no" name="contact_no" maxlength="20" pattern="[0-9+\-\s]{7,20}" value="<?= $val('contact_no') ?>">
        </div>
    </div>

    <div style="display:flex; gap: 20px;">
        <div class="form-group" style="flex:1;">
            <label for="max_participants">Max Participants (blank = unlimited)</label>
            <input type="number" id="max_participants" name="max_participants" min="1" max="100000" value="<?= $val('max_participants') ?>">
        </div>
        <div class="form-group" style="flex:1;">
            <label for="fee">Fee (RM) *</label>
            <input type="number" id="fee" step="0.01" min="0" name="fee" value="<?= $val('fee') ?>" required>
        </div>
    </div>

    <div class="form-group">
        <label for="poster">
            <?= !empty($current_poster) ? 'Update Event Poster (optional – leave blank to keep current)' : 'Event Poster (JPG, PNG, GIF or WEBP, max 2 MB)' ?>
        </label>
        <?php if (!empty($current_poster)): ?>
            <br>
            <img src="<?= e(poster_url($current_poster)) ?>" alt="Current poster" style="height: 100px; margin-bottom: 10px;">
        <?php endif; ?>
        <input type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/gif,image/webp">
    </div>

    <div class="form-group">
        <label for="remarks">Remarks / Notes</label>
        <input type="text" id="remarks" name="remarks" maxlength="1000" value="<?= $val('remarks') ?>">
    </div>

    <button type="submit" class="btn"><?= e($submit_label) ?></button>
    <a href="dashboard.php" style="margin-left:10px; color:#666;">Cancel</a>
</form>
