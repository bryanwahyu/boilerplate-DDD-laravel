# Deployment

The production image runs Laravel Octane on Swoole as a non-root user. Put nginx or a load balancer in front for TLS.

## Build

```bash
docker build --target runtime -t ddd-api:$(git rev-parse --short HEAD) .
```

The Dockerfile has three stages:

| Stage | Does |
|-------|------|
| `base` | `php:8.4-cli` with `bcmath`, `intl`, `opcache`, `pcntl`, `pdo_mysql`, `zip`, `swoole`, `redis`, and `docker/php/production.ini` |
| `build` | `composer install --no-dev`, optimised classmap, then deletes `storage/*.key` and `.env` |
| `runtime` | Copies the built app, runs as `app` (UID 1000), health check on `/up` |

`.dockerignore` keeps `.env`, keys, `.git`, `tests`, `sdk`, `node_modules` and `vendor` out of the build context.

## Run

Secrets come from the environment at runtime, never from the image:

```bash
docker run -d --name api -p 127.0.0.1:8000:8000 \
  -e APP_ENV=production -e APP_DEBUG=false \
  -e APP_KEY="base64:..." \
  -e APP_URL=https://api.example.com \
  -e DB_HOST=... -e DB_DATABASE=... -e DB_USERNAME=... -e DB_PASSWORD=... \
  -e PASSPORT_PRIVATE_KEY="$(cat private.key)" \
  -e PASSPORT_PUBLIC_KEY="$(cat public.key)" \
  -e TRUSTED_PROXIES=10.0.0.0/8 \
  -e TRUSTED_HOSTS='^api\.example\.com$' \
  -e CORS_ALLOWED_ORIGINS=https://app.example.com \
  -e LOG_CHANNEL=stderr -e LOG_LEVEL=warning \
  ddd-api:<tag>
```

Use your platform's secret store (Kubernetes Secrets, AWS Secrets Manager, Docker secrets) rather than plain `-e` flags in shell history.

`docker/entrypoint.sh` stops the container if `APP_KEY` is empty or if `APP_DEBUG` is on and `APP_ENV` is not `local`, then runs `php artisan optimize` (config, route and event caches) and starts Octane on port 8000.

## First deploy

```bash
# Generate the key pair once per environment, outside the image:
php artisan passport:keys --force          # then move storage/oauth-*.key into your secret store

docker run --rm --env-file prod.env ddd-api:<tag> php artisan migrate --force
docker run --rm --env-file prod.env ddd-api:<tag> \
  php artisan passport:client --personal --name="Personal Access Client" --provider=users -n
```

## Every deploy

1. CI is green on the commit (`composer check`, SDK checks).
2. Build and push the image tagged with the commit SHA.
3. Run `php artisan migrate --force` once, as a one-off job, before switching traffic.
4. Roll out the new containers. Octane workers load code at start, so a restart picks up the new release.
5. Check `GET /up` returns 200 and a login works.

Rollback: deploy the previous image tag. If the release included a migration that the old code cannot run against, roll the migration back first, or ship a fix forward.

## Scheduler and queue

`passport:purge` is scheduled daily in `routes/console.php`. Run the scheduler as a second container from the same image:

```bash
docker run -d --env-file prod.env ddd-api:<tag> php artisan schedule:work
```

`QUEUE_CONNECTION` defaults to `database`. If you dispatch jobs, add a worker the same way with `php artisan queue:work --tries=3`.

## Reverse proxy

`docker/nginx/default.conf` is a starting point: it proxies to `app:8000`, forwards `X-Forwarded-*`, blocks dotfiles and key files, and hides the nginx version. Add TLS there, or at your load balancer, and set `TRUSTED_PROXIES` to the proxy's address range so Laravel sees the real client IP and scheme. The rate limiters key on the client IP, so a wrong `TRUSTED_PROXIES` puts every user in one bucket.

## Octane notes

Octane keeps the application in memory between requests:

- Do not store request data in static properties or singletons. Bind per-request services with `scoped()` instead of `singleton()`.
- Static caches that hold only immutable values (like the dummy hash in `HashCredentialVerifier`) are safe.
- Restart workers after changing `.env` or secrets: `php artisan octane:reload`.

## Health and logs

- `GET /up` returns 200 when the app boots. The image's `HEALTHCHECK` uses it.
- Set `LOG_CHANNEL=stderr` in containers so the platform collects logs.
- Exceptions are logged with context; responses to clients stay generic.
