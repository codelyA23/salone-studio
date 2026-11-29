<?php
require __DIR__ . '/../app/bootstrap.php';
require APP_ROOT . '/app/admin.php';
require APP_ROOT . '/app/admin_views.php';

$user = require_admin();
$sections = [
    'reports' => 'Reports',
    'members' => 'Members',
    'events' => 'Events',
    'resources' => 'Resources',
    'moderation' => 'Moderation',
];
$view = get_value('view');
if (!isset($sections[$view])) {
    $view = 'reports';
}
$id = positive_id(get_value('id'));
$errors = [];
$action = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');
    $id = positive_id(post('id'));
    try {
        flash(admin_update($view, $action, $id));
        $target = 'admin.php?view=' . $view;
        redirect($action === 'attendance' ? $target . '&id=' . $id . '#attendance' : $target);
    } catch (DomainException $error) {
        $errors[] = $error->getMessage();
        http_response_code(422);
    }
}

$days = positive_id(get_value('days'));
if (!in_array($days, [7, 30, 90], true)) {
    $days = 30;
}
$report = $view === 'reports' ? engagement_report($days) : [];
if ($view === 'reports' && get_value('export') === 'csv' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    export_engagement($report, $days);
}
render_header('Admin panel', 'admin', $user);
?>
<main class="workspace container" id="main">
    <?php workspace_nav('admin', $user); ?>
    <div class="workspace-main">
        <h1>Admin panel</h1>
        <p class="lead">Manage the community and track how members participate.</p>
        <nav class="section-tabs" aria-label="Admin panel">
            <?php foreach ($sections as $key => $title): ?>
                <a href="admin.php?view=<?= e($key) ?>" <?= $view === $key ? 'aria-current="page"' : '' ?>><?= e($title) ?></a>
            <?php endforeach; ?>
        </nav>
        <?php form_errors($errors); ?>
        <?php
        match ($view) {
            'reports' => render_admin_reports($report, $days),
            'members' => render_admin_members(),
            'events', 'resources' => render_admin_content($view, $id, $action === 'save' && (bool)$errors),
            'moderation' => render_admin_moderation(),
        };
        ?>
    </div>
</main>
<?php render_footer(); ?>
