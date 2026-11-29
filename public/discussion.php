<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_user();
$id = positive_id(get_value('id'));
$discussion = query('SELECT d.*, u.name FROM discussions d JOIN users u ON u.id = d.author_id WHERE d.id = ? AND d.is_hidden = 0', [$id])->fetch();
if (!$discussion) {
    abort_page(404, 'Discussion not found.', $user);
}
$errors = [];
$body = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $body = post('body');
    if (!valid_text($body, 2, 3000)) {
        $errors['body'] = 'Write a reply using 2–3,000 characters.';
        http_response_code(422);
    } else {
        $replyId = transaction(function () use ($id, $user, $body): int {
            $visible = query('SELECT id FROM discussions WHERE id = ? AND is_hidden = 0 FOR UPDATE', [$id])->fetchColumn();
            if (!$visible) {
                return 0;
            }
            query('INSERT INTO discussion_replies (discussion_id, author_id, body, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())',
                  [$id, $user['id'], $body]);
            $replyId = (int)db()->lastInsertId();
            record_activity((int)$user['id'], 'Replied to a community discussion');
            return $replyId;
        });
        if (!$replyId) {
            abort_page(404, 'Discussion not found.', $user);
        }
        flash('Your reply has been posted.');
        redirect('discussion.php?id=' . $id . '#reply-' . $replyId);
    }
}
$replies = query(
    'SELECT r.*, u.name FROM discussion_replies r JOIN users u ON u.id = r.author_id
     WHERE r.discussion_id = ? AND r.is_hidden = 0 ORDER BY r.id', [$id]
)->fetchAll();

render_header($discussion['title'], 'discussions', $user);
?>
<main class="workspace container" id="main">
    <?php workspace_nav('discussions', $user); ?>
    <div class="workspace-main">
        <a class="text-link back-link" href="community.php">All discussions</a>
        <article class="surface discussion-post">
            <h1><?= e($discussion['title']) ?></h1>
            <p class="muted"><a href="member.php?id=<?= (int)$discussion['author_id'] ?>"><?= e($discussion['name']) ?></a> · <?php render_date($discussion['created_at']); ?></p>
            <p class="user-copy"><?= e($discussion['body']) ?></p>
        </article>
        <section class="discussion-list">
            <h2>Replies</h2>
            <?php if (!$replies): ?><p class="muted">Be the first to reply.</p><?php endif; ?>
            <?php foreach ($replies as $reply): ?>
                <article class="surface discussion-post" id="reply-<?= (int)$reply['id'] ?>">
                    <p class="muted"><a href="member.php?id=<?= (int)$reply['author_id'] ?>"><?= e($reply['name']) ?></a> · <?php render_date($reply['created_at']); ?></p>
                    <p class="user-copy"><?= e($reply['body']) ?></p>
                </article>
            <?php endforeach; ?>
        </section>
        <section class="surface compose-panel">
            <h2>Join the discussion</h2>
            <?php form_errors($errors); ?>
            <form method="post" class="stack-form">
                <?= csrf_field() ?>
                <label for="body">Your reply</label>
                <textarea id="body" name="body" rows="4" required minlength="2" maxlength="3000"<?= field_error($errors, 'body') ?>><?= e($body) ?></textarea>
                <?php error_hint($errors, 'body'); ?>
                <button class="button small">Post reply</button>
            </form>
        </section>
    </div>
</main>
<?php render_footer(); ?>
