## ADDED Requirements

### Requirement: Seeder imports sample products from DummyJSON

The system SHALL provide a CLI seeder (`bin/seed.php`) that fetches products from `https://dummyjson.com/products` using `symfony/http-client` and inserts them into the `products` table. By default it SHALL import 100 products (via the DummyJSON `limit` parameter).

#### Scenario: Seeding populates the table

- **WHEN** `php bin/seed.php` runs against a migrated, empty database
- **THEN** it fetches 100 products from DummyJSON
- **AND** inserts them into the `products` table
- **AND** reports how many were inserted

### Requirement: DummyJSON fields are mapped to the schema

The seeder SHALL map each DummyJSON product to the local schema: `title` → `name`, `description` → `description`, `brand` → `brand` (falling back to `"Unknown"` when absent), `category` → `category`, `price` → `price_without_vat`. Because DummyJSON has no VAT field, the seeder SHALL assign a default `vat_rate` (20.00).

#### Scenario: A product missing a brand still imports

- **WHEN** a fetched product has no `brand` field
- **THEN** the inserted row's `brand` is `"Unknown"`
- **AND** its `vat_rate` is the default value

### Requirement: Seeding is re-runnable without crashing on duplicates

Because `name` is UNIQUE, the seeder SHALL skip products whose `name` already exists rather than aborting, so the command can be re-run safely.

#### Scenario: Re-running skips existing products

- **WHEN** `php bin/seed.php` runs a second time
- **THEN** products whose `name` already exists are skipped
- **AND** the command completes without a unique-constraint error
