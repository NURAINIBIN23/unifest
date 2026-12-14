<?php
require_once __DIR__ . '/includes/init.php';
require_role('admin');

// 1. Filters (validated against fixed lists)
$month    = input_int($_GET, 'filter_month', 1, 12);
$category = (string) ($_GET['filter_category'] ?? '');
if (!in_array($category, EVENT_TYPES, true)) {
    $category = '';
}

$sql = "SELECT events.*, users.name AS organizer
          FROM events
          JOIN users ON events.organizer_id = users.id
         WHERE 1=1";
$params = [];
$title_parts = [];

if ($month !== null) {
    $sql .= " AND MONTH(event_date) = ?";
    $params[] = $month;
    $title_parts[] = 'Month: ' . date('F', mktime(0, 0, 0, $month, 10));
}
if ($category !== '') {
    $sql .= " AND type = ?";
    $params[] = $category;
    $title_parts[] = 'Category: ' . $category;
}
$sql .= " ORDER BY event_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$report_title = $title_parts ? implode(' | ', $title_parts) : 'All Events';

$page_title = 'Reports';
require __DIR__ . '/includes/header.php';
?>

<h2>Generate Reports</h2>

<div style="background:#f4f4f4; padding:20px; border-radius:8px; margin-bottom:20px;">
    <form method="GET" style="display:flex; gap:10px; align-items:flex-end; flex-wrap: wrap;">
        <div>
            <label for="filter_month">By Month:</label>
            <select id="filter_month" name="filter_month" style="padding: 8px;">
                <option value="">All Months</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>>
                        <?= date('F', mktime(0, 0, 0, $m, 10)) ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label for="filter_category">By Category:</label>
            <select id="filter_category" name="filter_category" style="padding: 8px;">
                <option value="">All Categories</option>
                <?php foreach (EVENT_TYPES as $type): ?>
                    <option value="<?= e($type) ?>" <?= $category === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn">Generate Report</button>
        <a href="admin_reports.php" class="btn" style="background:#666;">Reset</a>
    </form>
</div>

<h3>Report Result: <?= e($report_title) ?> (<?= count($events) ?> records found)</h3>

<?php if (count($events) > 0): ?>
    <button type="button" onclick="window.print()" class="btn" style="background:blue; margin-bottom:10px;">Print / Save PDF</button>

    <table style="width:100%; border-collapse: collapse; background: white;" border="1">
        <thead>
            <tr style="background-color: #333; color: white;">
                <th style="padding:8px;">Event Name</th>
                <th style="padding:8px;">Date</th>
                <th style="padding:8px;">Category</th>
                <th style="padding:8px;">Organizer</th>
                <th style="padding:8px;">Max Participants</th>
                <th style="padding:8px;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($events as $ev): ?>
                <tr>
                    <td style="padding:8px;"><?= e($ev['event_name']) ?></td>
                    <td style="padding:8px;"><?= e($ev['event_date']) ?></td>
                    <td style="padding:8px;"><?= e($ev['type']) ?></td>
                    <td style="padding:8px;"><?= e($ev['organizer']) ?></td>
                    <td style="padding:8px;"><?= $ev['max_participants'] === null ? 'Unlimited' : e($ev['max_participants']) ?></td>
                    <td style="padding:8px;"><?= e(ucfirst((string) $ev['status'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p style="padding: 20px; background: white; text-align: center; border: 1px solid #ddd;">No events found matching these filters.</p>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
