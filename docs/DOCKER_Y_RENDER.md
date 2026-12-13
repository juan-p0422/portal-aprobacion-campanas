# Docker y preparación para Render — paso 6

La preparación vigente, las alternativas de migración por plan y el ensayo aislado están en
[Despliegue en Render](DESPLIEGUE_RENDER.md). Los resultados del paso 6 de abajo son históricos.

Verificación documental: 11 de diciembre de 2026. No se creó ni contrató ningún servicio externo.
Los dominios de ejemplo son ficticios. El despliegue requiere una solicitud posterior.

## Tres conexiones distintas

| Entorno | Servidor HTTP | Host de DB que ve Laravel | Datos y credenciales |
| --- | --- | --- | --- |
| XAMPP | Vite 127.0.0.1:5173 y Laravel 127.0.0.1:8000 | 127.0.0.1:3306, MariaDB 10.4.32 | backend/.env y la base existente portal_campanas |
| Compose | Apache con React compilado y Laravel en localhost:18080 | database:3306, MariaDB 10.11.20 | .env.docker privado y volumen propio |
| Producción prevista | Un dominio HTTPS de Render, Apache escucha PORT | DNS y puerto del proveedor MySQL/MariaDB externo | Variables y Secret Files del servicio; datos en el proveedor |

En un contenedor, 127.0.0.1 apunta al propio contenedor. Compose resuelve el nombre
`database` por su red privada. El navegador accede a la aplicación, nunca a ese nombre.
Es el comportamiento documentado por [Docker Compose](https://docs.docker.com/compose/how-tos/networking/).

Se fijó `mariadb:10.11.20`, publicada el 16 de noviembre de 2026 y perteneciente a la serie
10.11 mantenida hasta febrero de 2028. Se verificó su etiqueta oficial y la conexión con nuestras
migraciones, PDO MySQL, utf8mb4 y utf8mb4_unicode_ci. No comparte archivos de datos con XAMPP.
La compatibilidad aquí no significa que se pueda copiar su directorio físico entre versiones.
Consulta las [notas oficiales de MariaDB](https://mariadb.com/docs/release-notes/community-server/10.11/10.11.20).

## Arrancar Compose en Windows

Requisitos adicionales: Docker Desktop con motor Linux activo y Docker Compose v2.
Se probaron Docker 28.5.2 y Compose 2.40.3. Se puede conservar XAMPP activo.
Ejecuta desde la raíz del proyecto, en PowerShell:

```powershell
./scripts/configure-docker.ps1
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker build
docker compose --env-file .env.docker up -d --wait
docker compose --env-file .env.docker ps
```

El script crea APP_KEY y dos contraseñas aleatorias en .env.docker, sin mostrarlas. Si el archivo
ya existe lo conserva. No toca backend/.env ni lee credenciales de XAMPP. No compartas el archivo.
Para verlo o editarlo usa tu editor local; no pegues su contenido en salidas de diagnóstico.
`config --quiet` valida sin volcar las variables privadas. `docker compose config` sin esa opción
puede mostrarlas. La imagen no recibe estas claves durante el build.

El primer inicio espera el healthcheck de MariaDB. `/up` comprueba que Laravel arranca;
no demuestra por sí solo que la base tenga tablas. Este orden sigue la
[documentación de dependencias saludables](https://docs.docker.com/compose/how-tos/startup-order/).

Antes de migrar, comprueba la base de este contenedor:

```powershell
docker compose --env-file .env.docker exec -u www-data app php artisan db:show
docker compose --env-file .env.docker exec -u www-data app php artisan migrate:status
docker compose --env-file .env.docker exec -u www-data app php artisan migrate --pretend
```

En el primer arranque la base está vacía y aún no existe migrations. Si reutilizas un volumen,
revisa las tablas y confirma que pertenecen al portal antes de continuar. Solo después:

```powershell
docker compose --env-file .env.docker exec -u www-data app php artisan migrate --force
Invoke-RestMethod http://localhost:18080/api/health
```

Abre [el portal Docker](http://localhost:18080). React y /api usan este mismo origen;
Vite y su proxy no se ejecutan en la imagen. Usa localhost aquí y 127.0.0.1 para XAMPP,
para separar también las cookies XSRF. SESSION_COOKIE tiene un nombre distinto.
La imagen se reconstruye cuando cambias código: `build` y después `up -d --wait`.
La opción XAMPP conserva su recarga con Vite y los comandos originales del README.

Para datos ficticios, define DEMO_PASSWORD de al menos 12 caracteres solo en .env.docker
con el editor privado. Luego ejecuta el seeder existente:

```powershell
docker compose --env-file .env.docker run --rm --no-deps app php artisan db:seed --force
```

Compose usa APP_ENV=local para permitir ese seeder, con APP_DEBUG=false. La imagen por defecto
usa production y el seeder rechaza ese entorno. No se ejecutan semillas automáticamente.
Las cuentas son agencia@example.test, aurora@example.test y nube@example.test;
la contraseña es la que definiste en privado. Cambiar DEMO_PASSWORD no cambia cuentas ya creadas.
En la comprobación de este paso se prepararon esos datos en Docker con una clave privada aleatoria.

## Persistencia, puertos y administración

`database_data` se materializa como `portal-campanas-docker_database_data` en Docker.
Solo ese volumen se monta en /var/lib/mysql; no hay bind mount a XAMPP ni a tus bases existentes.
Puedes detener o recrear los servicios conservando los datos:

```powershell
docker compose --env-file .env.docker stop
docker compose --env-file .env.docker up -d --wait
docker compose --env-file .env.docker down
docker compose --env-file .env.docker up -d --wait
```

No añadas `--volumes`/`-v` a down si quieres conservar la base. Un volumen no sustituye un respaldo.
Conserva también .env.docker: una APP_KEY nueva haría ilegibles los secretos 2FA existentes.
Las variables MARIADB_* inicializan una base vacía; editarlas después no cambia usuarios/contraseñas
ya guardados en el volumen. Un access denied requiere revisar ambos, sin borrar el volumen.

La base no publica ningún puerto del host. Para administración puntual, entra desde su contenedor
y deja que el cliente pida la contraseña en privado:

```powershell
docker compose --env-file .env.docker exec database mariadb -u campanas_docker -p portal_campanas
```

No se necesita agregar una regla ports para MySQL ni abrir 3306. APP_PORT=18080 solo afecta al
puerto HTTP del host; Apache usa 8080 internamente. Si Windows lo reserva o está ocupado,
cambia APP_PORT en .env.docker y vuelve a ejecutar up. Aquí 8080 estaba reservado por Windows;
18080 se comprobó disponible. XAMPP sigue usando su 3306 sin conflicto.

SESSION_DRIVER=database y CACHE_STORE=database conservan sesiones y límites de intentos
al recrear app. También permiten compartir la prevención de reutilización TOTP de Fortify
entre instancias que usan la misma base. No hay un volumen compartido de código ni HMR en Compose.

## Cómo queda la imagen de producción

Dockerfile construye React con Node 24 y npm ci. Instala las dependencias de Laravel sin paquetes
de desarrollo en PHP 8.3, con pdo_mysql y las extensiones requeridas por las dependencias.
El build probado resolvió PHP 8.3.37. La imagen final incluye Apache, Laravel/vendor y dist en public.
Node, Composer, tests, bases locales y archivos .env no se copian a la etapa final.
Las etiquetas PHP/Node/Composer siguen su serie para recibir parches; el motor MariaDB sí tiene
versión completa fija. Para reproducibilidad binaria futura también se pueden fijar digests.
La separación en etapas sigue el mecanismo de [Docker multistage](https://docs.docker.com/build/building/multi-stage/).

Apache sirve index.html y assets directamente; /api y /sanctum pasan a public/index.php
por el .htaccess existente. No hay un servidor Vite de producción ni URLs de backend en React.
La navegación HTML sin extensión usa index.html como fallback; /api, /sanctum y assets no se
capturan. La interfaz mantiene selección/filtros en estado React, sin router de URLs de detalle.
El DocumentRoot es public, nunca la raíz de Laravel, como exige su
[guía de despliegue](https://laravel.com/php/docs/12.x/deployment).

El entrypoint valida variables, escribe el Listen con PORT, genera config:cache con las variables
de ejecución y arranca Apache mediante exec. No genera APP_KEY. Por defecto no migra;
RUN_MIGRATIONS_ON_START=true habilita migraciones pendientes antes de Apache para una sola
instancia sin pre-deploy. No se ejecutan seeders al arrancar.
Solo storage y bootstrap/cache necesitan escritura de www-data. El maestro Apache arranca con
el usuario predeterminado de la imagen oficial; los procesos HTTP usan www-data.
OPcache asume una imagen inmutable: para cambios reconstruye y recrea el contenedor.

## Preparación para Render y base externa

Estas son instrucciones para un despliegue posterior autorizado, no una solicitud de crear servicios.
Render ejecutaría el Dockerfile de la raíz con contexto de build en la raíz; Compose no se despliega
automáticamente allí. `database` es un nombre exclusivo de Compose y no funcionará como DB_HOST
de un proveedor externo. Consulta [Docker en Render](https://render.com/docs/docker).

En el futuro se necesitaría una instancia externa mantenida de MySQL o MariaDB, una base dedicada
y un usuario limitado a ella. Elige una versión compatible con las migraciones ya probadas,
preferentemente MariaDB 10.11.20 o un parche posterior revisado de esa serie. Confirma sus tablas,
respaldo, DNS, puerto y TLS antes de migrar; no reutilices una base con datos ajenos.
No se copian automáticamente datos de XAMPP o del volumen Docker.

Usa .env.production.example como referencia para configurar las variables privadas del servicio,
sin subir un .env a Git ni reemplazar el .env local. Valores principales:

| Variable | Valor que se configuraría |
| --- | --- |
| APP_ENV / APP_DEBUG | production / false |
| APP_KEY | Clave privada estable de esa instalación; no generar en cada deploy |
| APP_URL | https://dominio-real-del-portal |
| PORT | El proporcionado por Render; por defecto 10000, escuchando 0.0.0.0 |
| DB_CONNECTION | mysql, también para la instancia MariaDB compatible |
| DB_HOST / DB_PORT | DNS y puerto confirmados por el proveedor, sin suponer 3306 |
| DB_DATABASE / DB_USERNAME / DB_PASSWORD | Base exclusiva y credenciales del proveedor, privadas |
| DB_URL | Dejar sin definir o vacío; no permitir que una URL anterior sustituya DB_* |
| MYSQL_ATTR_SSL_CA | Ruta del CA del proveedor, por ejemplo /etc/secrets/database-ca.pem |
| SESSION_DRIVER / CACHE_STORE | database / database |
| SESSION_SECURE_COOKIE / SESSION_SAME_SITE | true / lax |
| SANCTUM_STATEFUL_DOMAINS | Dominio real sin https:// ni ruta; añadir puerto solo si procede |
| TRUSTED_PROXIES | * exclusivamente detrás del proxy controlado de Render; vacío en local |

Render requiere escuchar [0.0.0.0 y PORT](https://render.com/docs/web-services#port-binding).
Su borde proporciona [HTTPS y certificados](https://render.com/docs/tls). Nuestro TrustProxies
usa la configuración de Laravel para reconocer el HTTPS reenviado. No se debe activar * en un
servidor que permita tráfico directo de clientes al backend, pues podrían falsificar esas cabeceras.
La configuración local no confía en cabeceras reenviadas. No se desactiva CSRF ni se amplía CORS.

Para la base externa, carga el CA proporcionado como Secret File y usa su ruta. La configuración
mysql existente en backend/config/database.php lee MYSQL_ATTR_SSL_CA en sus opciones PDO.
No desactives la validación del certificado. Comprueba también que la conexión negoció TLS con
`SHOW SESSION STATUS LIKE 'Ssl_cipher'`; el valor debe ser no vacío. Una conexión exitosa sin
esa comprobación no demuestra el cifrado requerido. Revisa las opciones de
[PDO MySQL](https://www.php.net/manual/en/ref.pdo-mysql.php).
Render permite [variables privadas y Secret Files](https://render.com/docs/configure-environment-variables#secret-files).

Si el proveedor filtra por IP, autoriza únicamente los rangos de salida que indique el servicio
de Render para su región; no abras el acceso a todo Internet. Esos rangos pueden ser compartidos:
no sustituyen TLS ni credenciales. Se consultan en Connect → Outbound según la
[documentación de Render](https://render.com/docs/outbound-ip-addresses).

## Migraciones de producción y comprobación posterior

La imagen se construye sin conectarse a DB ni ejecutar migraciones. Una vez configuradas variables
y acceso a la base, desde una ejecución de esa misma imagen en el entorno de despliegue:

```sh
php artisan db:show
php artisan migrate:status
php artisan migrate --pretend --force
php artisan migrate --force --no-interaction
```

Confirma la base dedicada y el respaldo antes del último comando. migrate aplica solo pendientes;
no se utilizan fresh, reset ni seeds de demostración en producción. Revisa cambios compatibles
con la versión anterior durante un despliegue gradual; no ejecutes migraciones simultáneamente.

La opción recomendada es Pre-Deploy Command `php artisan migrate --force --no-interaction`.
Según la [documentación actual](https://render.com/docs/deploys#pre-deploy-command), está disponible
en servicios web privados/públicos y workers de pago; corre en una instancia separada y no ve un
disco persistente adjunto. Por eso estas sesiones/caché están en DB y no se depende de ese disco
para migrar. Si el plan elegido no ofrece pre-deploy, habrá que usar una ejecución controlada
de esta imagen con acceso a la base antes de habilitar tráfico, o el arranque de una única
instancia con RUN_MIGRATIONS_ON_START=true. Los comandos y límites están en
[Despliegue en Render](DESPLIEGUE_RENDER.md#4-aplicar-solo-las-migraciones-pendientes).

Docker Command se deja por defecto para ejecutar el entrypoint/CMD preparado. Health Check Path
sería /up para disponibilidad del proceso. Después de las migraciones comprueba /api/health
y la conexión/TLS por separado, login con cookies Secure/CSRF y los permisos de ambos roles.
No captures el QR ni códigos al comprobar Fortify. Un redeploy debe conservar APP_KEY y la DB.

## Resultado y límites

Build real correcto; Compose saludable, MariaDB 10.11.20:3306 alcanzada mediante database y sin
puerto de base publicado. Se aplicaron migraciones normales a la base vacía y se cargaron datos
ficticios únicamente allí. React, bundle JS y /api/health respondieron 200 en el mismo origen.
Se comprobó HTTP real: CSRF sin token 419, login 200, logout 204, invitado 401 y campaña ajena 403.
Aurora recibió solo una campaña; Agencia recibió tres.

Después de down y up se conservaron 3 usuarios, 3 campañas y 5 eventos del volumen.
También se probó una instancia temporal con PORT=10000 y proxy HTTPS simulado: /up=200 y cookies Secure.
Esa instancia temporal se eliminó. Compose queda iniciado en localhost:18080 para revisarlo.
XAMPP siguió en MariaDB 10.4.32:3306 con sus 3 usuarios, 3 campañas y 5 eventos sin modificar.
Pasaron 39 pruebas/335 aserciones en la base exclusiva de pruebas, lint/build y formato PHP.

Pendientes: proveedor externo, TLS real entre Render y DB, dominio HTTPS real, restauración de respaldos,
prueba con un teléfono y revisión de imágenes antes de publicar. No se ejecutó una auditoría completa
de paquetes del sistema de la imagen. No hay volúmenes para adjuntos ni workers: el portal actual
no tiene carga de archivos ni trabajos en segundo plano. El volumen no es una copia de seguridad.

Pregunta de entrevista: ¿por qué DB_HOST es database en Compose y 127.0.0.1 en XAMPP?
Respuesta: cada contenedor tiene su propia red local. database es el DNS del servicio de MariaDB;
127.0.0.1 desde app apuntaría a app. En producción se utiliza el DNS de la base externa.
