# Guía del código — revisión final del paso 7

Verificación de líneas: 12 de diciembre de 2026. Esta versión consolida la guía de los pasos 1–6:
conserva las reglas y explica el código vigente, incluida la preparación local adicional de Render.
Los números cuentan desde 1 en el archivo real, incluyen comentarios/líneas vacías y no son números de un diff.
Las rutas de las tablas parten de la raíz del repositorio. En los recorridos, el nombre corto
corresponde al archivo de ese nombre en el inventario; los archivos de vendor se identifican por separado.
No se documentan valores de contraseñas, semillas, cookies, APP_KEY ni códigos de recuperación.

## Cómo leer esta guía

1. Inventario: localizar cada archivo y sus bloques/funciones.
2. Cuatro preguntas: explicar qué hace una línea, de dónde sale el dato, por qué existe y qué pasa al quitarla.
3. Cinco recorridos: seguir desde el evento React hasta SQL, JSON y el siguiente render.
4. Entrevista y demo: practicar con datos ficticios, sin enseñar información privada.
5. Resultados: distinguir pruebas reales, comprobaciones anteriores y pendientes de Render.

La instalación, los endpoints y los ejemplos de consola están en [README](../README.md).
La configuración detallada de contenedores y el futuro despliegue está en
[Docker y Render](DOCKER_Y_RENDER.md) y [Despliegue en Render](DESPLIEGUE_RENDER.md).
Esta guía explica el código, no autoriza publicar ni contratar servicios.

## Responsabilidades y reglas del portal

React controla formularios y lo que se ve mediante estado; Laravel autentica, autoriza, valida y escribe.
MariaDB conserva filas, claves foráneas y transacciones. React no conoce la contraseña de la base.
Vite reenvía /api y /sanctum durante desarrollo. En Docker/producción Apache sirve React compilado
junto con Laravel en un mismo origen; no se ejecuta Vite ni su proxy en producción.

| Conexión de Laravel | Host y puerto | Datos/configuración |
| --- | --- | --- |
| XAMPP | 127.0.0.1:3306, MariaDB 10.4.32 | backend/.env, base existente portal_campanas |
| Compose | database:3306, MariaDB 10.11.20 | .env.docker y volumen portal-campanas-docker_database_data |
| Render previsto | DNS/puerto del proveedor externo | Variables privadas, CA TLS y base externa dedicada |

127.0.0.1 desde un contenedor identifica ese contenedor. database es el nombre DNS del servicio Compose;
no existe como dirección del proveedor externo. La conexión PDO sigue siendo mysql en los tres casos.
El puerto publicado por Compose es solo HTTP: localhost:18080 → app:8080. La DB no publica puerto.

| Estado persistido | Etiqueta | Transición permitida |
| --- | --- | --- |
| draft | Borrador | Agencia creadora edita y envía a in_review |
| in_review | En revisión | Cliente asignado solicita cambios o aprueba |
| changes_requested | Cambios solicitados | Agencia creadora edita y reenvía a in_review |
| approved | Aprobada | Cerrada; no se edita ni se vuelve a decidir |

La Agencia ve únicamente lo que creó. Un Cliente ve únicamente campañas suyas enviadas, nunca borradores.
Cambiar botones o parámetros del navegador no cambia esas reglas en Laravel. Solicitar cambios requiere comentario.
Cada cambio de estado y su evento se guardan juntos; una segunda aprobación responde 409 sin otro evento.

## Inventario de archivos propios y adaptados

P = archivo propio; A = adaptación de un esqueleto/generado; G = generado conservado o publicado.
Los rangos completos se obtuvieron leyendo los archivos. Las funciones y los bloques indican dónde empezar;
las cuatro preguntas y los recorridos de más abajo desarrollan las líneas que cambian el comportamiento.
Los lockfiles son generados: se explica qué fijan, sin atribuirnos el código de las dependencias.

