<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = app_config('db');
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $cfg['host'],
        (int) $cfg['port'],
        $cfg['name']
    );

    try {
        $pdo = new PDO($dsn, (string) $cfg['user'], (string) $cfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
    } catch (PDOException $e) {
        if (app_config('app_env') !== 'production') {
            throw new RuntimeException(
                'Database connection failed. Create the database by running "php database/install.php" from the project folder. '
                . '(' . $e->getMessage() . ')',
                0,
                $e
            );
        }
        throw new RuntimeException('Database connection failed. Please try again shortly.', 0, $e);
    }

    return $pdo;
}
