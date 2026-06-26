## MODIFIED Requirements

### Requirement: Container wires the service graph

The DI container SHALL register the application's services — PDO, repositories, controllers, **and the `TokenAuthenticator`** — so the front controller resolves handlers and the authenticator from the container rather than constructing them inline.

#### Scenario: Authenticator resolved from the container

- **WHEN** the front controller needs to authenticate a request
- **THEN** it obtains the `TokenAuthenticator` from the container, already configured with the `API_TOKEN` from `.env`

#### Scenario: Controllers resolved with dependencies

- **WHEN** a matched route names a controller class
- **THEN** the front controller obtains it from the container with its repository and PDO dependencies injected
