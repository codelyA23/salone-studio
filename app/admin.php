<?php
declare(strict_types=1);

function admin_update(string $view, string $action, int $id): string
{
    return match ($view) {
        'events' => save_admin_event($action, $id),
        'resources' => save_admin_resource($action, $id),
        'members' => save_admin_member($action, $id),
        'moderation' => moderate_post($action, $id),
        default => throw new DomainException('Choose a record to manage.'),
    };
}

function save_admin_event(string $action, int $id): string
{
    if ($action === 'attendance') {
        $memberId = positive_id(post('member_id'));
        $status = post('status');
        if (!in_array($status, ['Registered', 'Attended', 'Absent'], true)) {
            throw new DomainException('Choose an attendance status.');
        }
        return transaction(function () use ($id, $memberId, $status): string {
            $event = query('SELECT starts_at FROM events WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
            if (!$event || $event > gmdate('Y-m-d H:i:s')) {
                throw new DomainException('Attendance opens when the event starts.');
            }
            $registration = query("SELECT status FROM event_registrations
                WHERE event_id = ? AND user_id = ? AND status <> 'Cancelled'", [$id, $memberId])->fetchColumn();
            if (!$registration) {
                throw new DomainException('This member has no active registration for the event.');
            }
            query('UPDATE event_registrations SET status = ? WHERE event_id = ? AND user_id = ?', [$status, $id, $memberId]);
            return 'Attendance saved.';
        });
    }
    if ($action === 'archive' || $action === 'restore') {
        query('UPDATE events SET is_archived = ? WHERE id = ?', [$action === 'archive' ? 1 : 0, $id]);
        return $action === 'archive' ? 'Event archived.' : 'Event restored.';
    }
    if ($action !== 'save') {
        throw new DomainException('Choose an event action.');
    }

    $title = post('title');
    $description = post('description');
    $type = post('event_type');
    $location = post('location');
    $capacity = positive_id(post('capacity'));
    $input = post('starts_at');
    $starts = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $input, new DateTimeZone('Africa/Freetown'));
    if (!valid_text($title, 3, 100) || !valid_text($description, 5, 1600) || !valid_text($location, 2, 140)
        || !in_array($type, event_types(), true) || $capacity < 1 || $capacity > 1000
        || !$starts || $starts->format('Y-m-d\TH:i') !== $input || (int)$starts->format('Y') < 2000) {
        throw new DomainException('Check the title, description, session type, location, date and capacity (1–1,000).');
    }
    $startsAt = $starts->format('Y-m-d H:i:s');
    return transaction(function () use ($id, $title, $description, $type, $location, $startsAt, $capacity): string {
        $fields = [$title, $description, $type, $location, $startsAt, $capacity];
        if (!$id) {
            query('INSERT INTO events (title, description, event_type, location, starts_at, capacity) VALUES (?, ?, ?, ?, ?, ?)', $fields);
            return 'Event created.';
        }
        $current = query('SELECT starts_at FROM events WHERE id = ? FOR UPDATE', [$id])->fetchColumn();
        if (!$current) {
            throw new DomainException('Event not found.');
        }
        $booked = query("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status <> 'Cancelled'", [$id])->fetchColumn();
        if ($capacity < $booked) {
            throw new DomainException('Capacity cannot be lower than the number of bookings.');
        }
        if ($current <= gmdate('Y-m-d H:i:s') && $current !== $startsAt) {
            throw new DomainException('The start time is locked once the event starts.');
        }
        query('UPDATE events SET title = ?, description = ?, event_type = ?, location = ?, starts_at = ?, capacity = ? WHERE id = ?',
            [...$fields, $id]);
        return 'Event updated.';
    });
}

function save_admin_resource(string $action, int $id): string
{
    if ($action === 'archive' || $action === 'restore') {
        query('UPDATE resources SET is_archived = ? WHERE id = ?', [$action === 'archive' ? 1 : 0, $id]);
        return $action === 'archive' ? 'Resource archived.' : 'Resource restored.';
    }
    if ($action !== 'save') {
        throw new DomainException('Choose a resource action.');
    }
    $title = post('title');
    $description = post('description');
    $topic = post('topic');
    $url = post('url');
    if (!valid_text($title, 3, 100) || !valid_text($description, 5, 600) || !in_array($topic, topics(), true) || !safe_web_url($url)) {
        throw new DomainException('Enter a title, description, topic and a valid HTTP or HTTPS link.');
    }
    if ($id) {
        query('UPDATE resources SET title = ?, description = ?, topic = ?, url = ? WHERE id = ?', [$title, $description, $topic, $url, $id]);
        return 'Resource updated.';
    }
    query('INSERT INTO resources (title, description, topic, url) VALUES (?, ?, ?, ?)', [$title, $description, $topic, $url]);
    return 'Resource added.';
}

function save_admin_member(string $action, int $id): string
{
    $column = match ($action) {
        'approve_mentor', 'remove_mentor' => 'is_mentor',
        'suspend', 'reactivate' => 'is_suspended',
        default => throw new DomainException('Choose a member action.'),
    };
    $value = in_array($action, ['approve_mentor', 'suspend'], true) ? 1 : 0;
    return transaction(function () use ($action, $column, $value, $id): string {
        if (!query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$id])->fetchColumn()) {
            throw new DomainException('Member not found.');
        }
        $profile = query('SELECT is_admin, is_suspended FROM member_profiles WHERE user_id = ? FOR UPDATE', [$id])->fetch();
        if (!empty($profile['is_admin']) && $column === 'is_suspended') {
            throw new DomainException('Administrator accounts cannot be suspended here.');
        }
        if ($action === 'approve_mentor' && !empty($profile['is_suspended'])) {
            throw new DomainException('Reactivate this member before approving them as a mentor.');
        }
        query("INSERT INTO member_profiles (user_id, $column) VALUES (?, ?) ON DUPLICATE KEY UPDATE $column = VALUES($column)", [$id, $value]);
        return 'Member status updated.';
    });
}

