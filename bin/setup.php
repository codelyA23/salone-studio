<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/database.php';
try {
    $pdo = database_connection();
    foreach (['schema.sql', 'community.sql', 'sessions.sql'] as $file) {
        $sql = file_get_contents(__DIR__ . '/../database/' . $file);
        // The managed database is selected by connection settings. Local schema imports still
        // contain CREATE DATABASE and USE statements for the phpMyAdmin setup.
        $sql = preg_replace('/^(CREATE DATABASE.*;|USE\s+\w+;)\s*$/mi', '', $sql);
        $pdo->exec($sql);
        echo "Imported $file\n";
    }
} catch (Throwable $error) {
    fwrite(STDERR, "Database setup failed. Check the connection settings, database and server logs.\n");
    error_log((string)$error);
    exit(1);
}
