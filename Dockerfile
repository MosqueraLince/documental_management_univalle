# ==========================================
# ETAPA 1: DEPENDENCIAS PHP DE PRODUCCIÓN
# ==========================================
FROM composer:2 AS vendor-builder

WORKDIR /app
COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --ignore-platform-reqs \
    --no-interaction \
    --no-scripts \
    --no-plugins \
    --prefer-dist

# ==========================================
# ETAPA 2: ENTORNO DE EJECUCIÓN (RUNTIME)
# ==========================================
FROM dunglas/frankenphp:1-php8.4-alpine AS runtime

RUN apk add --no-cache \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    zlib-dev \
    libzip-dev \
    icu-dev \
    postgresql-dev \
    bash \
    su-exec

RUN docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) \
        gd \
        zip \
        intl \
        pdo_pgsql \
        bcmath \
        opcache \
        pcntl

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" && \
    { \
        echo "expose_php = Off"; \
        echo 'memory_limit = ${PHP_MEMORY_LIMIT}'; \
        echo "upload_max_filesize = 20M"; \
        echo "post_max_size = 60M"; \
        echo "max_execution_time = 60"; \
        echo "date.timezone = America/Bogota"; \
        echo "opcache.enable = 1"; \
        echo 'opcache.memory_consumption = ${PHP_OPCACHE_MEMORY}'; \
        echo 'opcache.interned_strings_buffer = ${PHP_OPCACHE_INTERNED_STRINGS}'; \
        echo "opcache.max_accelerated_files = 16229"; \
        echo "opcache.validate_timestamps = 0"; \
        echo "opcache.jit = off"; \
        echo "opcache.jit_buffer_size = 0"; \
    } > "$PHP_INI_DIR/conf.d/99-production.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --from=vendor-builder --chown=www-data:www-data /app/vendor ./vendor

ENV COMPOSER_ALLOW_SUPERUSER=1
RUN composer dump-autoload --no-dev --classmap-authoritative && \
    chown -R www-data:www-data /var/www/html/bootstrap/cache /var/www/html/vendor && \
    chmod +x /var/www/html/entrypoint.sh

ENV PORT=8080 \
    SERVER_NAME=:8080 \
    XDG_DATA_HOME=/tmp/caddy_data \
    XDG_CONFIG_HOME=/tmp/caddy_config \
    PHP_MEMORY_LIMIT=192M \
    PHP_OPCACHE_MEMORY=64 \
    PHP_OPCACHE_INTERNED_STRINGS=8 \
    GOMAXPROCS=1 \
    GOMEMLIMIT=256MiB \
    FRANKENPHP_NUM_THREADS=2 \
    USE_OCTANE=false \
    OCTANE_WORKERS=1 \
    OCTANE_MAX_REQUESTS=500

EXPOSE 8080

ENTRYPOINT ["/var/www/html/entrypoint.sh"]
CMD ["sh", "-c", "if [ \"$USE_OCTANE\" = \"true\" ]; then exec env OCTANE_NO_AUTO_INSTALL=true php artisan octane:start --server=frankenphp --host=0.0.0.0 --port=${PORT:-8080} --workers=${OCTANE_WORKERS:-1} --max-requests=${OCTANE_MAX_REQUESTS:-500} --no-interaction; else exec frankenphp php-server --listen :${PORT:-8080} --root /var/www/html/public; fi"]
