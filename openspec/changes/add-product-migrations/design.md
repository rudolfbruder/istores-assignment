## Context

The `scaffold-hello-world` change established the framework-less HTTP skeleton (front controller + routing). Next the API needs persistence. The DB is MySQL (`istores`) via Docker, served locally through Herd, accessed with raw PDO — no ORM, no migration library (assignment constraints; only the four Symfony packages are pre-approved). This change introduces a hand-rolled migration system and the initial `products` schema. Config lives in `.env` (`DB_*`), already present with `.env.example` committed.

Two new capabilities: `database-migrations` (the runner + file convention) and `product-schema` (the `products` table shape). They ship together because the runner is only meaningful with a first migration, and the schema is only reproducible via the runner.

## Goals / Non-Goals

**Goals:**
- A `migrations/` folder with numbered, forward-only `.sql` files; filename order = run order.
- `bin/migrate.php`: PDO runner, idempotent, tracks applied files in a `migrations` table.
- `--fresh` mode: drop all tables then re-apply from the first migration.
- First migration: `products` table honoring the assignment attributes, UNIQUE `name`, decimal money/rate.
- Minimal reusable config + DB connection helpers (`src/Config.php`, `src/Database.php`) later changes share.

**Non-Goals:**
- Down/rollback migrations (forward-only; `--fresh` covers the reset need).
- ORM, schema-diffing, or a migration library.
- HTTP endpoints, validation layer, VAT computation, DummyJSON import — later changes.
- Seeding data (the create-test-product endpoint handles sample data later).

## Decisions

- **Plain `.sql` files, not PHP migration classes.** SQL is the assignment's medium (raw PDO, MySQL). Files like `001_create_products_table.sql` are reviewable as-is and runnable by hand in a pinch. Alternative — PHP up()/down() classes — adds an abstraction the assignment explicitly wants avoided.
- **Filename-ordered, tracked in a `migrations` table.** Runner ensures `migrations (id, filename UNIQUE, applied_at)` exists, reads applied filenames into a set, and applies any file not in it. Mirrors how Laravel's migrations table works, minimally. Each file's full SQL is executed, then its name inserted — wrapped per-file in a transaction where the engine allows (note: MySQL DDL auto-commits, so a file should ideally hold one DDL statement; documented as a constraint).
- **`.env` parsing by hand.** A tiny `Config` reads `.env` line-by-line (`KEY=VALUE`, skip blanks/`#`) into an array — no `vlucas/phpdotenv` needed, keeping to the four-package rule. `Database` builds the PDO DSN `mysql:host=...;port=...;dbname=...;charset=utf8mb4` and connects with `PDO::ERRMODE_EXCEPTION`.
- **`--fresh` drops via information_schema.** Query `information_schema.tables` for the current `dbname`, `SET FOREIGN_KEY_CHECKS=0`, `DROP TABLE` each, restore checks, then run normal migrate from zero. Dropping the `migrations` table too means tracking resets cleanly. Alternative — `DROP DATABASE`/`CREATE` — needs higher privileges and re-selecting the DB; dropping tables is narrower and matches Laravel `migrate:fresh`.
- **Decimal types.** `price_without_vat DECIMAL(12,2)`, `vat_rate DECIMAL(5,2)`. Floats would corrupt money math; VAT computation (later) depends on exact decimals.
- **`bin/` for CLI entry points.** Keeps CLI tooling out of `public/` (web root) and `src/` (autoloaded library). `migrate.php` is a thin script wiring Config + Database + a `Migrator`.

## Risks / Trade-offs

- **MySQL DDL auto-commits → a failed multi-statement file can leave partial state** → keep one DDL statement per file; runner records a file only after its SQL succeeds, so a failure stops the run and the file stays unrecorded (re-runnable after fix).
- **`--fresh` is destructive** → it only ever targets the configured `DB_DATABASE` (never `DROP DATABASE`); intended for local dev. Runner prints which database it will wipe before proceeding. Not for production.
- **Hand-rolled `.env` parser is naive** (no quotes/escaping/multiline) → acceptable for the simple `KEY=VALUE` config here; documented. Revisit only if config grows complex.
- **Multi-statement `.sql` via PDO** → use `PDO::exec` per file; if a file needs multiple statements, rely on the driver executing them or split files. First migration is a single `CREATE TABLE`, so not an issue yet.

## Migration Plan

Additive. Apply with `php bin/migrate.php` (needs a running MySQL `istores` and correct `.env`). Verify: table exists, re-run is a no-op, `--fresh` rebuilds. No production rollback concern — local dev only; revert = discard commit / `--fresh`.

## Open Questions

- VAT rate convention (percent vs fraction) affects later VAT computation, not the column type — `DECIMAL(5,2)` stores either. Resolve when the VAT/list change is built.
