<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_user();
$id = positive_id(get_value('id'));
$member = query(
    "SELECT u.id, u.name, u.goal, u.created_at, p.bio, p.interest, p.is_mentor,
            EXISTS (SELECT 1 FROM member_photos WHERE user_id = u.id) AS has_photo
     FROM users u LEFT JOIN member_profiles p ON p.user_id = u.id
     WHERE u.id = ? AND COALESCE(p.is_suspended, 0) = 0", [$id]
)->fetch();
if (!$member) {
    abort_page(404, 'Member profile not found.', $user);
}
render_header($member['name'], 'members', $user);
?>
<main class="workspace container" id="main">
    <?php workspace_nav('members', $user); ?>
    <div class="workspace-main">
        <a class="text-link" href="community.php?view=members">Member directory</a>
        <article class="profile-card profile-preview">
            <?php render_avatar($member); ?>
            <?php if ($member['is_mentor']): ?><p class="eyebrow">Studio mentor</p><?php endif; ?>
            <h1><?= e($member['name']) ?></h1>
            <p>Member since <?= e(display_date($member['created_at'], 'j F Y')) ?></p>
            <?php if ($member['bio']): ?><p class="user-copy"><?= e($member['bio']) ?></p><?php endif; ?>
            <dl>
                <dt>Learning goal</dt><dd><?= e($member['goal']) ?></dd>
                <?php if ($member['interest']): ?><dt>Main interest</dt><dd><?= e($member['interest']) ?></dd><?php endif; ?>
            </dl>
            <?php if ($id === (int)$user['id']): ?>
                <a class="button" href="profile.php">Edit my profile</a>
            <?php elseif ($member['is_mentor'] && !$user['is_mentor']): ?>
                <a class="button" href="mentorship.php?mentor=<?= $id ?>">Connect with this mentor</a>
            <?php endif; ?>
        </article>
    </div>
</main>
<?php render_footer(); ?>
