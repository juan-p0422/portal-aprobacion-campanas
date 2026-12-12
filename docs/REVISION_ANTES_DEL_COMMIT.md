# Revisión local antes del primer commit

Estado inicial, 12 de diciembre de 2026: raíz comprobada, sin remotos, commits, archivos rastreados ni staging.
No se creó un commit ni se modificaron referencias/historial. Se conservaron los archivos locales.
Línea 0 indica un archivo/directorio completo; en objetos Git la línea corresponde al contenido del blob.
Este informe contiene únicamente ubicación y tipo de los hallazgos, nunca sus valores.

## Hallazgos actuales conservados y excluidos

| Ruta | Línea | Tipo de hallazgo |
| --- | --- | --- |
| `.env.docker` | 3 | APP_KEY: valor privado local; ignorado por Git y Docker |
| `.env.docker` | 4 | DB_PASSWORD: valor privado local; ignorado por Git y Docker |
| `.env.docker` | 5 | MARIADB_ROOT_PASSWORD: valor privado local; ignorado por Git y Docker |
| `.env.docker` | 6 | DEMO_PASSWORD: valor privado local; ignorado por Git y Docker |
| `backend/.env` | 3 | APP_KEY: valor privado local; ignorado por Git y Docker |
| `backend/.env` | 20 | DB_PASSWORD: valor privado local; ignorado por Git y Docker |
| `backend/.env` | 29 | DEMO_PASSWORD: valor privado local; ignorado por Git y Docker |
| `backend/.env.testing` | 2 | APP_KEY: valor privado local; ignorado por Git y Docker |
| `backend/.env.testing` | 8 | DB_PASSWORD: valor privado local; ignorado por Git y Docker |
| `backend/.env.browser-testing` | 2 | APP_KEY: valor privado local; ignorado por Git y Docker |
| `backend/.env.browser-testing` | 8 | DB_PASSWORD: valor privado local; ignorado por Git y Docker |
| `backend/.env.browser-testing` | 14 | DEMO_PASSWORD: valor privado local; ignorado por Git y Docker |
| `frontend/.env` | 0 | Entorno local de Vite; excluido |
| `backend/.env.before-portal` | 0 | Respaldo privado de entorno; excluido |
| `backend/.env.before-mariadb` | 0 | Respaldo privado de entorno; excluido |
| `backend/storage/logs/laravel.log` | 0 | Log local generado; excluido, sin coincidencias con los secretos contrastados |
| `backend/storage/framework/sessions/` | 0 | Sesiones locales; excluidas por las reglas internas conservadas |

## Hallazgos resueltos en candidatos

| Ruta | Línea | Tipo de hallazgo |
| --- | --- | --- |
| `backend/.env.example` | 20 | Valor coincidente con respaldo privado retirado; campo ahora vacío |
| `frontend/src/assets/hero.png` | 0 | Recurso gráfico idéntico por SHA-256 a la plantilla local de Vite; no es captura de datos del usuario |

No se encontraron dumps SQL, claves privadas exportadas, semillas/códigos 2FA literales, tokens activos,
rutas personales de Windows ni coincidencias con secretos privados en los candidatos finales.
Los campos llamados token/secret y las claves ficticias de fixtures no se consideran secretos activos.
Los ejemplos de cuentas usan dominios de prueba y datos ficticios. Las rutas de instalación de XAMPP
son ejemplos del software, no rutas al perfil personal. Se preservaron licencias y atribuciones.

## Archivos rastreados e historial: revisión separada

No hay archivos rastreados, staging ni objetos commit. No hay secretos en commits que reportar.
Se revisaron también los blobs locales sin commit: las siguientes coincidencias pertenecen a una
versión anterior de la plantilla, coincidente con un respaldo local. Se conservaron sin purgarlos. Algunos son alcanzables mediante referencias internas locales de Codex, no ramas ni etiquetas.
No forman parte del índice ni se incluyen automáticamente en un primer commit; no compartir .git como archivo.

