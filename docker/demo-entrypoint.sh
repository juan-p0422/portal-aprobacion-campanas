#!/bin/bash
set -Eeuo pipefail
umask 077

fail() { echo "Demo: $1" >&2; exit 1; }
database_pid=''
web_pid=''
cleanup() {
    trap - EXIT
    if [[ -n "$web_pid" ]]; then kill -TERM "$web_pid" 2>/dev/null || true; fi
    if [[ -n "$database_pid" ]]; then kill -TERM "$database_pid" 2>/dev/null || true; fi
    if [[ -n "$web_pid" ]]; then wait "$web_pid" 2>/dev/null || true; fi
    if [[ -n "$database_pid" ]]; then wait "$database_pid" 2>/dev/null || true; fi
}
trap cleanup EXIT
trap 'exit 143' TERM
trap 'exit 130' INT

[[ "${1:-}" == 'apache2-foreground' ]] || fail 'Este arranque de demo requiere apache2-foreground; usa docker exec para tareas de consola.'
[[ "${APP_ENV:-}" == 'production' && "${APP_DEBUG:-}" == 'false' ]] || fail 'Usa APP_ENV=production y APP_DEBUG=false.'
for variable in APP_KEY APP_URL DB_PASSWORD DEMO_AGENCY_PASSWORD DEMO_AURORA_PASSWORD DEMO_NUBE_PASSWORD; do
    [[ -n "${!variable:-}" ]] || fail "Falta la variable privada $variable."
done
for variable in DB_PASSWORD DEMO_AGENCY_PASSWORD DEMO_AURORA_PASSWORD DEMO_NUBE_PASSWORD; do
    secret="${!variable}"
    [[ ${#secret} -ge 16 ]] || fail "$variable debe tener al menos 16 caracteres."
done
unset secret
timeout_seconds="${DB_START_TIMEOUT:-60}"
[[ "$timeout_seconds" =~ ^[0-9]+$ ]] || fail 'DB_START_TIMEOUT debe ser un entero entre 5 y 120.'
(( timeout_seconds >= 5 && timeout_seconds <= 120 )) || fail 'DB_START_TIMEOUT fuera de rango (5–120).'

install -d -m 750 -o mysql -g mysql /run/mysqld /var/lib/mysql
if [[ ! -d /var/lib/mysql/mysql ]]; then
    timeout 90s mariadb-install-db --user=mysql --datadir=/var/lib/mysql --auth-root-authentication-method=socket --skip-test-db >/dev/null 2>&1 \
        || fail 'Falló la inicialización de MariaDB; no se borraron datos. Revisa memoria y permisos.'
fi
mariadbd --defaults-file=/etc/mysql/portal-demo.cnf >/dev/null 2>&1 &
database_pid=$!
deadline=$((SECONDS + timeout_seconds))
until mariadb --protocol=socket --socket=/run/mysqld/mysqld.sock --user=root --execute='SELECT 1' >/dev/null 2>&1; do
    kill -0 "$database_pid" 2>/dev/null || fail 'MariaDB terminó antes de aceptar conexiones; revisa memoria y configuración.'
    (( SECONDS < deadline )) || fail 'MariaDB agotó el tiempo de espera; revisa recursos del contenedor.'
    sleep 1
done
php /usr/local/lib/portal/initialize-database.php || fail 'No se pudo crear o autenticar el usuario limitado de demo.'
/usr/local/bin/portal-entrypoint php artisan migrate --force --no-interaction >/dev/null 2>&1 \
    || fail 'Fallaron configuración o migraciones pendientes; revisa APP_KEY, APP_URL, PORT, DB_* y esquema. No se borraron datos.'
su -s /bin/sh www-data -c 'php artisan db:seed --class=EmbeddedDemoSeeder --force --no-interaction' >/dev/null 2>&1 \
    || fail 'Falló la preparación de datos ficticios; revisa las variables DEMO_* y la base exclusiva.'
echo 'Demo preparada: MariaDB disponible, migraciones aplicadas y datos existentes conservados.'
apache2-foreground &
web_pid=$!
if wait -n "$database_pid" "$web_pid"; then
    fail 'Un proceso terminó inesperadamente; se detienen ambos servicios.'
else
    fail 'MariaDB o Apache falló; se detiene el contenedor sin mostrar credenciales.'
fi
