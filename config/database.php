<?php
/** ONE shared Azure SQL connection for all TRIVEX modules. Never hard-code credentials. */
require_once __DIR__ . '/env.php';

function getDatabaseConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $host = getenv('DB_HOST') ?: '';
    $name = getenv('DB_NAME') ?: '';
    $user = getenv('DB_USER') ?: '';
    $pass = getenv('DB_PASSWORD') ?: '';

    if (!$host || !$name || !$user || !$pass) {
        throw new RuntimeException('Database settings are incomplete. Check your local .env file.');
    }
    if (!extension_loaded('pdo_sqlsrv')) {
        throw new RuntimeException('pdo_sqlsrv is not enabled. Install the matching Microsoft PHP SQL Server driver.');
    }

    $encrypt = strtolower(getenv('DB_ENCRYPT') ?: 'true') === 'true' ? '1' : '0';
    $trust = strtolower(getenv('DB_TRUST_SERVER_CERTIFICATE') ?: 'false') === 'true' ? '1' : '0';
$dsn = "sqlsrv:Driver={ODBC Driver 18 for SQL Server};Server=tcp:{$host},1433;Database={$name};Encrypt={$encrypt};TrustServerCertificate={$trust};LoginTimeout=30";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    return $pdo;
}
