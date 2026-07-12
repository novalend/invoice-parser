# ─────────────────────────────────────────────────────────────────────────────
# Invoice Parser — multi-stage image for a Symfony 8
# ─────────────────────────────────────────────────────────────────────────────

ARG PHP_VERSION=8.4

# ── base ─────────────────────────────────────────────────────────────────────
# Common layer shared by every stage: PHP CLI + the extensions the app needs.
FROM php:${PHP_VERSION}-cli-alpine AS base

# Handy multi-arch extension installer (pulls the right system libs itself).
COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql intl opcache zip

# Pinned Composer binary from the official image.
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

# ── build ────────────────────────────────────────────────────────────────────
# Produces the prod vendor tree + optimized autoloader.
FROM base AS build

ENV APP_ENV=prod \
    APP_DEBUG=0 \
    COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

# Copy manifests first so `composer install` is cached until they change.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-progress

# Now the rest of the source, then finalize the autoloader + Symfony scripts.
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && composer run-script post-install-cmd

# ── dev ──────────────────────────────────────────────────────────────────────
# Used by docker-compose.override.yml. Code is bind-mounted at runtime, so we
# ship tooling (composer, dev extensions) but copy no application code here.
FROM base AS dev

ENV APP_ENV=dev \
    COMPOSER_ALLOW_SUPERUSER=1

# hyperfine = CLI benchmarking (see `make bench` / `make bench-heavy`).
RUN apk add --no-cache hyperfine
RUN install-php-extensions @composer xdebug || true
# Keep the container alive so `docker-compose exec app ...` works for a CLI app.
CMD ["tail", "-f", "/dev/null"]

# ── prod ─────────────────────────────────────────────────────────────────────
# Minimal final image: only the built app, run as a non-root user.
FROM base AS prod

ENV APP_ENV=prod \
    APP_DEBUG=0

# Production PHP tuning (OPcache on, opcache validation off).
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'opcache.enable=1' \
        'opcache.enable_cli=1' \
        'opcache.validate_timestamps=0' \
        'opcache.max_accelerated_files=20000' \
        'opcache.memory_consumption=128' \
        > "$PHP_INI_DIR/conf.d/opcache-prod.ini"

RUN addgroup -g 1000 -S app && adduser -u 1000 -S -G app -s /bin/sh app
COPY --from=build --chown=app:app /app /app
USER app

# Default invocation is the parser; override the CMD to run other console cmds.
ENTRYPOINT ["php", "bin/console"]
CMD ["app:parse"]
