<?php

declare(strict_types=1);

use App\Security\TokenAuthenticator;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\JsonResponse;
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

// Load .env into the environment so the container's %env(...)% args resolve.
// usePutenv() keeps getenv() working too (used by the CLI Database::fromEnv()).
$dotenvFile = __DIR__ . '/../.env';
if (is_file($dotenvFile)) {
    (new Dotenv())->usePutenv()->load($dotenvFile);
}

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

    // Authenticate before dispatch. Routes are protected by default; a route
    // opts out with `_public => true`. Running after match() means an unknown
    // path still 404s (handled below) rather than leaking behind a 401.
    if (($parameters['_public'] ?? false) !== true
        && !$container->get(TokenAuthenticator::class)->isValid($request)
    ) {
        $response = new JsonResponse(['error' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        $response->headers->set('WWW-Authenticate', 'Bearer');
        $response->send();

        return;
    }

    // Resolve the handler from the DI container (so it gets its dependencies
    // injected) instead of constructing it directly.
    [$class, $method] = $parameters['_controller'];
    $controller = $container->get($class);

    // Bind method arguments from the request + route placeholders. A Request
    // type-hint receives the Request; any other parameter is filled by name
    // from the matched route attributes (e.g. {id}), cast to its scalar type.
    // This is the slice of Symfony's ArgumentResolver we need without pulling
    // in http-kernel (outside the allowed packages).
    $arguments = [];
    foreach ((new ReflectionMethod($controller, $method))->getParameters() as $parameter) {
        $type = $parameter->getType();
        if ($type instanceof ReflectionNamedType && $type->getName() === Request::class) {
            $arguments[] = $request;
            continue;
        }

        $name = $parameter->getName();
        $value = $parameters[$name] ?? null;
        if ($value !== null && $type instanceof ReflectionNamedType && $type->getName() === 'int') {
            $value = (int) $value;
        }
        $arguments[] = $value;
    }

    $response = $controller->$method(...$arguments);
} catch (ResourceNotFoundException) {
    $response = new Response('Not Found', Response::HTTP_NOT_FOUND);
} catch (MethodNotAllowedException) {
    // Path exists but the HTTP method is wrong (e.g. POST /hello).
    $response = new Response('Method Not Allowed', Response::HTTP_METHOD_NOT_ALLOWED);
}

$response->send();
