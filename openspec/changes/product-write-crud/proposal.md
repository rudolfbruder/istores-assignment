## Why

The API can list and authenticate, but products can't be created, edited, or removed over HTTP — three of the assignment's five endpoints. `name` must be **required and unique**; the other required attributes (`brand`, `category`, `priceWithoutVat`, `vatRate`) must be enforced. This change adds write operations behind the Bearer auth already in place, with validation and uniqueness handled cleanly (not just a raw DB error).

## What Changes

- Add `POST /products` (create), `PUT /products/{id}` (full update), `DELETE /products/{id}` (delete). All protected by the existing Bearer auth.
- Add a `ProductValidator` (hand-rolled): required fields (`name`, `brand`, `category`, `priceWithoutVat`, `vatRate`), types/ranges, `description` optional. Returns field-keyed errors → `422`.
- Enforce unique `name` two ways: a pre-check for a clean `409 Conflict`, **and** the DB `UNIQUE` constraint as the race-safe backstop (caught and mapped to `409`).
- Add a `ProductService` orchestrating validate → uniqueness → repository write, throwing domain exceptions (`ValidationException`, `DuplicateNameException`, `ProductNotFoundException`) that the controller maps to status codes. Controllers stay thin.
- Extend `ProductRepository` with parameterized `create`, `update`, `delete`, `find`, `nameExists`.
- Responses: `201` (created product, incl. `priceWithVat`), `200` (updated product), `204` (deleted). Errors: `400` malformed JSON, `404` unknown id, `409` duplicate name, `422` validation.

## Capabilities

### New Capabilities
- `product-write`: Creating, updating, and deleting products over HTTP — with required-field + unique-`name` validation and clean error responses.

### Modified Capabilities
- `service-container`: The container registers `ProductValidator` and `ProductService`, injected into the controller.

## Impact

- New files: `src/Service/ProductService.php`, `src/Validation/ProductValidator.php`, `src/Exception/ValidationException.php`, `src/Exception/DuplicateNameException.php`, `src/Exception/ProductNotFoundException.php`.
- Modified: `src/Repository/ProductRepository.php` (write methods + `find`/`nameExists`), `src/Controller/ProductController.php` (`create`/`update`/`delete`, exception → HTTP mapping; reuse `present()`), `src/routes.php` (3 routes), `src/container.php` (register validator + service).
- Depends on the `products` table (UNIQUE `name`), the VAT helper, and Bearer auth — all already present.
- Out of scope: single-product `GET /products/{id}`, partial `PATCH`, the test-product `?source=` endpoint (separate change).
