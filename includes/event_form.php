<?php
/**
 * Shared create/edit event form.
 *
 * Expects:
 *   $form           array   current values, keyed by DB column names
 *   $errors         array   validation messages
 *   $submit_label   string  button text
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

<form method="POST" action="" enctype="multipart/form-data" class="card card__body">
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= POSTER_MAX_BYTES ?>">

    <h3><?= icon('sparkle') ?> The basics</h3>
    <div class="form-grid">
        <div class="form-group span-all">
            <label for="event_name">Event Name *</label>
            <input type="text" id="event_name" name="event_name" maxlength="255" value="<?= $val('event_name') ?>" required placeholder="e.g. Inter-Faculty Futsal Championship">
        </div>
        <div class="form-group">
            <label for="type">Event Type *</label>
            <select id="type" name="type" required>
                <?php foreach (EVENT_TYPES as $t): ?>
                    <option value="<?= e($t) ?>"<?= $sel('type', $t) ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="visibility">Visibility *</label>
            <select id="visibility" name="visibility" required>
                <?php foreach (EVENT_VISIBILITY as $v => $label): ?>
                    <option value="<?= e($v) ?>"<?= $sel('visibility', $v) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group span-all">
            <label for="description">Description *</label>
            <textarea id="description" name="description" rows="5" maxlength="5000" required placeholder="What will participants do, learn or win?"><?= $val('description') ?></textarea>
        </div>
    </div>

    <div class="form-section">
        <h3><?= icon('calendar') ?> When &amp; where</h3>
        <div class="form-grid form-grid--3">
            <div class="form-group">
                <label for="event_date">Event Date *</label>
                <input type="date" id="event_date" name="event_date" value="<?= $val('event_date') ?>" required>
            </div>
            <div class="form-group">
                <label for="event_time">Time *</label>
                <input type="time" id="event_time" name="event_time" value="<?= e(substr((string) ($form['event_time'] ?? ''), 0, 5)) ?>" required>
            </div>
            <div class="form-group">
                <label for="close_date">Registration Close Date *</label>
                <input type="date" id="close_date" name="close_date" value="<?= $val('registration_close_date') ?>" required>
            </div>
            <div class="form-group" style="grid-column: span 2">
                <label for="venue">Venue *</label>
                <input type="text" id="venue" name="venue" maxlength="255" value="<?= $val('venue') ?>" required placeholder="e.g. Dewan Canselor, UMS">
            </div>
            <div class="form-group">
                <label for="mode">Mode *</label>
                <select id="mode" name="mode" required>
                    <?php foreach (EVENT_MODES as $m): ?>
                        <option value="<?= e($m) ?>"<?= $sel('mode', $m) ?>><?= e($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <div class="form-section">
        <h3><?= icon('users') ?> Capacity, fee &amp; contact</h3>
        <div class="form-grid">
            <div class="form-group">
                <label for="max_participants">Max Participants</label>
                <input type="number" id="max_participants" name="max_participants" min="1" max="100000" value="<?= $val('max_participants') ?>" placeholder="Leave blank for unlimited">
            </div>
            <div class="form-group">
                <label for="fee">Fee (RM) *</label>
                <input type="number" id="fee" step="0.01" min="0" name="fee" value="<?= $val('fee') ?>" required>
            </div>
            <div class="form-group">
                <label for="contact_person">Contact Person</label>
                <input type="text" id="contact_person" name="contact_person" maxlength="100" value="<?= $val('contact_person') ?>">
            </div>
            <div class="form-group">
                <label for="contact_no">Contact No</label>
                <input type="text" id="contact_no" name="contact_no" maxlength="20" pattern="[0-9+\-\s]{7,20}" value="<?= $val('contact_no') ?>" placeholder="012-3456789">
            </div>
            <div class="form-group span-all">
                <label for="remarks">Remarks / Notes</label>
                <input type="text" id="remarks" name="remarks" maxlength="1000" value="<?= $val('remarks') ?>" placeholder="e.g. Bring your own laptop">
            </div>
        </div>
    </div>

    <div class="form-section">
        <h3><?= icon('sparkle') ?> Poster</h3>
        <div class="row" style="align-items:flex-start">
            <?php if (!empty($current_poster)): ?>
                <img src="<?= e(poster_url($current_poster)) ?>" alt="Current poster" style="width:220px;border-radius:12px;box-shadow:var(--shadow-sm)">
            <?php endif; ?>
            <div class="form-group" style="flex:1;min-width:240px">
                <label for="poster"><?= !empty($current_poster) ? 'Replace poster (optional – leave blank to keep current)' : 'Event Poster' ?></label>
                <input type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/gif,image/webp">
                <span class="field-hint">JPG, PNG, GIF or WEBP, max 2 MB. Landscape 16:9 (e.g. 800×450) looks best.</span>
            </div>
        </div>
    </div>

    <div class="row mt-5">
        <button type="submit" class="btn btn--primary btn--lg"><?= e($submit_label) ?></button>
        <a href="dashboard.php" class="btn btn--ghost">Cancel</a>
    </div>
</form>
