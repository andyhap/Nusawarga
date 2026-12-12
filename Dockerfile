# syntax=docker/dockerfile:1

# Image dasar: PHP 8.4-FPM + ekstensi di docs/system-design/operations.md §2.
FROM php:8.4-fpm-trixie AS php-base

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql intl gd exif zip bcmath opcache

COPY docker/php/php.ini "$PHP_INI_DIR/conf.d/zz-nusawarga.ini"
COPY docker/php/zz-fpm-pool.conf /usr/local/etc/php-fpm.d/zz-nusawarga.conf

WORKDIR /var/www/html

# Dependensi Composer tanpa dev dependency.
FROM php-base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction

# Aset Vite dibangun dengan Bun. PHP tetap dibutuhkan karena plugin Wayfinder
# menjalankan `php artisan wayfinder:generate` saat build.
FROM vendor AS assets

COPY --from=oven/bun:1.4.5 /usr/local/bin/bun /usr/local/bin/bun

COPY package.json bun.lock ./
RUN bun install --frozen-lockfile

RUN bun run build

# Image aplikasi: tanpa Bun, tanpa Composer, tanpa dev dependency.
# Menyertakan postgresql-client (pg_dump 17 pada Debian Trixie) untuk BE-61 backup R2.
FROM php-base AS app

RUN apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client \
    && rm -rf /var/lib/apt/lists/*

COPY --from=vendor --chown=www-data:www-data /var/www/html /var/www/html
COPY --from=assets --chown=www-data:www-data /var/www/html/public/build /var/www/html/public/build

# Volume bernama yang baru dibuat mewarisi kepemilikan direktori ini.
RUN mkdir -p storage/app/private storage/app/backup-temp storage/fonts storage/logs \
        storage/framework/cache/data storage/framework/sessions storage/framework/views \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

USER www-data

EXPOSE 9000
CMD ["php-fpm"]

# Nginx dengan file statis dari public/ (termasuk aset hasil build).
FROM nginx:1.28-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=vendor /var/www/html/public /var/www/html/public
COPY --from=assets /var/www/html/public/build /var/www/html/public/build
