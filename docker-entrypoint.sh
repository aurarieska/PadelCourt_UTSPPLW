#!/bin/sh
set -e
cd /var/www/html

php artisan package:discover --ansi || true
php artisan storage:link --force || true
php artisan migrate --force

if [ "$RUN_SEED" = "true" ]; then
  php artisan db:seed --force
fi

chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground