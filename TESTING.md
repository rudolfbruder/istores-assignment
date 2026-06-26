# Testing the API

Manual end-to-end test guide for every endpoint — method, URL, headers, body,
and expected responses (success **and** error cases). Uses `curl`.

## Setup

```bash
# 1. Install, configure, build schema, seed sample data
composer install
cp .env.example .env            # set API_TOKEN + DB_* (database: istores)
php bin/migrate.php --fresh     # drop + rebuild schema
php bin/seed.php                # load ~100 products from DummyJSON (optional)
```

The dev server is **Laravel Herd** at `http://istores.test` (web root `public/`).
Fallback: `php -S localhost:8000 -t public` (then use that base URL).

Set shell variables used by every example below:

```bash
export BASE=http://istores.test
export TOKEN=local-dev-secret-token     # must equal API_TOKEN in .env
export AUTH="Authorization: Bearer $TOKEN"
export JSON="Content-Type: application/json"
```

## Auth model (read first)

- Every endpoint **except** `GET /hello` requires `Authorization: Bearer $TOKEN`.
- Missing/malformed/wrong token → `401` with `{"error":"Unauthorized"}` and a
  `WWW-Authenticate: Bearer` header.
- The token is compared in constant time; an empty `API_TOKEN` rejects everything
  (fail closed).

---

## 0. Smoke test — `GET /hello` (public)

```bash
curl -i $BASE/hello
```
Expect: `200`, body `hello world`. No token needed.

```bash
curl -i $BASE/nope            # 404 Not Found (unknown route)
```

---

## 1. List products — `GET /products`

Paginated, filterable. Each item includes `priceWithVat`.

| Query param | Default | Notes |
|-------------|---------|-------|
| `page`      | 1       | 1-based; `< 1` falls back to 1 |
| `perPage`   | 20      | clamped to 1..100 |
| `category`  | —       | exact-match filter |
| `brand`     | —       | exact-match filter (combines with `category`) |

```bash
# Basic
curl -s -H "$AUTH" "$BASE/products"

# Pagination
curl -s -H "$AUTH" "$BASE/products?page=2&perPage=10"

# Filter by category and/or brand
curl -s -H "$AUTH" "$BASE/products?category=beauty"
curl -s -H "$AUTH" "$BASE/products?brand=Essence"
curl -s -H "$AUTH" "$BASE/products?category=beauty&brand=Essence"
```

Expect `200`:
```json
{
  "data": [
    { "id": 1, "name": "...", "description": "...", "brand": "...",
      "category": "...", "priceWithoutVat": 9.99, "vatRate": 20,
      "priceWithVat": 11.99 }
  ],
  "meta": { "page": 1, "perPage": 20, "total": 100, "totalPages": 5 }
}
```

Checks:
- `priceWithVat == round(priceWithoutVat * (1 + vatRate/100), 2)`.
- `perPage=10000` → clamped to 100. `page=0` → falls back to page 1.
- No token → `401`.

---

## 2. Create product — `POST /products`

Body (JSON). Required: `name` (unique), `brand`, `category`, `priceWithoutVat`,
`vatRate`. Optional: `description`.

```bash
curl -i -H "$AUTH" -H "$JSON" -X POST "$BASE/products" -d '{
  "name": "Widget One",
  "description": "A test widget",
  "brand": "Acme",
  "category": "tools",
  "priceWithoutVat": 100,
  "vatRate": 20
}'
```
Expect `201`, header `Location: /products/{id}`, body = created product incl.
`priceWithVat` (`120` here).

Error cases:
```bash
# Missing required field -> 422 with per-field details
curl -s -H "$AUTH" -H "$JSON" -X POST "$BASE/products" \
  -d '{"name":"X","category":"tools","priceWithoutVat":1,"vatRate":1}'
# {"error":"Validation failed","details":{"brand":"brand is required"}}

# Non-numeric price -> 422 (priceWithoutVat)
curl -s -H "$AUTH" -H "$JSON" -X POST "$BASE/products" \
  -d '{"name":"X","brand":"b","category":"c","priceWithoutVat":"abc","vatRate":1}'

# Negative VAT -> 422 (vatRate)
curl -s -H "$AUTH" -H "$JSON" -X POST "$BASE/products" \
  -d '{"name":"X","brand":"b","category":"c","priceWithoutVat":1,"vatRate":-5}'

# Duplicate name -> 409 (run the successful create twice)
curl -s -o /dev/null -w "%{http_code}\n" -H "$AUTH" -H "$JSON" -X POST "$BASE/products" \
  -d '{"name":"Widget One","brand":"b","category":"c","priceWithoutVat":1,"vatRate":1}'

# Malformed JSON -> 400
curl -s -w " [%{http_code}]\n" -H "$AUTH" -H "$JSON" -X POST "$BASE/products" -d '{not json'

# No token -> 401
curl -s -o /dev/null -w "%{http_code}\n" -H "$JSON" -X POST "$BASE/products" -d '{}'
```

