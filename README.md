# iStores Product API

Framework-less PHP 8.4 REST API for product management (interview take-home).
Built on four Symfony components — `http-foundation`, `routing`,
`dependency-injection`, `http-client` — plus raw PDO. No full-stack framework.

## Requirements

- PHP 8.4+
- Composer
- MySQL (via Docker) — for later changes; not needed for the hello route yet

## Setup

```bash
composer install
cp .env.example .env   # then edit values
```

## Run

Hosted with **Laravel Herd** — it auto-serves the project at
`http://istores.test` with the web root set to `public/`. Nothing to start
manually.

Fallback without Herd (built-in dev server, single-threaded, dev only):

```bash
php -S localhost:8000 -t public
```

`public/` is the web root; `public/index.php` is the single front controller.

## Database & migrations

Needs a running MySQL database named `istores` (Docker / DBngin / Herd) with
connection values set in `.env` (`DB_*`).

```bash
php bin/migrate.php           # apply pending migrations
php bin/migrate.php --fresh   # drop ALL tables in DB_DATABASE, re-run from first (dev only)
```

Migrations are forward-only `.sql` files in `migrations/`, numbered so filename
order is run order. Applied files are tracked in a `migrations` table, so
re-running is a no-op. `--fresh` wipes only the configured `DB_DATABASE`.

### Seed sample data

Imports products from DummyJSON (`symfony/http-client`) into the `products`
table. Run migrations first.

```bash
php bin/seed.php        # import 100 products (default)
php bin/seed.php 50     # import 50
```

Mapping: `title`→`name`, `price`→`price_without_vat`, plus `description`,
`brand` (falls back to `Unknown`), `category`. `vat_rate` defaults to `20.00`
(DummyJSON has no VAT field). Re-runs skip products whose `name` already exists.

## API

### Authentication

All endpoints except `GET /hello` require a Bearer token. Send the configured
`API_TOKEN` (see `.env`) in the `Authorization` header:

```bash
curl -H "Authorization: Bearer $API_TOKEN" http://istores.test/products
```

A missing, malformed, or wrong token returns `401`:

```
HTTP/1.1 401 Unauthorized
WWW-Authenticate: Bearer
Content-Type: application/json

{"error":"Unauthorized"}
```

The token is compared in constant time (`hash_equals`). If `API_TOKEN` is unset
or empty the API fails closed — every protected request is rejected.

### `GET /products`

Paginated product list with filtering. Each item includes `priceWithVat`
computed as `round(priceWithoutVat * (1 + vatRate/100), 2)`.

Query params:

| Param      | Default | Notes                                  |
|------------|---------|----------------------------------------|
| `page`     | 1       | 1-based; values < 1 fall back to 1     |
| `perPage`  | 20      | clamped to 1..100                      |
| `category` | —       | exact match filter                     |
| `brand`    | —       | exact match filter (combines with `category`) |

```bash
curl -H "Authorization: Bearer $API_TOKEN" \
  "http://istores.test/products?page=2&perPage=10&category=beauty"
```

```json
{
  "data": [
    { "id": 1, "name": "Essence Mascara Lash Princess", "description": "...",
      "brand": "Essence", "category": "beauty",
      "priceWithoutVat": 9.99, "vatRate": 20, "priceWithVat": 11.99 }
  ],
  "meta": { "page": 1, "perPage": 20, "total": 100, "totalPages": 5 }
}
```

### `POST /products` — create

Body (JSON). Required: `name` (unique), `brand`, `category`, `priceWithoutVat`,
`vatRate`. Optional: `description`.

```bash
curl -X POST -H "Authorization: Bearer $API_TOKEN" -H "Content-Type: application/json" \
  -d '{"name":"Widget","brand":"Acme","category":"tools","priceWithoutVat":100,"vatRate":20}' \
  http://istores.test/products
# 201 Created, Location: /products/{id}, body = created product incl. priceWithVat
```

### `PUT /products/{id}` — update (full replace)

Same body and rules as create (all required fields). Renaming a product to its
own current name is allowed.

```bash
curl -X PUT -H "Authorization: Bearer $API_TOKEN" -H "Content-Type: application/json" \
  -d '{"name":"Widget","brand":"Acme","category":"tools","priceWithoutVat":120,"vatRate":20}' \
  http://istores.test/products/42
# 200 OK, body = updated product
```

### `DELETE /products/{id}` — delete

```bash
curl -X DELETE -H "Authorization: Bearer $API_TOKEN" http://istores.test/products/42
# 204 No Content
```

### `POST /products/test?source=…` — create a test product

Creates one product from a chosen data source. `source` is a query parameter:
`local` (bundled dataset, offline — default) or `dummyjson` (one product
fetched from DummyJSON via `symfony/http-client`). A unique suffix is appended
to the name so repeated calls always succeed.

```bash
curl -X POST -H "Authorization: Bearer $API_TOKEN" \
  "http://istores.test/products/test?source=local"      # 201, offline
curl -X POST -H "Authorization: Bearer $API_TOKEN" \
  "http://istores.test/products/test?source=dummyjson"  # 201, from DummyJSON
# unknown source -> 400; DummyJSON unreachable -> 502
```

### Status codes (writes)

| Code | When |
|------|------|
| `201` | created |
| `200` | updated |
| `204` | deleted |
| `400` | malformed JSON body |
| `401` | missing/invalid Bearer token |
| `404` | unknown id (update/delete) |
| `409` | duplicate `name` |
| `422` | validation failed — body `{error, details: {field: msg}}` |

## Verify

```bash
curl -i http://istores.test/hello       # 200, body: hello world (public)
curl -i http://istores.test/nope        # 404
curl -i http://istores.test/products    # 401 (no token)
curl -H "Authorization: Bearer $API_TOKEN" \
     http://istores.test/products       # 200, paginated JSON
# or, with php -S: localhost:8000/...
```

## Tests

```bash
composer test          # or: vendor/bin/phpunit
```

PHPUnit (dev-only). Unit tests in `tests/Unit/` cover the hand-rolled logic with
no DB or network: VAT computation, the validator, the Bearer authenticator, and
the test-product sources (DummyJSON mapping is tested via `MockHttpClient`).
End-to-end `curl` checks for every endpoint are in [`TESTING.md`](TESTING.md).

## Layout

```
public/index.php          front controller (build Request -> match -> dispatch -> send)
src/routes.php            RouteCollection (method+path -> _controller)
src/Controller/           request handlers (plain classes, return a Response)
tests/Unit/               PHPUnit unit tests (logic, no infra)
```

## Configuration

Config comes from `.env` (gitignored). See `.env.example` for keys:
database connection (`DB_*`, database `istores`) and the API Bearer token
(`API_TOKEN`) enforced on all endpoints except `GET /hello`.

`.env` is loaded by **`symfony/dotenv`** at each entry point; the DI container
reads the values with the `%env(...)%` processor (e.g. `%env(DB_HOST)%`,
`%env(default::API_TOKEN)%`). No hand-rolled config object.

### Dependencies

Runtime packages are the four allowed by the assignment —
`symfony/http-foundation`, `symfony/dependency-injection`, `symfony/routing`,
`symfony/http-client` — plus one extra:

- **`symfony/dotenv`** — idiomatic `.env` loading. Justified: replaces a naive
  hand-written parser, is small and focused, and pairs with the DI `%env()%`
  processor (which is part of the already-allowed dependency-injection
  component). Persistence is raw **PDO**, no ORM.
