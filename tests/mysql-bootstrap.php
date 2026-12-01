<?php

declare(strict_types=1);

if (! extension_loaded('pdo_mysql')) {
    throw new RuntimeException('The MySQL integration suite requires the pdo_mysql PHP extension.');
}

$databaseName = getenv('DB_DATABASE');
$databaseHost = getenv('DB_HOST');
$databasePort = getenv('DB_PORT');
$databaseUsername = getenv('DB_USERNAME');
$databasePassword = getenv('DB_PASSWORD');

if ($databaseName !== 'expense_tracker_mysql8_test') {
    throw new RuntimeException('The MySQL integration suite refuses to use a database other than expense_tracker_mysql8_test.');
}

if ($databaseHost !== '127.0.0.1' || $databasePort !== '33307') {
    throw new RuntimeException('The MySQL integration suite requires its isolated host and port configuration.');
}

if ($databaseUsername !== 'expense_tracker_mysql8_test' || $databasePassword === false) {
    throw new RuntimeException('The dedicated MySQL integration credentials are missing or invalid.');
}

$pdo = new PDO(
    "mysql:host={$databaseHost};port={$databasePort};dbname={$databaseName};charset=utf8mb4",
    $databaseUsername,
    $databasePassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
);

$server = $pdo->query('SELECT VERSION() AS server_version, DATABASE() AS database_name, @@default_storage_engine AS storage_engine')->fetch(PDO::FETCH_ASSOC);
$serverVersion = (string) $server['server_version'];

if ($server['database_name'] !== 'expense_tracker_mysql8_test') {
    throw new RuntimeException('The MySQL integration connection selected an unexpected database.');
}

if (str_contains(mb_strtolower($serverVersion), 'mariadb') || version_compare($serverVersion, '8.0.16', '<')) {
    throw new RuntimeException('The MySQL integration suite requires MySQL 8.0.16 or later; MariaDB is not accepted.');
}

if (strtoupper((string) $server['storage_engine']) !== 'INNODB') {
    throw new RuntimeException('The MySQL integration suite requires InnoDB as the default storage engine.');
}
