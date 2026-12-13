# Demo Free en Render: un solo contenedor

Plan vigente: React + Laravel + MariaDB en **un único Web Service Free**, sin Aiven,
sin base externa, sin Compose y sin disco persistente. Preparación y despliegue autorizado del
12 de diciembre de 2026. XAMPP se conserva sin cambios.

**Demo pública:** https://portal-aprobacion-campanas-demo.onrender.com

**Commit de aplicación desplegado:** 4f425e2e61fca86a409f42ec7db67fb72958225c.
El repositorio conserva su visibilidad pública. La revisión previa del historial y la imagen no
mostró secretos; las variables privadas se introdujeron en el panel sin incluirlas en Git.

## Qué se conserva y qué se pierde

El Dockerfile mantiene la etapa production para el Compose local existente. La etapa final
render-demo, elegida por un docker build normal y por Render, añade MariaDB de Debian Bookworm
(serie 10.11; construcción probada con 10.11.19) y reutiliza PHP 8.3, pdo_mysql, Apache y React.
React usa /api y /sanctum del mismo dominio; no hay secretos VITE_* ni Vite en producción.

MariaDB guarda sus archivos dentro del contenedor. Una recarga del navegador conserva campañas,
historial, sesión y 2FA mientras siga esa misma base. Cuando Render recrea/reinicia/suspende la
instancia, **se pierden las modificaciones, las sesiones, las contraseñas cambiadas y el alta de
2FA**; el próximo arranque reconstruye solo los datos ficticios iniciales con los secretos de Render.
Una APP_KEY estable no recupera una base perdida. No uses esta demo para datos reales.

