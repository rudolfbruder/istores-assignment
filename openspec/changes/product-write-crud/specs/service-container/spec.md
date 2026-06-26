## MODIFIED Requirements

### Requirement: Container wires the service graph

The DI container SHALL register the application's services — PDO, repositories, controllers, the `TokenAuthenticator`, **and the `ProductValidator` and `ProductService`** — so the controller receives its write dependencies injected rather than constructing them inline.

#### Scenario: Service resolved with its dependencies

- **WHEN** the product controller needs to create, update, or delete a product
- **THEN** it uses a `ProductService` obtained from the container, with the `ProductValidator` and `ProductRepository` injected into it

#### Scenario: Authenticator resolved from the container

- **WHEN** the front controller needs to authenticate a request
- **THEN** it obtains the `TokenAuthenticator` from the container, already configured with the `API_TOKEN` from `.env`
