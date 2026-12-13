# Despliegue del portal en Render

Preparación verificada el 12 de diciembre de 2026. Este paso solo modifica el repositorio local:
no crea servicios, contrata planes, sube commits ni ejecuta migraciones sobre una base externa.
XAMPP y el Compose habitual siguen disponibles con su configuración anterior.

## Arquitectura y decisiones

Un Web Service Docker sirve React compilado y Laravel desde el mismo dominio. Apache escucha
0.0.0.0 y PORT; React conserva fetch hacia /api y /sanctum. La base persistente es MySQL/MariaDB
externa, con DNS y credenciales del proveedor. No se despliega compose.yaml en Render.
No se necesita un disco del servicio web: sesiones/caché están en DB y no hay adjuntos actualmente.
Los archivos escritos en el contenedor no sustituyen una base persistente ni un respaldo.

Se reutiliza el Dockerfile multietapa: Node compila React, Composer instala Laravel sin dependencias
de desarrollo y PHP/Apache sirve public. No se usan argumentos de compilación con secretos.
Render admite esta construcción y utiliza el CMD salvo que se configure Docker Command.
[Documentación oficial de Docker en Render](https://render.com/docs/docker).

No se añade render.yaml: aún no se eligieron plan, región ni proveedor de DB. Los siguientes pasos
manuales sirven para ambos casos sin declarar recursos de pago por defecto. Para producción,
elige un plan adecuado a disponibilidad y carga; Free queda como ensayo y tiene restricciones,
incluida suspensión por inactividad. [Limitaciones oficiales del plan Free](https://render.com/docs/free).

## 1. Preparar el repositorio y la base externa

El repositorio actual es juan-p0422/portal-aprobacion-campanas y se publicó como **público** por
decisión anterior del propietario. Este paso no cambia su visibilidad. Si el repositorio que
finalmente conectas es privado, usa igualmente Git Provider: admite repositorios privados
autorizados. No uses Public Git Repository para conectar uno privado.

Antes de un futuro despliegue autorizado, el commit preparado aquí debe estar en la rama elegida
de GitHub. No se hace push en este paso. Revisa el diff y que no incluya entornos privados.

En el proveedor de DB que elijas, prepara después:

1. Una instancia persistente mantenida compatible. La imagen se probó con MariaDB 10.11.20;
   XAMPP permanece en MariaDB 10.4.32. La conexión Laravel es mysql en ambos casos.
2. Una base dedicada portal_campanas. Si existe, revisa primero tablas, propietario y contenido;
   no reutilices datos ajenos. No se exporta ni importa automáticamente la base local.
3. Un usuario limitado a esa base, con permisos necesarios para las migraciones; nunca root.
   Planifica separar el usuario migrador del usuario de ejecución si el proveedor lo permite.
4. DNS, puerto confirmado, CA TLS y credenciales entregados por el proveedor. Habilita TLS,
   respaldos y un procedimiento de restauración. No publiques un puerto de XAMPP en Internet.
5. Si existe lista de IP permitidas, usa las IP de salida de la región del servicio, consultadas
   en Connect → Outbound; no abras la DB a todo Internet. Las IP compartidas no sustituyen TLS.
   [IP de salida de Render](https://render.com/docs/outbound-ip-addresses).

## 2. Conectar GitHub y configurar el servicio, cuando se autorice

1. Abre el Dashboard de Render y selecciona New → Web Service → Git Provider → GitHub.
2. Autoriza la integración oficial de GitHub con la cuenta correcta y acceso solo al repositorio
   necesario. Resuelve el inicio de sesión/2FA directamente en GitHub, nunca en el chat.
3. Selecciona juan-p0422/portal-aprobacion-campanas. Confirma rama y commit antes del despliegue.
4. Completa el formulario con estos ajustes; no pulses Deploy hasta configurar DB y variables:

| Ajuste | Valor |
| --- | --- |
| Name | portal-aprobacion-campanas, o un nombre disponible elegido por el propietario |
| Branch | main, tras revisar el commit que se publicará |
| Region | La más cercana a la DB externa |
| Language | Docker |
| Root Directory | Vacío: raíz del repositorio |
| Dockerfile Path / Docker Context | ./Dockerfile / . |
| Docker Command | Vacío: conservar entrypoint y apache2-foreground |
| Health Check Path | /up |
| Instance Type | Elegir conscientemente; no hay plan contratado por este repositorio |
| Auto-Deploy | Off durante la puesta en marcha controlada |

Git Provider permite seleccionar repositorios públicos o privados y su rama. El servidor debe
escuchar 0.0.0.0; Render proporciona PORT, normalmente 10000. EXPOSE 8080 solo documenta el
valor local: el entrypoint usa el puerto real. [Web Services](https://render.com/docs/web-services).
Si Auto-Deploy se cambia después, un push puede iniciar otro despliegue; Off permite control manual.
[Opciones de despliegue](https://render.com/docs/deploys#automatic-deploys).

## 3. Introducir las variables privadas y la CA

Usa .env.production.example como referencia, sin sustituir backend/.env ni .env.docker.
En Environment → Environment Variables configura lo siguiente antes de arrancar la aplicación:

| Variable | Valor de producción |
| --- | --- |
| APP_NAME | Portal de Aprobación de Campañas |
| APP_ENV / APP_DEBUG | production / false |
| APP_URL | https:// seguido del dominio definitivo del servicio |
| APP_KEY | Clave privada estable de esta instalación, generada una sola vez |
| PORT | Conservar el proporcionado por Render |
| DB_CONNECTION | mysql |
| DB_HOST / DB_PORT | DNS y puerto reales del proveedor, no database ni 127.0.0.1 |
| DB_DATABASE / DB_USERNAME / DB_PASSWORD | Base dedicada y credenciales privadas confirmadas |
| DB_URL | Omitida o vacía; no dejar una URL anterior que sustituya DB_* |
| DB_CHARSET / DB_COLLATION | utf8mb4 / utf8mb4_unicode_ci |
| MYSQL_ATTR_SSL_CA | /etc/secrets/database-ca.pem |
| SESSION_DRIVER / CACHE_STORE | database / database |
| SESSION_COOKIE | portal_production_session |
| SESSION_SECURE_COOKIE / SESSION_SAME_SITE | true / lax |
| SANCTUM_STATEFUL_DOMAINS | Dominio definitivo sin esquema ni ruta |
| QUEUE_CONNECTION | sync |
| LOG_CHANNEL / LOG_LEVEL | stderr / warning |
| TRUSTED_PROXIES | * solo detrás del proxy controlado de Render |
| RUN_MIGRATIONS_ON_START | false con pre-deploy; alternativa explicada abajo |

Deja SESSION_DOMAIN sin definir para una cookie limitada al host. Laravel mantiene HttpOnly
para la sesión; XSRF-TOKEN sí debe ser legible por el fetch para enviar X-XSRF-TOKEN.
El mismo dominio evita agregar CORS permisivo. No desactives CSRF para resolver un error 419.
El proxy termina HTTPS y trustedproxy.php permite reconocerlo; no uses * en XAMPP ni en un
servidor directamente expuesto a clientes que puedan falsificar cabeceras.

En Environment → Secret Files agrega el archivo database-ca.pem con el CA auténtico del proveedor.
Su ruta de ejecución es /etc/secrets/database-ca.pem. No desactives la validación del certificado.
La imagen agrega www-data al grupo 1000 para leer los Secret Files sin ampliar permisos a todos
los usuarios. [Permisos de secretos en Docker](https://render.com/docs/docker-secrets#accessing-secret-files-at-runtime).
Para cambiar variables sin iniciar aún un despliegue usa Save only, cuando esa opción se muestre.
[Variables y Secret Files](https://render.com/docs/configure-environment-variables).

Para una instalación nueva puedes generar APP_KEY sin mostrarla en consola. Desde PowerShell,
en la raíz, el siguiente bloque crea un archivo privado ignorado; se detiene si ya existe:

```powershell
if (Test-Path .env.render) { throw '.env.render ya existe; conservar y revisar en un editor privado.' }
$renderTemplate = Get-Content .env.production.example -Raw
$renderBytes = New-Object byte[] 32
$renderGenerator = [Security.Cryptography.RandomNumberGenerator]::Create()
try { $renderGenerator.GetBytes($renderBytes) } finally { $renderGenerator.Dispose() }
$renderKey = 'base64:' + [Convert]::ToBase64String($renderBytes)
$renderTemplate = $renderTemplate.Replace('APP_KEY=', 'APP_KEY=' + $renderKey)
[IO.File]::WriteAllText((Join-Path (Get-Location) '.env.render'), $renderTemplate, (New-Object Text.UTF8Encoding $false))
Remove-Variable renderKey, renderTemplate, renderBytes
```

Edita ese archivo únicamente en privado para completar las variables y copia los valores al
Dashboard sin capturas, logs ni chat. Si importas una instalación con datos cifrados de 2FA,
debes conservar su APP_KEY original; una nueva clave impide descifrarlos. Nunca regeneres la
clave en un reinicio. No incluyas secretos en VITE_*, ARG, ENV del Dockerfile ni render.yaml.
.dockerignore excluye .env*, claves y certificados; la imagen no copia esos archivos.

## 4. Aplicar solo las migraciones pendientes

Antes de migrar confirma destino, contenido y respaldo. No utilices migrate:fresh, migrate:reset
ni db:seed. El seeder de demostración rechaza producción; el arranque tampoco ejecuta seeders.
La compilación no necesita conectarse a DB. Las migraciones son una operación de ejecución.

### Plan con Pre-Deploy Command

Configura Pre-Deploy Command como:

```sh
php artisan migrate --force --no-interaction
```

Mantén RUN_MIGRATIONS_ON_START=false. Pre-deploy está disponible para servicios web de pago;
se ejecuta en una instancia separada, con variables del servicio y sin un disco persistente
adjunto. Aquí utiliza la DB externa. [Pre-deploy oficial](https://render.com/docs/deploys#pre-deploy-command).

### Plan sin pre-deploy

Hay dos alternativas, elige una:

1. **Arranque de una única instancia:** RUN_MIGRATIONS_ON_START=true y Docker Command vacío.
   El entrypoint genera config:cache, aplica migrate normal con --force --no-interaction y,
   solo si termina correctamente, inicia Apache. En reinicios sin pendientes no cambia el esquema.
   Se ensayó así en la base exclusiva. Este modo no coordina migraciones entre réplicas:
   úsalo solo con una instancia y sin ejecuciones migradoras simultáneas. Revisa SQL compatible
   con la versión anterior, porque puede seguir atendiendo durante el reemplazo del contenedor.
2. **Ejecución controlada de la misma imagen:** deja la variable false y aplica las migraciones
   desde un equipo autorizado con acceso de red/TLS a la DB antes de habilitar el tráfico.
   No depende de una consola remota incluida en el plan. Ejemplo futuro desde la raíz:

```powershell
docker build -t portal-campanas:render .
docker run --rm --env-file .env.render --mount "type=bind,source=$((Get-Location).Path)/database-ca.pem,target=/etc/secrets/database-ca.pem,readonly" portal-campanas:render php artisan db:show
docker run --rm --env-file .env.render --mount "type=bind,source=$((Get-Location).Path)/database-ca.pem,target=/etc/secrets/database-ca.pem,readonly" portal-campanas:render php artisan migrate:status
# Solo después de confirmar base dedicada y respaldo:
docker run --rm --env-file .env.render --mount "type=bind,source=$((Get-Location).Path)/database-ca.pem,target=/etc/secrets/database-ca.pem,readonly" portal-campanas:render php artisan migrate --force --no-interaction
```

Guarda el CA real como database-ca.pem local, ignorado por Git/Docker, y autoriza solo el origen
de red necesario. No publiques el archivo. db:show y migrate:status permiten revisar el destino;
si la base es nueva, status puede informar que aún falta la tabla migrations. Cada comando php
omite la migración automática del entrypoint: solo el comando migrate explícito escribe esquema.
No existe ni se debe crear una ruta HTTP para migrar. Un fallo de migración bloquea el arranque;
revisa el error y el respaldo, no repitas borrando tablas. Un rollback de imagen no revierte DB.

## 5. Validar el despliegue futuro

1. Comprueba /up (proceso) y /api/health (consulta real a DB) por HTTPS. El segundo oculta detalles
   de la conexión al fallar; revisar solo /up no prueba la DB.
2. Desde una consola segura de esa instalación, revisa db:show, migrate:status y negocia TLS:
   `SHOW SESSION STATUS LIKE 'Ssl_cipher'` debe devolver un cifrado no vacío. El ensayo Docker
   local no prueba TLS. Nunca imprimas config completo, cookies, contraseñas o secretos 2FA.
3. Comprueba Secure, HttpOnly y SameSite de la cookie de sesión sin copiar su valor. Prueba login,
   cierre de sesión, CSRF y 2FA de Agencia con una app autenticadora, sin capturar el QR/códigos.
4. Abre /campanas y recarga. Apache devuelve index.html para navegación HTML sin extensión;
   no transforma /api, /sanctum ni assets inexistentes en la SPA. La interfaz actual conserva
   selección/filtros en estado React: una URL profunda abre el portal, no selecciona una campaña.
5. Con datos ficticios aprobados para ese entorno: Agencia crea/envía; Cliente asignado solicita
   cambios con comentario; Agencia edita/reenvía; Cliente aprueba. Cliente ajeno recibe 403,
   comentario vacío 422, segunda aprobación y edición de aprobada 409; un único evento approved.
6. Reinicia el servicio conservando APP_KEY y DB; verifica sesiones y datos. Prueba restaurar un
   respaldo en otra base antes de considerar lista la operación productiva.

Una base nueva no incluye cuentas: el alta inicial y la asignación segura del rol Agencia siguen
siendo una tarea de administración pendiente. No habilites registro público ni uses el fixture
de ensayo o el seeder local sobre producción. No hay credenciales productivas en este repositorio.

## Ensayo reproducible local, separado de XAMPP

Requiere Docker Desktop Linux, PowerShell y Node 24. Desde la raíz:

```powershell
./scripts/configure-render-test.ps1
docker compose -f compose.render-test.yaml --env-file .env.render-test config --quiet
docker compose -f compose.render-test.yaml --env-file .env.render-test build
docker compose -f compose.render-test.yaml --env-file .env.render-test up -d --wait
Get-Content scripts/render-fixtures.php -Raw | docker compose -f compose.render-test.yaml --env-file .env.render-test exec -T app php
node --env-file=.env.render-test scripts/test-render.mjs
docker compose -f compose.render-test.yaml --env-file .env.render-test stop
```

El puerto HTTP por defecto es 18082 (editable en .env.render-test si está ocupado). La DB no
publica puerto; usa usuario render_test_app, base portal_campanas_render_testing y volumen
portal-campanas-render-test_render_test_data. No comparte el volumen normal ni la DB de XAMPP.
El generador conserva el entorno si ya existe y no muestra claves. El fixture comprueba servidor,
base y usuario reales antes de insertar tres cuentas ficticias; no borra ni cambia otras cuentas.
Es una preparación explícita de pruebas, fuera de la imagen y del arranque, no un seeder productivo.
El ensayo HTTP también verifica el puerto publicado y la base real antes de escribir. Si repites
la prueba inmediatamente y aparece 429, espera al menos un minuto: se conserva el límite de login.

La imagen usa APP_ENV=production y APP_DEBUG=false. Solo este Compose de loopback desactiva
Secure para probar HTTP local; Render y la imagen mantienen Secure=true. La prueba automatizada
usa sesiones y CSRF reales, pero no simula un navegador gráfico ni una app autenticadora física.
stop conserva contenedores y datos; no ejecutes down -v para repetir el ensayo.

## Evidencia y pendientes

- Build multietapa correcto; imagen sin .env ni tests, React y Laravel juntos, PORT=10000.
- Permisos comprobados: www-data lee un archivo de ensayo propiedad del grupo 1000 con modo 640.
- Arranque con migraciones pendientes en DB exclusiva MariaDB 10.11.20; salud y DB correctas.
- Ensayo HTTP: recargas /campanas y /campanas/pendientes, bundle, API 404, .env inaccesible,
  CSRF 419, login/logout, filtro, aislamiento del Cliente y ciclo completo de aprobación.
- React: lint y build. Laravel: 39 pruebas y 335 aserciones en portal_campanas_testing,
  incluida protección de 2FA y rechazo de código incorrecto. No se reinició portal_campanas.
- Pendiente: elección de proveedor/plan, alta inicial productiva, TLS real a DB, HTTPS del dominio,
  pre-deploy real, prueba física de 2FA y restauración. No se contrató ni desplegó nada.

Pregunta de entrevista: ¿por qué config:cache se ejecuta al iniciar el contenedor?
Respuesta: en ese momento existen las variables del entorno destino; compilamos una imagen
sin APP_KEY ni contraseñas de producción y reutilizamos esa imagen con configuración de ejecución.
