<?php

declare(strict_types=1);

namespace App;

use PDO;

/*
 * Builds a PDO connection. No ORM — raw PDO is the assignment's persistence
 * layer. The request path wires this via the DI container using %env(...)%
 * arguments; the CLI scripts use fromEnv() after loading .env with
 * symfony/dotenv.
 */
final class Database
{
    public static function connect(
        string $host,
        string $port,
        string $database,
        string $username,
        string $password,
    ): PDO {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use real server-side prepared statements, not driver emulation.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    /**
     * Convenience for CLI entry points: read DB_* from the environment
     * (populated by symfony/dotenv) and connect.
     */
    public static function fromEnv(): PDO
    {
        return self::connect(
            (string) (getenv('DB_HOST') ?: '127.0.0.1'),
            (string) (getenv('DB_PORT') ?: '3306'),
            (string) (getenv('DB_DATABASE') ?: ''),
            (string) (getenv('DB_USERNAME') ?: 'root'),
            (string) (getenv('DB_PASSWORD') ?: ''),
        );
    }
}
