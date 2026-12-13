# Portal de Aprobación de Campañas

La Agencia crea campañas para sus clientes, las envía a revisión y atiende sus comentarios.
El Cliente asignado aprueba o solicita cambios. Laravel comprueba permisos y conserva el historial.

**[Abrir la demo](https://portal-aprobacion-campanas-demo.onrender.com)**

La demo usa un único contenedor Free de Render. Puede tardar en despertar; al recrearse pierde
los cambios, las sesiones y el alta de 2FA. Sus cuentas ficticias tienen contraseñas privadas.

## Stack

React con JavaScript y Vite, API REST Laravel, MySQL/MariaDB, sesiones con Sanctum y 2FA con Fortify.
Dockerfile y render.yaml conservan la configuración de la demo; Compose es otra opción local.

## Ejecutar en Windows con XAMPP

Requisitos: Node.js 24, PHP 8.2 o superior con pdo_mysql, Composer 2 y MySQL/MariaDB de XAMPP.
Inicia MySQL en XAMPP y prepara la base dedicada portal_campanas con un usuario limitado a ella.
Conserva una base existente; revisa su contenido antes de aplicar migraciones.

Desde la raíz, prepara Laravel:

```powershell
cd backend
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
```

Configura backend/.env con DB_CONNECTION=mysql, DB_HOST=127.0.0.1, el puerto real de XAMPP,
DB_DATABASE=portal_campanas y las credenciales privadas del usuario. Genera APP_KEY con
`php artisan key:generate` solo si está vacía; conserva una clave existente.

Después de comprobar el destino de la conexión y las migraciones pendientes:

```powershell
php artisan config:clear
php artisan db:show
php artisan migrate:status
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

En otra terminal, desde la raíz:

```powershell
cd frontend
npm ci
npm run dev
```

Abre http://127.0.0.1:5173. Vite reenvía /api y /sanctum a Laravel en el puerto 8000.
La pantalla de conexión consulta la API y MariaDB; /api/ready responde 200 cuando la DB está disponible.

Para datos ficticios locales, define DEMO_PASSWORD en backend/.env (al menos 12 caracteres) y,
desde backend, ejecuta `php artisan config:clear` y `php artisan db:seed` con APP_ENV=local.
Las cuentas son agencia@example.test, aurora@example.test y nube@example.test; usan esa clave privada.
El seeder conserva las cuentas existentes. No publiques archivos .env ni sus valores.

## Atribución

El backend parte del esqueleto de Laravel. The Laravel framework is open-sourced software
licensed under the [MIT license](https://opensource.org/licenses/MIT).
