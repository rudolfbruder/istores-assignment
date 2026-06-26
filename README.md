# iStores Product API

A small **HTTP REST API for product management**, written in **PHP 8.4 without a
framework**. It stands on four Symfony components — `http-foundation`,
`routing`, `dependency-injection`, `http-client` — plus `symfony/dotenv` and raw
**PDO**. No Laravel, no Symfony full-stack, no ORM.

Features: create / update / delete / list products (pagination + filtering,
price-with-VAT in responses), a "create test product" endpoint backed by a local
dataset or DummyJSON, and Bearer-token authentication.

---

## Requirements

- **PHP 8.4+** with `pdo_mysql` (`php -v`, `php -m | grep pdo_mysql`)
- **Composer**
- **MySQL 8 / MariaDB** (any way you like — Docker shown below)
- `curl` (to try the API)

---

## Quick start

From a clone of this repo:

```bash
# 1. Install dependencies (the Symfony components + PDO are all you need)
composer install

# 2. Create your config from the template
cp .env.example .env
```

### 2a. Start a database

**Docker is optional — use whatever MySQL/MariaDB you already have** (a local
install, DBngin, Laravel Herd's bundled MySQL, a remote server, etc.). All the
API needs is a reachable database and matching `DB_*` values in `.env`. Just
create an empty database named `istores` (or any name — set `DB_DATABASE` to
match):

```sql
CREATE DATABASE istores;
```

If you'd rather spin one up from scratch, the fastest reproducible option is
Docker:

```bash
docker run --name istores-db -e MYSQL_ALLOW_EMPTY_PASSWORD=yes \
  -e MYSQL_DATABASE=istores -p 3306:3306 -d mysql:8
```

Either way, the defaults already in `.env.example`
(`DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=istores`, `DB_USERNAME=root`,
empty password) assume a local MySQL on the standard port. Using your own DB,
different credentials, or a different port? Edit `.env` accordingly.

### 2b. Set your API token

Open `.env` and set `API_TOKEN` to any secret string — this is the Bearer token
clients must send:

```dotenv
API_TOKEN=local-dev-secret-token
```

> If `API_TOKEN` is empty or missing, the API **rejects every request** (fails
> closed). Set it before you start.

### 3. Build the schema and (optionally) load sample data

```bash
php bin/migrate.php --fresh   # create the products table from scratch
php bin/seed.php              # OPTIONAL: import ~100 products from DummyJSON
```

### 4. Serve

```bash
php -S localhost:8000 -t public
```

The base URL is now `http://localhost:8000`. (Using **Laravel Herd**? It
auto-serves at `http://istores.test` with web root `public/` — skip this step
and use that URL instead.)

### 5. Smoke test

```bash
curl -i http://localhost:8000/hello     # -> 200, body: hello world  (public, no token)
```

---

## Using the API

Every endpoint **except `GET /hello`** requires the Bearer token. Export your
base URL and token once so the examples below are copy-pasteable:

```bash
export BASE=http://localhost:8000          # or http://istores.test for Herd
export TOKEN=local-dev-secret-token        # must equal API_TOKEN in .env
```

Send it as `Authorization: Bearer <token>`. A missing / wrong / malformed token
returns `401`:

```
HTTP/1.1 401 Unauthorized
WWW-Authenticate: Bearer
Content-Type: application/json

{"error":"Unauthorized"}
```

### Endpoints at a glance

| Method & path | Purpose |
|---|---|
| `GET /products` | List with pagination + filtering (includes `priceWithVat`) |
| `POST /products` | Create a product |
| `PUT /products/{id}` | Update a product (full replace) |
| `DELETE /products/{id}` | Delete a product |
| `POST /products/test?source=local\|dummyjson` | Create a test product from a data source |

Product fields — required: `name` (**unique**), `brand`, `category`,
`priceWithoutVat`, `vatRate`. Optional: `description`.
`priceWithVat = round(priceWithoutVat * (1 + vatRate / 100), 2)` (VAT rate is a
percent, e.g. `20`).

---

## Reproducible CRUD walkthrough

Run these in order — each step is a complete `curl` command.

**1. Create a product** → `201 Created`, with a `Location` header and the created
body (note the `priceWithVat`):

```bash
curl -i -X POST "$BASE/products" \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{
    "name": "Walkthrough Widget",
    "description": "Created from the README",
    "brand": "Acme",
    "category": "tools",
    "priceWithoutVat": 100,
    "vatRate": 20
  }'
```

**2. List products** (the new one is in `data`); try pagination + filters:

```bash
curl -s "$BASE/products?page=1&perPage=10&category=tools" \
  -H "Authorization: Bearer $TOKEN"
```

Response shape:

```json
{
  "data": [
    { "id": 1, "name": "Walkthrough Widget", "description": "Created from the README",
      "brand": "Acme", "category": "tools",
      "priceWithoutVat": 100, "vatRate": 20, "priceWithVat": 120 }
  ],
  "meta": { "page": 1, "perPage": 10, "total": 1, "totalPages": 1 }
}
```

List query params: `page` (default 1), `perPage` (default 20, clamped 1–100),
`category`, `brand` (exact match; combine to AND them).

**3. Update it** (full replace — send all required fields). Use the `id` from
step 1; here we assume `1`:

```bash
curl -i -X PUT "$BASE/products/1" \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{
    "name": "Walkthrough Widget",
    "brand": "Acme",
    "category": "tools",
    "priceWithoutVat": 150,
    "vatRate": 20
  }'
# -> 200 OK, body shows priceWithVat now 180
```

**4. Delete it**:

```bash
curl -i -X DELETE "$BASE/products/1" -H "Authorization: Bearer $TOKEN"
# -> 204 No Content
```

**5. Create a test product** (no body — data comes from the chosen `source`):

```bash
curl -i -X POST "$BASE/products/test?source=local"      -H "Authorization: Bearer $TOKEN"
curl -i -X POST "$BASE/products/test?source=dummyjson"  -H "Authorization: Bearer $TOKEN"
```

`source=local` uses a bundled dataset (works offline; the default if `source` is
omitted). `source=dummyjson` fetches one product from DummyJSON. A unique suffix
is added to the name, so you can run these repeatedly. Unknown `source` → `400`;
DummyJSON unreachable → `502`.

### Error responses you can trigger

```bash
# Missing required field -> 422 with per-field details
curl -s -X POST "$BASE/products" -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" -d '{"name":"X","category":"c","priceWithoutVat":1,"vatRate":1}'
# {"error":"Validation failed","details":{"brand":"brand is required"}}

# Duplicate name -> 409   |   Malformed JSON -> 400   |   No token -> 401
# Unknown id on PUT/DELETE -> 404
```

| Code | Meaning |
|------|---------|
| `200` | OK (list, update) |
| `201` | Created (`Location` header set) |
| `204` | Deleted (no body) |
| `400` | Malformed JSON body / unknown `source` |
| `401` | Missing or invalid Bearer token |
| `404` | Unknown route or product id |
| `409` | Duplicate `name` |
| `422` | Validation failed — `{error, details: {field: message}}` |
| `502` | Remote source (DummyJSON) fetch failed |

A full per-endpoint test script (success **and** error cases) is in
[`TESTING.md`](TESTING.md).

---

## Running the tests

```bash
composer test        # or: vendor/bin/phpunit
```

PHPUnit (dev-only dependency). Unit tests in `tests/Unit/` cover the hand-rolled
logic with **no database or network** required: VAT computation, the validator,
the Bearer authenticator, and the test-product sources (DummyJSON mapping is
tested via Symfony's `MockHttpClient`). Expect `OK (33 tests)`.

---

## Database & migrations

```bash
php bin/migrate.php           # apply pending migrations (idempotent)
php bin/migrate.php --fresh   # drop ALL tables in DB_DATABASE, re-run from first (dev only)
php bin/seed.php [N]          # import N products from DummyJSON (default 100)
```

Migrations are forward-only `.sql` files in `migrations/`, numbered so filename
order is run order, tracked in a `migrations` table (re-running is a no-op).

---

## How it fits together

```
public/index.php     front controller: load .env -> build container -> match route
                     -> authenticate -> dispatch -> send Response
src/routes.php       RouteCollection (method + path -> controller)
src/Controller/      thin controllers: parse request, delegate, shape JSON
src/Service/         ProductService: validate -> unique-name -> persist
src/Validation/      hand-rolled ProductValidator
src/Repository/      raw parameterized PDO (no ORM)
src/Security/        TokenAuthenticator (constant-time Bearer check)
src/TestProduct/     local + DummyJSON sources for the test-product endpoint
tests/Unit/          PHPUnit unit tests
```

### Configuration & dependencies

Config is read from `.env` (gitignored; see `.env.example`). `symfony/dotenv`
loads it at each entry point and the DI container reads values via the
`%env(...)%` processor — no hand-rolled config object.

Runtime packages are the four allowed by the assignment
(`symfony/http-foundation`, `symfony/dependency-injection`, `symfony/routing`,
`symfony/http-client`) plus **`symfony/dotenv`** (idiomatic `.env` loading,
replaces a naive parser). Persistence is raw **PDO**. `phpunit/phpunit` is a
dev-only dependency.
