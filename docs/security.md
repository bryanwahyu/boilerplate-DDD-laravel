# Security

What the boilerplate does for you, what you still have to do, and how to rotate keys.

## Rotate the Passport keys if you used an old copy

Commit `08dd4b6` (the first commit, January 2024) included `storage/oauth-private.key`. That key is public in this repository's history. Anyone who has it can sign tokens that any deployment using the same key accepts, for any user.

If a deployment ever ran with a key from this repository, rotate it now:

```bash
php artisan passport:keys --force     # or replace PASSPORT_PRIVATE_KEY / PASSPORT_PUBLIC_KEY secrets
```

Rotation invalidates every issued token, so all users log in again. Deployments that generated their own keys are not affected.

## What is on by default

### Authentication and tokens

- Passport keys are never committed (`.gitignore`, `.dockerignore`) and are stripped from the Docker image. Tests use throwaway keys.
- Token lifetimes: access 60 minutes, refresh 14 days, personal 30 days (`config/security.php`). `passport:purge` runs daily from `routes/console.php`.
- Passport runs headless: only `POST /oauth/token` is registered. The authorize, device and client-management routes are off until you build those flows.
- Login gives the same response for a wrong password and an unknown e-mail. `HashCredentialVerifier` hashes against a dummy hash when the user does not exist, so response time does not reveal which accounts exist.
- Passwords are rehashed on login when the cost factor changes.
- `LoginData` keeps the password out of `toArray()` and `var_dump`. `AuthTokenData` keeps the token out of `var_dump`.

### Abuse

- `auth` limiter on login and `/oauth/token`: 5 per minute per e-mail and IP, 20 per minute per IP, and 20 per hour per e-mail from any IP (stops brute force spread over many addresses; an attacker can use it to lock one account out for up to an hour).
- `api` limiter on every API route: 60 per minute per user or IP.

### Input and data

- Every Eloquent model is fully guarded until you list columns in `$fillable`. Owner, role, status and money columns stay out of it.
- `Model::shouldBeStrict()` outside production: lazy loading, missing attributes and silently discarded attributes throw.
- Responses are DTOs, not models, so new database columns never leak by accident. Contract tests with `additionalProperties: false` catch extra fields.

### HTTP

- Headers on every response: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (camera, microphone, geolocation, payment off), `Cross-Origin-Opener-Policy: same-origin`. `X-Powered-By` is removed.
- API responses also get `Content-Security-Policy: default-src 'none'; frame-ancestors 'none'` and `Cache-Control: no-store, private`.
- HSTS (`max-age` from `SECURITY_HSTS_MAX_AGE`, with `includeSubDomains`) on HTTPS requests.
- CORS denies every origin until you list them.
- Requests for hosts not in `TRUSTED_HOSTS` (default: the `APP_URL` host and subdomains) are rejected. Only proxies in `TRUSTED_PROXIES` can set `X-Forwarded-*`.
- Errors never show stack traces unless `APP_DEBUG=true`. 404s never name the model.

### Production only (`APP_ENV=production`)

- URLs are generated as `https://`.
- Password rules: 12+ characters, mixed case, numbers, symbols, and not found in known breaches (`Password::defaults()`). Apply them with `Password::defaults()` in your registration and password-change requests.
- `migrate:fresh`, `migrate:reset`, `db:wipe` and other destructive commands are blocked.
- Session cookies are `Secure` and sessions are encrypted.
- The container refuses to start without `APP_KEY`, or with `APP_DEBUG` on outside `APP_ENV=local`.

### Container

- Runs as a non-root user. `expose_php=Off`, `display_errors=Off`.
- nginx refuses dotfiles and `.key`, `.pem`, `.log`, `.sql`, `.sqlite` paths, and hides its version.
- MySQL and the app bind to `127.0.0.1` in `docker-compose.yml`.

### Supply chain

- `composer audit` and `npm audit` run in CI. Dependabot opens weekly update PRs for Composer, npm, GitHub Actions and Docker.
- The SDK is published with npm provenance and has no runtime dependencies.
- CI workflows run with `contents: read` permissions.

## What you still have to do

- Set `APP_ENV=production`, `APP_DEBUG=false`, a unique `APP_KEY`, and `LOG_LEVEL=warning` or higher.
- Generate Passport keys per environment and inject them as secrets (`PASSPORT_PRIVATE_KEY`, `PASSPORT_PUBLIC_KEY`).
- Set `TRUSTED_PROXIES` to your load balancer, `TRUSTED_HOSTS` to your domains, and `CORS_ALLOWED_ORIGINS` to your front ends.
- Terminate TLS at nginx or the load balancer. Never serve the API over plain HTTP.
- Scope every lookup of user-owned data to the owner (see the [tutorial](tutorial.md#5-domain-exception-and-actions)).
- Use `Password::defaults()` in every request that sets a password.
- Back up the database and test the restore.
- Decide whether `/api/v1/openapi.yaml` should be public (`API_DOCS_PUBLIC`, off by default in production).

## Before each release

- [ ] `composer check` passes, and `npm run check` in `sdk/typescript`
- [ ] No new `$fillable` column that a client should not control
- [ ] New endpoints have auth middleware or are intentionally public
- [ ] New endpoints that read user data scope by owner, with a test that another user gets 404
- [ ] No secret, key or `.env` in the diff (`git diff --cached --stat`)

## Reporting a vulnerability

See [`SECURITY.md`](../SECURITY.md).
