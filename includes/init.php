<?php
/**
 * UniFest bootstrap – include this FIRST on every page:
 *
 *     require_once __DIR__ . '/includes/init.php';
 *
 * It replaces the per-page `require 'config/db.php'; session_start();`
 * boilerplate and provides shared helpers for:
 *   - escaping output ............ e()
 *   - redirects / request helpers  redirect(), is_post()
 *   - authentication ............. login_user(), logout_user(), is_logged_in(),
 *                                  current_user_id(), current_user_role(),
 *                                  has_role(), require_login(), require_role()
 *   - flash messages ............. flash(), get_flashes(), render_flashes()
 *   - CSRF protection ............ csrf_token(), csrf_field(), csrf_verify()
 *   - misc ....................... db(), input_int(), abort()
 *
 * Domain helpers (events, uploads, validation) live in includes/functions.php.
 *
 * Branch: refactor-db-security
 */

declare(strict_types=1);

if (defined('UNIFEST_INIT')) {
    return; // already bootstrapped
}
define('UNIFEST_INIT', true);
define('APP_ROOT', dirname(__DIR__));

// All date rules (registration close date, "event has passed") use UMS time,
// whatever timezone the server's php.ini is set to.
date_default_timezone_set('Asia/Kuala_Lumpur');

// ---------------------------------------------------------------------------
// 1. Output buffering safety net
// ---------------------------------------------------------------------------
// Several legacy pages include header.php (which prints HTML) BEFORE calling
// header("Location: ..."). That only works when php.ini enables output
// buffering (XAMPP does by default). Buffering here makes redirects work on
// any server until each page is restructured to run its logic first.
if (ob_get_level() === 0) {
    ob_start();
}

// ---------------------------------------------------------------------------
// 2. Basic security headers (safe for the current inline-style/script pages)
// ---------------------------------------------------------------------------
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');          // anti-clickjacking
    header('X-Content-Type-Options: nosniff');      // no MIME sniffing
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// ---------------------------------------------------------------------------
// 3. Hardened session
// ---------------------------------------------------------------------------
// The default session name (PHPSESSID) is kept on purpose so pages that are
// not yet migrated (and still call session_start() themselves) share the
// same session during the transition.
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443);

    ini_set('session.use_strict_mode', '1');   // reject uninitialised IDs
    ini_set('session.use_only_cookies', '1');  // no session IDs in URLs

    session_set_cookie_params([
        'lifetime' => 0,          // until browser closes
        'path'     => '/',
        'secure'   => $isHttps,   // HTTPS-only cookie when served over HTTPS
        'httponly' => true,       // not readable from JavaScript
        'samesite' => 'Lax',      // blocks most cross-site POSTs
    ]);
    session_start();
}

// ---------------------------------------------------------------------------
// 4. Database + shared functions
// ---------------------------------------------------------------------------
require_once APP_ROOT . '/config/db.php';        // provides $pdo
require_once APP_ROOT . '/includes/functions.php'; // addNotification(), sendEmail()
require_once APP_ROOT . '/includes/ui.php';        // icon() and UI view helpers

// ===========================================================================
// ESCAPING
// ===========================================================================

/**
 * Escape a value for safe output in HTML text AND attribute context.
 * Use it for every value that came from the user or the database:
 *     <?= e($event['event_name']) ?>
 */
function e(mixed $value): string
{
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ===========================================================================
// REQUEST / REDIRECT HELPERS
// ===========================================================================

/** The shared PDO connection (usable inside functions and included views). */
function db(): PDO
{
    global $pdo;
    return $pdo;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Read a positive integer (e.g. an id) from $_GET / $_POST.
 * Returns null when missing or not a whole number >= $min.
 *     $event_id = input_int($_GET, 'id');
 */
function input_int(array $source, string $key, int $min = 1, int $max = PHP_INT_MAX): ?int
{
    $value = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max],
    ]);
    return $value === false ? null : $value;
}

/**
 * Stop and show an error page inside the normal layout,
 * e.g. abort(404, 'Event not found.') or abort(403, 'Access denied.').
 */
function abort(int $code, string $message): never
{
    http_response_code($code);
    $page_title = $code === 404 ? 'Not Found' : 'Access Denied';
    require APP_ROOT . '/includes/header.php';
    echo '<div class="flash flash--error" role="alert">' . e($message) . '</div>';
    echo '<p><a href="' . (is_logged_in() ? 'dashboard.php' : 'index.php') . '" class="btn">Go back</a></p>';
    require APP_ROOT . '/includes/footer.php';
    exit;
}

/**
 * Redirect to an INTERNAL page and stop execution.
 * Only relative paths such as "dashboard.php" or "event_details.php?id=3"
 * are accepted, which prevents open-redirect abuse.
 */
