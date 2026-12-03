# syntax=docker/dockerfile:1

# ---- base: PHP runtime + extensions -------------------------------------------
FROM php:8.6-cli-bookworm AS base

# OPcache is built into PHP since 8.5: no docker-php-ext-install for it.
RUN apt-get update && apt-get install -y --no-install-recommends \
        libbrotli-dev libicu-dev libssl-dev libzip-dev unzip curl \
    && docker-php-ext-install -j"$(nproc)" bcmath intl pcntl pdo_mysql zip \
    && pecl install swoole redis \
    && docker-php-ext-enable swoole redis \
    && apt-get purge -y --auto-remove libicu-dev libssl-dev libzip-dev libbrotli-dev \
    && apt-get install -y --no-install-recommends libicu72 libssl3 libzip4 libbrotli1 \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY docker/php/production.ini /usr/local/etc/php/conf.d/zz-production.ini

# ---- build: install dependencies from the lock file -----------------------------
FROM base AS build

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi \
    && rm -f storage/*.key .env

# ---- runtime ------------------------------------------------------------------
FROM base AS runtime

ARG UID=1000
ARG GID=1000
RUN groupadd --gid "${GID}" app && useradd --uid "${UID}" --gid app --no-create-home --shell /usr/sbin/nologin app

WORKDIR /var/www
COPY --from=build --chown=app:app /app /var/www
RUN chmod +x docker/entrypoint.sh

USER app

EXPOSE 8000
HEALTHCHECK --interval=30s --timeout=3s --start-period=20s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8000/up || exit 1

ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php", "artisan", "octane:start", "--server=swoole", "--host=0.0.0.0", "--port=8000"]
