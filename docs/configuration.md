# Configuration reference

All settings come from environment variables. `.env.example` lists them with comments. Laravel's standard variables (`DB_*`, `MAIL_*`, `REDIS_*`, `CACHE_STORE`, `QUEUE_CONNECTION`) work as documented by Laravel and are not repeated here.

## Application

| Variable | Default | Notes |
|----------|---------|-------|
| `APP_ENV` | `local` | `production` turns on HTTPS URLs, strict passwords, blocked destructive commands, secure cookies |
| `APP_KEY` | none | `php artisan key:generate`. Unique per environment. The container will not start without it. |
| `APP_DEBUG` | `true` in `.env.example` | Must be `false` outside local work. The container refuses it unless `APP_ENV=local`. |
| `APP_URL` | `http://localhost:8000` | Also the default trusted host |
| `LOG_LEVEL` | `debug` | `warning` or `error` in production |

## Security (`config/security.php`, `config/cors.php`, `config/trustedproxy.php`)

| Variable | Default | Notes |
|----------|---------|-------|
| `CORS_ALLOWED_ORIGINS` | empty (none allowed) | Comma separated exact origins |
| `CORS_SUPPORTS_CREDENTIALS` | `false` | Leave off for bearer-token APIs |
| `TRUSTED_PROXIES` | empty | Comma separated IPs or CIDRs of your proxy or load balancer |
| `TRUSTED_HOSTS` | empty (`APP_URL` host and subdomains) | Comma separated host regexes |
| `RATE_LIMIT_API` | `60` | Requests per minute per user or IP |
| `RATE_LIMIT_AUTH` | `5` | Login attempts per minute per e-mail and IP. Per IP alone: 4 times this. |
| `RATE_LIMIT_AUTH_ACCOUNT` | `20` | Login attempts per hour per e-mail, from any IP |
| `SECURITY_HSTS_MAX_AGE` | `31536000` | Seconds. Sent on HTTPS requests only. |
| `API_DOCS_PUBLIC` | `false` in production, `true` elsewhere | Serve `GET /api/v1/openapi.yaml` |
| `SESSION_ENCRYPT` | `true` | |
| `SESSION_SECURE_COOKIE` | `true` in production | |

## Passport

| Variable | Default | Notes |
|----------|---------|-------|
| `PASSPORT_PRIVATE_KEY` | none | PEM contents. When unset, `storage/oauth-private.key` is used. |
| `PASSPORT_PUBLIC_KEY` | none | PEM contents. When unset, `storage/oauth-public.key` is used. |
| `PASSPORT_ACCESS_TOKEN_TTL` | `60` | Minutes |
| `PASSPORT_REFRESH_TOKEN_TTL` | `14` | Days |
| `PASSPORT_PERSONAL_TOKEN_TTL` | `7` | Days. Applies to tokens from `/auth/login`, which have no refresh. |

## Octane

| Variable | Default | Notes |
|----------|---------|-------|
| `OCTANE_SERVER` | `swoole` | The Docker image installs Swoole |

## Where config is read

Code reads config through typed accessors so PHPStan can check it:

```php
config()->integer('security.rate_limits.api_per_minute');
config()->boolean('security.api_docs_public');
```

Domain code never reads config. Infra reads it and passes values into actions.
