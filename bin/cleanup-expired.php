<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = dirname(__DIR__) . '/.env';
if (file_exists($dotenv)) {
    foreach (parse_ini_file($dotenv) as $key => $value) {
        $_ENV[$key] = $value;
    }
}

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $_ENV['MYSQL_HOST'],
    $_ENV['MYSQL_PORT'],
    $_ENV['MYSQL_DATABASE'],
);

$pdo = new PDO($dsn, $_ENV['MYSQL_USER'], $_ENV['MYSQL_PASSWORD'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$stmt = $pdo->prepare('DELETE FROM urls WHERE expires_at IS NOT NULL AND expires_at < NOW()');
$stmt->execute();

$deleted = $stmt->rowCount();

$timestamp = (new DateTimeImmutable())->format('Y-m-d H:i:s');
echo "[{$timestamp}] Deleted {$deleted} expired URL(s)." . PHP_EOL;

exit(0);
