<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_user();
$memberId = (int)$user['id'];
$mentorId = positive_id(get_value('mentor'));
$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post('action');
    if ($action === 'request') {
        $mentorId = positive_id(post('mentor_id'));
        $message = post('message');
        if ($user['is_mentor'] || $mentorId === $memberId || post('share_email') !== '1'
            || !valid_text($message, 5, 600)) {
            $errors[] = 'Write 5–600 characters and agree to share your email if the request is accepted.';
        } else {
            try {
                $insert = query("INSERT INTO mentorships (learner_id, mentor_id, message, created_at, updated_at)
                    SELECT ?, user_id, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP() FROM member_profiles
                    WHERE user_id = ? AND is_mentor = 1 AND is_suspended = 0",
                    [$memberId, $message, $mentorId]);
                if (!$insert->rowCount()) {
                    $errors[] = 'This mentor is unavailable.';
                }
            } catch (PDOException $error) {
                if (($error->errorInfo[1] ?? null) !== 1062) {
                    throw $error;
                }
                $errors[] = 'You already have a request history with this mentor.';
            }
        }
        if (!$errors) {
            flash('Your mentorship request has been sent.');
            redirect('mentorship.php#connections');
        }
        http_response_code(422);
    } else {
        $transition = match ($action) {
            'accept' => ['Accepted', 'Pending', 'mentor_id'],
            'decline' => ['Declined', 'Pending', 'mentor_id'],
            'withdraw' => ['Withdrawn', 'Pending', 'learner_id'],
            'close' => ['Closed', 'Accepted', null],
            default => null,
        };
        if (!$transition || ($action === 'accept' && post('share_email') !== '1')) {
            abort_page(400, 'Choose an action and confirm email sharing to accept.', $user);
        }
        [$status, $previous, $owner] = $transition;
        $where = $owner ? 'm.' . $owner . ' = ?' : '(m.learner_id = ? OR m.mentor_id = ?)';
        $params = [$status, positive_id(post('connection_id')), $previous, $memberId];
        if (!$owner) {
            $params[] = $memberId;
        }
        if ($action === 'accept') {
            $where .= ' AND mentor.is_mentor = 1 AND mentor.is_suspended = 0 AND COALESCE(learner.is_suspended, 0) = 0';
        }
        $changed = query("UPDATE mentorships m LEFT JOIN member_profiles mentor ON mentor.user_id = m.mentor_id
                          LEFT JOIN member_profiles learner ON learner.user_id = m.learner_id
                          SET m.status = ?, m.updated_at = UTC_TIMESTAMP()
                          WHERE m.id = ? AND m.status = ? AND $where", $params)->rowCount();
        if (!$changed) {
            abort_page(409, 'This request cannot be changed with that action.', $user);
        }
        flash('Mentorship status updated.');
        redirect('mentorship.php#connections');
    }
}
$mentors = query(
    "SELECT u.id, u.name, p.interest, p.bio, m.status,
            EXISTS (SELECT 1 FROM member_photos WHERE user_id = u.id) AS has_photo
     FROM member_profiles p JOIN users u ON p.user_id = u.id
     LEFT JOIN mentorships m ON m.mentor_id = u.id AND m.learner_id = ?
     WHERE p.is_mentor = 1 AND p.is_suspended = 0 AND u.id <> ?
     ORDER BY p.interest = ? DESC, u.name, u.id",
    [$memberId, $memberId, $user['interest']]
)->fetchAll();
$connections = query(
    "SELECT m.id, m.mentor_id, m.status, m.message, other.id AS partner_id, other.name,
            CASE WHEN m.status = 'Accepted' AND COALESCE(p.is_suspended, 0) = 0 THEN other.email END AS contact_email,
            COALESCE(p.is_suspended, 0) AS partner_suspended
     FROM mentorships m JOIN users other ON other.id = IF(m.learner_id = ?, m.mentor_id, m.learner_id)
     LEFT JOIN member_profiles p ON p.user_id = other.id
     WHERE m.learner_id = ? OR m.mentor_id = ? ORDER BY m.updated_at DESC, m.id DESC",
    [$memberId, $memberId, $memberId]
)->fetchAll();

