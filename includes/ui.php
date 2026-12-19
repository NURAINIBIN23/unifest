<?php
/**
 * UniFest view helpers (loaded by includes/init.php).
 *
 *   Icons ........... icon()
 *   Dates ........... fmt_date(), fmt_time(), fmt_when(), fmt_timestamp(), time_ago()
 *   Badges/bars ..... progress_bar(), pill(), reg_status_pill(),
 *                     event_status_pill(), stars_html(), initials()
 *
 * (CR-03 design-system helpers. Event queries, capacity badges and
 *  check-in codes are added by CR-02 on feature-event-evolution.)
 *
 * Every helper that returns HTML escapes its own text, so the output can be
 * echoed directly with <?= ... ?>.
 */

// ===========================================================================
// ICONS (inline SVG, stroke = currentColor, decorative -> aria-hidden)
// ===========================================================================
function icon(string $name, string $class = 'icon'): string
{
    static $paths = [
        'calendar' => '<rect x="3" y="4.5" width="18" height="16.5" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'pin'      => '<path d="M12 21s-7-6.1-7-11.5a7 7 0 0 1 14 0C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.3c2.1.7 3.5 2.8 3.5 5.7"/>',
        'tag'      => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'ticket'   => '<path d="M3 7a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v3a2 2 0 0 0 0 4v3a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-3a2 2 0 0 0 0-4z"/><path d="M15 6.5v11" stroke-dasharray="1.5 2.5"/>',
        'star'     => '<path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.8L12 16.9 6.8 19.6l1-5.8L3.5 9.7l5.9-.8z"/>',
        'download' => '<path d="M12 3v12M7 10l5 5 5-5M4 20h16"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'bell'     => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'x'        => '<path d="M6 6l12 12M18 6L6 18"/>',
        'chart'    => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'sparkle'  => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8z"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'logout'   => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l-4-4 4-4M6 12h10"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 4.5-3.4 8.2-8 9-4.6-.8-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'edit'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'trash'    => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 6.5L12 13l8.5-6.5"/>',
        'megaphone'=> '<path d="M3 10v4a1 1 0 0 0 1 1h2l5 4V5L6 9H4a1 1 0 0 0-1 1zM15 8.5a4 4 0 0 1 0 7M18 6a7.5 7.5 0 0 1 0 12"/>',
        'money'    => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9.5v5M18 9.5v5"/>',
        'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/>',
        'lock'     => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/>',
        'scan'     => '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M7 12h10"/>',
        'home'     => '<path d="M3 11l9-7 9 7M5 9.5V20h5v-6h4v6h5V9.5"/>',
        'grid'     => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
    ];
    $body = $paths[$name] ?? $paths['sparkle'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

// ===========================================================================
// DATES  (DB values are Y-m-d / H:i:s; shown in a human-readable form)
// ===========================================================================

/** "Sat, 12 Dec" (adds the year when it is not the current year). */
function fmt_date(?string $date, bool $weekday = true): string
{
    $d = $date ? DateTime::createFromFormat('!Y-m-d', substr($date, 0, 10)) : false;
    if (!$d) {
        return (string) $date;
    }
    $format = ($weekday ? 'D, ' : '') . 'j M';
    if ($d->format('Y') !== date('Y')) {
        $format .= ' Y';
    }
    return $d->format($format);
}

/** "9:00 AM" */
function fmt_time(?string $time): string
{
    $t = $time ? DateTime::createFromFormat('!H:i:s', strlen($time) === 5 ? $time . ':00' : $time) : false;
    return $t ? $t->format('g:i A') : (string) $time;
}

/** "Sat, 12 Dec · 9:00 AM" */
function fmt_when(?string $date, ?string $time): string
{
    return fmt_date($date) . ' · ' . fmt_time($time);
}

/** "12 Dec 2026, 3:45 PM" for timestamps (feedback, notifications) */
function fmt_timestamp(?string $ts): string
{
    $t = $ts ? date_create($ts) : false;
    return $t ? $t->format('j M Y, g:i A') : (string) $ts;
}

/** "3 hours ago" / "2 days ago" / falls back to a date after a week */
function time_ago(?string $ts): string
{
    $t = $ts ? strtotime($ts) : false;
    if (!$t) {
        return (string) $ts;
    }
    $diff = time() - $t;
    if ($diff < 60)        return 'just now';
    if ($diff < 3600)      return floor($diff / 60) . ' min ago';
    if ($diff < 86400)     return floor($diff / 3600) . ' h ago';
    if ($diff < 7 * 86400) { $d = (int) floor($diff / 86400); return $d . ($d === 1 ? ' day ago' : ' days ago'); }
    return fmt_timestamp($ts);
}

// ===========================================================================
// BADGES, BARS, STARS
// ===========================================================================

/** <span class="pill pill--tone">text</span>; tones: primary success warning danger info neutral gold */
function pill(string $text, string $tone = 'neutral', string $icon = ''): string
{
    return '<span class="pill pill--' . e($tone) . '">' . ($icon ? icon($icon, 'icon icon--xs') : '') . e($text) . '</span>';
}

function reg_status_pill(string $status): string
{
    return match ($status) {
        'attended'  => pill('Checked in', 'success', 'check'),
        'cancelled' => pill('Cancelled', 'neutral'),
        default     => pill('Registered', 'info', 'ticket'),
    };
}

function event_status_pill(string $status): string
{
    return match ($status) {
        'approved' => pill('Approved', 'success'),
        'pending'  => pill('Pending approval', 'warning'),
        default    => pill(ucfirst($status), 'neutral'),
    };
}

/** Accessible progress bar. $tone: success | warning | danger | primary | neutral */
function progress_bar(int $percent, string $tone = 'primary', string $label = ''): string
{
    $percent = max(0, min(100, $percent));
    return '<div class="progress progress--' . e($tone) . '" role="progressbar" aria-valuemin="0" aria-valuemax="100" '
         . 'aria-valuenow="' . $percent . '"' . ($label !== '' ? ' aria-label="' . e($label) . '"' : '') . '>'
         . '<span class="progress__bar" style="width:' . $percent . '%"></span></div>';
}

/** Five stars filled to $rating (0–5), with an optional "(12)" count. */
function stars_html(?float $rating, ?int $count = null): string
{
    $rating = $rating === null ? 0.0 : max(0.0, min(5.0, $rating));
    $html  = '<span class="stars" aria-label="' . e(number_format($rating, 1)) . ' out of 5 stars">';
    $html .= '<span class="stars__base">★★★★★</span>';
    $html .= '<span class="stars__fill" style="width:' . round($rating / 5 * 100) . '%">★★★★★</span></span>';
    if ($count !== null) {
        $html .= ' <span class="stars__count">' . ($count ? number_format($rating, 1) . ' (' . $count . ')' : 'No reviews') . '</span>';
    }
    return $html;
}

/** "Demo Student" -> "DS" (for avatars) */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = $parts[0] ?? '';
    $last  = count($parts) > 1 ? $parts[count($parts) - 1] : '';
    $chars = (function_exists('mb_substr') ? mb_substr($first, 0, 1) . mb_substr($last, 0, 1) : substr($first, 0, 1) . substr($last, 0, 1));
    return strtoupper($chars ?: '?');
}
