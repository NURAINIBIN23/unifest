<?php
require_once __DIR__ . '/includes/init.php';

// Search, filter and sort approved events (CR-002: search_events() in
// includes/functions.php). Guests only see public events.
[$events, $filters] = search_events($pdo, $_GET, !is_logged_in());
$search   = $filters['search'];
$category = $filters['category'];
$filtered = $search !== '' || $category !== '' || $filters['mode'] !== ''
         || $filters['when'] !== 'all' || $filters['seats'] || $filters['sort'] !== 'date';

$page_title = 'Home';
require __DIR__ . '/includes/header.php';
?>

<div class="hero" style="text-align: center; margin-bottom: 30px; padding: 40px 0; background-color: var(--secondary-color); color: white; border-radius: 8px;">
    <h1>Welcome to UniFest</h1>
    <p>Where Planning Becomes Momentum</p>
</div>

<form method="GET" action="index.php" class="event-filters">
    <label for="search" class="visually-hidden">Search event name or venue</label>
    <input type="text" id="search" name="search" maxlength="100" placeholder="Search event name or venue..." value="<?= e($search) ?>" class="event-filters__search">

    <label for="category" class="visually-hidden">Category</label>
    <select id="category" name="category">
        <option value="">All Categories</option>
        <?php foreach (EVENT_TYPES as $type): ?>
            <option value="<?= e($type) ?>" <?= $category === $type ? 'selected' : '' ?>><?= e($type) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="mode" class="visually-hidden">Mode</label>
    <select id="mode" name="mode">
        <option value="">Any mode</option>
        <?php foreach (EVENT_MODES as $mode): ?>
            <option value="<?= e($mode) ?>" <?= $filters['mode'] === $mode ? 'selected' : '' ?>><?= e($mode) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="when" class="visually-hidden">When</label>
    <select id="when" name="when">
        <?php foreach (EVENT_WHEN as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $filters['when'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>

    <label for="sort" class="visually-hidden">Sort by</label>
    <select id="sort" name="sort">
        <?php foreach (EVENT_SORTS as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>

    <label class="event-filters__check">
        <input type="checkbox" name="seats" value="1" <?= $filters['seats'] ? 'checked' : '' ?>>
        Seats available
    </label>

    <button type="submit" class="btn">Search</button>
    <a href="index.php" class="btn" style="background: #666; text-align:center;">Reset</a>
</form>

<?php if ($filtered): ?>
    <p class="event-filters__count"><?= count($events) ?> event<?= count($events) === 1 ? '' : 's' ?> found.</p>
<?php endif; ?>

<div class="events-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
    <?php if (count($events) > 0): ?>
        <?php foreach ($events as $event): ?>
            <div class="event-card" style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden; background: white; transition: transform 0.2s;">
                <img src="<?= e(poster_url($event['poster'])) ?>" alt="Poster for <?= e($event['event_name']) ?>" style="width: 100%; height: 200px; object-fit: cover;">

                <div class="card-body" style="padding: 15px;">
                    <span style="background: var(--primary-color); color: white; padding: 3px 8px; font-size: 0.8rem; border-radius: 4px;">
                        <?= e($event['type']) ?>
                    </span>
                    <?= capacity_badge($event['max_participants'], (int) $event['taken']) ?>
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
