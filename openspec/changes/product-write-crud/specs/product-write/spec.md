## ADDED Requirements

### Requirement: Create product

The API SHALL expose `POST /products` that creates a product from a JSON body and returns the created product. The request SHALL be authenticated. On success the response status SHALL be `201` with the created product (including its `id` and computed `priceWithVat`) and a `Location` header pointing at the new resource.

#### Scenario: Successful creation

- **WHEN** an authenticated client `POST`s a JSON body with `name`, `brand`, `category`, `priceWithoutVat`, and `vatRate`
- **THEN** the response status is `201`
- **AND** the body is the created product with a numeric `id` and a computed `priceWithVat`
- **AND** a `Location: /products/{id}` header is present

#### Scenario: Description is optional

- **WHEN** a client creates a product without a `description`
- **THEN** the product is created and `description` is `null` in the response

#### Scenario: Malformed JSON body

- **WHEN** a client sends a body that is not a valid JSON object
- **THEN** the response status is `400`

### Requirement: Required-field validation

Create and full-update SHALL enforce the required attributes: `name`, `brand`, `category`, `priceWithoutVat`, `vatRate`. `priceWithoutVat` and `vatRate` SHALL be numeric and non-negative. A failed validation SHALL return `422` with a body identifying each offending field. No row SHALL be written when validation fails.

#### Scenario: Missing required field

- **WHEN** a client creates a product without `brand`
- **THEN** the response status is `422`
- **AND** the body identifies `brand` as invalid
- **AND** no product is created

#### Scenario: Non-numeric price

- **WHEN** a client sends `priceWithoutVat` that is not a number
- **THEN** the response status is `422` identifying `priceWithoutVat`

#### Scenario: Negative VAT rate

- **WHEN** a client sends a negative `vatRate`
- **THEN** the response status is `422` identifying `vatRate`

### Requirement: Unique name

`name` SHALL be unique across products. A create or update that would duplicate an existing product's `name` SHALL be rejected with `409` and SHALL NOT write a row. Uniqueness SHALL be enforced both by a validation pre-check and by the database constraint (race-safe backstop). Updating a product to keep its own current `name` SHALL be allowed.

#### Scenario: Duplicate name on create

- **WHEN** a client creates a product whose `name` already exists
- **THEN** the response status is `409`
- **AND** no second product with that name exists

#### Scenario: Duplicate name on update

- **WHEN** a client updates product A's `name` to product B's existing `name`
- **THEN** the response status is `409`

#### Scenario: Renaming to own name is allowed

- **WHEN** a client updates a product sending its current `name` unchanged
- **THEN** the update succeeds with status `200`

### Requirement: Update product

The API SHALL expose `PUT /products/{id}` that fully replaces an existing product from a JSON body, enforcing the same validation and uniqueness rules as create. The request SHALL be authenticated. On success the response status SHALL be `200` with the updated product (including `priceWithVat`).

#### Scenario: Successful full update

- **WHEN** an authenticated client `PUT`s a complete valid body to an existing product's id
- **THEN** the response status is `200`
- **AND** the body is the updated product with the new values and recomputed `priceWithVat`

#### Scenario: Update unknown id

- **WHEN** a client updates an id that does not exist
- **THEN** the response status is `404`

### Requirement: Delete product

The API SHALL expose `DELETE /products/{id}` that removes a product. The request SHALL be authenticated. On success the response status SHALL be `204` with no body. Deleting an unknown id SHALL return `404`.

#### Scenario: Successful delete

- **WHEN** an authenticated client deletes an existing product's id
- **THEN** the response status is `204` with an empty body
- **AND** the product no longer exists

#### Scenario: Delete unknown id

- **WHEN** a client deletes an id that does not exist
- **THEN** the response status is `404`

### Requirement: Write endpoints require authentication

`POST /products`, `PUT /products/{id}`, and `DELETE /products/{id}` SHALL all require a valid Bearer token, consistent with the rest of the protected API.

#### Scenario: Unauthenticated write is rejected

- **WHEN** a client calls any write endpoint without a valid Bearer token
- **THEN** the response status is `401` and no data is modified
