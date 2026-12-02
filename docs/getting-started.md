# Getting started

## Requirements

- PHP 8.3 or 8.4 with `bcmath`, `intl`, `pdo_mysql` (or `pdo_sqlite`), `openssl`
- Composer 2
- MySQL 8 (SQLite works for local work)
- Optional: Swoole extension for Octane, Docker, Node 20+ for the SDK

## Local setup

```bash
git clone git@github.com:bryanwahyu/boilerplate-DDD-laravel.git
cd boilerplate-DDD-laravel
cp .env.example .env          # then set DB_* for your database
composer setup
php artisan serve             # http://127.0.0.1:8000
```

`composer setup` runs, in order:

1. `composer install`
2. copies `.env.example` to `.env` if `.env` is missing
3. `php artisan key:generate`
4. `php artisan passport:keys` (writes `storage/oauth-private.key` and `storage/oauth-public.key`, both gitignored)
5. `php artisan migrate --force`
6. creates the Passport personal access client that `/auth/login` uses

To use SQLite instead of MySQL, set `DB_CONNECTION=sqlite` and remove the other `DB_*` lines before running `composer setup`.

## First requests

Create a user:

```bash
php artisan tinker --execute="Infra\User\Models\User::factory()->create(['email' => 'jane@example.com', 'password' => 'Secret-pass-123!']);"
```

Log in and read the profile:

```bash
TOKEN=$(curl -s http://127.0.0.1:8000/api/v1/auth/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"jane@example.com","password":"Secret-pass-123!","device_name":"cli"}' \
  | php -r 'echo json_decode(stream_get_contents(STDIN))->data->access_token;')

curl -s http://127.0.0.1:8000/api/v1/me -H "Authorization: Bearer $TOKEN"
```

## Docker

```bash
cp .env.example .env    # set APP_KEY (php artisan key:generate --show) and DB_PASSWORD
docker compose up -d --build
docker compose exec app php artisan passport:keys
docker compose exec app php artisan migrate --force
docker compose exec app php artisan passport:client --personal --provider=users -n
```

The API answers on http://127.0.0.1:8080 (nginx in front of Octane). MySQL listens on 127.0.0.1:3306 only. See [deployment.md](deployment.md) for production.

## Everyday commands

| Command | What it does |
|---------|--------------|
| `composer check` | Pint (style), PHPStan level 9, all tests, `composer audit`. Run before every push. |
| `composer format` | Fix code style |
| `composer test` | Tests only |
| `composer analyse` | PHPStan only |
| `php artisan make:domain Name` | New bounded context. See [tutorial.md](tutorial.md). |
| `php artisan make:action Context Name` | New use case in an existing context |
| `php artisan make:dto Context Name` | New DTO in an existing context |
| `php artisan octane:start` | Run on Octane (Swoole) |

## Project layout

```
app/Providers/        Global hardening (AppServiceProvider)
bootstrap/            app.php (routing, middleware, errors), providers.php
config/               Laravel config plus security.php, cors.php, octane.php
database/             Migrations, factories, seeders
docker/               Entrypoint, PHP ini, nginx config
docs/                 These guides and openapi.yaml
routes/api/v1.php     All API routes
sdk/typescript/       Published TypeScript client
src/Domain/           Business rules (plain PHP)
src/Infra/            Laravel adapters (HTTP, Eloquent, Passport)
stubs/ddd/            Templates used by the make:* generators
tests/                Unit, Feature and Architecture tests
```

Next: [architecture.md](architecture.md).
