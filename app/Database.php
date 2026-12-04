<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        return self::$connection ??= self::connect(false);
    }

    public static function migrationConnection(): PDO
    {
        return self::connect(true);
    }

    private static function connect(bool $multipleStatements): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('DB_HOST', 'db'), env('DB_PORT', '3306'), env('DB_DATABASE', 'koei')
        );
        return new PDO($dsn, (string) env('DB_USERNAME', 'koei'), (string) env('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => $multipleStatements,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => $multipleStatements,
        ]);
    }
}

