## 1. Config & database plumbing

- [x] 1.1 Create `src/Config.php`: parse `.env` (`KEY=VALUE`, skip blanks/`#` comments) into an array; expose typed getters with defaults for the `DB_*` keys
- [x] 1.2 Create `src/Database.php`: build PDO DSN `mysql:host=...;port=...;dbname=...;charset=utf8mb4` from Config and return a `PDO` with `ERRMODE_EXCEPTION` and real prepared statements (`ATTR_EMULATE_PREPARES=false`)

## 2. Migration files

- [x] 2.1 Create `migrations/` directory
- [x] 2.2 Add `migrations/001_create_products_table.sql`: `CREATE TABLE products` with `id` BIGINT PK AUTO_INCREMENT; `name` VARCHAR(255) NOT NULL UNIQUE; `description` TEXT NULL; `brand` VARCHAR(255) NOT NULL; `category` VARCHAR(255) NOT NULL; `price_without_vat` DECIMAL(12,2) NOT NULL; `vat_rate` DECIMAL(5,2) NOT NULL; `created_at`/`updated_at` TIMESTAMP

## 3. Migration runner

- [x] 3.1 Create a `Migrator` (e.g. `src/Migrator.php`): ensure `migrations` tracking table exists; load applied filenames; list `migrations/*.sql` sorted by name; apply each pending file via `PDO::exec` and record its filename
- [x] 3.2 Add `--fresh` to `Migrator`: drop all tables in the configured `DB_DATABASE` (read from `information_schema.tables`, toggle `FOREIGN_KEY_CHECKS`), then run migrations from the first
- [x] 3.3 Create `bin/migrate.php`: wire Config + Database + Migrator; parse `--fresh` arg; print which database is targeted; report applied / skipped / nothing-pending; exit non-zero on connection or SQL failure with a clear message

## 4. Verify & document

- [x] 4.1 Run `php bin/migrate.php` against MySQL `istores`; confirm `products` + `migrations` tables exist and 001 is recorded
- [x] 4.2 Re-run `php bin/migrate.php`; confirm nothing pending (no re-execution)
- [x] 4.3 Run `php bin/migrate.php --fresh`; confirm tables dropped and all migrations re-applied; verify UNIQUE `name` rejects a duplicate insert
- [x] 4.4 Document migrate / migrate --fresh commands in `README.md` and `CLAUDE.md` Commands section

## 5. Product seeder (DummyJSON)

- [x] 5.1 Create `src/ProductSeeder.php`: given a PDO + an HttpClient, fetch `https://dummyjson.com/products?limit=100`, map each product (`title`→name, `description`, `brand` fallback `Unknown`, `category`, `price`→price_without_vat, default `vat_rate` 20.00), insert with a prepared statement, skip duplicates by `name`; return inserted/skipped counts
- [x] 5.2 Create `bin/seed.php`: wire Config + Database + HttpClient + ProductSeeder; print inserted/skipped totals; exit non-zero with a clear message on HTTP or DB failure
- [x] 5.3 Run `php bin/seed.php` against migrated `istores`; confirm ~100 rows inserted; re-run and confirm duplicates skipped (no crash)
- [x] 5.4 Document the seed command in `README.md` and `CLAUDE.md`
