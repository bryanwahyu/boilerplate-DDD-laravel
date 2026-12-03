#!/bin/sh
set -eu

# Secrets (APP_KEY, DB_PASSWORD, PASSPORT_PRIVATE_KEY/PUBLIC_KEY...) come from
# the environment at runtime, never from the image.
if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY is not set" >&2
    exit 1
fi

# Debug output leaks stack traces and config: only allowed in local development.
case "$(printf '%s' "${APP_DEBUG:-false}" | tr '[:upper:]' '[:lower:]')" in
    true|1|on|yes|'(true)')
        if [ "${APP_ENV:-production}" != "local" ]; then
            echo "Refusing to start: APP_DEBUG is on with APP_ENV=${APP_ENV:-production}" >&2
            exit 1
        fi
        ;;
esac

php artisan optimize

exec "$@"