| Archivo | Origen y líneas reales | Propósito y bloques |
| --- | --- | --- |
| `frontend/src/App.jsx` | A, 1–55 | Página principal y salud; 10–32 efecto cancelable, 40–53 estados visibles y portal. |
| `frontend/src/api.js` | P, 1–36 | Único fetch; 1–7 JSON/CSRF, 9–30 cookies/errores/204, 33–36 preparación del login. |
| `frontend/src/components/AuthPortal.jsx` | P, 1–98 | 8–18 sesión/reto; 20–31 usuario inicial; 33–48 login; 50–61 logout; 74–94 seguridad/listado/formulario. |
| `frontend/src/components/TwoFactorChallenge.jsx` | P, 1–62 | 5–8 estado privado; 10–26 verificación; 28–39 cancelación; 42–60 interfaz de autenticador/recuperación. |
| `frontend/src/components/TwoFactorSettings.jsx` | P, 1–123 | 5–21 estado/limpieza; 23–40 acciones y errores; 42–58 contraseña/actualización; 61–120 activación, QR y recuperación. |
| `frontend/src/components/CampaignList.jsx` | P, 1–153 | 8–18 estados; 20–33 consulta; 35–50 recarga/página; 52–67 detalle; 69–76 guardado; 78–99 acciones; 101–109 filtro; 112–151 render. |
| `frontend/src/components/CampaignForm.jsx` | P, 1–85 | 5–12 campos; 14–25 clientes; 27–47 envío; 49–84 formulario/errores por campo. |
| `frontend/src/components/CampaignDetail.jsx` | P, 1–70 | 5–10 comentario y acciones permitidas; 12–21 solicitud; 23–70 detalle/decisiones/historial. |
| `frontend/src/campaignLabels.js` | P, 1–14 | 1–6 estados españoles; 8–14 etiquetas de eventos, sin cambiar valores de API. |
| `frontend/src/App.css` | A, 1–35 | 1–18 estructura/botones/formularios; 19–32 listado/historial/responsive; 33–35 panel privado 2FA. |
| `frontend/src/index.css` | A, 1–3 | 1–3 tipografía, margen y box-sizing globales. |
| `frontend/src/main.jsx` | A, 1–10 | 1–10 importa CSS y monta App en root con StrictMode. |
| `frontend/index.html` | A, 1–13 | 2 idioma; 4–7 metadatos/título; 11–12 root y entrada JS. |
| `frontend/vite.config.js` | A, 1–24 | 5 lee entorno; 8–11 escucha local; 12–20 proxies /api y /sanctum. |
| `frontend/.env.example` | P, 1–2 | 1–2 destino privado del proxy del servidor Vite; no usa prefijo VITE_. |
| `frontend/package.json` | A, 1–23 | 6–10 scripts; 12–21 React/Vite/linter; módulos JavaScript, sin TypeScript en la aplicación. |
| `frontend/package-lock.json` | G, 1–1353 | Resolución exacta de dependencias del frontend para npm ci; generado por npm. |
| `frontend/.oxlintrc.json` | G, 1–8 | 3–6 plugins y reglas de hooks/exportación usadas por npm run lint. |
| `backend/app/Http/Controllers/HealthController.php` | P, 1–30 | 13–28 consulta SELECT 1 y respuesta genérica 200/503 sin exponer la excepción. |
| `backend/app/Http/Controllers/SessionController.php` | P, 1–32 | 13–22 perfil y banderas sin secretos; 24–30 cierre/cancelación, invalidación y CSRF nuevo. |
| `backend/app/Http/Controllers/TwoFactorController.php` | P, 1–72 | 14–21 activa; 23–29 QR pendiente; 31–39 confirma; 41–54 recuperación/regeneración; 56–71 desactiva/exige sesión verificada. |
| `backend/app/Http/Controllers/CampaignController.php` | P, 1–116 | 16–28 listado; 30–35 clientes; 37–42 detalle; 44–64 alta; 66–94 edición; 96–108 reglas; 110–115 JSON detallado. |
| `backend/app/Http/Controllers/CampaignStatusController.php` | P, 1–59 | 13–29 acciones; 31–53 transacción, bloqueo y evento; 55–57 respuesta con relaciones. |
| `backend/app/Http/Middleware/EnsureAgency.php` | P, 1–17 | 11–16 exige role agency para administrar 2FA; devuelve 403 en otro rol. |
| `backend/app/Http/Middleware/EnsureAgencyTwoFactor.php` | P, 1–34 | 11–21 verifica enrolamiento/sesión; 23–26 marca tras factor real; 28–33 bloquea negocio con 423. |
| `backend/app/Http/Responses/LoginResponse.php` | P, 1–14 | 10–13 devuelve perfil tras el pipeline normal sin marcar un factor no comprobado. |
| `backend/app/Http/Responses/TwoFactorLoginResponse.php` | P, 1–17 | 11–16 marca solo tras éxito de Fortify y devuelve el perfil JSON. |
| `backend/app/Models/User.php` | A, 1–62 | 14–19 roles/trait Fortify; 22–27 asignables; 30–36 ocultos; 39–46 casts; 48–61 relaciones. |
| `backend/app/Models/Campaign.php` | P, 1–69 | 12–18 estados; 20–25 campos/cast; 27–39 reglas; 41–54 relaciones; 56–68 visibilidad. |
| `backend/app/Models/CampaignHistory.php` | P, 1–21 | 10 campos asignables; 12–20 belongsTo de campaña y actor; no endpoint para editar eventos. |
| `backend/app/Policies/CampaignPolicy.php` | P, 1–53 | 10–25 lectura; 27–45 creación/edición/delete sin endpoint/envío; 47–52 decisión del Cliente asignado. |
| `backend/app/Providers/AppServiceProvider.php` | A, 1–18 | 12–17 desactiva rutas automáticas Fortify y registra respuestas JSON. |
| `backend/routes/api.php` | P, 1–23 | 10 salud pública; 12 perfil autenticado; 14–23 clientes/campañas con sesión y comprobación 2FA. |
| `backend/routes/web.php` | A, 1–31 | 11–15 login/reto/cancelación/logout; 17–27 seguridad con contraseña reciente; 29–31 bienvenida generada. |
| `backend/bootstrap/app.php` | A, 1–19 | 8–12 registra rutas; 14–15 activa SPA stateful; 17–18 evita persistir code/recovery_code como old input. |
| `backend/config/database.php` | A, 1–174 | 19 conexión mysql por defecto; 45–63 DB_* y CA PDO; conserva otros drivers del esqueleto sin activarlos. |
| `backend/config/demo.php` | P, 1–5 | 3–5 lee DEMO_PASSWORD para datos ficticios, sin guardar la clave en el código. |
| `backend/config/fortify.php` | P, 1–14 | 6–12 guard/email/sin vistas/limitador; 13 activa 2FA con confirmación y contraseña reciente. |
| `backend/config/trustedproxy.php` | P, 1–6 | 3–6 proxies vacíos por defecto; variable explícita para el borde HTTPS de producción. |
| `backend/.env.example` | A, 1–31 | 1–13 aplicación/log; 15–22 mysql; 24–28 servicios locales; 30–31 Sanctum/demo. Solo valores de ejemplo. |
| `backend/.env.testing.example` | P, 1–10 | 1–10 base/cuenta exclusivas, sesión/cache aisladas y claves de ejemplo. |
| `backend/database/factories/UserFactory.php` | A, 1–36 | 18–28 usuarios de prueba con Cliente por defecto; 30–35 estado unverified. No se usa para cuentas de producción. |
| `backend/database/seeders/DatabaseSeeder.php` | A, 1–58 | 15–17 limita entorno/clave; 19–33 cuentas; 35–54 campañas/eventos con firstOrCreate en transacción. |
| `backend/database/migrations/2026_12_12_000001_add_role_to_users_table.php` | P, 1–22 | 9–14 añade rol con client por defecto; 16–21 down de esa columna. |
| `backend/database/migrations/2026_12_12_000002_create_campaigns_table.php` | P, 1–28 | 9–22 contenido/estados/FK/índice; 24–27 down estructural de campañas. |
| `backend/database/migrations/2026_12_12_000003_create_campaign_histories_table.php` | P, 1–25 | 9–19 eventos y FK restrictivas; 21–24 down estructural de historial. |
| `backend/database/migrations/2026_12_12_025112_create_personal_access_tokens_table.php` | G, 1–27 | 9–21 tabla estándar publicada por Sanctum; la SPA no crea tokens personales. |
| `backend/database/migrations/2026_12_12_030000_add_statuses_to_campaign_histories_table.php` | P, 1–23 | 9–15 añade estados anterior/nuevo nullable sin inventar eventos antiguos; 17–22 down. |
| `backend/database/migrations/2026_12_12_040000_add_two_factor_columns_to_users_table.php` | P, 1–24 | 9–16 campos que usa Fortify, nullable; 18–23 down; acciones oficiales cifran los textos. |
| `backend/composer.json` | A, 1–76 | 9–14 PHP/Fortify/Laravel/Sanctum; autoload y scripts de Composer conservados; instalación reproducible mediante lock. |
| `backend/composer.lock` | G, 1–10117 | Fija Laravel 12.77.0, Sanctum 4.5.0 y Fortify 1.45.0 con dependencias transitivas; generado por Composer. |
| `backend/tests/TestCase.php` | A, 1–32 | 10–31 comprueba configuración en 16–22 y base/cuenta reales en 25–27 antes de permitir pruebas con RefreshDatabase. |
| `backend/phpunit.xml` | A, 1–37 | 7–14 suites; 16–20 cobertura; 23–36 fuerza testing, base y usuario exclusivos; clave solo en entorno privado. |
| `backend/tests/Feature/HealthTest.php` | P, 1–33 | 11–20 éxito; 22–32 fallo genérico mediante mock, distinto de la consulta SQL real. |
| `backend/tests/Feature/SessionTest.php` | P, 1–69 | 13 invitado; 21 sesión/JSON/logout; 35 validación; 44 límite; 54 y 63 CSRF activo explícitamente. |
| `backend/tests/Feature/CampaignAccessTest.php` | P, 1–114 | 25 listado/detalle aislados; 51 lectura posterior; 62 Agencia propia; 83 relaciones; 98 FK; 107 borrado restringido. |
| `backend/tests/Feature/CampaignFilterTest.php` | P, 1–59 | 14 filtro antes de paginar; 43 estado inválido; 49 opciones de Clientes sin campos privados. |
| `backend/tests/Feature/CampaignWorkflowTest.php` | P, 1–209 | 25 flujo completo/aprobación única; 69 cliente ajeno; 85 comentario; 99 permisos; 119 y 142 validación; 166 reenvío; 177 rollback; 198 invitados/404. |
| `backend/tests/Feature/DemoSeederTest.php` | P, 1–32 | 16–31 verifica repetición sin duplicados ni reemplazo de hashes de cuentas existentes. |
| `backend/tests/Feature/TwoFactorTest.php` | P, 1–191 | 16 origen SPA; 24–67 fixtures privados; 69 reto; 88 activación; 110 recuperación; 123 rol; 141 sesión vieja; 152 gestión; 169 límite; 183 CSRF. |
| `backend/tests/Feature/TrustedProxyTest.php` | P, 1–30 | 11–15 ruta solo de prueba; 17–22 rechazo local de HTTPS falsificado; 24–29 confianza explícita. |
| `Dockerfile` | P, 1–42 | 2–7 frontend; 9–19 PHP/Apache y grupo 1000; 21–27 dependencias; 29–33 producción, cookies Secure y migración desactivada por defecto; 34–42 artefactos, permisos y arranque. |
| `compose.yaml` | P, 1–60 | 1 proyecto; 4–38 app/puerto/variables/dependencia; 40–57 DB/healthcheck; 59–60 volumen nombrado. |
| `docker/apache.conf` | P, 1–28 | 1–3 PORT/public/índice; 4–13 fallback solo para navegación HTML; 14–18 permisos/htaccess; 19–21 ocultos denegados; 22–28 logs y datos del servidor. |
| `docker/php.ini` | P, 1–5 | 1–3 oculta errores/versión y registra errores; 4–5 OPcache para imagen inmutable. |
| `docker/entrypoint.sh` | P, 1–31 | 4–9 variables obligatorias; 10–17 puerto válido; 19–20 Listen y config:cache de runtime; 22–30 migración optativa solo antes de Apache; 31 exec. |
| `scripts/configure-docker.ps1` | P, 1–23 | 1–7 conserva archivo existente; 9–15 aleatoriedad del sistema; 17–23 genera entorno privado sin imprimirlo. |
| `.env.docker.example` | P, 1–6 | 1–6 puerto HTTP y valores privados vacíos, separados de XAMPP. |
| `.env.production.example` | P, 1–31 | 1–7 aplicación/PORT; 8–18 DB externa/CA; 19–29 sesión segura/cache/logs/proxy; 30–31 migración desactivada por defecto. Secretos vacíos. |
| `.dockerignore` | P, 1–48 | 1–6 entornos/dependencias/logs; 7–13 storage/cache/tests/bases; 14–15 documentación; 16–44 material privado y salidas locales; 45–48 ensayo fuera del contexto. |
| `.gitignore` | P, 1–49 | 1–7 entornos privados excluidos y plantillas permitidas, incluido el ensayo; 8–13 dependencias/compilados/logs; 15–49 claves, respaldos y salidas locales. |
| `.env.render-test.example` | P, 1–6 | Puerto local y claves vacías; el helper completa únicamente el archivo privado ignorado. |
| `compose.render-test.yaml` | P, 1–54 | 1 proyecto aislado; 5–9 imagen/puerto loopback; 11–31 producción sobre DB exclusiva, Secure desactivado solo para HTTP local; 32–34 espera de salud; 36–54 MariaDB sin puerto público y volumen separado. |
| `scripts/configure-render-test.ps1` | P, 1–24 | 1–7 conserva entorno existente; 9–15 genera aleatoriedad; 17–24 completa cuatro claves, guarda UTF-8 y no las imprime. |
| `scripts/render-fixtures.php` | P, 1–41 | 7–9 arranca Laravel del contenedor; 11–19 comprueba base/usuario reales antes de escribir; 21–29 clave y cuentas ficticias; 30–40 rechaza cuentas ajenas y crea fixtures en transacción; 41 confirmación sin datos privados. |
| `scripts/test-render.mjs` | P, 1–108 | 4–25 verifica entorno, puerto del contenedor y DB exclusiva; 27–47 cliente HTTP con cookies/CSRF; 49–54 login; 56–71 salud/SPA/errores/CSRF; 73–108 roles y flujo hasta aprobación única/logout. |
| `docs/DESPLIEGUE_RENDER.md` | P, 1–248 | Arquitectura, Git Provider privado/público, variables/CA, migraciones por plan, validación futura y ensayo reproducible; identifica límites sin crear servicios. |
| `.gitattributes` | P, 1–1 | 1 mantiene LF en scripts sh para Linux aunque se trabaje en Windows. |
| `README.md` | P, 1–810 | Requisitos, arranque, endpoints, ejemplos y resultados por etapa; bloque final del paso 7 describe esta revisión. |
| `docs/DOCKER_Y_RENDER.md` | P, 1–247 | 9–25 conexiones; 27–118 Compose/persistencia; 120–143 imagen; 145–224 Render/TLS/migraciones; 226–247 resultado/limitaciones. |
| `docs/PLAN_DEL_PROYECTO.md` | P, 1–68 | 8 alcance; 22–28 etapas; 40–46 preservación/documentación; 50–59 estado final y autorización pendiente de despliegue. |
| `docs/REVISION_ANTES_DEL_COMMIT.md` | P, 1–114 | Revisión local; rutas/líneas/tipos sin valores, objetos/referencias internas sin commit, comprobaciones y lista de archivos editados. |
| `docs/GUIA_DEL_CODIGO.md` | P, 1–819 | Guía final; inventario, cuatro preguntas, cinco recorridos, entrevista, demo, mejoras y evidencia. |

### Archivos generados que seguimos usando

No se atribuyen al proyecto los controladores internos de Laravel/Fortify ni el algoritmo TOTP.
Los siguientes archivos del esqueleto se conservan; son referencias para entender la ejecución.

| Archivo | Líneas reales | Función conservada |
| --- | --- | --- |
| `backend/config/auth.php` | 1–115 | Guard web por sesión y provider Eloquent; 38–43 guard, 62–66 modelo, 113 duración de contraseña confirmada. |
| `backend/config/session.php` | 1–217 | Lee SESSION_DRIVER, cookie, duración, Secure/HttpOnly/SameSite; Laravel implementa el almacenamiento. |
| `backend/config/cache.php` | 1–108 | Lee CACHE_STORE y conexiones de caché; Fortify lo usa para límites y pasos TOTP aceptados. |
| `backend/config/app.php` | 1–126 | APP_KEY, entorno, URL y nombre usados por Laravel y cifrado oficial. |
| `backend/config/logging.php` | 1–132 | Canales seleccionados por LOG_*; no se agregó logging de cuerpos ni secretos. |
| `backend/bootstrap/providers.php` | 1–5 | Registra AppServiceProvider; Composer descubre los proveedores de Sanctum/Fortify. |
| `backend/public/index.php` | 1–20 | Entrada HTTP generada que carga autoload y bootstrap/app.php. |
| `backend/public/.htaccess` | 1–25 | Reenvía Authorization/X-XSRF-TOKEN y deriva rutas no físicas a index.php. |
| `backend/app/Http/Controllers/Controller.php` | 1–5 | Clase base vacía conservada; no contiene reglas de negocio. |
| `backend/database/migrations/0001_01_01_000000_create_users_table.php` | 1–43 | 11–19 users; 21–25 tokens; 27–35 sessions. Se aplicó, sin reescribirla. |
| `backend/database/migrations/0001_01_01_000001_create_cache_table.php` | 1–29 | 9–22 cache y cache_locks usados por Compose; sin cambios propios. |
| `backend/database/migrations/0001_01_01_000002_create_jobs_table.php` | 1–51 | 9–43 trabajos/colas; el portal actual usa queue sync. |
| `backend/tests/Feature/ExampleTest.php` | 1–16 | 10–15 prueba básica de la raíz generada, conservada. |
| `backend/tests/Unit/ExampleTest.php` | 1–13 | Prueba mínima del esqueleto, incluida entre las 39; no prueba negocio. |
| `backend/artisan` | 1–18 | Entrada de consola de Laravel, usada para pruebas/migraciones y comprobaciones. |
| `backend/routes/console.php` | 1–8 | Comando de ejemplo generado; no se añadió scheduler ni worker. |

