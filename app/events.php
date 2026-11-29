<?php
declare(strict_types=1);

function upcoming_events(int $memberId, int $limit = 50): array
{
    return query(
        "SELECT e.*, r.status,
                (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status <> 'Cancelled') AS booked
         FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id AND r.user_id = ?
         WHERE e.starts_at > UTC_TIMESTAMP() AND e.is_archived = 0
         ORDER BY e.starts_at, e.id LIMIT " . $limit,
        [$memberId]
    )->fetchAll();
}

function change_registration(int $eventId, int $memberId, string $action): string
{
    return transaction(function () use ($eventId, $memberId, $action): string {
        // All seat changes and admin event edits take the event lock first.
        $event = query('SELECT * FROM events WHERE id = ? FOR UPDATE', [$eventId])->fetch();
        if (!$event || $event['is_archived'] || $event['starts_at'] <= gmdate('Y-m-d H:i:s')) {
            throw new DomainException('Registration is closed for this event.');
        }
        $status = query('SELECT status FROM event_registrations WHERE event_id = ? AND user_id = ?', [$eventId, $memberId])->fetchColumn();
        if ($action === 'cancel') {
            if ($status === 'Registered') {
                query("UPDATE event_registrations SET status = 'Cancelled' WHERE event_id = ? AND user_id = ?", [$eventId, $memberId]);
                record_activity($memberId, 'Cancelled registration for ' . $event['title']);
            }
            return 'Your place has been released.';
        }
        if ($status === 'Registered') {
            return 'You already have a place.';
        }
        $booked = query("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status <> 'Cancelled'", [$eventId])->fetchColumn();
        if ($booked >= $event['capacity']) {
            throw new DomainException('This event is full.');
        }
        query("INSERT INTO event_registrations (event_id, user_id, registered_at) VALUES (?, ?, UTC_TIMESTAMP())
               ON DUPLICATE KEY UPDATE status = 'Registered', registered_at = VALUES(registered_at)", [$eventId, $memberId]);
        record_activity($memberId, 'Registered for ' . $event['title']);
        return 'Your place is confirmed.';
    });
}
