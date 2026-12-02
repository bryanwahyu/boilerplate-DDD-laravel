# Testing

```bash
composer check     # what CI runs: pint --test, phpstan, tests, composer audit
composer test      # tests only
php artisan test --filter=AuthTest
```

Tests run on SQLite in memory with a fixed test `APP_KEY` (`phpunit.xml`). `tests/TestCase.php` generates a throwaway RSA key pair for Passport on each run, so no key file is needed and none is ever committed.

## Kinds of test

| Folder | Boots Laravel | Use for |
|--------|---------------|---------|
| `tests/Unit/Domain` | No | Actions, DTOs, value objects. Replace contracts with small fakes. |
| `tests/Unit/Architecture` | No | Layer rules |
| `tests/Feature` | Yes | HTTP endpoints, middleware, console commands |

Domain tests extend `PHPUnit\Framework\TestCase`, not the Laravel one. If a domain test needs the framework, the code under test probably belongs in Infra. `tests/Unit/Domain/LoginActionTest.php` is the reference example.

## Guard tests

Three tests fail when the structure drifts, not when behaviour breaks:

| Test | Fails when |
|------|-----------|
| `Unit/Architecture/LayerTest` | A file in `src/Domain` references `Illuminate\`, `Laravel\`, `Symfony\`, `Infra\`, `App\` or `Database\`, or calls `config()`, `now()`, `app()` and similar helpers |
| `Feature/Http/OpenApiTest` | A route is missing from `docs/openapi.yaml`, or the spec lists a route that does not exist |
| Any test calling `assertMatchesOpenApi()` | A response does not match the spec, including extra fields |

## Contract tests

Use the `ValidatesOpenApi` trait and check each documented response:

```php
use RefreshDatabase, ValidatesOpenApi;

$response = $this->getJson('/api/v1/me')->assertOk();
$this->assertMatchesOpenApi($response, '/me', 'get');
```

The path is the spec path (`/orders/{id}`), not the URL.

## Authenticating in tests

```php
Passport::actingAs(User::factory()->create());   // fastest, skips the login endpoint
```

To exercise real tokens, call `$this->createPersonalAccessClient()` in `setUp()`, log in through `/api/v1/auth/login`, and use `$this->withToken(...)`. `AuthTest` does this.

## Static analysis

PHPStan (Larastan) runs at level 9 over `app`, `src`, `routes`, `database` and `tests`. Level 9 treats `mixed` strictly, so:

- read config with `config()->integer('...')`, `config()->string('...')`, `config()->boolean('...')`
- read request input with `$request->string('field')->toString()` or `$request->integer('field')`
- narrow `$response->json(...)` in tests with `assertIsInt`, `assertIsString` and so on
- add `@property` docblocks to every Eloquent model

Do not add a baseline or `@phpstan-ignore` to get past an error. Fix the type.

## Code style

Pint with the Laravel preset plus the rules in `pint.json`. `composer format` fixes everything it reports.

## SDK

```bash
cd sdk/typescript
npm ci
npm run check    # regenerate types from the spec, typecheck, vitest, build
```

CI fails if `src/schema.ts` is out of date with `docs/openapi.yaml`.