function moderate_post(string $action, int $id): string
{
    $table = match ($action) {
        'hide_thread', 'restore_thread' => 'discussions',
        'hide_reply', 'restore_reply' => 'discussion_replies',
        default => throw new DomainException('Choose a moderation action.'),
    };
    $hidden = str_starts_with($action, 'hide_') ? 1 : 0;
    query("UPDATE $table SET is_hidden = ? WHERE id = ?", [$hidden, $id]);
    return $hidden ? 'Content hidden.' : 'Content restored.';
}

function engagement_report(int $days): array
{
    $start = gmdate('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
    $summary = query(
        "SELECT (SELECT COUNT(*) FROM users) AS members,
                (SELECT COUNT(*) FROM users WHERE created_at >= ?) AS new_members,
                (SELECT COUNT(DISTINCT user_id) FROM activity WHERE created_at >= ?) AS active_members,
                (SELECT COUNT(*) FROM progress WHERE completed_at >= ?) AS lessons,
                (SELECT COUNT(*) FROM discussions WHERE created_at >= ? AND is_hidden = 0) AS discussions,
                (SELECT COUNT(*) FROM discussion_replies r JOIN discussions d ON d.id = r.discussion_id
                 WHERE r.created_at >= ? AND r.is_hidden = 0 AND d.is_hidden = 0) AS replies,
                (SELECT COUNT(*) FROM mentorships WHERE status = 'Accepted') AS active_mentorships",
        array_fill(0, 5, $start)
    )->fetch();
    $events = query(
        "SELECT e.id, e.title, e.starts_at, e.is_archived,
                COUNT(CASE WHEN r.status <> 'Cancelled' THEN 1 END) AS booked,
                COUNT(CASE WHEN r.status = 'Attended' THEN 1 END) AS attended,
                COUNT(CASE WHEN r.status = 'Absent' THEN 1 END) AS absent,
                COUNT(CASE WHEN r.status = 'Cancelled' THEN 1 END) AS cancelled
         FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id
         WHERE e.starts_at >= ? AND e.starts_at <= UTC_TIMESTAMP()
         GROUP BY e.id, e.title, e.starts_at, e.is_archived ORDER BY e.starts_at DESC, e.id DESC", [$start]
    )->fetchAll();

    return ['summary' => $summary, 'events' => $events];
}

function report_labels(): array
{
    return [
        'members' => 'Total members',
        'new_members' => 'New members',
        'active_members' => 'Members with recorded activity',
        'lessons' => 'Lessons completed',
        'discussions' => 'Visible discussions started',
        'replies' => 'Visible replies posted',
        'active_mentorships' => 'Current accepted mentorships',
    ];
}

function export_engagement(array $report, int $days): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="salone-studio-engagement-' . $days . 'days.csv"');
    $stream = fopen('php://output', 'wb');
    fputcsv($stream, ['Reporting window', $days . ' days (GMT)'], ',', '"', '');
    fputcsv($stream, ['Metric', 'Count'], ',', '"', '');
    foreach (report_labels() as $key => $label) {
        fputcsv($stream, [$label, $report['summary'][$key]], ',', '"', '');
    }
    fputcsv($stream, [], ',', '"', '');
    fputcsv($stream, ['Event', 'Start (GMT)', 'Visibility', 'Booked', 'Attended', 'Absent', 'Cancelled'], ',', '"', '');
    foreach ($report['events'] as $event) {
        $title = preg_match('/^[\s\p{Z}]*[=+@-]/u', $event['title']) ? "'" . $event['title'] : $event['title'];
        fputcsv($stream, [$title, $event['starts_at'], $event['is_archived'] ? 'Archived' : 'Listed',
            $event['booked'], $event['attended'], $event['absent'], $event['cancelled']], ',', '"', '');
    }
    fclose($stream);
    exit;
}