backend/config/filesystems.php, mail.php, queue.php y services.php conservan opciones del framework.
backend/resources, backend/package.json y backend/vite.config.js pertenecen a la bienvenida generada;
la aplicación React se construye desde frontend, no desde ese segundo paquete NPM.
Los README internos de Laravel/Vite son generados; el README de la raíz es la documentación activa.
Los .gitignore/.gitattributes internos, .editorconfig, robots y favicon se conservaron.
Los recursos SVG/PNG del scaffold no contienen lógica propia ni se importan en el flujo de campañas;
los binarios no tienen números de línea de programa. No se borraron esos archivos.

### Entornos privados: solo nombres y posiciones, nunca valores

Estos archivos no forman parte del código versionable. Se verificaron sus nombres de variable y
su exclusión de Git; no se copian a la imagen ni se incluyen sus contenidos en esta guía.

| Archivo local existente | Líneas totales | Claves relevantes y sus líneas, sin valores |
| --- | --- | --- |
| `backend/.env` | 1–30 | APP_KEY:3, DB_CONNECTION:15, DB_HOST:16, DB_PORT:17, DB_DATABASE:18, DB_USERNAME:19, DB_PASSWORD:20, DEMO_PASSWORD:29, SANCTUM_STATEFUL_DOMAINS:30 |
| `backend/.env.testing` | 1–10 | APP_KEY:2, DB_CONNECTION:3, DB_HOST:4, DB_PORT:5, DB_DATABASE:6, DB_USERNAME:7, DB_PASSWORD:8 |
| `backend/.env.browser-testing` | 1–14 | APP_KEY:2, DB_CONNECTION:3, DB_HOST:4, DB_PORT:5, DB_DATABASE:6, DB_USERNAME:7, DB_PASSWORD:8, SANCTUM_STATEFUL_DOMAINS:13, DEMO_PASSWORD:14 |
| `.env.docker` | 1–6 | APP_PORT:2, APP_KEY:3, DB_PASSWORD:4, MARIADB_ROOT_PASSWORD:5, DEMO_PASSWORD:6 |
| `frontend/.env` | 1–2 |  |

Las copias .env.before-* son respaldos locales ignorados y no se cargan como configuración activa.
No se cambiaron claves ni se activó/desactivó 2FA en las cuentas principales durante la revisión.

## Las cuatro preguntas sobre las líneas importantes

Cada bloque responde: qué hace, de dónde viene el dato, por qué existe y qué pasaría al quitarlo.
Las referencias cortas remiten al archivo único de ese nombre en el inventario.

### 1. Estado y efecto inicial — App.jsx:6–32 y AuthPortal.jsx:8–31

- **¿Qué hace?** useState conserva carga, error y sesión entre renders; useEffect consulta salud/usuario al montar y cancela al desmontar.
- **¿De dónde viene el dato?** De JSON de /api/health y /api/user, a través de request; no se inventa el usuario en React.
- **¿Por qué existe?** El render no debe iniciar peticiones por sí mismo. La limpieza con AbortController evita actualizar una pantalla desmontada.
- **¿Qué pasaría si la quito?** Sin el efecto no se recupera sesión/salud inicial. Sin la limpieza, una respuesta tardía puede intentar actualizar un estado que ya no corresponde. StrictMode puede repetir montaje/limpieza en desarrollo.

### 2. CSRF y fetch — api.js:1–16,33–36

- **¿Qué hace?** Obtiene la cookie XSRF-TOKEN, la decodifica y añade X-XSRF-TOKEN a escrituras; envía JSON y cookies con un único fetch.
- **¿De dónde viene el dato?** Laravel emite las cookies al consultar /sanctum/csrf-cookie. path/body vienen del componente y son relativos a /api.
- **¿Por qué existe?** La sesión identifica al usuario y CSRF protege las operaciones autenticadas. Se relee la cookie porque Laravel regenera el token durante el login.
- **¿Qué pasaría si la quito?** Quitar el encabezado CSRF causa 419 en escrituras normales. Quitar el fetch elimina la petición. credentials:include es explícito; hoy, con mismo origen, el valor predeterminado same-origin también enviaría cookies.

### 3. Errores HTTP — api.js:17–30 y CampaignForm.jsx:40–45

- **¿Qué hace?** Comprueba response.ok, crea Error con status/errors y muestra errores generales o por campo, liberando busy en finally.
- **¿De dónde viene el dato?** Del código HTTP y del objeto errors de Laravel; los fallos de red se distinguen en api.js:12–14.
- **¿Por qué existe?** fetch resuelve su promesa incluso ante 403, 409 o 422; no equivale a una acción guardada.
- **¿Qué pasaría si la quito?** Un rechazo podría tratarse como éxito, cerrar el formulario o actualizar el detalle con un objeto de error. Sin finally pueden quedar botones bloqueados.

### 4. Login o reto — AuthPortal.jsx:39–45,74–82

- **¿Qué hace?** Distingue {two_factor:true} del perfil de usuario y monta TwoFactorChallenge antes del listado; limpia la contraseña.
- **¿De dónde viene el dato?** De la respuesta del pipeline oficial de Fortify. Las banderas del perfil también las calcula Laravel.
- **¿Por qué existe?** Una contraseña válida no completa un login que necesita segundo factor.
- **¿Qué pasaría si la quito?** El frontend podría tratar el reto como un usuario y renderizar incorrectamente. La API seguiría bloqueando al invitado; ocultar el listado no es el control de seguridad definitivo.

### 5. Reto y campos privados — TwoFactorChallenge.jsx:10–26,28–39 y TwoFactorSettings.jsx:13–40

- **¿Qué hace?** Envía code o recovery_code, maneja rechazo y borra entradas en finally; cancelar invalida la sesión pendiente y cerrar ajustes limpia QR/códigos del estado.
- **¿De dónde viene el dato?** De inputs privados de la persona; el QR/recuperación solo se obtienen al pulsar sus botones y confirmar contraseña.
- **¿Por qué existe?** Fortify verifica el factor; los valores no necesitan persistencia en localStorage ni logs.
- **¿Qué pasaría si la quito?** Sin verify no se termina el acceso; sin limpieza quedan valores privados visibles en memoria/pantalla más tiempo. Sin cancelación de servidor, login.id seguiría pendiente hasta que expire la sesión.

### 6. Gestión del factor — TwoFactorController.php:14–71 y routes/web.php:17–25

- **¿Qué hace?** Restringe ajustes a Agencia con contraseña reciente y delega generación, confirmación, regeneración y desactivación a acciones Fortify.
- **¿De dónde viene el dato?** Del usuario de sesión, contraseña confirmada y código del formulario. Los secretos/códigos se generan en Fortify, no en nuestro controlador.
- **¿Por qué existe?** Los ajustes son sensibles: una sesión antigua sin 2FA verificado no debe revelar recuperación ni desactivar un factor confirmado.
- **¿Qué pasaría si la quito?** Quitar password.confirm elimina la reautenticación previa; quitar requireVerified en 43/50/59 permitiría administrar un factor confirmado desde una sesión que no lo superó. No se sustituye la verificación por una bandera enviada por React.

### 7. Perfil y marca de sesión — TwoFactorLoginResponse.php:13–15 y EnsureAgencyTwoFactor.php:11–30

- **¿Qué hace?** Tras éxito real, guarda un hash del secreto ya cifrado en la sesión y lo compara con la configuración vigente para permitir negocio.
- **¿De dónde viene el dato?** Del usuario que Fortify acaba de autenticar y del almacenamiento de sesión del servidor, no del JSON del navegador.
- **¿Por qué existe?** Bloquea sesiones anteriores a la activación y enrolamientos incompletos. El hash no es TOTP ni contiene la semilla en claro.
- **¿Qué pasaría si la quito?** Sin la marca/barrera, una sesión anterior de contraseña podría acceder después de activar 2FA. Sin markVerified, incluso el login verificado quedaría bloqueado con 423.

### 8. Qué se expone y qué se cifra — User.php:19,30–46 y SessionController.php:17–21

- **¿Qué hace?** Oculta campos sensibles al serializar; el cast hashed protege la contraseña y el trait incorpora métodos oficiales 2FA. El perfil solo añade banderas.
- **¿De dónde viene el dato?** De users; Fortify guarda secreto/recuperación cifrados con APP_KEY mediante sus acciones, mientras Laravel hashea la contraseña.
- **¿Por qué existe?** Serializar y cifrar son tareas distintas. Hidden evita sacar al cliente hashes, tokens y textos cifrados que no necesita.
- **¿Qué pasaría si la quito?** Sin hidden podrían aparecer esos campos en JSON. Sin hashed, una escritura propia que asigne contraseña en claro podría almacenarla sin hash. No agregamos cast encrypted al secreto porque Fortify ya lo cifra.

### 9. Autenticación y autorización — routes/api.php:14 y CampaignPolicy.php:15–25,47–52

- **¿Qué hace?** Primero exige sesión/factor y después comprueba creador o Cliente asignado. La línea 22 compara client_id con el usuario autenticado.
- **¿De dónde viene el dato?** De la cookie de sesión validada y de agency_id/client_id/submitted_at leídos de campaigns.
- **¿Por qué existe?** Saber quién entra no significa que pueda ver o decidir sobre cualquier campaña.
- **¿Qué pasaría si la quito?** Quitar Gate/política en el detalle o la transición puede exponer/modificar una campaña ajena. Quitar solo el botón de React no protege una petición construida manualmente.

### 10. Filtro, efecto y paginación — CampaignList.jsx:20–33,101–109 y CampaignController.php:19–27

- **¿Qué hace?** Cambiar filtro reinicia página/detalle; el efecto añade status y Laravel valida, aplica visibilidad y filtra antes de paginate(10).
- **¿De dónde viene el dato?** Del select controlado; la identidad se obtiene de la sesión, nunca de un user_id en el query string.
- **¿Por qué existe?** El total y las páginas deben pertenecer al filtro y al usuario. AbortController impide que una respuesta de un filtro anterior gane la carrera.
- **¿Qué pasaría si la quito?** Sin filtro SQL el select no cambia resultados. Filtrar después de paginar produce totales/páginas incorrectos. Sin reinicio de page puede quedar una página vacía aunque haya coincidencias anteriores.

### 11. Visibilidad en SQL — Campaign.php:56–68 y CampaignController.php:24,39

- **¿Qué hace?** scopeVisibleTo recorta por creador o Cliente con envío previo y estado no borrador. El detalle vuelve a ejecutar Gate view por separado.
- **¿De dónde viene el dato?** Del usuario de sesión y las filas de campaigns; los nombres llegan mediante relaciones Eloquent.
- **¿Por qué existe?** Una política de detalle no filtra automáticamente un listado y un filtro de listado no protege un id directo.
- **¿Qué pasaría si la quito?** Quitar visibleTo permite listar filas de otras cuentas aunque sus detalles sigan protegidos. Quitar Gate view permite consultar un id que nunca apareció en la lista propia.

### 12. Formulario y datos reservados — CampaignForm.jsx:27–45 y CampaignController.php:96–108

