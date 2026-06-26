# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project status

Greenfield. As of writing, the directory is empty — nothing has been built yet. This is an **interview take-home assignment for iStores** (a Slovak company; original task text is in Slovak). The developer is an experienced **Laravel** developer doing this in plain PHP for the first time, so explain Symfony-package / framework-less idioms when they come up.

The plan is to drive the build with **OpenSpec** (spec-driven workflow). Expect a restart after OpenSpec is installed.

## The assignment (source of truth)

Build an **HTTP REST API for product management**.

### Product attributes (`*` = required, must be enforced)
- `name`* — required **and unique**
- `description`
- `brand`*
- `category`*
- `priceWithoutVat`* (cena bez DPH)
- `vatRate`* (DPH sadzba)

### Required endpoints
1. **Create** product.
2. **Update** product.
3. **Delete** product.
4. **List** products — with **pagination** and **filtering by category and brand**. Each item's response **must include the price *with* VAT** (computed from `priceWithoutVat` + `vatRate`).
5. **Create a test product** — data source is either a local dataset or `https://dummyjson.com/docs/products` (single product). Source is chosen via a `source` GET parameter.

### Auth
- **Bearer token**, value set via application configuration. Reject requests whose token does not match the configured value.

## Hard constraints (from the assignment — do not violate)

- **PHP 8.4+**.
- **No PHP framework** (no Laravel, no Symfony full-stack). Framework-less by design — they want to see understanding of the HTTP lifecycle, DI, routing, etc.
- **Allowed Composer packages out of the box:** `symfony/http-foundation`, `symfony/dependency-injection`, `symfony/routing`, `symfony/http-client`. Any **additional** package must be **justified** — prefer standing on the four allowed packages + PHP stdlib before reaching for anything else.
- **Database:** MySQL, MariaDB, or PostgreSQL (pick one; use raw **PDO** — no ORM unless justified).
- **Deliverable:** a **Git repository**.

## Intended architecture (framework-less, Laravel-dev translation)

There is no framework, so the plumbing Laravel normally provides is assembled by hand from the four Symfony components:

| Concern | How | Laravel equivalent |
|---|---|---|
| Front controller | `public/index.php` — build container, match route, dispatch, send `Response` | `public/index.php` + kernel |
| Routing | `symfony/routing` — map method+path → handler, extract `{id}` | `Route::post(...)` |
| Request/Response | `symfony/http-foundation` — `Request`, `JsonResponse` | Laravel `Request` (extends this) |
| DI container | `symfony/dependency-injection` — wire controllers → repositories → PDO | Service container |
| Outgoing HTTP | `symfony/http-client` — fetch from dummyjson | `Http::get()` / Guzzle |
| Persistence | raw **PDO** + hand-written SQL | Eloquent (absent) |
| Validation | hand-rolled validator (required fields, unique `name`) | Form requests (absent) |
| Auth | small middleware comparing Bearer token to config value | `auth` middleware (absent) |

### Things to build by hand (no framework gives them)
- **Validation layer** — required fields + unique `name` (unique enforced at DB level *and* validated for a clean error).
- **Auth check** — Bearer token from `Authorization` header vs configured value.
- **VAT computation** — `priceWithVat = priceWithoutVat * (1 + vatRate/100)` (confirm rate convention: percent vs fraction) — surface in list responses.
- **Pagination + filtering** — translate query params into safe parameterized SQL.

## Conventions to honor

- Keep external dependencies to the four allowed packages; **document the reason** in the README/commit for any extra package added.
- Use **parameterized PDO** statements everywhere (no string-interpolated SQL).
- Config (Bearer token, DB DSN/credentials, etc.) via environment / config file, not hardcoded.
- Result must be a clean Git repo — commit meaningfully.

## Commands

### Quick start (from scratch)

```bash
composer install                 # 1. install the four Symfony packages
cp .env.example .env             # 2. config — edit DB_* (database: istores) + API_TOKEN
# 3. ensure MySQL is running and the `istores` database exists (Docker / DBngin / Herd)
php bin/migrate.php --fresh      # 4. build schema from scratch (drops all tables, runs all migrations)
php bin/seed.php                 # 5. (optional) load 100 sample products from DummyJSON
# 6. serve: Laravel Herd auto-serves at http://istores.test (web root public/)
#    or fallback: php -S localhost:8000 -t public
curl -i http://istores.test/hello   # 7. verify → 200, body: hello world
```

**Migrate from fresh:** `php bin/migrate.php --fresh` — drops every table in
`DB_DATABASE` (`istores`) then re-applies all migrations from `001`. Dev only;
it prints which database it will wipe. Plain `php bin/migrate.php` applies only
pending migrations (idempotent).

### Reference

- **Install deps:** `composer install`
- **Config:** `cp .env.example .env` then edit (`DB_*` → database `istores`, `API_TOKEN`)
- **Serve (Herd):** the developer uses **Laravel Herd** for local hosting — it auto-serves the project, web root `public/`, typically at `http://istores.test`. No manual server command needed.
- **Serve (fallback):** `php -S localhost:8000 -t public` (built-in dev server; single-threaded, dev only)
- **Migrate:** `php bin/migrate.php` (apply pending) · `php bin/migrate.php --fresh` (drop all tables in `DB_DATABASE`, re-run from first — dev only)
- **Seed:** `php bin/seed.php [N]` — import N (default 100) products from DummyJSON via `symfony/http-client` into `products` (run migrate first)
- **Smoke test:** `curl -i http://istores.test/hello` (or `localhost:8000/hello`) → 200 `hello world`
- **Tests:** `composer test` (or `vendor/bin/phpunit`). PHPUnit, dev-only. Unit tests in `tests/Unit/` cover the hand-rolled logic — VAT, validator, Bearer authenticator, test-product sources (DummyJSON mapping via `MockHttpClient`). No DB/network needed. Manual end-to-end checks live in `TESTING.md`.

Migrations: forward-only `.sql` in `migrations/`, tracked in a `migrations` table; runner `bin/migrate.php`. Schema: `products` table (assignment attrs, UNIQUE `name`, decimal money/rate). Config: `.env` is loaded by **`symfony/dotenv`** at each entry point (`public/index.php`, `bin/*`); the DI container reads values with the **`%env(...)%`** processor (e.g. `%env(DB_HOST)%`, `%env(default::API_TOKEN)%`). `Database::connect()` takes explicit params (container passes `%env%`); `Database::fromEnv()` is the CLI convenience. The container is built per request and compiled with `compile(true)` so `%env%` placeholders resolve to real values. `symfony/dotenv` is the one package beyond the four allowed — justified as idiomatic env loading (replaces a naive hand parser); dev work only, focused, tiny.

Hosting: **Laravel Herd**. Front controller `public/index.php`; Herd points the site root at `public/`.
