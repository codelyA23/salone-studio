<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_user();
$view = get_value('view') === 'members' ? 'members' : 'discussions';
$errors = [];
$title = '';
$body = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $view = 'discussions';
    $title = post('title');
    $body = post('body');
    if (!valid_text($title, 3, 120) || preg_match('/[\r\n\t]/', $title)) {
        $errors['title'] = 'Enter a title using 3–120 characters.';
    }
    if (!valid_text($body, 2, 3000)) {
        $errors['body'] = 'Write a message using 2–3,000 characters.';
    }
    if (!$errors) {
        $id = transaction(function () use ($user, $title, $body): int {
            query('INSERT INTO discussions (author_id, title, body, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())',
                  [$user['id'], $title, $body]);
            $id = (int)db()->lastInsertId();
            record_activity((int)$user['id'], 'Started a community discussion');
            return $id;
        });
        flash('Your discussion is live.');
        redirect('discussion.php?id=' . $id);
    }
    http_response_code(422);
}
$search = mb_substr(get_value('q'), 0, 80);
$page = min(1000000, positive_id(get_value('page')) ?: 1);
$offset = ($page - 1) * 18;
$rows = $view === 'members'
    ? query("SELECT u.id, u.name, p.interest, p.is_mentor,
                    EXISTS (SELECT 1 FROM member_photos WHERE user_id = u.id) AS has_photo
             FROM users u LEFT JOIN member_profiles p ON p.user_id = u.id
             WHERE COALESCE(p.is_suspended, 0) = 0 AND (? = '' OR INSTR(u.name, ?) > 0)
             ORDER BY u.name, u.id LIMIT 19 OFFSET " . $offset, [$search, $search])->fetchAll()
    : query("SELECT d.id, d.title, d.created_at, u.name, u.id AS author_id,
                    (SELECT COUNT(*) FROM discussion_replies WHERE discussion_id = d.id AND is_hidden = 0) AS replies
             FROM discussions d JOIN users u ON u.id = d.author_id
             WHERE d.is_hidden = 0 AND (? = '' OR INSTR(d.title, ?) > 0)
             ORDER BY d.id DESC LIMIT 19 OFFSET " . $offset, [$search, $search])->fetchAll();
$more = count($rows) === 19;
$rows = array_slice($rows, 0, 18);
$paginationUrl = 'community.php?' . http_build_query(['view' => $view, 'q' => $search]) . '&page=';

render_header('Community', $view, $user);
?>
<main class="workspace container" id="main">
    <?php workspace_nav($view, $user); ?>
    <div class="workspace-main">
        <h1>Community</h1>
        <p class="lead">Ask a question, share a project or meet someone to learn with.</p>
        <?php community_tabs($view); ?>
        <form class="filter-bar" method="get">
            <input type="hidden" name="view" value="<?= e($view) ?>">
            <label><?= $view === 'members' ? 'Find a member' : 'Find a discussion' ?>
                <input type="search" name="q" value="<?= e($search) ?>" maxlength="80">
            </label>
            <button class="button small">Search</button>
            <?php if ($search): ?><a href="community.php?view=<?= e($view) ?>">Clear search</a><?php endif; ?>
        </form>
        <?php if ($view === 'discussions'): ?>
            <details class="surface compose-panel" <?= $errors ? 'open' : '' ?>>
                <summary>Start a discussion</summary>
                <?php form_errors($errors); ?>
                <form method="post" class="stack-form">
                    <?= csrf_field() ?>
                    <label for="title">Title</label>
                    <input id="title" name="title" required minlength="3" maxlength="120" value="<?= e($title) ?>"<?= field_error($errors, 'title') ?>>
                    <?php error_hint($errors, 'title'); ?>
                    <label for="body">Message</label>
                    <textarea id="body" name="body" required minlength="2" maxlength="3000" rows="5"<?= field_error($errors, 'body') ?>><?= e($body) ?></textarea>
                    <?php error_hint($errors, 'body'); ?>
                    <button class="button small">Publish discussion</button>
                </form>
            </details>
        <?php endif; ?>
        <?php if (!$rows): ?><p class="surface empty-state">No <?= $view === 'members' ? 'members' : 'discussions' ?> found.</p><?php endif; ?>
        <div class="<?= $view === 'members' ? 'member-grid' : 'discussion-list' ?>">
            <?php foreach ($rows as $row): ?>
                <?php if ($view === 'members'): ?>
                    <article class="surface member-card">
                        <?php render_avatar($row); ?>
                        <div><h2><a href="member.php?id=<?= (int)$row['id'] ?>"><?= e($row['name']) ?></a></h2>
                            <?php if ($row['is_mentor']): ?><span class="status-pill">Mentor</span><?php endif; ?>
                            <?php if ($row['interest']): ?><p class="muted"><?= e($row['interest']) ?></p><?php endif; ?>
                        </div>
                    </article>
                <?php else: ?>
                    <article class="surface discussion-row">
                        <div><h2><a href="discussion.php?id=<?= (int)$row['id'] ?>"><?= e($row['title']) ?></a></h2>
                            <p><a href="member.php?id=<?= (int)$row['author_id'] ?>"><?= e($row['name']) ?></a> · <?php render_date($row['created_at'], 'j M Y'); ?></p>
                        </div>
                        <span class="status-pill"><?= (int)$row['replies'] ?> <?= (int)$row['replies'] === 1 ? 'reply' : 'replies' ?></span>
                    </article>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if ($page > 1 || $more): ?>
            <nav class="section-tabs" aria-label="Results pages">
                <?php if ($page > 1): ?><a href="<?= e($paginationUrl . ($page - 1)) ?>">Previous page</a><?php endif; ?>
                <?php if ($more): ?><a href="<?= e($paginationUrl . ($page + 1)) ?>">Next page</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</main>
<?php render_footer(); ?>
