<?php
require_once __DIR__ . '/includes/init.php';

// 1. Search & Filter input
$search   = trim((string) ($_GET['search'] ?? ''));
$category = (string) ($_GET['category'] ?? '');
if (!in_array($category, EVENT_TYPES, true)) {
    $category = ''; // ignore unknown categories
}

// 2. Query: approved events only
$sql = "SELECT * FROM events WHERE status = 'approved'";
$params = [];

// PRIVACY FILTER: guests see only public events
if (!is_logged_in()) {
    $sql .= " AND visibility = 'public'";
}

if ($search !== '') {
    // Escape LIKE wildcards so "%" or "_" typed by the user match literally
    $sql .= " AND event_name LIKE ? ESCAPE '!'";
    $params[] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
}

if ($category !== '') {
    $sql .= " AND type = ?";
    $params[] = $category;
}

$sql .= " ORDER BY event_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$page_title = 'Home';
require __DIR__ . '/includes/header.php';
?>

<div class="hero" style="text-align: center; margin-bottom: 30px; padding: 40px 0; background-color: var(--secondary-color); color: white; border-radius: 8px;">
    <h1>Welcome to UniFest</h1>
    <p>Where Planning Becomes Momentum</p>
</div>

<form method="GET" action="index.php" style="display: flex; gap: 10px; margin-bottom: 30px; background: #eee; padding: 20px; border-radius: 8px;">
    <label for="search" style="position:absolute; left:-9999px;">Search event name</label>
    <input type="text" id="search" name="search" placeholder="Search event name..." value="<?= e($search) ?>" style="flex: 2;">
    <label for="category" style="position:absolute; left:-9999px;">Category</label>
    <select id="category" name="category" style="flex: 1;">
        <option value="">All Categories</option>
        <?php foreach (EVENT_TYPES as $type): ?>
            <option value="<?= e($type) ?>" <?= $category === $type ? 'selected' : '' ?>><?= e($type) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn">Search</button>
    <a href="index.php" class="btn" style="background: #666; text-align:center;">Reset</a>
</form>

<div class="events-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
    <?php if (count($events) > 0): ?>
        <?php foreach ($events as $event): ?>
            <div class="event-card" style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden; background: white; transition: transform 0.2s;">
                <img src="<?= e(poster_url($event['poster'])) ?>" alt="Poster for <?= e($event['event_name']) ?>" style="width: 100%; height: 200px; object-fit: cover;">

                <div class="card-body" style="padding: 15px;">
                    <span style="background: var(--primary-color); color: white; padding: 3px 8px; font-size: 0.8rem; border-radius: 4px;">
                        <?= e($event['type']) ?>
                    </span>
                    <h3 style="margin: 10px 0; color: var(--primary-color);"><?= e($event['event_name']) ?></h3>
                    <p style="color: #666; font-size: 0.9rem;">
                        <strong>Date:</strong> <?= e($event['event_date']) ?><br>
                        <strong>Venue:</strong> <?= e($event['venue']) ?>
                    </p>
                    <a href="event_details.php?id=<?= (int) $event['id'] ?>" class="btn" style="width: 100%; text-align: center; margin-top: 10px; box-sizing: border-box;">View Details</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No events found matching your criteria.</p>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
