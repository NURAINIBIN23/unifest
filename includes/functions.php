<?php
/**
 * UniFest domain helpers (loaded automatically by includes/init.php).
 *
 *   Notifications ..... addNotification(), sendEmail()
 *   Events ............ find_event(), can_manage_event(), can_view_event(),
 *                       count_active_registrations(), find_registration(),
 *                       registration_status(), validate_event_input()
 *   Event search ...... search_events()                          (CR-002)
 *   Capacity .......... capacity_info(), capacity_badge()        (CR-002)
 *   Check-in codes .... generate_checkin_code(), ensure_checkin_code(),
 *                       normalise_checkin_code(), format_checkin_code(),
 *                       check_in_by_code()                       (CR-002)
 *   Posters ........... handle_poster_upload(), delete_poster_file(), poster_url()
 *   Users ............. role_to_category(), validate_password()
 *   Login throttling .. login_is_throttled(), record_failed_login(), clear_failed_logins()
 *   Misc .............. str_len(), sql_for_update(), is_duplicate_key()
 */

// ---------------------------------------------------------------------------
// Constants shared by forms and validation
// ---------------------------------------------------------------------------
// Must match the events.type enum. Academic, Cultural and Volunteering were
// added by migrations/003_seed_demo_data.sql.
const EVENT_TYPES = ['Workshop', 'Seminar', 'Competition', 'Festival', 'Sport', 'Course',
                     'Academic', 'Cultural', 'Volunteering'];
const EVENT_MODES = ['Physical', 'Online', 'Hybrid'];
const EVENT_VISIBILITY = [
    'public'     => 'Public (Everyone)',
    'university' => 'University Only (Login Required)',
];

const PASSWORD_MIN_LENGTH = 8;

const POSTER_MAX_BYTES = 2 * 1024 * 1024; // 2 MB
const POSTER_TYPES = [                    // real MIME type => saved extension
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];
const POSTER_PLACEHOLDER = 'assets/default-poster.png';

const LOGIN_MAX_FAILURES_PER_EMAIL = 5;   // within LOGIN_WINDOW_SECONDS
const LOGIN_MAX_FAILURES_PER_IP    = 20;
const LOGIN_WINDOW_SECONDS         = 15 * 60;

// CR-002: event search, capacity badges, check-in codes
const EVENT_WHEN = [               // index.php "When" filter
    'all'      => 'Any date',
    'upcoming' => 'Upcoming',
    'past'     => 'Past events',
];
const EVENT_SORTS = [              // index.php "Sort by" choices
    'date'    => 'Date (soonest first)',
    'newest'  => 'Recently added',
    'popular' => 'Most registrations',
    'seats'   => 'Most seats left',
];
const CAPACITY_LOW_SHARE   = 0.2;  // "Few seats left" at or under 20% remaining
const CHECKIN_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I
const CHECKIN_CODE_LENGTH   = 8;   // matches registrations.checkin_code CHAR(8)

// ===========================================================================
// NOTIFICATIONS
// ===========================================================================

/** Create an in-system notification. */
function addNotification($pdo, $user_id, $message)
{
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->execute([$user_id, $message]);
}

/**
 * SIMULATE sending an email by appending to storage/email_log.txt.
 * The log now lives in storage/ (blocked from the web by .htaccess)
 * instead of the web root, because it contains users' email addresses.
 */
function sendEmail($to, $subject, $body)
{
    $dir = APP_ROOT . '/storage';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    // Strip line breaks from header-like fields (log/header injection).
    $to      = str_replace(["\r", "\n"], ' ', (string) $to);
    $subject = str_replace(["\r", "\n"], ' ', (string) $subject);

    $entry  = "----------- EMAIL SENT [" . date('Y-m-d H:i:s') . "] -----------\n";
    $entry .= "To: $to\n";
    $entry .= "Subject: $subject\n";
    $entry .= "Body: $body\n";
    $entry .= "------------------------------------------------------\n\n";
    file_put_contents($dir . '/email_log.txt', $entry, FILE_APPEND | LOCK_EX);
}

// ===========================================================================
// MISC
// ===========================================================================

