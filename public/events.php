<?php
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/events.php';
$user = require_user();
$view = get_value('view') === 'mine' ? 'mine' : 'upcoming';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');
    if (!in_array($action, ['register', 'cancel'], true)) {
        abort_page(400, 'Choose a registration action.', $user);
    }
    try {
        flash(change_registration(positive_id(post('event_id')), (int)$user['id'], $action));
        redirect($view === 'mine' ? 'events.php?view=mine' : 'events.php');
    } catch (DomainException $error) {
        $errors[] = $error->getMessage();
        http_response_code(409);
    }
}

$events = $view === 'upcoming' ? upcoming_events((int)$user['id']) : query(
    'SELECT e.*, r.status FROM event_registrations r JOIN events e ON e.id = r.event_id
     WHERE r.user_id = ? ORDER BY e.starts_at DESC, e.id DESC', [$user['id']]
)->fetchAll();
$now = gmdate('Y-m-d H:i:s');
render_header('Events and workshops', 'events', $user);
?>
<main class="workspace container" id="main">
    <?php workspace_nav('events', $user); ?>
    <div class="workspace-main">
        <h1>Events and workshops</h1>
        <p class="lead">Reserve a place, join a session and track your participation.</p>
        <nav class="section-tabs" aria-label="Events">
            <a href="events.php" <?= $view === 'upcoming' ? 'aria-current="page"' : '' ?>>Upcoming events</a>
            <a href="events.php?view=mine" <?= $view === 'mine' ? 'aria-current="page"' : '' ?>>My participation</a>
        </nav>
        <?php form_errors($errors); ?>
        <?php if (!$events): ?>
            <div class="surface empty-state"><h2><?= $view === 'mine' ? 'No registrations yet' : 'No upcoming events' ?></h2>
                <p><?= $view === 'mine' ? 'Your booked sessions and attendance will appear here.' : 'New sessions will appear here when an administrator adds them.' ?></p>
            </div>
        <?php endif; ?>
        <div class="event-list">
            <?php foreach ($events as $event):
                $registered = $event['status'] === 'Registered';
                $open = !$event['is_archived'] && $event['starts_at'] > $now;
                $remaining = isset($event['booked']) ? $event['capacity'] - $event['booked'] : 0;
                $status = $event['is_archived'] && $registered ? 'Event archived'
                    : ($registered && !$open ? 'Attendance pending' : $event['status']);
                ?>
                <article class="surface event-card">
                    <div class="event-date" aria-hidden="true"><strong><?= e(display_date($event['starts_at'], 'j')) ?></strong><span><?= e(display_date($event['starts_at'], 'M')) ?></span></div>
                    <div>
                        <p class="eyebrow"><?= e($event['event_type']) ?></p>
                        <h2><?= e($event['title']) ?></h2>
                        <p class="event-meta"><?php render_date($event['starts_at']); ?> GMT · <?= e($event['location']) ?></p>
                        <p class="user-copy"><?= e($event['description']) ?></p>
                    </div>
                    <div class="event-actions">
                        <?php if ($status): ?><span class="status-pill"><?= e($status) ?></span><?php endif; ?>
                        <?php if ($open && ($registered || ($view === 'upcoming' && $remaining > 0))): ?>
                            <form method="post">
                                <?= csrf_field() ?><input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                                <button class="<?= $registered ? 'secondary-button' : 'button small' ?>" name="action" value="<?= $registered ? 'cancel' : 'register' ?>">
                                    <?= $registered ? 'Cancel my place' : 'Reserve a place' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if ($view === 'upcoming'): ?><small><?= $remaining > 0 ? $remaining . ' places left' : 'Fully booked' ?></small><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</main>
<?php render_footer(); ?>
