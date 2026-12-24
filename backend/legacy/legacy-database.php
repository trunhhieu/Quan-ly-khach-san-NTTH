<?php

// Temporary PDO bridge for the remaining legacy pages and services.
$backendRoot = dirname(__DIR__);
require_once $backendRoot . '/vendor/autoload.php';

if (is_file($backendRoot . '/.env')) {
    Dotenv\Dotenv::createImmutable($backendRoot)->safeLoad();
}

$legacyEnv = static function (string $key, mixed $default = null): mixed {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    return $value === false || $value === null ? $default : $value;
};

if (isset($GLOBALS['__ntth_legacy_pdo']) && $GLOBALS['__ntth_legacy_pdo'] instanceof PDO) {
    $pdo = $GLOBALS['__ntth_legacy_pdo'];
    return;
}

$host = (string) $legacyEnv('DB_HOST', '127.0.0.1');
$port = (string) $legacyEnv('DB_PORT', '3306');
$database = (string) $legacyEnv('DB_DATABASE', $legacyEnv('DB_NAME', 'Quanlykhachsan'));
$username = (string) $legacyEnv('DB_USERNAME', 'root');
$password = (string) $legacyEnv('DB_PASSWORD', '');
$sslCa = (string) $legacyEnv('MYSQL_ATTR_SSL_CA', '');

$pdoOptions = [
    PDO::ATTR_TIMEOUT => 5,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
if ($sslCa !== '' && is_file($sslCa)) {
    $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
}

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
    $username,
    $password,
    $pdoOptions,
);
$GLOBALS['__ntth_legacy_pdo'] = $pdo;
