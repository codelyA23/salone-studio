<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$email = mb_strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/grant-admin.php member-email\n");
    exit(1);
}
require __DIR__ . '/../app/database.php';
try {
    $pdo = database_connection();
    $pdo->beginTransaction();
    $member = $pdo->prepare('SELECT id FROM users WHERE email = ? FOR UPDATE');
    $member->execute([$email]);
    $id = $member->fetchColumn();
    if (!$id) {
        $pdo->rollBack();
        fwrite(STDERR, "Create the account in Salone Studio before granting admin access.\n");
        exit(1);
    }
    $grant = $pdo->prepare('INSERT INTO member_profiles (user_id, is_admin) VALUES (?, 1)
        ON DUPLICATE KEY UPDATE is_admin = 1, is_suspended = 0');
    $grant->execute([$id]);
    $pdo->commit();
    echo "Administrator access granted.\n";
} catch (PDOException $error) {
    fwrite(STDERR, "Could not grant access. Check MySQL and both schema imports.\n");
    exit(1);
}
