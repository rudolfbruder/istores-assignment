## ADDED Requirements

### Requirement: Products table holds the product attributes

The schema SHALL define a `products` table with these columns: an auto-increment primary key `id`; `name`; `description` (nullable); `brand`; `category`; `price_without_vat`; `vat_rate`; and `created_at` / `updated_at` timestamps. Monetary and rate values SHALL use fixed-precision decimal types (not floats) to avoid rounding errors.

#### Scenario: Table created with required columns

- **WHEN** the create-products migration is applied
- **THEN** a `products` table exists with columns `id`, `name`, `description`, `brand`, `category`, `price_without_vat`, `vat_rate`, `created_at`, `updated_at`
- **AND** `price_without_vat` and `vat_rate` are decimal types

### Requirement: Required attributes are NOT NULL

The columns `name`, `brand`, `category`, `price_without_vat`, and `vat_rate` SHALL be `NOT NULL` at the database level. `description` SHALL be nullable.

#### Scenario: Inserting without a required column is rejected

- **WHEN** a row is inserted omitting `brand` (or any other NOT NULL column)
- **THEN** the database rejects the insert with a constraint violation

### Requirement: Product name is unique

The `name` column SHALL carry a UNIQUE constraint so that duplicate product names are rejected at the database level. This is the constraint that application-level validation will later surface as a clean error.

#### Scenario: Duplicate name rejected

- **WHEN** a second row is inserted with a `name` equal to an existing row's `name`
- **THEN** the database rejects the insert with a unique-constraint violation
