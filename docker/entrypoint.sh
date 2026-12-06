#!/bin/sh
set -e

echo "Starting SABAYRA Cambodia Production Container..."

# Bind custom PORT if set by Render or Cloud PaaS
if [ -n "$PORT" ] && [ "$PORT" != "80" ]; then
    echo "Configuring Nginx to listen on port $PORT..."
    sed -i "s/listen 80;/listen $PORT;/g" /etc/nginx/http.d/default.conf
    sed -i "s/listen \[::\]:80;/listen \[::\]:$PORT;/g" /etc/nginx/http.d/default.conf
fi

# Ensure storage directories exist with strict non-world-writable permissions
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/storage/logs
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 770 /var/www/html/storage /var/www/html/bootstrap/cache

# Create storage symlink
php artisan storage:link || true

# Clear stale caches so environment changes apply immediately
php artisan config:clear || true

# Database Health & Migration check (fail closed when primary database is unreachable)
if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "Testing primary database connectivity..."
    DB_CONNECTED=false
    for i in 1 2 3 4 5; do
        if php -r "require 'vendor/autoload.php'; \$app = require_once 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); Illuminate\Support\Facades\DB::connection()->getPdo();" > /dev/null 2>&1; then
            DB_CONNECTED=true
            break
        fi
        echo "Waiting for primary database connection (attempt $i/5)..."
        sleep 3
    done

    if [ "$DB_CONNECTED" != "true" ]; then
        echo "ERROR: Primary database connection could not be established. Aborting startup." >&2
        exit 1
    fi

    echo "Primary database connected successfully. Running migrations..."
    php artisan migrate --force

    echo "Seeding baseline roles and platform plans..."
    php artisan db:seed --class=RolesAndPermissionsSeeder --force
    php artisan db:seed --class=PlansSeeder --force
fi

# Cache configuration, routes, and views cleanly in production
if [ -n "$APP_KEY" ]; then
    echo "Caching Laravel config, routes, and views..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# Register Official SABAYRA Telegram Bot webhook automatically when HTTPS URL & token exist
if [ -n "$TELEGRAM_BOT_TOKEN" ]; then
    PUBLIC_HTTPS_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"
    case "$PUBLIC_HTTPS_URL" in
        https://*)
            echo "Registering Official Telegram Bot webhook..."
            php artisan sabayra:telegram-webhook --set --url="$PUBLIC_HTTPS_URL" || true
            ;;
    esac
fi

echo "Starting Nginx & PHP-FPM on port ${PORT:-80}..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
