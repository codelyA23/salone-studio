<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/database.php';
require __DIR__ . '/../app/sessions.php';

$pdo = database_connection();
$id = 'session-test-' . bin2hex(random_bytes(16));
$handler = new DatabaseSessions();
$checks = 0;
function expect_session(bool $condition, string $message): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $checks++;
    echo "PASS $message\n";
}
try {
    expect_session(!$handler->validateId($id), 'Unknown session identifiers fail validation');
    expect_session($handler->read($id) === '', 'A new session has no payload');
    expect_session($handler->write($id, 'test|s:5:"saved";'), 'The session payload is saved');
    $handler->close();
    $other = new DatabaseSessions();
    expect_session($other->validateId($id), 'Another handler recognises the persisted session');
    expect_session($other->read($id) === 'test|s:5:"saved";', 'Another handler reads the committed payload');
    $other->close();
    $expire = $pdo->prepare('UPDATE web_sessions SET expires_at = ? WHERE id = ?');
    $expire->execute([time() - 5, $id]);
    expect_session(!$handler->validateId($id), 'Expired identifiers fail strict validation');
    expect_session($handler->read($id) === '', 'Expired sessions never return identity data');
    $handler->close();
    $handler->destroy($id);
    expect_session(!$other->validateId($id), 'Destroying a session invalidates it across handlers');
    echo "$checks database session checks passed.\n";
} finally {
    $handler->close();
    $delete = $pdo->prepare('DELETE FROM web_sessions WHERE id = ?');
    $delete->execute([$id]);
}
