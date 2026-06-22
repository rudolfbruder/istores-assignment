## 1. DI container

- [x] 1.1 Create `src/container.php`: build a `ContainerBuilder`; register `PDO` as a shared service via a factory `Database::connect(Config::fromEnvFile(<root>/.env))`; register `ProductRepository` (PDO injected) and `ProductController` (repository injected); compile and return the container
- [x] 1.2 Update `public/index.php`: build the container, and after matching resolve the controller with `$container->get($class)->$method($request)` instead of `new $class()`
- [x] 1.3 Confirm `GET /hello` still works after the container swap (register `HelloController` too)

## 2. VAT helper

- [x] 2.1 Create `src/Support/Vat.php` with a pure static `priceWithVat($net, $rate): float` = `round($net * (1 + $rate / 100), 2)` (rate as percent)

## 3. Repository

- [x] 3.1 Create `src/Repository/ProductRepository.php` with a method taking `perPage`, `offset`, and optional `category`/`brand` filters; build a shared `WHERE` from present filters with named params (parameterized, no interpolation)
- [x] 3.2 Data query: `SELECT id, name, description, brand, category, price_without_vat, vat_rate FROM products [WHERE ...] ORDER BY id LIMIT :limit OFFSET :offset` (bind limit/offset as `PARAM_INT`)
- [x] 3.3 Count query: `SELECT COUNT(*) FROM products [WHERE ...]` using the same conditions/params; return `{rows, total}`

## 4. Controller + route

- [x] 4.1 Create `src/Controller/ProductController.php` `list(Request $request)`: parse `page` (>=1, default 1), `perPage` (clamp 1..100, default 20), `category`, `brand`; call repository; map each row to camelCase API fields and add `priceWithVat` via `Vat`; cast decimals to float
- [x] 4.2 Build the response `{ data, meta: { page, perPage, total, totalPages } }` as a `JsonResponse` (`totalPages = ceil(total/perPage)`)
- [x] 4.3 Register the `GET /products` route in `src/routes.php` → `[ProductController::class, 'list']`

## 5. Verify

- [x] 5.1 With seeded data: `GET /products` → 200, 20 items, `meta.total` 100, `meta.totalPages` 5
- [x] 5.2 `GET /products?page=2&perPage=10` → second page of 10, `meta` reflects it
- [x] 5.3 `GET /products?category=beauty` and `?brand=...` and combined → filtered results + correct `meta.total`
- [x] 5.4 Verify a known item's `priceWithVat` equals `round(priceWithoutVat*(1+vatRate/100),2)`; perPage cap (`perPage=10000`→100) and invalid params (`page=0`) fall back
- [x] 5.5 Update `README.md` (and `CLAUDE.md` if needed) documenting `GET /products` params + response shape
