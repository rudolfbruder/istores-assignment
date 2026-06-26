## Why

The assignment requires Bearer-token authentication: requests must carry a token (set via application configuration) and any request whose token does not match SHALL be rejected. None of the current endpoints are protected — `GET /products` and every future write endpoint are open. This change adds auth once, uniformly, before any create/update/delete endpoint is built on top of it.

## What Changes

- Add a `TokenAuthenticator` that compares the request's `Authorization: Bearer <token>` header against the configured `API_TOKEN` using a constant-time comparison (`hash_equals`).
- The front controller runs the authenticator **before** dispatching to a controller; a failed check short-circuits with `401 Unauthorized` (JSON body, `WWW-Authenticate: Bearer` header) and the controller is never invoked.
- Per-route opt-out: routes may set a `_public => true` default to skip auth. `GET /hello` (the smoke test) is marked public; all product endpoints require a valid token.
- **Fail closed:** if `API_TOKEN` is unset/empty in config, every non-public request is rejected (no token can match an empty configured value).
- `API_TOKEN` added to `.env` / `.env.example`; the authenticator is registered in the DI container and injected into the front controller flow (no auth logic inline in `index.php`).

## Capabilities

### New Capabilities
- `bearer-token-auth`: Bearer-token authentication — comparing the `Authorization` header against a configured token, rejecting mismatches with 401, with a per-route public opt-out.

### Modified Capabilities
- `http-skeleton`: The front controller gains an authentication step that runs after route match and before controller dispatch.
- `service-container`: The container registers the `TokenAuthenticator` (configured token injected) so the front controller resolves it instead of constructing it inline.

## Impact

- New files: `src/Security/TokenAuthenticator.php`.
- Modified: `public/index.php` (run auth before dispatch), `src/container.php` (register authenticator), `src/routes.php` (mark `/hello` `_public`), `.env` / `.env.example` (`API_TOKEN`).
- Behavioral: `GET /products` now requires `Authorization: Bearer <API_TOKEN>`; unauthenticated calls return 401. `GET /hello` stays public.
- Depends on `Config` (already reads `.env`) and the DI container from `list-products-endpoint`.
