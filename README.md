# Laravel DDD Boilerplate

API-first Laravel 13 starter with a Domain / Infra split, Passport tokens, security defaults turned on, a public OpenAPI contract and a typed TypeScript SDK.

Requirements: PHP 8.3+, Composer 2, MySQL 8 (or SQLite for local work).

## Documentation

| Guide | |
|-------|---|
| [Getting started](docs/getting-started.md) | Setup, first requests, everyday commands |
| [Architecture](docs/architecture.md) | Layers, building blocks, rules |
| [Tutorial: build a feature](docs/tutorial.md) | An Orders context end to end, with tests |
| [API conventions](docs/api.md) | Envelope, errors, auth, rate limits, CORS |
| [Testing](docs/testing.md) | Test kinds, guard tests, PHPStan level 9 tips |
| [Security](docs/security.md) | Defaults, your checklist, key rotation |
| [Deployment](docs/deployment.md) | Docker image, secrets, migrations, Octane |
| [Configuration](docs/configuration.md) | Every environment variable |

## Setup

```bash
composer setup        # install, .env, app key, Passport keys, migrate, personal access client
php artisan serve     # or: php artisan octane:start
```

Docker (app on Octane/Swoole behind nginx, MySQL):

```bash
cp .env.example .env  # set APP_KEY and DB_PASSWORD
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan passport:client --personal --provider=users -n
```

The API is then on http://127.0.0.1:8080. In production, inject `PASSPORT_PRIVATE_KEY` and `PASSPORT_PUBLIC_KEY` as secrets instead of shipping key files.

## Quality checks

```bash
composer check   # pint --test, phpstan (level 9), tests, composer audit
composer format  # fix code style
```

CI runs the same checks on PHP 8.3 and 8.4, plus the SDK checks (`.github/workflows/ci.yml`). Dependabot opens weekly update PRs.

Tests guard three things beyond behaviour:

- `tests/Unit/Architecture/LayerTest.php` fails if any Domain file references Laravel, Symfony or Infra, or calls a Laravel helper.
- Feature tests check real responses against `docs/openapi.yaml` (`assertMatchesOpenApi`).
- `tests/Feature/Http/OpenApiTest.php` fails if a route is missing from the spec, or the spec lists a route that does not exist.

## Architecture

```
src/
  Domain/                     Business rules. No Eloquent, no HTTP.
    Shared/
      Data/Data.php           Base DTO (final readonly, toArray() in snake_case)
      ValueObjects/           Email, ...
      Enums/HasCaseResolve    values() / options() for domain enums
      Exceptions/             DomainException + ErrorType (message is safe to show clients)
    <Context>/                e.g. Auth, User
      Actions/                One use case per class, execute(Dto): Dto
      Contracts/              Interfaces the domain needs (repositories, gateways)
      Data/                   Input and output DTOs
      Exceptions/
  Infra/                      Framework adapters.
    Shared/                   BaseController, response envelope, models, middleware, exception renderer
    <Context>/
      Models/                 Eloquent models
      Repositories/           Contract implementations, Eloquent -> DTO mapping
      Services/               Other adapters (Passport, hashing, external APIs)
      Http/Controllers/       Thin: Request -> DTO -> Action -> envelope
      Http/Requests/          Validation + toData()
      Providers/              Binds Domain contracts to Infra implementations
app/Providers/                Global app hardening (AppServiceProvider)
```

Rules:

1. Domain code depends only on its own contracts and DTOs. Infra implements the contracts.
2. Data crosses a layer boundary as a DTO, never as an Eloquent model or a raw request array.
3. Controllers hold no logic. They call `$request->toData()`, run one Action, and return the envelope.
4. Domain exceptions carry no HTTP status. They return an `ErrorType` (Invalid, NotFound, Unauthenticated, Forbidden, Conflict) and `ApiExceptionRenderer` turns that into a status code.
5. Each bounded context registers its bindings in its own service provider, listed in `bootstrap/providers.php`.
6. Add an entity or aggregate to `Domain/<Context>/Entities` once a context has real behaviour to protect (invariants, state changes). Until then, DTOs and actions are enough.

### Principles in practice

- Single responsibility: one action per use case, one adapter per contract, controllers only translate HTTP.
- Open/closed: a new domain exception picks its `ErrorType`; the renderer does not change.
- Dependency inversion: actions depend on `Domain\*\Contracts`, providers bind the Infra implementation. Swap Passport or Eloquent without touching the domain.
- Interface segregation: `CredentialVerifier` and `TokenIssuer` are separate, small contracts.
- DRY: one envelope builder (`InteractsWithResponse`), one Eloquent-to-DTO mapper per model.
- KISS / YAGNI: no generic base action, repository or entity classes until a second use needs them. Unused code is deleted, not deprecated.

