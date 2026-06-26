<?php

declare(strict_types=1);

use App\Controller\HelloController;
use App\Controller\ProductController;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/*
 * Route table. In Laravel this is routes/api.php; here we build the
 * RouteCollection by hand. Each Route's "_controller" default names the
 * handler the front controller will call once a path matches.
 */
$routes = new RouteCollection();

$routes->add('hello', new Route(
    path: '/hello',
    // _public opts this route out of Bearer auth (smoke test). Every other
    // route omits the flag and is therefore protected by default.
    defaults: ['_controller' => [HelloController::class, 'hello'], '_public' => true],
    methods: ['GET'],
));

$routes->add('products.list', new Route(
    path: '/products',
    defaults: ['_controller' => [ProductController::class, 'list']],
    methods: ['GET'],
));

$routes->add('products.create', new Route(
    path: '/products',
    defaults: ['_controller' => [ProductController::class, 'create']],
    methods: ['POST'],
));

// Test-product creation. Distinct path from /products/{id} ({id} is \d+),
// so 'test' never matches the update/delete routes.
$routes->add('products.test', new Route(
    path: '/products/test',
    defaults: ['_controller' => [ProductController::class, 'createTest']],
    methods: ['POST'],
));

$routes->add('products.update', new Route(
    path: '/products/{id}',
    defaults: ['_controller' => [ProductController::class, 'update']],
    requirements: ['id' => '\d+'],
    methods: ['PUT'],
));

$routes->add('products.delete', new Route(
    path: '/products/{id}',
    defaults: ['_controller' => [ProductController::class, 'delete']],
    requirements: ['id' => '\d+'],
    methods: ['DELETE'],
));

return $routes;
