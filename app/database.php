<?php
declare(strict_types=1);

function database_connection(): PDO
{
    $config = require __DIR__ . '/../config/database.php';
    if (getenv('STUDIO_ENV') === 'production'
        && (!$config['tls'] || !$config['password'] || $config['username'] === 'root')) {
        throw new RuntimeException('Production database credentials and TLS are required.');
    }
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];
    if ($config['tls']) {
        $ca = $config['ssl_ca'] ?: ini_get('openssl.cafile');
        if (!$ca && is_file('/etc/ssl/certs/ca-certificates.crt')) {
            $ca = '/etc/ssl/certs/ca-certificates.crt';
        }
        if (!$ca || !is_readable($ca)) {
            throw new RuntimeException('Configure STUDIO_DB_CA with a trusted CA certificate bundle.');
        }
        $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'], $config['port'], $config['database']);
    $pdo = new PDO($dsn, $config['username'], $config['password'], $options);
    // TiDB's pessimistic mode gives the event-row locks their intended waiting behaviour.
    if (str_contains(strtolower((string)$pdo->query('SELECT VERSION()')->fetchColumn()), 'tidb')) {
        $pdo->exec("SET SESSION tidb_txn_mode = 'pessimistic'");
    }
    return $pdo;
}