Free suspende el servicio tras 15 minutos sin tráfico y su almacenamiento es efímero; no permite
discos persistentes. Las 750 horas gratuitas se comparten en el workspace, incluidos otros servicios.
Revisa cuotas y límites de gasto antes del futuro despliegue; Free no garantiza disponibilidad.
[Documentación oficial del plan Free](https://render.com/docs/free).

## Arranque interno y migraciones

1. demo-entrypoint.sh exige APP_KEY, APP_URL y cuatro contraseñas privadas, producción y debug=false.
2. En un directorio nuevo, mariadb-install-db crea las tablas del servidor con autenticación root
   por socket Unix, sin cuenta administrativa para Laravel. Esa inicialización tiene un límite de 90 s.
3. mariadbd se ejecuta como mysql, escucha únicamente en 127.0.0.1:3306 y desactiva logs de consultas.
   La espera consulta SELECT 1 por socket, como máximo DB_START_TIMEOUT (60 s por defecto, 5–120).
4. initialize-database.php crea portal_campanas_demo y portal_demo@127.0.0.1 si faltan. Usa PDO::quote
   para la contraseña y permisos SELECT/INSERT/UPDATE/DELETE/CREATE/ALTER/INDEX/REFERENCES solo
   sobre esa base; no concede DROP, privilegios globales ni GRANT OPTION. No cambia una cuenta ya creada.
5. Se reutiliza portal-entrypoint para Listen 0.0.0.0:PORT y config:cache. Se ejecuta únicamente
   migrate --force --no-interaction: aplica pendientes y nunca fresh/reset. No requiere pre-deploy.
6. EmbeddedDemoSeeder comprueba la base y cuenta reales. En una base sin usuarios, campañas ni
   historial crea tres cuentas y tres campañas ficticias en una transacción. Si ya hay datos, no
   rellena huecos ni modifica campañas, hashes, roles, secretos 2FA o historial. Un fallo revierte la carga.
7. Apache comienza después de esos pasos. El script vigila ambos procesos, reenvía las señales de
   cierre y detiene el contenedor si MariaDB o Apache termina. Ante fallos muestra la etapa, sin SQL
   con contraseñas, excepciones internas ni cuerpos de peticiones.

Los límites de conexiones/buffers de MariaDB y cuatro workers Apache reducen el uso de memoria.
El ensayo impone 512 MB sin swap; no constituye una prueba de carga ni una garantía del plan remoto.
[Inicialización oficial de MariaDB](https://mariadb.com/docs/server/clients-and-utilities/deployment-tools/mariadb-install-db).

El health check es **GET /api/ready**: Laravel consulta MariaDB y responde solo
`{"status":"ok"}` con 200 o `{"status":"unavailable"}` con 503, sin detalles de conexión.
/api/health se conserva para la pantalla de conectividad. /up comprueba el proceso, pero no DB.
No hay rutas web para migrar ni registro público; la carga automática está limitada a esta demo.
El DatabaseSeeder local sigue limitado a local/testing y no se usa en render-demo.

## Variables privadas en Render

Usa .env.production.example como referencia; nunca sobrescribas backend/.env de XAMPP.
Los valores sensibles se introducen únicamente en Environment o al crear el Blueprint.

| Variable | Valor |
| --- | --- |
| APP_ENV / APP_DEBUG | production / false |
| APP_URL | URL HTTPS real del servicio |
| APP_KEY | Clave Laravel base64 estable de 32 bytes, creada una vez y conservada en Render |
| DB_PASSWORD | Contraseña aleatoria privada de al menos 16 caracteres para portal_demo |
| DEMO_AGENCY_PASSWORD | Clave privada de Agencia, al menos 16 caracteres |
| DEMO_AURORA_PASSWORD / DEMO_NUBE_PASSWORD | Dos claves privadas distintas para los clientes, al menos 16 caracteres |
| DB_CONNECTION / DB_HOST / DB_PORT | mysql / 127.0.0.1 / 3306, ya definidos en la imagen |
| DB_DATABASE / DB_USERNAME | portal_campanas_demo / portal_demo, ya definidos en la imagen |
| DB_URL / DB_SOCKET / MYSQL_ATTR_SSL_CA | Vacíos; la conexión es interna, no hay CA ni proveedor externo |
| DEMO_EMBEDDED_DATABASE | true, definido en la etapa final |
| PORT | El asignado por Render; normalmente 10000, nunca publicar 3306 |
| SESSION_DRIVER / CACHE_STORE | database / database |
| SESSION_SECURE_COOKIE / SESSION_SAME_SITE | true / lax |
| SANCTUM_STATEFUL_DOMAINS | Dominio real, sin https:// ni ruta |
| TRUSTED_PROXIES | * únicamente detrás del proxy de Render |
| DB_START_TIMEOUT | 60, editable entre 5 y 120 segundos |
| RUN_MIGRATIONS_ON_START | false; este interruptor pertenece al arranque Compose, no al de la demo |

Deja SESSION_DOMAIN sin definir para limitar la cookie al host. Conserva HttpOnly y CSRF.
Usa un gestor de contraseñas para generar/guardar las claves; no las pegues en chat ni capturas.
No publiques credenciales de las cuentas ficticias: conocer su email no da acceso.
No uses las claves locales de XAMPP ni copies un QR/código de recuperación al repositorio.

Para generar una APP_KEY sin imprimirla puedes crear una copia local privada con
scripts/configure-embedded-demo.ps1. Ese helper es exclusivamente un ensayo HTTP: antes de usar
un valor en Render, toma solo la clave privada mediante un editor privado y configura el resto
según la tabla; **no importes todo .env.demo-test** porque desactiva Secure para loopback.
No regeneres APP_KEY en cada arranque. Tras recrearse la base, habrá que activar 2FA nuevamente.

La imagen no contiene .env ni contraseñas; .dockerignore excluye archivos privados, dumps y tests.
Render puede ofrecer variables como argumentos de compilación, pero este Dockerfile no declara
ARG con secretos. [Docker en Render](https://render.com/docs/docker).

## Configuración utilizada al crear el servicio

1. Se publicó únicamente main con el commit revisado, sin force push ni etiquetas. Para repetir,
   comprueba primero el servicio existente; no necesitas crear otro.
   El repositorio actual conserva su visibilidad pública anterior; el Blueprint también admite
   un repositorio privado autorizado mediante Git Provider, sin cambiar visibilidad aquí.
2. Render → New → Blueprint → Git Provider → GitHub. Selecciona únicamente
   juan-p0422/portal-aprobacion-campanas, rama main y el archivo render.yaml.
   No selecciones otros proyectos ni uses Public Git Repository para uno privado.
3. Revisa que la propuesta contenga **solo un Web Service**, runtime Docker y plan Free,
   sin databases, discos ni otros servicios. Auto-deploy está desactivado.
4. Introduce APP_KEY, DB_PASSWORD y las tres DEMO_*_PASSWORD en los campos privados solicitados.
   Introduce APP_URL y SANCTUM_STATEFUL_DOMAINS según la URL real que tendrá el servicio.
   Si Render asigna un sufijo al nombre, ajusta ambos antes de validar el login.
5. No configures Docker Command, build args ni pre-deploy. El Dockerfile final define el arranque.
   Comprueba el health check /api/ready. Solo después de autorización aplica el Blueprint.
6. Si añades secretos a un Blueprint ya existente, ve al servicio → Environment y añádelos allí:
   sync:false solicita valores únicamente en la creación inicial. Usa Save only para revisar
   antes de otro despliegue. Nunca cambies a un plan de pago sin aprobación.
7. Tras desplegar, confirma el hash en Deploys y la URL HTTPS. Abre /campanas y recarga; Apache
   sirve React sin capturar /api ni assets inexistentes. La UI no selecciona un detalle por ID en URL.

render.yaml usa runtime: docker, plan: free, autoDeployTrigger: off y sync:false para secretos,
según la [referencia vigente de Blueprints](https://render.com/docs/blueprint-spec).
No se usa pre-deploy porque la base solo existe dentro de la instancia que acaba de arrancar.

## Cuentas y recorrido de la demo

| Email ficticio | Rol | Contraseña |
| --- | --- | --- |
| agencia@example.test | Agencia Horizonte | Secreto DEMO_AGENCY_PASSWORD |
| aurora@example.test | Cliente Aurora | Secreto DEMO_AURORA_PASSWORD |
| nube@example.test | Cliente Nube | Secreto DEMO_NUBE_PASSWORD |

La demo nueva incluye Lanzamiento Aurora y Temporada Nube en revisión, más Borrador Aurora.
Entra como Agencia, crea una campaña para Aurora y envía. Aurora solicita cambios con comentario;
Agencia corrige y reenvía; Aurora aprueba. Recarga: debe conservarse el historial mientras siga
el mismo contenedor. Nube no debe listar ni consultar la campaña de Aurora; la API devuelve 403.
Comentario vacío devuelve 422; aprobar dos veces o editar una aprobada devuelve 409.

Para 2FA usa Seguridad de la agencia, confirma la contraseña, escanea en privado y confirma el
código de la app. La sesión pendiente no puede acceder a campañas. Conserva los códigos de
recuperación de Fortify en privado. El alta 2FA desaparece con la base al recrear la instancia.

## Ensayo local reproducible sin Compose

Requisitos: Docker Desktop Linux, Node 24, PHP local para la suite y PowerShell. Desde la raíz:

```powershell
./scripts/configure-embedded-demo.ps1
# Si 18084 está ocupado, usa -Port con otro puerto la primera vez; no sobrescribe un entorno existente.
docker build -t portal-campanas:free-demo .
./scripts/test-embedded-demo.ps1
```

El helper crea .env.demo-test ignorado, con cinco secretos aleatorios independientes. Solo el
ensayo en 127.0.0.1 desactiva Secure; la imagen y Render lo mantienen true. El script crea dos
contenedores nuevos con nombres únicos, sin volúmenes, limita cada uno a 512 MB y publica solo
127.0.0.1:18084 → PORT=10000. Comprueba la etiqueta/puerto/base reales antes de escribir.
No hace falta preparar MariaDB, importar SQL ni introducir configuración de DB manualmente.

En ambos verifica 3 usuarios/3 campañas/5 eventos iniciales, usuario DB limitado, React y rutas
profundas, salud con SQL, login/CSRF, permisos, filtro y flujo completo. También activa/confirma
2FA mediante la integración, prueba sesión pendiente y recuperación sin mostrar valores.
Repite el seeder con otras claves en memoria y compara huellas de todas las filas para probar
que no reemplaza contraseñas, roles, campañas, historial ni 2FA. El segundo contenedor empieza
sin el alta 2FA ni los cambios del primero y reconstruye la misma demo inicial.

Los contenedores de ensayo quedan detenidos, sin borrarlos; conservan sus capas locales para
inspección. Un docker restart local puede conservar esa capa, pero Render Free no garantiza eso.
Repite el script para crear otros dos contenedores limpios. No uses fresh/reset ni borres volúmenes
para ensayar. El Compose habitual y los datos de XAMPP no participan en estas pruebas.

## Resultado y pendientes

- Build real correcto; MariaDB 10.11.19 y pdo_mysql disponibles, DB ligada a 127.0.0.1 sin puerto publicado.
- Dos contenedores limpios reconstruyen y prueban la demo automáticamente con 512 MB sin swap.
- Login, CSRF, aislamiento de clientes, flujo completo, historial, 2FA y carga idempotente verificados.
- React lint/build y formato PHP correctos. Laravel: 41 pruebas/341 aserciones en su base exclusiva,
  incluidos 200/503 del nuevo health check sin detalles privados.
- Despliegue real autorizado completado: Render confirmó Docker Free y Live con el commit 4f425e2.
  El log confirmó MariaDB disponible, migraciones aplicadas y /api/ready=200. No hubo fallos que
  exigieran cambiar el Dockerfile ni subir el plan.
- Navegador público: React cargó por HTTPS; Agencia creó/envió, Aurora solicitó cambios,
  Agencia editó/reenvió y Aurora aprobó. Una recarga conservó los seis eventos de la campaña.
- Comprobación HTTP independiente: /api/ready=200 con JSON mínimo, DB conectada, /campanas=200,
  login/logout y cookie Secure/HttpOnly/SameSite=lax, CSRF ausente=419, detalle/decisión de cliente
  ajeno=403 y segunda aprobación/edición de aprobada=409, sin eventos duplicados.
- Workspace comprobado antes de crear: Hobby, sin tarjeta, límite de compilaciones US$0,
  horas/minutos/tráfico dentro de cuota y cargos acumulados US$0. No se añadió método de pago,
  habilitaron cargos ni crearon base externa/disco/servicios de pago.
- 2FA se conserva en el código y pasó pruebas locales con Fortify; la cuenta demo pública
  permanece sin enrolar. Pendiente verificar el enrolamiento con teléfono físico en esa URL.

## Repetir el despliegue existente

1. Revisa main y el commit que quieres desplegar, sus secretos y las pruebas locales.
2. En Render abre portal-aprobacion-campanas-demo → Manual Deploy → Deploy a specific commit.
   Para repetir esta versión selecciona 4f425e2e61fca86a409f42ec7db67fb72958225c.
3. Conserva plan Free, health /api/ready, Docker Command por defecto y variables privadas.
   APP_KEY y contraseñas deben permanecer estables. No añadas discos ni otra base.
4. Revisa Billing y el límite de gasto antes de iniciar; detente si se exige tarjeta o cargos.
5. El redeploy pierde la base efímera y reconstruye la demo inicial. Comprueba Live, /api/ready,
   HTTPS, login y una campaña ficticia. Mantén Auto-Deploy desactivado para controlar recreaciones.

No se cambió la autenticación ni se publicaron credenciales para hacer estas comprobaciones.

Pregunta de entrevista: ¿por qué sembrar solo si todas las tablas del dominio están vacías?
Respuesta: el arranque recupera una demo nueva, pero repetirlo sobre la misma base conserva
los cambios y credenciales existentes; no convierte un reinicio en una restauración destructiva.
