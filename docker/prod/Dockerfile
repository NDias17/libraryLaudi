# syntax=docker/dockerfile:1

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-progress \
    --no-scripts --no-autoloader --ignore-platform-reqs

FROM node:24-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /app/vendor ./vendor
COPY app ./app
COPY resources ./resources
COPY public ./public
COPY tsconfig.json vite.config.js ./
RUN npm run build

FROM php:8.5-fpm AS runtime

ENV HOME=/tmp \
    XDG_DATA_HOME=/data \
    XDG_CONFIG_HOME=/config

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        default-mysql-client \
        gpg \
        gpg-agent \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libstdc++6 \
        libzip-dev \
        poppler-utils \
        qpdf \
        tar \
        unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && for ext in bcmath exif gd intl opcache pcntl pdo_mysql zip; do \
        docker-php-ext-install -j"$(nproc)" "$ext"; \
    done \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=caddy:2 /usr/bin/caddy /usr/local/bin/caddy
COPY --from=node:24-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY docker/prod/opcache.ini /usr/local/etc/php/conf.d/opcache.ini
COPY docker/prod/php-fpm.conf /usr/local/etc/php-fpm.d/zz-prod.conf
COPY docker/prod/Caddyfile /etc/caddy/Caddyfile
COPY docker/prod/entrypoint.sh /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint

WORKDIR /var/www/html

COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build
COPY --from=assets /app/bootstrap/ssr ./bootstrap/ssr
COPY --from=assets /app/node_modules ./node_modules

RUN mkdir -p \
        /var/backups/laudi/local \
        /var/backups/laudi/offsite \
        bootstrap/cache \
        storage/app/private/ebooks \
        storage/app/private/proofs \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
    && rm -f bootstrap/cache/*.php \
    && composer dump-autoload --no-dev --optimize --classmap-authoritative --no-scripts \
    && php artisan package:discover --ansi \
    && php artisan filament:upgrade --ansi \
    && php artisan storage:link \
    && chmod -R u+rwX,go+rX /var/www/html \
    && chown -R www-data:www-data \
        /var/backups/laudi \
        bootstrap/cache \
        storage \
    && chmod -R u+rwX,g+rwX,o+rX /var/backups/laudi

EXPOSE 80 443 9000

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]
