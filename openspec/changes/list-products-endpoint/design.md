## Context

The `products` table and seed data exist; the HTTP skeleton has a front controller + routing but no data-backed endpoints and no DI container (deferred in the scaffold). This change adds the assignment's core read endpoint — `GET /products` with pagination, category/brand filtering, and per-item price-with-VAT — and, because the controller now needs a repository and PDO, introduces the DI container that later endpoints reuse. Auth is intentionally out of scope (separate change).

## Goals / Non-Goals

**Goals:**
- `GET /products`: `page`/`perPage` pagination, optional `category` + `brand` filters, `{data, meta}` envelope.
- `priceWithVat` on every item via a small pure VAT helper.
- `ProductRepository` doing parameterized paginated/filtered reads + a matching count.
- A `symfony/dependency-injection` container wiring PDO → repository → controller; front controller resolves handlers from it.
- Reuse existing `Config` + `Database` for the PDO.

**Non-Goals:**
- Bearer auth (separate change).
- Create/update/delete, single-product GET, text search (`q`).
- Output field selection (`select=`), sorting (`sortBy`/`order`) — not requested.

## Decisions

- **Introduce `symfony/dependency-injection` now.** The scaffold deferred it ("introduce when a service graph exists"); it now does (controller → repo → PDO). Build a `ContainerBuilder` in `src/container.php`: register `PDO` as a shared service via a factory calling `Database::connect(Config::fromEnvFile(...))`, register `ProductRepository` (autowired PDO), register `ProductController`. Front controller does `$container->get($class)` instead of `new $class()`. Alternative — manual wiring in `index.php` — works for one controller but doesn't scale and skips demonstrating DI (which the assignment explicitly lists as a thing to show). Compile the container once per request; no dumping/caching for now (note as a perf lever if needed).
- **Controller resolution by class id.** Routes keep `_controller => [ClassName, method]`. Register each controller in the container under its FQCN, so the front controller resolves `$container->get($class)->$method($request)`. Keeps routing unchanged in shape.
- **VAT in a pure helper, not SQL.** `Vat::priceWithVat(string|float $net, string|float $rate): float = round($net * (1 + $rate/100), 2)`. Computed in PHP after fetch — keeps SQL simple and the rule unit-testable. Rate is percent (seed used `20.00`).
- **Pagination math.** `page = max(1, (int)param)`, `perPage = clamp((int)param or 20, 1, 100)`. `offset = (page-1)*perPage`. Repository runs two queries: a `SELECT ... LIMIT :limit OFFSET :offset` and a `SELECT COUNT(*)` with the **same** WHERE. `totalPages = (int)ceil(total/perPage)`. `LIMIT`/`OFFSET` are bound as integers (`PDO::PARAM_INT`).
- **Filtering built dynamically but safely.** Build a `WHERE` from present filters only: collect `category` / `brand` into a conditions array + named params, `implode(' AND ', ...)`. Values always bound as parameters — never interpolated. Same conditions feed both the data and count queries (build once).
- **Response shape.** `JsonResponse(['data' => $items, 'meta' => [...]])`. Each item exposes camelCase API fields (`id, name, description, brand, category, priceWithoutVat, vatRate, priceWithVat`), mapping from snake_case DB columns in the controller/repository. Decimals returned as floats in JSON.

## Risks / Trade-offs

- **Building the container every request has cost** → negligible at this scale with a handful of services; if it matters later, dump the compiled container to a cached PHP file. Documented, not done.
- **Float vs string for money in JSON** → DB returns decimals as strings via PDO; we cast to float for the API so JSON numbers are clean. Rounding done in the VAT helper; display precision is 2 dp. Acceptable for this API (no currency arithmetic beyond VAT).
- **`OFFSET` pagination degrades on huge tables** → fine for ~100s of rows here; keyset pagination is overkill for the assignment.
- **Filter values are exact-match, case-sensitivity follows the column collation** (`utf8mb4_unicode_ci` → case-insensitive) → acceptable and arguably desirable for category/brand.

## Migration Plan

Additive endpoint + container. Verify against seeded data: `GET /products` returns 20 items + correct `meta.total` (100); `?category=beauty` filters; `?page=2` pages; `priceWithVat` matches `round(net*(1+rate/100),2)`. Existing `/hello` route must still work after the container swap.

## Open Questions

- None blocking. VAT percent convention confirmed (rate stored as percent, e.g. `20.00`).
