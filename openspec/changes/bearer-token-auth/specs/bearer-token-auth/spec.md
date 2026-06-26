## ADDED Requirements

### Requirement: Bearer token required on protected endpoints

Every protected endpoint SHALL require an `Authorization` header of the form `Bearer <token>` whose `<token>` exactly equals the configured `API_TOKEN`. Requests that do not match SHALL be rejected with HTTP status 401 and never reach the controller. The token comparison SHALL be constant-time (`hash_equals`).

#### Scenario: Valid token is accepted

- **WHEN** a client sends a request to a protected endpoint with header `Authorization: Bearer <API_TOKEN>`
- **THEN** the request is dispatched to the controller and the normal response is returned

#### Scenario: Missing Authorization header is rejected

- **WHEN** a client sends a request to a protected endpoint with no `Authorization` header
- **THEN** the response has HTTP status 401
- **AND** the controller is not invoked

#### Scenario: Wrong token is rejected

- **WHEN** a client sends `Authorization: Bearer wrong-token` to a protected endpoint
- **THEN** the response has HTTP status 401

#### Scenario: Malformed Authorization header is rejected

- **WHEN** a client sends an `Authorization` header that is not a `Bearer <token>` scheme (e.g. `Basic ...` or a bare token)
- **THEN** the response has HTTP status 401

### Requirement: 401 response shape

A rejected request SHALL receive a JSON body and a `WWW-Authenticate: Bearer` header. The response SHALL NOT disclose whether the header was missing versus incorrect.

#### Scenario: Unauthorized response is JSON with challenge header

- **WHEN** a request is rejected for failing authentication
- **THEN** the response status is 401 with `Content-Type: application/json`
- **AND** the body is a JSON object with an `error` field
- **AND** a `WWW-Authenticate: Bearer` header is present

### Requirement: Configurable token, fail closed

The token SHALL be sourced from application configuration (`API_TOKEN` in `.env`) and never hardcoded. If `API_TOKEN` is unset or empty, every protected request SHALL be rejected (fail closed) — no request can authenticate against an unconfigured token.

#### Scenario: Token comes from configuration

- **WHEN** `API_TOKEN` is set in `.env` to a value
- **THEN** only requests presenting exactly that value as the bearer token are accepted

#### Scenario: Unconfigured token denies all

- **WHEN** `API_TOKEN` is unset or empty
- **AND** a client sends any request (with or without an `Authorization` header) to a protected endpoint
- **THEN** the response has HTTP status 401

### Requirement: Public route opt-out

Routes SHALL be protected by default. A route MAY opt out of authentication by declaring a `_public => true` default, in which case the authenticator is not enforced for it.

#### Scenario: Public route bypasses auth

- **WHEN** a client sends `GET /hello` (a route marked `_public`) with no `Authorization` header
- **THEN** the response has HTTP status 200

#### Scenario: New routes are protected by default

- **WHEN** a route is registered without a `_public` default
- **THEN** requests to it require a valid Bearer token
