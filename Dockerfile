FROM dunglas/frankenphp:1-php8.5 AS base

# phpredis is pinned so that a new release can't break the build. 6.4.0 did: install-php-extensions doesn't
# answer its new phpser option yet.
RUN install-php-extensions bcmath intl pcntl pdo_pgsql redis-6.3.0 zip

WORKDIR /app


FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY . .

ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --classmap-authoritative \
    && cp vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php


FROM node:24-slim AS assets

WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY . .
RUN npm run build


FROM base

ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr OCTANE_SERVER=frankenphp

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-kani.ini"

COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build

RUN chown -R www-data:www-data storage bootstrap/cache /data /config
USER www-data

EXPOSE 8000

HEALTHCHECK --interval=10s --start-period=60s CMD curl --fail --silent http://localhost:8000/up > /dev/null

ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php", "artisan", "octane:frankenphp", "--host=0.0.0.0", "--port=8000", "--max-requests=1000"]
