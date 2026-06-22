## ADDED Requirements

### Requirement: DI container wires application services

The application SHALL build a dependency-injection container (using `symfony/dependency-injection`) that wires the shared `PDO` connection, repositories, and controllers. Services SHALL receive their dependencies via constructor injection rather than constructing collaborators internally.

#### Scenario: Controller resolved with dependencies

- **WHEN** the container is asked for a controller service
- **THEN** it returns the controller with its repository (and the repository's PDO) injected

#### Scenario: Single shared PDO connection

- **WHEN** multiple services depend on `PDO`
- **THEN** they receive the same shared connection instance from the container

### Requirement: Front controller resolves handlers from the container

The front controller SHALL obtain the matched route's controller from the container instead of instantiating it directly, so handlers can declare constructor dependencies.

#### Scenario: Dispatch uses the container

- **WHEN** a request matches a route whose handler needs dependencies
- **THEN** the front controller resolves that handler from the container and invokes it
