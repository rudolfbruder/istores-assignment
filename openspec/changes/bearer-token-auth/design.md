## Context

The HTTP skeleton has a front controller, routing, and a DI container wiring controllers → repository → PDO. There is no authentication: every route is open. The assignment requires a Bearer token, configurable via the application config, with non-matching requests rejected. This change adds that one gate uniformly so the upcoming write endpoints (create/update/delete) inherit it for free. Auth logic lives in a dedicated class, not inline in the front controller.

## Goals / Non-Goals

**Goals:**
- Reject any non-public request lacking a valid `Authorization: Bearer <API_TOKEN>` with `401 Unauthorized`.
- Constant-time token comparison (`hash_equals`) — no early-exit timing leak.
- Token sourced from config (`API_TOKEN` in `.env`), never hardcoded.
- Per-route public opt-out so the `/hello` smoke test stays open.
- Auth in a unit-testable `TokenAuthenticator` class, wired via the DI container; front controller stays thin.
- Fail closed when no token is configured.

**Non-Goals:**
- Users, roles, sessions, JWT, token rotation/expiry — a single shared static token is what the assignment asks for.
- Rate limiting / brute-force lockout.
- Per-scope or per-route distinct tokens (one token gates the whole API).

## Decisions

- **Where the check runs.** In `public/index.php`, *after* `match()` (so the matched route's defaults — including `_public` — are known) and *before* `$container->get($class)->$method()`. Rationale: running after match means an unknown path still returns 404 (not 401), which is correct — you don't leak which paths exist behind auth for routes that don't exist at all. The matched route's `_public` default decides whether to enforce. Alternative — a Symfony `EventDispatcher`/kernel with listeners — is the "real" framework approach but pulls in `symfony/http-kernel` (not in the allowed four) for one gate; an explicit call in the front controller is simpler and stays within the allowed packages.
- **`TokenAuthenticator` shape.** `__construct(private ?string $configuredToken)`. `isValid(Request $request): bool` extracts the bearer token and `hash_equals` it against the configured value. A thin `extractBearerToken(Request): ?string` parses the `Authorization` header (`Bearer ` prefix, case-insensitive scheme). The front controller calls `isValid()` and builds the 401 itself, OR the class exposes a helper returning a `Response|null` — chosen: keep the class pure (`isValid`) and let the front controller own the HTTP response, so the class has no HttpFoundation Response dependency and is trivially testable.
- **Constant-time compare.** `hash_equals($configured, $provided)`. `hash_equals` requires both args be strings; provided token is coerced to `''` when absent. Comparing against an empty configured token still runs `hash_equals` (no short-circuit) but can never match a non-empty provided token — and an empty provided token against empty configured would match, which is why **empty configured token must fail closed before the compare** (guard: if `configuredToken` is null/empty → invalid).
- **Per-route opt-out via route default.** Routes carry `'_public' => true` in their `defaults`. After match, `($parameters['_public'] ?? false) === true` skips the gate. Default (absent) = protected, so new routes are secure by default — you must explicitly opt out. `/hello` gets `_public => true`.
- **401 response shape.** `JsonResponse(['error' => 'Unauthorized'], 401)` with header `WWW-Authenticate: Bearer` (RFC 6750). JSON keeps the API consistent (all other responses are JSON). No detail about whether the header was missing vs wrong — avoids an oracle.
- **Config wiring.** `API_TOKEN` read via `Config::get('API_TOKEN')`. Registered in `src/container.php` as `TokenAuthenticator` with the token string argument pulled from the same `Config::fromEnvFile()` already built for PDO. Front controller does `$container->get(TokenAuthenticator::class)`.

## Risks / Trade-offs

- **Single shared token = coarse auth** → exactly the assignment's requirement; documented as intentional. Rotation means editing `.env` + restart.
- **Auth check in the front controller, not a middleware pipeline** → with one cross-cutting concern this is fine; if more middleware appear (logging, CORS), refactor into a small ordered middleware list. Noted, not built.
- **`_public` opt-out is opt-*out*, secure-by-default** → a typo in the flag name silently leaves a route protected (fails safe), never accidentally open. Acceptable direction of failure.
- **No constant-time guarantee across the whole request** → timing of route matching etc. is not constant-time, but the *token comparison* is, which is the part an attacker can probe. Sufficient for this threat model.

## Migration Plan

Additive. After this change: set `API_TOKEN` in `.env`. `GET /products` without a valid header → 401; with `Authorization: Bearer <API_TOKEN>` → 200. `GET /hello` → 200 regardless. Update the smoke-test instructions to note product endpoints now need the header. No DB or data migration.

## Open Questions

- None blocking. Token is a single configured string; format is unconstrained (any non-empty string in `API_TOKEN`).
