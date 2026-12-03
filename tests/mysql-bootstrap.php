<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Tests\Support\MySqlTestEnvironment;

require_once dirname(__DIR__).'/vendor/autoload.php';

if (! extension_loaded('pdo_mysql')) {
    throw new RuntimeException('The MySQL integration suite requires the pdo_mysql PHP extension.');
}

$testMode = getenv('MYSQL8_TEST_MODE');
if (! is_string($testMode)) {
    throw new RuntimeException('The MySQL test mode is missing or invalid.');
}

$testTarget = MySqlTestEnvironment::target($testMode);
$databaseName = getenv('DB_DATABASE');
$databaseHost = getenv('DB_HOST');
$databasePort = getenv('DB_PORT');
$databaseUsername = getenv('DB_USERNAME');
$databaseUrlValues = [
    getenv('DB_URL'),
    $_ENV['DB_URL'] ?? null,
    $_SERVER['DB_URL'] ?? null,
];

foreach ($databaseUrlValues as $databaseUrl) {
    if ($databaseUrl !== false && $databaseUrl !== null && $databaseUrl !== '') {
        throw new RuntimeException('The MySQL integration suite does not allow DB_URL overrides.');
    }
}

putenv('DB_URL=');
$_ENV['DB_URL'] = '';
$_SERVER['DB_URL'] = '';

$appConfigCacheValues = [
    getenv('APP_CONFIG_CACHE'),
    $_ENV['APP_CONFIG_CACHE'] ?? null,
    $_SERVER['APP_CONFIG_CACHE'] ?? null,
];

foreach ($appConfigCacheValues as $appConfigCache) {
    if ($appConfigCache !== false && $appConfigCache !== null && $appConfigCache !== 'null') {
        throw new RuntimeException('The MySQL integration suite does not allow APP_CONFIG_CACHE overrides.');
    }
}

putenv('APP_CONFIG_CACHE=null');
$_ENV['APP_CONFIG_CACHE'] = 'null';
$_SERVER['APP_CONFIG_CACHE'] = 'null';

if (is_file(dirname(__DIR__).'/bootstrap/cache/config.php')) {
    throw new RuntimeException('The MySQL integration suite refuses to use cached Laravel configuration.');
}

if ($databaseName !== $testTarget['database']) {
    throw new RuntimeException('The MySQL test suite refuses to use a database outside the selected isolated target.');
}

if ($databaseHost !== '127.0.0.1' || $databasePort !== '3307') {
    throw new RuntimeException('The MySQL integration suite requires 127.0.0.1:3307.');
}

if ($databaseUsername !== $testTarget['username']) {
    throw new RuntimeException('The dedicated MySQL test username is missing or invalid.');
}

$passwordVariable = $testTarget['password_variable'];
$databasePassword = $testMode === 'ddl' ? false : getenv($passwordVariable);

if ($testMode === 'ddl') {
    foreach ([getenv($passwordVariable), $_ENV[$passwordVariable] ?? null, $_SERVER[$passwordVariable] ?? null] as $externalPassword) {
        if ($externalPassword !== false && $externalPassword !== null && $externalPassword !== '') {
            throw new RuntimeException('The DDL test password must be loaded exclusively from .env.mysql8.testing.');
        }
    }
}

if ($databasePassword === false || $databasePassword === '') {
    $secretFile = dirname(__DIR__).'/.env.mysql8.testing';

    if (! is_file($secretFile) || ! is_readable($secretFile)) {
        throw new RuntimeException("Set {$passwordVariable} in the process environment or readable .env.mysql8.testing file.");
    }

    try {
        $secrets = Dotenv::parse((string) file_get_contents($secretFile));
    } catch (Throwable) {
        throw new RuntimeException('The local MySQL test secret file has an invalid format.');
    }

    $databasePassword = $secrets[$passwordVariable] ?? false;
}

if (! is_string($databasePassword)
    || trim($databasePassword) === ''
    || preg_match('/^(?:\$\{[^}]+\}|<[^>]+>|your[_ -].*|replace[_ -].*|change[_ -].*)$/i', trim($databasePassword)) === 1
    || in_array(mb_strtolower(trim($databasePassword)), ['null', 'changeme', 'change_me', 'your_password_here', 'password'], true)) {
    throw new RuntimeException("{$passwordVariable} is missing, empty, or still contains a placeholder.");
}

putenv('DB_PASSWORD='.$databasePassword);
$_ENV['DB_PASSWORD'] = $databasePassword;
$_SERVER['DB_PASSWORD'] = $databasePassword;

$pdo = new PDO(
    "mysql:host={$databaseHost};port={$databasePort};dbname={$databaseName};charset=utf8mb4",
    $databaseUsername,
    $databasePassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);

MySqlTestEnvironment::assertSafeConnection($pdo, $testMode, $databaseHost, $databasePort);
