## MODIFIED Requirements

### Requirement: Container wires the service graph

The DI container SHALL register the application's services — PDO, repositories, controllers, the `TokenAuthenticator`, the `ProductValidator`, the `ProductService`, **an `HttpClient`, the test-product sources, and the `TestProductSourceResolver`** — so the controller receives every dependency injected rather than constructing them inline.

#### Scenario: Test-product source resolved from the container

- **WHEN** the controller handles `POST /products/test`
- **THEN** it uses a `TestProductSourceResolver` obtained from the container, which can produce the local source or the DummyJSON source (the latter with an injected HTTP client)

#### Scenario: Service resolved with its dependencies

- **WHEN** the product controller needs to create, update, or delete a product
- **THEN** it uses a `ProductService` obtained from the container, with the `ProductValidator` and `ProductRepository` injected into it
