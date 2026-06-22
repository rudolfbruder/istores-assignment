## Why

The API needs a `products` table to persist against, but there is no database schema yet and no repeatable way to create one. Before any product CRUD or DummyJSON import can be built, we need a migrations mechanism and the initial schema. Hand-rolling a tiny migration runner (framework-less) keeps the four-package constraint intact and makes the DB setup reproducible for reviewers.

## What Changes

- Add a `migrations/` folder holding numbered, forward-only `.sql` files.
- Add the first migration: create the `products` table with the assignment's attributes — `name` (UNIQUE, required), `description`, `brand` (required), `category` (required), `price_without_vat` (required), `vat_rate` (required), plus `id` and `created_at` / `updated_at`.
- Add `bin/migrate.php`: a small PDO-based runner that connects using `.env` config, applies pending `.sql` files in filename order, and records applied migrations in a `migrations` tracking table (idempotent — re-running skips already-applied files).
- Add lightweight config/DB plumbing needed by the runner: read `.env` (`DB_*`) and open a PDO connection. Keep it minimal and reusable by later changes.
- Document migration commands in README / CLAUDE.md.

## Capabilities

### New Capabilities
- `database-migrations`: A forward-only SQL migration system — numbered `.sql` files plus a PDO runner that tracks applied migrations — used to create and evolve the schema.
- `product-schema`: The persisted shape of a product (the `products` table and its columns/constraints), including the UNIQUE `name` constraint.
- `product-seeder`: A dev CLI (`bin/seed.php`) that fetches sample products from DummyJSON via `symfony/http-client`, maps them to the schema, and bulk-inserts ~100 rows for local testing.

### Modified Capabilities
<!-- none -->

## Impact

- New files: `migrations/001_create_products_table.sql`, `bin/migrate.php`, minimal config/DB helper(s) under `src/` (e.g. `src/Config.php`, `src/Database.php`).
- Depends on a reachable MySQL `istores` database (Docker / Herd) and `.env` values (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
- No HTTP endpoints, validation, VAT computation, or DummyJSON import yet — those build on this schema in later changes. The `name` UNIQUE constraint here is what later validation enforces cleanly.
