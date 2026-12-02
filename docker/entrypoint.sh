#!/bin/sh
set -eu

# Secrets (APP_KEY, DB_PASSWORD, PASSPORT_PRIVATE_KEY/PUBLIC_KEY...) come from
# the environment at runtime, never from the image.
if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is not set" >&2
    exit 1
fi

if [ "${APP_ENV:-production}" = "production" ] && [ "${APP_DEBUG:-false}" = "true" ]; then
    echo "Refusing to start: APP_DEBUG=true in production" >&2
    exit 1
fi

php artisan optimize

exec "$@"