| Ruta | Línea | Tipo de hallazgo |
| --- | --- | --- |
| `.git/objects/1a/5cd2464e0aefeeb0701cd3cee7e5dbe295f576` | 20 | Plantilla anterior coincidente con respaldo; blob sin commit; conservado como objeto local o referencia interna |
| `.git/objects/2b/2ce0c3573f6a60309f7f05cdecd080c0a4804a` | 20 | Plantilla anterior coincidente con respaldo; blob sin commit; conservado como objeto local o referencia interna |
| `.git/objects/45/b6cea77c9e8508e43a004b135370ef53eee91d` | 20 | Plantilla anterior coincidente con respaldo; blob sin commit; conservado como objeto local o referencia interna |
| `.git/objects/8a/c88e2760a34ecb3cbc840cd107c9861b01882c` | 20 | Plantilla anterior coincidente con respaldo; blob sin commit; conservado como objeto local o referencia interna |

## Comprobaciones y estado para preparar commit

Pasaron 39 pruebas/335 aserciones, Pint de app/database/tests, lint/build de React y build de Docker.
Se iniciaron únicamente los motores locales de XAMPP y Docker Desktop para esas verificaciones.
Las pruebas con reinicio de tablas usaron la base/cuenta exclusivas existentes; no se migró ni sembró
la base del portal. No se contrataron servicios ni se publicó nada.

Los candidatos actuales están listos para preparar el primer commit con las exclusiones verificadas.
No se ejecutó git add ni git commit. Pendiente local: conservar/evaluar los cuatro blobs locales anteriores
reportados; no se borraron ni se reescribió historial. Preparar commit no equivale a desplegar producción.

## Archivos editados

| Ruta | Línea | Tipo de cambio |
| --- | --- | --- |
| `.gitignore` | 0 | Exclusiones de archivos privados o generados |
| `.dockerignore` | 0 | Exclusiones de archivos privados o generados |
| `backend/.env.example` | 0 | Campo de contraseña vacío en plantilla |
| `README.md` | 0 | Informe o documentación de estudio actualizada |
| `docs/GUIA_DEL_CODIGO.md` | 0 | Informe o documentación de estudio actualizada |
| `docs/REVISION_ANTES_DEL_COMMIT.md` | 0 | Informe o documentación de estudio actualizada |
| `backend/app/Http/Controllers/Controller.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |
| `backend/app/Models/User.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |
| `backend/app/Providers/AppServiceProvider.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |
| `backend/database/factories/UserFactory.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |
| `backend/database/migrations/0001_01_01_000000_create_users_table.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |
| `backend/database/migrations/0001_01_01_000001_create_cache_table.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |
| `backend/database/migrations/0001_01_01_000002_create_jobs_table.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |
| `backend/database/migrations/2026_12_12_025112_create_personal_access_tokens_table.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |
| `backend/tests/Feature/ExampleTest.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |
| `backend/tests/Unit/ExampleTest.php` | 0 | Comentarios de plantilla retirados; tipos y comportamiento conservados |

Barrido final: 127 archivos de texto candidatos, sin coincidencias con secretos locales activos,
patrones de claves/tokens ni rutas personales. Exclusiones comprobadas con git check-ignore;
los lockfiles y las plantillas siguen disponibles para el primer commit.


## Preparación del contenido del primer commit

Se completó el README con descripción, stack, arranque XAMPP/MySQL, React/Laravel y flujo de roles;
se actualizaron las referencias de línea de la guía. Pasaron build/lint, 39 pruebas/335 aserciones y Pint.
Se revisaron ramas, etiquetas y referencias internas locales: no existían commits previos ni remotos.
No se detectó evidencia local de secretos activos expuestos en remoto ni credenciales que revocar por esa causa.
No se encontraron escáneres especializados instalados; el barrido local se ejecutó sin imprimir valores.
El índice preparado contiene 128 archivos, sin entornos reales, dumps, logs, dependencias ni claves privadas.
Se revisó el diff real del índice, incluidos sus blobs; la imagen coincide con el recurso de plantilla local.
La identidad heredada usaba correo personal. Tras verificar la cuenta abierta se configuró su noreply
solo en el repositorio; la configuración global se conserva. El usuario autorizó después crear y subir
el repositorio público en GitHub. Este registro describe las revisiones previas al primer commit.


## Publicación del código autorizada

Destino: https://github.com/juan-p0422/portal-aprobacion-campanas, visibilidad pública elegida por el dueño.
Se conserva el resultado de 39 pruebas/335 aserciones, Pint y lint/build. La publicación envía solo
la rama main del proyecto; no las referencias internas de Codex, entornos, datos o respaldos locales.
Se utiliza la credencial Git existente de la cuenta verificada; no se generaron tokens nuevos.
El repositorio no despliega la aplicación en Render ni crea una base de datos externa.
