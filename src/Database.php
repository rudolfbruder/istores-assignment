<?php

declare(strict_types=1);

namespace App;

use PDO;

/*
 * Builds a PDO connection from Config. No ORM — raw PDO is the assignment's
 * persistence layer. Later changes (repositories) receive this PDO instance.
 */
final class Database
{
    public static function connect(Config $config): PDO
    {
        $host = $config->get('DB_HOST', '127.0.0.1');
        $port = $config->get('DB_PORT', '3306');
        $name = $config->get('DB_DATABASE', '');
        $user = $config->get('DB_USERNAME', 'root');
        $pass = $config->get('DB_PASSWORD', '');

        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use real server-side prepared statements, not driver emulation.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
}
