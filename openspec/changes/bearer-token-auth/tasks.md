## 1. Config

- [ ] 1.1 Add `API_TOKEN=` to `.env.example` with a comment; set a real dev value in `.env`

## 2. Authenticator

- [ ] 2.1 Create `src/Security/TokenAuthenticator.php`: `__construct(private ?string $configuredToken)`
- [ ] 2.2 `extractBearerToken(Request $request): ?string` — read `Authorization` header, match `Bearer ` scheme (case-insensitive), return the token or null
- [ ] 2.3 `isValid(Request $request): bool` — fail closed if `configuredToken` is null/empty; otherwise `hash_equals((string)$configuredToken, (string)$this->extractBearerToken($request))` (constant-time)

## 3. Container

- [ ] 3.1 Register `TokenAuthenticator` in `src/container.php` with `Config::get('API_TOKEN')` as its argument (reuse the `Config` already built for PDO); make it `public()` so the front controller can `get()` it

## 4. Front controller

- [ ] 4.1 In `public/index.php`, after `match()` and before dispatch: if `($parameters['_public'] ?? false) !== true`, resolve `TokenAuthenticator` and call `isValid($request)`
- [ ] 4.2 On invalid: send `JsonResponse(['error' => 'Unauthorized'], 401)` with header `WWW-Authenticate: Bearer`; do not invoke the controller

## 5. Routes

- [ ] 5.1 Mark `GET /hello` with `_public => true` default in `src/routes.php`; leave `/products` protected (no flag)

## 6. Verify

- [ ] 6.1 `GET /products` with no header → 401 JSON `{error}` + `WWW-Authenticate: Bearer`
- [ ] 6.2 `GET /products` with `Authorization: Bearer <API_TOKEN>` → 200 list
- [ ] 6.3 `GET /products` with a wrong token → 401; malformed header (`Basic ...`) → 401
- [ ] 6.4 `GET /hello` with no header → 200 (public)
- [ ] 6.5 Empty `API_TOKEN` in `.env` → `GET /products` (even with a header) → 401 (fail closed)
- [ ] 6.6 Update `README.md` / `CLAUDE.md`: product endpoints need the Bearer header; document `API_TOKEN`
