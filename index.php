<?php
require 'config/db.php';
require 'includes/header.php';

// 1. Search & Filter Logic
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);

// Start Query: Always show Approved events
$sql = "SELECT * FROM events WHERE status = 'approved'";
$params = [];

// PRIVACY FILTER: If NOT logged in, show ONLY Public events
if (!$is_logged_in) {
    $sql .= " AND visibility = 'public'";
}

if ($search) {
    $sql .= " AND event_name LIKE ?";
    $params[] = "%$search%";
}

if ($category) {
    $sql .= " AND type = ?";
    $params[] = $category;
}

$sql .= " ORDER BY event_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();
?>

<div class="hero" style="text-align: center; margin-bottom: 30px; padding: 40px 0; background-color: var(--secondary-color); color: white; border-radius: 8px;">
    <h1>Welcome to UniFest</h1>
    <p>Where Planning Becomes Momentum</p>
</div>

<form method="GET" action="index.php" style="display: flex; gap: 10px; margin-bottom: 30px; background: #eee; padding: 20px; border-radius: 8px;">
    <input type="text" name="search" placeholder="Search event name..." value="<?= htmlspecialchars($search) ?>" style="flex: 2;">
    <select name="category" style="flex: 1;">
        <option value="">All Categories</option>
        <option value="Workshop" <?= $category == 'Workshop' ? 'selected' : '' ?>>Workshop</option>
        <option value="Seminar" <?= $category == 'Seminar' ? 'selected' : '' ?>>Seminar</option>
        <option value="Competition" <?= $category == 'Competition' ? 'selected' : '' ?>>Competition</option>
        <option value="Festival" <?= $category == 'Festival' ? 'selected' : '' ?>>Festival</option>
        <option value="Sport" <?= $category == 'Sport' ? 'selected' : '' ?>>Sport</option>
    </select>
    <button type="submit" class="btn">Search</button>
    <a href="index.php" class="btn" style="background: #666; text-align:center;">Reset</a>
</form>

<div class="events-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
    <?php if (count($events) > 0): ?>
        <?php foreach ($events as $event): ?>
            <div class="event-card" style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden; background: white; transition: transform 0.2s;">
                <?php 
                $poster = !empty($event['poster']) ? 'assets/uploads/' . $event['poster'] : 'https://via.placeholder.com/400x200?text=No+Image'; 
                ?>
                <img src="<?= $poster ?>" alt="Event Poster" style="width: 100%; height: 200px; object-fit: cover;">
                
                <div class="card-body" style="padding: 15px;">
                    <span style="background: var(--primary-color); color: white; padding: 3px 8px; font-size: 0.8rem; border-radius: 4px;">
                        <?= htmlspecialchars($event['type']) ?>
                    </span>
                    <h3 style="margin: 10px 0; color: var(--primary-color);"><?= htmlspecialchars($event['event_name']) ?></h3>
                    <p style="color: #666; font-size: 0.9rem;">
                        <strong>Date:</strong> <?= htmlspecialchars($event['event_date']) ?><br>
                        <strong>Venue:</strong> <?= htmlspecialchars($event['venue']) ?>
                    </p>
                    <a href="event_details.php?id=<?= $event['id'] ?>" class="btn" style="width: 100%; text-align: center; margin-top: 10px; box-sizing: border-box;">View Details</a>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No events found matching your criteria.</p>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>