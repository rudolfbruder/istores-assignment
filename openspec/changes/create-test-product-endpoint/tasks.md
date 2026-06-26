## 1. Source abstraction

- [ ] 1.1 `src/TestProduct/TestProductSource.php` — interface `fetch(): array` returning camelCase product attributes
- [ ] 1.2 `resources/local-products.php` — return a small array of sample products (our attribute shape)
- [ ] 1.3 `src/TestProduct/LocalTestProductSource.php` — load the dataset, pick one at random, append a unique `name` suffix
- [ ] 1.4 `src/TestProduct/DummyJsonTestProductSource.php` — `HttpClientInterface`; `GET https://dummyjson.com/products/{rand 1..194}`; map `title`→`name` (+ unique suffix), `price`→`priceWithoutVat`, `vatRate` default 20, brand/category fallbacks; throw on non-success
- [ ] 1.5 `src/TestProduct/TestProductSourceResolver.php` — `resolve(string $source): TestProductSource`; unknown → `InvalidArgumentException`

## 2. Controller

- [ ] 2.1 `createTest(Request)`: read `source` (default `local`); resolve (catch unknown → `400`); `fetch()` (catch HTTP client exception → `502`); `service->create()`; `201` + product + `Location`
- [ ] 2.2 Reuse existing exception-mapping helpers (`422`/`409` defensive)

## 3. Routes + container

- [ ] 3.1 `src/routes.php`: `POST /products/test` → `[ProductController::class, 'createTest']`
- [ ] 3.2 `src/container.php`: register `HttpClientInterface` via `HttpClient::create()`; register both sources, the resolver; inject resolver into `ProductController`

## 4. Verify

- [ ] 4.1 `POST /products/test?source=local` → `201` + `priceWithVat`; repeat → still `201` (distinct)
- [ ] 4.2 `POST /products/test?source=dummyjson` → `201` with DummyJSON-derived data
- [ ] 4.3 `POST /products/test` (no source) → `201` (local default)
- [ ] 4.4 `?source=bogus` → `400`; no token → `401`
- [ ] 4.5 Update `README.md`: document the endpoint + `source` values
