## MODIFIED Requirements

### Requirement: Front controller bootstraps the HTTP lifecycle

The application SHALL expose a single front controller at `public/index.php` that constructs a Request from PHP globals, matches it against the route collection, **enforces authentication for protected routes**, resolves the matched handler from the DI container, dispatches to it, and sends the resulting Response.

#### Scenario: Request dispatched to a handler

- **WHEN** an authenticated HTTP request reaches `public/index.php` for a protected route
- **THEN** the front controller builds a Request, resolves the matching route, verifies the Bearer token, obtains the handler from the container, invokes it, and emits the handler's Response

#### Scenario: Unknown route returns 404

- **WHEN** a request targets a path that matches no registered route
- **THEN** the front controller responds with HTTP status 404
- **AND** the authentication check does not run (matching fails first)

#### Scenario: Unauthenticated request to a protected route returns 401

- **WHEN** a request matches a protected route but lacks a valid Bearer token
- **THEN** the front controller responds with HTTP status 401 and does not invoke the handler
