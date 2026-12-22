#!/bin/sh
set -e

if [ "$1" = 'apache2-foreground' ]; then
    # Without this, Symfony silently falls back to the docker compose default from .env.dist
    if [ -z "$DATABASE_URL" ]; then
        echo 'DATABASE_URL is not set. Add it in Render → Environment.' >&2
        exit 1
    fi

    # JWT keys are provided as Render secret files; copy them where Lexik expects
    # them so they are readable by www-data regardless of the mount's permissions.
    if [ -f /etc/secrets/jwt_private.pem ] && [ -f /etc/secrets/jwt_public.pem ]; then
        cp /etc/secrets/jwt_private.pem config/jwt/private.pem
        cp /etc/secrets/jwt_public.pem config/jwt/public.pem
        chown www-data:www-data config/jwt/*.pem
        chmod 600 config/jwt/*.pem
    fi

    php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    chown -R www-data:www-data var
fi

exec docker-php-entrypoint "$@"
