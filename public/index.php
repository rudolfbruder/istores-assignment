<?php

declare(strict_types=1);

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;

/*
 * Front controller — the single entry point for every HTTP request.
 * This is the plumbing Laravel's kernel hides. The flow is:
 *   build Request  ->  match route  ->  call handler  ->  send Response
 */

require __DIR__ . '/../vendor/autoload.php';

/** @var \Symfony\Component\DependencyInjection\ContainerBuilder $container */
$container = require __DIR__ . '/../src/container.php';

/** @var \Symfony\Component\Routing\RouteCollection $routes */
$routes = require __DIR__ . '/../src/routes.php';

// Request built from PHP superglobals ($_GET, $_POST, $_SERVER, ...).
$request = Request::createFromGlobals();

// RequestContext tells the matcher the current method/path/host.
$context = new RequestContext();
$context->fromRequest($request);

$matcher = new UrlMatcher($routes, $context);

try {
    // match() returns the route's defaults merged with any {placeholders},
    // including our "_controller" entry. Throws if nothing matches.
    $parameters = $matcher->match($request->getPathInfo());

    // Resolve the handler from the DI container (so it gets its dependencies
    // injected) instead of constructing it directly.
    [$class, $method] = $parameters['_controller'];
    $controller = $container->get($class);

    $response = $controller->$method($request);
} catch (ResourceNotFoundException) {
    $response = new Response('Not Found', Response::HTTP_NOT_FOUND);
} catch (MethodNotAllowedException) {
    // Path exists but the HTTP method is wrong (e.g. POST /hello).
    $response = new Response('Method Not Allowed', Response::HTTP_METHOD_NOT_ALLOWED);
}

$response->send();
