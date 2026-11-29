<?php
declare(strict_types=1);

final class DatabaseSessions implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?PDO $connection = null;
    private ?string $lockedId = null;

    private function connection(): PDO
    {
        return $this->connection ??= database_connection();
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if ($this->connection && $this->connection->inTransaction()) {
            $this->connection->commit();
        }
        $this->lockedId = null;
        return true;
    }

    private function lock(string $id): void
    {
        if ($this->lockedId === $id) {
            return;
        }
        $this->close();
        $pdo = $this->connection();
        $pdo->beginTransaction();
        $create = $pdo->prepare('INSERT IGNORE INTO web_sessions (id, payload, expires_at) VALUES (?, ?, ?)');
        $create->execute([$id, '', time() + 1800]);
        $lock = $pdo->prepare('SELECT id FROM web_sessions WHERE id = ? FOR UPDATE');
        $lock->execute([$id]);
        $this->lockedId = $id;
    }

    public function read(string $id): string|false
    {
        $this->lock($id);
        $read = $this->connection()->prepare('SELECT payload, expires_at FROM web_sessions WHERE id = ?');
        $read->execute([$id]);
        $row = $read->fetch();
        return $row && (int)$row['expires_at'] >= time() ? $row['payload'] : '';
    }

    public function write(string $id, string $data): bool
    {
        $this->lock($id);
        $write = $this->connection()->prepare('UPDATE web_sessions SET payload = ?, expires_at = ? WHERE id = ?');
        return $write->execute([$data, time() + 1800, $id]);
    }

    public function destroy(string $id): bool
    {
        $this->lock($id);
        $delete = $this->connection()->prepare('DELETE FROM web_sessions WHERE id = ?');
        $delete->execute([$id]);
        return $this->close();
    }

    public function validateId(string $id): bool
    {
        $read = $this->connection()->prepare('SELECT 1 FROM web_sessions WHERE id = ? AND expires_at >= ?');
        $read->execute([$id, time()]);
        return (bool)$read->fetchColumn();
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function gc(int $max_lifetime): int|false
    {
        // Use a separate, short transaction so collection never extends a request's row lock.
        $pdo = database_connection();
        $delete = $pdo->prepare('DELETE FROM web_sessions WHERE expires_at < ? LIMIT 100');
        $delete->execute([time()]);
        return $delete->rowCount();
    }
}
