# iStores Product API

Framework-less PHP 8.4 REST API for product management (interview take-home).
Built on four Symfony components — `http-foundation`, `routing`,
`dependency-injection`, `http-client` — plus raw PDO. No full-stack framework.

## Requirements

- PHP 8.4+
- Composer
- MySQL (via Docker) — for later changes; not needed for the hello route yet

## Setup

```bash
composer install
cp .env.example .env   # then edit values
```

## Run

Hosted with **Laravel Herd** — it auto-serves the project at
`http://istores.test` with the web root set to `public/`. Nothing to start
manually.

Fallback without Herd (built-in dev server, single-threaded, dev only):

```bash
php -S localhost:8000 -t public
```

`public/` is the web root; `public/index.php` is the single front controller.

## Verify

```bash
curl -i http://istores.test/hello   # 200, body: hello world
curl -i http://istores.test/nope    # 404
# or, with php -S: localhost:8000/hello
```

## Layout

```
public/index.php          front controller (build Request -> match -> dispatch -> send)
src/routes.php            RouteCollection (method+path -> _controller)
src/Controller/           request handlers (plain classes, return a Response)
```

## Configuration

Config comes from `.env` (gitignored). See `.env.example` for keys:
database connection (`DB_*`, database `istores`) and the API Bearer token
(`API_TOKEN`). These are wired in later changes.
