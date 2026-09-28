FROM php:8.3-fpm

RUN apt-get update && apt-get install -y \
        git \
        curl \
        libpq-dev \
        libicu-dev \
        libzip-dev \
        zip \
        unzip \
    && docker-php-ext-install \
        pdo_pgsql \
        intl \
        opcache \
        zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# Use Composer 2.6 (pre-2.7 advisory-blocking) to resolve and lock deps
COPY --from=composer:2.6 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www

COPY composer.json symfony.lock ./
RUN composer install --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-interaction

CMD ["php-fpm"]
