<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$event_id = input_int($_GET, 'id');
$event = $event_id ? find_event($pdo, $event_id) : null;

if (!$event) {
    abort(404, 'Event not found.');
}
if (!can_manage_event($event)) {
    abort(403, 'Access denied: you do not own this event.');
}

$stmt = $pdo->prepare(
    "SELECT u.name, u.email, u.phone, u.organization, r.status, r.registration_date
       FROM registrations r
       JOIN users u ON r.user_id = u.id
      WHERE r.event_id = ? AND r.status IN ('confirmed', 'attended')
      ORDER BY r.registration_date"
);
$stmt->execute([$event_id]);
$participants = $stmt->fetchAll(PDO::FETCH_ASSOC);

/**
 * Stop "CSV/formula injection": a name such as =HYPERLINK(...) would run
 * as a formula when the file is opened in Excel. Prefix such cells with '.
 */
function csv_safe(?string $value): string
{
    $value = (string) $value;
    return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
}

// Discard anything buffered by init.php, then send the file
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="participants_event_' . $event_id . '.csv"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows names correctly

fputcsv($output, ['Name', 'Email', 'Phone', 'Organization', 'Status', 'Registration Date']);
foreach ($participants as $row) {
    fputcsv($output, array_map('csv_safe', array_values($row)));
}

fclose($output);
exit;
