<?php

declare(strict_types=1);

use App\Controller\HelloController;
use App\Controller\ProductController;
use App\Database;
use App\Repository\ProductRepository;
use App\Security\TokenAuthenticator;
use App\Service\ProductService;
use App\TestProduct\DummyJsonTestProductSource;
use App\TestProduct\LocalTestProductSource;
use App\TestProduct\TestProductSourceResolver;
use App\Validation\ProductValidator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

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

// Config comes from environment variables (loaded from .env by symfony/dotenv
// in the entry point). The container reads them with the %env(...)% processor
// — the idiomatic Symfony way, no hand-rolled config object.

// Shared PDO, built lazily via a factory. Symfony services are shared (one
// instance) by default — same as a singleton binding.
$container->register(PDO::class, PDO::class)
    ->setFactory([Database::class, 'connect'])
    ->setArguments([
        '%env(DB_HOST)%',
        '%env(DB_PORT)%',
        '%env(DB_DATABASE)%',
        '%env(DB_USERNAME)%',
        '%env(DB_PASSWORD)%',
    ]);

// Bearer-token authenticator. Token comes from env (API_TOKEN), never
// hardcoded. default:: yields null when API_TOKEN is unset, so the
// authenticator fails closed. public() so the front controller can fetch it.
$container->register(TokenAuthenticator::class, TokenAuthenticator::class)
    ->setArguments(['%env(default::API_TOKEN)%'])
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

// Shared HTTP client (symfony/http-client). Lazy — opens no connection unless
// the DummyJSON source is actually used.
$container->register(HttpClientInterface::class, HttpClientInterface::class)
    ->setFactory([HttpClient::class, 'create']);

// Test-product sources + resolver (source=local | source=dummyjson).
$container->register(LocalTestProductSource::class, LocalTestProductSource::class)
    ->setArguments([$root . '/resources/local-products.php']);

$container->register(DummyJsonTestProductSource::class, DummyJsonTestProductSource::class)
    ->setArguments([new Reference(HttpClientInterface::class)]);

$container->register(TestProductSourceResolver::class, TestProductSourceResolver::class)
    ->setArguments([
        new Reference(LocalTestProductSource::class),
        new Reference(DummyJsonTestProductSource::class),
    ]);

// Controllers. public() so they can be fetched with get() from the container.
$container->register(ProductController::class, ProductController::class)
    ->setArguments([
        new Reference(ProductRepository::class),
        new Reference(ProductService::class),
        new Reference(TestProductSourceResolver::class),
    ])
    ->setPublic(true);

$container->register(HelloController::class, HelloController::class)
    ->setPublic(true);

// compile(true) resolves %env(...)% placeholders to their real values now
// (env already loaded by the entry point). Without it, a ContainerBuilder used
// directly — not dumped to a cached class — would hand services the raw env
// placeholder strings instead of the values.
$container->compile(true);

return $container;
