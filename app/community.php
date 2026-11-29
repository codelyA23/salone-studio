<?php
declare(strict_types=1);

function topics(): array
{
    return ['HTML & CSS', 'Python & Django', 'PHP', 'Security', 'Git & GitHub', 'Community'];
}

function event_types(): array
{
    return ['Workshop', 'Training', 'Meetup'];
}

function get_value(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
}

function positive_id(string $value): int
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
}

function valid_text(string $value, int $min, int $max): bool
{
    return mb_check_encoding($value, 'UTF-8')
        && mb_strlen($value) >= $min
        && mb_strlen($value) <= $max
        && !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value);
}

function safe_web_url(string $url): bool
{
    return strlen($url) <= 500 && filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)
        && parse_url($url, PHP_URL_USER) === null;
}

function display_date(string $date, string $format = 'D, j M Y · H:i'): string
{
    return date($format, strtotime($date . ' UTC'));
}

function render_date(string $date, string $format = 'D, j M Y · H:i'): void
{
    ?><time datetime="<?= e(str_replace(' ', 'T', $date)) ?>Z"><?= e(display_date($date, $format)) ?></time><?php
}

function abort_page(int $status, string $message, ?array $user = null): never
{
    http_response_code($status);
    render_header($message, '', $user);
    ?><main class="container error-page" id="main"><h1><?= e($message) ?></h1>
        <a class="button" href="<?= $user ? 'dashboard.php' : 'index.php' ?>">Go to <?= $user ? 'my workspace' : 'home' ?></a>
    </main><?php
    render_footer();
    exit;
}

function require_admin(): array
{
    $user = require_user();
    if (!$user['is_admin']) {
        abort_page(403, 'Administrator access is required.', $user);
    }
    return $user;
}

function transaction(callable $work): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $work();
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function render_avatar(array $member, string $class = 'member-avatar'): void
{
    if (!empty($member['has_photo'])) {
        ?><img class="<?= e($class) ?>" src="photo.php?id=<?= (int)$member['id'] ?>" alt="" width="64" height="64"><?php
    } else {
        ?><span class="<?= e($class) ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($member['name'], 0, 1))) ?></span><?php
    }
}

function render_resource(array $resource): void
{
    ?><article class="resource-card">
        <p class="eyebrow"><?= e($resource['topic']) ?></p>
        <h3><?= e($resource['title']) ?></h3>
        <p><?= e($resource['description']) ?></p>
        <a class="text-link" href="<?= e($resource['url']) ?>" target="_blank" rel="noopener noreferrer"
           aria-label="<?= e('Open ' . $resource['title'] . ' in a new tab') ?>">Open guide <?= icon('arrow') ?></a>
    </article><?php
}
