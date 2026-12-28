# syntax=docker/dockerfile:1
#
# Years Apart — Laravel API on FrankenPHP (Classic Mode, no Octane/worker mode).
# Build context: repository root (see compose.yaml).
#
# Stages:
#   base  — PHP 8.5 + required extensions (shared by dev & prod)
#   dev   — local development (Composer, dev php.ini, Caddyfile.dev, non-root user)
#   TODO(FR-05): frontend_builder (node:26-alpine, builds client/) + prod stage

ARG PHP_VERSION=8.5

# -----------------------------------------------------------------------------
FROM dunglas/frankenphp:1-php${PHP_VERSION}-alpine AS base

WORKDIR /app

RUN apk add --no-cache curl \
    && install-php-extensions \
        pdo_mysql \
        redis \
        intl \
        zip \
        opcache \
        bcmath

# -----------------------------------------------------------------------------
FROM base AS dev

ARG UID=1000
ARG GID=1000

ENV COMPOSER_HOME=/tmp/composer \
    COMPOSER_ALLOW_SUPERUSER=0

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN apk add --no-cache git unzip libcap \
    && cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

COPY docker/frankenphp/php-dev.ini $PHP_INI_DIR/conf.d/zz-dev.ini
COPY docker/frankenphp/Caddyfile.dev /etc/frankenphp/Caddyfile

# Run as a non-root user matching the host UID/GID so files written into the
# bind-mounted ./api (vendor/, storage/, artisan make:*) stay owned by the host
# user on Linux. Reuse an existing group/user if the IDs are already taken.
# Also create ~/.psysh: tinker (PsySH) needs a writable folder and cannot create
# one in /config, which is a root-owned volume.
RUN set -eux; \
    getent group "${GID}" >/dev/null || addgroup -g "${GID}" app; \
    group="$(getent group "${GID}" | cut -d: -f1)"; \
    getent passwd "${UID}" >/dev/null || adduser -D -u "${UID}" -G "${group}" -h /home/app app; \
    home="$(getent passwd "${UID}" | cut -d: -f6)"; \
    install -d -m 0700 -o "${UID}" -g "${GID}" "${home}/.psysh"; \
    setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp; \
    mkdir -p /data/caddy /config/caddy "${COMPOSER_HOME}"; \
    chown -R "${UID}:${GID}" /data/caddy /config/caddy /app "${COMPOSER_HOME}"

USER ${UID}:${GID}
