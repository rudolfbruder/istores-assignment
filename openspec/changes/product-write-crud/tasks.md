## 1. Domain exceptions

- [x] 1.1 `src/Exception/ValidationException.php` — carries a `field => message` map; `getErrors(): array`
- [x] 1.2 `src/Exception/DuplicateNameException.php`
- [x] 1.3 `src/Exception/ProductNotFoundException.php`

## 2. Validator

- [x] 2.1 `src/Validation/ProductValidator.php` `validate(array $input): array`: require `name`/`brand`/`category` non-empty strings; `priceWithoutVat`/`vatRate` numeric and `>= 0`; `description` optional (string|null)
- [x] 2.2 Collect all field errors; throw `ValidationException` if any; on success return normalized data (trimmed strings, float casts)

## 3. Repository writes

- [x] 3.1 `find(int $id): ?array` — `SELECT ... WHERE id = :id`
- [x] 3.2 `nameExists(string $name, ?int $exceptId = null): bool` — `SELECT 1 ... WHERE name = :name [AND id <> :id] LIMIT 1`
- [x] 3.3 `create(array $data): int` — parameterized INSERT (map camelCase→snake_case); return `(int)lastInsertId()`
- [x] 3.4 `update(int $id, array $data): bool` — parameterized UPDATE … WHERE id; return whether a row matched
- [x] 3.5 `delete(int $id): bool` — DELETE … WHERE id; return `rowCount() > 0`

## 4. Service

- [x] 4.1 `src/Service/ProductService.php` inject `ProductRepository` + `ProductValidator`
- [x] 4.2 `create(array $input): array` — validate → `nameExists` (throw `DuplicateNameException`) → `create` (catch PDO `23000` → `DuplicateNameException`) → return `find(id)`
- [x] 4.3 `update(int $id, array $input): array` — ensure `find(id)` or throw `ProductNotFoundException` → validate → `nameExists($name, $id)` → `update` → return `find(id)`
- [x] 4.4 `delete(int $id): void` — `delete()`; if no row, throw `ProductNotFoundException`

## 5. Controller

- [x] 5.1 Extract the row→API presenter so create/update/list share it (keep `priceWithVat`)
- [x] 5.2 `create(Request)`: parse body via `Request::toArray()` (catch `JsonException` → `400`); `service->create()`; `201` + product + `Location` header
- [x] 5.3 `update(Request, int $id)`: parse body; `service->update($id, ...)`; `200` + product
- [x] 5.4 `delete(int $id)`: `service->delete($id)`; `204` empty
- [x] 5.5 Map domain exceptions: `ValidationException`→`422 {error, details}`, `DuplicateNameException`→`409`, `ProductNotFoundException`→`404`

## 6. Routes + container

- [x] 6.1 `src/routes.php`: `POST /products`, `PUT /products/{id}` (`id` requirement `\d+`), `DELETE /products/{id}`
- [x] 6.2 `src/container.php`: register `ProductValidator`, `ProductService` (repo + validator), inject service into `ProductController`

## 7. Verify

- [x] 7.1 `POST /products` valid → `201` + `priceWithVat` + `Location`; row persisted
- [x] 7.2 Missing `brand` → `422` with `brand` detail; non-numeric `priceWithoutVat` → `422`; negative `vatRate` → `422`; nothing written
- [x] 7.3 Duplicate `name` → `409`; malformed JSON → `400`
- [x] 7.4 `PUT` existing → `200` updated; unknown id → `404`; rename to own name → `200`; rename to another's name → `409`
- [x] 7.5 `DELETE` existing → `204`; repeat → `404`
- [x] 7.6 All write endpoints without token → `401`
- [x] 7.7 Update `README.md`: document `POST`/`PUT`/`DELETE`, bodies, status codes
