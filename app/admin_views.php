<?php
declare(strict_types=1);

function admin_button(int $id, string $action, string $label): void
{
    ?><form method="post">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
        <button class="secondary-button" name="action" value="<?= e($action) ?>"><?= e($label) ?></button>
    </form><?php
}

function render_admin_reports(array $report, int $days): void
{
    ?><form class="filter-bar" method="get">
        <input type="hidden" name="view" value="reports">
        <label>Reporting window<select name="days">
            <?php foreach ([7, 30, 90] as $option): ?>
                <option value="<?= $option ?>" <?= $days === $option ? 'selected' : '' ?>>Last <?= $option ?> days</option>
            <?php endforeach; ?>
        </select></label>
        <button class="button small">Apply</button>
        <a class="text-link" href="admin.php?view=reports&amp;days=<?= $days ?>&amp;export=csv">Download CSV <?= icon('arrow') ?></a>
    </form>
    <div class="report-grid">
        <?php foreach (report_labels() as $key => $label): ?>
            <article class="surface report-stat"><span><?= e($label) ?></span><strong><?= (int)$report['summary'][$key] ?></strong></article>
        <?php endforeach; ?>
    </div>
    <section class="studio-section">
        <h2>Event participation</h2>
        <p class="muted">Events that started in this window. Booked includes attended, absent and attendance pending.</p>
        <?php if (!$report['events']): ?><p class="surface empty-state">No events have started in this period.</p>
        <?php else: ?>
            <div class="table-scroll surface" tabindex="0" role="region" aria-label="Event participation table">
                <table class="studio-table">
                    <thead><tr><th scope="col">Event</th><th scope="col">Booked</th><th scope="col">Attended</th><th scope="col">Absent</th><th scope="col">Cancelled</th></tr></thead>
                    <tbody><?php foreach ($report['events'] as $row): ?>
                        <tr><th scope="row">
                            <a href="admin.php?view=events&amp;id=<?= (int)$row['id'] ?>#attendance"><?= e($row['title']) ?></a>
                            <small><?php render_date($row['starts_at'], 'j M Y'); ?><?= $row['is_archived'] ? ' · Archived' : '' ?></small>
                        </th>
                        <td><?= (int)$row['booked'] ?></td><td><?= (int)$row['attended'] ?></td>
                        <td><?= (int)$row['absent'] ?></td><td><?= (int)$row['cancelled'] ?></td></tr>
                    <?php endforeach; ?></tbody>
                </table>
            </div>
        <?php endif; ?>
    </section><?php
}

function render_admin_members(): void
{
    $search = mb_substr(get_value('q'), 0, 80);
    $members = query(
        "SELECT u.id, u.name, u.email, p.is_mentor, p.is_admin, p.is_suspended
         FROM users u LEFT JOIN member_profiles p ON p.user_id = u.id
         WHERE ? = '' OR INSTR(u.name, ?) > 0 OR INSTR(u.email, ?) > 0 ORDER BY u.name, u.id LIMIT 101",
        [$search, $search, $search]
    )->fetchAll();
    ?><form class="filter-bar" method="get">
        <input type="hidden" name="view" value="members">
        <label>Find a member<input name="q" type="search" maxlength="80" value="<?= e($search) ?>" placeholder="Name or email"></label>
        <button class="button small">Search</button>
    </form>
    <?php if (!$members): ?><p class="surface empty-state">No members match this search.</p><?php endif; ?>
    <?php if (count($members) > 100): ?><p>Showing the first 100 results. Search by name or email to narrow the list.</p><?php endif; ?>
    <div class="discussion-list">
        <?php foreach (array_slice($members, 0, 100) as $member): $id = (int)$member['id']; ?>
            <article class="surface admin-row">
                <div><h2><?= e($member['name']) ?></h2><p><?= e($member['email']) ?></p>
                    <span class="status-pill"><?= $member['is_admin'] ? 'Administrator' : ($member['is_suspended'] ? 'Suspended' : 'Active') ?></span>
                    <?php if ($member['is_mentor']): ?><span class="status-pill">Mentor</span><?php endif; ?>
                </div>
                <div class="action-row">
                    <?php if (!$member['is_suspended'] || $member['is_mentor']): ?>
                        <?php admin_button($id, $member['is_mentor'] ? 'remove_mentor' : 'approve_mentor', $member['is_mentor'] ? 'Remove mentor status' : 'Approve as mentor'); ?>
                    <?php endif; ?>
                    <?php if (!$member['is_admin']): ?>
                        <?php admin_button($id, $member['is_suspended'] ? 'reactivate' : 'suspend', $member['is_suspended'] ? 'Reactivate' : 'Suspend'); ?>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div><?php
}

