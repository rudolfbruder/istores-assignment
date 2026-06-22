## ADDED Requirements

### Requirement: List products endpoint

The API SHALL expose `GET /products` returning a JSON list of products. The response SHALL be an object with a `data` array of products and a `meta` object describing pagination.

#### Scenario: Returns products as JSON

- **WHEN** a client sends `GET /products`
- **THEN** the response has HTTP status 200 with `Content-Type: application/json`
- **AND** the body has a `data` array and a `meta` object

#### Scenario: Empty result is still well-formed

- **WHEN** no products match the request
- **THEN** `data` is an empty array
- **AND** `meta.total` is 0

### Requirement: Pagination

The endpoint SHALL paginate using `page` (1-based, default 1) and `perPage` (default 20) query parameters. `perPage` SHALL be capped at a maximum (100) and invalid/non-positive values SHALL fall back to the defaults. `meta` SHALL include `page`, `perPage`, `total` (matching rows ignoring pagination), and `totalPages`.

#### Scenario: Default pagination

- **WHEN** a client sends `GET /products` with no pagination params
- **THEN** at most 20 products are returned
- **AND** `meta.page` is 1 and `meta.perPage` is 20

#### Scenario: Specific page

- **WHEN** a client sends `GET /products?page=2&perPage=10`
- **THEN** the second page of 10 products is returned
- **AND** `meta.page` is 2, `meta.perPage` is 10, and `meta.totalPages` reflects `total / perPage`

#### Scenario: perPage is capped

- **WHEN** a client sends `GET /products?perPage=10000`
- **THEN** `perPage` is clamped to the maximum (100)

#### Scenario: Invalid pagination falls back to defaults

- **WHEN** a client sends `GET /products?page=0&perPage=-5`
- **THEN** the endpoint uses page 1 and the default perPage

### Requirement: Filter by category and brand

The endpoint SHALL support optional `category` and `brand` query parameters that filter the result by exact match. When both are present they SHALL combine (AND). Filters SHALL be applied using parameterized SQL (no string interpolation). The `total` in `meta` SHALL reflect the filtered count.

#### Scenario: Filter by category

- **WHEN** a client sends `GET /products?category=beauty`
- **THEN** only products in the `beauty` category are returned
- **AND** `meta.total` is the count of `beauty` products

#### Scenario: Filter by brand

- **WHEN** a client sends `GET /products?brand=Essence`
- **THEN** only products with brand `Essence` are returned

#### Scenario: Combined filters

- **WHEN** a client sends `GET /products?category=beauty&brand=Essence`
- **THEN** only products matching both category and brand are returned

### Requirement: Each item includes price with VAT

Every product in `data` SHALL include `priceWithoutVat`, `vatRate`, and a computed `priceWithVat` where `priceWithVat = round(priceWithoutVat * (1 + vatRate / 100), 2)` (the VAT rate is stored as a percent, e.g. `20.00`).

#### Scenario: Price with VAT is computed

- **WHEN** a product has `priceWithoutVat` 9.99 and `vatRate` 20.00
- **THEN** its response includes `priceWithVat` equal to 11.99

#### Scenario: VAT field present on every item

- **WHEN** the list returns any products
- **THEN** each item has a numeric `priceWithVat` field
