## Context

`GET /products` and Bearer auth exist; the `products` table has a `UNIQUE` constraint on `name` and decimal money/rate columns. Missing are the write endpoints — create/update/delete — which the assignment requires, with `name` required-and-unique and the other required fields enforced. No framework means validation, the unique-name rule, and exception→HTTP mapping are all hand-built. The user asked that logic live in service/validator/repository classes, keeping controllers thin.

## Goals / Non-Goals

**Goals:**
- `POST /products`, `PUT /products/{id}`, `DELETE /products/{id}`, behind existing auth.
- Hand-rolled validation: required fields present + correctly typed; `name` unique.
- Unique `name` enforced at the DB *and* validated for a clean `409` (with the DB as the race-safe backstop).
- Logic in `ProductService` + `ProductValidator` + repository writes; domain exceptions mapped to status codes; controller stays a thin parse→delegate→respond layer.
- Created/updated responses include the computed `priceWithVat` (reuse the list presenter).

**Non-Goals:**
- Single-product `GET /products/{id}` (not requested).
- Partial `PATCH` updates — `PUT` is a full replace requiring all required fields (reuses the create validator wholesale).
- The test-product `?source=` endpoint (separate change).
- Soft deletes / audit trail.

## Decisions

- **PUT is a full replace, not a partial patch.** `PUT /products/{id}` requires the same required fields as create; the whole row is overwritten. Rationale: matches REST `PUT` semantics, lets create and update share one validator path, and avoids the "which fields were intended absent vs blank" ambiguity of partial updates. Partial `PATCH` noted as a non-goal. `description` stays optional in both.
- **Layering.** Controller → `ProductService` → (`ProductValidator`, `ProductRepository`). The controller parses the JSON body, calls one service method, catches domain exceptions, and shapes the JSON. The service owns the order of operations (validate → uniqueness → persist) and throws; the repository only runs parameterized SQL. This keeps each layer single-purpose and the controller thin.
- **Validation in a dedicated class.** `ProductValidator::validate(array $input): array` checks: `name` non-empty string; `brand`, `category` non-empty strings; `priceWithoutVat` numeric and `>= 0`; `vatRate` numeric and `>= 0`; `description` optional (string or null). Unknown keys ignored. On any failure it throws `ValidationException` carrying a `field => message` map. Returns a normalized array (trimmed strings, floats cast) on success — so the service/repository get clean typed data. Uniqueness is *not* checked here (it needs the DB) — see below.
- **Unique `name`, belt and suspenders.** The service calls `ProductRepository::nameExists($name, $exceptId)` first → throws `DuplicateNameException` → `409` with a clear message. But a concurrent insert could still collide, so `create`/`update` also catch a PDO integrity violation (`SQLSTATE 23000` / driver code `1062`) on the `name` unique index and translate it to the same `DuplicateNameException`. The pre-check gives the clean common-case error; the DB constraint guarantees correctness under races. On update, `nameExists` excludes the row's own id so renaming a product to its current name is allowed.
- **JSON body parsing.** Use HttpFoundation's `Request::toArray()` (decodes a JSON body to an array). It throws `JsonException` on malformed JSON / non-object body → controller maps to `400 Bad Request`. No extra package: `toArray()` ships with `symfony/http-foundation`.
- **Exception → HTTP mapping in the controller.** Three domain exceptions: `ValidationException` → `422` (body `{error, details: {field: msg}}`), `DuplicateNameException` → `409`, `ProductNotFoundException` → `404`. Malformed JSON → `400`. A small `try/catch` in each action; the mapping table lives in one place. Alternative — a global exception handler in the front controller — is cleaner with more endpoints but premature for three actions; noted as a future refactor.
- **Repository write methods.** `create(array $data): int` (INSERT, returns `lastInsertId`), `update(int $id, array $data): bool` (UPDATE … WHERE id, returns whether a row matched), `delete(int $id): bool` (DELETE, returns affected>0), `find(int $id): ?array`, `nameExists(string $name, ?int $exceptId): bool`. All parameterized with named placeholders. Column mapping camelCase↔snake_case (`priceWithoutVat`↔`price_without_vat`, `vatRate`↔`vat_rate`) happens at the repository boundary.
- **Response shapes.** Create → `201` + the created product (fetched/presented like list items, so `priceWithVat` is included) + a `Location: /products/{id}` header. Update → `200` + updated product. Delete → `204` no content. The presenter that maps a DB row to the camelCase+VAT API shape is reused from the list endpoint (extracted so create/update/list share it).

## Risks / Trade-offs

- **Full-replace PUT can surprise clients expecting partial updates** → documented; required fields are explicit in the 422 if omitted. PATCH can be added later without breaking PUT.
- **Pre-check + DB-constraint double uniqueness check** → one extra `SELECT` per write; negligible, and the only correct way to get both a clean error and race safety.
- **Driver-specific integrity-error detection** (`SQLSTATE 23000`, MySQL code `1062`) → we key on the generic `23000` SQLSTATE first; acceptable since the stack targets MySQL/MariaDB. Documented.
- **`Request::toArray()` rejects a top-level JSON array or scalar** as not-an-object → that's desired (body must be a JSON object); mapped to `400`.

## Migration Plan

Additive — no schema change (the `UNIQUE` constraint already exists). Verify: create a product → `201` with `priceWithVat`; duplicate `name` → `409`; missing `brand` → `422` with a `brand` detail; update existing → `200`; update unknown id → `404`; rename to own name → allowed; delete → `204`, second delete → `404`; malformed JSON → `400`. All write calls require the Bearer header (401 without).

## Open Questions

- None blocking. Numeric fields accept JSON numbers or numeric strings; both normalized to float. `vatRate` is a percent (e.g. `20`), consistent with the list endpoint and seed data.