The Auth and User contexts are working examples. `tests/Unit/Domain/LoginActionTest.php` shows how actions are tested with fake contracts and no database.

### Adding a context

```bash
php artisan make:domain Order                  # whole bounded context
php artisan make:action Order PlaceOrder       # another use case  -> Domain/Order/Actions/PlaceOrderAction.php
php artisan make:dto Order PlaceOrder          # another DTO       -> Domain/Order/Data/PlaceOrderData.php
```

`make:domain Order` creates:

```
src/Domain/Order/Data/OrderData.php
src/Domain/Order/Contracts/OrderRepository.php
src/Domain/Order/Actions/GetOrderAction.php
src/Domain/Order/Exceptions/OrderNotFoundException.php
src/Infra/Order/Models/Order.php
src/Infra/Order/Repositories/EloquentOrderRepository.php
src/Infra/Order/Http/Controllers/OrderController.php
src/Infra/Order/Providers/OrderServiceProvider.php    (registered in bootstrap/providers.php)
database/migrations/<timestamp>_create_orders_table.php
```

Existing files are never overwritten unless you pass `--force`. The generated code passes Pint, PHPStan level 9 and the layer test. Then:

1. Add the route it prints to `routes/api/v1.php`.
2. Document the route in `docs/openapi.yaml` and run `npm run generate` in `sdk/typescript`.
3. Add columns to the migration, the model's `$fillable` and the DTO. Never list role, owner, status or money columns in `$fillable`.

Stubs live in `stubs/ddd/`. Edit them to change what gets generated.

## Response format

```json
{ "success": true, "message": "Logged in.", "code": 201, "data": { } }
```

Errors use the same shape with `success: false`. Validation errors put field messages in `data`. Paginated responses add `meta`.

## Endpoints

| Method | Path                 | Auth   | Notes                          |
|--------|----------------------|--------|--------------------------------|
| POST   | /api/v1/auth/login   | no     | email, password, device_name. Throttled |
| POST   | /api/v1/auth/logout  | Bearer | Revokes the current token      |
| GET    | /api/v1/me           | Bearer | Current user profile           |
| POST   | /oauth/token         | no     | Passport token endpoint. Throttled |
| GET    | /api/v1/openapi.yaml | no     | The API contract (hidden in production unless `API_DOCS_PUBLIC=true`) |
| GET    | /up                  | no     | Health check                   |

## OpenAPI and SDK

`docs/openapi.yaml` is the contract. It is public at `/api/v1/openapi.yaml`, so anyone can generate a client in any language from it (openapi-generator, Postman, Insomnia).

`sdk/typescript` is the official TypeScript client, published to npm as a public package (`@sarana/api-sdk`). Its types are generated from the spec, and CI fails if they are out of date. See `sdk/typescript/README.md`.

When you add an endpoint: add the route, document it in `docs/openapi.yaml`, run `npm run generate` in `sdk/typescript`, and add an SDK method.

## Security defaults

- Passport signing keys are never committed (`.gitignore`, `.dockerignore`). Tests generate throwaway keys.
- Access tokens expire after 60 minutes, refresh tokens after 14 days, personal tokens (from `/auth/login`) after 7 days (`config/security.php`). `passport:purge` runs daily.
- Passport runs headless: only `/oauth/token` is exposed. The authorize and device routes are off until you build those flows.
- Login is rate limited per e-mail+IP and per IP. Wrong password and unknown e-mail return the same response, and the verifier hashes in both cases so timing does not reveal which accounts exist.
- All model attributes are guarded unless listed in `$fillable`. `Model::shouldBeStrict()` is on outside production.
- CORS denies every origin until you list them in `CORS_ALLOWED_ORIGINS`.
- Every response gets `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` and `Cross-Origin-Opener-Policy`. API responses also get a `default-src 'none'` CSP and `Cache-Control: no-store`. HSTS is sent over HTTPS.
- API routes always answer in JSON. 500 errors say "Server error." unless `APP_DEBUG=true`; 404s never name the model.
- Production: HTTPS URLs forced, strong password rules (12+ chars, mixed case, numbers, symbols, checked against known breaches), destructive DB commands blocked, session cookies secure and encrypted.
- Trusted proxies and hosts come from `TRUSTED_PROXIES` / `TRUSTED_HOSTS`.
- The container runs as a non-root user, with `expose_php=Off`, and refuses to start without `APP_KEY` or with `APP_DEBUG=true` in production.

## Contributing and security reports

See [CONTRIBUTING.md](CONTRIBUTING.md). Report vulnerabilities privately as described in [SECURITY.md](SECURITY.md), not in a public issue.
