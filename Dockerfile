# syntax=docker/dockerfile:1

# docker-compose.yml uses the "base" stage for development. The last stage is the
# production image: one container serves the web app and the API, and runs the jobs.
#
# docker build -t invest-watch .
FROM docker.io/library/node:26-slim AS web
WORKDIR /web
COPY web/package.json web/package-lock.json ./
RUN npm ci
COPY web ./
RUN npm run build

FROM docker.io/dunglas/frankenphp:1-php8.5 AS base
RUN install-php-extensions pdo_pgsql pcntl zip
COPY --from=docker.io/library/composer:2 /usr/bin/composer /usr/bin/composer
ENV LOG_CHANNEL=stderr
WORKDIR /app
CMD ["frankenphp", "php-server", "--root", "/app/public", "--listen", ":8000"]

FROM base
ENV APP_ENV=production APP_DEBUG=false DB_CONNECTION=pgsql SESSION_SECURE_COOKIE=true
COPY api/composer.json api/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction
COPY api ./
COPY --from=web /web/dist ./public
COPY docker-entrypoint.sh /usr/local/bin/
RUN composer dump-autoload --no-dev --optimize \
    && useradd --uid 1000 --create-home app \
    && chown -R app storage bootstrap/cache /data /config
USER app
EXPOSE 8000
HEALTHCHECK --start-period=60s CMD curl -fsS http://localhost:8000/up || exit 1
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["frankenphp", "php-server", "--root", "/app/public", "--listen", ":8000"]
