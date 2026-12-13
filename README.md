# Portal de Aprobación de Campañas

Aplicación de portafolio para revisar campañas entre una Agencia y sus Clientes. La Agencia crea,
edita y envía; el Cliente asignado aprueba o solicita cambios con comentario. Laravel valida
permisos y transiciones, y guarda cada cambio de estado junto con su historial en una transacción.

Stack: React con JavaScript y Vite, API REST Laravel, autenticación SPA con Sanctum/Fortify
y MySQL/MariaDB. La cuenta de Agencia puede activar 2FA con una app autenticadora y recuperación.
Entorno actual: Windows con XAMPP y MariaDB 10.4.32, confirmado con SELECT VERSION().
Repositorio público: [portal-aprobacion-campanas](https://github.com/juan-p0422/portal-aprobacion-campanas).
**Demo:** [Portal de Aprobación de Campañas](https://portal-aprobacion-campanas-demo.onrender.com).
Versión de aplicación desplegada: 4f425e2, en un único Web Service Docker Free con MariaDB interna.
Las cuentas ficticias requieren contraseñas privadas; no hay credenciales públicas de acceso.
La instancia puede tardar en despertar y pierde cambios/sesiones/alta de 2FA al recrearse.
El [plan por etapas](docs/PLAN_DEL_PROYECTO.md) y [despliegue](docs/DESPLIEGUE_RENDER.md) registran pruebas y pendientes.

## Inicio rápido con MySQL de XAMPP

Estos pasos usan Windows y conservan los archivos .env existentes. Para una instalación nueva,
crea primero una base dedicada portal_campanas y un usuario limitado a ella siguiendo
«Iniciar la base de XAMPP» de este README. No reutilices una base con tablas ajenas.

1. Inicia el módulo **MySQL** en XAMPP. Esta instalación reporta MariaDB 10.4.32 en 3306.
2. Prepara Laravel desde la raíz, con PHP/Composer disponibles:

```powershell
cd backend
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
```

Configura en backend/.env: DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=3306,
DB_DATABASE=portal_campanas y las credenciales privadas de esa base. php -m debe mostrar pdo_mysql.
Genera APP_KEY con php artisan key:generate solo si está vacía en una instalación nueva;
conserva una clave existente porque protege los datos 2FA cifrados. Después:

```powershell
php artisan config:clear
php artisan db:show
php artisan migrate:status
# Tras confirmar el destino y revisar las migraciones pendientes:
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

3. En otra terminal, desde la raíz, inicia React:

```powershell
cd frontend
npm ci
if (!(Test-Path .env)) { Copy-Item .env.example .env }
npm run dev
```

Abre http://127.0.0.1:5173. Vite reenvía /api y /sanctum a Laravel en 8000;
no hay que cambiar URLs de componentes. GET /api/health debe responder con conexión correcta.
Para los detalles de diagnóstico y de creación de base/usuario, consulta las secciones siguientes.

## Probar Agencia → Cliente → Agencia → Cliente

Solo en local, define DEMO_PASSWORD de al menos 12 caracteres en backend/.env y ejecuta,
desde backend, php artisan config:clear y php artisan db:seed. Las cuentas ficticias son
agencia@example.test, aurora@example.test y nube@example.test. La clave es la definida en privado;
no hay una contraseña pública de acceso. El seeder no reemplaza contraseñas de cuentas ya existentes.

1. Entra como Agencia y crea «Campaña de demostración» para Cliente Aurora. Se guarda como Borrador.
2. Envía a revisión. Aparece el evento de envío y deja de permitirse la edición.
3. Cierra sesión y entra como Aurora. Abre la campaña y solicita cambios con «Ajustar el titular».
4. Vuelve como Agencia, filtra Cambios solicitados, edita y reenvía.
5. Vuelve como Aurora y aprueba. Queda Aprobada/cerrada y el historial muestra el recorrido.
6. Entra como Nube: no debe listar ni poder consultar la campaña de Aurora.

Si la Agencia ya confirmó 2FA, cada nuevo login solicita código de app o recuperación de un uso.
Para activarlo usa Seguridad de la agencia y confirma contraseña/código en privado.
No compartas pantalla del QR, códigos de recuperación ni peticiones que contengan credenciales.
La [guía del código](docs/GUIA_DEL_CODIGO.md) explica los permisos, las cinco trazas y la demo de tres minutos.

## Estado actual y pendientes

Están implementados login/logout, 2FA activable de Agencia, permisos de ambos roles, listado con
filtro/paginación, alta/edición, revisión, cambios, reenvío, aprobación e historial transaccional.
Docker Compose es una segunda opción local, documentada en [Docker y Render](docs/DOCKER_Y_RENDER.md).

La demo Free está desplegada y se comprobó por HTTPS público el login y el flujo de campañas.
La demo reúne React, Laravel y MariaDB en un contenedor efímero: recrearlo pierde cambios y 2FA. También falta validar el autenticador en un teléfono real y automatizar
la prueba E2E del navegador. No hay adjuntos, notificaciones ni autoguardado en esta versión.
La preparación del commit no publica el proyecto ni crea servicios externos.

## Requisitos y compatibilidad

- Node.js 24 LTS y npm; entorno verificado: Node 24.19.0 y npm 11.17.0.
- React 19.3.1 y Vite 8.4.2, fijados en frontend/package-lock.json.
- PHP 8.2 y Composer 2; Laravel 12.77.0, Sanctum 4.5.0 y Fortify 1.45.0 fijados en backend/composer.lock.
- Extensiones de Laravel y pdo_mysql. XAMPP ya incluye pdo_mysql habilitada.
- XAMPP en C:/xampp; su módulo «MySQL» usa MariaDB 10.4.32 en esta instalación.
- PowerShell y Git.

Laravel 12 admite MariaDB 10.3+ y MySQL 5.7+. Para esta instancia se usa
DB_CONNECTION=mysql, puerto 3306, utf8mb4 y utf8mb4_unicode_ci.
El controlador MySQL de PDO también permite conectar con esta instancia MariaDB de XAMPP.
Ambas conexiones ya existen en config/database.php; el endpoint usa la seleccionada.

MariaDB 10.4 terminó su mantenimiento en junio de 2024. Sirve para este entorno local;
queda pendiente actualizar a una versión mantenida antes del despliegue.
Laravel 12 recibe correcciones de seguridad hasta el 24 de febrero de 2027;
también habrá que revisar PHP y Laravel antes de publicar.

## Iniciar la base de XAMPP

En XAMPP Control Panel inicia el módulo «MySQL» si no está activo. No necesitas Apache para
php artisan serve ni para Vite. Comprueba el motor y el puerto desde PowerShell:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' --version
& 'C:\xampp\mysql\bin\mysql.exe' -h 127.0.0.1 -P 3306 -u campanas_app -p -e "SELECT VERSION(), @@port, DATABASE();" portal_campanas
```

La opción -p pide la contraseña en privado. No la escribas como argumento del comando.
La configuración actual usa la base dedicada portal_campanas y el usuario campanas_app.
La clave aleatoria está solo en backend/.env; completa DB_PASSWORD en privado; .env.example lo deja vacío.
El .env anterior se conservó en backend/.env.before-portal, también ignorado por Git.

Para una instalación nueva, entra con un administrador local usando el cliente mysql.
Antes de crear, revisa si ya existen la base o el usuario:

```sql
SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = 'portal_campanas';
SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'portal_campanas';
SELECT User, Host FROM mysql.user WHERE User = 'campanas_app';
```

Solo si ambos no existen, crea la base y el usuario. Reemplaza la clave ficticia por una
propia dentro de tu sesión local; no guardes el SQL con la clave en el repositorio:

```sql
CREATE DATABASE portal_campanas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'campanas_app'@'127.0.0.1' IDENTIFIED BY 'REEMPLAZAR_POR_CLAVE_LOCAL';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES
ON portal_campanas.* TO 'campanas_app'@'127.0.0.1';
```

Este usuario no es administrador. Se le concedieron permisos sobre la base del portal.
Si ya existe alguno, revisa su configuración antes de actuar; no lo borres ni cambies su clave
automáticamente. Si portal_campanas contiene tablas o datos ajenos, detente y aclara su contenido.
La aplicación se conecta por TCP a 127.0.0.1. La base anterior campanas se conserva sin cambios.
No se cambió la cuenta root de XAMPP.

## Preparar y arrancar Laravel

Desde la raíz del repositorio:

```powershell
cd backend
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
# En una instalación nueva, configura DB_* con tu base y usuario locales.
# Si APP_KEY está vacía, ejecuta: php artisan key:generate
```

Conserva la APP_KEY ya existente en este proyecto. En una instalación nueva, genera
la clave solo si está vacía. No compartas su valor.

```powershell
where.exe php
php --ini
php -m
php artisan config:clear
php artisan migrate:status
php artisan serve --host=127.0.0.1 --port=8000
```

php -m debe incluir pdo_mysql.
En una base nueva, migrate:status puede indicar que aún no existe la tabla de migraciones.
Revisa que apuntas a la base correcta y ejecuta php artisan migrate para aplicar solo las pendientes.
Sobre bases con datos, revisa las migraciones y respalda antes de aplicarlas.
Nunca uses migrate:fresh ni migrate:reset sobre bases existentes.

En el paso 1 se migró portal_campanas vacía; en el paso 2 se aplicaron solo las nuevas pendientes.
Las migraciones crean usuarios, roles, campañas, historial, sesiones, caché, trabajos y la tabla estándar de Sanctum.
El health no depende de esas tablas. Usa los comandos separados de este README;
composer dev pertenece al esqueleto y no inicia nuestro frontend separado.

## Preparar y arrancar React

En otra terminal, desde la raíz:

```powershell
cd frontend
npm ci
if (!(Test-Path .env)) { Copy-Item .env.example .env }
npm run dev
```

Abre http://127.0.0.1:5173. La pantalla muestra carga y después éxito o error.
«Volver a comprobar» recarga la página.
API_PROXY_TARGET en frontend/.env apunta por defecto a http://127.0.0.1:8000;
reinicia Vite si cambias ese destino. App.jsx siempre hace fetch('/api/health').
No pongas secretos en variables VITE_: llegan al JavaScript público.

## Comprobar Laravel sin usar el endpoint

Desde backend, después de editar .env, limpia la configuración y ejecuta una consulta directa:

```powershell
php artisan config:clear
php artisan tinker --execute='dump(config("database.default")); dump(DB::connection()->getDriverName()); dump(DB::selectOne("SELECT DATABASE() AS db, VERSION() AS version, @@port AS port"));'
```

Debe mostrar mysql dos veces, db=portal_campanas, version=10.4.32-MariaDB y port=3306.
Esta consulta usa Laravel y las credenciales locales, sin llamar a /api/health ni mostrar claves.
config/database.php lee DB_CONNECTION y las variables DB_* de backend/.env.
DB_URL, si se define, puede sustituir valores individuales: no lo configures para otra base.

Antes de migrar, revisa los archivos de database/migrations y el destino anterior.
No hay SQL específico de PostgreSQL en las tres migraciones revisadas; usan Schema y Blueprint.
Puedes revisar el SQL con php artisan migrate --pretend y aplicar solo las pendientes con
php artisan migrate. En una base nueva, --pretend puede preparar la tabla migrations;
no lo consideres una operación de solo lectura sobre cualquier base del usuario.
Confirma después con php artisan migrate:status. No ejecutes fresh, reset ni rollback.

## Ejemplo reproducible: seguir la conexión

Con MariaDB, Laravel y Vite activos:

```powershell
Invoke-RestMethod http://127.0.0.1:8000/api/health
Invoke-RestMethod http://127.0.0.1:5173/api/health
```

Ambas deben devolver HTTP 200 y el mismo JSON:

```json
{"status":"ok","database":"connected","message":"Laravel y la base de datos están conectados."}
```

En Network del navegador, /api/health apunta al puerto 5173. Vite lo reenvía a Laravel
en 8000, que ejecuta SELECT 1 en la conexión configurada.
Para observar carga, limita la velocidad en Network y recarga.
Para reproducir error sin tocar la base, detén Laravel con Ctrl+C y vuelve a comprobar.
Si Laravel funciona pero la conexión a la base falla, devuelve HTTP 503:

```json
{"status":"error","database":"unavailable","message":"No se pudo conectar con la base de datos."}
```

No devuelve excepciones SQL ni claves. /up es la ruta de salud generada de Laravel;
usa /api/health para comprobar también la base.
Si cambias backend/.env, ejecuta php artisan config:clear y reinicia Laravel.

## Comprobaciones y secretos

En frontend ejecuta npm run lint y npm run build.
En backend prepara primero la base exclusiva de pruebas indicada más abajo y ejecuta:

```powershell
php artisan test
php vendor/bin/pint --test app/Http/Controllers/HealthController.php tests/Feature/HealthTest.php config/database.php
php artisan route:list --path=api
```

Los dos HealthTest simulan la consulta: prueban el contrato 200/503 y que no se filtren
detalles de la excepción. La comprobación HTTP contra MariaDB es una prueba independiente.

Desde la raíz:

```powershell
git check-ignore backend/.env backend/.env.before-portal backend/.env.before-mariadb frontend/.env
git status --short --untracked-files=all
```

Los .env, su copia anterior y dependencias están ignorados.
Los .env.example y los dos lockfiles se pueden versionar.

## Resultado y limitaciones

portal_campanas se creó después de confirmar que no existía. Se reutilizaron las credenciales válidas
de campanas_app, conservando su clave privada, APP_KEY y la base anterior campanas.
Las tres migraciones originales se aplicaron con migrate normal. No se borraron bases,
tablas, datos ni archivos del usuario. Los resultados de pruebas están en la guía del código.

Están implementados conectividad, sesión SPA, roles, API, formularios, 2FA y Docker. El despliegue externo queda pendiente.
SELECT 1 no comprueba permisos de escritura ni todas las tablas.
El usuario local tiene permisos para crear y alterar tablas; en producción se revisará
la separación entre credenciales de migración y de aplicación.
El proxy solo funciona en desarrollo: el build no lo incluye.
Docker y la preparación local para Render están implementados. La creación de servicios y el
despliegue externo siguen pendientes de autorización.

Pregunta: ¿por qué DB::select('SELECT 1') permite cambiar entre MySQL y MariaDB?
Respuesta: usa la conexión por defecto de Laravel, elegida por DB_CONNECTION; el
controlador no necesita conocer el host ni las credenciales.

Consulta la [guía del código](docs/GUIA_DEL_CODIGO.md) y el [plan](docs/PLAN_DEL_PROYECTO.md).

## Fuentes oficiales

- [Laravel: conexiones y motores compatibles](https://laravel.com/docs/12.x/database)
- [Laravel: migraciones y revisión con --pretend](https://laravel.com/docs/12.x/migrations)
- [XAMPP Windows: MariaDB y panel de control](https://www.apachefriends.org/faq_windows.html)
- [MariaDB 10.4.32 y fin de mantenimiento](https://mariadb.com/docs/release-notes/community-server/old-releases/10.4/10.4.32)
- [Vite: proxy de desarrollo](https://vite.dev/config/server-options#server-proxy)
- [Sanctum: autenticación SPA](https://laravel.com/php/docs/12.x/sanctum)
- [Laravel: sesión y logout](https://laravel.com/php/docs/12.x/authentication)
- [Laravel: políticas](https://laravel.com/php/docs/12.x/authorization)

## Diagnóstico de conexión en Windows

| Mensaje | Qué revisar |
| --- | --- |
| could not find driver | Ejecuta where.exe php y php -m en la misma terminal que arranca Laravel. Debe usarse C:/xampp/php/php.exe y aparecer pdo_mysql. Con php --ini identifica el php.ini correcto; habilita extension=pdo_mysql si falta y reinicia el proceso PHP. mysqli por sí sola no basta. |
| connection refused | Confirma que «MySQL» está activo en XAMPP, que DB_HOST=127.0.0.1 y que DB_PORT coincide con el puerto real. En este equipo se confirmó 3306 con SELECT @@port y el puerto en escucha. No cambies credenciales para resolver un servicio detenido. |
| access denied | Revisa DB_USERNAME, DB_PASSWORD y que exista la cuenta para el host usado. campanas_app debe poder acceder a portal_campanas; prueba con mysql.exe -h 127.0.0.1 -P 3306 -u campanas_app -p portal_campanas. Conserva la contraseña fuera del chat y de Git. |

Después de cualquier cambio de backend/.env ejecuta php artisan config:clear y repite
la consulta independiente antes de probar la pantalla. No imprimas toda la configuración
de base de datos: contiene credenciales. APP_KEY y DB_PASSWORD deben seguir en el .env local.

Si trabajas desde otro equipo, estos mismos comandos permiten repetir las comprobaciones.
En esta revisión sí se pudo inspeccionar XAMPP local: PHP, PDO, motor, puerto, conexión,
migraciones y HTTP quedaron comprobados; no dependen de una suposición sobre un entorno remoto.


## Paso 2: sesión SPA, datos y permisos

La conexión a XAMPP se confirmó antes de implementar este paso. Se añadieron solo migraciones
pendientes sobre portal_campanas, sin fresh/reset ni borrado de datos existentes.

Configura DEMO_PASSWORD en backend/.env con una clave privada de al menos 12 caracteres.
En este equipo ya se generó y guardó una clave aleatoria local. SANCTUM_STATEFUL_DOMAINS
debe contener 127.0.0.1:5173,127.0.0.1:8000. Conserva SESSION_DRIVER=file.
Para otra instalación, copia solo las variables nuevas del ejemplo; no sobrescribas tu .env.

Desde backend:

```powershell
composer install
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8000
```

El seeder se limita a entornos local/testing. Usa firstOrCreate y una transacción:
no reemplaza contraseñas ni roles de cuentas existentes. Repetirlo no duplica estos datos.
Cambiar DEMO_PASSWORD después no cambia la clave de una cuenta ya creada.

| Cuenta ficticia | Rol | Campañas visibles |
| --- | --- | --- |
| agencia@example.test | Agencia Horizonte | Las tres que creó, incluido el borrador |
| aurora@example.test | Cliente Aurora | Lanzamiento Aurora, enviada |
| nube@example.test | Cliente Nube | Temporada Nube, enviada |

Las tres cuentas nuevas usan la clave privada DEMO_PASSWORD del .env local.
No está en esta documentación ni debe guardarse en Git.

Ejemplo reproducible: inicia Vite con npm run dev, abre http://127.0.0.1:5173,
inicia sesión con Aurora y la clave local, y abre Lanzamiento Aurora para ver su historial.
No deben aparecer Temporada Nube ni Borrador Aurora. Cierra sesión y entra con Nube:
debe ver únicamente Temporada Nube. La Agencia puede consultar las tres.
En Network puedes repetir GET /api/campaigns/{id} con un id de otro cliente: devuelve 403.
Una petición sin sesión devuelve 401.

| Ruta | Función |
| --- | --- |
| GET /sanctum/csrf-cookie | Inicializar cookies y token CSRF |
| POST /api/login | Autenticar email/password y regenerar sesión |
| GET /api/user | Consultar usuario autenticado |
| POST /api/logout | Invalidar sesión y regenerar token CSRF |
| GET /api/campaigns | Listado filtrado y paginado, diez por página |
| GET /api/campaigns/{campaign} | Detalle con política e historial autorizado |

React envía credentials: include. Antes del login solicita /sanctum/csrf-cookie
y en POST envía la cookie XSRF-TOKEN decodificada en X-XSRF-TOKEN.
El navegador conserva la cookie de sesión HttpOnly; la contraseña no va a localStorage.
Vite reenvía tanto /api como /sanctum. Usa siempre 127.0.0.1, sin mezclarlo con localhost.
La configuración y comprobaciones siguen la documentación oficial de Sanctum 4 / Laravel 12.

Login/logout están en rutas web con sesión y CSRF. Las rutas de consulta usan auth:sanctum
y statefulApi. Sin token CSRF el login devuelve 419; sin sesión las consultas devuelven 401.
El login tiene un límite sencillo de cinco peticiones por minuto por IP (429 al excederlo).
Si se pierde la sesión, vuelve a iniciar sesión; la recuperación automática de la pantalla
tras una expiración queda como mejora. En HTTPS de producción se configurarán cookies Secure.

## Pruebas con base exclusiva

La suite que usa RefreshDatabase puede recrear tablas únicamente en portal_campanas_testing.
Esta base está separada de portal_campanas y la cuenta portal_tests solo tiene permisos
sobre la de pruebas. tests/TestCase.php valida entorno, conexión, host, puerto, nombre,
usuario y el resultado real de DATABASE()/CURRENT_USER() antes de inicializar RefreshDatabase.
Se comprobó que rechaza el entorno local. No cambies esos controles para reutilizar otra base.

En este equipo la base, cuenta y backend/.env.testing ya están preparados.
Para otra máquina, revisa antes que el nombre elegido no contenga datos del usuario.
Solo si no existe, crea con un administrador una base y cuenta exclusivas:

```sql
CREATE DATABASE portal_campanas_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'portal_tests'@'127.0.0.1' IDENTIFIED BY 'REEMPLAZAR_POR_CLAVE_SOLO_DE_PRUEBAS';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, DROP
ON portal_campanas_testing.* TO 'portal_tests'@'127.0.0.1';
```

No concedas esos permisos sobre portal_campanas ni sobre *.*.
Si ya existe, confirma que sea la base descartable de este proyecto antes de usarla.
No uses las credenciales de la aplicación para pruebas destructivas.

Desde backend, para preparar otra máquina:

```powershell
if (!(Test-Path .env.testing)) { Copy-Item .env.testing.example .env.testing }
# Completa DB_PASSWORD privadamente en .env.testing.
php artisan key:generate --env=testing
php artisan config:clear
php artisan test
```

La clave de APP_KEY anterior es exclusiva de testing; no se debe cambiar la de la aplicación.
phpunit.xml fija los valores permitidos y deja vacía DB_URL para impedir desvíos por esa variable.
Los archivos .env.testing y .env siguen ignorados; .env.testing.example es versionable.

Resultado del paso 2: 17 pruebas y 90 aserciones, Pint, composer validate, lint y build correctos.
Por HTTP real: las tres cuentas inician sesión y consultan su usuario; listan 3/1/1 campañas;
los clientes reciben 403 en detalles no permitidos; logout devuelve 204 y después /api/user da 401.
Login sin CSRF devuelve 419. La base local conserva sus tres usuarios, tres campañas y cinco eventos.
La pantalla de acceso y el error por credenciales inválidas se inspeccionaron en el navegador.
El usuario confirmó visualmente el login, listado y detalle como Aurora con su clave local;
el flujo autenticado de las tres cuentas también se comprobó por HTTP con cookies reales.

El paso 2 preparó las políticas; el paso 3 incorpora los endpoints de escritura descritos más abajo.
El paso 4 añade formularios y acciones por rol/estado, conservando el listado y el detalle.
Las claves foráneas comprueban existencia, no que un usuario tenga rol Cliente o Agencia;
la validación de creación/edición del paso 3 comprueba que client_id pertenezca a un Cliente.
El historial se muestra y está relacionado; los futuros cambios de estado escribirán sus eventos.

Pregunta: ¿por qué filtrar el listado y además autorizar el detalle?
Respuesta: el filtro evita listar filas ajenas; la política impide saltarse ese filtro
escribiendo directamente la URL con otro id.


## Paso 3: API de campañas y transiciones

El paso 3 implementó la API y conservó la interfaz existente. El paso 4 añadió formularios
y botones de escritura; también puedes seguir usando directamente los endpoints.
Se reutilizan Sanctum, cookies y CSRF del paso 2. Antes de POST/PATCH inicializa
/sanctum/csrf-cookie, inicia sesión y envía X-XSRF-TOKEN con credentials: include.

| Estado visible | Valor JSON |
| --- | --- |
| Borrador | draft |
| En revisión | in_review |
| Cambios solicitados | changes_requested |
| Aprobada | approved |

| Método y ruta | Quién / condición | Cuerpo JSON y respuesta |
| --- | --- | --- |
| GET /api/campaigns?page=1 | Agencia: creadas por ella; Cliente: asignadas y ya enviadas | 200, listado paginado de diez con data y total |
| GET /api/campaigns/{id} | Política de lectura, incluida asignación del Cliente | 200, campaña con Agencia, Cliente e historial |
| POST /api/campaigns | Solo Agencia | title, description, client_id; 201, campaña en draft y evento created |
| PATCH /api/campaigns/{id} | Agencia creadora; draft o changes_requested | Campos parciales title, description y client_id; 200 con detalle |
| POST /api/campaigns/{id}/submit | Agencia creadora; draft o changes_requested | Sin cuerpo; 200 en in_review y evento submitted |
| POST /api/campaigns/{id}/request-changes | Cliente asignado; in_review | comment obligatorio; 200 en changes_requested y evento changes_requested |
| POST /api/campaigns/{id}/approve | Cliente asignado; in_review | Sin cuerpo; 200 en approved y evento approved |

title admite hasta 255 caracteres, description hasta 10000 y comment hasta 5000.
No se aceptan campos agency_id, status ni submitted_at del consumidor, ni siquiera null.
El creador sale de la sesión y el estado cambia solo mediante los endpoints de acción.
client_id debe existir y tener rol client. Se puede cambiar solo antes del primer envío;
después se conserva el cliente para evitar transferir el historial de una revisión a otra cuenta.
Una edición sin cambios devuelve 200 sin agregar un evento updated.

Transiciones permitidas:

- draft → in_review.
- in_review → changes_requested o approved.
- changes_requested → in_review, después de editar si hace falta.
- approved no tiene salida: queda cerrada.

Estado incompatible devuelve 409, permiso insuficiente 403, sin sesión 401,
validación incorrecta 422, id inexistente 404 y CSRF ausente/inválido 419 en la SPA.
Una segunda aprobación devuelve 409 y conserva exactamente un evento approved.
El comentario vacío o compuesto solo por espacios no permite solicitar cambios.

Cada creación y edición efectiva guarda su evento en la misma transacción.
En las transiciones, Laravel bloquea la fila con lockForUpdate, relee su estado,
autoriza y valida antes de guardar estado y evento. Si falla el historial, se revierte el estado.
submitted_at se actualiza en cada envío/reenvío.
Los eventos nuevos incluyen from_status y to_status; los anteriores quedan con null
en esas columnas porque no se inventaron valores históricos.

## Ejemplo reproducible del flujo de API

Con Laravel y Vite activos, entra como Agencia en http://127.0.0.1:5173.
Desde la consola de desarrollo del navegador puedes usar este helper mínimo:

```javascript
async function api(path, method = 'GET', body) {
  const cookie = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='))
  const headers = { Accept: 'application/json', 'Content-Type': 'application/json' }
  if (cookie) headers['X-XSRF-TOKEN'] = decodeURIComponent(cookie.slice('XSRF-TOKEN='.length))
  const response = await fetch(path, {
    method, headers, credentials: 'include',
    ...(body ? { body: JSON.stringify(body) } : {}),
  })
  return { status: response.status, data: await response.json() }
}
```

No pegues contraseñas en la consola. El helper reutiliza la sesión que abriste en el formulario.
Obtén el id de Aurora desde el listado existente de la Agencia (client_id) o desde backend con:

```powershell
php artisan tinker --execute='dump(App\Models\User::where("email", "aurora@example.test")->value("id"));'
```

Sustituye ID_AURORA por ese número y ejecuta como Agencia:

```javascript
const nueva = await api('/api/campaigns', 'POST', {
  title: 'Ejemplo paso 3', description: 'Primera versión ficticia', client_id: ID_AURORA,
})
const id = nueva.data.id
await api('/api/campaigns/' + id, 'PATCH', { description: 'Borrador corregido' })
await api('/api/campaigns/' + id + '/submit', 'POST')
```

Conserva ese id. Cierra sesión desde la interfaz y entra como Aurora.
En la consola, usa el mismo id (si se recargó la página, vuelve a definir el helper):

```javascript
await api('/api/campaigns/' + id + '/request-changes', 'POST', {})
// 422: falta comment
await api('/api/campaigns/' + id + '/request-changes', 'POST', { comment: 'Ajustar el titular.' })
// 200: changes_requested
```

Como Agencia, ajusta title con PATCH y vuelve a ejecutar /submit.
Como Aurora, llama /approve: devuelve 200 y approved.
Repite /approve: devuelve 409; consulta el detalle y comprueba un solo evento approved.
Como Agencia, intenta PATCH de esa campaña aprobada: devuelve 409.
Como Nube, GET del detalle, /approve y /request-changes de ese id devuelven 403.
No se elimina la campaña ficticia creada en este ejemplo.

Para repetir el flujo aislado, sin añadir registros locales, desde backend:

```powershell
php artisan test --filter=CampaignWorkflowTest
```

La protección del paso 2 sigue limitando RefreshDatabase a portal_campanas_testing.
La suite completa ahora tiene 26 pruebas y 218 aserciones correctas.
También se probó que una excepción al guardar el historial revierte la aprobación.
Pint y el registro de las siete rutas de campañas pasaron.
Se aplicó solo la nueva migración de columnas de historial con migrate normal.
Los tres registros de campañas y cinco eventos locales previos se conservaron.
En el paso 3 no cambió la interfaz; el build de los cambios visuales se verificó en el paso 4.

El paso 4 incorpora los formularios de React, el 5 añade 2FA y el 6 Docker. El despliegue queda pendiente.
No hay endpoint de borrado ni de reapertura de campañas aprobadas.
No se implementó idempotencia general para repetir una creación HTTP:
repetir POST /campaigns puede crear otra campaña. La aprobación repetida sí está protegida.
El bloqueo se implementó y las pruebas verificaron la repetición secuencial;
no se ejecutó una prueba de carga con solicitudes simultáneas.

Pregunta: ¿por qué una transacción sola no evita dos aprobaciones simultáneas?
Respuesta: además de agrupar estado e historial, hay que bloquear y releer la fila;
la segunda petición encuentra approved y se rechaza antes de crear otro evento.

Fuentes: [transacciones](https://laravel.com/docs/12.x/database#database-transactions),
[bloqueo pesimista](https://laravel.com/docs/12.x/queries#pessimistic-locking)
y [validación de existencia](https://laravel.com/docs/12.x/validation#rule-exists).


## Paso 4: interfaz completa en React

Abre http://127.0.0.1:5173 con MySQL de XAMPP, Laravel y Vite activos.
Los comandos de arranque anteriores siguen vigentes. Si ya estaba abierta, recarga.
No abras frontend/index.html como archivo. Las credenciales locales no cambiaron.

- Agencia: Nueva campaña, selector de Cliente, alta y edición de Borrador o Cambios solicitados.
- Agencia creadora: Enviar a revisión o Reenviar a revisión cuando el estado lo permite.
- Cliente asignado: Aprobar o solicitar cambios con comentario, solo En revisión.
- Aprobada: muestra cierre e historial; desaparecen las acciones de escritura.
- Todos: filtro de estado, paginación, detalle y actualización manual.

El frontend orienta las acciones, pero cada petición sigue autenticada y autorizada por Laravel.
No se agregaron dependencias. El único fetch de src está en src/api.js, que conserva cookies/CSRF
y transforma errores HTTP, fallos de red y JSON inválido en mensajes.
Si la sesión devuelve 401 o 419 se vuelve al login; una acción fallida no se repite automáticamente.

El filtro se ejecuta en Laravel antes de paginar: GET /api/campaigns?status=in_review&page=1.
status acepta únicamente los cuatro valores documentados; vacío/omitido significa todos.
GET /api/clients devuelve solo id/name de usuarios Cliente y exige permiso de creación de Agencia;
un Cliente recibe 403. Se usa para llenar el selector, sin exponer claves ni correos.

Los estados de carga distinguen sesión, lista, detalle y clientes del formulario.
Mientras se guarda, los botones de acción, el formulario y cerrar sesión quedan deshabilitados.
El error 422 muestra un resumen y los errores por campo sin perder lo escrito.
Al guardar se usa el detalle devuelto por la API para actualizar estado e historial;
el listado se vuelve a consultar con el filtro actual. Una campaña puede salir de ese filtro
y seguir visible en el detalle recién actualizado.

### Ejemplo reproducible desde el navegador

1. Entra como agencia@example.test con DEMO_PASSWORD de tu .env privado.
2. Pulsa Nueva campaña, completa título/descripción y asigna Cliente Aurora. Guarda.
3. Comprueba Borrador y el evento Creada. Pulsa Enviar a revisión.
4. Cierra sesión y entra como aurora@example.test. Abre esa campaña.
5. Intenta Solicitar cambios sin comentario: debe mostrar un error sin cambiar el estado.
6. Escribe un comentario y solicita cambios. Comprueba su aparición inmediata en el historial.
7. Como Agencia, filtra Cambios solicitados, abre la campaña y pulsa Editar campaña.
8. Ajusta título/descripción, guarda y pulsa Reenviar a revisión.
9. Como Aurora, abre la nueva versión y pulsa Aprobar campaña.
10. Comprueba Aprobada, el evento final y la ausencia de acciones de decisión/edición.
11. Filtra un estado sin campañas para comprobar el mensaje de lista vacía.

No se usa la base del usuario para reiniciar tablas. La prueba visual de este paso se hizo con
portal_campanas_testing y cuentas ficticias en puertos temporales 8001/5174.
El archivo privado backend/.env.browser-testing seleccionó esa base, cookies independientes
y un entorno con CSRF activo. No copia ni cambia la contraseña demo de la base principal.
Las campañas de prueba quedaron en esa base exclusiva, no en portal_campanas.
Los servidores temporales se detuvieron; los servidores habituales 8000/5173 se conservaron.
No ejecutes la suite mientras esté abierta otra prueba que use la misma base descartable.

Comprobado: recorrido completo con login/logout entre roles, alta, solicitud de cambios,
edición, reenvío y aprobación. En pantalla se observaron seis eventos de esa campaña,
incluido un único evento Aprobada, con estados y comentario actualizados sin recargar.
También se comprobó el filtro vacío, botones deshabilitados y el error 422 de un título vacío.
La base principal conservó sus tres campañas y cinco eventos anteriores.
Lint sin avisos, build, Pint y las 29 pruebas Laravel con 239 aserciones pasaron.

Limitaciones: no hay guardado automático de formularios ni actualizaciones en tiempo real
entre sesiones. Usa Actualizar listado/detalle para cambios hechos en otra cuenta.
Algunos mensajes específicos de validación de Laravel aún aparecen en inglés.
La sesión expirada obliga a volver a entrar y el formulario sin guardar no se conserva.
El 2FA se incorpora en el paso 5 y Docker en el 6. El despliegue sigue pendiente.

Pregunta: ¿por qué setDetail con la respuesta de la API actualiza también el historial?
Respuesta: la API devuelve la campaña con histories; React renderiza de nuevo el detalle
al cambiar ese estado, sin modificar el DOM manualmente ni recargar la página.

Fuentes: [useState](https://react.dev/reference/react/useState) y
[useEffect](https://react.dev/reference/react/useEffect).

## Paso 5: segundo factor para Agencia

Fortify 1.45.0 es compatible con el Laravel 12/PHP 8.2 instalado. Se consultó la
[documentación oficial de Fortify](https://laravel.com/php/docs/12.x/fortify#two-factor-authentication)
y se reutilizaron sus acciones, pipeline de login y controlador de desafío. Sanctum conserva
la autenticación SPA por cookies y Laravel comprueba CSRF. No implementamos TOTP.

En otra copia del proyecto, después de preparar el .env privado y confirmar la base dedicada:

```powershell
cd backend
composer install
php artisan config:clear
php artisan migrate:status
php artisan migrate --pretend
php artisan migrate
```

La nueva migración agrega tres columnas nullable a users; no activa 2FA automáticamente
ni cambia usuarios, campañas o historiales. Conserva APP_KEY en privado: Fortify la utiliza
para cifrar el secreto y los códigos de recuperación. No ejecutes key:generate sobre una
instalación que ya tiene secretos cifrados. Inicia XAMPP, Laravel y Vite como se explicó arriba.

### Ejemplo reproducible desde la interfaz

1. Abre http://127.0.0.1:5173 y entra con tu cuenta ficticia de Agencia y su contraseña local.
2. En Seguridad de la agencia, pulsa Configurar segundo factor y confirma tu contraseña.
3. Activa el segundo factor. Las campañas quedan bloqueadas mientras termina la activación.
4. Pulsa Mostrar QR privado y escanéalo con tu app autenticadora; evita capturas o compartir pantalla.
5. Introduce un código incorrecto: debe rechazarse y continuar pendiente. Luego confirma con
   el código vigente de la app. Si acabas de usar uno, espera el siguiente antes de otro acceso.
6. Pulsa Mostrar códigos de recuperación y guárdalos en un lugar privado; después ocúltalos.
   Reemplazar códigos invalida todos los anteriores. No los pegues en el chat, documentación o Git.
7. Cierra sesión y vuelve a entrar. La contraseña ahora abre el reto 2FA, sin mostrar campañas.
   Un código incorrecto se rechaza; uno correcto permite entrar. También puedes cancelar el acceso.
8. En otro acceso usa un código de recuperación. Ese código no debe funcionar otra vez.
   El Cliente mantiene su login por contraseña y los permisos de campañas asignadas.

La activación es voluntaria por cuenta; una vez confirmada, cada nuevo login de esa agencia
exige TOTP o recuperación. Una sesión anterior sin verificación queda bloqueada y debe volver
a iniciar sesión. No se habilita ni se deshabilita por cambiar banderas en React.

### Endpoints de seguridad

Todos reciben/devuelven JSON usando Accept: application/json. Los POST/DELETE necesitan CSRF.
Los ajustes son solo para Agencia autenticada y exigen contraseña confirmada recientemente
(password.confirm, actualmente hasta 3 horas). QR y recuperación responden Cache-Control: no-store.

| Método | Ruta | Resultado |
| --- | --- | --- |
| POST | /api/login | Usuario si no tiene 2FA; {"two_factor":true} si falta el reto. Recibe email/password. |
| POST | /api/two-factor-challenge | Recibe code o recovery_code; Fortify autentica solo al verificarlo. |
| POST | /api/login/cancel | Invalida la sesión y cancela el reto pendiente. |
| POST | /api/confirm-password | Confirma password antes de administrar 2FA. |
| POST | /api/two-factor | Genera secreto/recuperación cifrados; todavía no activa el factor. |
| GET | /api/two-factor/qr-code | SVG local privado, disponible solo durante activación pendiente. |
| POST | /api/two-factor/confirm | Verifica code con Fortify y confirma la activación. |
| GET | /api/two-factor/recovery-codes | Muestra recuperación solo en sesión con 2FA verificado. |
| POST | /api/two-factor/recovery-codes | Reemplaza todos los códigos anteriores. |
| DELETE | /api/two-factor | Cancela activación pendiente o desactiva desde sesión verificada. |
| GET | /api/user | Usuario y banderas de estado 2FA; nunca devuelve secretos ni recuperación. |
| POST | /api/logout | Cierra e invalida la sesión autenticada. |

Estados relevantes: 401 sin sesión autenticada (incluido reto de login pendiente), 403 rol sin
permiso, 422 contraseña/código inválido, 423 contraseña reciente requerida o factor pendiente,
409 configuración incompatible y 429 demasiados intentos. Login y reto tienen límites separados
de cinco peticiones/minuto por IP; ajustes, diez/minuto por usuario. Espera un minuto tras un 429.

### Comprobaciones y límites de esta versión

Se ejecutaron 37 pruebas de Laravel con 331 aserciones sobre portal_campanas_testing:
activación, código incorrecto, reto pendiente sin acceso, TOTP correcto, recuperación consumida,
regeneración, cancelación/desactivación, sesión anterior bloqueada, rol Cliente, CSRF y throttling.
También pasan las pruebas anteriores de permisos y flujo de campañas, lint y build de React,
formato de los archivos PHP modificados y composer audit sin avisos de vulnerabilidad.
La conexión real sigue siendo MariaDB 10.4.32:3306. La migración normal conservó 3 usuarios,
3 campañas y 5 eventos en portal_campanas. Ninguna cuenta principal quedó enrolada para las pruebas.

Pendiente: escanear el QR y recorrer estas pantallas con un teléfono y una app autenticadora reales.
La verificación automatizada usa la librería instalada con secretos aleatorios en la base exclusiva;
no representa una prueba de reloj/cámara del teléfono ni una revisión visual del nuevo panel.
No hay recuperación por correo/soporte si se pierden tanto autenticador como códigos.
No se guardan secretos en localStorage, logs propios ni archivos exportados; se muestran solo
cuando la agencia los solicita y se limpian al cerrar el panel o salir. El servidor y teléfono deben
tener el reloj sincronizado. Para despliegue faltan HTTPS, cookies seguras y las etapas posteriores.

Pregunta de entrevista: ¿por qué la contraseña correcta no crea inmediatamente una sesión con 2FA?
Respuesta: Fortify conserva un login pendiente y solo autentica tras verificar TOTP o recuperación.
Después, nuestras políticas todavía comprueban qué campañas puede consultar o modificar el usuario.

## Paso 6: segunda opción local con Docker

XAMPP sigue disponible con los comandos anteriores y backend/.env sin cambios.
Docker usa MariaDB 10.11.20 en un volumen separado y React compilado junto con Laravel:

```powershell
# Desde la raíz; Docker Desktop con motor Linux activo.
./scripts/configure-docker.ps1
# Si tu política local lo bloquea: powershell -ExecutionPolicy Bypass -File ./scripts/configure-docker.ps1
# Esta opción solo afecta a ese proceso; no cambia la política del equipo.
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker up -d --build --wait
docker compose --env-file .env.docker exec -u www-data app php artisan db:show
docker compose --env-file .env.docker exec -u www-data app php artisan migrate:status
docker compose --env-file .env.docker exec -u www-data app php artisan migrate --pretend
# Tras confirmar base dedicada vacía o tablas propias:
docker compose --env-file .env.docker exec -u www-data app php artisan migrate --force
Invoke-RestMethod http://localhost:18080/api/health
```

Abre [http://localhost:18080](http://localhost:18080). No se publica el puerto de la base.
El archivo privado .env.docker conserva APP_KEY y claves aleatorias; no lo compartas.
Para cuentas ficticias, configura DEMO_PASSWORD en privado y ejecuta el seeder como explica
[Docker y preparación para Render](docs/DOCKER_Y_RENDER.md). Ahí se detallan persistencia,
puertos, migraciones y variables del Compose local. Para Render rige el plan Free descrito abajo.
El Dockerfile sirve React y Laravel desde el mismo origen, sin Vite en ejecución.

La demo actual de [Render Free](docs/DESPLIEGUE_RENDER.md) usa un único Web Service Docker
con React, Laravel y MariaDB internos, sin Aiven, base externa ni disco persistente. render.yaml
no crea servicios adicionales. Su health check /api/ready consulta MariaDB sin exponer detalles.
El repositorio conserva su visibilidad pública; aquí no se cambia ni se publica el nuevo commit.

**La demo es efímera:** una recarga conserva el historial, pero recrear/reiniciar la instancia en
Render pierde campañas modificadas, sesiones y alta de 2FA. Se reconstruyen solo cuentas/campañas
ficticias iniciales con claves privadas de Render. XAMPP conserva su base local independiente.

Ensayo reproducible sin Compose ni preparación manual de MariaDB:

```powershell
./scripts/configure-embedded-demo.ps1
docker build -t portal-campanas:free-demo .
./scripts/test-embedded-demo.ps1
```

El generador conserva .env.demo-test si ya existe y no muestra claves. La prueba crea dos
contenedores limpios con 512 MB, comprueba cuentas distintas, flujo completo y 2FA, y los deja
detenidos sin borrar sus capas. No publica 3306 ni reinicia tablas de XAMPP. El seeder de esta
etapa solo carga una base vacía; repetirlo conserva contraseñas, permisos, historial y 2FA.

Resultados actuales: imagen construida y recorridos HTTP pasados en ambos contenedores; React
lint/build, formato PHP y 41 pruebas/341 aserciones de Laravel en la base exclusiva de pruebas.
La versión 4f425e2 se publicó y desplegó después de esta preparación; el resultado público está al inicio.
Queda pendiente la comprobación con un autenticador físico.

Los siguientes resultados del paso 6 son históricos, anteriores al cambio de plan:

Se comprobaron build real, migraciones normales, HTTP/cookies/CSRF, aislamiento del Cliente,
persistencia tras recrear contenedores y PORT=10000 con proxy HTTPS simulado.
También pasaron 39 pruebas/335 aserciones, lint/build y formato PHP. XAMPP conservó sus datos.
La guía registra las líneas de los archivos añadidos. En esa comprobación local aún no se habían creado servicios ni publicado el código.
El plan vigente cancela la base externa; el ensayo Free y sus límites están en DESPLIEGUE_RENDER.md.

Pregunta: ¿por qué el volumen no reemplaza una copia de seguridad?
Respuesta: conserva datos al recrear contenedores, pero un borrado o corrupción también persiste;
un respaldo independiente permite recuperar una versión anterior.

## Paso 7: revisión final y preparación de entrevista

La [guía del código](docs/GUIA_DEL_CODIGO.md) reúne el inventario de archivos propios con líneas
verificadas, las cuatro preguntas para las líneas importantes, cinco recorridos completos,
preguntas de entrevista, una demo de tres minutos y tres mejoras con su primer paso.
No se cambió el comportamiento de la aplicación durante esta revisión.

Se repitieron lint/build de React, 39 pruebas/335 aserciones, Pint, validación y auditoría de Composer,
configuración y build real de Docker. Se comprobó por SQL la conexión y las migraciones aplicadas
en XAMPP y Compose, además de las respuestas HTTP de React, proxy y salud. No se ejecutaron nuevas
migraciones ni semillas sobre las bases del portal. Cada base conservó 3 usuarios, 3 campañas y 5 eventos.
Las pruebas que reinician tablas siguen limitadas a portal_campanas_testing y portal_tests.

Demo Free y dominio/HTTPS comprobados después del paso 7. Una versión con datos
persistentes requerirá otro plan de arquitectura; la demo actual acepta su pérdida al recrearse.
Los resultados históricos de esa revisión preceden a la publicación y al despliegue autorizados.
El guion es reproducible; no se ejecutó una nueva demo desde el navegador ni se escaneó un QR en este paso.

## Revisión local antes de preparar el primer commit

Consulta [el informe local](docs/REVISION_ANTES_DEL_COMMIT.md). Se limpiaron comentarios de plantilla,
se reforzaron las exclusiones de archivos privados/generados y se actualizaron las líneas de la guía.
Los ejemplos de estudio y pruebas usan datos ficticios. Las contraseñas de las plantillas se dejan
vacías o se identifican como ejemplos; las credenciales locales se configuran en los archivos ignorados.
El alcance de esa revisión previa fue local: sin publicación, configuración de remotos ni reescritura del historial.
