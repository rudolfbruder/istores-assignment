## 1. Composer & project layout

- [ ] 1.1 Create `composer.json`: `require` PHP `>=8.4`, plus `symfony/http-foundation`, `symfony/dependency-injection`, `symfony/routing`, `symfony/http-client`; PSR-4 autoload `App\\` → `src/`
- [ ] 1.2 Add `.gitignore` ignoring `/vendor/`
- [ ] 1.3 Run `composer install` and confirm `vendor/` populated with the four components
- [ ] 1.4 Create directory layout: `public/`, `src/`

## 2. Front controller & routing

- [ ] 2.1 Create `src/routes.php` returning a `RouteCollection` with one route `hello` → `GET /hello`, default `_controller` naming the handler
- [ ] 2.2 Create the hello handler (e.g. `src/Controller/HelloController.php`) returning an HTTP-Foundation `Response` with body `hello world`
- [ ] 2.3 Create `public/index.php`: require autoload, build `Request::createFromGlobals()`, match via `UrlMatcher` over the `RouteCollection`, resolve `_controller`, dispatch, `send()` the `Response`
- [ ] 2.4 Handle no-match: catch `ResourceNotFoundException` and send a 404 `Response`

## 3. Verify & document

- [ ] 3.1 Start dev server `php -S localhost:8000 -t public` and confirm `curl localhost:8000/hello` returns 200 with `hello world`
- [ ] 3.2 Confirm an unknown path returns HTTP 404
- [ ] 3.3 Add `README.md` with install + run commands; update `CLAUDE.md` Commands section