/** Multibyte-safe string length (names may contain non-ASCII characters). */
function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

/** " FOR UPDATE" row lock on MySQL/MariaDB (omitted on drivers without it). */
function sql_for_update(): string
{
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
}

/** True when a PDOException is a UNIQUE/duplicate-key violation. */
function is_duplicate_key(PDOException $e): bool
{
    return $e->getCode() === '23000'
        && (str_contains($e->getMessage(), '1062') || stripos($e->getMessage(), 'unique') !== false);
}

/** Valid calendar date in Y-m-d format. */
function is_valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

/** Valid time in H:i or H:i:s format. Returns normalised H:i:s or null. */
function normalise_time(string $value): ?string
{
    foreach (['H:i', 'H:i:s'] as $format) {
        $t = DateTime::createFromFormat('!' . $format, $value);
        if ($t !== false && $t->format($format) === $value) {
            return $t->format('H:i:s');
        }
    }
    return null;
}

// ===========================================================================
// EVENTS
// ===========================================================================

/** Event row with organizer_name, or null. */
function find_event(PDO $pdo, int $event_id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT events.*, users.name AS organizer_name
           FROM events
           JOIN users ON events.organizer_id = users.id
          WHERE events.id = ?"
    );
    $stmt->execute([$event_id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
    return $event ?: null;
}

/** Admins manage every event; organizers manage their own. */
function can_manage_event(array $event): bool
{
    return has_role('admin') || (int) $event['organizer_id'] === current_user_id();
}

/**
 * Approved events are visible to everyone (subject to the university/login
 * rule handled by the page). Pending and archived events are visible only
 * to their organizer and admins.
 */
function can_view_event(array $event): bool
{
    return $event['status'] === 'approved' || (is_logged_in() && can_manage_event($event));
}

/** Registrations that take up a slot (confirmed or attended). */
function count_active_registrations(PDO $pdo, int $event_id): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM registrations
          WHERE event_id = ? AND status IN ('confirmed', 'attended')"
    );
    $stmt->execute([$event_id]);
    return (int) $stmt->fetchColumn();
}