function render_admin_content(string $view, int $id, bool $retry): void
{
    $events = $view === 'events';
    $table = $events ? 'events' : 'resources';
    $item = $id ? query("SELECT * FROM $table WHERE id = ?", [$id])->fetch() : null;
    $search = mb_substr(get_value('q'), 0, 80);
    $order = $events ? 'starts_at DESC, id DESC' : 'is_archived, title, id';
    $items = query("SELECT * FROM $table WHERE ? = '' OR INSTR(title, ?) > 0 ORDER BY $order LIMIT 101", [$search, $search])->fetchAll();
    $heading = $events ? 'event' : 'resource';
    $actionUrl = 'admin.php?view=' . $view . ($item ? '&id=' . $id : '');
    $value = function (string $field) use ($item, $retry): string {
        if ($retry) {
            return post($field);
        }
        if ($field === 'starts_at' && $item) {
            return str_replace(' ', 'T', substr($item['starts_at'], 0, 16));
        }
        return (string)($item[$field] ?? '');
    };
    $locked = $events && $item && $item['starts_at'] <= gmdate('Y-m-d H:i:s');
    ?><details class="surface compose-panel" <?= $item || $retry ? 'open' : '' ?>>
        <summary><?= $item ? 'Edit ' . e($heading) : ($events ? 'Create an event' : 'Add a resource') ?></summary>
        <form class="stack-form" method="post" action="<?= e($actionUrl) ?>">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $item ? $id : 0 ?>">
            <label for="title">Title</label>
            <input id="title" name="title" required minlength="3" maxlength="100" value="<?= e($value('title')) ?>">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4" required minlength="5" maxlength="<?= $events ? 1600 : 600 ?>"><?= e($value('description')) ?></textarea>
            <?php if ($events): ?>
                <div class="form-grid">
                    <label>Event type<select name="event_type"><?php foreach (event_types() as $type): ?>
                        <option <?= $value('event_type') === $type ? 'selected' : '' ?>><?= e($type) ?></option>
                    <?php endforeach; ?></select></label>
                    <label>Location<input name="location" maxlength="140" required value="<?= e($value('location')) ?>"></label>
                    <label>Start time (GMT)<input name="starts_at" type="datetime-local" required <?= $locked ? 'readonly' : '' ?> value="<?= e($locked ? str_replace(' ', 'T', substr($item['starts_at'], 0, 16)) : $value('starts_at')) ?>"></label>
                    <label>Capacity<input name="capacity" type="number" required min="1" max="1000" value="<?= e($value('capacity')) ?>"></label>
                </div>
            <?php else: ?>
                <label for="topic">Topic</label>
                <select name="topic" id="topic"><?php foreach (topics() as $topic): ?>
                    <option <?= $value('topic') === $topic ? 'selected' : '' ?>><?= e($topic) ?></option>
                <?php endforeach; ?></select>
                <label for="url">Learning material URL</label>
                <input id="url" name="url" type="url" required maxlength="500" value="<?= e($value('url')) ?>">
            <?php endif; ?>
            <div class="action-row"><button class="button small" name="action" value="save">Save <?= e($heading) ?></button>
                <?php if ($item): ?><a href="admin.php?view=<?= e($view) ?>">Close editor</a><?php endif; ?>
            </div>
        </form>
    </details>
    <?php if ($events && $item) render_attendance($item); ?>
    <section class="studio-section">
        <h2><?= $events ? 'Manage events' : 'Manage resources' ?></h2>
        <form class="filter-bar" method="get">
            <input type="hidden" name="view" value="<?= e($view) ?>">
            <label>Find by title<input type="search" name="q" maxlength="80" value="<?= e($search) ?>"></label>
            <button class="button small">Search</button>
        </form>
        <?php if (!$items): ?><p class="surface empty-state">No records found.</p><?php endif; ?>
        <?php if (count($items) > 100): ?><p>Showing the first 100 results. Search by title to narrow the list.</p><?php endif; ?>
        <div class="discussion-list">
            <?php foreach (array_slice($items, 0, 100) as $row): ?>
                <article class="surface admin-row">
                    <div><h3><?= e($row['title']) ?></h3>
                        <p><?= $events ? e(display_date($row['starts_at'])) . ' GMT' : e($row['topic']) ?> · <?= $row['is_archived'] ? 'Archived' : 'Listed' ?></p>
                    </div>
                    <div class="action-row">
                        <a class="secondary-button" href="admin.php?view=<?= e($view) ?>&amp;id=<?= (int)$row['id'] ?>"><?= $events ? 'Edit / attendance' : 'Edit' ?></a>
                        <?php admin_button((int)$row['id'], $row['is_archived'] ? 'restore' : 'archive', $row['is_archived'] ? 'Restore' : 'Archive'); ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section><?php
}

