## ADDED Requirements

### Requirement: Migration files are numbered and forward-only

The system SHALL store schema migrations as `.sql` files in a `migrations/` directory, each prefixed with a zero-padded sequence number so that filename sort order is execution order. Migrations SHALL be forward-only (no down/rollback step required).

#### Scenario: Migrations ordered by filename

- **WHEN** the runner collects migration files
- **THEN** it executes them in ascending filename order (e.g. `001_...` before `002_...`)

### Requirement: Migration runner applies pending migrations idempotently

The system SHALL provide a PDO-based runner (`bin/migrate.php`) that connects to the configured database, ensures a `migrations` tracking table exists, and applies each `.sql` file not yet recorded. Already-applied files SHALL be skipped. After applying a file, the runner SHALL record its name in the tracking table.

#### Scenario: First run applies all migrations

- **WHEN** `php bin/migrate.php` runs against a database with an empty (or absent) tracking table
- **THEN** every migration file is executed in order
- **AND** each applied file's name is recorded in the `migrations` table

#### Scenario: Re-run is a no-op

- **WHEN** `php bin/migrate.php` runs again with no new migration files
- **THEN** no migration is re-executed
- **AND** the runner reports that nothing was pending

#### Scenario: Only new migrations run

- **WHEN** a new migration file is added and `php bin/migrate.php` runs
- **THEN** only the new file is executed and recorded; previously applied files are skipped

### Requirement: Runner reads database config from environment

The runner SHALL obtain connection settings from the `.env` file (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) rather than hardcoded values, and SHALL connect via PDO using a parameterized DSN.

#### Scenario: Connection uses configured values

- **WHEN** the runner starts
- **THEN** it builds the PDO DSN from the `.env` database values and connects to that database

#### Scenario: Missing or unreachable database fails clearly

- **WHEN** the database is unreachable or credentials are wrong
- **THEN** the runner exits non-zero with an error message describing the failure

### Requirement: Fresh migration rebuilds the schema from scratch

The runner SHALL support a `--fresh` mode that drops all existing tables in the configured database (including the `migrations` tracking table), then applies every migration from the first in order. This gives a clean rebuild without manually dropping the database.

#### Scenario: Fresh drops everything and re-runs all migrations

- **WHEN** `php bin/migrate.php --fresh` runs against a populated database
- **THEN** all existing tables are dropped
- **AND** every migration file is re-applied in order from the first
- **AND** the tracking table reflects all migrations as applied

#### Scenario: Fresh on an empty database just runs all migrations

- **WHEN** `php bin/migrate.php --fresh` runs against an empty database
- **THEN** it applies every migration in order without error