/** A user's registration row for an event (any status), or null. */
function find_registration(PDO $pdo, int $user_id, int $event_id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM registrations WHERE user_id = ? AND event_id = ?");
    $stmt->execute([$user_id, $event_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Can new participants join right now?
 * @return array{0: bool, 1: string} [isOpen, reason shown when closed]
 */
function registration_status(array $event, int $taken): array
{
    $today = date('Y-m-d');

    if ($event['status'] !== 'approved') {
        return [false, 'This event is not open for registration.'];
    }
    if ($event['event_date'] < $today) {
        return [false, 'This event has already taken place.'];
    }
    if ($event['registration_close_date'] < $today) {
        return [false, 'Registration closed on ' . $event['registration_close_date'] . '.'];
    }
    if ($event['max_participants'] !== null && $taken >= (int) $event['max_participants']) {
        return [false, 'This event is full.'];
    }
    return [true, ''];
}

// ===========================================================================
// EVENT SEARCH (CR-002)
// ===========================================================================

/**
 * Approved events matching the home-page filters, each with a `taken`
 * column (registrations that hold a seat: confirmed or attended).
 *
 * @param array $f Raw filters, usually $_GET:
 *                 search, category, mode, when, seats (1 = only with seats), sort
 * @param bool  $guest Guests only see public events.
 * @return array{0: array, 1: array} [events, cleaned filters for the form]
 */
function search_events(PDO $pdo, array $f, bool $guest): array
{
    $clean = [
        'search'   => trim((string) ($f['search'] ?? '')),
        'category' => (string) ($f['category'] ?? ''),
        'mode'     => (string) ($f['mode'] ?? ''),
        'when'     => (string) ($f['when'] ?? 'all'),
        'seats'    => ($f['seats'] ?? '') === '1',
        'sort'     => (string) ($f['sort'] ?? 'date'),
    ];
    // Unknown values are ignored instead of reaching SQL
    if (str_len($clean['search']) > 100) {
        $clean['search'] = function_exists('mb_substr')
            ? mb_substr($clean['search'], 0, 100, 'UTF-8')
            : substr($clean['search'], 0, 100);
    }
    if (!in_array($clean['category'], EVENT_TYPES, true)) {
        $clean['category'] = '';
    }
    if (!in_array($clean['mode'], EVENT_MODES, true)) {
        $clean['mode'] = '';
    }
    if (!array_key_exists($clean['when'], EVENT_WHEN)) {
        $clean['when'] = 'all';
    }
    if (!array_key_exists($clean['sort'], EVENT_SORTS)) {
        $clean['sort'] = 'date';
    }

    // Inner query: one row per approved event + its seat count
    $sql = "SELECT * FROM (
                SELECT e.*,
                       (SELECT COUNT(*) FROM registrations r
                         WHERE r.event_id = e.id
                           AND r.status IN ('confirmed', 'attended')) AS taken
                  FROM events e
                 WHERE e.status = 'approved'
            ) ev WHERE 1 = 1";
    $params = [];

    if ($guest) {
        $sql .= " AND ev.visibility = 'public'";
    }
    if ($clean['search'] !== '') {
        // Name OR venue; LIKE wildcards typed by the user match literally
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $clean['search']) . '%';
        $sql .= " AND (ev.event_name LIKE ? ESCAPE '!' OR ev.venue LIKE ? ESCAPE '!')";
        $params[] = $like;
        $params[] = $like;
    }
    if ($clean['category'] !== '') {
        $sql .= " AND ev.type = ?";
        $params[] = $clean['category'];
    }
    if ($clean['mode'] !== '') {
        $sql .= " AND ev.mode = ?";
        $params[] = $clean['mode'];
    }
    if ($clean['when'] === 'upcoming') {
        $sql .= " AND ev.event_date >= ?";
        $params[] = date('Y-m-d'); // PHP date = UMS time (init.php)
    } elseif ($clean['when'] === 'past') {
        $sql .= " AND ev.event_date < ?";
        $params[] = date('Y-m-d');
    }
    if ($clean['seats']) {
        $sql .= " AND (ev.max_participants IS NULL OR ev.taken < ev.max_participants)";
    }

    $sql .= match ($clean['sort']) {
        'newest'  => " ORDER BY ev.id DESC",
        'popular' => " ORDER BY ev.taken DESC, ev.event_date ASC",
        // Unlimited events first, then by seats remaining
        'seats'   => " ORDER BY (ev.max_participants IS NULL) DESC,
                                (ev.max_participants - ev.taken) DESC, ev.event_date ASC",
        default   => " ORDER BY ev.event_date ASC, ev.event_time ASC",
    };

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return [$stmt->fetchAll(PDO::FETCH_ASSOC), $clean];
}

// ===========================================================================
// CAPACITY BADGES (CR-002)
// ===========================================================================

/**
 * Seat status for an event.
 * @return array{level: string, label: string, left: ?int}
 *         level: unlimited | open | low | full
 */
function capacity_info($max, int $taken): array
{
    if ($max === null || $max === '') {
        return ['level' => 'unlimited', 'label' => 'Open entry', 'left' => null];
    }
    $max  = (int) $max;
    $left = max(0, $max - $taken);

    if ($left === 0) {
        return ['level' => 'full', 'label' => 'Full', 'left' => 0];
    }
    if ($left <= max(1, (int) floor($max * CAPACITY_LOW_SHARE))) {
        return ['level' => 'low', 'label' => $left . ($left === 1 ? ' seat' : ' seats') . ' left', 'left' => $left];
    }
    return ['level' => 'open', 'label' => $left . ' of ' . $max . ' seats left', 'left' => $left];
}

/** Badge HTML (escaped) for an event's capacity. CSS: .cap-badge--<level> */
function capacity_badge($max, int $taken): string
{
    $c = capacity_info($max, $taken);
    return '<span class="cap-badge cap-badge--' . e($c['level']) . '">' . e($c['label']) . '</span>';
}

// ===========================================================================
// CHECK-IN CODES (CR-002, column added by migrations/004_checkin_codes.sql)
// ===========================================================================

/** A new random code that no registration uses yet. */
function generate_checkin_code(PDO $pdo): string
{
    $exists = $pdo->prepare("SELECT 1 FROM registrations WHERE checkin_code = ?");
    $last   = strlen(CHECKIN_CODE_ALPHABET) - 1;

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $code = '';
        for ($i = 0; $i < CHECKIN_CODE_LENGTH; $i++) {
            $code .= CHECKIN_CODE_ALPHABET[random_int(0, $last)];
        }
        $exists->execute([$code]);
        if (!$exists->fetchColumn()) {
            return $code;
        }
    }
    throw new RuntimeException('Could not generate a unique check-in code.');
}

