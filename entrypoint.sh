#!/bin/sh
set -e

echo "Iniciando secuencia de arranque - Archivo Histórico Universitario..."

mkdir -p \
    /var/www/html/storage/app/private \
    /var/www/html/storage/app/public \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

echo "Compilando cachés de Laravel 13 y Filament v4..."
su-exec www-data php artisan optimize
su-exec www-data php artisan icons:cache
su-exec www-data php artisan filament:optimize

echo "Aplicando migraciones en PostgreSQL..."
su-exec www-data php artisan migrate --force

echo "Entorno listo. Transfiriendo control a www-data..."
exec su-exec www-data "$@"
