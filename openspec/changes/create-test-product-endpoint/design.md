## Context

Four of the five endpoints exist. The last creates a "test product" from a selectable source — a local dataset or a single product from DummyJSON — chosen via a `source` GET parameter. The write pipeline (validate → unique → persist) already exists in `ProductService`; this endpoint is mostly about acquiring product data from a source and feeding it in. `symfony/http-client` is an allowed package and is already used by the CLI seeder.

## Goals / Non-Goals

**Goals:**
- `POST /products/test?source=local|dummyjson`, behind Bearer auth, reusing `ProductService::create`.
- A clean source abstraction so `local` and `dummyjson` are interchangeable and a third could be added trivially.
- Repeated calls succeed (no unique-name collisions) — the endpoint's job is to always produce a test product.
- Network/HTTP failures surface as `502`, never a stack trace.

**Non-Goals:**
- Importing many products (that's the CLI seeder, `bin/seed.php`).
- Letting the caller pick a specific DummyJSON id or override fields — it's a *test* product; the source decides.
- Caching DummyJSON responses.

## Decisions

- **Source abstraction.** `TestProductSource` interface with `fetch(): array` returning our camelCase attribute array (`name, description, brand, category, priceWithoutVat, vatRate`). Two implementations: `LocalTestProductSource` (random pick from a bundled dataset) and `DummyJsonTestProductSource` (HTTP fetch + map). A `TestProductSourceResolver` maps the `source` string to an implementation and throws `InvalidArgumentException` for an unknown value (→ `400`). This keeps the controller ignorant of *how* each source works and makes adding a source a one-line registration.
- **`POST`, not `GET`.** The action creates a row, so the HTTP method is `POST`. "GET parameter `source`" in the assignment refers to a query-string parameter, which works on any method — `?source=` is read from the query bag regardless of `POST`. Path `/products/test` (distinct from `/products/{id}`, whose `{id}` is `\d+`, so no collision).
- **Reuse the write pipeline.** The action passes the source's attributes straight into `ProductService::create`, inheriting validation, the unique-name rule, and the row→API presentation. No duplicate persistence logic.
- **Guaranteed uniqueness.** DummyJSON titles may already be seeded, and local samples repeat across calls — both would hit the unique `name` constraint and `409`. Since the endpoint exists to *always* yield a test product, the source appends a short random suffix to `name` (e.g. `… (test 9f3a1c)`), making each creation distinct. Documented as intentional. (A genuine duplicate is still impossible to insert thanks to the DB constraint + service check.)
- **DummyJSON fetch + mapping.** `GET https://dummyjson.com/products/{id}` with a random `id` in `1..194` (DummyJSON's catalog size). Map `title`→`name`, `description`, `brand` (fallback `Unknown`), `category` (fallback `uncategorized`), `price`→`priceWithoutVat`, `vatRate` default `20`. Same mapping the seeder uses, so behavior is consistent. A non-2xx response or transport error throws; the controller maps it to `502 Bad Gateway`.
- **Local dataset.** A handful of hand-written sample products in `resources/local-products.php` (returns a PHP array). Picked at random per call. No network, so `source=local` always works offline — useful for grading without internet.
- **Error mapping in the controller.** Unknown `source` → `400`; DummyJSON failure → `502`; validation (shouldn't happen with good source data, but defensive) → `422`; the unique suffix makes `409` effectively unreachable but it's still mapped for safety. Reuses the existing exception-mapping helpers.
- **Container wiring.** Register `HttpClientInterface` via `HttpClient::create()` (same as the seeder uses, but now as a shared service), the two sources, and the resolver; inject the resolver into `ProductController`. `symfony/http-client` is already required — no new package.

## Risks / Trade-offs

- **DummyJSON dependency for `source=dummyjson`** → offline or rate-limited environments fail with `502`; `source=local` is the offline-safe default. Documented.
- **Random suffix mutates the source `name`** → intentional, so the demo endpoint is idempotent-friendly; the suffix marks it clearly as a test product. The rest of the attributes are faithful to the source.
- **Random DummyJSON id might 404 on their side** (gaps in the catalog) → caught as a non-2xx and surfaced as `502`; rare, and a retry picks another id.
- **`HttpClient::create()` per container build** → one shared instance per request; negligible. The client is lazy — no connection is opened unless `source=dummyjson` is used.

## Migration Plan

Additive. Verify: `POST /products/test?source=local` → `201` with a product whose `name` ends in a test suffix; `?source=dummyjson` → `201` with DummyJSON-derived data; repeated calls keep returning `201` (no `409`); `?source=bogus` → `400`; no Bearer token → `401`. With the network blocked, `?source=dummyjson` → `502`, `?source=local` still `201`.

## Open Questions

- None blocking. DummyJSON id range assumed `1..194`; if a chosen id 404s, the call returns `502` and a retry succeeds.