- **¿Qué hace?** Envía POST/PATCH con contenido recortado; el servidor valida longitudes/Cliente y prohíbe agency_id, status y submitted_at del cuerpo.
- **¿De dónde viene el dato?** Título/descripción y client_id vienen de inputs; agency_id se fija desde request->user()->id en el alta.
- **¿Por qué existe?** Un usuario no debe elegir creador ni saltarse el flujo enviando status=approved. Las FK no comprueban que un usuario tenga rol Cliente.
- **¿Qué pasaría si la quito?** Sin validación de rol, una FK válida podría apuntar a una Agencia como Cliente. Sin separación de campos reservados, una futura asignación masiva del cuerpo podría permitir estados/autoría falsos.

### 13. Alta y edición con historial — CampaignController.php:49–61,71–91

- **¿Qué hace?** Crea siempre draft con evento created; para editar bloquea/relee, reautoriza y exige isEditable antes de guardar cambios y evento.
- **¿De dónde viene el dato?** Datos validados, creador de sesión y fila actual bajo lockForUpdate. isDirty evita un evento updated cuando nada cambió.
- **¿Por qué existe?** Impide editar una aprobada o cambiar de Cliente después del primer envío, y mantiene contenido e historial coherentes.
- **¿Qué pasaría si la quito?** Sin isEditable en 74 se podría modificar una aprobada mediante PATCH. Sin la comprobación de 76–79 se podría reasignar una revisión ya iniciada. Quitar isDirty genera eventos de edición vacíos.

### 14. Comentario obligatorio — CampaignDetail.jsx:12–21 y CampaignStatusController.php:20–23

- **¿Qué hace?** React rechaza comentario vacío; Laravel vuelve a exigir required/string/max:5000 y usa solo el comentario validado.
- **¿De dónde viene el dato?** Del textarea controlado; pasa como JSON {comment} y termina en campaign_histories.comment.
- **¿Por qué existe?** La Agencia necesita saber qué ajustar y la validación del navegador se puede eludir.
- **¿Qué pasaría si la quito?** Sin el control React la API aún responde 422; sin la validación Laravel una petición manual podría solicitar cambios sin una explicación útil.

### 15. Reglas de estado — Campaign.php:27–39

- **¿Qué hace?** isEditable admite draft/changes_requested; canTransitionTo define la tabla de transiciones y default=false cierra approved.
- **¿De dónde viene el dato?** Del estado persistido y del destino fijado por el método del controlador, no de un status elegido por el cliente HTTP.
- **¿Por qué existe?** Centraliza las reglas para alta/edición/envío/decisión en lugares fáciles de localizar.
- **¿Qué pasaría si la quito?** Una condición permisiva permitiría aprobar desde borrador o reenviar una aprobada. Ocultar botones no impide esas peticiones.

### 16. Transacción, bloqueo y evento — CampaignStatusController.php:33–53

- **¿Qué hace?** Abre transacción, bloquea/relee en 34, autoriza en 35, valida transición en 36, guarda estado y crea evento en 43–50.
- **¿De dónde viene el dato?** De campaigns actual bajo bloqueo, usuario de sesión y acción/destino seleccionados en submit/requestChanges/approve.
- **¿Por qué existe?** La decisión y su evidencia deben confirmarse juntas. Una segunda aprobación debe releer approved y fallar antes de insertar historial.
- **¿Qué pasaría si la quito?** Sin transacción, un fallo del evento deja el estado cambiado. Sin bloqueo, peticiones simultáneas podrían decidir sobre una lectura vieja. Sin canTransitionTo, la segunda petición serializada podría crear otro approved.

### 17. Relaciones y claves foráneas — Campaign.php:41–54, CampaignHistory.php:12–20 y 2026_12_12_000002_create_campaigns_table.php:13–14 y 2026_12_12_000003_create_campaign_histories_table.php:13–14

- **¿Qué hace?** belongsTo/hasMany cargan creador, asignado, eventos y actor; las FK de DB exigen ids existentes y restrictOnDelete protege referencias.
- **¿De dónde viene el dato?** De agency_id/client_id/campaign_id/user_id. histories()->create añade campaign_id por la relación.
- **¿Por qué existe?** Evita copiar nombres en cada evento y mantiene integridad incluso si otra escritura intenta saltarse la API.
- **¿Qué pasaría si la quito?** Sin FK podrían guardarse referencias inexistentes; sin restricción de borrado se compromete la trazabilidad. Sin relaciones/carga previa, el JSON no tendría los nombres/historial que la pantalla necesita. Las FK no sustituyen políticas ni validación de roles.

### 18. JSON confirmado y siguiente render — CampaignList.jsx:85–90 y CampaignDetail.jsx:58–70

- **¿Qué hace?** setDetail(updated) sustituye el detalle por el JSON confirmado; recarga lista y renderiza eventos con key=entry.id.
- **¿De dónde viene el dato?** De la respuesta posterior al commit, cargada con histories.user, client y agency.
- **¿Por qué existe?** El historial visible debe representar lo que realmente se guardó, sin push de eventos optimistas inventados.
- **¿Qué pasaría si la quito?** La pantalla puede conservar el estado/historial anterior aunque SQL ya cambió. Mutar el objeto sin el setter no garantiza un nuevo render.

### 19. CSS, etiquetas y arranque — main.jsx:6–10, campaignLabels.js:1–14 y App.css:8–35

- **¿Qué hace?** Monta App, traduce estados/eventos y presenta foco, disabled, formularios, tarjetas, vista estrecha y panel 2FA.
- **¿De dónde viene el dato?** root del HTML, valores de API y props/estado de los componentes; CSS no consulta DB.
- **¿Por qué existe?** Mantiene legibilidad/accesibilidad sin una librería visual adicional y separa etiquetas de constantes persistidas.
- **¿Qué pasaría si la quito?** Sin montaje no hay portal; sin etiquetas se verían claves inglesas; sin estilos se pierde presentación/foco personalizado, pero los permisos Laravel siguen activos.

### 20. Entorno, proxy y conexión — vite.config.js:5–20 y config/database.php:19,45–63

- **¿Qué hace?** Vite lee API_PROXY_TARGET para reenviar; Laravel lee DB_CONNECTION/DB_* y el CA de PDO para su propia conexión.
- **¿De dónde viene el dato?** De frontend/.env o defaults locales para el proxy; backend/.env en Windows o variables del proceso en contenedores para Laravel.
- **¿Por qué existe?** Los componentes conservan /api relativo, y la misma API puede apuntar a XAMPP, database o el proveedor externo.
- **¿Qué pasaría si la quito?** Sin proxy local /api iría a Vite y fallaría; sin configuración DB correcta puede aparecer connection refused/access denied. Tras cambiar entorno Laravel limpia config con config:clear o reconstruye config:cache al arrancar el contenedor.

### 21. Datos ficticios sin reemplazos — DatabaseSeeder.php:15–56 y UserFactory.php:18–28

- **¿Qué hace?** Limita seeding a local/testing con clave privada, usa firstOrCreate y transacción; la factory crea fixtures con rol Cliente.
- **¿De dónde viene el dato?** De nombres/correos ficticios del seeder y config('demo.password') leído desde entorno; la factory usa Faker en pruebas.
- **¿Por qué existe?** Permite practicar con Agencia y dos Clientes sin duplicar o reemplazar cuentas existentes ni sembrar producción.
- **¿Qué pasaría si la quito?** Sin la barrera de entorno podrían cargarse demos fuera de local; reemplazar firstOrCreate por create duplica/falla en una segunda carga. Cambiar DEMO_PASSWORD no modifica contraseñas ya creadas.

### 22. Pruebas que reinician tablas — TestCase.php:10–31 y phpunit.xml:23–36

- **¿Qué hace?** Exige testing, mysql, host/puerto y la base/cuenta exactas; confirma DATABASE()/CURRENT_USER() antes de que RefreshDatabase actúe.
- **¿De dónde viene el dato?** De configuración de pruebas forzada y de una consulta al servidor real, con contraseña solo en .env.testing privado.
- **¿Por qué existe?** Las pruebas de integración deben poder preparar tablas sin tocar portal_campanas ni otras bases del usuario.
- **¿Qué pasaría si la quito?** Una configuración heredada podría dirigir RefreshDatabase a una base equivocada. El usuario portal_tests tiene permisos únicamente en su base, como segunda barrera.

### 23. Imagen por etapas — Dockerfile:2–42

- **¿Qué hace?** 2–7 compila React; 9–19 instala PHP/Apache/extensiones y grupo de secretos; 21–27 instala vendor sin dev; 29–42 copia solo artefactos y define arranque/healthcheck, cookies Secure y migración desactivada por defecto.
- **¿De dónde viene el dato?** Del código y lockfiles, sin .env del host. La etapa final recibe las variables solo al ejecutarse.
- **¿Por qué existe?** Une React/Laravel en un dominio y evita ejecutar Node/Vite/Composer en producción. Solo storage/bootstrap/cache son escribibles por www-data.
- **¿Qué pasaría si la quito?** Sin dist no se sirve React; sin pdo_mysql no hay driver; sin chown falla la escritura de caché/vistas. Instalar dependencias dev en la final aumenta tamaño/superficie sin necesidad.

### 24. Compose y conservación — compose.yaml:8–60 y scripts/configure-docker.ps1:1–23

- **¿Qué hace?** Exige claves privadas, usa database como host, espera salud y monta database_data. El helper genera claves una vez y conserva el archivo existente.
- **¿De dónde viene el dato?** De .env.docker para variables y de mariadb:10.11.20 para el motor; Docker administra DNS y volumen.
- **¿Por qué existe?** Ejecuta el portal sin sustituir XAMPP ni publicar DB; conserva datos y APP_KEY tras recrear contenedores.
- **¿Qué pasaría si la quito?** Sin volumen se pierden datos al eliminar el contenedor; sin claves estables no se descifra 2FA. Eliminar solo depends_on deja una carrera de arranque. Usar down con eliminación de volúmenes destruiría esa persistencia.

### 25. Runtime y mismo origen — entrypoint.sh:4–31, apache.conf:1–28 y php.ini:1–5

- **¿Qué hace?** Valida variables/PORT, escribe Listen, cachea configuración como www-data y exec inicia Apache; public/index.html precede a index.php y rewrite conserva /api.
- **¿De dónde viene el dato?** De variables de ejecución y de los archivos compilados. Apache hereda PORT, incluido el 10000 esperado en Render.
- **¿Por qué existe?** La imagen no debe cachear claves en el build ni regenerarlas. La migración se controla por plan; el document root no debe exponer la raíz Laravel.
- **¿Qué pasaría si la quito?** Sin Listen dinámico Render puede no detectar el servicio; sin índice HTML la raíz mostraría la bienvenida Laravel. Desactivar rewrite rompe rutas; servir la raíz del backend arriesga archivos privados. OPcache sin timestamps exige reconstruir la imagen para cambiar código.

### 26. Exclusiones y HTTPS reenviado — .gitignore:1–13, .dockerignore:1–15 y trustedproxy.php:3–6

- **¿Qué hace?** Excluye secretos/dependencias/cachés del repositorio/contexto y configura qué proxies puede reconocer Laravel.
- **¿De dónde viene el dato?** De patrones de archivos y TRUSTED_PROXIES explícito; en local queda vacío y en Render sería el borde controlado.
- **¿Por qué existe?** Git y la imagen no deben transportar entornos privados. HTTPS termina en el proxy de Render y Laravel necesita interpretar ese protocolo con confianza explícita.
- **¿Qué pasaría si la quito?** Sin exclusiones, un COPY o git add puede incluir secretos. Sin confianza detrás de Render, Laravel puede interpretar HTTP; usar * donde clientes acceden directamente permite falsificar cabeceras. No desactivamos CSRF para resolverlo.

