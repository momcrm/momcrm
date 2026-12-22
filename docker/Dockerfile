# MomCRM's image, built by docker-compose.yaml (for Coolify or Docker Compose)
# and published for every release as ghcr.io/momcrm/momcrm (see
# .github/workflows/image.yml), which the Railway template runs. One image runs
# the site, the queue worker and the scheduler: docker/start.sh picks which
# from its first argument, and makes each wait for the database.
#
# It lives in docker/ rather than at the root on purpose: Railway builds with a
# root Dockerfile whenever there is one, and installs from the Railway template
# made before 0.1.0 still build from main with Railpack.

# Pinned to a PHP patch release, so the version in git is the one that runs.
# Bump it when php.net publishes a security release: https://www.php.net/archive/
FROM dunglas/frankenphp:1.14.2-php8.4.29-bookworm AS base

# pdo_mysql is only for `php artisan momcrm:copy-from-mysql`, which moves an
# install from before 2.0 to PostgreSQL. redis is for the queue, which Horizon
# runs when it is on Redis.
RUN install-php-extensions gd intl opcache pcntl pdo_mysql pdo_pgsql redis zip

WORKDIR /app

# Assets are built here, with PHP available, because the Wayfinder Vite plugin
# runs `php artisan` during `npm run build`.
FROM base AS build

COPY --from=composer:2.11.2 /usr/bin/composer /usr/bin/composer
COPY --from=node:24.22.3-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24.22.3-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && npm run build \
    && rm -rf node_modules

FROM base

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    LOG_STDERR_FORMATTER=Monolog\\Formatter\\JsonFormatter \
    XDG_CONFIG_HOME=/config \
    XDG_DATA_HOME=/data \
    MOMCRM_INSTALLED_WITH=docker

COPY --from=build --chown=www-data:www-data /app /app
COPY --chmod=755 docker/start.sh /usr/local/bin/start-momcrm

# The installer writes its settings to /app/.env, so the folder itself must
# be writable too, not only what was copied into it.
RUN php artisan storage:link \
    && chown www-data:www-data /app \
    && chown -R www-data:www-data /config /data

USER www-data

EXPOSE 8080

ENTRYPOINT ["start-momcrm"]
CMD ["web"]
