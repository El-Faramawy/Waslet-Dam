#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Bind Apache to Render's dynamic $PORT
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure SQLite database file exists when using sqlite driver
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
    chown www-data:www-data "$DB_FILE"
    chmod 664 "$DB_FILE"
fi

# Ensure storage symlink exists
php artisan storage:link --force || true

# Run migrations automatically
php artisan migrate --force

# Seed initial demo data only when requested and cities table is empty
if [ "${RUN_SEED:-true}" = "true" ]; then
    CITY_COUNT="$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();
        echo (int) Illuminate\Support\Facades\DB::table("cities")->count();
    ' 2>/dev/null || echo "0")"

    if [ "$CITY_COUNT" = "0" ]; then
        php artisan db:seed --force
    fi
fi

# Rebuild production caches
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache database || true

exec apache2-foreground