/**
 * The registration's code, creating one for rows made before migration 004.
 * Cancelled registrations have no usable code.
 */
function ensure_checkin_code(PDO $pdo, array $registration): ?string
{
    if ($registration['status'] === 'cancelled') {
        return null;
    }
    if (!empty($registration['checkin_code'])) {
        return $registration['checkin_code'];
    }
    $code = generate_checkin_code($pdo);
    $pdo->prepare("UPDATE registrations SET checkin_code = ? WHERE id = ? AND checkin_code IS NULL")
        ->execute([$code, $registration['id']]);
    return $code;
}

/** "abcd-efgh " -> "ABCDEFGH"; null when it cannot be a valid code. */
function normalise_checkin_code(string $input): ?string
{
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input));
    if (strlen($code) !== CHECKIN_CODE_LENGTH) {
        return null;
    }
    // Every character must come from the alphabet (rejects 0, O, 1, I)
    return strspn($code, CHECKIN_CODE_ALPHABET) === CHECKIN_CODE_LENGTH ? $code : null;
}

/** "ABCDEFGH" -> "ABCD-EFGH" for display. */
function format_checkin_code(string $code): string
{
    return substr($code, 0, 4) . '-' . substr($code, 4);
}

/**
 * Check a participant in by the code they show at the door.
 * Only codes belonging to THIS event work, so an organizer cannot check
 * in registrations of someone else's event.
 *
 * @return array{0: bool, 1: string} [success, message for flash()]
 */
function check_in_by_code(PDO $pdo, int $event_id, string $input): array
{
    $code = normalise_checkin_code($input);
    if ($code === null) {
        return [false, 'That is not a valid check-in code. Codes have 8 characters (letters and digits 2-9, no O or I), e.g. ABCD-EF23.'];
    }

    $stmt = $pdo->prepare(
        "SELECT r.id, r.status, r.checked_in_at, u.name
           FROM registrations r
           JOIN users u ON r.user_id = u.id
          WHERE r.checkin_code = ? AND r.event_id = ?"
    );
    $stmt->execute([$code, $event_id]);
    $reg = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reg) {
        return [false, 'No registration for this event has code ' . format_checkin_code($code) . '.'];
    }
    if ($reg['status'] === 'cancelled') {
        return [false, $reg['name'] . ' cancelled their registration.'];
    }
    if ($reg['status'] === 'attended') {
        $when = $reg['checked_in_at'] ? ' at ' . date('j M Y, g:i A', strtotime($reg['checked_in_at'])) : '';
        return [false, $reg['name'] . ' is already checked in' . $when . '.'];
    }

    $upd = $pdo->prepare(
        "UPDATE registrations SET status = 'attended', checked_in_at = ?
          WHERE id = ? AND status = 'confirmed'"
    );
    $upd->execute([date('Y-m-d H:i:s'), $reg['id']]);

    return $upd->rowCount()
        ? [true, $reg['name'] . ' is checked in.']
        : [false, 'That registration could not be updated. Please try again.'];
}

/**
 * Validate the create/edit event form.
 *
 * @param array $in            Usually $_POST.
 * @param bool  $requireFuture New events must not be dated in the past.
 * @return array{0: array, 1: string[]} [clean data (DB column names), errors]
 */
