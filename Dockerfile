# =============================================================================
# Employee HRIS & Leave Management System - Dockerfile
# Base: PHP 8.5.12 with Apache (Debian 13 "trixie")
#
# Pinned to an exact PHP patch release and Debian suite so every build ships
# the same runtime. To apply a new PHP security release, bump the tag below
# (see https://www.php.net/supported-versions.php), rebuild, and run the tests.
# =============================================================================

FROM php:8.5.13-apache-trixie

# Set non-interactive debian frontend
ENV DEBIAN_FRONTEND=noninteractive

# Install system dependencies and MySQL client
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    libzip-dev \
    zip \
    unzip \
    default-mysql-client \
    curl \
    && rm -rf /var/lib/apt/lists/*

# Install required PHP extensions
RUN docker-php-ext-install -j"$(nproc)" \
    pdo \
    pdo_mysql \
    zip

# Optional Xdebug for local step debugging. Off by default, so CI, CD and
# production builds never include it; docker-compose.yml sets it to true.
ARG INSTALL_XDEBUG=false
ARG XDEBUG_VERSION=3.5.0
COPY docker/php/xdebug.ini /tmp/xdebug.ini
RUN if [ "$INSTALL_XDEBUG" = "true" ]; then \
        pecl install "xdebug-${XDEBUG_VERSION}" \
        && docker-php-ext-enable xdebug \
        && cp /tmp/xdebug.ini /usr/local/etc/php/conf.d/zz-xdebug.ini \
        && rm -rf /tmp/pear; \
    fi \
    && rm -f /tmp/xdebug.ini

# Enable Apache modules (rewrite, headers, gzip compression, asset caching, and WebSocket reverse proxy)
RUN a2enmod rewrite headers deflate expires proxy proxy_http proxy_wstunnel

# Copy Apache VirtualHost configuration
COPY docker/apache/000-default.conf /etc/apache2/sites-available/000-default.conf

# Copy custom PHP configuration
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom-php.ini

# Install Composer from official image (pinned; bump deliberately)
COPY --from=composer:2.10.3 /usr/bin/composer /usr/bin/composer

# Set container working directory
WORKDIR /var/www/html

# Copy application source code into image (respects .dockerignore)
COPY . /var/www/html

# Install production PHP dependencies if vendor/ is absent (e.g. clean CI/CD build)
RUN if [ ! -f /var/www/html/vendor/autoload.php ]; then \
        composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts; \
    fi \
    && mkdir -p /var/www/html/storage/logs /var/www/html/storage/locks /var/www/html/storage/exports /var/www/html/storage/uploads \
    && chown -R root:root /var/www/html \
    && chown -R www-data:www-data /var/www/html/storage \
    && chmod -R 0775 /var/www/html/storage

# Copy container entrypoint supporting dynamic $PORT (Render/PaaS) and port 80 (Compose/VPS)
COPY docker/entrypoint.sh /usr/local/bin/hris-entrypoint.sh
RUN chmod +x /usr/local/bin/hris-entrypoint.sh

# Expose standard Apache HTTP port
EXPOSE 80

# Launch Apache in the foreground via entrypoint
ENTRYPOINT ["/usr/local/bin/hris-entrypoint.sh"]
CMD ["apache2-foreground"]
