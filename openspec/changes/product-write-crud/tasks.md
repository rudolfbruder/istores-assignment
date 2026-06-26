## 1. Domain exceptions

- [ ] 1.1 `src/Exception/ValidationException.php` — carries a `field => message` map; `getErrors(): array`
- [ ] 1.2 `src/Exception/DuplicateNameException.php`
- [ ] 1.3 `src/Exception/ProductNotFoundException.php`

## 2. Validator

- [ ] 2.1 `src/Validation/ProductValidator.php` `validate(array $input): array`: require `name`/`brand`/`category` non-empty strings; `priceWithoutVat`/`vatRate` numeric and `>= 0`; `description` optional (string|null)
- [ ] 2.2 Collect all field errors; throw `ValidationException` if any; on success return normalized data (trimmed strings, float casts)

## 3. Repository writes

- [ ] 3.1 `find(int $id): ?array` — `SELECT ... WHERE id = :id`
- [ ] 3.2 `nameExists(string $name, ?int $exceptId = null): bool` — `SELECT 1 ... WHERE name = :name [AND id <> :id] LIMIT 1`
- [ ] 3.3 `create(array $data): int` — parameterized INSERT (map camelCase→snake_case); return `(int)lastInsertId()`
- [ ] 3.4 `update(int $id, array $data): bool` — parameterized UPDATE … WHERE id; return whether a row matched
- [ ] 3.5 `delete(int $id): bool` — DELETE … WHERE id; return `rowCount() > 0`

## 4. Service

- [ ] 4.1 `src/Service/ProductService.php` inject `ProductRepository` + `ProductValidator`
- [ ] 4.2 `create(array $input): array` — validate → `nameExists` (throw `DuplicateNameException`) → `create` (catch PDO `23000` → `DuplicateNameException`) → return `find(id)`
- [ ] 4.3 `update(int $id, array $input): array` — ensure `find(id)` or throw `ProductNotFoundException` → validate → `nameExists($name, $id)` → `update` → return `find(id)`
- [ ] 4.4 `delete(int $id): void` — `delete()`; if no row, throw `ProductNotFoundException`

## 5. Controller

- [ ] 5.1 Extract the row→API presenter so create/update/list share it (keep `priceWithVat`)
- [ ] 5.2 `create(Request)`: parse body via `Request::toArray()` (catch `JsonException` → `400`); `service->create()`; `201` + product + `Location` header
- [ ] 5.3 `update(Request, int $id)`: parse body; `service->update($id, ...)`; `200` + product
- [ ] 5.4 `delete(int $id)`: `service->delete($id)`; `204` empty
- [ ] 5.5 Map domain exceptions: `ValidationException`→`422 {error, details}`, `DuplicateNameException`→`409`, `ProductNotFoundException`→`404`

## 6. Routes + container

- [ ] 6.1 `src/routes.php`: `POST /products`, `PUT /products/{id}` (`id` requirement `\d+`), `DELETE /products/{id}`
- [ ] 6.2 `src/container.php`: register `ProductValidator`, `ProductService` (repo + validator), inject service into `ProductController`

## 7. Verify

- [ ] 7.1 `POST /products` valid → `201` + `priceWithVat` + `Location`; row persisted
- [ ] 7.2 Missing `brand` → `422` with `brand` detail; non-numeric `priceWithoutVat` → `422`; negative `vatRate` → `422`; nothing written
- [ ] 7.3 Duplicate `name` → `409`; malformed JSON → `400`
- [ ] 7.4 `PUT` existing → `200` updated; unknown id → `404`; rename to own name → `200`; rename to another's name → `409`
- [ ] 7.5 `DELETE` existing → `204`; repeat → `404`
- [ ] 7.6 All write endpoints without token → `401`
- [ ] 7.7 Update `README.md`: document `POST`/`PUT`/`DELETE`, bodies, status codes
