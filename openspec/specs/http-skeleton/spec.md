# http-skeleton

## Purpose

Establish the framework-less HTTP foundation for the product management API: a Composer project pinned to PHP 8.4+ with only the four allowed Symfony components, a single front controller that drives the request/response lifecycle, and a verifiable hello-world route proving the skeleton works end to end.

## Requirements

### Requirement: Composer project with allowed dependencies

The project SHALL define a `composer.json` requiring PHP 8.4 or higher and the four allowed Symfony components: `symfony/http-foundation`, `symfony/dependency-injection`, `symfony/routing`, and `symfony/http-client`. No PHP framework SHALL be added.

#### Scenario: Dependencies install cleanly

- **WHEN** a developer runs `composer install` on a machine with PHP 8.4+
- **THEN** the four allowed Symfony components are installed into `vendor/`
- **AND** no full-stack framework (Laravel, Symfony full-stack) is present

#### Scenario: PHP version enforced

- **WHEN** `composer install` runs under a PHP version below 8.4
- **THEN** Composer reports a platform requirement failure

### Requirement: Front controller bootstraps the HTTP lifecycle

The application SHALL expose a single front controller at `public/index.php` that constructs a Request from PHP globals, matches it against the route collection, dispatches to the matched handler, and sends the resulting Response.

#### Scenario: Request dispatched to a handler

- **WHEN** an HTTP request reaches `public/index.php`
- **THEN** the front controller builds a Request, resolves the matching route, invokes its handler, and emits the handler's Response

#### Scenario: Unknown route returns 404

- **WHEN** a request targets a path that matches no registered route
- **THEN** the front controller responds with HTTP status 404

### Requirement: Hello world route

The application SHALL register one route that returns a `hello world` response so the skeleton is verifiable end to end.

#### Scenario: Hello world responds

- **WHEN** a client sends `GET /hello`
- **THEN** the response has HTTP status 200
- **AND** the body contains the text `hello world`