function validate_event_input(array $in, bool $requireFuture): array
{
    $str = static fn(string $k): string => trim((string) ($in[$k] ?? ''));
    $errors = [];

    $data = [
        'event_name'              => $str('event_name'),
        'type'                    => $str('type'),
        'description'             => $str('description'),
        'venue'                   => $str('venue'),
        'mode'                    => $str('mode'),
        'visibility'              => $str('visibility'),
        'event_date'              => $str('event_date'),
        'event_time'              => $str('event_time'),
        'registration_close_date' => $str('close_date'),
        'contact_person'          => $str('contact_person'),
        'contact_no'              => $str('contact_no'),
        'max_participants'        => $str('max_participants'),
        'fee'                     => $str('fee'),
        'remarks'                 => $str('remarks'),
    ];

    // Required text with length limits (match the DB column sizes)
    if ($data['event_name'] === '' || str_len($data['event_name']) > 255) {
        $errors[] = 'Event name is required (max 255 characters).';
    }
    if ($data['description'] === '' || str_len($data['description']) > 5000) {
        $errors[] = 'Description is required (max 5000 characters).';
    }
    if ($data['venue'] === '' || str_len($data['venue']) > 255) {
        $errors[] = 'Venue is required (max 255 characters).';
    }
    if (str_len($data['contact_person']) > 100) {
        $errors[] = 'Contact person must be at most 100 characters.';
    }
    if ($data['contact_no'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $data['contact_no'])) {
        $errors[] = 'Contact number may only contain digits, spaces, + and - (7–20 characters).';
    }
    if (str_len($data['remarks']) > 1000) {
        $errors[] = 'Remarks must be at most 1000 characters.';
    }

    // Choices must match the DB enums
    if (!in_array($data['type'], EVENT_TYPES, true)) {
        $errors[] = 'Please choose a valid event type.';
    }
    if (!in_array($data['mode'], EVENT_MODES, true)) {
        $errors[] = 'Please choose a valid mode.';
    }
    if (!array_key_exists($data['visibility'], EVENT_VISIBILITY)) {
        $errors[] = 'Please choose a valid visibility.';
    }

    // Dates and time
    $datesOk = true;
    if (!is_valid_date($data['event_date'])) {
        $errors[] = 'Please enter a valid event date.';
        $datesOk = false;
    }
    if (!is_valid_date($data['registration_close_date'])) {
        $errors[] = 'Please enter a valid registration close date.';
        $datesOk = false;
    }
    $time = normalise_time($data['event_time']);
    if ($time === null) {
        $errors[] = 'Please enter a valid event time.';
    } else {
        $data['event_time'] = $time;
    }
    if ($datesOk) {
        if ($data['registration_close_date'] > $data['event_date']) {
            $errors[] = 'Registration must close on or before the event date.';
        }
        if ($requireFuture && $data['event_date'] < date('Y-m-d')) {
            $errors[] = 'The event date cannot be in the past.';
        }
    }

    // Numbers
    if ($data['max_participants'] === '') {
        $data['max_participants'] = null; // unlimited
    } else {
        $max = filter_var($data['max_participants'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
        if ($max === false) {
            $errors[] = 'Max participants must be a whole number from 1 to 100000 (or left blank for unlimited).';
        } else {
            $data['max_participants'] = $max;
        }
    }
    if ($data['fee'] === '') {
        $data['fee'] = '0';
    }
    if (!is_numeric($data['fee']) || (float) $data['fee'] < 0 || (float) $data['fee'] > 99999999.99) {
        $errors[] = 'Fee must be a number of 0 or more.';
    } else {
        $data['fee'] = number_format((float) $data['fee'], 2, '.', '');
    }

    return [$data, $errors];
}

// ===========================================================================
// POSTER UPLOADS
// ===========================================================================

/**
 * Validate and store an uploaded poster.
 *  - checks the REAL file type (finfo + getimagesize), not the extension
 *  - max 2 MB
 *  - saves under a random name, so user-supplied file names never reach
 *    the file system or HTML (fixes the stored-XSS via file name)
 *
 * @return array{name: ?string, error: ?string}
 *         name is null when no file was chosen.
 */
function handle_poster_upload(?array $file): array
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['name' => null, 'error' => null];
    }
    if (is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $tooBig = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
        return ['name' => null, 'error' => $tooBig ? 'The poster is too large (max 2 MB).' : 'The poster could not be uploaded. Please try again.'];
    }
    if ($file['size'] > POSTER_MAX_BYTES) {
        return ['name' => null, 'error' => 'The poster is too large (max 2 MB).'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(POSTER_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return ['name' => null, 'error' => 'The poster must be a JPG, PNG, GIF or WEBP image.'];
    }

    $dir = APP_ROOT . '/assets/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(16)) . '.' . POSTER_TYPES[$mime];

    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return ['name' => null, 'error' => 'The poster could not be saved. Check the uploads folder permissions.'];
    }
    return ['name' => $name, 'error' => null];
}

/** Delete a stored poster file (only ever inside assets/uploads). */
function delete_poster_file(?string $name): void
{
    if ($name === null || $name === '') {
        return;
    }
    $dir  = realpath(APP_ROOT . '/assets/uploads');
    $path = realpath(APP_ROOT . '/assets/uploads/' . basename($name));
    if ($dir && $path && str_starts_with($path, $dir . DIRECTORY_SEPARATOR) && is_file($path)) {
        unlink($path);
    }
}

/** URL for an event poster, or the local placeholder if missing. */
function poster_url(?string $name): string
{
    if ($name === null || $name === '' || !is_file(APP_ROOT . '/assets/uploads/' . basename($name))) {
        return POSTER_PLACEHOLDER;
    }
    // rawurlencode keeps older names (spaces, emoji, quotes) safe in URLs
    return 'assets/uploads/' . rawurlencode(basename($name));
}

// ===========================================================================
// USERS
// ===========================================================================

/** users.category must match the role (both columns are NOT NULL enums). */
function role_to_category(string $role): string
{
    return ['admin' => 'Admin', 'staff' => 'Staff', 'student' => 'Student'][$role] ?? 'Public';
}

/** @return string[] errors (empty when the password is acceptable) */
function validate_password(string $password, string $confirm): array
{
    $errors = [];
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Password must be at most 72 characters long.'; // bcrypt limit
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must contain at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    return $errors;
}

// ===========================================================================
// LOGIN THROTTLING  (table created by migrations/002_login_attempts.sql)
// ===========================================================================
// If the table does not exist yet these functions log the problem and allow
// the login, so forgetting the migration never locks everyone out.

function login_is_throttled(PDO $pdo, string $email, string $ip): bool
{
    try {
        $since = time() - LOGIN_WINDOW_SECONDS;
        $stmt = $pdo->prepare(
            "SELECT
                SUM(CASE WHEN email = ? THEN 1 ELSE 0 END)      AS by_email,
                SUM(CASE WHEN ip_address = ? THEN 1 ELSE 0 END) AS by_ip
               FROM login_attempts
              WHERE attempted_at > ? AND (email = ? OR ip_address = ?)"
        );
        $stmt->execute([$email, $ip, $since, $email, $ip]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) $row['by_email'] >= LOGIN_MAX_FAILURES_PER_EMAIL
            || (int) $row['by_ip'] >= LOGIN_MAX_FAILURES_PER_IP;
    } catch (PDOException $e) {
        error_log('UniFest login throttle unavailable: ' . $e->getMessage());
        return false;
    }
}

function record_failed_login(PDO $pdo, string $email, string $ip): void
{
    try {
        $pdo->prepare("INSERT INTO login_attempts (email, ip_address, attempted_at) VALUES (?, ?, ?)")
            ->execute([substr($email, 0, 100), substr($ip, 0, 45), time()]);
        // Housekeeping: forget attempts older than a day
        $pdo->prepare("DELETE FROM login_attempts WHERE attempted_at < ?")->execute([time() - 86400]);
    } catch (PDOException $e) {
        error_log('UniFest login throttle unavailable: ' . $e->getMessage());
    }
}

function clear_failed_logins(PDO $pdo, string $email): void
{
    try {
        $pdo->prepare("DELETE FROM login_attempts WHERE email = ?")->execute([$email]);
    } catch (PDOException $e) {
        error_log('UniFest login throttle unavailable: ' . $e->getMessage());
    }
}
