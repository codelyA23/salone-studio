<?php
declare(strict_types=1);

$defaults = [
    'host' => getenv('STUDIO_DB_HOST') ?: '127.0.0.1',
    'port' => (int)(getenv('STUDIO_DB_PORT') ?: 3306),
    'database' => getenv('STUDIO_DB_NAME') ?: 'salone_studio_group',
    'username' => getenv('STUDIO_DB_USER') ?: 'root',
    'password' => getenv('STUDIO_DB_PASSWORD') !== false ? getenv('STUDIO_DB_PASSWORD') : '',
    'tls' => getenv('STUDIO_DB_TLS') === '1',
    'ssl_ca' => getenv('STUDIO_DB_CA') ?: '',
];
$localFile = __DIR__ . '/database.local.php';
return is_file($localFile) ? array_replace($defaults, require $localFile) : $defaults;