---

## 3. Update product — `PUT /products/{id}`

Full replace: same body and rules as create (all required fields). `{id}` must
be numeric.

```bash
curl -i -H "$AUTH" -H "$JSON" -X PUT "$BASE/products/1" -d '{
  "name": "Widget One Updated",
  "brand": "Acme",
  "category": "tools",
  "priceWithoutVat": 120,
  "vatRate": 20
}'
```
Expect `200`, body = updated product with recomputed `priceWithVat`.

Error cases:
```bash
# Unknown id -> 404
curl -s -o /dev/null -w "%{http_code}\n" -H "$AUTH" -H "$JSON" -X PUT "$BASE/products/9999999" \
  -d '{"name":"X","brand":"b","category":"c","priceWithoutVat":1,"vatRate":1}'

# Rename to OWN current name -> allowed (200)
# Rename to ANOTHER product's name -> 409
# Validation failure -> 422 ; malformed JSON -> 400 ; no token -> 401
# Non-numeric id (e.g. /products/abc) -> 404 (route requires \d+)
```

---

## 4. Delete product — `DELETE /products/{id}`

```bash
curl -i -H "$AUTH" -X DELETE "$BASE/products/1"     # 204 No Content
curl -s -o /dev/null -w "%{http_code}\n" -H "$AUTH" -X DELETE "$BASE/products/1"  # 404 (already gone)
curl -s -o /dev/null -w "%{http_code}\n"           -X DELETE "$BASE/products/1"  # 401 (no token)
```

---

## 5. Create test product — `POST /products/test?source=…`

Creates one product from a chosen source. `source` (query param): `local`
(bundled dataset, offline — **default**) or `dummyjson` (one product fetched
from DummyJSON). A unique suffix is appended to the name, so repeated calls
always succeed.

```bash
# Local dataset (offline-safe, default)
curl -i -H "$AUTH" -X POST "$BASE/products/test?source=local"

# DummyJSON (needs internet)
curl -i -H "$AUTH" -X POST "$BASE/products/test?source=dummyjson"

# Default source when omitted = local
curl -i -H "$AUTH" -X POST "$BASE/products/test"
```
Expect `201`, `Location` header, body = created product incl. `priceWithVat`.

Error cases:
```bash
# Unknown source -> 400
curl -s -w " [%{http_code}]\n" -H "$AUTH" -X POST "$BASE/products/test?source=bogus"

# No token -> 401
curl -s -o /dev/null -w "%{http_code}\n" -X POST "$BASE/products/test?source=local"

# DummyJSON unreachable / non-2xx -> 502 (try with network disabled)
```

---

## Status-code reference

| Code | Meaning |
|------|---------|
| `200` | OK (list, update) |
| `201` | Created (create, test product) — `Location` header set |
| `204` | Deleted (no body) |
| `400` | Malformed JSON body / unknown `source` |
| `401` | Missing or invalid Bearer token |
| `404` | Unknown route or unknown product id |
| `405` | Wrong HTTP method for a known path |
| `409` | Duplicate `name` |
| `422` | Validation failed — body `{error, details: {field: message}}` |
| `502` | Remote source (DummyJSON) fetch failed |

## Quick full-flow script

```bash
# create -> list -> update -> delete, all authenticated
ID=$(curl -s -H "$AUTH" -H "$JSON" -X POST "$BASE/products" \
  -d '{"name":"Flow '"$RANDOM"'","brand":"Acme","category":"tools","priceWithoutVat":50,"vatRate":20}' \
  | php -r 'echo json_decode(stream_get_contents(STDIN),true)["id"];')
echo "created id=$ID"
curl -s -H "$AUTH" "$BASE/products?perPage=1" >/dev/null && echo "list ok"
curl -s -o /dev/null -w "update %{http_code}\n" -H "$AUTH" -H "$JSON" -X PUT "$BASE/products/$ID" \
  -d '{"name":"Flow '"$ID"' upd","brand":"Acme","category":"tools","priceWithoutVat":60,"vatRate":20}'
curl -s -o /dev/null -w "delete %{http_code}\n" -H "$AUTH" -X DELETE "$BASE/products/$ID"
```
