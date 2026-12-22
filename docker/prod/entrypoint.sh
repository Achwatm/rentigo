#!/bin/sh
set -e

if [ "$1" = 'apache2-foreground' ]; then
    # Without this, Symfony silently falls back to the docker compose default from .env.dist
    if [ -z "$DATABASE_URL" ]; then
        echo 'DATABASE_URL is not set. Add it in Render → Environment.' >&2
        exit 1
    fi

    # Write JWT keys from env vars and fail fast instead of a 500 on /api/login
    php docker/prod/jwt-keys.php

    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    chown -R www-data:www-data var
fi

exec docker-php-entrypoint "$@"