function redirect(string $path): never
{
    $isInternal = $path !== ''
        && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) // no scheme (http:, javascript:)
        && !str_starts_with($path, '//')                // no protocol-relative URL
        && !str_contains($path, "\\")
        && !preg_match('/[\r\n]/', $path);              // no header injection

    if (!$isInternal) {
        $path = 'index.php';
    }

    header('Location: ' . $path, true, 303); // 303: GET after POST (PRG pattern)
    exit;
}

// ===========================================================================
// AUTHENTICATION
// ===========================================================================

/** Allowed roles, matching the users.role enum. */
const ROLES = ['admin', 'staff', 'student', 'public'];

/**
 * Log a user in after their password has been verified.
 * Regenerates the session ID to prevent session fixation.
 *
 * @param array $user Row from the users table (needs id, name, email, role).
 */
function login_user(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_name']  = (string) $user['name'];
    $_SESSION['user_email'] = (string) $user['email'];
    $_SESSION['user_role']  = (string) $user['role'];
    $_SESSION['login_at']   = time();

    unset($_SESSION['csrf_token']); // fresh CSRF token for the new session
}

/** Fully destroy the session (server data AND cookie). */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function current_user_id(): ?int
{
    return is_logged_in() ? (int) $_SESSION['user_id'] : null;
}

function current_user_role(): ?string
{
    return $_SESSION['user_role'] ?? null;
}

/** has_role('admin') or has_role('staff', 'student') */
function has_role(string ...$roles): bool
{
    return is_logged_in() && in_array(current_user_role(), $roles, true);
}

/** Send guests to the login page. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * Allow only the given roles, e.g. require_role('admin').
 * Guests go to login; logged-in users without the role get a 403 + dashboard.
 */
function require_role(string ...$roles): void
{
    // Admin-only pages send guests to the Admin Portal instead of login.php
    if (!is_logged_in() && $roles === ['admin']) {
        flash('warning', 'Please sign in with an administrator account.');
        redirect('admin_login.php');
    }

    require_login();

    if (!has_role(...$roles)) {
        http_response_code(403);
        flash('error', 'You do not have permission to access that page.');
        redirect('dashboard.php');
    }
}

/**
 * Re-check the logged-in user against the database on every request.
 * - A suspended or deleted account is logged out immediately
 *   (previously it stayed logged in until the session expired).
 * - Role/name changes made by an admin take effect without re-login.
 */
function refresh_session_user(PDO $pdo): void
{
    if (!is_logged_in()) {
        return;
    }

    $stmt = $pdo->prepare('SELECT name, email, role, status FROM users WHERE id = ?');
    $stmt->execute([current_user_id()]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || $row['status'] === 'suspended') {
        logout_user();
        session_start(); // new, empty session so the flash message survives
        flash('error', $row
            ? 'Your account has been suspended. Please contact the Admin.'
            : 'Your account no longer exists.');
        redirect('login.php');
    }

    $_SESSION['user_name']  = $row['name'];
    $_SESSION['user_email'] = $row['email'];
    $_SESSION['user_role']  = $row['role'];
}

// ===========================================================================
// FLASH MESSAGES  (replace alert() + window.location redirects)
// ===========================================================================

/**
 * Queue a one-time message shown on the next page load.
 * $type: 'success' | 'error' | 'warning' | 'info'
 *
 *     flash('success', 'Event created successfully!');
 *     redirect('dashboard.php');
 */
function flash(string $type, string $message): void
{
    $allowed = ['success', 'error', 'warning', 'info'];
    if (!in_array($type, $allowed, true)) {
        $type = 'info';
    }
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Return queued messages and clear them. */
function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * Render queued messages as HTML (escaped). Call once in header.php:
 *     <?= render_flashes() ?>
 * Styling hooks: .flash, .flash--success / --error / --warning / --info
 */
function render_flashes(): string
{
    $html = '';
    foreach (get_flashes() as $f) {
        $role = $f['type'] === 'error' ? 'alert' : 'status';
        $html .= sprintf(
            '<div class="flash flash--%s" role="%s">%s</div>',
            e($f['type']),
            $role,
            e($f['message'])
        );
    }
    return $html;
}

// ===========================================================================
// CSRF PROTECTION
// ===========================================================================

/** Per-session random token. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input to place inside every POST form:  <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate the token on every state-changing request. Call at the top of
 * the POST handler:
 *
 *     if (is_post()) {
 *         csrf_verify();
 *         ...
 *     }
 *
 * On failure the request is stopped with HTTP 403.
 */
function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (!is_string($sent) || empty($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(403);
        exit('Invalid or expired form submission. Please go back, refresh the page and try again.');
    }
}

// ---------------------------------------------------------------------------
// 5. Per-request account check (runs after all helpers are defined)
// ---------------------------------------------------------------------------
refresh_session_user($pdo);
