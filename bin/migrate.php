#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Database;
use App\Migrator;
use Symfony\Component\Dotenv\Dotenv;

/*
 * CLI entry point for migrations. Lives in bin/ (not public/, not autoloaded
 * src/) so it is never web-reachable.
 *
 *   php bin/migrate.php           apply pending migrations
 *   php bin/migrate.php --fresh   drop all tables, then apply from the first
 */

require __DIR__ . '/../vendor/autoload.php';

$root = dirname(__DIR__);
$fresh = in_array('--fresh', array_slice($argv, 1), true);

if (is_file($root . '/.env')) {
    (new Dotenv())->usePutenv()->load($root . '/.env');
}
$database = (string) (getenv('DB_DATABASE') ?: '');

try {
    $pdo = Database::fromEnv();
} catch (Throwable $e) {
    fwrite(STDERR, "Database connection failed: {$e->getMessage()}\n");
    exit(1);
}

$migrator = new Migrator($pdo, $root . '/migrations', (string) $database);

try {
    if ($fresh) {
        fwrite(STDOUT, "Fresh migrate: dropping all tables in database '{$database}'...\n");
        $ran = $migrator->fresh();
    } else {
        $ran = $migrator->migrate();
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Migration failed: {$e->getMessage()}\n");
    exit(1);
}

if ($ran === []) {
    fwrite(STDOUT, "Nothing to migrate. Database is up to date.\n");
} else {
    foreach ($ran as $filename) {
        fwrite(STDOUT, "Applied: {$filename}\n");
    }
    fwrite(STDOUT, count($ran) . " migration(s) applied.\n");
}

exit(0);
