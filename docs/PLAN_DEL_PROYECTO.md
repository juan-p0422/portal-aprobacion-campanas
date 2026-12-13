# Plan del Portal de Aprobación de Campañas

## Alcance y forma de trabajo

Stack: React con JavaScript y Vite, API REST Laravel y MySQL/MariaDB.
Entorno Windows actual: XAMPP con PHP 8.2 y MariaDB 10.4.32, conexión mysql y PDO MySQL.
Se conserva el código existente. Cada etapa se ejecuta solo cuando el usuario la solicita.
Están completados los pasos 1–7: XAMPP y Compose son alternativas locales; no hay despliegue externo.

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
El paso 6 documenta variables y migraciones para Render; falta elegir y comprobar una instancia externa.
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
La guía de Docker/Render documenta la conexión externa; no se crearon ni contrataron servicios.
Paso 7 completado: revisión del código, guía final, guion de tres minutos y comprobaciones disponibles.
La contratación, el despliegue y la comprobación real de Render siguen pendientes de autorización.

Preparación adicional de Render: recarga HTML de React, cookies Secure por defecto, migración
opcional antes del arranque para una sola instancia sin pre-deploy y ensayo HTTP de producción
en una base/volumen exclusivos. DESPLIEGUE_RENDER.md detalla Git Provider para repositorios
privados/públicos, variables, CA y pasos por plan. No se cambió la visibilidad del repositorio.
Pendientes de producción: alta inicial segura de cuentas, proveedor externo, TLS/HTTPS y respaldos.

Antes de desplegar: actualizar MariaDB a una serie mantenida y revisar soporte de PHP/Laravel.
La base de XAMPP se usa únicamente como entorno local.
