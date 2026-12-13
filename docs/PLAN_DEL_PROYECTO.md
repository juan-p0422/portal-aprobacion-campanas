# Plan del Portal de Aprobación de Campañas

## Alcance y forma de trabajo

Stack: React con JavaScript y Vite, API REST Laravel y MySQL/MariaDB.
Entorno Windows actual: XAMPP con PHP 8.2 y MariaDB 10.4.32, conexión mysql y PDO MySQL.
Se conserva el código existente. Cada etapa se ejecuta solo cuando el usuario la solicita.
Están completados los pasos 1–7. XAMPP y Compose siguen como alternativas locales; la demo Free
está desplegada en https://portal-aprobacion-campanas-demo.onrender.com con la versión 4f425e2.

## Flujo del portal

La Agencia prepara una campaña, la asigna a un Cliente y la envía.
Solo el Cliente asignado puede revisarla y aprobarla o solicitar cambios.
La Agencia ajusta una campaña con cambios solicitados y la reenvía.
Los estados son Borrador, En revisión, Cambios solicitados y Aprobada.
Las reglas de acceso y de transición se validan en la API; React muestra las acciones permitidas.

## Etapas

| Etapa | Trabajo | Criterio de cierre |
| --- | --- | --- |
| 1. Entorno y conectividad | Conservar React/Vite y Laravel; usar la instancia MySQL/MariaDB local, configurar /api/health y proxy | Consulta real correcta, pantalla con carga/éxito/error, pruebas y documentación |
| 2. Cuentas y roles | Usuarios, campañas e historial relacionados; sesión SPA Sanctum, datos ficticios y políticas | Completada: listado y detalle aislados, sesión/CSRF y base de pruebas exclusiva |
| 3. API de campañas | Crear, consultar, editar, enviar, solicitar cambios, reenviar y aprobar con historial transaccional | Completada: flujo, permisos, validación y aprobación única probados |
| 4. Interfaz de campañas | Login, listado/detalle, alta/edición, filtro y decisiones por rol/estado | Completada: recorrido Agencia → Cliente → Agencia → Cliente probado en navegador |
| 5. 2FA de Agencia | Fortify, activación confirmada, reto TOTP y recuperación | Completada: códigos incorrectos rechazados y acceso pendiente bloqueado; activación voluntaria por cuenta |
| 6. Docker | Segunda opción local con Compose, MariaDB 10.11.20 y producción en un dominio | Completada: build, conexión, HTTP/CSRF, permisos y persistencia; Render documentado sin crear servicios |
| 7. Revisión final y entrevista | Inventario con líneas verificadas, cinco recorridos, demo y mejoras; compilación y pruebas | Completada: guía final y verificaciones separadas para XAMPP/Docker; Render pendiente |

El orden es una propuesta actualizable; no autoriza ejecutar todas las etapas.
Plan vigente para la demo: un Web Service Free Docker con MariaDB interna y datos efímeros.
Se cancela el requisito de Aiven/base externa. XAMPP y el Compose con volumen siguen disponibles.
No se crearán servicios externos ni se compartirán credenciales sin autorización.

## Reglas de implementación y datos

Usar componentes pequeños cuando ayuden, useState/useEffect, fetch, controladores, modelos,
migraciones y políticas Laravel. Ubicar validaciones y transiciones en lugares claros.
Evitar capas y dependencias sin utilidad para el flujo. Los datos de demostración serán ficticios.

Antes de editar, revisar el estado existente. Aplicar cambios puntuales y conservar lo funcional.
No borrar bases, datos ni archivos del usuario. No ejecutar migrate:fresh ni migrate:reset
sobre bases existentes. Las migraciones normales requieren comprobar el destino y sus cambios.

Después de cada etapa: ejecutar comprobaciones pertinentes, indicar resultados y pendientes,
actualizar GUIA_DEL_CODIGO.md por archivo con líneas reales, añadir un ejemplo reproducible
y una pregunta de entrevista basada en el código. Documentar limitaciones sin fallos deliberados.

## Estado actual y pendientes

Etapa 1 adaptada a MariaDB 10.4.32: configuración, endpoint, textos de React y pruebas actualizados.
La base activa es portal_campanas, creada tras confirmar que no existía; usa campanas_app.
Se aplicaron solo las migraciones pendientes de los pasos 1–3 y 5. La base anterior campanas se conserva sin cambios.
Paso 3 completado: API del flujo y eventos atómicos; repetir una aprobación da 409 sin duplicar historial.
Paso 4 completado: formularios, filtro, carga, errores e historial actualizado sin recargar.
Paso 5 completado: Fortify 1.45.0, pantalla de seguridad y recuperación. Falta escanear con un teléfono real.
Paso 6 completado: Compose aislado de XAMPP, volumen de datos y Dockerfile de producción.
La guía de Docker/Render documenta la demo Free interna; el despliegue posterior autorizado creó
únicamente un Web Service Free, sin base externa, disco ni contratación de un plan de pago.
Paso 7 completado: revisión del código, guía final, guion de tres minutos y comprobaciones disponibles.
Despliegue autorizado completado con 4f425e2: Live, HTTPS, login y flujo completo comprobados.

Preparación vigente de Render: render.yaml define un solo Web Service Free, sin discos ni servicios
adicionales. La etapa final del Dockerfile incluye MariaDB, arranque limitado, migraciones normales
y datos ficticios solo si la base está vacía; conserva usuarios, roles, contraseñas e historial existentes.
Las pruebas usan dos contenedores nuevos sin volúmenes y 512 MB; también comprueban 2FA y reinicio.
Las modificaciones y el alta de 2FA se pierden al recrear la instancia de Render; no se alojan datos reales.
Pendientes: autenticador físico en la demo y carga concurrente. Mantener seguimiento de cuotas
Free y límite de gasto; las pruebas de este despliegue conservaron el plan y no añadieron tarjeta.

La demo usa MariaDB 10.11 mantenida; revisa soporte de PHP/Laravel antes del despliegue real.
La base de XAMPP se usa únicamente como entorno local.
