<?php
require __DIR__ . '/../app/bootstrap.php';

$user = require_user();
$errors = [];
$name = $user['name'];
$goal = $user['goal'];
$bio = $user['bio'];
$interest = $user['interest'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // PHP clears all form fields if the request exceeds post_max_size.
    if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
        && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
        abort_page(413, 'The upload is too large. Choose an image under 1 MB.', $user);
    }
    verify_csrf();
    $name = post('name');
    $goal = post('goal');
    $bio = post('bio');
    $interest = post('interest');
    $remove = post('remove_photo') === '1';
    $photo = null;

    if (!valid_text($name, 2, 80) || preg_match('/[\r\n\t]/', $name)) {
        $errors['name'] = 'Enter your name using 2–80 characters.';
    }
    if (!in_array($goal, goals(), true)) {
        $errors['goal'] = 'Choose one of the learning goals.';
    }
    if (!valid_text($bio, 0, 600)) {
        $errors['bio'] = 'Keep your bio within 600 characters.';
    }
    if ($interest !== '' && !in_array($interest, topics(), true)) {
        $errors['interest'] = 'Choose a topic from the list.';
    }
    $upload = $_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE];
    if ($upload['error'] !== UPLOAD_ERR_NO_FILE) {
        $photo = read_profile_photo($upload);
        if (!$photo || $remove) {
            $errors['photo'] = $remove ? 'Choose either a new photo or removal.'
                : 'Choose a valid JPEG, PNG or WebP under 1 MB and up to 2400 × 2400 pixels.';
        }
    }

    if (!$errors) {
        transaction(function () use ($user, $name, $goal, $bio, $interest, $photo, $remove): void {
            query('UPDATE users SET name = ?, goal = ? WHERE id = ?', [$name, $goal, $user['id']]);
            query('INSERT INTO member_profiles (user_id, bio, interest) VALUES (?, ?, ?)
                   ON DUPLICATE KEY UPDATE bio = VALUES(bio), interest = VALUES(interest)',
                  [$user['id'], $bio, $interest]);
            if ($remove) {
                query('DELETE FROM member_photos WHERE user_id = ?', [$user['id']]);
            } elseif ($photo) {
                query('INSERT INTO member_photos (user_id, mime, image) VALUES (?, ?, ?)
                       ON DUPLICATE KEY UPDATE mime = VALUES(mime), image = VALUES(image)',
                      [$user['id'], $photo['mime'], $photo['bytes']]);
            }
            record_activity((int)$user['id'], 'Updated your member profile');
        });
        flash('Your profile is updated.');
        redirect('profile.php');
    }
    http_response_code(422);
}

function read_profile_photo(array $upload): ?array
{
    if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 1048576 || !is_uploaded_file($upload['tmp_name'])) {
        return null;
    }
    if (!function_exists('imagecreatefromstring')) {
        abort_page(503, 'Enable the GD extension in XAMPP PHP to upload a photo.', require_user());
    }
    $input = file_get_contents($upload['tmp_name']);
    $info = $input === false ? false : @getimagesizefromstring($input);
    if (!$info || $info[0] > 2400 || $info[1] > 2400
        || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        return null;
    }
    $image = @imagecreatefromstring($input);
    if (!$image) {
        return null;
    }
    $side = min($info[0], $info[1]);
    $crop = imagecrop($image, [
        'x' => intdiv($info[0] - $side, 2), 'y' => intdiv($info[1] - $side, 2),
        'width' => $side, 'height' => $side,
    ]);
    $avatar = $crop ? imagescale($crop, min($side, 384), min($side, 384)) : false;
    if (!$avatar) {
        return null;
    }
    imagesavealpha($avatar, true);
    ob_start();
    $saved = imagepng($avatar);
    $bytes = ob_get_clean();
    return $saved ? ['mime' => 'image/png', 'bytes' => $bytes] : null;
}

render_header('My profile', 'profile', $user);
?>
<main class="workspace container" id="main">
    <?php workspace_nav('profile', $user); ?>
    <div class="workspace-main">
        <div class="workspace-heading">
            <div><h1>My profile</h1><p class="muted">Introduce yourself and choose what you want to learn.</p></div>
            <a class="text-link" href="member.php?id=<?= (int)$user['id'] ?>">View member profile <?= icon('arrow') ?></a>
        </div>
        <div class="profile-layout">
            <section class="profile-card">
                <h2>Profile details</h2>
                <?php form_errors($errors); ?>
                <form method="post" enctype="multipart/form-data" class="stack-form">
                    <?= csrf_field() ?>
                    <label for="name">Full name</label>
                    <input name="name" id="name" value="<?= e($name) ?>" required minlength="2" maxlength="80" autocomplete="name"<?= field_error($errors, 'name') ?>>
                    <?php error_hint($errors, 'name'); ?>
                    <label for="goal">Learning goal</label>
                    <select id="goal" name="goal"<?= field_error($errors, 'goal') ?>>
                        <?php foreach (goals() as $option): ?><option <?= $goal === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?>
                    </select>
                    <?php error_hint($errors, 'goal'); ?>
                    <label for="interest">Main interest</label>
                    <select id="interest" name="interest"<?= field_error($errors, 'interest') ?>>
                        <option value="">Browse all topics</option>
                        <?php foreach (topics() as $option): ?><option <?= $interest === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?>
                    </select>
                    <?php error_hint($errors, 'interest'); ?>
                    <label for="bio">About me</label>
                    <textarea id="bio" name="bio" rows="4" maxlength="600"<?= field_error($errors, 'bio') ?>><?= e($bio) ?></textarea>
                    <?php error_hint($errors, 'bio'); ?>
                    <label for="photo">Profile picture</label>
                    <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"<?= field_error($errors, 'photo') ?>>
                    <small>JPEG, PNG or WebP under 1 MB. The photo is cropped to a square.</small>
                    <?php error_hint($errors, 'photo'); ?>
                    <?php if ($user['has_photo']): ?>
                        <label class="check-label"><input type="checkbox" name="remove_photo" value="1"> Remove the current picture</label>
                    <?php endif; ?>
                    <button type="submit" class="button">Save profile <?= icon('check') ?></button>
                </form>
            </section>
            <aside class="profile-card profile-preview">
                <?php render_avatar($user); ?>
                <h2><?= e($user['name']) ?></h2>
                <p>Member since <?= e(display_date($user['created_at'], 'j F Y')) ?></p>
                <dl><dt>Account email</dt><dd><?= e($user['email']) ?></dd></dl>
                <p class="muted">Your email is private by default. It is shared with a mentorship partner only when both of you agree to connect.</p>
            </aside>
        </div>
    </div>
</main>
<?php render_footer(); ?>