function render_attendance(array $event): void
{
    $id = (int)$event['id'];
    $open = $event['starts_at'] <= gmdate('Y-m-d H:i:s');
    $registrations = query(
        'SELECT r.user_id, r.status, u.name FROM event_registrations r JOIN users u ON r.user_id = u.id
         WHERE r.event_id = ? ORDER BY u.name, u.id', [$id]
    )->fetchAll();
    ?><section class="studio-section" id="attendance">
        <h2>Attendance for <?= e($event['title']) ?></h2>
        <?php if (!$open): ?><p class="muted">Attendance can be recorded once the event starts.</p><?php endif; ?>
        <?php if (!$registrations): ?><p class="surface empty-state">No registrations yet.</p><?php endif; ?>
        <div class="discussion-list">
            <?php foreach ($registrations as $registration): ?>
                <div class="surface admin-row"><div><strong><?= e($registration['name']) ?></strong><p><?= e($registration['status']) ?></p></div>
                    <?php if ($open && $registration['status'] !== 'Cancelled'): ?>
                        <form method="post" class="action-row">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                            <input type="hidden" name="member_id" value="<?= (int)$registration['user_id'] ?>">
                            <label>Attendance <select name="status">
                                <?php foreach (['Registered', 'Attended', 'Absent'] as $status): ?>
                                    <option <?= $registration['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                                <?php endforeach; ?>
                            </select></label>
                            <button class="secondary-button" name="action" value="attendance">Save</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section><?php
}

function render_admin_moderation(): void
{
    $search = mb_substr(get_value('q'), 0, 80);
    $rows = query(
        "SELECT * FROM (
             SELECT d.id, 'thread' AS kind, d.title, d.body, u.name, d.created_at, d.is_hidden, d.id AS thread_id
             FROM discussions d JOIN users u ON u.id = d.author_id
             UNION ALL
             SELECT r.id, 'reply', d.title, r.body, u.name, r.created_at, r.is_hidden, d.id
             FROM discussion_replies r JOIN discussions d ON d.id = r.discussion_id JOIN users u ON u.id = r.author_id
         ) posts WHERE ? = '' OR INSTR(title, ?) > 0 OR INSTR(name, ?) > 0 OR INSTR(body, ?) > 0
         ORDER BY created_at DESC, id DESC LIMIT 101",
        [$search, $search, $search, $search]
    )->fetchAll();
    ?><form class="filter-bar" method="get">
        <input type="hidden" name="view" value="moderation">
        <label>Find community content<input name="q" type="search" maxlength="80" value="<?= e($search) ?>"></label>
        <button class="button small">Search</button>
    </form>
    <?php if (!$rows): ?><p class="surface empty-state">No community posts found.</p><?php endif; ?>
    <?php if (count($rows) > 100): ?><p>Showing the latest 100 results. Search by discussion, author or text to narrow the list.</p><?php endif; ?>
    <div class="discussion-list">
        <?php foreach (array_slice($rows, 0, 100) as $row): ?>
            <article class="surface admin-row">
                <div><p class="eyebrow"><?= $row['kind'] === 'reply' ? 'Reply' : 'Discussion' ?> · <?= $row['is_hidden'] ? 'Hidden' : 'Listed' ?></p>
                    <h3><?= e($row['title']) ?></h3>
                    <p><?= e($row['name']) ?> · <?php render_date($row['created_at']); ?></p>
                    <p class="user-copy"><?= e($row['body']) ?></p>
                </div>
                <div class="action-row">
                    <?php admin_button((int)$row['id'], ($row['is_hidden'] ? 'restore_' : 'hide_') . $row['kind'], $row['is_hidden'] ? 'Restore' : 'Hide'); ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div><?php
}
