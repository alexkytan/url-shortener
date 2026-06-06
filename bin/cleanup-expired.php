<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

$dotenv = dirname(__DIR__) . '/.env';

if (file_exists($dotenv)) {
    $parsed = parse_ini_file($dotenv);

    if ($parsed !== false) {
        foreach ($parsed as $key => $value) {
            $_ENV[$key] = $value;
        }
    }
}

/** @param non-empty-string $key */
$env = static function (string $key): string {
    $value = $_ENV[$key] ?? null;

    if (!is_string($value)) {
        throw new \RuntimeException("Environment variable '{$key}' is missing or not a string.");
    }

    return $value;
};

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $env('MYSQL_HOST'),
    $env('MYSQL_PORT'),
    $env('MYSQL_DATABASE'),
);

$pdo = new PDO($dsn, $env('MYSQL_USER'), $env('MYSQL_PASSWORD'), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$stmt = $pdo->prepare('DELETE FROM urls WHERE expires_at IS NOT NULL AND expires_at < NOW()');
$stmt->execute();

$deleted = $stmt->rowCount();

$timestamp = (new DateTimeImmutable())->format('Y-m-d H:i:s');
echo "[{$timestamp}] Deleted {$deleted} expired URL(s)." . PHP_EOL;

exit(0);
