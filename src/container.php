<?php

declare(strict_types=1);

use App\Config;
use App\Controller\HelloController;
use App\Controller\ProductController;
use App\Database;
use App\Repository\ProductRepository;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/*
 * DI container. The scaffold deferred this until a real service graph existed;
 * it now does (controller -> repository -> PDO). This is the framework-less
 * equivalent of Laravel's service container + provider bindings.
 *
 * Returns a compiled ContainerBuilder. Controllers are registered under their
 * FQCN so the front controller can resolve them by the class named in a route.
 */

$root = dirname(__DIR__);

$container = new ContainerBuilder();

// Shared PDO, built lazily from .env via a factory. Symfony services are
// shared (one instance) by default — same as a singleton binding.
$container->register(PDO::class, PDO::class)
    ->setFactory([Database::class, 'connect'])
    ->setArguments([Config::fromEnvFile($root . '/.env')]);

$container->register(ProductRepository::class, ProductRepository::class)
    ->setArguments([new Reference(PDO::class)]);

// Controllers. public() so they can be fetched with get() from the container.
$container->register(ProductController::class, ProductController::class)
    ->setArguments([new Reference(ProductRepository::class)])
    ->setPublic(true);

$container->register(HelloController::class, HelloController::class)
    ->setPublic(true);

$container->compile();

return $container;
