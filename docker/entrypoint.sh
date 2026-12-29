#!/bin/sh
set -eu

: "${APP_KEY:?Set APP_KEY in the Render environment}"
: "${DB_HOST:?Set DB_HOST in the Render environment}"
: "${DB_DATABASE:?Set DB_DATABASE in the Render environment}"
: "${DB_USERNAME:?Set DB_USERNAME in the Render environment}"

case "${APP_DEBUG:-false}" in
    false|0|'') ;;
    *)
        echo "APP_DEBUG must be false in production." >&2
        exit 1
        ;;
esac

PORT="${PORT:-10000}"
case "$PORT" in
    ''|*[!0-9]*)
        echo "PORT must be a numeric TCP port." >&2
        exit 1
        ;;
esac

printf 'Listen %s\n' "$PORT" > /etc/apache2/ports.conf
sed "s/__PORT__/${PORT}/g" \
    /etc/apache2/sites-available/000-default.conf.template \
    > /etc/apache2/sites-available/000-default.conf

mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

php artisan storage:link
php artisan migrate --force --no-interaction
php artisan optimize

exec "$@"