## Contraseña, factor, sesión y permiso: no son lo mismo

| Concepto | Ejemplo del código real | Lo nuestro y lo resuelto por Laravel |
| --- | --- | --- |
| Contraseña | User.php:43 cast hashed, validación del proveedor Fortify | Declaramos el cast/formulario; hashing y comprobación son oficiales |
| Segundo factor | TwoFactorController.php:35 delega confirmación; reto oficial verifica TOTP/recuperación | Escribimos pantalla/rutas/restricción por Agencia; Fortify y Google2FA calculan/verifican TOTP y cifran secretos |
| Sesión | SessionController.php:26–28 invalida salida; respuesta 2FA marca solo después de éxito | Laravel guarda cookie/sesión y regenera ids/tokens; añadimos marca por sesión/configuración para negocio |
| Permiso | CampaignPolicy.php:22 y 49–51 compara Cliente asignado | Escribimos reglas; Gate las ejecuta antes de leer/escribir |

Contraseña correcta con factor confirmado → login pendiente, todavía invitado, campañas=401.
Enrolamiento iniciado pero sin confirmar → ya existe sesión, campañas=423 hasta completar o cancelar.
Factor válido no convierte Agencia en Cliente: intentar aprobar como Agencia sigue respondiendo 403.
Hidden no cifra; un hash de contraseña no se descifra; el secreto TOTP sí debe poder descifrarse para
verificarlo mediante la librería. Conserva APP_KEY estable y privada. El 2FA es voluntario hasta enrolarse;
una vez confirmado se exige en nuevos logins. Recuperación válida reemplaza el código consumido.

## Cinco recorridos completos

### Recorrido 1: login de Agencia con 2FA

Precondición: la Agencia ya confirmó su enrolamiento en privado. No enseñar QR, códigos ni la pestaña
Network de una petición que contenga credenciales durante la demo. Las fuentes oficiales instaladas
mencionadas aquí están bajo backend/vendor/laravel/fortify/src; se leyeron, no se editaron.

1. **Inputs → estado.** AuthPortal.jsx:11–12,84–90 guarda email/password de sus onChange. onSubmit:82 llega a signIn:33; :34 previene la recarga y :36 activa carga.
2. **Preparar sesión/CSRF.** :39 llama login de api.js:33–36. GET /sanctum/csrf-cookie usa el controlador de Sanctum, genera sesión y cookie XSRF. Luego POST /api/login envía email/password como JSON; api.js:5–6 añade el token y :11 las cookies.
3. **Ingreso HTTP.** En XAMPP, vite.config.js:12–20 reenvía a Laravel 8000. En Docker Apache sirve public y el .htaccess lleva /api/login a index.php. routes/web.php:11 conserva middleware web, guest y límite; las rutas de login están en web.php para sesión/CSRF.
4. **Contraseña y consulta SQL.** El AuthenticatedSessionController.php oficial:58–62,87–93 ejecuta su pipeline. RedirectIfTwoFactorAuthenticatable.php:79–110 usa el provider Eloquent para consultar users por email y comprobar el hash. Puede actualizar el hash si requiere rehash; no guarda la contraseña en claro.
5. **Pendiente no significa autenticado.** Esa acción oficial:51–62 comprueba secret/confirmed_at/trait; :153–164 guarda login.id/login.remember y devuelve {two_factor:true}. No llama todavía guard->login. AuthPortal.jsx:40,82 monta el reto. /api/campaigns sigue en 401 aunque se intente fuera de la pantalla.
6. **Código → segunda petición.** TwoFactorChallenge.jsx:10–18 envía code o recovery_code a POST /api/two-factor-challenge. routes/web.php:12–13 añade CSRF/sesión y un límite independiente de cinco peticiones/minuto por IP.
7. **Usuario pendiente → verificación oficial.** TwoFactorLoginRequest.php:109–123 obtiene users por login.id; :56–64 descifra el secreto solo en el servidor y llama al proveedor oficial. TwoFactorAuthenticationProvider.php:69–90 usa Google2FA verifyKeyNewer y caché del último paso aceptado. No se calcula TOTP en código propio.
8. **Recuperación y rechazo.** La solicitud oficial:72–85 compara recuperación. Su controlador TwoFactorAuthenticatedSessionController.php:56–65 reemplaza el código consumido o devuelve 422 si el factor es inválido. En fallo sigue sin autenticar. TwoFactorChallenge.jsx:21–24 muestra mensaje y limpia el input.
9. **Sesión completa.** El controlador oficial:70–74 autentica, regenera sesión y resuelve nuestro contrato TwoFactorLoginResponse.php:13–15. Esa respuesta marca la sesión y llama SessionController.php:17–21 para devolver usuario/banderas sin campos sensibles.
10. **Almacenamiento y JSON.** users aporta identidad, hash y textos 2FA cifrados. En XAMPP la sesión/caché activas son archivos; en Compose se escriben sessions y cache/cache_locks mediante Laravel. La cookie no convierte un dato del cliente en una identidad confiable: el servidor resuelve la sesión.
11. **Render autorizado.** onAuthenticated de AuthPortal.jsx:15–18 guarda el perfil y :76–78 monta CampaignList. Cada petición de campañas vuelve a pasar por api.php:14 y EnsureAgencyTwoFactor.php:30, además de la política correspondiente.

Activar el factor es otro proceso: ajustes → contraseña reciente → TwoFactorController.php:17 genera
mediante Fortify → :28 muestra SVG privado → :35 confirma mediante Fortify → :36 marca sesión.
Una activación pendiente bloquea negocio con 423; un login pendiente permanece invitado y devuelve 401.
Pruebas: TwoFactorTest.php:69–108,110–121,141–150. Los códigos positivos se generan en memoria con
la librería instalada y secretos aleatorios; no son semillas/códigos guardados en Git ni una simulación del algoritmo propio.

### Recorrido 2: listado filtrado de un Cliente

Ejemplo reproducible: Aurora selecciona En revisión. La sesión puede ser de Cliente sin 2FA, según el alcance actual.

1. **Select → estado.** CampaignList.jsx:118–123 llama changeFilter:101–109, fija filter, vuelve a page=1 y limpia detalle/formulario.
2. **Estado → petición.** El efecto:20–33 construye page/status con URLSearchParams y request envía GET /api/campaigns?page=1&status=in_review. AbortController descarta la consulta anterior si cambia el filtro.
3. **HTTP y autenticación.** api.js:11 envía cookies. Proxy local o Apache llegan a routes/api.php:14,16. Sanctum resuelve el usuario de sesión (users) y la barrera 2FA permite Clientes; no se toma identidad de la URL.
4. **Rol y parámetro.** CampaignController.php:18 autoriza viewAny con CampaignPolicy.php:10–13. :19–21 solo acepta uno de los cuatro estados; otro valor produce 422.
5. **Recorte de filas.** :24 llama Campaign.php:56–68. Para Aurora, la consulta incluye client_id del usuario, submitted_at no nulo y status distinto de draft. La Agencia utiliza agency_id propio.
6. **Filtro y paginación SQL.** :25 agrega status=in_review y :27 ordena/pagina. Conceptualmente: WHERE client_id=? AND submitted_at IS NOT NULL AND status<>'draft' AND status=? ORDER BY id DESC. paginate obtiene también el total del mismo conjunto filtrado.
7. **Relaciones y JSON.** :26 carga agency/client con id/name mediante consultas Eloquent a users; :23–27 devuelve data, total, last_page y metadatos. El listado no carga histories ni contraseñas.
8. **JSON → render.** CampaignList.jsx:25 guarda result; :127–144 muestra carga, lista vacía o filas/páginas y usa campaignLabels.js:1–6 para etiquetas. Los errores pasan por api.js:17–27 y el catch:26–30.
9. **Id directo sigue protegido.** Al pulsar un título, showCampaign:52–67 consulta /api/campaigns/{id}; api.php:17 llega a show:37–42, cuyo Gate:39 aplica view. CampaignPolicy.php:22 impide leer un client_id ajeno aunque se adivine el id.

Pruebas: CampaignFilterTest.php:14–47 verifica filtro antes de paginar y rechazo de estado;
CampaignAccessTest.php:25–49 y CampaignWorkflowTest.php:69–83 comprueban listado y acceso directo.

### Recorrido 3: envío o reenvío a revisión

Precondición: campaña propia de Agencia en draft o changes_requested. Si es nueva,
CampaignForm.jsx:36–39 creó el borrador: CampaignController.php:49–61 insertó campaigns + created en una transacción.

1. **Acción visible.** CampaignDetail.jsx:7–8 calcula editable; :33–38 muestra Enviar/Reenviar y llama onAction('submit'). El estado visible no concede el permiso.
2. **HTTP.** CampaignList.jsx:78–86 bloquea controles con busy y hace POST /api/campaigns/{id}/submit. api.js aporta cookies/CSRF. No envía un status elegido por el usuario.
3. **Ruta y usuario.** routes/api.php:14,20 exige sesión/factor y obtiene la campaña por route model binding. Un id inexistente produce 404 antes de la acción.
4. **Destino fijado por el servidor.** CampaignStatusController.php:13–16 llama transition con habilidad submit, destino Campaign::IN_REVIEW y acción submitted.
5. **Transacción y fila actual.** :33 abre la transacción; :34 hace SELECT por id FOR UPDATE. Una petición concurrente sobre la misma fila debe esperar.
6. **Permiso bajo bloqueo.** :35 ejecuta Gate; CampaignPolicy.php:42–45 delega en update:32–35, que exige Agencia y agency_id propio. Un Cliente o Agencia ajena recibe 403.
7. **Estado permitido.** :36 llama Campaign.php:32–39; solo draft/changes_requested pasa a in_review. Un envío duplicado o una aprobada recibe 409.
8. **Dos escrituras, un commit.** :38 conserva el estado anterior; :39 fija in_review; :40–42 actualiza submitted_at; :43 guarda campaigns. :44–50 inserta campaign_histories con campaign_id por relación, actor de sesión, submitted y ambos estados. :53 confirma si nada falla; una excepción revierte todo.
9. **SQL → JSON → pantalla.** :55–57 carga nombres e histories.user desde users y devuelve 200. CampaignList.jsx:87–90 reemplaza detalle y recarga lista; CampaignDetail.jsx:58–70 muestra el evento. El Cliente asignado ya puede listar la campaña enviada.

Prueba: CampaignWorkflowTest.php:25–67 recorre envío/reenvío y rechaza editar/enviar durante revisión o después de aprobación.
submitted_at se actualiza también al reenviar; indica el último envío. El historial conserva cada envío por separado.

### Recorrido 4: solicitud de cambios con comentario

Precondición: Cliente asignado, campaña in_review.

