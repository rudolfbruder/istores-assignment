## MODIFIED Requirements

### Requirement: Front controller bootstraps the HTTP lifecycle

The application SHALL expose a single front controller at `public/index.php` that constructs a Request from PHP globals, matches it against the route collection, resolves the matched handler **from the DI container**, dispatches to it, and sends the resulting Response.

#### Scenario: Request dispatched to a handler

- **WHEN** an HTTP request reaches `public/index.php`
- **THEN** the front controller builds a Request, resolves the matching route, obtains its handler from the container, invokes it, and emits the handler's Response

#### Scenario: Unknown route returns 404

- **WHEN** a request targets a path that matches no registered route
- **THEN** the front controller responds with HTTP status 404
