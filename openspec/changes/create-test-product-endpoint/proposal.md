## Why

The fifth and last assignment endpoint: a one-call way to create a **test product**, where the data comes from either a local dataset or a single product fetched from `https://dummyjson.com/products`. The data source is chosen via a `source` GET parameter. This exercises `symfony/http-client` (an allowed package) and reuses the write pipeline already built.

## What Changes

- Add `POST /products/test?source=local|dummyjson` (protected by Bearer auth). `source` defaults to `local`; an unknown source returns `400`.
- `source=local`: pick a product at random from a small bundled dataset (no network).
- `source=dummyjson`: fetch one product from DummyJSON via `symfony/http-client` and map its fields to our attributes (`title`→`name`, `price`→`priceWithoutVat`, default `vatRate` 20).
- Reuse `ProductService::create` so the test product goes through the same validation + unique-name + persist path; respond `201` with the created product (incl. `priceWithVat`) and a `Location` header.
- Guarantee the call succeeds repeatedly: the generated `name` gets a short unique suffix so back-to-back test creations don't collide on the unique constraint.
- Map a DummyJSON network/HTTP failure to `502 Bad Gateway` (clean JSON error, not a stack trace).

## Capabilities

### New Capabilities
- `test-product`: Creating a product from a selectable data source (local dataset or DummyJSON single product) via a `source` query parameter.

### Modified Capabilities
- `service-container`: The container registers an `HttpClient`, the two product sources, the source resolver, and injects the resolver into the controller.

## Impact

- New files: `src/TestProduct/TestProductSource.php` (interface), `src/TestProduct/LocalTestProductSource.php`, `src/TestProduct/DummyJsonTestProductSource.php`, `src/TestProduct/TestProductSourceResolver.php`, `resources/local-products.php` (bundled dataset).
- Modified: `src/Controller/ProductController.php` (`createTest` action), `src/routes.php` (`POST /products/test`), `src/container.php` (HTTP client + sources + resolver).
- Uses `symfony/http-client` (already an allowed/required package) — no new dependency.
- Depends on `ProductService` (create) and Bearer auth — already present.