1. **Texto → estado.** CampaignDetail.jsx:5 y :45–47 mantiene comment desde el textarea. :12–21 previene recarga, rechaza espacios vacíos y llama onAction('request-changes',{comment:comment.trim()}).
2. **Petición JSON.** CampaignList.jsx:83–86 envía POST /api/campaigns/{id}/request-changes con comentario; request añade CSRF, cookies y Content-Type.
3. **Middleware/binding.** routes/api.php:14,21 exige sesión/factor y resuelve la campaña. El usuario sigue viniendo de la sesión; no del cuerpo.
4. **Autorizar antes de validar.** CampaignStatusController.php:20 llama Gate review; CampaignPolicy.php:49–51 exige Cliente, client_id propio y envío previo. Un Cliente ajeno obtiene 403 sin escribir.
5. **Comentario obligatorio en Laravel.** :21 exige required/string/max:5000. Si falta, está vacío o solo tiene espacios, la validación devuelve 422. El middleware estándar recorta cadenas antes de validar; no se abre la transacción de transition.
6. **Transición revalidada.** :23 fija destino changes_requested y entrega solo el comentario validado. :33–36 abre transacción, bloquea, reautoriza y exige estado actual in_review mediante canTransitionTo. La autorización se repite bajo bloqueo porque el binding fue anterior.
7. **SQL y evento.** :38–43 guarda status=changes_requested; no cambia submitted_at, pues solo se modifica al enviar. :44–50 inserta acción changes_requested, comentario, actor y from_status/to_status en la misma transacción.
8. **Respuesta y UI.** :55–57 responde detalle/historial 200 tras commit. CampaignList.jsx:87 lo reemplaza; CampaignDetail.jsx:20 limpia el comentario solo si onAction devuelve éxito. El Cliente deja de ver decisiones y la Agencia puede editar/reenvíar.

Pruebas: CampaignWorkflowTest.php:85–97 comprueba comentario ausente/vacío/espacios/excesivo sin cambio ni evento;
:166–175 impide decidir otra vez antes de reenvío; :69–83 rechaza al Cliente ajeno.

### Recorrido 5: aprobación, cierre y repetición rechazada

Precondición: Cliente asignado, campaña in_review. Este es el recorrido de aprobación línea por línea.

1. **React.** CampaignDetail.jsx:9–10 comprueba rol/asignación/estado para mostrar :42, que llama onAction('approve'). CampaignList.jsx:78–86 fija busy y envía POST /api/campaigns/{id}/approve sin destino editable por el navegador.
2. **Ruta.** routes/api.php:14 exige auth:sanctum y la barrera de factor; :22 dirige al método approve con la campaña resuelta por id. api.js:5–11 conserva CSRF y cookies.
3. **Acción.** CampaignStatusController.php:26–28 selecciona review, Campaign::APPROVED y approved; :31 recibe esos parámetros en un método privado, no desde el JSON.
4. **Línea 33: DB::transaction.** Laravel abre la unidad que debe confirmar o revertir estado e historial juntos.
5. **Línea 34: lockForUpdate.** Relee campaigns por id y bloquea la fila. Es la versión actual, no el objeto de binding potencialmente viejo.
6. **Línea 35: Gate.** CampaignPolicy.php:49–51 exige Cliente asignado con envío previo. Una Agencia autenticada con 2FA tampoco puede aprobar.
7. **Línea 36: transición.** Campaign.php:36 permite approved desde in_review; :37 devuelve false desde approved. Un estado incompatible produce 409 antes de cualquier escritura.
8. **Líneas 38–39.** Guarda in_review como previousStatus y asigna approved al modelo bloqueado.
9. **Líneas 40–42.** No se ejecuta el cambio de submitted_at, porque el destino ahora no es IN_REVIEW.
10. **Línea 43.** UPDATE de campaigns confirma el nuevo estado dentro de la transacción todavía abierta.
11. **Líneas 44–50.** INSERT de campaign_histories: user_id de sesión en 45, approved en 46, comment opcional nulo en 47, anterior en 48 y nuevo en 49. campaign_id lo añade la relación.
12. **Líneas 52–53.** Devuelve el modelo desde la clausura; DB::transaction hace commit si no hubo excepción. Un fallo de historial revierte también el UPDATE.
13. **Líneas 55–57.** Carga agency/client/histories.user y responde JSON 200. No se devuelve la contraseña de ningún actor.
14. **React otra vez.** CampaignList.jsx:87 guarda el detalle confirmado; :89 refresca la lista. CampaignDetail.jsx:32 anuncia aprobada/cerrada, :7–10 deshabilita lógicamente edición/decisión y :58–70 muestra el evento.
15. **Segundo POST.** Vuelve a bloquear/releer approved; falla en :36 con 409 antes del INSERT. No se genera otra aprobación. Un PATCH posterior falla en CampaignController.php:74 por isEditable=false.

Pruebas reales: CampaignWorkflowTest.php:25–67 deja exactamente una aprobación y bloquea edición posterior.
Ese test tiene siete eventos porque incluye una edición extra antes del primer envío; la demo de seis eventos
no la incluye. :177–196 simula solo en pruebas un fallo de historial y comprueba rollback a in_review.
La suite no dispara solicitudes simultáneas reales: comprueba repetición secuencial y fallo transaccional;
la protección concurrente se apoya en la transacción/bloqueo revisados, sin afirmar una prueba de carga realizada.

## Preguntas de entrevista sobre fragmentos reales

| Fragmento y ubicación | Pregunta | Respuesta corta |
| --- | --- | --- |
| `if (result.two_factor) setChallenge(true)` — AuthPortal.jsx:40 | ¿Una contraseña correcta ya permite entrar? | Con 2FA confirmado, Fortify deja un reto pendiente; aún no hay usuario autenticado. |
| `$confirm($request->user(), $data['code']);` — TwoFactorController.php:35 | ¿Programaste TOTP? | No. Invoco la acción oficial de Fortify que usa su proveedor/librería. |
| `return () => controller.abort()` — CampaignList.jsx:32 | ¿Para qué la limpieza de useEffect? | Cancela la consulta anterior al cambiar filtro/página o desmontar y evita respuestas obsoletas. |
| `setRevision((current) => current + 1)` — CampaignList.jsx:43 | ¿Por qué pasar una función al setter? | El siguiente valor depende del estado anterior y React puede agrupar actualizaciones. |
| `if (!response.ok)` — api.js:17 | ¿Por qué no basta catch con fetch? | Un HTTP 422 no rechaza la promesa; hay que comprobar ok y conservar errors por campo. |
| `->visibleTo($request->user())` — CampaignController.php:24 | ¿La política view filtra la lista? | No. El scope limita las filas antes de paginar; el detalle autoriza view por separado. |
| `Gate::authorize('view', $campaign);` — CampaignController.php:39 | ¿Qué impide adivinar otro id? | Gate ejecuta CampaignPolicy; su comparación client_id/usuario rechaza al Cliente ajeno. |
| `Rule::exists('users', 'id')->where('role', User::CLIENT)` — CampaignController.php:103 | ¿La FK valida el rol? | Solo garantiza que exista users.id; la regla limita además el rol a Cliente. |
| `lockForUpdate()->firstOrFail()` — CampaignStatusController.php:34 | ¿Para qué bloquear si hay transacción? | La atomicidad no garantiza leer la versión actual en dos decisiones concurrentes; el bloqueo serializa esa fila. |
| `abort_unless($locked->canTransitionTo($status), 409, ...)` — parte de CampaignStatusController.php:36 | ¿Por qué la segunda aprobación no crea historial? | Relee approved y rechaza la transición antes del INSERT del evento. Los puntos suspensivos solo abrevian el mensaje. |
| `setDetail(updated)` — CampaignList.jsx:87 | ¿Cómo se actualiza el historial? | El servidor devuelve el detalle confirmado con histories; reemplazar estado pide un nuevo render. |
| `->restrictOnDelete()` — 2026_12_12_000002_create_campaigns_table.php:13–14 | ¿Por qué no borrar usuarios y campañas relacionados? | La restricción evita perder referencias; un borrado requiere una regla explícita que esta versión no implementa. |
| `config:cache` — entrypoint.sh:19 | ¿Por qué al iniciar y no al compilar? | Ahí existen las variables del entorno destino; no se incrustan claves de producción en la imagen. |
| `condition: service_healthy` — compose.yaml:37 | ¿depends_on garantiza disponibilidad permanente? | Espera salud en el arranque; una caída posterior debe tratarse como error de conexión, no como garantía eterna. |

## Guion de demo: tres minutos

### Preparación fuera del cronómetro

- Arranca XAMPP/Vite/Laravel **o** Compose según README. Mantén un solo origen durante la demo.
- Prepara las cuentas ficticias Agencia/Aurora/Nube y sus claves en privado; no compartas entornos.
- Enrola/confirma la Agencia con tu teléfono antes de presentar, fuera de la grabación. No muestres QR ni recuperación. Esto sigue pendiente de validación con un teléfono real; no se realizó durante el paso 7.
- Usa la misma cuenta de Agencia para crear la campaña y el Cliente Aurora para decidir. Ten Nube como evidencia de aislamiento.
- Prepara una campaña nueva para la demo, por ejemplo título «Demo entrevista — sesión actual». No uses fresh/reset ni cambies una aprobada existente.
- Ten abiertas la guía y la salida resumida de las 39 pruebas. No abras .env, las cookies ni el cuerpo de peticiones de autenticación en pantalla compartida.

| Tiempo | Acción en pantalla | Qué decir y comprobar |
| --- | --- | --- |
| 0:00–0:20 | Portal y estado de conexión | «React consulta una API Laravel y la base MariaDB. La misma UI funciona con XAMPP o Compose.» |
| 0:20–0:45 | Login Agencia y código en input enmascarado | «La contraseña deja un reto; Fortify autentica después del factor. Los permisos se validan después.» |
| 0:45–1:15 | Crear para Aurora, guardar y enviar | «Nace Borrador; creador y estado se fijan en el servidor. Envío e historial son transaccionales.» |
| 1:15–1:45 | Cerrar sesión; entrar como Aurora y solicitar cambios | Escribe «Ajustar el titular». «Solo el Cliente asignado decide En revisión; comentario obligatorio.» |
| 1:45–2:15 | Agencia vuelve a entrar, filtra Cambios solicitados, edita y reenvía | «El filtro se aplica antes de paginar; el historial se actualiza con el JSON confirmado.» Usa un código nuevo de la app. |
| 2:15–2:40 | Aurora vuelve a entrar y aprueba | «Aprobada queda cerrada: desaparecen acciones y Laravel también rechaza cambios posteriores.» |
| 2:40–3:00 | Mostrar seis eventos y pruebas de seguridad | «Creación, envío, cambios, edición, reenvío, aprobación. La suite comprueba Cliente ajeno, comentario vacío, repetición y rollback.» |

La campaña nueva sin edición previa al primer envío genera seis eventos. Si hiciste ediciones extra,
explica esos eventos adicionales; no los borres para que coincidan con el guion.
Si ocurre un 409, actualiza el detalle y explica que el estado cambió; no repitas automáticamente la escritura.
Si usaste el mismo código TOTP recientemente, espera el siguiente intervalo: Fortify evita reutilizar pasos aceptados.
Este guion es reproducible, no una afirmación de que se ejecutó otra demo visual en el paso 7.

## Tres mejoras pendientes y su primer paso

