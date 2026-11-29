<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_user();
$search = mb_substr(get_value('q'), 0, 80);
$topic = get_value('topic');
if (!in_array($topic, topics(), true)) {
    $topic = '';
}
$resources = query(
    "SELECT title, description, topic, url FROM resources WHERE is_archived = 0
     AND (? = '' OR topic = ?) AND (? = '' OR INSTR(title, ?) > 0 OR INSTR(description, ?) > 0)
     ORDER BY topic = ? DESC, title",
    [$topic, $topic, $search, $search, $search, $user['interest']]
)->fetchAll();

render_header('Resource library', 'resources', $user);
?>
<main class="workspace container" id="main">
    <?php workspace_nav('resources', $user); ?>
    <div class="workspace-main">
        <h1>Resource library</h1>
        <p class="lead">Find tutorials, reference guides and learning materials.</p>
        <form class="filter-bar" action="resources.php" method="get">
            <label>Search<input type="search" name="q" maxlength="80" value="<?= e($search) ?>" placeholder="e.g. web development"></label>
            <label>Topic<select name="topic"><option value="">All topics</option>
                <?php foreach (topics() as $option): ?><option <?= $topic === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?>
            </select></label>
            <button class="button small">Find resources</button>
            <?php if ($topic || $search): ?><a href="resources.php">Clear filters</a><?php endif; ?>
        </form>
        <?php if (!$resources): ?><p class="surface empty-state">No resources match your filters.</p><?php endif; ?>
        <div class="resource-grid"><?php foreach ($resources as $resource) render_resource($resource); ?></div>
    </div>
</main>
<?php render_footer(); ?>
