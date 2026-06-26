#!/usr/bin/env php
<?php

declare(strict_types=1);

use App\Database;
use App\ProductSeeder;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpClient\HttpClient;

/*
 * CLI seeder. Imports sample products from DummyJSON into the products table.
 *
 *   php bin/seed.php            import 100 products (default)
 *   php bin/seed.php 50         import 50 products
 *
 * Run migrations first (php bin/migrate.php).
 */

require __DIR__ . '/../vendor/autoload.php';

$root = dirname(__DIR__);
$args = array_slice($argv, 1);
$limit = isset($args[0]) && ctype_digit($args[0]) ? (int) $args[0] : 100;

if (is_file($root . '/.env')) {
    (new Dotenv())->usePutenv()->load($root . '/.env');
}

try {
    $pdo = Database::fromEnv();
} catch (Throwable $e) {
    fwrite(STDERR, "Database connection failed: {$e->getMessage()}\n");
    exit(1);
}

$seeder = new ProductSeeder($pdo, HttpClient::create());

try {
    fwrite(STDOUT, "Fetching {$limit} products from DummyJSON...\n");
    $result = $seeder->seed($limit);
} catch (Throwable $e) {
    fwrite(STDERR, "Seeding failed: {$e->getMessage()}\n");
    exit(1);
}

fwrite(STDOUT, sprintf(
    "Fetched %d, inserted %d, skipped %d (already present).\n",
    $result['fetched'],
    $result['inserted'],
    $result['skipped'],
));

exit(0);
