<?php

declare(strict_types=1);

use App\Config;
use App\Controller\HelloController;
use App\Controller\ProductController;
use App\Database;
use App\Repository\ProductRepository;
use App\Security\TokenAuthenticator;
use App\Service\ProductService;
use App\Validation\ProductValidator;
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

// Read .env once and reuse the Config for everything that needs it (PDO + auth).
$config = Config::fromEnvFile($root . '/.env');

// Shared PDO, built lazily from .env via a factory. Symfony services are
// shared (one instance) by default — same as a singleton binding.
$container->register(PDO::class, PDO::class)
    ->setFactory([Database::class, 'connect'])
    ->setArguments([$config]);

// Bearer-token authenticator. Token comes from config (API_TOKEN), never
// hardcoded. public() so the front controller can fetch it before dispatch.
$container->register(TokenAuthenticator::class, TokenAuthenticator::class)
    ->setArguments([$config->get('API_TOKEN')])
    ->setPublic(true);

$container->register(ProductRepository::class, ProductRepository::class)
    ->setArguments([new Reference(PDO::class)]);

$container->register(ProductValidator::class, ProductValidator::class);

// Write orchestration: validate -> unique name -> persist.
$container->register(ProductService::class, ProductService::class)
    ->setArguments([
        new Reference(ProductRepository::class),
        new Reference(ProductValidator::class),
    ]);

// Controllers. public() so they can be fetched with get() from the container.
$container->register(ProductController::class, ProductController::class)
    ->setArguments([
        new Reference(ProductRepository::class),
        new Reference(ProductService::class),
    ])
    ->setPublic(true);

$container->register(HelloController::class, HelloController::class)
    ->setPublic(true);

$container->compile();

return $container;