render_header('Mentorship', 'mentorship', $user);
?>
<main class="workspace container" id="main">
    <?php workspace_nav('mentorship', $user); ?>
    <div class="workspace-main">
        <h1>Mentorship</h1>
        <p class="lead">Ask an experienced member for help with your learning or project.</p>
        <?php community_tabs('mentorship'); ?>
        <?php form_errors($errors); ?>
        <section class="studio-section">
            <h2>Available mentors</h2>
            <?php if (!$mentors): ?><p class="surface empty-state">No other mentors are listed yet.</p><?php endif; ?>
            <div class="member-grid">
                <?php foreach ($mentors as $mentor): ?>
                    <article class="surface mentor-card">
                        <div class="member-card">
                            <?php render_avatar($mentor); ?>
                            <div><h3><a href="member.php?id=<?= (int)$mentor['id'] ?>"><?= e($mentor['name']) ?></a></h3>
                                <?php if ($mentor['interest']): ?><p><?= e($mentor['interest']) ?></p><?php endif; ?>
                            </div>
                        </div>
                        <?php if ($mentor['bio']): ?><p class="user-copy"><?= e($mentor['bio']) ?></p><?php endif; ?>
                        <?php if ($mentor['status']): ?><a href="#connections">View request status</a>
                        <?php elseif (!$user['is_mentor']): ?>
                            <details class="mentor-request" <?= $mentorId === (int)$mentor['id'] ? 'open' : '' ?>>
                                <summary>Request mentorship</summary>
                                <form method="post" class="stack-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="mentor_id" value="<?= (int)$mentor['id'] ?>">
                                    <label>What would you like help with?
                                        <textarea name="message" rows="3" required minlength="5" maxlength="600"><?= $mentorId === (int)$mentor['id'] ? e($message) : '' ?></textarea>
                                    </label>
                                    <label class="check-label"><input type="checkbox" name="share_email" value="1" required> Share my account email with this mentor if they accept.</label>
                                    <button class="button small" name="action" value="request">Send request</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <section id="connections" class="studio-section">
            <h2>My connections</h2>
            <?php if (!$connections): ?><p class="surface empty-state">Your sent and received requests will appear here.</p><?php endif; ?>
            <div class="discussion-list">
                <?php foreach ($connections as $connection): $incoming = (int)$connection['mentor_id'] === $memberId; ?>
                    <article class="surface discussion-post">
                        <span class="status-pill"><?= e($connection['status']) ?></span>
                        <h3><?= $incoming ? 'From' : 'To' ?>
                            <?php if ($connection['partner_suspended']): ?><?= e($connection['name']) ?> (unavailable)
                            <?php else: ?><a href="member.php?id=<?= (int)$connection['partner_id'] ?>"><?= e($connection['name']) ?></a><?php endif; ?>
                        </h3>
                        <p class="user-copy"><?= e($connection['message']) ?></p>
                        <?php if ($connection['contact_email']): ?>
                            <p>Contact <a href="mailto:<?= e($connection['contact_email']) ?>"><?= e($connection['contact_email']) ?></a></p>
                        <?php endif; ?>
                        <?php if (in_array($connection['status'], ['Pending', 'Accepted'], true)): ?>
                            <div class="action-row">
                                <?php if ($connection['status'] === 'Pending' && $incoming && $user['is_mentor'] && !$connection['partner_suspended']): ?>
                                    <form method="post" class="action-row">
                                        <?= csrf_field() ?><input type="hidden" name="connection_id" value="<?= (int)$connection['id'] ?>">
                                        <label class="check-label"><input type="checkbox" name="share_email" value="1" required> Share my account email.</label>
                                        <button class="button small" name="action" value="accept">Accept</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post">
                                    <?= csrf_field() ?><input type="hidden" name="connection_id" value="<?= (int)$connection['id'] ?>">
                                    <?php if ($connection['status'] === 'Accepted'): ?>
                                        <button class="secondary-button" name="action" value="close">Close connection</button>
                                    <?php else: ?>
                                        <button class="secondary-button" name="action" value="<?= $incoming ? 'decline' : 'withdraw' ?>"><?= $incoming ? 'Decline' : 'Withdraw' ?></button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>
<?php render_footer(); ?>
