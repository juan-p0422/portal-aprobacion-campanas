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
| Demo Render Free | Un dominio HTTPS de Render, Apache escucha PORT | 127.0.0.1:3306 dentro del mismo contenedor | Variables privadas y datos efímeros, sin base externa |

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

## Dos etapas de imagen y el plan actual de Render

El Dockerfile conserva production para Compose: PHP/Apache, pdo_mysql, Laravel sin dev y React
compilado en public. compose.yaml y compose.render-test.yaml seleccionan esa etapa expresamente;
continúan conectándose al servicio database de su propia red y volumen, sin publicar DB.

La última etapa render-demo es ahora el resultado de docker build sin --target. Añade MariaDB
10.11 de Debian, configuración pequeña de buffers/workers y un arranque que inicializa, espera,
migra y siembra únicamente una base vacía. Sirve React y Laravel junto a MariaDB en un solo
contenedor, sin Compose. Mantiene la reescritura HTML de /campanas y las peticiones relativas /api.

El plan vigente está en [DESPLIEGUE_RENDER.md](DESPLIEGUE_RENDER.md): **un Web Service Free**,
sin base externa ni disco persistente. Al recrear la instancia se pierden los datos y el alta de
2FA; solo se reconstruye la demo ficticia. No es un almacenamiento productivo persistente.

Para ensayarlo sin tocar este Compose ni XAMPP:

```powershell
./scripts/configure-embedded-demo.ps1
docker build -t portal-campanas:free-demo .
./scripts/test-embedded-demo.ps1
```

El Compose original conserva MariaDB 10.11.20 y su volumen. La imagen demo probada instaló
MariaDB 10.11.19 de Bookworm: ambas pertenecen a la serie compatible 10.11 y usan PDO mysql.
La etiqueta de la base Compose sigue fija; el paquete Debian recibe los parches de su repositorio.
No se copiaron archivos de datos entre las instancias ni se modificó backend/.env de XAMPP.

Health check de la demo: /api/ready, 200 si SELECT 1 funciona y 503 si falla, sin metadatos privados.
APP_KEY y contraseñas se aportan en ejecución. No hay pre-deploy porque MariaDB se inicia en el
mismo contenedor; no hay fresh/reset ni rutas migradoras. El seeder local no se usa en esa etapa.

Pregunta de entrevista: ¿por qué 127.0.0.1 funciona en la demo y no en el Compose de dos servicios?
Respuesta: la demo ejecuta PHP y MariaDB en el mismo contenedor; Compose los separa y necesita
el DNS database. XAMPP usa otro proceso local y su propio .env, sin compartir datos con Docker.
