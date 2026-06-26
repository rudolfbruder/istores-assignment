## ADDED Requirements

### Requirement: Create a test product from a selectable source

The API SHALL expose `POST /products/test` that creates one product from a data source chosen by the `source` query parameter. Supported sources are `local` (a bundled dataset) and `dummyjson` (a single product fetched from DummyJSON). When `source` is omitted it SHALL default to `local`. The request SHALL be authenticated and, on success, respond `201` with the created product (including `priceWithVat`) and a `Location` header.

#### Scenario: Create from the local dataset

- **WHEN** an authenticated client sends `POST /products/test?source=local`
- **THEN** the response status is `201`
- **AND** the body is a created product with an `id` and a computed `priceWithVat`

#### Scenario: Create from DummyJSON

- **WHEN** an authenticated client sends `POST /products/test?source=dummyjson`
- **THEN** the response status is `201`
- **AND** the created product's fields are derived from a DummyJSON product

#### Scenario: Default source

- **WHEN** a client sends `POST /products/test` with no `source` parameter
- **THEN** the local dataset is used and the response status is `201`

#### Scenario: Repeated calls succeed

- **WHEN** a client calls `POST /products/test` several times with the same source
- **THEN** each call returns `201` and creates a distinct product (no unique-name conflict)

### Requirement: Unknown source is rejected

An unsupported `source` value SHALL return `400` and create no product.

#### Scenario: Bogus source

- **WHEN** a client sends `POST /products/test?source=bogus`
- **THEN** the response status is `400`
- **AND** no product is created

### Requirement: Remote source failure is handled

When `source=dummyjson` and the remote fetch fails (network error or non-success HTTP status), the API SHALL respond `502` with a JSON error and SHALL NOT create a product.

#### Scenario: DummyJSON unreachable

- **WHEN** `source=dummyjson` is requested but DummyJSON cannot be reached or returns a non-success status
- **THEN** the response status is `502` with a JSON `error`
- **AND** no product is created

### Requirement: Test-product endpoint requires authentication

`POST /products/test` SHALL require a valid Bearer token like the other write endpoints.

#### Scenario: Unauthenticated request

- **WHEN** a client calls `POST /products/test` without a valid Bearer token
- **THEN** the response status is `401` and no product is created
