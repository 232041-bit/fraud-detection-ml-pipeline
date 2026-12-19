# PHP 8.3 + Apache backend API (Composer-managed)
# Stage 1: install production Composer dependencies (no dev tools in the runtime image)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --no-scripts --optimize-autoloader

# Stage 2: runtime
FROM php:8.3-apache

LABEL org.opencontainers.image.title="fraud-backend-php" \
      org.opencontainers.image.description="PHP REST API: users/sessions, model catalog, prediction records, ML orchestration" \
      org.opencontainers.image.source="https://github.com/232041-bit/fraud-detection-ml-pipeline" \
      org.opencontainers.image.version="1.0.0"

# Apache serves public/ on port 8080; every path goes to the front controller
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    DB_PATH=/var/www/data/app.sqlite
RUN a2enmod rewrite headers \
 && sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's/Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
 && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html/public>\n  AllowOverride None\n  Require all granted\n  FallbackResource /index.php\n  CGIPassAuth On\n</Directory>\nSetEnvIf Authorization \"(.*)\" HTTP_AUTHORIZATION=\$1\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/app.conf \
 && a2enconf app \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && mkdir -p /var/www/data && chown www-data:www-data /var/www/data

WORKDIR /var/www/html
COPY --from=vendor /app/vendor ./vendor
COPY config ./config
COPY public ./public
COPY src ./src
COPY composer.json ./

EXPOSE 8080
VOLUME ["/var/www/data"]

HEALTHCHECK --interval=10s --timeout=5s --start-period=10s --retries=5 \
  CMD curl -fsS http://127.0.0.1:8080/api/health > /dev/null || exit 1
