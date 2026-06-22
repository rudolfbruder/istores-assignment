## Context

Greenfield, empty repo. Target is a framework-less PHP 8.4+ REST API for product management, built on four allowed Symfony components plus PDO. This first change is deliberately tiny: prove the HTTP lifecycle wiring with one route before adding DB, auth, and product logic. The developer is a Laravel dev doing plain PHP for the first time, so the skeleton should mirror what a framework hides (front controller, routing, DI, request/response) using the Symfony components directly.

## Goals / Non-Goals

**Goals:**
- Pin the four allowed Symfony components via Composer, PHP 8.4+ enforced.
- Hand-assembled front controller demonstrating Request → match → dispatch → Response.
- One `GET /hello` route returning `hello world`, runnable via `php -S`.
- Layout that later changes extend (controllers, repositories, DI) without restructuring.

**Non-Goals:**
- Database / PDO, Bearer auth, product CRUD, validation, VAT, pagination — all later changes.
- A full DI container config (introduce when a service graph actually exists).
- Tests / CI setup beyond a manual curl check.

## Decisions

- **Routing via `symfony/routing` `RouteCollection` + `UrlMatcher`.** Define routes in code (a `routes.php` returning a `RouteCollection`), match in the front controller. Alternative — attribute-based loading — adds a config-loader dependency and indirection not worth it for one route. Each route's `_controller` default names a handler; the front controller resolves and calls it.
- **Handler returns an HTTP-Foundation `Response`.** Front controller calls `$response->send()`. Keeps the contract identical to how every later controller will behave.
- **Defer the DI container.** With one stateless handler there is no graph to wire. `symfony/dependency-injection` stays in `composer.json` (allowed + needed soon) but is not constructed yet. Introducing it now would be ceremony over substance; note it as the next change's concern.
- **PSR-4 autoload `App\\` → `src/`.** Standard, matches Laravel-dev expectations.
- **`public/` as web root.** `php -S localhost:8000 -t public` for dev. Front controller is the only entry; keeps `vendor/` and `src/` out of the served root.

## Risks / Trade-offs

- **Deferring DI may need light refactor later** → handler resolution kept behind a single dispatch point in `index.php`, so swapping "call function" for "container->get(controller)" touches one spot.
- **`php -S` is dev-only, single-threaded** → acceptable for an interview deliverable; document it's not production.
- **Routing without a config cache** → negligible at this scale; revisit only if route count grows large.

## Migration Plan

Additive only — empty repo. No rollback concern beyond discarding the commit. Verify with `composer install` then `php -S localhost:8000 -t public` and `curl localhost:8000/hello`.

## Open Questions

- Route path `GET /` vs `GET /hello` — spec uses `/hello`; trivial to add `/` too. Not blocking.
