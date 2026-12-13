#!/bin/sh
set -eu

: "${APP_KEY:?Define APP_KEY sin regenerarla en cada arranque}"
: "${APP_URL:?Define APP_URL para este entorno}"
: "${DB_HOST:?Define DB_HOST para este entorno}"
: "${DB_DATABASE:?Define DB_DATABASE para este entorno}"
: "${DB_USERNAME:?Define DB_USERNAME para este entorno}"
: "${DB_PASSWORD:?Define DB_PASSWORD para este entorno}"
export PORT="${PORT:-8080}"
case "$PORT" in
    ''|*[!0-9]*) echo 'PORT debe ser un número.' >&2; exit 1 ;;
esac
if [ "$PORT" -lt 1 ] || [ "$PORT" -gt 65535 ]; then
    echo 'PORT fuera de rango.' >&2
    exit 1
fi

printf 'Listen 0.0.0.0:%s\n' "$PORT" > /etc/apache2/ports.conf
su -s /bin/sh www-data -c 'php artisan config:cache'
# Alternativa de una sola instancia cuando el plan no dispone de pre-deploy.
case "${RUN_MIGRATIONS_ON_START:-false}" in
    true)
        if [ "${1:-}" = 'apache2-foreground' ]; then
            su -s /bin/sh www-data -c 'php artisan migrate --force --no-interaction'
        fi
        ;;
    false) ;;
    *) echo 'RUN_MIGRATIONS_ON_START debe ser true o false.' >&2; exit 1 ;;
esac
exec "$@"