| Mejora real | Por qué hace falta en este código | Primer paso concreto, todavía no ejecutado |
| --- | --- | --- |
| 1. E2E automatizado de navegador | PHP prueba API, permisos y 2FA; lint/build no prueban clics, foco ni cookies reales entre pantallas. | Preparar configuración de Playwright con servidores/orígenes y DB exclusivos; primer caso: Agencia crea/envía y Aurora solicita cambios. Desactivar capturas/trazas de QR, credenciales y recuperación. |
| 2. Detectar edición sobre contenido viejo | El lock de CampaignController.php:72 serializa escrituras, pero no compara la versión que vio el formulario. Dos formularios pueden sobrescribir contenido editable con datos antiguos. | Diseñar una migración aditiva lock_version=0 y enviar expected_version en PATCH; comparar/incrementar bajo el mismo bloqueo y responder 409 si no coincide, conservando la transacción del historial. |
| 3. Respaldo con restauración comprobada | El volumen de Compose conserva también un borrado o corrupción; APP_KEY es necesaria para recuperar secretos 2FA. No existe una restauración verificada. | Definir un procedimiento mariadb-dump con opciones privadas y respaldo separado de APP_KEY; ensayarlo en una nueva base aislada y comparar conteos/relaciones sin apuntar a portal_campanas ni al volumen activo. |

Estas mejoras no se implementaron en este paso. No se añadieron dependencias ni se introdujeron
fallos para ilustrarlas. Contratación y despliegue continúan pendientes de autorización.

## Cómo repetir las comprobaciones sin tocar datos del usuario

Desde frontend: `npm run lint` y `npm run build`. Desde backend: `php artisan test --compact`.
Las pruebas de integración usan la protección de TestCase y .env.testing privado; nunca se deben
cambiar sus destinos a portal_campanas. La suite de React no tiene tests unitarios/E2E configurados.
El formato se comprobó con Pint --test sobre app, rutas y archivos propios de configuración,
pruebas, factory, seeder y migraciones añadidas; no se reformatearon esqueletos ajenos a la revisión.
Composer se comprobó con `composer validate --no-check-publish` y `composer audit --no-interaction`.

Desde la raíz:

```powershell
# Valida Compose sin imprimir los secretos de interpolación.
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker build
# Comprobaciones de lectura sobre las bases del portal:
docker compose --env-file .env.docker ps
docker compose --env-file .env.docker exec -u www-data app php artisan db:show
docker compose --env-file .env.docker exec -u www-data app php artisan migrate:status
Invoke-RestMethod http://localhost:18080/api/health
# XAMPP, desde backend:
where.exe php
php -m
php artisan db:show
php artisan migrate:status
```

Los comandos de DB anteriores no aplican migraciones. En esta revisión se consultaron por separado
SELECT VERSION(), @@port y DATABASE(), y se contaron users/campaigns/campaign_histories.
No se imprimió la configuración completa ni se activó query logging para registrar credenciales.

| Error de conexión | Diagnóstico |
| --- | --- |
| could not find driver | where.exe php y php --ini identifican el PHP de la terminal; php -m debe incluir pdo_mysql. mysqli no lo sustituye. En la imagen lo instala Dockerfile:12. |
| connection refused | Confirmar servicio MySQL de XAMPP, host/puerto. En Compose comprobar database saludable y DB_HOST=database; el localhost de app no es DB. |
| access denied | Revisar usuario/clave/host y permisos sobre la base dedicada en privado. En un volumen ya inicializado, editar MARIADB_PASSWORD no cambia por sí solo la cuenta guardada. |

## Registro de verificación del paso 7

Fecha: 11 de diciembre de 2026. Las comprobaciones se ejecutaron sobre los archivos de esta guía.

| Entorno/área | Qué se ejecutó y observó | Límite de esa evidencia |
| --- | --- | --- |
| Frontend | npm run lint sin avisos y npm run build correcto, Vite 8.4.2; JS/CSS generados en dist | Compilar no sustituye una prueba de interacción ni accesibilidad |
| Laravel en Windows/XAMPP | 39 pruebas y 335 aserciones, Pint de archivos propios, composer validate y audit sin avisos | La suite usa portal_campanas_testing/portal_tests, no las bases del portal |
| Conexión XAMPP independiente | where.exe php = C:/xampp/php/php.exe; pdo_mysql presente; driver mysql; SELECT confirmó MariaDB 10.4.32:3306 y portal_campanas | No se actualizó XAMPP ni se modificaron cuentas |
| Servicios XAMPP | Laravel 127.0.0.1:8000/api/health=200/connected; Vite 127.0.0.1:5173=200 y su /api/health=200/connected | Comprobación HTTP de lectura, sin repetir el recorrido visual |
| Datos principales XAMPP | 3 usuarios, 3 campañas y 5 eventos; 9 migraciones aplicadas, ninguna pendiente; sesión/cache file y debug=false | No se ejecutaron migraciones, seeds, fresh/reset ni cambios de 2FA en esta revisión |
| Build Compose | config --quiet válido y build real de la etapa production correcto | Se usaron capas cacheadas y se recreó app para ejecutar la imagen final verificada, sin cambiar su DB |
| Ejecución Docker | app y database saludables; localhost:18080 y /api/health=200/connected; Apache Syntax OK y sh -n correcto | No se ejecuta PHPUnit en la imagen final: no contiene dependencias dev ni tests |
| Conexión Docker independiente | SELECT confirmó database:3306, MariaDB 10.11.20 y portal_campanas; 9 migraciones aplicadas | Base del volumen propia, sin publicar puerto de DB |
| Datos Docker | 3 usuarios, 3 campañas y 5 eventos conservados; no se migró ni sembró en el paso 7 | La prueba down/up y HTTP de login/logout/Cliente ajeno se hizo en el paso 6; aquí no se volvió a mutar esa base |
| Render | Revisada la preparación local en Dockerfile y DOCKER_Y_RENDER.md | No hay servicio contratado/desplegado, instancia externa, dominio ni TLS reales comprobados |

### Qué demuestran las pruebas de negocio

- CampaignWorkflowTest.php:25 recorre alta/edición/envío/cambios/reenvío/aprobación y comprueba una sola aprobación.
- :69 comprueba listado/detalle/decisión ajenos; :85 comprueba comentario obligatorio sin escribir; :177 comprueba rollback al fallar historial.
- CampaignAccessTest.php:25,62 comprueba ambos roles; :98,107 comprueba integridad referencial.
- CampaignFilterTest.php:14 comprueba filtro y paginación con aislamiento; :43 estado inválido.
- SessionTest.php:21 comprueba sesión/logout; :54,63 activa CSRF real en esos casos, porque Laravel lo omite normalmente en testing.
- TwoFactorTest.php:69 comprueba contraseña → invitado → factor inválido → factor válido; :88 enrolamiento; :110 consumo de recuperación; :141 sesión vieja bloqueada; :169 límite y cancelación; :183 CSRF.
- TrustedProxyTest.php:17,24 comprueba confianza HTTPS explícita frente al valor local seguro por defecto.
- HealthTest.php usa mocks para éxito/fallo controlado; las consultas independientes de esta revisión prueban la conexión real.

El recorrido visual completo de roles se probó en el paso 4 sobre el entorno exclusivo. El paso 6
probó HTTP real de cookies/CSRF/permisos y persistencia del volumen, además de PORT=10000 con
HTTPS reenviado simulado. No se repitieron esas escrituras ni se tomaron capturas con secretos aquí.
No hubo cambios funcionales; solo revisión y documentación. No se publicó repositorio, imagen ni servicio.

### Pendiente para Render y límites restantes

Falta elegir/autorizar el proveedor y la base externa; confirmar puerto, CA y TLS negociado con Ssl_cipher;
probar HTTPS/dominio real, cookies Secure y confianza del proxy; ejecutar migrate --force en un pre-deploy
controlado con base/respaldo comprobados y verificar restauración. El pre-deploy depende del plan que
se elija: DOCKER_Y_RENDER.md documenta las condiciones oficiales revisadas en el paso 6, sin contratarlo.
El healthcheck /up no prueba DB/TLS; /api/health prueba conexión, no acredita por sí solo cifrado o políticas.

No se hizo carga concurrente real, auditoría de paquetes del SO de la imagen ni prueba en teléfono físico.
2FA no es obligatorio antes del enrolamiento; no hay recuperación por soporte si se pierden autenticador
y códigos. No hay autoguardado, notificaciones en tiempo real, adjuntos, reapertura ni borrado público.
La sesión expirada pierde el formulario no guardado. Ninguna de esas limitaciones se introdujo deliberadamente.

## Alcance de esta revisión y referencias

Archivos editados en el paso 7: esta guía, README.md y PLAN_DEL_PROYECTO.md, todos documentales.
El inventario cita las líneas de los archivos finales; esta guía aporta bloques, recorridos, entrevista,
demo y límites. No se reescribió la lógica de React/Laravel ni se alteraron migraciones ya aplicadas.

