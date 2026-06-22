## Why

The schema and seed data exist, but there is no way to read products over HTTP. The assignment's core list endpoint requires paginated product listing with filtering by category and brand, and each item's response must include the price **with** VAT (computed from `priceWithoutVat` + `vatRate`). This is the first data-backed endpoint, so it also forces the controller → repository → PDO wiring that later endpoints (create/update/delete) will reuse.

## What Changes

- Add `GET /products`: paginated list, optional `category` and `brand` filters, returning each product with a computed `priceWithVat`.
- Pagination via `?page` / `?perPage` (sensible defaults, `perPage` capped); response envelope `{ data: [...], meta: { page, perPage, total, totalPages } }`.
- Add a `ProductRepository` (raw, parameterized PDO) for paginated/filtered reads + a matching count.
- Add a `ProductController` that parses query params, calls the repository, computes VAT, and returns a `JsonResponse`.
- Introduce a small DI container (`symfony/dependency-injection`, already required) to wire `PDO` → repository → controller, and update the front controller to resolve controllers from it. (This was deferred in the scaffold; the service graph now exists.)
- VAT computation helper: `priceWithVat = round(priceWithoutVat * (1 + vatRate / 100), 2)` (rate stored as percent, e.g. `20.00`).

## Capabilities

### New Capabilities
- `product-listing`: Reading products over HTTP — pagination, filtering by category and brand, and per-item price-with-VAT in the response.
- `service-container`: A DI container wiring PDO, repositories, and controllers, with the front controller resolving handlers from it.

### Modified Capabilities
- `http-skeleton`: The front controller's controller-resolution step changes from `new $class()` to resolving the handler from the DI container.

## Impact

- New files: `src/Repository/ProductRepository.php`, `src/Controller/ProductController.php`, `src/Support/Vat.php` (or similar), `src/container.php` (container build).
- Modified: `public/index.php` (resolve controller via container), `src/routes.php` (add `/products` route).
- No auth yet — Bearer-token protection is a separate, dedicated change covering all routes uniformly. No create/update/delete yet.
- Depends on the `products` table and `.env` DB config from `add-product-migrations`.
