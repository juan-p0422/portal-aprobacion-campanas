# syntax=docker/dockerfile:1
FROM node:24-bookworm-slim AS frontend
WORKDIR /build/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

FROM php:8.3-apache-bookworm AS php-base
RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev libonig-dev libzip-dev unzip ca-certificates \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring intl zip opcache \
    && a2enmod rewrite \
    && groupadd --gid 1000 render-secrets \
    && usermod --append --groups render-secrets www-data \
    && rm -rf /var/lib/apt/lists/*
WORKDIR /var/www/html
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/portal.ini

FROM php-base AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY backend/ ./
RUN mkdir -p bootstrap/cache storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --no-dev --optimize --no-interaction

FROM php-base AS production
ENV APP_ENV=production APP_DEBUG=false PORT=8080 \
    LOG_CHANNEL=stderr LOG_LEVEL=warning \
    SESSION_DRIVER=database CACHE_STORE=database QUEUE_CONNECTION=sync \
    SESSION_SECURE_COOKIE=true SESSION_SAME_SITE=lax RUN_MIGRATIONS_ON_START=false
COPY --from=dependencies /var/www/html/ ./
COPY --from=frontend /build/frontend/dist/ ./public/
RUN chown -R www-data:www-data storage bootstrap/cache
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/portal-entrypoint
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:".getenv("PORT")."/up") === false ? 1 : 0);'
ENTRYPOINT ["portal-entrypoint"]
CMD ["apache2-foreground"]

FROM production AS render-demo
RUN apt-get update && apt-get install -y --no-install-recommends mariadb-server mariadb-client \
    && rm -rf /var/lib/apt/lists/* /var/lib/mysql \
    && mkdir -p /var/lib/mysql /run/mysqld \
    && chown mysql:mysql /var/lib/mysql /run/mysqld
COPY docker/mariadb-demo.cnf /etc/mysql/portal-demo.cnf
COPY docker/apache-demo.conf /etc/apache2/conf-enabled/portal-demo.conf
COPY docker/initialize-database.php /usr/local/lib/portal/initialize-database.php
COPY --chmod=755 docker/demo-entrypoint.sh /usr/local/bin/portal-demo-entrypoint
ENV DEMO_EMBEDDED_DATABASE=true DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306 \
    DB_DATABASE=portal_campanas_demo DB_USERNAME=portal_demo DB_URL="" DB_SOCKET="" \
    MYSQL_ATTR_SSL_CA="" RUN_MIGRATIONS_ON_START=false
HEALTHCHECK --interval=30s --timeout=5s --start-period=90s --retries=3 \
    CMD php -r 'exit(@file_get_contents("http://127.0.0.1:".getenv("PORT")."/api/ready") === false ? 1 : 0);'
ENTRYPOINT ["portal-demo-entrypoint"]
CMD ["apache2-foreground"]