Fuentes de las integraciones ya utilizadas: [React useState](https://react.dev/reference/react/useState),
[useEffect](https://react.dev/reference/react/useEffect),
[Fortify](https://laravel.com/php/docs/12.x/fortify),
[Sanctum SPA](https://laravel.com/php/docs/12.x/sanctum),
[transacciones](https://laravel.com/docs/12.x/database#database-transactions)
y [bloqueo de fila](https://laravel.com/docs/12.x/queries#pessimistic-locking).
Las referencias oficiales de Docker/MariaDB/Render están junto a sus instrucciones en DOCKER_Y_RENDER.md.
Para el recorrido 2FA se verificó también la implementación de Fortify 1.45.0 instalada en vendor;
esa lógica se atribuye al paquete, no al código propio del portal.

## Revisión local previa al primer commit — 12 de diciembre de 2026

Se retiraron comentarios de plantilla y el método boot vacío, manteniendo anotaciones de tipos,
comentarios técnicos, licencias y atribuciones. Las migraciones solo cambiaron comentarios/formato,
no su esquema; no se aplicaron nuevamente. Las referencias de esta guía se recalcularon con los archivos finales.
.gitignore y .dockerignore también excluyen dumps/bases/respaldos, credenciales de herramientas y claves exportadas.
La plantilla backend/.env.example deja la contraseña vacía; los entornos locales se conservaron.

El inventario mantiene el propósito y las líneas de cada archivo. En las reglas de exclusión,
.gitignore:15–49 y .dockerignore:16–44 añaden material privado, respaldos y salidas de herramientas.
Los hallazgos, sus ubicaciones y la lista completa de archivos editados están en
[REVISION_ANTES_DEL_COMMIT.md](REVISION_ANTES_DEL_COMMIT.md); no contiene valores de secretos.
En la revisión previa no había archivos rastreados ni commits; se conservaron cuatro blobs locales de una plantilla anterior,
reportados por separado, sin purgar objetos ni cambiar historial. No se ejecutó git add, commit ni push.

Después de la limpieza pasaron 39 pruebas/335 aserciones, Pint, lint/build y build Docker.
La guía y los ejemplos conservan datos ficticios. La imagen hero.png coincide por SHA-256 con
el recurso original de la plantilla Vite del caché local, sin capturas del usuario en los candidatos.


## Preparación del primer commit local

El README incorpora descripción del flujo, stack, arranque separado de Laravel/React con MySQL
local de XAMPP y un ejemplo completo Agencia → Cliente con cuentas ficticias. Se conserva esta guía.
Se repitieron lint/build de React, 39 pruebas/335 aserciones y Pint; la suite sigue usando
portal_campanas_testing/portal_tests bajo su comprobación de destino antes de RefreshDatabase.
No se modificó la base de campañas ni se ejecutaron migraciones o semillas para preparar el commit.

La revisión distingue ramas/etiquetas de las referencias internas de Codex. Antes del primer commit
no había commits ni remotos; no se borraron refs ni objetos y no se reescribió historial.
No se encontró evidencia local de un secreto activo publicado en remoto. Los valores locales,
backups y logs permanecen ignorados; las coincidencias históricas de plantilla se reportan sin valores.
No hay escáner especializado instalado: se utiliza un barrido local redactado por patrones y
contraste con los valores de los entornos privados, revisando además el contenido del índice.
La identidad heredada usaba correo personal; tras verificar la cuenta GitHub se configuró su noreply
solo en este repositorio. El dueño autorizó crear el repositorio público y subir su rama main;
la configuración global se conserva y no se publican referencias internas de Codex.


La publicación del código se autorizó después de la revisión local. El repositorio es
https://github.com/juan-p0422/portal-aprobacion-campanas. Se conserva la guía de estudio y sus ejemplos
ficticios; el despliegue de la aplicación y la conexión externa de Render continúan pendientes.

## Preparación adicional para Render: código y decisiones

Esta revisión conserva el frontend, los controladores, políticas y migraciones existentes.
Los archivos editados y nuevos de infraestructura/documentación están incluidos en el inventario.
El procedimiento operativo está en [DESPLIEGUE_RENDER.md](DESPLIEGUE_RENDER.md); no se añadió
render.yaml porque todavía no se eligieron plan/región/proveedor y no se crean recursos aquí.

### 27. Recarga de React — docker/apache.conf:4–21

- **¿Qué hace?** 6–12 restringe el fallback a GET/HEAD con Accept: text/html, sin extensión,
  fuera de api/sanctum/up/storage/assets y sin archivo/directorio físico. 13 sirve index.html;
  19–21 mantiene denegados los archivos ocultos.
- **¿De dónde viene el dato?** Del método, cabeceras y URI del navegador; el HTML procede del
  dist que Dockerfile:35 copia a public. Sus bundles usan rutas absolutas /assets.
- **¿Por qué existe?** Una recarga de /campanas debe cargar React en el mismo dominio;
  fetch de la API debe continuar hasta public/index.php y Laravel.
- **¿Qué pasaría si la quito?** Sin fallback una navegación profunda devuelve 404. Sin sus
  condiciones, una API inexistente podría devolver HTML 200 y esconder errores. Esta regla no
  implementa un router de detalles: React todavía selecciona campañas mediante useState.

### 28. Migraciones según el plan — docker/entrypoint.sh:2–31

- **¿Qué hace?** 4–9 exige variables sin imprimirlas; 10–17 valida PORT; 19 escribe Listen
  0.0.0.0; 20 genera config:cache. 22–30 solo aplica migraciones si la variable es true y el
  comando es apache2-foreground. 31 reemplaza el shell por Apache. set -e en 2 aborta si falla.
- **¿De dónde viene el dato?** De las variables de Render en ejecución. Con pre-deploy se deja
  false; sin esa función puede elegirse true para una única instancia controlada.
- **¿Por qué existe?** No incrusta configuración privada al construir. La alternativa permite
  aplicar pendientes antes de escuchar HTTP sin exponer un endpoint migrador ni ejecutar seeds.
- **¿Qué pasaría si la quito?** Sin config:cache se pierde la configuración preparada para ese
  entorno; sin cortar ante fallo Apache podría arrancar con un esquema incompleto. Quitar la
  comprobación del comando haría migrar incluso una consulta CLI. No hay bloqueo distribuido de
  migraciones: para varias instancias se necesita pre-deploy o ejecución externa coordinada.

### 29. Valores de producción — Dockerfile:29–42 y .env.production.example:1–31

- **¿Qué hace?** Dockerfile:30–33 fija production, debug=false, logs stderr, sesión/caché DB,
  cookies Secure y SameSite lax; las claves no están definidas en la imagen. Dockerfile:14–15
  agrega www-data al grupo 1000 para leer la CA montada por Render. La plantilla enumera
  APP_URL/APP_KEY y DB_*; 17–18 permite la CA y 30–31 documenta el interruptor de migración.
- **¿De dónde viene el dato?** Los valores predeterminados vienen de la imagen; Render aporta
  secretos, dominio, host/puerto/usuario de DB y CA al ejecutar. config/database.php:45–63 lee DB_*.
- **¿Por qué existe?** XAMPP usa backend/.env y host local; Compose usa DNS database; producción
  usa DNS externo y TLS. Sesiones y caché sobreviven al contenedor porque se guardan en DB.
- **¿Qué pasaría si la quito?** Sin APP_KEY estable no se descifran secretos 2FA; sin Secure la
  cookie podría viajar por HTTP; con debug=true se exponen detalles. Sin grupo 1000 podría fallar
  la lectura del Secret File de la CA. Cambiar el puerto de XAMPP
  no cambia el puerto externo. VITE_* nunca debe contener contraseñas: se compila para el navegador.

### 30. Base aislada de ensayo — compose.render-test.yaml:1–54

- **¿Qué hace?** 1 separa el proyecto; 9 publica solo HTTP loopback; 12–22 usa producción y DB
  portal_campanas_render_testing; 26 permite HTTP exclusivamente en el ensayo. 30 prueba la
  migración al arrancar. 36–54 fija MariaDB 10.11.20, espera salud y conserva un volumen propio.
- **¿De dónde viene el dato?** De .env.render-test, creado desde .env.render-test.example:1–6.
  .gitignore:1–7 permite la plantilla y excluye el archivo privado; .dockerignore:45–48 excluye
  los scripts/Compose de ensayo, además de todos los .env en 2.
- **¿Por qué existe?** Permite probar la imagen sin editar el .env de XAMPP ni usar la base del
  Compose normal. La DB no tiene puerto publicado y el nombre/usuario son exclusivos.
- **¿Qué pasaría si la quito?** Reutilizar el volumen normal mezclaría datos del ensayo con la
  demo. Copiar Secure=false a Render impediría la configuración HTTPS prevista; no se hace.

### 31. Claves privadas y fixtures — scripts/configure-render-test.ps1:1–24 y scripts/render-fixtures.php:7–41

- **¿Qué hace?** El helper conserva el archivo existente en 4–7, genera bytes criptográficos
  en 9–15 y guarda cuatro claves sin mostrarlas en 17–24. El PHP comprueba driver, host y base/
  usuario reales en 11–19; 30–40 rechaza cuentas ajenas y crea las tres ficticias en transacción.
- **¿De dónde viene el dato?** Del generador del sistema, la plantilla y consultas DATABASE()/
  CURRENT_USER() de la conexión real; los nombres/emails de 26–28 son ficticios.
- **¿Por qué existe?** No basta comprobar el nombre del archivo de entorno: la conexión podría
  resolver otra base. Los fixtures se ejecutan explícitamente por stdin y no entran en la imagen.
- **¿Qué pasaría si la quito?** Sin guardas se podrían insertar cuentas en otra base. Sin
  conservar claves, un segundo ensayo dejaría cuentas/2FA ilegibles. No sirve como alta inicial
  productiva: esa administración segura sigue pendiente; el seeder existente rechaza producción.

### 32. Ensayo HTTP — scripts/test-render.mjs:4–108

- **¿Qué hace?** 4–25 vincula puerto, contenedor y DB exclusiva antes de escribir. client en
  27–47 conserva cookies separadas y toma XSRF-TOKEN actual; login en 49–54 usa sesión real.
  56–71 verifica salud/SPA/assets/errores/CSRF. 73–108 recorre tres cuentas, cambios y aprobación.
- **¿De dónde viene el dato?** De variables privadas del ensayo, Docker Compose y respuestas
  HTTP reales; el identificador de campaña viene del POST, no de un ID fijo de la demo.
- **¿Por qué existe?** PHPUnit prueba reglas, pero este ensayo detecta fallos de Apache,
  bundles, cookies y configuración de una imagen production sin dependencias de desarrollo.
- **¿Qué pasaría si la quito?** Un build correcto no detectaría una recarga 404 ni una cookie
  que impida login. No se desactiva el límite de login: repetir antes de un minuto puede dar 429.
  No sustituye navegador gráfico, TLS externo ni la prueba física de 2FA.

### Recorrido concreto en la imagen

1. Al abrir /campanas, Apache:6–13 sirve public/index.html y su bundle de React.
2. App.jsx:10–32 consulta /api/health mediante el fetch central; Apache conserva /api para
   public/index.php. HealthController.php:14–27 ejecuta SELECT 1 y responde JSON sin credenciales.
3. El usuario entra en el portal y el flujo de sesión/2FA descrito arriba llega a Fortify.
   SESSION_DRIVER=database guarda la sesión en la base externa; CSRF sigue siendo obligatorio.
4. Las acciones de campaña recorren las mismas rutas, políticas y transacciones ya documentadas.
   No hay una API distinta para Render ni una URL fija en componentes.

Ejemplo reproducible: sigue el bloque de ensayo de DESPLIEGUE_RENDER.md. Crea una campaña ficticia,
solicita cambios, corrige y aprueba; la segunda aprobación da 409 y queda un solo evento approved.
Pregunta de entrevista: ¿por qué /up=200 no garantiza que la aplicación pueda guardar campañas?
Respuesta: prueba el proceso HTTP; /api/health consulta DB y el ensayo de aprobación además verifica
sesión, CSRF, permisos y escritura transaccional, que son comprobaciones distintas.

### Resultado de esta preparación local

Build Docker correcto y ensayo HTTP completo pasado, también después de recrear app conservando
la DB. Nueve migraciones aplicadas, ninguna pendiente. Confirmados APP_ENV=production,
APP_DEBUG=false y Secure=true en la configuración de la imagen (el ensayo HTTP usa su excepción
loopback). No hay .env ni tests en la imagen. React lint/build y formato de fixture PHP correctos;
Laravel: 39 pruebas/335 aserciones, incluida verificación de 2FA, solo en portal_campanas_testing.
La imagen final se reconstruyó y se comprobó que www-data puede leer un archivo de ensayo
propiedad del grupo 1000 con modo 640, como preparación para los Secret Files de Render.

Se consultaron sin escribir las bases principales: XAMPP 10.4.32 y Compose 10.11.20 conservaron
3 usuarios, 3 campañas y 5 eventos cada una. El Compose de ensayo quedó detenido con volumen y
entorno privado conservados. No se creó servicio, cambió visibilidad, ejecutó seed productivo ni
se hizo push. La configuración Git local conserva correo noreply; se prepara un commit local.

Límites pendientes: proveedor/plan, alta inicial segura, TLS real a DB, dominio HTTPS, ejecución
real de pre-deploy, teléfono autenticador y restauración de respaldo. El modo de migración al
arrancar requiere una única instancia; la UI no tiene navegación por ID en URL ni datos iniciales
automáticos de producción. Los pasos oficiales vigentes están enlazados en DESPLIEGUE_RENDER.md.
